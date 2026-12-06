
<?php
require_once __DIR__ . '/../../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$options = new Options();
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);

$html = '
<h2 style="text-align:center;">Laporan EventIn</h2>
<table border="1" cellpadding="8" cellspacing="0" width="100%">
    <thead>
        <tr>
            <th>Nama</th>
            <th>Email</th>
            <th>Status Pembayaran</th>
            <th>Kehadiran</th>
            <th>Tanggal</th>
        </tr>
    </thead>
    <tbody>';

foreach ($rincianFiltered as $row) {
    $html .= '
        <tr>
            <td>' . htmlspecialchars($row['nama']) . '</td>
            <td>' . htmlspecialchars($row['email']) . '</td>
            <td>' . htmlspecialchars($row['status']) . '</td>
            <td>' . htmlspecialchars($row['kehadiran']) . '</td>
            <td>' . htmlspecialchars($row['tanggal']) . '</td>
        </tr>';
}

$html .= '
    </tbody>
</table>';

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream('laporan-eventin.pdf', ['Attachment' => true]);
