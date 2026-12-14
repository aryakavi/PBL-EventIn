<?php
require_once __DIR__ . '/data.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$login = isset($_SESSION['user']);
$base = $base ?? '';
$activeNav = $activeNav ?? '';
$navAnchors = $navAnchors ?? [];

// Footer memakai tujuan yang sama dengan navigation bar di atas.
$footerAnchor = static function (string $key) use ($navAnchors, $base, $routes): string {
    if (isset($navAnchors[$key])) {
        return $navAnchors[$key];
    }

    return $base . $routes[$key];
};

// Link dukungan diarahkan ke bagian bawah landing page.
$footerSection = static function (string $hash) use ($base, $activeNav): string {
    if ($activeNav === 'home') {
        return '#' . $hash;
    }

    return $base . '?page=home#' . $hash;
};
?>
<footer class="footer">
    <div class="footer-grid">
        <div class="footer-col footer-brand">
            <div class="footer-logo">
                <img class="footer-logo-mark" src="<?= e($base . 'assets/img/logo-eventin.png') ?>" alt="" width="28" height="28" loading="lazy">
                <span class="footer-logo-name">EventIn</span>
            </div>
            <p>Platform manajemen dan penemuan event terbaik untuk seluruh sivitas akademika kampus.</p>
        </div>

        <div class="footer-col footer-links">
            <h4>Navigasi</h4>
            <?php foreach ($footerNav as $label => $key): ?>
                <a href="<?= e($footerAnchor($key)) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
            <?php if ($login): ?>
                <a href="<?= e($base . $routes['tiket']) ?>">Tiket Saya</a>
            <?php endif; ?>
        </div>

        <div class="footer-col footer-links">
            <h4>Dukungan</h4>
            <?php foreach ($footerSupport as $label => $anchor): ?>
                <a href="<?= e($footerSection($anchor)) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>

        <div class="footer-col footer-social">
            <h4>Sosial Media</h4>
            <div class="social-row">
                <?php foreach ($socials as $s): ?>
                    <a class="social" href="#" aria-label="<?= e($s) ?>"><?= e($s) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <p>&copy; 2026 EventIn. Seluruh hak cipta dilindungi.</p>
        <p>Politeknik Negeri Malang</p>
    </div>
</footer>
