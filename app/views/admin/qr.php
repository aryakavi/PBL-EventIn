<?php
if (!isset($_SESSION['user'])) {
    header('Location: ?page=login');
    exit;
}

if ($_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    header('Location: ./');
    exit;
}
$kpiQrAsli = $kpiQr;
require __DIR__ . '/../../../includes/admin/data.php';
$kpiQr = $kpiQrAsli;
require __DIR__ . '/../../../includes/icons.php';
$halamanAktif = 'qr';

$eventQrReq = $_POST['event'] ?? $_GET['event'] ?? '';
$eventDipilih = $eventQrReq !== '' ? (int) $eventQrReq : null;
// var_dump($_POST['event']);
// if (!array_key_exists($eventDipilih, $daftarQrEvent)) {
//     $eventDipilih = null;
// }
$qrAktif = $eventDipilih !== null;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <?php
    $pageTitle  = 'QR Check-in Loket';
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
                    <h1>QR Check-in Loket</h1>
                    <p>Lakukan pemindaian QR code elektronik peserta secara langsung menggunakan modul kamera.</p>
                </div>
                <div>
                    <form method="post" action="?page=admin/qr">
                        <label for="event_qr" class="sr-only">Pilih event</label>
                        <select name="event" id="event" class="filter-select" onchange="this.form.submit()">
                            <option value="" <?= $qrAktif ? '' : ' selected' ?> disabled>Pilih Event..</option>
                            <?php foreach ($daftarQrEvent as $slug): ?>
                                <option value="<?= e($slug['id_event']) ?>" <?= $eventDipilih === $slug['id_event'] ? ' selected' : '' ?>><?= e($slug['nama_event']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
            </div>

            <?php if (!empty($flash)): ?>
                <div class="flash-absensi <?= $flash['success'] ? 'flash-ok' : 'flash-err' ?>" role="status">
                    <?= e($flash['message']) ?>
                    <?php if (empty($flash['success']) && !empty($flash['id_tiket'])): ?>
                        <?php $idTiketFlash = (int) $flash['id_tiket']; ?>
                        <div class="feed-actions">
                            <?php foreach (['setuju' => 'Setujui manual', 'kirim_ulang' => 'Kirim ulang email', 'tolak' => 'Tolak'] as $aksi => $label): ?>
                                <form method="POST" action="?page=admin/absensi" class="feed-action-form">
                                    <input type="hidden" name="aksi" value="<?= e($aksi) ?>">
                                    <input type="hidden" name="id_tiket" value="<?= $idTiketFlash ?>">
                                    <input type="hidden" name="id_event" value="<?= e($eventDipilih) ?>">
                                    <button type="submit" class="btn btn-outline btn-small"><?= e($label) ?></button>
                                </form>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($qrAktif): ?>
                <!-- Area Pemindai & Live Feed -->
                <section class="qr-grid">
                    <!-- Kolom Kiri: Pemindai Kamera -->
                    <div class="qr-col">
                        <h2 class="qr-section-title">Pemindai Kamera Aktif</h2>
                        <div class="scanner-box">
                            <div id="reader"></div>

                            <strong class="scanner-title">Arahkan QR Code ke Kamera</strong>
                            <p class="scanner-sub">
                                Arahkan QR Code peserta ke kamera untuk memindai tiket
                            </p>
                            <form method="POST" action="?page=admin/absensi" id="form-scan">
                                <input type="hidden" name="aksi" value="scan">
                                <input
                                    type="hidden"
                                    id="kode-qr"
                                    name="kode_qr"
                                    readonly>

                                <input
                                    type="hidden"
                                    name="id_event"
                                    value="<?= e($eventDipilih) ?>">
                            </form>

                            <form method="POST" action="?page=admin/absensi" class="manual-kode-form">
                                <input type="hidden" name="aksi" value="scan">
                                <input type="hidden" name="id_event" value="<?= e($eventDipilih) ?>">
                                <label for="kode-manual" class="sr-only">Kode tiket</label>
                                <input
                                    type="text"
                                    id="kode-manual"
                                    name="kode_qr"
                                    class="filter-select"
                                    placeholder="Atau ketik kode tiket"
                                    maxlength="100"
                                    autocomplete="off"
                                    required>
                                <button type="submit" class="btn btn-primary btn-small">Proses</button>
                            </form>
                        </div>
                    </div>

                    <!-- Kolom Kanan: Presensi Terkini -->
                    <div class="qr-col">
                        <h2 class="qr-section-title">Presensi Terkini (Live Feed)</h2>
                        <div class="feed-card">
                            <ul class="feed-list" aria-label="Presensi terkini">
                                <?php foreach ($presensiTerkini as $p): ?>
                                    <li class="feed-item">
                                        <span class="feed-avatar"><?= e($p['inisial']) ?></span>
                                        <div class="feed-info">
                                            <strong class="feed-name"><?= e($p['nama']) ?></strong>
                                            <span class="feed-time"><?= e($p['waktu']) ?></span>
                                        </div>
                                        <?php
                                        $kelasBadge = match ($p['status']) {
                                            'Hadir' => 'badge-success',
                                            'Menunggu' => 'badge-warning',
                                            default => 'badge-danger',
                                        };
                                        $perluAksi = in_array($p['status'], ['Menunggu', 'Kedaluwarsa'], true);
                                        ?>
                                        <span class="badge <?= $kelasBadge ?> badge-small">
                                            <?= e($p['status']) ?><?= $p['status'] === 'Hadir' && $p['metode'] === 'manual' ? ' (manual)' : '' ?>
                                        </span>
                                        <?php if ($perluAksi): ?>
                                            <div class="feed-actions">
                                                <?php foreach (['setuju' => 'Setujui', 'kirim_ulang' => 'Kirim ulang', 'tolak' => 'Tolak'] as $aksi => $label): ?>
                                                    <form method="POST" action="?page=admin/absensi" class="feed-action-form">
                                                        <input type="hidden" name="aksi" value="<?= e($aksi) ?>">
                                                        <input type="hidden" name="id_tiket" value="<?= (int) $p['id_tiket'] ?>">
                                                        <input type="hidden" name="id_event" value="<?= e($eventDipilih) ?>">
                                                        <button type="submit" class="btn btn-outline btn-small"><?= e($label) ?></button>
                                                    </form>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </section>

                <!-- Ringkasan Statistik Kehadiran (3 Kolom) -->
                <section class="kpi kpi-cols-3">
                    <?php foreach ($kpiQr as $k): ?>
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
            <?php else: ?>
                <p class="qr-empty">Silakan pilih event terlebih dahulu untuk memulai pemindaian.</p>
            <?php endif; ?>
        </main>
    </div>

    <div class="sidebar-overlay" data-sidebar-close></div>

    <script src="https://unpkg.com/html5-qrcode"></script>
    <script src="../../../assets/js/admin.js"></script>
</body>

</html>