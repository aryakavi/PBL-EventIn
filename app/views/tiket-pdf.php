<?php
/**
 * Cetak E-Tiket peserta menjadi PDF (dompdf).
 *
 * Variabel dari PendaftaranController::unduhTiket():
 *
 * @var array $tiket Satu baris hasil Tiket::getTiketSiapUnduh()
 */

require_once __DIR__ . '/../../includes/qr.php';
require_once __DIR__ . '/../../includes/data.php';

use Dompdf\Dompdf;
use Dompdf\Options;

if (!isset($tiket) || !is_array($tiket)) {
    http_response_code(400);
    echo 'Data tiket tidak tersedia.';
    exit;
}

$esc = static fn ($nilai): string => htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');

$bulan = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];
$hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

$tanggalPanjang = static function (?string $waktu) use ($bulan, $hari): string {
    if (empty($waktu)) {
        return '-';
    }
    $dt = new DateTimeImmutable($waktu, new DateTimeZone('Asia/Jakarta'));
    return $hari[(int) $dt->format('w')] . ', ' . (int) $dt->format('j') . ' '
        . $bulan[(int) $dt->format('n')] . ' ' . $dt->format('Y')
        . ' (' . $dt->format('H.i') . ' WIB)';
};

$tanggalSingkat = static function (?string $waktu) use ($bulan): string {
    if (empty($waktu)) {
        return '-';
    }
    $dt = new DateTimeImmutable($waktu, new DateTimeZone('Asia/Jakarta'));
    return (int) $dt->format('j') . ' ' . $bulan[(int) $dt->format('n')] . ' ' . $dt->format('Y');
};

$kodeTiket = (string) ($tiket['kode_qr'] ?? '-');
$sumberDana = !empty($tiket['kode_pembayaran'])
    ? (string) $tiket['kode_pembayaran']
    : (!empty($tiket['order_id']) ? (string) $tiket['order_id'] : '-');
$labelSumberDana = !empty($tiket['kode_pembayaran']) ? 'Kode Pembayaran' : 'Order ID Gateway';

$harga = (int) round((float) ($tiket['harga'] ?? 0));
$labelHarga = $harga > 0 ? 'Rp' . number_format($harga, 0, ',', '.') : 'Gratis';

$sudahCheckin = !empty($tiket['waktu_checkin']);
$statusCheckin = $sudahCheckin
    ? 'Sudah check-in ' . $tanggalPanjang($tiket['waktu_checkin'])
    : 'Belum check-in di lokasi';

$qrDataUri = generate_qr($kodeTiket);

$rincian = [
    'Nama Peserta'   => (string) ($tiket['nama'] ?? '-'),
    'NIM'            => (string) ($tiket['nim'] ?? '-'),
    'Email'          => (string) ($tiket['email'] ?? '-'),
    'Nomor HP'       => (string) ($tiket['no_hp'] ?? '-'),
    'Kategori Event' => (string) ($tiket['nama_kategori'] ?? '-'),
    'Waktu Acara'    => $tanggalPanjang($tiket['tanggal_mulai'] ?? null),
    'Lokasi'         => (string) ($tiket['lokasi'] ?? '-'),
    'Penyelenggara'  => trim(((string) ($tiket['singkatan'] ?? '')) . ' - ' . ((string) ($tiket['nama_ukm'] ?? '')), ' -') ?: '-',
    'Status Pembayaran' => 'Lunas (terverifikasi)',
];

$barisRincian = '';
foreach ($rincian as $label => $nilai) {
    $barisRincian .= '<tr><td class="sel-label">' . $esc($label) . '</td>'
        . '<td class="sel-nilai">' . $esc($nilai) . '</td></tr>';
}

$html = '<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>E-Tiket ' . $esc($kodeTiket) . '</title>
<style>
    @page { margin: 10mm 11mm 9mm 11mm; }
    * { box-sizing: border-box; }
    body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 10pt; color: #0f172a; margin: 0; }
    .tiket { border: 1.2pt solid #1e1b4b; border-radius: 6pt; }
    .kepala { background: #1e1b4b; color: #ffffff; padding: 12pt 16pt; }
    .kepala table { width: 100%; border-collapse: collapse; }
    .merek { font-size: 17pt; font-weight: bold; letter-spacing: 0.4pt; }
    .merek span { color: #fb923c; }
    .jenis { text-align: right; font-size: 8.5pt; letter-spacing: 1.2pt; }
    .isi { padding: 13pt 15pt; }
    .judul { font-size: 15.5pt; font-weight: bold; line-height: 1.28; margin: 0 0 3pt 0; }
    .subjudul { color: #475569; font-size: 9.5pt; }
    .blok-qr { margin-top: 10pt; }
    .blok-qr table { width: 100%; border-collapse: collapse; }
    .blok-qr td { vertical-align: top; }
    .qr-kotak { width: 44mm; padding: 4pt; border: 0.8pt solid #cbd5e1; border-radius: 4pt; text-align: center; }
    .qr-kotak img { width: 38mm; height: 38mm; }
    .qr-catatan { font-size: 7.5pt; color: #64748b; margin-top: 3pt; }
    .kredensial { padding-left: 14pt; }
    .label { font-size: 7.5pt; letter-spacing: 0.8pt; color: #64748b; text-transform: uppercase; }
    .kode-tiket { font-family: "DejaVu Sans Mono", monospace; font-size: 20pt; font-weight: bold; letter-spacing: 2pt; color: #1e1b4b; margin: 2pt 0 7pt 0; }
    .lencana { display: inline-block; background: #dcfce7; color: #166534; border: 0.7pt solid #86efac; border-radius: 3pt; padding: 3pt 7pt; font-size: 8.5pt; font-weight: bold; }
    .keterangan { margin-top: 8pt; font-size: 9pt; color: #334155; line-height: 1.55; }
    .rincian { width: 100%; border-collapse: collapse; margin-top: 11pt; }
    .rincian td { border-top: 0.6pt solid #e2e8f0; padding: 3.6pt 6pt; vertical-align: top; }
    .sel-label { width: 27%; color: #64748b; }
    .sel-nilai { width: 73%; font-weight: bold; }
    .kode-unik { margin-top: 10pt; background: #f8fafc; border: 0.7pt solid #e2e8f0; border-radius: 4pt; }
    .kode-unik table { width: 100%; border-collapse: collapse; }
    .kode-unik td { padding: 6pt 9pt; vertical-align: top; }
    .kode-unik .nilai { font-family: "DejaVu Sans Mono", monospace; font-size: 11pt; font-weight: bold; word-wrap: break-word; margin-top: 2pt; }
    .potong { margin-top: 12pt; border-top: 1pt dashed #94a3b8; }
    .sobekan { padding-top: 7pt; }
    .sobekan table { width: 100%; border-collapse: collapse; }
    .sobekan td { vertical-align: middle; }
    .sobekan .judul-kecil { font-size: 11pt; font-weight: bold; }
    .sobekan .kode-kecil { font-family: "DejaVu Sans Mono", monospace; font-size: 13pt; font-weight: bold; letter-spacing: 1pt; }
    .catatan { margin-top: 10pt; font-size: 8pt; color: #475569; line-height: 1.55; }
    .catatan strong { color: #0f172a; }
</style>
</head>
<body>
<div class="tiket">
    <div class="kepala">
        <table>
            <tr>
                <td class="merek">Event<span>In</span></td>
                <td class="jenis">E-TIKET RESMI</td>
            </tr>
        </table>
    </div>

    <div class="isi">
        <p class="judul">' . $esc($tiket['nama_event'] ?? '-') . '</p>
        <div class="subjudul">' . $esc($tiket['nama_kategori'] ?? '-') . ' &middot; '
            . $esc($tanggalPanjang($tiket['tanggal_mulai'] ?? null)) . '</div>

        <div class="blok-qr">
            <table>
                <tr>
                    <td style="width: 47mm;">
                        <div class="qr-kotak">
                            <img src="' . $qrDataUri . '" alt="QR Code Tiket">
                            <div class="qr-catatan">Scan saat tiba di lokasi</div>
                        </div>
                    </td>
                    <td class="kredensial">
                        <div class="label">Kode Tiket Elektronik</div>
                        <div class="kode-tiket">' . $esc($kodeTiket) . '</div>
                        <span class="lencana">LUNAS &middot; TERVERIFIKASI</span>
                        <div class="keterangan">
                            No. Tiket <strong>#' . (int) ($tiket['id_tiket'] ?? 0) . '</strong> &middot; '
                            . $esc($labelHarga) . ' &middot; 1 orang<br>
                            ' . $esc($statusCheckin) . '
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        <table class="rincian">
            ' . $barisRincian . '
        </table>

        <div class="kode-unik">
            <table>
                <tr>
                    <td style="width: 34%;">
                        <div class="label">Kode Tiket</div>
                        <div class="nilai">' . $esc($kodeTiket) . '</div>
                    </td>
                    <td style="width: 36%;">
                        <div class="label">' . $esc($labelSumberDana) . '</div>
                        <div class="nilai">' . $esc($sumberDana) . '</div>
                    </td>
                    <td style="width: 30%;">
                        <div class="label">Tanggal Daftar</div>
                        <div class="nilai">' . $esc($tanggalSingkat($tiket['tanggal_daftar'] ?? null)) . '</div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="potong"></div>

        <div class="sobekan">
            <table>
                <tr>
                    <td style="width: 62%;">
                        <div class="label">Sobekan Panitia</div>
                        <div class="judul-kecil">' . $esc($tiket['nama'] ?? '-') . ' &middot; '
                            . $esc($tiket['nim'] ?? '-') . '</div>
                        <div class="subjudul">' . $esc($tiket['nama_event'] ?? '-') . '</div>
                    </td>
                    <td style="width: 38%; text-align: right;">
                        <div class="label">Kode Tiket</div>
                        <div class="kode-kecil">' . $esc($kodeTiket) . '</div>
                        <div class="qr-catatan">No. #' . (int) ($tiket['id_tiket'] ?? 0) . '</div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="catatan">
            <strong>Tunjukkan e-tiket ini (cetak atau dari ponsel) kepada panitia di pintu masuk.</strong>
            QR code dan kode tiket bersifat pribadi. Dilarang membagikan atau menggandakan tiket ini
            untuk mencegah duplikasi hak akses. E-tiket hanya berlaku setelah pembayaran diverifikasi
            dengan status Lunas. Dokumen dicetak otomatis oleh EventIn pada ' . $esc($tanggalPanjang(date('Y-m-d H:i:s'))) . '.
        </div>
    </div>
</div>
</body>
</html>';

$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('isHtml5ParserEnabled', true);
$options->set('defaultFont', 'DejaVu Sans');
$options->set('chroot', dirname(__DIR__, 2));

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Buang output buffer milik index.php agar isi PDF tidak tercampur teks lain.
while (ob_get_level() > 0) {
    ob_end_clean();
}

$namaBerkas = 'E-Tiket-' . preg_replace('/[^A-Za-z0-9\-]/', '', $kodeTiket) . '.pdf';

$dompdf->stream($namaBerkas, ['Attachment' => true]);
exit;