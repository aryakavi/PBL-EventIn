<?php
require_once __DIR__ . '/../models/Tiket.php';
require_once __DIR__ . '/../models/Kehadiran.php';
require_once __DIR__ . '/../models/Verifikasi.php';
class PendaftaranController
{
    private Tiket $tiketModel;
    private Event $eventModel;
    private Kehadiran $kehadiranModel;
    private Verifikasi $verifikasiModel;
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->tiketModel = new Tiket($pdo);
        $this->eventModel = new Event($pdo);
        $this->kehadiranModel = new Kehadiran($pdo);
        $this->verifikasiModel = new Verifikasi($pdo);
        $this->pdo = $pdo;
    }

    public function pesanTiket(int $id_event, int $id_pengguna, string $status)
    {

        if (!in_array($status, ['Lunas', 'Menunggu'], true)) {
            return [
                "success" => false,
                "message" => "Status pembayaran tidak valid"
            ];
        }

        $terdaftar = $this->tiketModel->countJumlahPendaftar($id_event);
        $event = $this->eventModel->getEventById($id_event);
        $kuota = (int)$event['kuota'];
        if ($terdaftar >= $kuota) {
            return [
                "success" => false,
                "message" => "Kuota sudah penuh"
            ];
        }

        $id_tiket = $this->tiketModel->buatTiket(
            $id_event,
            $id_pengguna,
            $status
        );

        return [
            "success" => true,
            "status" => $status,
            "message" => "Pendaftaran berhasil",
            "id_tiket" => $id_tiket
        ];
    }

    public function fetchHalamanTiket(int $id_pengguna)
    {
        return $this->tiketModel->getTiketByUserID($id_pengguna);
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
