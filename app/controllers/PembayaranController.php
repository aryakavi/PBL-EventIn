<?php
require_once __DIR__ . '/../models/Event.php';
require_once __DIR__ . '/../models/RekeningUkm.php';
require_once __DIR__ . '/../models/Storage.php';
require_once __DIR__ . '/../models/Pembayaraan.php';
require_once __DIR__ . '/../models/Tiket.php';
require_once __DIR__ . '/../models/Midtrans.php';
class PembayaranController
{
    private Event $eventModel;
    private RekeningUkm $rekeningModel;
    private Storage $storageModel;
    private Pembayaraan $pembayaranModel;
    private Tiket $tiketModel;
    private Midtrans $midtransModel;
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->eventModel = new Event($pdo);
        $this->rekeningModel = new RekeningUkm($pdo);
        $this->pembayaranModel = new Pembayaraan($pdo);
        $this->storageModel = new Storage();
        $this->tiketModel = new Tiket($pdo);
        $this->midtransModel = new Midtrans();
        $this->pdo = $pdo;
    }

    public function fetchHalamanPembayaran(int $id_event)
    {

        $event = $this->eventModel->getEventById($id_event);
        $ringkasanPesanan = [
            'judul'    => $event['nama_event'],
            'tiket'    => '1x Tiket Akses Mandiri Utama',
            'subtotal' => $event['harga'],
            'total'    => $event['harga'],
        ];

        $rekInfo = $this->rekeningModel->getRekeningPerUkm($event['id_ukm']);
        return [
            'ringkasanPesanan' => $ringkasanPesanan,
            'rekInfo' => $rekInfo,
            'event' => $event
        ];
    }

    public function addPembayaran(int $id_tiket)
    {
        $bukti = $this->storageModel->upload($_FILES['bukti'], 'bukti_pembayaran');
        $result = $this->pembayaranModel->tambahPembayaran($id_tiket, $bukti);
        if ($result) {
            return [
                "success" => true,
                "message" => "pembayaran berhasil"
            ];
        }
        return [
            "success" => false,
            "message" => "pembayaran gagal"
        ];
    }

    public function fetchPembayaranAdmin(int $id_ukm)
    {
        if (!isset($_SESSION['user'])) {
            header('Location: ?page=login');
            exit;
        }

        if ($_SESSION['user']['role'] !== 'admin') {
            http_response_code(403);
            header('Location: ./');
            exit;
        }
        $pembayaran = $this->pembayaranModel->getPembayaranPerUkm($id_ukm);
        $daftarPembayaran = [];
        foreach ($pembayaran as $p) {
            $daftarPembayaran[] =
                [
                    'id' => $p['kode_pembayaran'],
                    'peserta' => $p['nama'],
                    'event' => $p['nama_event'],
                    'jumlah' => 'Rp' . format_angka($p['harga']),
                    'status' => $p['status_bayar'],
                    'metode' => 'Pembayaran Digital',
                    'waktu' => format_tanggal_jam($p['waktu_unggah']),
                    'berkas' => $this->storageModel->getImage($p['bukti_pembayaran']),
                    'id_pembayaran' => $p['id_pembayaran'],
                    'id_tiket' => $p['id_tiket'],
                ];
        }
        require __DIR__ . '/../views/admin/pembayaran.php';
    }

    public function konfirmasiPembayaran(int $id_tiket,  bool $terima)
    {
        try {
            if ($terima) {
                $id_event = $this->eventModel->getIdEventByIdTiket($id_tiket);
                $terdaftar = $this->tiketModel->countJumlahPendaftar($id_event);
                $event = $this->eventModel->getEventById($id_event);
                $kuota = (int)$event['kuota'];
                if ($terdaftar >= $kuota) {
                    $_SESSION['konfirmasi'] = [
                        'success' => false,
                        'message' => 'kuota penuh'
                    ];
                }
                $result = $this->pembayaranModel->terimaPembayaran($id_tiket);
            } else {
                $result = $this->pembayaranModel->tolakPembayaran($id_tiket);
            }

            if (!$result) {
                $_SESSION['konfirmasi'] = [
                    'success' => false,
                    'message' => 'Pembayaran tidak ditemukan atau sudah diproses sebelumnya.'
                ];
            }

            $_SESSION['konfirmasi'] = [
                'success' => true,
                'message' => $terima
                    ? 'Pembayaran berhasil diverifikasi.'
                    : 'Pembayaran berhasil ditolak.'
            ];
        } catch (PDOException $e) {
            $_SESSION['konfirmasi'] = [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
        header('Location: ?page=admin/pembayaran');
    }


    public function buatPembayaranQris(int $id_event, int $id_pengguna): array
    {
        try {
            // Pastikan peserta belum memiliki tiket event ini
            $validate = $this->tiketModel->validateTiketUser(
                $id_event,
                $id_pengguna
            );

            if ($validate != null) {
                throw new Exception('Anda sudah memiliki tiket event ini.');
            }

            $event = $this->eventModel->getEventById($id_event);

            if (!$event) {
                throw new Exception('Event tidak ditemukan.');
            }

            $grossAmount = (int) round((float) $event['harga']);

            // ID event dan pengguna disimpan di order_id
            $orderId = 'EVT-' . $id_event . '-' . $id_pengguna . '-' .
                bin2hex(random_bytes(4));

            // Hanya membuat transaksi di Midtrans, belum menyimpan ke database
            $response = $this->midtransModel->buatTransaksiQris(
                $orderId,
                $grossAmount
            );

            $qrCodeUrl = null;

            foreach ($response['actions'] ?? [] as $action) {
                if (in_array(
                    $action['name'] ?? '',
                    ['generate-qr-code-v2', 'generate-qr-code'],
                    true
                )) {
                    $qrCodeUrl = $action['url'] ?? null;

                    if ($qrCodeUrl) {
                        break;
                    }
                }
            }

            if (!$qrCodeUrl) {
                throw new Exception('URL QRIS tidak ditemukan dari respons Midtrans.');
            }

            return [
                'success' => true,
                'message' => 'QRIS berhasil dibuat.',
                'order_id' => $orderId,
                'qr_code_url' => $qrCodeUrl
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    public function prosesWebhookMidtrans(array $notification): array
    {
        try {
            $orderId = $notification['order_id'] ?? '';

            if (!preg_match('/^EVT-(\d+)-(\d+)-([a-f0-9]{8})$/', $orderId, $matches)) {
                return [
                    'success' => true,
                    'message' => 'Notifikasi diabaikan karena bukan transaksi EventIn.'
                ];
            }

            $id_event = (int) $matches[1];
            $id_pengguna = (int) $matches[2];

            // Verifikasi langsung ke Midtrans.
            $response = $this->midtransModel->cekStatusTransaksi($orderId);

            if (($response['order_id'] ?? '') !== $orderId) {
                throw new Exception('Order ID tidak cocok.');
            }

            if (($response['transaction_status'] ?? '') !== 'settlement') {
                return [
                    'success' => true,
                    'message' => 'Pembayaran belum berstatus settlement.'
                ];
            }

            if (($response['payment_type'] ?? '') !== 'qris') {
                throw new Exception('Metode pembayaran tidak valid.');
            }

            $event = $this->eventModel->getEventById($id_event);

            if (!$event) {
                throw new Exception('Event tidak ditemukan.');
            }

            $grossAmount = (int) round((float) $event['harga']);
            $paidAmount = (int) round((float) ($response['gross_amount'] ?? 0));

            if ($paidAmount !== $grossAmount) {
                throw new Exception('Nominal pembayaran tidak sesuai.');
            }

            $this->pdo->beginTransaction();

            // Cegah pemrosesan order yang sama lebih dari sekali.
            $sql = "SELECT id_pembayaran_gateway
                FROM pembayaran_gateway
                WHERE order_id = :order_id";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['order_id' => $orderId]);

            if ($stmt->fetchColumn()) {
                $this->pdo->commit();

                return [
                    'success' => true,
                    'message' => 'Pembayaran sudah diproses sebelumnya.'
                ];
            }

            // Cek apakah peserta sudah mempunyai tiket.
            $tiketLama = $this->tiketModel->getTiketByEventUser(
                $id_event,
                $id_pengguna
            );

            if ($tiketLama) {
                $this->pdo->rollBack();

                return [
                    'success' => true,
                    'message' => 'Peserta sudah memiliki tiket. Tiket baru tidak dibuat.'
                ];
            }

            // Periksa kuota sebelum membuat tiket.
            if ($this->tiketModel->countJumlahPendaftar($id_event) >= (int) $event['kuota']) {
                throw new Exception('Kuota event sudah penuh.');
            }

            // Buat tiket dan simpan transaksi dalam satu database transaction.
            $tiket = $this->tiketModel->buatTiket(
                $id_event,
                $id_pengguna,
                'Lunas'
            );

            $this->pembayaranModel->simpanPembayaranGateway(
                $tiket['id_tiket'],
                $orderId,
                $grossAmount,
                $response
            );

            $this->pdo->commit();

            return [
                'success' => true,
                'message' => 'Pembayaran berhasil diproses.',
                'id_tiket' => $tiket['id_tiket']
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    public function cekStatusQris(string $order_id, int $id_pengguna)
    {
        $tiket = $this->pembayaranModel->cekTiketDariOrderId(
            $order_id,
            $id_pengguna
        );

        return [
            'success' => true,
            'paid' => (bool) $tiket
        ];
    }
}
