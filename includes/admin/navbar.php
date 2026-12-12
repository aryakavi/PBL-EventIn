<?php
require __DIR__.'/../../includes/icons.php';
if (!function_exists('e')) {
    require_once __DIR__ . '/data.php';
}

$organizer = [
    'nama'  => $_SESSION['user']['nama'],
    'role'  => $_SESSION['user']['id_ketum']==false?'ADMIN':'KETUA UMUM',
    'inisial' => mb_strtoupper(mb_substr($_SESSION['user']['nama'], 0, 1)),
];
$roleLabel = $organizer['role'];
?>
<header class="navbar">
    <div class="navbar-left">
        <button class="navbar-toggle" type="button" aria-label="Buka menu"
                aria-controls="sidebar" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>
        <a href="<?= $organizer['role']=='ADMIN'?"?page=admin":"?page=home"?>" class="navbar-back" aria-label="Kembali"><?= icon('arrow-left') ?></a>
        <span class="logo-box">EI</span>
        <div class="brand">
            <strong class="brand-name">EventIn</strong>
            <span class="brand-sub">Dashboard Penyelenggara</span>
        </div>
    </div>
    <div class="navbar-right">
        <div class="profile">
            <span class="profile-name"><?= e($organizer['nama']) ?></span>
            <span class="profile-role"><?= e($roleLabel) ?></span>
        </div>
        <span class="avatar"><?= e($organizer['inisial']) ?></span>
        <div class="user-menu-wrap">
            <button class="user-menu-btn" type="button" aria-label="Menu akun" aria-expanded="false"><?= icon('menu') ?></button>
            <div class="user-menu-dropdown" hidden>
                <a href="?page=profile" class="user-menu-item">Profil</a>
                <a href="?page=logout" class="user-menu-item user-menu-item--danger">Logout</a>
            </div>
        </div>
    </div>
</header>
