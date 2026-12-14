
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
        $sql = "SELECT COALESCE(COUNT(*)) AS total
            FROM tiket
            WHERE status_bayar = 'Lunas'
            AND id_event = :id_event";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id_event' => $id_event]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Jumlah pendaftar (Lunas) untuk SEMUA event milik satu UKM dalam satu
     * query. Dipakai daftar event admin supaya tidak terjadi N+1: dulu
     * countJumlahPendaftar() dipanggil di dalam loop per event.
     *
     * @return array<int,int> id_event => jumlah pendaftar
     */
    public function countPendaftarPerEvent(int $id_ukm): array
    {
        $sql = "SELECT t.id_event, COUNT(*) AS total
                FROM tiket t
                INNER JOIN events e    ON t.id_event = e.id_event
                INNER JOIN admin_ukm ak ON e.id_pembuat = ak.id_admin_ukm
                WHERE ak.id_ukm = :id_ukm
                  AND t.status_bayar = 'Lunas'
                GROUP BY t.id_event";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id_ukm' => $id_ukm]);

        $hasil = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $hasil[(int) $row['id_event']] = (int) $row['total'];
        }

        return $hasil;
    }

    public function buatTiket(int $id_event, int $id_pengguna, string $status): array
    {
        do {
            $kode_qr = strtoupper(bin2hex(random_bytes(4)));

            $sql = "SELECT COUNT(*) FROM tiket WHERE kode_qr = :kode_qr";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['kode_qr' => $kode_qr]);

            $exists = $stmt->fetchColumn() > 0;
        } while ($exists);

        $sql = "CALL proses_pendaftaran(
    :id_event,
    :id_pengguna,
    :kode_qr,
    :status_bayar,
    NULL
)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id_event' => $id_event,
            'id_pengguna' => $id_pengguna,
            'kode_qr' => $kode_qr,
            'status_bayar' => $status
        ]);

        $id_tiket = $id_tiket = $this->pdo
            ->query("SELECT currval(pg_get_serial_sequence('tiket', 'id_tiket'))")
            ->fetchColumn();

        return [
            "id_tiket" => (int) $id_tiket,
            "kode_qr" => $kode_qr
        ];
    }

    public function getTiketByUserID(int $id_pengguna)
    {
        $sql = "SELECT 
    t.*,
    kh.id_kehadiran,
    kh.id_petugas,
    kh.waktu_checkin,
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

    /**
     * Ambil satu tiket milik peserta tertentu beserta data pendukung
     * untuk dicetak menjadi E-Tiket PDF.
     */
    public function getTiketSiapUnduh(int $id_tiket, int $id_pengguna): array|false
    {
        $sql = "SELECT
            t.id_tiket,
            t.kode_qr,
            t.status_bayar,
            t.tanggal_daftar,
            p.nama,
            p.email,
            p.nim,
            p.no_hp,
            e.nama_event,
            e.tanggal_mulai,
            e.tanggal_selesai,
            e.lokasi,
            e.harga,
            e.poster,
            k.nama_kategori,
            u.nama_ukm,
            u.singkatan,
            pb.kode_pembayaran,
            pb.waktu_unggah,
            pg.order_id,
            pg.gross_amount,
            kh.waktu_checkin
        FROM tiket t
        INNER JOIN pengguna p ON t.id_pengguna = p.id_pengguna
        INNER JOIN events e ON t.id_event = e.id_event
        LEFT JOIN kategori_event k ON e.id_kategori = k.id_kategori
        LEFT JOIN admin_ukm ak ON e.id_pembuat = ak.id_admin_ukm
        LEFT JOIN ukm u ON ak.id_ukm = u.id_ukm
        LEFT JOIN pembayaran pb ON pb.id_tiket = t.id_tiket
        LEFT JOIN pembayaran_gateway pg ON pg.id_tiket = t.id_tiket
        LEFT JOIN kehadiran kh ON kh.id_tiket = t.id_tiket
        WHERE t.id_tiket = :id_tiket
        AND t.id_pengguna = :id_pengguna
        LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id_tiket' => $id_tiket,
            'id_pengguna' => $id_pengguna
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getByKodeQr($kodeQr)
    {
        $sql = "select t.id_tiket, t.id_event, t.status_bayar, k.waktu_checkin, e.tanggal_selesai
            from tiket t
            left join kehadiran k on k.id_tiket = t.id_tiket
            inner join events e on t.id_event = e.id_event
            where kode_qr = :kode_qr";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':kode_qr' => $kodeQr
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getTiketByUkmID(int $id_ukm)
    {
        $sql = "SELECT e.id_event, e.nama_event, e.tanggal_mulai, e.tanggal_selesai,
         t.tanggal_daftar, e.harga, p.nama, p.email, k.id_kehadiran,
        t.status_bayar, pb.kode_pembayaran FROM tiket t
        INNER JOIN events e on t.id_event = e.id_event
        INNER JOIN admin_ukm ak on e.id_pembuat = ak.id_admin_ukm
        INNER JOIN ukm u on ak.id_ukm = u.id_ukm
        INNER JOIN pengguna p on t.id_pengguna = p.id_pengguna
        LEFT JOIN pembayaran pb on t.id_tiket = pb.id_tiket
        LEFT JOIN kehadiran k on k.id_tiket = t.id_tiket 
        WHERE u.id_ukm = :id_ukm";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id_ukm' => $id_ukm]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function validateTiketUser(int $id_event, int $id_pengguna)
    {
        $sql = "SELECT id_tiket FROM tiket 
        WHERE id_pengguna=:id_pengguna AND id_event=:id_event";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id_pengguna' => $id_pengguna,
            'id_event' => $id_event
        ]);
        return $stmt->fetchColumn();
    }

    public function getTiketByEventUser(int $id_event, int $id_pengguna)
    {
        $sql = "SELECT id_tiket, status_bayar
            FROM tiket
            WHERE id_event = :id_event
            AND id_pengguna = :id_pengguna";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id_event' => $id_event,
            'id_pengguna' => $id_pengguna
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
