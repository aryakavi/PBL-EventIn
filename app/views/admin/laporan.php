<?php
require __DIR__ . '/../../../includes/admin/data.php';
$halamanAktif = 'laporan';

$tanggal = $_POST['tanggal'] ?? '';
$event = $_POST['event'] ?? '';

$rincianFiltered = array_values(array_filter($rincianLaporan, function ($row) use ($tanggal, $event) {
    $filterTanggal = $tanggal === '' || $row['tanggal'] === $tanggal;
    $filterEvent = $event === '' || (string) $row['event'] === (string) $event;

    return $filterTanggal && $filterEvent;
}));
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <?php
    $pageTitle  = 'Laporan & Analitik';
    $assetBase  = '../../../assets';
    $pageStyles = ['admin.css'];
    require __DIR__ . '/../../../includes/head.php';
    ?>
</head>

<body>

    <?php include __DIR__ . '/../../../includes/admin/navbar.php'; ?>

    <div class="layout">
        <?php include __DIR__ . '/../../../includes/admin/sidebar.php'; ?>

        <main class="content">
            <div class="welcome">
                <div>
                    <h1>Laporan &amp; Analitik</h1>
                    <p>Analisis performa pendaftaran event, tingkat kehadiran peserta, dan kelayakan e-sertifikat SKPI.</p>
                </div>
                <form method="post" action="?page=admin/laporan" class="report-filters">
                    <label for="tanggal" class="sr-only">Tanggal</label>
                    <input type="date" name="tanggal" id="tanggal" class="filter-select"
                        value="<?= e($tanggal) ?>" onchange="this.form.submit()">
                    <label for="event" class="sr-only">Event</label>
                    <select name="event" id="event" class="filter-select" onchange="this.form.submit()">
                        <option value="">Semua Event</option>
                        <?php foreach ($eventLaporan as $ev): ?>
                            <option value="<?= e($ev['id_event']) ?>"
                                <?= $event == $ev['id_event'] ? 'selected' : '' ?>>
                                <?= e($ev['nama_event']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <!-- Ringkasan Statistik (4 Kolom KPI) -->
            <section class="kpi">
                <?php foreach ($kpiLaporan as $k): ?>
                    <article class="kpi-card">
                        <span class="kpi-label muted"><?= e($k['label']) ?></span>
                        <strong class="kpi-value"><?= e($k['nilai']) ?></strong>
                        <span class="kpi-trend">
                            <span class="kpi-arrow"><?= $k['arah'] === 'up' ? '&uarr;' : '&darr;' ?></span>
                            <?= e($k['tren']) ?>
                        </span>
                    </article>
                <?php endforeach; ?>
            </section>

            <!-- Tabel Rincian Data Pendaftar -->
            <section class="activity">
                <div class="section-header">
                    <h2>Rincian Data Pendaftar Terverifikasi</h2>
                    <div class="export-actions">
                        <a href="?page=admin/laporan&export=csv&tanggal=<?= e($tanggal) ?>&event=<?= e($event) ?>" class="btn btn-outline">Export CSV</a>
                        <a href="?page=admin/laporan&export=pdf&tanggal=<?= e($tanggal) ?>&event=<?= e($event) ?>" class="btn btn-primary">Export PDF</a>
                    </div>
                </div>

                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Nama</th>
                                <th scope="col">Email Kampus</th>
                                <th scope="col">Status Pembayaran</th>
                                <th scope="col">Kehadiran</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($rincianFiltered)): ?>
                                <tr>
                                    <td colspan="5" class="muted" style="text-align:center">Tidak ada data yang cocok dengan filter.</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($rincianFiltered as $row): ?>
                                <?php
                                if ($row['status'] === 'Lunas') {
                                    $badgeClass = 'badge-success';
                                } elseif ($row['status'] === 'Menunggu') {
                                    $badgeClass = 'badge-warning';
                                } else {
                                    $badgeClass = 'badge-danger';
                                }
                                ?>
                                <tr>
                                    <td><strong><?= e($row['nama']) ?></strong></td>
                                    <td class="mono-email"><?= e($row['email']) ?></td>
                                    <td><span class="badge <?= $badgeClass ?>"><?= e($row['status']) ?></span></td>
                                    <td><?= e($row['kehadiran']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <div class="sidebar-overlay" data-sidebar-close></div>

    <script src="../../../assets/js/admin.js"></script>
</body>

</html>