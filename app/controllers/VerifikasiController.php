<?php
require_once __DIR__ . '/../models/Kehadiran.php';
require_once __DIR__ . '/../../includes/geofence.php';

class VerifikasiController
{
    private Kehadiran $kehadiranModel;

    public function __construct(PDO $pdo)
    {
        $this->kehadiranModel = new Kehadiran($pdo);
    }

    private static function tokenValid(string $token): bool
    {
        return (bool) preg_match('/^[a-f0-9]{64}$/', $token);
    }

    // GET: hanya membaca. Mengembalikan data tampilan, tidak mengubah status apa pun.
    public function tampil(string $token): array
    {
        if (!self::tokenValid($token)) {
            return ['state' => 'tidak_valid'];
        }
        $data = $this->kehadiranModel->getByTokenHash(hash('sha256', $token));
        if (!$data) {
            return ['state' => 'tidak_valid'];
        }
        if ($data['status'] !== 'Menunggu') {
            return ['state' => 'selesai', 'data' => $data];
        }
        if ($data['kedaluwarsa']) {
            return ['state' => 'kedaluwarsa', 'data' => $data];
        }
        return ['state' => 'siap', 'data' => $data];
    }

    // POST: terima lokasi, validasi di server, ubah status.
    public function proses(string $token, $lat, $lng, $akurasi): array
    {
        if (!self::tokenValid($token)) {
            return ['success' => false, 'kode' => 'tidak_valid', 'message' => 'Tautan tidak valid.'];
        }
        if (!is_numeric($lat) || !is_numeric($lng) || !is_numeric($akurasi)) {
            return ['success' => false, 'kode' => 'input', 'message' => 'Data lokasi tidak valid.'];
        }

        $hash = hash('sha256', $token);
        $data = $this->kehadiranModel->getByTokenHash($hash);

        if (!$data || $data['status'] !== 'Menunggu') {
            return ['success' => false, 'kode' => 'selesai', 'message' => 'Tautan sudah dipakai atau tidak berlaku.'];
        }
        if ($data['kedaluwarsa']) {
            return ['success' => false, 'kode' => 'kedaluwarsa', 'message' => 'Tautan kedaluwarsa. Minta panitia mengirim ulang email.'];
        }
        if (strtotime($data['tanggal_selesai']) < time()) {
            return ['success' => false, 'kode' => 'event_selesai', 'message' => 'Event sudah selesai.'];
        }

        $polygon = json_decode((string) $data['polygon_json'], true);
        if (!is_array($polygon)) {
            return ['success' => false, 'kode' => 'konfigurasi', 'message' => 'Lokasi event belum dikonfigurasi. Hubungi panitia.'];
        }

        $cek = geofence_cek((float) $lat, (float) $lng, (float) $akurasi, $polygon, (int) $data['toleransi_m']);

        if (!$cek['lolos']) {
            $pesan = match ($cek['alasan']) {
                'akurasi_buruk' => 'Akurasi lokasi terlalu rendah. Pindah ke tempat terbuka lalu coba lagi.',
                'di_luar_area' => 'Anda berada di luar area acara.',
                default => 'Data lokasi tidak valid.',
            };
            return ['success' => false, 'kode' => $cek['alasan'], 'message' => $pesan];
        }

        $ok = $this->kehadiranModel->konfirmasiLokasi(
            $hash,
            (float) $lat,
            (float) $lng,
            (float) $akurasi,
            (float) $cek['jarak_tepi_m']
        );

        return $ok
            ? ['success' => true, 'kode' => 'ok', 'message' => 'Kehadiran Anda terverifikasi.']
            : ['success' => false, 'kode' => 'selesai', 'message' => 'Tautan sudah dipakai atau kedaluwarsa.'];
    }
}
