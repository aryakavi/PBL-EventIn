<?php
require __DIR__ . '/../../../includes/admin/data.php';
require __DIR__ . '/../../../includes/icons.php';
$halamanAktif = 'event';

$q        = trim($_GET['q'] ?? '');
$kategori = $_GET['kategori'] ?? '';
$status   = $_GET['status'] ?? '';

$filtered = array_values(array_filter($daftarEvent, function ($ev) use ($q, $kategori, $status) {
    if ($q !== '' && stripos($ev['nama'], $q) === false && stripos($ev['lokasi'], $q) === false) {
        return false;
    }
    if ($kategori !== '' && $ev['kategori'] !== $kategori) {
        return false;
    }
    if ($status !== '' && $ev['status'] !== $status) {
        return false;
    }
    return true;
}));

$perPage  = 5;
$total    = count($filtered);
$lastPage = max(1, (int) ceil($total / $perPage));
$page     = min($lastPage, max(1, (int) ($_GET['page'] ?? 1)));
$hasil    = array_slice($filtered, ($page - 1) * $perPage, $perPage);

$queryParams = array_filter([
    'q'        => $q,
    'kategori' => $kategori,
    'status'   => $status,
], static fn($v) => $v !== '' && $v !== null);

$pageUrl = static function (int $p) use ($queryParams): string {
    $params = $queryParams;
    $params['page'] = $p;
    return '?' . http_build_query($params);
};
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <?php
    $pageTitle  = 'Kelola Event';
    $assetBase  = '../../../assets';
    $pageStyles = ['admin.css'];
    require __DIR__ . '/../../../includes/head.php';
    ?>
</head>

<body>
    <?php if (isset($_SESSION['addEvent']['success'])) { ?>
        <script>
            alert('<?= $_SESSION['addEvent']['message'] ?>')
        </script>
    <?php unset($_SESSION['addEvent']);
    } ?>
    <?php if (isset($_SESSION['hapusMessage'])) { ?>
        <script>
            alert('<?= $_SESSION['hapusMessage'] ?>')
        </script>
    <?php unset($_SESSION['hapusMessage']);
    } ?>
    <?php include __DIR__ . '/../../../includes/admin/navbar.php'; ?>

    <div class="layout">
        <?php include __DIR__ . '/../../../includes/admin/sidebar.php'; ?>

        <main class="content">
            <div class="welcome">
                <div>
                    <h1>Kelola Event</h1>
                    <p>Atur publikasi, pantau kuota, saring pendaftaran, dan cetak sertifikat kegiatan mahasiswa.</p>
                </div>
                <form method="POST" action="?page=admin/event">
                    <button type="submit" name="buat_event_baru" class="btn btn-primary">
                        Buat Event Baru
                    </button>
                </form>
            </div>

            <!-- Bar Pencarian & Filter -->
            <form class="filter-bar" method="get" action="?page=admin/event">
                <input type="hidden" name="page" value="admin/event">
                <input type="text" name="q" class="filter-search" placeholder="Cari event Anda.." value="<?= e($q) ?>">
                <select name="kategori" class="filter-select">
                    <option value="">Kategori</option>
                    <?php foreach ($categories as $c) { ?>
                        <option value="<?= $c['nama_kategori'] ?>" <?= $kategori === $c['nama_kategori'] ? ' selected' : '' ?>><?= $c['nama_kategori'] ?></option>
                    <?php } ?>
                </select>
                <select name="status" class="filter-select">
                    <option value="">Status</option>
                    <option value="Aktif" <?= $status === 'Aktif' ? ' selected' : '' ?>>Aktif</option>
                    <option value="Selesai" <?= $status === 'Selesai' ? ' selected' : '' ?>>Selesai</option>
                </select>
                <button type="submit" class="btn btn-outline">Saring</button>
            </form>

            <!-- Tabel Data Event -->
            <section class="event-section">
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Nama Event</th>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Lokasi</th>
                                <th scope="col">Peserta</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($hasil)): ?>
                                <tr>
                                    <td colspan="6" class="muted" style="text-align:center">Tidak ada event yang cocok dengan filter.</td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach ($hasil as $index => $ev): ?>
                                <?php
                                $badgeClass = $ev['status'] === 'Aktif' ? 'badge-info' : 'badge-neutral';
                                ?>

                                <tr>
                                    <td><strong><?= e($ev['nama']) ?></strong></td>
                                    <td class="muted"><?= e($ev['tanggal']) ?></td>
                                    <td class="muted"><?= e($ev['lokasi']) ?></td>
                                    <td><strong><?= e($ev['peserta']) ?></strong></td>
                                    <td><span class="badge <?= $badgeClass ?>"><?= e($ev['status']) ?></span></td>
                                    <td class="actions-icon">
                                        <form method="POST" action="?page=admin/event" class="form-edit-event">
                                            <input type="hidden" name="id_event" value="<?= e($ev['id_event']) ?>">
                                            <button type="submit" name="pilih_edit_event" class="icon-btn" title="Edit">
                                                <?= icon('edit') ?>
                                            </button>
                                        </form>

                                        <a href="#"
                                            class="icon-btn"
                                            title="Lihat"
                                            data-event-toggle="<?= $index ?>"
                                            aria-expanded="false">
                                            <?= icon('eye-open') ?>
                                        </a>

                                        <form method="POST" action="?page=admin/hapus-event">
                                            <input type="hidden" name="id_event"
                                                value="<?= $ev['id_event'] ?>">

                                            <button type="submit" class="icon-btn" title="Hapus">
                                                <?= icon('trash') ?>
                                            </button>
                                        </form>

                                    </td>
                                </tr>

                                <tr class="event-detail-row" id="event-detail-<?= $index ?>" hidden>
                                    <td colspan="6">
                                        <div class="event-detail-box">
                                            <h3>Detail Event</h3>

                                            <div class="event-detail-grid">
                                                <div>
                                                    <span>Nama Event</span>
                                                    <strong><?= e($ev['nama']) ?></strong>
                                                </div>

                                                <div>
                                                    <span>Kategori</span>
                                                    <strong><?= e($ev['kategori'] ?? '-') ?></strong>
                                                </div>

                                                <div>
                                                    <span>Deskripsi</span>
                                                    <strong><?= e($ev['deskripsi'] ?? '-') ?></strong>
                                                </div>

                                                <div>
                                                    <span>Tanggal Mulai</span>
                                                    <strong><?= e(format_tanggal($ev['tanggal_mulai']) ?? '-') ?></strong>
                                                </div>

                                                <div>
                                                    <span>Tanggal Selesai</span>
                                                    <strong><?= e(format_tanggal($ev['tanggal_selesai']) ?? '-') ?></strong>
                                                </div>

                                                <div>
                                                    <span>Jam Mulai</span>
                                                    <strong><?= e(format_jam($ev['tanggal_mulai']) ?? '-') ?></strong>
                                                </div>

                                                <div>
                                                    <span>Jam Selesai</span>
                                                    <strong><?= e(format_jam($ev['tanggal_selesai']) ?? '-') ?></strong>
                                                </div>

                                                <div>
                                                    <span>Lokasi</span>
                                                    <strong><?= e($ev['lokasi']) ?></strong>
                                                </div>

                                                <div>
                                                    <span>Kuota</span>
                                                    <strong><?= e($ev['kuota'] ?? '-') ?></strong>
                                                </div>

                                                <div>
                                                    <span>Harga Tiket</span>
                                                    <strong><?= isset($ev['harga']) ? 'Rp ' . number_format((float) $ev['harga'], 0, ',', '.') : '-' ?></strong>
                                                </div>

                                                <div>
                                                    <span>Jumlah Peserta</span>
                                                    <strong><?= e($ev['peserta']) ?></strong>
                                                </div>

                                                <div>
                                                    <span>Status</span>
                                                    <strong><?= e($ev['status']) ?></strong>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($lastPage > 1): ?>
                    <nav class="pagination" aria-label="Navigasi halaman">
                        <?php if ($page > 1): ?>
                            <a href="<?= e($pageUrl($page - 1)) ?>" class="page-item" rel="prev" aria-label="Sebelumnya">&lt;</a>
                        <?php else: ?>
                            <span class="page-item" aria-disabled="true">&lt;</span>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $lastPage; $i++): ?>
                            <a href="<?= e($pageUrl($i)) ?>"
                                class="page-item<?= $i === $page ? ' is-active' : '' ?>"
                                <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
                        <?php endfor; ?>

                        <?php if ($page < $lastPage): ?>
                            <a href="<?= e($pageUrl($page + 1)) ?>" class="page-item" rel="next" aria-label="Berikutnya">&gt;</a>
                        <?php else: ?>
                            <span class="page-item" aria-disabled="true">&gt;</span>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </section>

            <!-- Card Pratinjau Formulir Buat Event Baru -->
            <section class="form-card" id="form-event">
                <div class="form-card-header">
                    <h2><?= $editEvent ? 'Edit Event yang Anda Pilih' : 'Formulir Buat Event Baru' ?></h2>
                    <p><?= $editEvent ? 'Ubah informasi event yang sudah dipilih.' : 'Pendaftaran event kemahasiswaan.' ?></p>
                </div>

                <form action="<?= $editEvent ? '?page=admin/update-event' : '?page=admin/tambah-event' ?>"
                    method="post" enctype="multipart/form-data">
                    <?php if ($editEvent): ?>
                        <input type="hidden" name="id_event" value="<?= e($editEvent['id_event']) ?>">
                    <?php endif; ?>
                    <div class="form-grid">
                        <!-- Nama Event -->
                        <div class="form-group">
                            <label for="nama_event">Nama Event</label>
                            <input type="text" id="nama_event" name="nama_event" class="form-control"
                                placeholder="Masukkan nama event resmi."
                                value="<?= e($editEvent['nama_event'] ?? '') ?>" required>
                        </div>

                        <!-- Kategori -->
                        <div class="form-group">
                            <label for="id_kategori">Kategori Event</label>
                            <select id="id_kategori" name="id_kategori" class="form-control" required>
                                <option value="" disabled <?= !$editEvent ? 'selected' : '' ?>>Pilih kategori..</option>
                                <?php foreach ($categories as $cat) { ?>
                                    <option value="<?= $cat['id_kategori'] ?>"
                                        <?= isset($editEvent['id_kategori']) && $editEvent['id_kategori'] == $cat['id_kategori'] ? 'selected' : '' ?>>
                                        <?= e($cat['nama_kategori']) ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <!-- Deskripsi Event (lebar penuh) -->
                        <div class="form-group form-group--full">
                            <label for="deskripsi">Deskripsi Event</label>
                            <textarea id="deskripsi" name="deskripsi" class="form-control form-control-textarea"
                                rows="4" placeholder="Jelaskan detail event.." required><?= e($editEvent['deskripsi'] ?? '') ?></textarea>
                        </div>

                        <!-- Tanggal Mulai & Selesai -->
                        <div class="form-group">
                            <label for="tanggal_mulai">Tanggal Mulai</label>
                            <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="form-control"
                                value="<?= isset($editEvent['tanggal_mulai']) ? date('Y-m-d', strtotime($editEvent['tanggal_mulai'])) : '' ?>"
                                required>
                        </div>

                        <div class="form-group">
                            <label for="tanggal_selesai">Tanggal Selesai</label>
                            <input type="date" id="tanggal_selesai" name="tanggal_selesai" class="form-control"
                                value="<?= isset($editEvent['tanggal_selesai']) ? date('Y-m-d', strtotime($editEvent['tanggal_selesai'])) : '' ?>"
                                required>
                        </div>

                        <!-- Jam Mulai & Berakhir -->
                        <div class="form-group">
                            <label for="jam_mulai">Jam Mulai</label>
                            <input type="time" id="jam_mulai" name="jam_mulai" class="form-control"
                                value="<?= isset($editEvent['tanggal_mulai']) ? date('H:i', strtotime($editEvent['tanggal_mulai'])) : '' ?>"
                                required>
                        </div>
                        <div class="form-group">
                            <label for="jam_selesai">Jam Berakhir</label>
                            <input type="time" id="jam_selesai" name="jam_selesai" class="form-control"
                                value="<?= isset($editEvent['tanggal_selesai']) ? date('H:i', strtotime($editEvent['tanggal_selesai'])) : '' ?>"
                                required>
                        </div>
                        <!-- Lokasi & Metode Pembayaran -->
                        <div class="form-group">
                            <label for="lokasi">Lokasi</label>
                            <input type="text" id="lokasi" name="lokasi" class="form-control"
                                placeholder="Contoh: Aula Gedung C"
                                value="<?= e($editEvent['lokasi'] ?? '') ?>" required>
                        </div>

                        <!-- <div class="form-group">
                            <label for="metode">Metode Pembayaran</label>
                            <select id="metode" name="metode" class="form-control">
                                <option value="" selected disabled>Pilih metode..</option>
                                <option value="bank">Transfer Bank</option>
                                <option value="wallet">E-Wallet</option>
                                <option value="qris">QRIS</option>
                                <option value="gratis">Gratis</option>
                            </select>
                        </div> -->

                        <!-- Kapasitas & Harga -->
                        <div class="form-group">
                            <label for="kuota">Kuota</label>
                            <input type="number" id="kuota" name="kuota" class="form-control"
                                placeholder="Contoh: 150"
                                value="<?= e($editEvent['kuota'] ?? '') ?>" required min="1">
                        </div>

                        <div class="form-group">
                            <label for="harga">Harga Tiket (Rp)</label>
                            <input type="number" id="harga" name="harga" class="form-control"
                                placeholder="Contoh: 75.000"
                                value="<?= e($editEvent['harga'] ?? '') ?>"
                                min="0" <?= $editEvent ? 'disabled' : 'required' ?>>
                        </div>

                        <!-- Banner Event (lebar penuh) -->
                        <div class="form-group form-group--full">
                            <span class="form-label">Banner Event *</span>
                            <label for="poster" class="upload-box">
                                <span class="upload-icon">&uarr;</span>
                                <span>Pilih berkas gambar banner event..</span>
                                <input type="file" id="poster" name="poster" accept="image/*" hidden
                                    <?= $editEvent ? '' : 'required' ?>>
                            </label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <?php if ($editEvent): ?>
                            <button type="submit" name="batal_edit_event" value="1" form="form-event" class="btn btn-outline">
                                Batal
                            </button>
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                        <?php else: ?>
                            <button type="reset" class="btn btn-outline">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan Event</button>
                        <?php endif; ?>
                    </div>
                </form>
            </section>
        </main>
    </div>

    <div class="sidebar-overlay" data-sidebar-close></div>

    <script src="../../../assets/js/admin.js"></script>
</body>

</html>