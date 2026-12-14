<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;

/**
 * Hasilkan QR sebagai data URI PNG.
 *
 * Render PNG lewat GD tidak murah di CPU 0,5 core, dan halaman "Tiket Saya"
 * memuat satu QR per tiket pada setiap kunjungan. Hasil render disimpan di
 * berkas cache (kunci = isi kode) supaya hanya sekali per kode. Kalau direktori
 * cache tidak bisa ditulis, QR tetap dibuat ulang seperti biasa.
 */
function generate_qr(string $kode): string
{
    $dir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'eventin-qr';
    $berkas = $dir . DIRECTORY_SEPARATOR . sha1($kode) . '.png';

    $png = is_file($berkas) ? @file_get_contents($berkas) : false;

    if ($png === false) {
        $result = Builder::create()
            ->writer(new PngWriter())
            ->data($kode)
            ->size(300)
            ->margin(10)
            ->build();

        $png = $result->getString();

        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($berkas, $png, LOCK_EX);
    }

    return 'data:image/png;base64,' . base64_encode($png);
}
