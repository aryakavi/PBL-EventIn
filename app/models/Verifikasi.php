<?php

// Alur verifikasi kehadiran. Tabel lama (kehadiran, tiket, events) tidak diubah:
// baris kehadiran baru dibuat hanya saat peserta benar-benar dinyatakan hadir.
class Verifikasi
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

    private const SELECT_TIKET = "select t.id_tiket, t.id_event, t.status_bayar, e.tanggal_selesai, e.nama_event,
                p.nama, p.email, k.waktu_checkin, v.status as status_verifikasi
            from tiket t
            inner join events e on t.id_event = e.id_event
            inner join pengguna p on p.id_pengguna = t.id_pengguna
            left join kehadiran k on k.id_tiket = t.id_tiket
            left join verifikasi_kehadiran v on v.id_tiket = t.id_tiket";

    public function getByKodeQr(string $kodeQr)
    {
        $stmt = $this->pdo->prepare(self::SELECT_TIKET . " where t.kode_qr = :kode_qr");
        $stmt->execute([':kode_qr' => $kodeQr]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Tiket hanya dikembalikan jika event-nya milik UKM admin yang bertanya.
    public function getForAdmin(int $idTiket, int $idUkm)
    {
        $sql = str_replace(
            "left join verifikasi_kehadiran v on v.id_tiket = t.id_tiket",
            "left join verifikasi_kehadiran v on v.id_tiket = t.id_tiket
             inner join admin_ukm ak on e.id_pembuat = ak.id_admin_ukm",
            self::SELECT_TIKET
        ) . " where t.id_tiket = :id_tiket and ak.id_ukm = :id_ukm";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_tiket' => $idTiket, ':id_ukm' => $idUkm]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Scan baru, atau scan ulang setelah Ditolak. Satu baris per tiket.
    // False jika baris sudah ada dengan status lain.
    public function mulaiMenunggu(int $idTiket, int $idPetugas, string $tokenHash): bool
    {
        $sql = "INSERT INTO verifikasi_kehadiran (id_tiket, id_petugas, status, metode,
                    token_hash, token_expired_at, email_status, dibuat_at)
                VALUES (:id_tiket, :id_petugas, 'Menunggu', 'lokasi',
                    :hash, now() + (:menit || ' minutes')::interval, 'belum', now())
                ON CONFLICT (id_tiket) DO UPDATE SET
                    id_petugas = EXCLUDED.id_petugas,
                    status = 'Menunggu',
                    metode = 'lokasi',
                    token_hash = EXCLUDED.token_hash,
                    token_expired_at = EXCLUDED.token_expired_at,
                    email_status = 'belum',
                    dibuat_at = now(),
                    lat = NULL, lng = NULL, akurasi_m = NULL, jarak_tepi_m = NULL,
                    waktu_verifikasi = NULL, id_admin_penyetuju = NULL
                WHERE verifikasi_kehadiran.status = 'Ditolak'";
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
        $stmt = $this->pdo->prepare("UPDATE verifikasi_kehadiran SET email_status = :s WHERE id_tiket = :id");
        $stmt->execute([':s' => $status, ':id' => $idTiket]);
    }

    // Token baru; token lama otomatis tidak berlaku. Hanya untuk Menunggu/Kedaluwarsa.
    public function perbaruiToken(int $idTiket, string $tokenHash): bool
    {
        $sql = "UPDATE verifikasi_kehadiran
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

    // Tulis ke tabel kehadiran lama (sekali per tiket).
    private function catatKehadiran(int $idTiket, ?int $idPetugas): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO kehadiran (id_tiket, id_petugas, waktu_checkin)
             SELECT :id_tiket, :id_petugas, now()
             WHERE NOT EXISTS (SELECT 1 FROM kehadiran WHERE id_tiket = :id_tiket2)"
        );
        $stmt->execute([':id_tiket' => $idTiket, ':id_petugas' => $idPetugas, ':id_tiket2' => $idTiket]);
    }

    public function setujuiManual(int $idTiket, int $idAdmin): bool
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "UPDATE verifikasi_kehadiran
                 SET status = 'Hadir', metode = 'manual', id_admin_penyetuju = :admin,
                     waktu_verifikasi = now(), token_hash = NULL, token_expired_at = NULL
                 WHERE id_tiket = :id AND status IN ('Menunggu', 'Kedaluwarsa')"
            );
            $stmt->execute([':admin' => $idAdmin, ':id' => $idTiket]);
            if ($stmt->rowCount() !== 1) {
                $this->pdo->rollBack();
                return false;
            }
            $this->catatKehadiran($idTiket, $idAdmin);
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function tolak(int $idTiket, int $idAdmin): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE verifikasi_kehadiran
             SET status = 'Ditolak', id_admin_penyetuju = :admin,
                 waktu_verifikasi = now(), token_hash = NULL, token_expired_at = NULL
             WHERE id_tiket = :id AND status IN ('Menunggu', 'Kedaluwarsa')"
        );
        $stmt->execute([':admin' => $idAdmin, ':id' => $idTiket]);
        return $stmt->rowCount() === 1;
    }

    // Data untuk halaman verifikasi publik. Tidak mengubah apa pun.
    public function getByTokenHash(string $tokenHash)
    {
        $sql = "SELECT v.id_tiket, v.status, v.token_expired_at,
                       (v.token_expired_at < now()) AS kedaluwarsa,
                       p.nama, e.nama_event, e.tanggal_mulai, e.tanggal_selesai
                FROM verifikasi_kehadiran v
                INNER JOIN tiket t ON t.id_tiket = v.id_tiket
                INNER JOIN pengguna p ON p.id_pengguna = t.id_pengguna
                INNER JOIN events e ON e.id_event = t.id_event
                WHERE v.token_hash = :hash";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':hash' => $tokenHash]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Hanya berhasil jika masih Menunggu dan token belum kedaluwarsa (atomik, sekali pakai).
    public function konfirmasiLokasi(string $tokenHash, float $lat, float $lng, float $akurasi, float $jarakTepi): bool
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "UPDATE verifikasi_kehadiran
                 SET status = 'Hadir', metode = 'lokasi', waktu_verifikasi = now(),
                     lat = :lat, lng = :lng, akurasi_m = :akurasi, jarak_tepi_m = :jarak,
                     token_hash = NULL, token_expired_at = NULL
                 WHERE token_hash = :hash AND status = 'Menunggu' AND token_expired_at >= now()
                 RETURNING id_tiket, id_petugas"
            );
            $stmt->execute([
                ':lat' => $lat, ':lng' => $lng, ':akurasi' => $akurasi,
                ':jarak' => $jarakTepi, ':hash' => $tokenHash,
            ]);
            $baris = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$baris) {
                $this->pdo->rollBack();
                return false;
            }
            $this->catatKehadiran((int) $baris['id_tiket'], $baris['id_petugas'] !== null ? (int) $baris['id_petugas'] : null);
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    // Tandai token yang lewat batas. Dipanggil saat halaman scan dimuat (tanpa cron).
    public function kedaluwarsakanToken(int $idUkm): void
    {
        $sql = "UPDATE verifikasi_kehadiran v SET status = 'Kedaluwarsa'
                FROM tiket t, events e, admin_ukm ak
                WHERE v.id_tiket = t.id_tiket AND t.id_event = e.id_event
                  AND e.id_pembuat = ak.id_admin_ukm AND ak.id_ukm = :id_ukm
                  AND v.status = 'Menunggu' AND v.token_expired_at < now()";
        $this->pdo->prepare($sql)->execute([':id_ukm' => $idUkm]);
    }

    public function getLatestPerUkm($id_ukm, ?int $idEvent = null)
    {
        $sql = "SELECT v.id_tiket, v.status, v.metode, v.email_status, v.dibuat_at AS waktu_checkin, p.nama
                FROM verifikasi_kehadiran v
                INNER JOIN tiket t ON v.id_tiket = t.id_tiket
                INNER JOIN events e ON t.id_event = e.id_event
                INNER JOIN admin_ukm ak ON e.id_pembuat = ak.id_admin_ukm
                INNER JOIN pengguna p ON t.id_pengguna = p.id_pengguna
                WHERE ak.id_ukm = :id_ukm
                  " . ($idEvent !== null ? "AND e.id_event = :id_event" : "") . "
                ORDER BY v.dibuat_at DESC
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
             WHERE t.id_event = :id"
        );
        $stmt->execute([':id' => $idEvent]);
        return (int) $stmt->fetchColumn();
    }
}
