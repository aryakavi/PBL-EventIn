<?php
require_once __DIR__ . '/../models/Event.php';
require_once __DIR__ . '/../models/Ukm.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Tiket.php';
class DashboardController
{
    private Ukm $ukmModel;
    private User $pesertaModel;
    private Event $eventModel;
    private Tiket $tiketModel;

    public function __construct(PDO $pdo)
    {
        $this->ukmModel = new Ukm($pdo);
        $this->pesertaModel = new User($pdo);
        $this->eventModel = new Event($pdo);
        $this->tiketModel = new Tiket($pdo);
    }

    public function index(): array|null
    {
        $totalPeserta = $this->pesertaModel->countPesertaMhs();
        $totalEvent = $this->eventModel->countEvent();
        $totalUKM = $this->ukmModel->countUKM();

        return [
            [$totalPeserta, 'Peserta Aktif'],
            [$totalEvent, 'Event Terdaftar'],
            [$totalUKM, 'Organisasi Kampus'],
        ];
    }

    public function recentEvent(): array|null
    {
        return $this->eventModel->mostRecentEvent();
    }

    public function getUkm(): array|null
    {
        return $this->ukmModel->getUkmEvent();
    }

    public function fetchDashboardAdmin()
    {
        if (!isset($_SESSION['user'])) {
            header('Location: ?page=login');
            exit;
        }

        if ($_SESSION['user']['role'] !== 'admin') {
            http_response_code(403);
            header('Location: ./');
            exit;
        };

        $kpi = [
            ['label' => 'Total Event',       'nilai' =>  $this->ukmModel->countUkmEvent($_SESSION['user']['id_ukm']),           'tren' => '+4 event baru bulan ini',     'arah' => 'up'],
            ['label' => 'Total Peserta',     'nilai' =>  $this->ukmModel->countPendaftarUkm($_SESSION['user']['id_ukm']),        'tren' => '+12% pendaftar baru',         'arah' => 'up'],
            ['label' => 'Pendapatan', 'nilai' =>  'Rp'.format_angka($this->ukmModel->countPendapatanUkm($_SESSION['user']['id_ukm'])), 'tren' => '+8.4% vs target',             'arah' => 'up'],
            ['label' => 'Event Aktif',       'nilai' => $this->ukmModel->countEventUkmAktif($_SESSION['user']['id_ukm']),            'tren' => '3 memerlukan absensi hari ini', 'arah' => 'down'],
        ];

        $aktivitas = [];
        $getAktivitas = $this->tiketModel->getTiketByUkmID($_SESSION['user']['id_ukm']);
        foreach ($getAktivitas as $ak) {
            $status=$ak['harga']==0?'Gratis':$ak['status_bayar'];
            $aktivitas[] = [
                'event' => $ak['nama_event'],
                'tanggal' => format_tanggal($ak['tanggal_daftar']),
                'peserta' => $ak['nama'],
                'status' => $status,
                'kode_pembayaran' => $ak['kode_pembayaran']??null
            ];
        }
        require_once __DIR__ . '/../views/admin/index.php';
    }
}
