<?php
require __DIR__ . '/../../../includes/admin/data.php';
$halamanAktif = 'kelola-admin';

$aksesDitolak = $roleAdmin !== 'ketua-umum';

$jmlAktif    = count(array_filter($daftarAdmin, fn($a) => $a['status'] === 'Aktif'));
$jmlNonaktif = count($daftarAdmin) - $jmlAktif;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<?php
$pageTitle  = 'Admin UKM';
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
        <?php if ($aksesDitolak): ?>
            <div class="welcome">
                <div>
                    <h1>Akses Ditolak</h1>
                    <p>Halaman ini khusus untuk Ketua Umum. Anda tidak memiliki izin untuk mengaksesnya.</p>
                </div>
            </div>
        <?php else: ?>
            <section class="kpi kpi-cols-2">
                <article class="kpi-card">
                    <span class="kpi-label">Admin Aktif</span>
                    <strong class="kpi-value"><?= e($jmlAktif) ?></strong>
                    <span class="kpi-trend">
                        <span class="kpi-arrow">&uarr;</span>
                        +3 admin aktif hari ini
                    </span>
                </article>
                <article class="kpi-card">
                    <span class="kpi-label">Admin Nonaktif</span>
                    <strong class="kpi-value"><?= e($jmlNonaktif) ?></strong>
                    <span class="kpi-trend">
                        <span class="kpi-arrow">&darr;</span>
                        +1 admin nonaktif hari ini
                    </span>
                </article>
            </section>

            <div class="welcome">
                <div>
                    <h1>Admin UKM</h1>
                    <p>Aktifkan atau nonaktifkan akun admin Unit Kegiatan Mahasiswa yang terdaftar.</p>
                </div>
            </div>

            <section class="activity">
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Nama</th>
                                <th scope="col">NIM</th>
                                <th scope="col">Email</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daftarAdmin as $adm): ?>
                                <?php
                                $aktif = $adm['status'] === 'Aktif';
                                $linkAktif = $aktif ? 'actions-detail' : 'actions-verify';
                                $linkNonaktif = $aktif ? 'actions-verify' : 'actions-detail';
                                ?>
                                <tr data-admin-row>
                                    <td><?= e($adm['nama']) ?></td>
                                    <td><?= e($adm['nim']) ?></td>
                                    <td><?= e($adm['email']) ?></td>
                                    <td>
                                        <span class="badge <?= $aktif ? 'badge-success' : 'badge-danger' ?>" data-admin-status>
                                            <?= e($adm['status']) ?>
                                        </span>
                                    </td>
                                    <td class="actions">
                                        <a href="#" class="<?= $linkAktif ?>" data-set-admin="1">Aktif</a>
                                        <span class="actions-sep">|</span>
                                        <a href="#" class="<?= $linkNonaktif ?>" data-set-admin="0">Nonaktif</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </main>
</div>

<div class="sidebar-overlay" data-sidebar-close></div>

<script src="../../../assets/js/admin.js"></script>
</body>
</html>
