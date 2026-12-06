<?php
/**
 * @var bool        $tokenOk  token masih berlaku
 * @var string      $token
 * @var array|null  $hasil    hasil LupaPasswordController::ubah() saat gagal
 */
$activeNav = '';
$base = '../../';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <?php
    $pageTitle  = 'Atur Kata Sandi Baru';
    $assetBase  = '../../assets';
    $pageStyles = ['style.css', 'auth.css'];
    require __DIR__ . '/../../includes/head.php';
    require __DIR__ . '/../../includes/icons.php';
    ?>
</head>

<body class="page-auth">
    <?php require __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="auth-page">
        <div class="auth-container">
            <section class="auth-card">
                <?php if (!$tokenOk): ?>
                    <h1 class="auth-title">Tautan Tidak Berlaku</h1>
                    <p class="auth-subtitle">Tautan reset tidak valid, sudah dipakai, atau sudah kedaluwarsa. Minta tautan baru.</p>
                    <div class="auth-switch">
                        <a class="link-orange" href="?page=lupa-password">Minta tautan baru</a>
                    </div>
                <?php else: ?>
                    <h1 class="auth-title">Atur Kata Sandi Baru</h1>
                    <p class="auth-subtitle">Masukkan kata sandi baru minimal 8 karakter.</p>

                    <?php if (!empty($hasil) && empty($hasil['success'])): ?>
                        <p role="alert" style="font-weight:600;color:#b91c1c"><?= e($hasil['message']) ?></p>
                    <?php endif; ?>

                    <form class="auth-form" action="?page=reset-password" method="POST">
                        <input type="hidden" name="token" value="<?= e($token) ?>">

                        <div class="field">
                            <label for="password">Kata Sandi Baru</label>
                            <div class="input-wrap input-wrap--toggle">
                                <?= icon('lock') ?>
                                <input type="password" id="password" name="password" placeholder="Minimal 8 karakter"
                                    autocomplete="new-password" required>
                                <button class="password-toggle" type="button" data-toggle-password="password"
                                    aria-label="Tampilkan kata sandi" aria-pressed="false">
                                    <span class="password-icon"><?= icon('eye') ?></span>
                                    <span class="password-icon--off" hidden><?= icon('eye-off') ?></span>
                                </button>
                            </div>
                        </div>

                        <div class="field">
                            <label for="konfirmasi_password">Ulangi Kata Sandi Baru</label>
                            <div class="input-wrap input-wrap--toggle">
                                <?= icon('lock') ?>
                                <input type="password" id="konfirmasi_password" name="konfirmasi_password"
                                    placeholder="Ulangi kata sandi" autocomplete="new-password" required>
                                <button class="password-toggle" type="button" data-toggle-password="konfirmasi_password"
                                    aria-label="Tampilkan ulangi kata sandi" aria-pressed="false">
                                    <span class="password-icon"><?= icon('eye') ?></span>
                                    <span class="password-icon--off" hidden><?= icon('eye-off') ?></span>
                                </button>
                            </div>
                        </div>

                        <button class="auth-submit" type="submit">
                            Simpan Kata Sandi
                            <?= icon('arrow-right') ?>
                        </button>
                    </form>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <?php require __DIR__ . '/../../includes/footer.php'; ?>
    <script src="../../assets/js/main.js"></script>
</body>

</html>
