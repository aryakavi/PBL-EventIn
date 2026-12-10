<?php
class Pembayaraan
{
    private PDO $pdo;
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }
    public function tambahPembayaran(int $id_tiket, string $bukti_pembayaran): bool
    {
        $query = "INSERT INTO pembayaran (
                id_tiket,
                bukti_pembayaran, 
                kode_pembayaran
              ) VALUES (
                :id_tiket,
                :bukti_pembayaran,
                :kode_pembayaran
              )";
        $stmt = $this->pdo->prepare($query);
        do {
            $kode = 'Tx-' . random_int(10000000, 99999999);

            try {
                return $stmt->execute([
                    ':id_tiket' => $id_tiket,
                    ':bukti_pembayaran' => $bukti_pembayaran,
                    ':kode_pembayaran' => $kode
                ]);
            } catch (PDOException $e) {
                if ($e->getCode() !== '23505') {
                    throw $e;
                }
            }
        } while (true);
    }

    public function getPembayaranPerUkm(int $id_ukm)
    {
        $sql = "SELECT p.id_pembayaran, p.kode_pembayaran, p.waktu_unggah, t.status_bayar, t.id_tiket, pg.nama, 
        e.nama_event, e.harga, p.bukti_pembayaran FROM pembayaran p
        LEFT JOIN tiket t on p.id_tiket = t.id_tiket
        INNER JOIN pengguna pg on t.id_pengguna = pg.id_pengguna
        INNER JOIN events e on t.id_event = e.id_event
        INNER JOIN admin_ukm ak on e.id_pembuat = ak.id_admin_ukm
        WHERE ak.id_ukm = :id_ukm";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            "id_ukm" => $id_ukm
        ]);
        return $stmt->fetchAll();
    }

    public function terimaPembayaran(int $id_tiket)
    {
        $sql = "UPDATE tiket SET status_bayar='Lunas'
        WHERE id_tiket=:id_tiket";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            "id_tiket" => $id_tiket
        ]);
    }

    public function tolakPembayaran(int $id_tiket)
    {
        $sql = "UPDATE tiket SET status_bayar='Ditolak'
        WHERE id_tiket=:id_tiket";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            "id_tiket" => $id_tiket
        ]);
    }

    public function simpanPembayaranGateway(
        int $id_tiket,
        string $order_id,
        int $gross_amount,
        array $response
    ): bool {
        $sql = "INSERT INTO pembayaran_gateway (
                id_tiket,
                order_id,
                gross_amount,
                transaction_status,
                raw_response,
                created_at,
                paid_at
            ) VALUES (
                :id_tiket,
                :order_id,
                :gross_amount,
                :transaction_status,
                :raw_response,
                NOW(),
                NOW()
            )";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'id_tiket' => $id_tiket,
            'order_id' => $order_id,
            'gross_amount' => $gross_amount,
            'transaction_status' => 'settlement',
            'raw_response' => json_encode($response)
        ]);
    }


    public function cekTiketDariOrderId(string $order_id, int $id_pengguna)
    {
        $sql = "SELECT t.id_tiket
            FROM pembayaran_gateway pg
            INNER JOIN tiket t ON pg.id_tiket = t.id_tiket
            WHERE pg.order_id = :order_id
            AND t.id_pengguna = :id_pengguna
            LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':order_id' => $order_id,
            ':id_pengguna' => $id_pengguna
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
