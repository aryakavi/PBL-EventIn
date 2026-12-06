<?php
/**
 * @var array|null $hasil  hasil LupaPasswordController::kirimTautan()
 */
$activeNav = '';
$base = '../../';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <?php
    $pageTitle  = 'Lupa Kata Sandi';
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
                <h1 class="auth-title">Lupa Kata Sandi</h1>
                <p class="auth-subtitle">Masukkan email akun Anda. Kami akan mengirim tautan untuk mengatur kata sandi baru.</p>

                <?php if (!empty($hasil)): ?>
                    <p role="status" style="font-weight:600;color:<?= $hasil['success'] ? '#047857' : '#b91c1c' ?>">
                        <?= e($hasil['message']) ?>
                    </p>
                <?php endif; ?>

                <form class="auth-form" action="?page=lupa-password" method="POST">
                    <div class="field">
                        <label for="email">Email</label>
                        <div class="input-wrap">
                            <?= icon('card') ?>
                            <input type="email" id="email" name="email" placeholder="nama@polinema.ac.id"
                                autocomplete="email" required>
                        </div>
                    </div>

                    <button class="auth-submit" type="submit">
                        Kirim Tautan Reset
                        <?= icon('arrow-right') ?>
                    </button>
                </form>

                <div class="auth-switch">
                    <a class="link-orange" href="?page=login">Kembali ke Login</a>
                </div>
            </section>
        </div>
    </main>

    <?php require __DIR__ . '/../../includes/footer.php'; ?>
    <script src="../../assets/js/main.js"></script>
</body>

</html>
