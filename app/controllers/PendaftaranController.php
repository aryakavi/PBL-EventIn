<?php
require_once __DIR__ . '/../models/Tiket.php';
require_once __DIR__ . '/../models/Kehadiran.php';
require_once __DIR__ . '/../models/Verifikasi.php';
class PendaftaranController
{
    private Tiket $tiketModel;
    private Event $eventModel;
    private Verifikasi $verifikasiModel;

    public function __construct(PDO $pdo)
    {
        $this->tiketModel = new Tiket($pdo);
        $this->eventModel = new Event($pdo);
        $this->verifikasiModel = new Verifikasi($pdo);
    }

    public function pesanTiket(int $id_event, int $id_pengguna, string $status)
    {
        $thisEvent = $this->eventModel->getEventById($id_event);
        $tanggal = format_tanggal($thisEvent['tanggal_mulai']) == format_tanggal($thisEvent['tanggal_selesai']) ?
            format_tanggal($thisEvent['tanggal_mulai']) . ' (' . format_jam($thisEvent['tanggal_mulai']) . ' - ' . format_jam($thisEvent['tanggal_selesai']) . ')' :
            format_tanggal_jam($thisEvent['tanggal_mulai']) . ' - ' . format_tanggal_jam($thisEvent['tanggal_selesai']);
        $transaksiKonfirmasi = [
            'nomor'   => '- (Transaksi dibatalkan)',
            'event'   => $thisEvent['nama_event'],
            'tiket'   => 'Scan Barcode Absensi',
            'waktu'   => $tanggal,
            'tempat'  => $thisEvent['lokasi'],
            'metode'  => 'Upload Bukti Pembayaran',
            'tanggal' =>  format_tanggal_jam(date('Y-m-d H:i:s')),
            'total'   => 'Rp.' . format_angka($thisEvent['harga']),
        ];
        $validate = $this->tiketModel->validateTiketUser($id_event, $id_pengguna);
        if ($validate != null) {
            return [
                "success" => false,
                "message" => "Anda sudah memiliki tiket event ini",
                "detail" => $transaksiKonfirmasi
            ];
        }
        if (!in_array($status, ['Lunas', 'Menunggu'], true)) {
            return [
                "success" => false,
                "message" => "Status pembayaran tidak valid",
                "detail" => $transaksiKonfirmasi
            ];
        }


        $terdaftar = $this->tiketModel->countJumlahPendaftar($id_event);
        $event = $this->eventModel->getEventById($id_event);
        $kuota = (int)$event['kuota'];
        if ($terdaftar >= $kuota) {
            return [
                "success" => false,
                "message" => "Kuota sudah penuh",
                "detail" => $transaksiKonfirmasi
            ];
        }

        $tiket = $this->tiketModel->buatTiket(
            $id_event,
            $id_pengguna,
            $status
        );
        $transaksiKonfirmasi['nomor'] = $tiket['kode_qr'];

        return [
            "success" => true,
            "status" => $status,
            "message" => $status == 'Menunggu' ? 'Pendaftaran berhasil, tunggu verifikasi admin' : 'Pendaftaran berhasil, silahkan buka barcode tiket anda',
            "id_tiket" => $tiket['id_tiket'],
            "detail" => $transaksiKonfirmasi
        ];
    }

    public function fetchHalamanTiket(int $id_pengguna)
    {
        return $this->tiketModel->getTiketByUserID($id_pengguna);
    }

    /**
     * Unduh E-Tiket dalam bentuk PDF (QR + kode unik).
     * Hanya untuk tiket milik peserta yang login dan sudah lunas.
     */
    public function unduhTiket(int $id_tiket): void
    {
        if (!isset($_SESSION['user']['id_pengguna'])) {
            header('Location: ?page=login');
            exit;
        }

        $id_pengguna = (int) $_SESSION['user']['id_pengguna'];
        $tiket = $id_tiket > 0
            ? $this->tiketModel->getTiketSiapUnduh($id_tiket, $id_pengguna)
            : false;

        if (!$tiket) {
            $_SESSION['flash_tiket'] = [
                'success' => false,
                'message' => 'Tiket tidak ditemukan atau bukan milik akun Anda.'
            ];
            header('Location: ?page=tiket');
            exit;
        }

        if (($tiket['status_bayar'] ?? '') !== 'Lunas') {
            $_SESSION['flash_tiket'] = [
                'success' => false,
                'message' => 'E-Tiket baru bisa diunduh setelah pembayaran diverifikasi (status Lunas).'
            ];
            header('Location: ?page=tiket');
            exit;
        }

        require __DIR__ . '/../views/tiket-pdf.php';
    }

    public function fetchHalamanQr($id_ukm, ?int $idEvent = null)
    {
        $daftarQrEvent = $this->eventModel->getEventByIdUkm($id_ukm);
        $this->verifikasiModel->kedaluwarsakanToken((int) $id_ukm);
        $presensi = $this->verifikasiModel->getLatestPerUkm($id_ukm, $idEvent);
        $presensiTerkini = [];
        foreach ($presensi as $p) {
            $kata = preg_split('/\s+/', trim($p['nama']));
            $inisial = '';
            foreach (array_slice($kata, 0, 2) as $k) {
                $inisial .= mb_substr($k, 0, 1);
            }
            $presensiTerkini[] = [
                'id_tiket' => (int) $p['id_tiket'],
                'inisial' => $inisial,
                'nama' => $p['nama'],
                'waktu' => date('H:i', strtotime($p['waktu_checkin'])),
                'status' => $p['status'],
                'metode' => $p['metode'],
                'email_status' => $p['email_status'],
            ];
        }

        $totalHadir = 0;
        $totalPendaftar = 0;
        if ($idEvent !== null) {
            $totalHadir = $this->verifikasiModel->hitungHadir($idEvent);
            $totalPendaftar = $this->tiketModel->countJumlahPendaftar($idEvent);
        }
        $belumHadir = max(0, $totalPendaftar - $totalHadir);
        $persen = $totalPendaftar > 0 ? round($totalHadir / $totalPendaftar * 100, 1) : 0;
        $kpiQr = [
            ['label' => 'Total Hadir', 'nilai' => (string) $totalHadir, 'tren' => $persen . '% tingkat kehadiran', 'arah' => 'up'],
            ['label' => 'Belum Hadir', 'nilai' => (string) $belumHadir, 'tren' => 'Dari ' . $totalPendaftar . ' tiket lunas', 'arah' => 'down'],
            ['label' => 'Persentase Kehadiran', 'nilai' => $persen . '%', 'tren' => 'Hanya status Hadir yang dihitung', 'arah' => 'up'],
        ];

        $flash = $_SESSION['flash_absensi'] ?? null;
        unset($_SESSION['flash_absensi']);

        require __DIR__ . '/../views/admin/qr.php';
    }
}
