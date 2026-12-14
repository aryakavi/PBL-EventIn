<?php

/**
 * Variabel yang dikirim dari index.php
 *
 * @var array $routes
 * @var array $stats
 * @var array|null $featured
 * @var array $partners
 * @var array $categories
 * @var array $eventsDb
 * @var array $steps
 * @var array $features
 * @var array $orgs
 * @var array $faqs
 */
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>EventIn - Temukan Event Kampus Terbaik</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700;800&family=Geist+Mono:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="icon" href="assets/img/logo-eventin.png" type="image/png">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= e((string) @filemtime(__DIR__ . '/../../assets/css/style.css')) ?>">
</head>

<body id="hero">
    <?php require __DIR__ . '/../../includes/navbar.php'; ?>

    <main>
        <!-- Hero -->
        <section class="hero">
            <div class="hero-text">
                <span class="hero-tag">SISTEM INTEGRASI KAMPUS</span>
                <h1>Temukan Event Kampus Terbaik &amp; Berjejaring Lebih Luas</h1>
                <p>Pusat penemuan kegiatan akademik, seminar nasional, kompetisi mahasiswa, dan workshop sertifikasi profesional terpadu dalam satu platform digital eksklusif.</p>
                <div class="hero-actions">
                    <a class="btn btn-primary" href="<?= e($routes['explore']) ?>">Jelajah Sekarang</a>
                    <a class="btn btn-white" href="<?= e($routes['register-admin']) ?>">Daftar Admin</a>
                </div>
            </div>
            <div class="hero-stats">
                <?php foreach ($stats as [$value, $label]): ?>
                    <div class="stat-card">
                        <strong><?= e($value) ?></strong>
                        <span><?= e($label) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Sorotan minggu ini -->
        <section class="section featured">
            <div class="section-header">
                <h2>Sorotan Minggu Ini</h2>
                <p>Event Terbaru</p>
                <hr>
            </div>
            <div class="featured-body">
                <div class="ticket-mockup">
                    <div class="ticket-top">
                        <span class="ticket-label">TIKET ELEKTRONIK RESMI</span>
                        <span class="ticket-badge">E</span>
                    </div>
                    <hr class="ticket-line">
                    <div class="ticket-info">
                        <h3><?= e($featured['nama_event']) ?></h3>
                        <p><?= e($featured['hari']) ?>, <?= e(date('d M Y', strtotime($featured['tanggal_mulai']))) ?></p>
                    </div>
                    <div class="ticket-bottom">
                        <div>
                            <small>UKM Penyelenggara</small>
                            <strong><?= e($featured['singkatan']) ?></strong>
                        </div>
                        <!-- <span class="ticket-qr">QR</span> -->
                    </div>
                </div>

                <div class="featured-detail">
                    <h3><?= e($featured['nama_event']) ?></h3>
                    <p><?= e($featured['deskripsi']) ?></p>
                    <form action="<?= e($routes['daftar_event']) ?>" method="post">
                        <input type="hidden" name="id_event" value="<?= e($featured['id_event']) ?>">
                        <button class="btn btn-primary" type="submit">Lihat Detail Acara</button>
                    </form>
                </div>
            </div>
        </section>

        <!-- Event terpopuler -->
        <section class="section popular" id="explore">
            <div class="section-header">
                <h2>Daftar Event</h2>
                <p>Pilih kategori yang paling sesuai dengan minat akademik dan karir Anda</p>
                <hr>
            </div>

            <div class="chips" role="tablist" aria-label="Filter kategori">
                <?php foreach ($categories as $slug): ?>
                    <button type="button"
                        class="chip<?= $slug['nama_kategori'] === 'Semua' ? ' is-active' : '' ?>"
                        data-filter="<?= e($slug['nama_kategori']) ?>"><?= e($slug['nama_kategori']) ?></button>
                <?php endforeach; ?>
            </div>

            <div class="event-grid" id="event-grid">
                <?php foreach ($eventsDb as $ev):
                    $img = $storageModel->getImage($ev['poster'], 600) ?>
                    <article class="event-card"
                        data-category="<?= e($ev['nama_kategori']) ?>" style="display: <?= strtotime($ev['tanggal_mulai']) < time() ? 'none' : '' ?>;">
                        <div class="event-cover cover-<?= $ev['id_event'] ?>"
                            <?php if ($img): ?>style="background-image: url('<?= e($img) ?>');" <?php endif; ?>>
                            <span class="event-badge"><?= e(strtoupper($ev['nama_kategori'])) ?></span>
                        </div>
                        <div class="event-body">
                            <h3><?= e($ev['nama_event']) ?></h3>
                            <div class="event-meta">
                                <p>Tanggal: <?= e(format_tanggal($ev['tanggal_mulai'])) ?></p>
                                <p>Lokasi: <?= e($ev['lokasi']) ?></p>
                            </div>
                            <div class="event-footer">
                                <span class="price">Rp.<?= e(format_angka($ev['harga'])) ?></span>
                                <form action="<?= e($routes['daftar_event']) ?>" method="post">
                                    <input type="hidden" name="id_event" value="<?= (int)$ev['id_event'] ?>">
                                    <button class="btn btn-primary">Daftar</button>
                            </div>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Cara kerja -->
        <section class="section how">
            <div class="section-header">
                <h2>Bagaimana EventIn Bekerja?</h2>
                <p>Empat langkah mudah memulai perjalanan pengembangan diri Anda</p>
                <hr>
            </div>
            <div class="steps">
                <?php foreach ($steps as $i => [$num, $title, $desc]): ?>
                    <div class="step">
                        <div class="step-content">
                            <span class="step-num"><?= e($num) ?></span>
                            <h4><?= e($title) ?></h4>
                            <p><?= e($desc) ?></p>
                        </div>
                        <?php if ($i < count($steps) - 1): ?>
                            <span class="step-line" aria-hidden="true"></span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Untuk penyelenggara -->
        <section class="organizers">
            <div class="organizers-head">
                <h2>Solusi Terbaik Bagi Penyelenggara Event</h2>
                <p>Kelola pendaftaran, transaksi pembayaran, absensi digital, hingga pengiriman sertifikat secara instan dan efisien.</p>
            </div>
            <div class="feature-grid">
                <?php foreach ($features as [$code, $title, $desc]): ?>
                    <div class="feature-card">
                        <span class="feature-icon"><?= e($code) ?></span>
                        <h4><?= e($title) ?></h4>
                        <p><?= e($desc) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="organizers-cta">
                <a class="btn btn-primary" href="<?= e($routes['register-admin']) ?>">Daftar Sebagai Penyelenggara</a>
            </div>
        </section>

        <!-- Organisasi terdaftar -->
        <section class="section orgs" id="partners">
            <div class="section-header">
                <h2>Organisasi &amp; Himpunan Terdaftar</h2>
                <p>Bekerjasama langsung dengan Unit Kegiatan Mahasiswa dari berbagai kampus terkemuka</p>
                <hr>
            </div>
            <div class="org-grid">
                <?php foreach ($orgs as $org): ?>
                    <?php $orgLogo = !empty($org['logo']) ? $storageModel->getImage($org['logo'], 96) : null; ?>
                    <div class="org-card">
                        <?php if ($orgLogo): ?>
                            <img class="org-logo"
                                src="<?= e($orgLogo) ?>"
                                alt="Logo <?= e($org['nama_ukm']) ?>">
                        <?php else: ?>
                            <span class="org-logo" aria-hidden="true">
                                <?= e(mb_strtoupper(mb_substr($org['singkatan'] ?: $org['nama_ukm'], 0, 2))) ?>
                            </span>
                        <?php endif; ?>
                        <div>
                            <strong><?= e($org['nama_ukm']) ?></strong>
                            <span><?= e($org['jumlah_event']) ?> Event Terdaftar</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- FAQ / Pusat Bantuan -->
        <section class="section faq" id="faq">
            <div class="section-header">
                <h2>Pertanyaan Sering Diajukan</h2>
                <p>Temukan jawaban cepat atas pertanyaan mendasar seputar platform</p>
                <hr>
            </div>
            <div class="faq-list">
                <?php foreach ($faqs as [$q, $a]): ?>
                    <details class="faq-item">
                        <summary>
                            <span><?= e($q) ?></span>
                            <span class="faq-icon" aria-hidden="true">v</span>
                        </summary>
                        <p><?= e($a) ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- CTA akhir -->
        <section class="final-cta">
            <h2>Siap Meningkatkan Pengalaman Akademik Anda?</h2>
            <p>Daftarkan diri secara gratis hari ini dan mulailah mengeksplorasi ribuan peluang berharga di sekitarmu.</p>
            <a class="btn btn-primary" href="<?= e($routes['register']) ?>">Buat Akun Sekarang</a>
        </section>

        <!-- Syarat & Ketentuan -->
        <section class="section legal-section" id="syarat-ketentuan">
            <div class="section-header">
                <h2>Syarat &amp; Ketentuan</h2>
                <p>Ketentuan penggunaan platform EventIn bagi peserta dan penyelenggara</p>
                <hr>
            </div>
            <div class="legal-copy">
                <p>Dengan menggunakan EventIn, Anda menyetujui untuk memberikan data yang benar saat mendaftar akun dan memesan tiket. Tiket bersifat pribadi dan tidak dapat dipindahtangankan tanpa persetujuan penyelenggara.</p>
                <p>Penyelenggara bertanggung jawab atas kebenaran informasi event, kuota, harga, dan pelaksanaan kegiatan. EventIn menyediakan platform registrasi, pembayaran, presensi, dan penerbitan e-sertifikat, namun tidak menjadi pihak dalam sengketa antara peserta dan penyelenggara.</p>
                <p>EventIn berhak menonaktifkan akun yang terbukti menyalahgunakan platform, termasuk pemalsuan bukti pembayaran, pendaftaran ganda, atau penyalahgunaan e-tiket.</p>
            </div>
        </section>

        <!-- Kebijakan Privasi -->
        <section class="section legal-section" id="kebijakan-privasi">
            <div class="section-header">
                <h2>Kebijakan Privasi</h2>
                <p>Bagaimana EventIn mengelola dan melindungi data pengguna</p>
                <hr>
            </div>
            <div class="legal-copy">
                <p>EventIn mengumpulkan data nama, email, nomor telepon, nomor induk mahasiswa, dan riwayat pendaftaran event. Data tersebut dipakai untuk keperluan registrasi, verifikasi pembayaran, presensi, penerbitan sertifikat, dan pelaporan kegiatan penyelenggara.</p>
                <p>Kami tidak menjual data pengguna kepada pihak ketiga. Data hanya dibagikan kepada penyelenggara event terkait dan penyedia layanan pembayaran sejauh diperlukan untuk menjalankan layanan.</p>
                <p>Anda dapat meminta pembaruan atau penghapusan data melalui menu Profil atau Pusat Bantuan. Permintaan penghapusan akan diproses setelah kewajiban administrasi event yang masih berjalan selesai.</p>
            </div>
        </section>

    </main>

    <?php require __DIR__ . '/../../includes/footer.php'; ?>

    <script src="assets/js/main.js"></script>
</body>

</html>

