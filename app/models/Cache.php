<?php

/**
 * Cache berkas sederhana untuk data yang jarang berubah (statistik landing,
 * daftar organisasi, QR tiket). Tidak butuh Redis/APCu.
 *
 * Kalau direktori cache tidak bisa ditulis, fungsi tetap jalan: data dihitung
 * ulang seperti biasa. Cache tidak boleh membuat halaman error.
 */
class Cache
{
    private static function direktori(): string
    {
        return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'eventin-cache';
    }

    private static function berkas(string $kunci): string
    {
        return self::direktori() . DIRECTORY_SEPARATOR
            . preg_replace('/[^A-Za-z0-9_-]/', '_', $kunci) . '.cache';
    }

    /**
     * Ambil nilai dari cache bila masih segar, kalau tidak hitung lalu simpan.
     *
     * @param string   $kunci  nama cache
     * @param int      $ttl    umur cache dalam detik
     * @param callable $hitung fungsi yang menghasilkan data
     * @return mixed
     */
    public static function ingat(string $kunci, int $ttl, callable $hitung)
    {
        $berkas = self::berkas($kunci);

        if (is_file($berkas) && (time() - (int) @filemtime($berkas)) < $ttl) {
            $isi = @file_get_contents($berkas);
            if ($isi !== false) {
                $data = @unserialize($isi, ['allowed_classes' => false]);
                if ($data !== false) {
                    return $data;
                }
            }
        }

        $data = $hitung();

        $dir = self::direktori();
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($berkas, serialize($data), LOCK_EX);

        return $data;
    }

    /** Hapus semua cache (dipakai setelah data penting berubah). */
    public static function bersihkan(): void
    {
        foreach (glob(self::direktori() . DIRECTORY_SEPARATOR . '*.cache') ?: [] as $berkas) {
            @unlink($berkas);
        }
    }
}