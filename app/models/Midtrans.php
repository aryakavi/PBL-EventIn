
<?php

require_once __DIR__ . '/../../includes/midtrans.php';

class Midtrans
{
    private $serverKey;
    private $baseUrl;

    public function __construct()
    {
        global $midtrans;

        $this->serverKey = $midtrans['server_key'];
        $this->baseUrl = $midtrans['base_url'];
    }

    public function buatTransaksiQris(string $orderId, int $grossAmount): array
    {
        $url = $this->baseUrl . '/v2/charge';

        $data = [
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $grossAmount
            ]
        ];

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Basic ' . base64_encode($this->serverKey . ':')
            ]
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        if ($response === false) {
            throw new Exception('Gagal menghubungi Midtrans: ' . $error);
        }

        $result = json_decode($response, true);

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new Exception(
                $result['status_message'] ?? 'Transaksi Midtrans gagal dibuat.'
            );
        }

        return $result;
    }


    public function simpanTransaksiQris(PDO $pdo, int $idTiket, string $orderId, int $grossAmount): array
    {
        $response = $this->buatTransaksiQris($orderId, $grossAmount);

        $sql = "INSERT INTO pembayaran_gateway
            (id_tiket, order_id, gross_amount, transaction_status, raw_response, created_at)
            VALUES (:id_tiket, :order_id, :gross_amount, :transaction_status, :raw_response, NOW())";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':id_tiket' => $idTiket,
            ':order_id' => $orderId,
            ':gross_amount' => $grossAmount,
            ':transaction_status' => $response['transaction_status'] ?? 'pending',
            ':raw_response' => json_encode($response)
        ]);

        return $response;
    }


    public function cekStatusTransaksi(string $orderId): array
    {
        $url = $this->baseUrl . '/v2/' . urlencode($orderId) . '/status';

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPGET => true,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Authorization: Basic ' . base64_encode($this->serverKey . ':')
            ],
            CURLOPT_TIMEOUT => 30
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        if ($response === false) {
            throw new Exception('Gagal mengecek status Midtrans: ' . $error);
        }

        $result = json_decode($response, true);

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new Exception(
                $result['status_message'] ?? 'Gagal mendapatkan status transaksi.'
            );
        }

        return $result;
    }
}
