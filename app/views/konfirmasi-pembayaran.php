<?php
if (!isset($_SESSION['user'])) {
    header('Location: ?page=login');
    exit;
}
require __DIR__ . '/../../includes/icons.php';
$activeNav = 'tiket';
$base = '../../';

/**
 * Variabel yang dikirim dari index.php
 *
 * @var array|null $pembayaranPeserta
 * @var array|null $transaksiKonfirmasi
 * @var array|null $konfigurasiStatus
 * @var array|null $routes
 * @var array|null $ikonTombol
 * @var array|null $ikonTrust
 * @var array|null $ikonStatus
 */

// $peserta   = $pembayaranPeserta;
$transaksi = $transaksiKonfirmasi;
$emailPeserta = $transaksi['email'] ?? 'mahasiswa@polinema.ac.id';

// Anggap pengguna sudah login (auth asli belum tersambung) agar navbar menampilkan profil.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// if (!isset($_SESSION['user'])) {
//     $_SESSION['user'] = [
//         'id_pengguna' => 1,
//         'nama'        => $pembayaranPeserta['nama'],
//         'email'       => '',
//         'role'        => $pembayaranPeserta['role'],
//     ];
// }

// Status simulasi aktif: 'gagal' | 'menunggu' | 'sukses'
$status = strtolower($_POST['status']);
if ($status == 'lunas') {
    $status = 'sukses';
}

$statusAktif = $konfigurasiStatus[$status];

$emailHtml = '<strong>' . e($emailPeserta) . '</strong>';
$statusAktif['deskripsi'] = str_replace('{email}', $emailHtml, $statusAktif['deskripsi']);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <?php
    $pageTitle  = 'Konfirmasi Status Pembayaran';
    $assetBase  = '../../assets';
    $pageStyles = ['style.css'];
    require __DIR__ . '/../../includes/head.php';
    ?>
</head>

<body>

    <!-- Navbar Peserta -->
    <?php require __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="confirm-container">
        <!-- Stepper -->
        <div class="stepper">
            <div class="step-item is-done">
                <span class="step-circle"><?= icon('check') ?></span>
                <span class="step-label">Pembayaran</span>
            </div>
            <div class="pay-step-line"></div>
            <div class="step-item is-active">
                <span class="step-circle">2</span>
                <span class="step-label">Konfirmasi</span>
            </div>
        </div>

        <!-- Bar Simulasi Status -->
        <div class="sim-switcher" role="tablist" aria-label="Simulasi Status Pembayaran">
            <a href="?page=konfirmasi_pembayaran&status=gagal" class="sim-tab<?= $status === 'gagal' ? ' is-active' : '' ?>" style="display: <?= $status === 'gagal' ? '' : 'none' ?>;">
                <span class="sim-dot dot-danger"></span>
                Batas Waktu / Gagal
            </a>
            <a href="?page=konfirmasi_pembayaran&status=menunggu" class="sim-tab<?= $status === 'menunggu' ? ' is-active' : '' ?>" style="display: <?= $status === 'menunggu' ? '' : 'none' ?>;">
                <span class="sim-dot dot-warning"></span>
                Menunggu Verifikasi
            </a>
            <a href="?page=konfirmasi_pembayaran&status=sukses" class="sim-tab<?= $status === 'sukses' ? ' is-active' : '' ?>" style="display: <?= $status === 'sukses' ? '' : 'none' ?>;">
                <span class="sim-dot dot-success"></span>
                Sukses Terverifikasi
            </a>
        </div>

        <!-- Kartu Utama Status Konfirmasi -->
        <section class="confirm-card theme-<?= e($statusAktif['tema']) ?>">
            <div class="confirm-icon-ring">
                <span class="confirm-icon-inner">
                    <?= icon($statusAktif['ikon']) ?>
                </span>
            </div>

            <span class="confirm-pill"><?= e($statusAktif['pill']) ?></span>
            <h1 class="confirm-title"><?= e($statusAktif['judul']) ?></h1>
            <p class="confirm-desc"><?= $statusAktif['deskripsi'] ?></p>

            <!-- Kotak Rincian Invoice -->
            <div class="invoice-box">
                <div class="invoice-top">
                    <div class="invoice-meta">
                        <span class="invoice-label">NOMOR TRANSAKSI</span>
                        <strong class="invoice-number"><?= e($transaksi['nomor']) ?></strong>
                    </div>
                    <span class="status-pill pill-<?= e($statusAktif['tema']) ?>">
                        <span class="status-dot"></span>
                        <?= e($statusAktif['badge_label']) ?>
                    </span>
                </div>

                <div class="invoice-section">
                    <span class="invoice-label">NAMA EVENT &amp; SESI</span>
                    <strong class="invoice-event"><?= e($transaksi['event']) ?></strong>
                    <span class="invoice-sub"><?= e($transaksi['tiket']) ?></span>
                </div>

                <div class="invoice-grid">
                    <div class="invoice-col">
                        <span class="invoice-label">WAKTU &amp; TEMPAT</span>
                        <strong class="invoice-val"><?= e($transaksi['waktu']) ?></strong>
                        <span class="invoice-sub"><?= e($transaksi['tempat']) ?></span>
                    </div>
                    <div class="invoice-col">
                        <span class="invoice-label">METODE PEMBAYARAN</span>
                        <strong class="invoice-val"><?= e($transaksi['metode']) ?></strong>
                        <span class="invoice-sub"><?= e($transaksi['tanggal']) ?></span>
                    </div>
                </div>

                <div class="invoice-total-row">
                    <span class="invoice-total-label">Total Pembayaran</span>
                    <strong class="invoice-total-val total-<?= e($statusAktif['tema']) ?>">
                        <?= e($transaksi['total']) ?>
                    </strong>
                </div>
            </div>

            <!-- Tombol Aksi -->
            <div class="confirm-actions">
                <a href="<?= e($statusAktif['btn_utama']['href']) ?>" class="btn <?= e($statusAktif['btn_utama']['class']) ?> confirm-btn">
                    <?= icon($statusAktif['btn_utama']['ikon']) ?>
                    <?= $statusAktif['btn_utama']['teks'] ?>
                </a>
                <a href="<?= e($statusAktif['btn_kedua']['href']) ?>" class="btn btn-outline confirm-btn">
                    <?= icon($statusAktif['btn_kedua']['ikon']) ?>
                    <?= $statusAktif['btn_kedua']['teks'] ?>
                </a>
            </div>

            <a href="<?= e($base . $routes['home']) ?>" class="back-home-link"><?= icon('arrow-left') ?> Kembali ke Beranda Jelajah Event</a>
        </section>

        <!-- Badge Jaminan Keamanan Bawah -->
        <div class="trust-badges">
            <div class="trust-pill">
                <span class="trust-icon trust-green"><?= icon('shield') ?></span>
                <span>100% Terverifikasi Otomatis</span>
            </div>
            <div class="trust-pill">
                <span class="trust-icon trust-blue"><?= icon('lock') ?></span>
                <span>Enkripsi 256-Bit SSL Kampus</span>
            </div>
            <div class="trust-pill">
                <span class="trust-icon trust-orange"><?= icon('headset') ?></span>
                <span>Dukungan Mahasiswa 24/7</span>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script src="../../assets/js/main.js"></script>
</body>

</html>