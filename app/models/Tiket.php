
<?php
class Tiket
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function countJumlahPendaftar(int $id_event)
    {
        $sql = "SELECT COUNT(*) AS total
            FROM tiket
            WHERE status_bayar = 'Lunas'
            AND id_event = :id_event";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id_event' => $id_event]);

        return (int) $stmt->fetchColumn();
    }

    public function buatTiket(int $id_event, int $id_pengguna, string $status): int
    {
        do {
            $kode_qr = strtoupper(bin2hex(random_bytes(4)));

            $sql = "SELECT COUNT(*) FROM tiket WHERE kode_qr = :kode_qr";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['kode_qr' => $kode_qr]);

            $exists = $stmt->fetchColumn() > 0;
        } while ($exists);

        $sql = "INSERT INTO tiket (
            id_event,
            id_pengguna,
            kode_qr,
            status_bayar,
            tanggal_daftar
        ) VALUES (
            :id_event,
            :id_pengguna,
            :kode_qr,
            :status_bayar,
            CURRENT_TIMESTAMP
        )
        RETURNING id_tiket";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'id_event' => $id_event,
            'id_pengguna' => $id_pengguna,
            'kode_qr' => $kode_qr,
            'status_bayar' => $status
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function getTiketByUserID(int $id_pengguna)
    {
        $sql = "SELECT 
    t.*,
    kh.id_kehadiran,
    kh.id_petugas,
    CASE WHEN kh.status = 'Hadir' THEN kh.waktu_checkin END AS waktu_checkin,
    kh.status AS status_kehadiran,
    p.*,
    e.*,
    k.nama_kategori
    FROM tiket t
    LEFT JOIN kehadiran kh ON t.id_tiket = kh.id_tiket
    INNER JOIN pengguna p ON t.id_pengguna = p.id_pengguna
    INNER JOIN events e ON t.id_event = e.id_event
    INNER JOIN kategori_event k ON e.id_kategori = k.id_kategori
    WHERE t.id_pengguna = :id_pengguna";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id_pengguna' => $id_pengguna
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByKodeQr($kodeQr)
    {
        $sql = "select t.id_tiket, t.id_event, t.status_bayar, e.tanggal_selesai, e.nama_event,
                k.status as status_kehadiran, k.waktu_checkin,
                p.nama, p.email
            from tiket t
            left join kehadiran k on k.id_tiket = t.id_tiket
            inner join events e on t.id_event = e.id_event
            inner join pengguna p on p.id_pengguna = t.id_pengguna
            where t.kode_qr = :kode_qr";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':kode_qr' => $kodeQr
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Tiket hanya dikembalikan jika event-nya milik UKM admin yang bertanya.
    public function getForAdmin(int $idTiket, int $idUkm)
    {
        $sql = "select t.id_tiket, t.id_event, t.status_bayar, e.nama_event,
                p.nama, p.email, k.status as status_kehadiran
            from tiket t
            inner join events e on t.id_event = e.id_event
            inner join admin_ukm ak on e.id_pembuat = ak.id_admin_ukm
            inner join pengguna p on p.id_pengguna = t.id_pengguna
            left join kehadiran k on k.id_tiket = t.id_tiket
            where t.id_tiket = :id_tiket and ak.id_ukm = :id_ukm";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_tiket' => $idTiket, ':id_ukm' => $idUkm]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getTiketByUkmID(int $id_ukm)
    {
        $sql = "SELECT e.nama_event, t.tanggal_daftar,
        p.nama, t.status_bayar, pb.kode_pembayaran FROM tiket t
        INNER JOIN events e on t.id_event = e.id_event
        INNER JOIN admin_ukm ak on e.id_pembuat = ak.id_admin_ukm
        INNER JOIN ukm u on ak.id_ukm = u.id_ukm
        INNER JOIN pengguna p on t.id_pengguna = p.id_pengguna
        INNER JOIN pembayaran pb on t.id_tiket = pb.id_tiket
        WHERE u.id_ukm = :id_ukm";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id_ukm' => $id_ukm]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
