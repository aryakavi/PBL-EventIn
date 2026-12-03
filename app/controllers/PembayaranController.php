<?php
require_once __DIR__ . '/../models/Event.php';
require_once __DIR__ . '/../models/RekeningUkm.php';
require_once __DIR__ . '/../models/Storage.php';
require_once __DIR__ . '/../models/Pembayaraan.php';
require_once __DIR__ . '/../models/Tiket.php';
class PembayaranController
{
    private Event $eventModel;
    private RekeningUkm $rekeningModel;
    private Storage $storageModel;
    private Pembayaraan $pembayaranModel;
    private Tiket $tiketModel;
    public function __construct(PDO $pdo)
    {
        $this->eventModel = new Event($pdo);
        $this->rekeningModel = new RekeningUkm($pdo);
        $this->pembayaranModel = new Pembayaraan($pdo);
        $this->storageModel = new Storage();
        $this->tiketModel = new Tiket($pdo);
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
                    'jumlah' => 'Rp'.format_angka($p['harga']),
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
                        'message' => 'kuota ppemuh'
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
}
