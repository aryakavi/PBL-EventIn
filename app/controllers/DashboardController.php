<?php
require_once __DIR__ . '/../models/Event.php';
require_once __DIR__ . '/../models/Ukm.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Tiket.php';
require_once __DIR__ . '/../models/Cache.php';
class DashboardController
{
    private PDO $pdo;
    private Ukm $ukmModel;
    private User $pesertaModel;
    private Event $eventModel;
    private Tiket $tiketModel;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->ukmModel = new Ukm($pdo);
        $this->pesertaModel = new User($pdo);
        $this->eventModel = new Event($pdo);
        $this->tiketModel = new Tiket($pdo);
    }

    /**
     * Statistik hero landing page.
     *
     * Tiga COUNT dulu dikirim sebagai tiga round-trip terpisah ke database.
     * Sekarang satu query, ditambah cache 60 detik: angka ini tidak perlu
     * real-time, dan satu round-trip ke Supabase jauh lebih mahal daripada
     * hitungannya sendiri.
     */
    public function index(): array|null
    {
        return Cache::ingat('statistik-home', 60, function () {
            $sql = "SELECT
                        (SELECT COUNT(*) FROM pengguna
                          WHERE role = 'pengguna' AND nim IS NOT NULL) AS peserta,
                        (SELECT COUNT(*) FROM events) AS event,
                        (SELECT COUNT(*) FROM ukm)    AS ukm";

            $row = $this->pdo->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];

            return [
                [(int) ($row['peserta'] ?? 0), 'Peserta Aktif'],
                [(int) ($row['event'] ?? 0), 'Event Terdaftar'],
                [(int) ($row['ukm'] ?? 0), 'Organisasi Kampus'],
            ];
        });
    }

    public function recentEvent(): array|null
    {
        return $this->eventModel->mostRecentEvent();
    }

    public function getUkm(): array|null
    {
        // Daftar organisasi + jumlah event-nya nyaris statis; cache 60 detik
        // menghilangkan satu query GROUP BY pada setiap kunjungan landing.
        return Cache::ingat('ukm-home', 60, function () {
            return $this->ukmModel->getUkmEvent();
        });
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

        $idUkm = (int) $_SESSION['user']['id_ukm'];
        $eventBulanIni = $this->ukmModel->countEventUkmBulanIni($idUkm);
        $pendaftarBulanIni = $this->ukmModel->countPendaftarUkmBulanIni($idUkm);
        $transaksiLunas = $this->ukmModel->countTransaksiLunasUkm($idUkm);
        $eventBerlangsung = $this->ukmModel->countEventUkmBerlangsung($idUkm);

        $kpi = [
            ['label' => 'Total Event',   'nilai' => $this->ukmModel->countUkmEvent($idUkm),                 'tren' => $eventBulanIni . ' event bulan ini',             'arah' => $eventBulanIni > 0 ? 'up' : 'down'],
            ['label' => 'Total Peserta', 'nilai' => $this->ukmModel->countPendaftarUkm($idUkm),            'tren' => $pendaftarBulanIni . ' pendaftar baru bulan ini', 'arah' => $pendaftarBulanIni > 0 ? 'up' : 'down'],
            ['label' => 'Pendapatan',    'nilai' => 'Rp' . format_angka($this->ukmModel->countPendapatanUkm($idUkm)), 'tren' => $transaksiLunas . ' transaksi lunas', 'arah' => $transaksiLunas > 0 ? 'up' : 'down'],
            ['label' => 'Event Aktif',   'nilai' => $this->ukmModel->countEventUkmAktif($idUkm),           'tren' => $eventBerlangsung . ' event sedang berlangsung',  'arah' => $eventBerlangsung > 0 ? 'up' : 'down'],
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
