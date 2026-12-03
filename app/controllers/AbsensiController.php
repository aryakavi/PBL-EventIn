<?php
require_once __DIR__ . '/../models/Verifikasi.php';
require_once __DIR__ . '/../../includes/Mailer.php';

class AbsensiController
{
    private Verifikasi $verifikasiModel;

    public function __construct(PDO $pdo)
    {
        $this->verifikasiModel = new Verifikasi($pdo);
    }

    private function gagal(string $pesan): array
    {
        return ['success' => false, 'message' => $pesan];
    }

    private function idPetugas(): ?int
    {
        $id = $_SESSION['user']['id_admin_ukm'] ?? null;
        return $id ? (int) $id : null;
    }

    private function idUkm(): ?int
    {
        $id = $_SESSION['user']['id_ukm'] ?? null;
        return $id ? (int) $id : null;
    }

    private function linkVerifikasi(string $token): string
    {
        $base = rtrim((string) getenv('APP_BASE_URL'), '/');
        if ($base === '') {
            $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
            $base = ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
            $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
            $base .= $dir;
        }
        return $base . '/?page=verifikasi&token=' . $token;
    }

    private function kirimEmail(array $tiket, string $token): bool
    {
        $html = email_verifikasi_html(
            $tiket['nama'],
            $tiket['nama_event'],
            $this->linkVerifikasi($token),
            Verifikasi::TOKEN_MENIT
        );
        $ok = (new Mailer())->kirim(
            $tiket['email'],
            $tiket['nama'],
            'Verifikasi kehadiran: ' . $tiket['nama_event'],
            $html
        );
        $this->verifikasiModel->setEmailStatus((int) $tiket['id_tiket'], $ok ? 'terkirim' : 'gagal');
        return $ok;
    }

    // Scan QR atau input manual kode tiket (satu jalur validasi yang sama).
    public function absensi($kodeQr, $idEvent)
    {
        $idPetugas = $this->idPetugas();
        if (!$idPetugas) {
            return $this->gagal('Sesi petugas tidak ditemukan.');
        }

        $kodeQr = strtoupper(trim((string) $kodeQr));
        if ($kodeQr === '') {
            return $this->gagal('Kode tiket kosong.');
        }

        $tiket = $this->verifikasiModel->getByKodeQr($kodeQr);

        if (!$tiket || $tiket['id_event'] != $idEvent) {
            return $this->gagal('Tiket tidak ditemukan untuk event ini.');
        }
        $idTiket = (int) $tiket['id_tiket'];

        if ($tiket['status_bayar'] !== 'Lunas') {
            return $this->gagal('Tiket ini belum melunasi pembayaran.');
        }
        if ($tiket['waktu_checkin'] !== null) {
            return $this->gagal('Tiket ini sudah melakukan check-in.');
        }
        if (strtotime($tiket['tanggal_selesai']) < time()) {
            return $this->gagal('Tiket ini sudah melewati waktu event.');
        }

        // Sudah ada percobaan yang masih berjalan: jangan buat token baru (hindari kerja ganda).
        if (in_array($tiket['status_verifikasi'], ['Menunggu', 'Kedaluwarsa'], true)) {
            $pesan = $tiket['status_verifikasi'] === 'Menunggu'
                ? 'Tiket ini sudah dipindai, menunggu verifikasi lokasi peserta.'
                : 'Tautan verifikasi kedaluwarsa. Tekan "Kirim ulang email" atau setujui manual.';
            return ['success' => false, 'message' => $pesan, 'id_tiket' => $idTiket, 'nama' => $tiket['nama']];
        }

        [$token, $hash] = Verifikasi::buatToken();

        try {
            if (!$this->verifikasiModel->mulaiMenunggu($idTiket, $idPetugas, $hash)) {
                return $this->gagal('Tiket sedang diproses petugas lain.');
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return $this->gagal('Terjadi kesalahan saat mencatat absensi.');
        }

        $terkirim = $this->kirimEmail($tiket, $token);

        return [
            'success' => true,
            'id_tiket' => $idTiket,
            'nama' => $tiket['nama'],
            'message' => $terkirim
                ? 'Scan berhasil. Email verifikasi dikirim ke ' . $tiket['nama'] . '.'
                : 'Scan berhasil, tetapi email gagal dikirim. Tekan "Kirim ulang email" atau setujui manual.',
        ];
    }

    public function aksiPetugas(string $aksi, int $idTiket): array
    {
        $idPetugas = $this->idPetugas();
        $idUkm = $this->idUkm();
        if (!$idPetugas || !$idUkm) {
            return $this->gagal('Sesi petugas tidak ditemukan.');
        }

        $tiket = $this->verifikasiModel->getForAdmin($idTiket, $idUkm);
        if (!$tiket) {
            return $this->gagal('Tiket tidak ditemukan.');
        }
        if ($tiket['status_bayar'] !== 'Lunas') {
            return $this->gagal('Tiket ini belum melunasi pembayaran.');
        }
        if ($tiket['waktu_checkin'] !== null || !in_array($tiket['status_verifikasi'], ['Menunggu', 'Kedaluwarsa'], true)) {
            return $this->gagal('Status tiket tidak dapat diubah.');
        }

        try {
            switch ($aksi) {
                case 'setuju':
                    $ok = $this->verifikasiModel->setujuiManual($idTiket, $idPetugas);
                    return $ok
                        ? ['success' => true, 'message' => $tiket['nama'] . ' dicatat hadir (manual).']
                        : $this->gagal('Gagal menyetujui, status sudah berubah.');

                case 'tolak':
                    $ok = $this->verifikasiModel->tolak($idTiket, $idPetugas);
                    return $ok
                        ? ['success' => true, 'message' => 'Check-in ' . $tiket['nama'] . ' ditolak. Tiket tetap aktif.']
                        : $this->gagal('Gagal menolak, status sudah berubah.');

                case 'kirim_ulang':
                    [$token, $hash] = Verifikasi::buatToken();
                    if (!$this->verifikasiModel->perbaruiToken($idTiket, $hash)) {
                        return $this->gagal('Gagal membuat tautan baru, status sudah berubah.');
                    }
                    return $this->kirimEmail($tiket, $token)
                        ? ['success' => true, 'message' => 'Email verifikasi dikirim ulang.']
                        : $this->gagal('Email gagal dikirim. Coba lagi atau setujui manual.');
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return $this->gagal('Terjadi kesalahan pada server.');
        }

        return $this->gagal('Aksi tidak dikenal.');
    }
}
