<?php
require_once __DIR__ . '/../models/Event.php';
require_once __DIR__ . '/../models/Ukm.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Tiket.php';

class LaporanController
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

    public function fetchHalamanLaporan(int $id_ukm)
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

        $dataTiket = $this->tiketModel->getTiketByUkmID($id_ukm);
        $rincianLaporan = [];
        foreach ($dataTiket as $t) {
            if ($t['id_kehadiran'] !== null) {
                $kehadiran = 'Hadir';
            } elseif (strtotime($t['tanggal_selesai']) >= strtotime(date('Y-m-d'))) {
                $kehadiran = 'Belum Hadir';
            } else {
                $kehadiran = 'Tidak Hadir';
            }
            $rincianLaporan[] = [
                'nama' => $t['nama'],
                'email' => $t['email'],
                'status' => $t['status_bayar'],
                'kehadiran' => $kehadiran,
                'event' => $t['id_event'],
                'tanggal' => date('Y-m-d', strtotime($t['tanggal_mulai']))
            ];
        }
        $pendaftar = (int) $this->ukmModel->countPendaftarUkm($id_ukm);
        $hadir = (int) $this->ukmModel->countAbsensiUkm($id_ukm);
        $jumlahEvent = (int) $this->ukmModel->countUkmEvent($id_ukm);
        $transaksiLunas = $this->ukmModel->countTransaksiLunasUkm($id_ukm);
        $persenHadir = $pendaftar > 0 ? round(($hadir / $pendaftar) * 100) : 0;

        $kpiLaporan = [
            ['label' => 'Total Pendaftar',   'nilai' => $pendaftar, 'tren' => 'Dari ' . $jumlahEvent . ' event terselenggara', 'arah' => $pendaftar > 0 ? 'up' : 'down'],
            ['label' => 'Total Hadir',       'nilai' => $hadir,     'tren' => $persenHadir . '% konversi kehadiran',          'arah' => $hadir > 0 ? 'up' : 'down'],
            ['label' => 'Total Pendapatan',  'nilai' => 'Rp.' . format_angka($this->ukmModel->countPendapatanUkm($id_ukm)), 'tren' => $transaksiLunas . ' transaksi lunas', 'arah' => $transaksiLunas > 0 ? 'up' : 'down'],
            ['label' => 'Tingkat Kehadiran', 'nilai' => $persenHadir . '%', 'tren' => $hadir . ' dari ' . $pendaftar . ' pendaftar hadir', 'arah' => $persenHadir > 0 ? 'up' : 'down'],
        ];
        $eventLaporan = $this->eventModel->getEventByIdUkm($id_ukm);
        $tanggal = $_GET['tanggal'] ?? $_POST['tanggal'] ?? '';
        $event = $_GET['event'] ?? $_POST['event'] ?? '';

        $rincianFiltered = array_values(array_filter($rincianLaporan, function ($row) use ($tanggal, $event) {
            if ($tanggal !== '' && $row['tanggal'] !== $tanggal) {
                return false;
            }

            if ($event !== '' && (string) $row['event'] !== (string) $event) {
                return false;
            }

            return true;
        }));


        if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
            require __DIR__ . '/../views/admin/export-laporan-pdf.php';
            exit;
        }
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="laporan-eventin.csv"');

            $output = fopen('php://output', 'w');

            // BOM agar karakter UTF-8 terbaca dengan benar di Excel
            fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($output, [
                'Nama',
                'Email Kampus',
                'Status Pembayaran',
                'Kehadiran',
                'Tanggal'
            ], ';');

            foreach ($rincianFiltered as $row) {
                fputcsv($output, [
                    $row['nama'],
                    $row['email'],
                    $row['status'],
                    $row['kehadiran'],
                    $row['tanggal']
                ], ';');
            }

            fclose($output);
            exit;
        }

        require __DIR__ . '/../views/admin/laporan.php';
    }
}
