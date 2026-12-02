<?php

class Kehadiran
{
    public const TOKEN_MENIT = 10;

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function buatToken(): array
    {
        $token = bin2hex(random_bytes(32));
        return [$token, hash('sha256', $token)];
    }

    public function getByTiket(int $idTiket)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM kehadiran WHERE id_tiket = :id_tiket");
        $stmt->execute([':id_tiket' => $idTiket]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Scan baru, atau scan ulang setelah Ditolak. Satu baris per tiket (UNIQUE id_tiket).
    // Mengembalikan false jika baris sudah ada dengan status lain (Menunggu/Hadir/Kedaluwarsa).
    public function mulaiMenunggu(int $idTiket, int $idPetugas, string $tokenHash): bool
    {
        $sql = "INSERT INTO kehadiran (id_tiket, id_petugas, waktu_checkin, status, metode,
                    token_hash, token_expired_at, email_status)
                VALUES (:id_tiket, :id_petugas, now(), 'Menunggu', 'lokasi',
                    :hash, now() + (:menit || ' minutes')::interval, 'belum')
                ON CONFLICT (id_tiket) DO UPDATE SET
                    id_petugas = EXCLUDED.id_petugas,
                    waktu_checkin = now(),
                    status = 'Menunggu',
                    metode = 'lokasi',
                    token_hash = EXCLUDED.token_hash,
                    token_expired_at = EXCLUDED.token_expired_at,
                    email_status = 'belum',
                    lat = NULL, lng = NULL, akurasi_m = NULL, jarak_tepi_m = NULL,
                    waktu_verifikasi = NULL, id_admin_penyetuju = NULL
                WHERE kehadiran.status = 'Ditolak'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id_tiket' => $idTiket,
            ':id_petugas' => $idPetugas,
            ':hash' => $tokenHash,
            ':menit' => (string) self::TOKEN_MENIT,
        ]);
        return $stmt->rowCount() === 1;
    }

    public function setEmailStatus(int $idTiket, string $status): void
    {
        $stmt = $this->pdo->prepare("UPDATE kehadiran SET email_status = :s WHERE id_tiket = :id");
        $stmt->execute([':s' => $status, ':id' => $idTiket]);
    }

    // Token baru; token lama otomatis tidak berlaku. Hanya untuk Menunggu/Kedaluwarsa.
    public function perbaruiToken(int $idTiket, string $tokenHash): bool
    {
        $sql = "UPDATE kehadiran
                SET token_hash = :hash,
                    token_expired_at = now() + (:menit || ' minutes')::interval,
                    status = 'Menunggu',
                    email_status = 'belum'
                WHERE id_tiket = :id AND status IN ('Menunggu', 'Kedaluwarsa')";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':hash' => $tokenHash,
            ':menit' => (string) self::TOKEN_MENIT,
            ':id' => $idTiket,
        ]);
        return $stmt->rowCount() === 1;
    }

    public function setujuiManual(int $idTiket, int $idAdmin): bool
    {
        $sql = "UPDATE kehadiran
                SET status = 'Hadir', metode = 'manual', id_admin_penyetuju = :admin,
                    waktu_verifikasi = now(), token_hash = NULL, token_expired_at = NULL
                WHERE id_tiket = :id AND status IN ('Menunggu', 'Kedaluwarsa')";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':admin' => $idAdmin, ':id' => $idTiket]);
        return $stmt->rowCount() === 1;
    }

    public function tolak(int $idTiket, int $idAdmin): bool
    {
        $sql = "UPDATE kehadiran
                SET status = 'Ditolak', id_admin_penyetuju = :admin,
                    waktu_verifikasi = now(), token_hash = NULL, token_expired_at = NULL
                WHERE id_tiket = :id AND status IN ('Menunggu', 'Kedaluwarsa')";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':admin' => $idAdmin, ':id' => $idTiket]);
        return $stmt->rowCount() === 1;
    }

    // Data untuk halaman verifikasi publik. Tidak mengubah apa pun.
    public function getByTokenHash(string $tokenHash)
    {
        $sql = "SELECT k.id_kehadiran, k.id_tiket, k.status, k.token_expired_at,
                       (k.token_expired_at < now()) AS kedaluwarsa,
                       p.nama, e.nama_event, e.tanggal_mulai, e.tanggal_selesai,
                       g.polygon_json, g.toleransi_m
                FROM kehadiran k
                INNER JOIN tiket t ON t.id_tiket = k.id_tiket
                INNER JOIN pengguna p ON p.id_pengguna = t.id_pengguna
                INNER JOIN events e ON e.id_event = t.id_event
                LEFT JOIN lokasi_geofence g ON g.id_lokasi = e.id_lokasi
                WHERE k.token_hash = :hash";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':hash' => $tokenHash]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Hanya berhasil jika masih Menunggu dan token belum kedaluwarsa (atomik, sekali pakai).
    public function konfirmasiLokasi(string $tokenHash, float $lat, float $lng, float $akurasi, float $jarakTepi): bool
    {
        $sql = "UPDATE kehadiran
                SET status = 'Hadir', metode = 'lokasi', waktu_verifikasi = now(),
                    lat = :lat, lng = :lng, akurasi_m = :akurasi, jarak_tepi_m = :jarak,
                    token_hash = NULL, token_expired_at = NULL
                WHERE token_hash = :hash AND status = 'Menunggu' AND token_expired_at >= now()";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':lat' => $lat, ':lng' => $lng, ':akurasi' => $akurasi,
            ':jarak' => $jarakTepi, ':hash' => $tokenHash,
        ]);
        return $stmt->rowCount() === 1;
    }

    // Tandai token yang lewat batas. Dipanggil saat halaman scan dimuat (tanpa cron).
    public function kedaluwarsakanToken(int $idUkm): void
    {
        $sql = "UPDATE kehadiran k SET status = 'Kedaluwarsa'
                FROM tiket t, events e, admin_ukm ak
                WHERE k.id_tiket = t.id_tiket AND t.id_event = e.id_event
                  AND e.id_pembuat = ak.id_admin_ukm AND ak.id_ukm = :id_ukm
                  AND k.status = 'Menunggu' AND k.token_expired_at < now()";
        $this->pdo->prepare($sql)->execute([':id_ukm' => $idUkm]);
    }

    public function getLatestPerUkm($id_ukm, ?int $idEvent = null)
    {
        $sql = "SELECT k.id_tiket, k.status, k.metode, k.email_status, k.waktu_checkin, p.nama
                FROM kehadiran k
                INNER JOIN tiket t ON k.id_tiket = t.id_tiket
                INNER JOIN events e ON t.id_event = e.id_event
                INNER JOIN admin_ukm ak ON e.id_pembuat = ak.id_admin_ukm
                INNER JOIN pengguna p ON t.id_pengguna = p.id_pengguna
                WHERE ak.id_ukm = :id_ukm
                  " . ($idEvent !== null ? "AND e.id_event = :id_event" : "") . "
                ORDER BY k.waktu_checkin DESC
                LIMIT 15";
        $params = [':id_ukm' => $id_ukm];
        if ($idEvent !== null) {
            $params[':id_event'] = $idEvent;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function hitungHadir(int $idEvent): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM kehadiran k INNER JOIN tiket t ON t.id_tiket = k.id_tiket
             WHERE t.id_event = :id AND k.status = 'Hadir'"
        );
        $stmt->execute([':id' => $idEvent]);
        return (int) $stmt->fetchColumn();
    }
}
