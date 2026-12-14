<?php
$base      = '../../';
$activeNav = 'home';
$navAnchors = [
    'home'     => '#beranda',
    'explore'  => '#jelajah',
    'partners' => '#mitra',
];

// index.php sudah memuat data.php; pakai require_once agar helper e() tidak
// dideklarasikan dua kali (fatal: cannot redeclare e()).
require_once __DIR__ . '/../../includes/data.php';

?>
<!DOCTYPE html>
<html lang="id" class="smooth-scroll">
<head>
<?php
$pageTitle  = 'Platform Manajemen & Penemuan Event Kampus';
$assetBase  = '../../assets';
$pageStyles = ['style.css'];
require __DIR__ . '/../../includes/head.php';
?>
</head>
<body>

<!-- ================= NAVBAR LANDING PAGE ================= -->
<?php require __DIR__ . '/../../includes/navbar.php'; ?>

<!-- ================= SECTION 1: BERANDA ================= -->
<section id="beranda" class="scroll-section">
    <!-- Hero Utama -->
    <div class="landing-hero">
        <div class="landing-container hero-grid">
            <div class="hero-content">
                <h1>Temukan Event Kampus Terbaik &amp; Berjejaring Lebih Luas</h1>
                <p>Pusat penemuan kegiatan akademik, seminar nasional, kompetisi mahasiswa, dan workshop sertifikasi profesional terpadu dalam satu platform digital eksklusif.</p>
                <div class="hero-buttons">
                    <a href="#jelajah" class="btn btn-primary">Jelajah Sekarang</a>
                    <a href="#mitra" class="btn btn-white">Daftar Organisasi</a>
                </div>
            </div>

            <div class="hero-stats">
                <?php foreach ($stats as [$value, $label]): ?>
                    <div class="hero-stat-card">
                        <strong><?= e($value) ?></strong>
                        <span><?= e($label) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Sorotan Minggu Ini -->
    <?php if (!empty($featured)): ?>
    <div class="landing-container highlight-wrap">
        <div class="landing-section-head">
            <h2>Sorotan Minggu Ini</h2>
            <p>Event pilihan dengan antusiasme pendaftar tertinggi</p>
        </div>

        <div class="highlight-grid">
            <!-- Kartu Visual Tiket -->
            <div class="ticket-mockup"> 
                <div class="mockup-top">
                    <span class="mockup-label">TIKET ELEKTRONIK RESMI</span>
                    <span class="mockup-badge">E</span>
                </div>
                <div class="mockup-middle">
                    <h3><?= e($featured['nama_event']) ?></h3>
                    <p><?= e(($featured['hari'] ?? '') . ', ' . date('d M Y', strtotime($featured['tanggal_mulai']))) ?></p>
                </div>
                <div class="mockup-bottom">
                    <div>
                        <span class="mockup-owner-label">UKM PENYELENGGARA</span>
                        <strong class="mockup-owner-name"><?= e($featured['singkatan']) ?></strong>
                    </div>
                    <span class="mockup-qr">QR</span>
                </div>
            </div>

            <!-- Deskripsi Sorotan -->
            <div class="highlight-info">
                <h3><?= e($featured['nama_event']) ?></h3>
                <p><?= e($featured['deskripsi']) ?></p>
                <ul class="highlight-perks"></ul>
                <form action="<?= e($routes['daftar_event']) ?>" method="post">
                    <input type="hidden" name="id_event" value="<?= (int)$featured['id_event'] ?>">
                    <button type="submit" class="btn btn-primary">Lihat Detail Acara</button>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
</section>

<!-- ================= SECTION 2: JELAJAH EVENT ================= -->
<section id="jelajah" class="scroll-section">
    <div class="landing-container explore-wrap">
        <h2 class="explore-heading">Jelajahi Berbagai Event Kampus</h2>

        <!-- Bar Pencarian & Filter -->
        <form class="explore-filter-bar" onsubmit="return false;">
            <input type="text" id="explore-search" class="filter-search" placeholder="Cari judul event, organisasi, atau kata kunci..">
            <select class="filter-select">
                <option value="">Kategori</option>
                <option value="SEMINAR">Seminar</option>
                <option value="WORKSHOP">Workshop</option>
                <option value="KOMPETISI">Kompetisi</option>
                <option value="WEBINAR">Webinar</option>
            </select>
            <select class="filter-select">
                <option value="">Lokasi</option>
                <option value="Gedung C">Aula Utama Gedung C</option>
                <option value="Rektorat">Gedung Rektorat</option>
            </select>
            <select class="filter-select">
                <option value="">Tanggal</option>
                <option value="maret">Maret 2026</option>
                <option value="april">April 2026</option>
            </select>
            <select class="filter-select">
                <option value="">Harga</option>
                <option value="berbayar">Berbayar</option>
                <option value="gratis">Gratis</option>
            </select>
            <button type="submit" class="btn btn-primary">Terapkan</button>
        </form>

        <!-- Pill Kategori -->
        <div class="category-pills" role="tablist">
            <?php foreach ($categories as $cat): ?>
                <?php $namaKategori = $cat['nama_kategori']; ?>
                <button type="button"
                    class="cat-pill<?= $namaKategori === 'Semua' ? ' is-active' : '' ?>"
                    data-filter-cat="<?= e($namaKategori) ?>"><?= e($namaKategori) ?></button>
            <?php endforeach; ?>
        </div>

        <!-- Daftar Event -->
        <div class="event-cards-grid" id="event-grid">
            <?php foreach ($eventsDb as $ev):
                $img = $storageModel->getImage($ev['poster']);
            ?>
                <article class="catalog-card"
                    data-category="<?= e($ev['nama_kategori']) ?>"
                    style="display: <?= strtotime($ev['tanggal_mulai']) < time() ? 'none' : '' ?>;">
                    <div class="catalog-thumb">
                        <?php if ($img): ?>
                            <img src="<?= e($img) ?>" alt="<?= e($ev['nama_event']) ?>">
                        <?php endif; ?>
                    </div>
                    <div class="catalog-body">
                        <span class="cat-tag"><?= e(strtoupper($ev['nama_kategori'])) ?></span>
                        <h3 class="catalog-title"><?= e($ev['nama_event']) ?></h3>
                        <div class="catalog-meta">
                            <span>Tanggal: <?= e(format_tanggal($ev['tanggal_mulai'])) ?></span>
                            <span>Lokasi: <?= e($ev['lokasi']) ?></span>
                        </div>
                        <div class="catalog-footer">
                            <strong class="catalog-price">Rp <?= e(format_angka($ev['harga'])) ?></strong>
                            <form action="<?= e($routes['daftar_event']) ?>" method="post">
                                <input type="hidden" name="id_event" value="<?= (int)$ev['id_event'] ?>">
                                <button type="submit" class="btn btn-primary btn-sm-card">Daftar</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ================= SECTION 3: MITRA ================= -->
<section id="mitra" class="scroll-section">
    <!-- Hero Kemitraan (Dark Navy) -->
    <div class="partner-hero">
        <div class="landing-container partner-hero-grid">
            <div class="partner-hero-left">
                <h2>Publikasikan Event Kampus &amp; Jangkau Ribuan Mahasiswa Potensial</h2>
                <p>Solusi terintegrasi untuk BEM, Himpunan Mahasiswa (HMP), UKM, dan mitra industri untuk mengelola registrasi tiket, presensi QR code, hingga distribusi e-sertifikat otomatis.</p>

                <div class="hero-buttons">
                    <a href="index.php" class="btn btn-primary">Ajukan Jadi Mitra Event &rarr;</a>
                    <a href="#cara-kerja" class="btn btn-dark-outline">&#128214; Pelajari Panduan &amp; Syarat</a>
                </div>

                <div class="partner-mini-stats">
                    <div>
                        <strong>120+</strong>
                        <span>Organisasi &amp; UKM Aktif</span>
                    </div>
                    <div>
                        <strong>45K+</strong>
                        <span>Tiket Terdistribusi</span>
                    </div>
                    <div>
                        <strong>99.8%</strong>
                        <span>Verifikasi QR Sukses</span>
                    </div>
                </div>
            </div>

            <!-- Kartu Pratinjau Portal Penyelenggara -->
            <div class="partner-preview-card">
                <div class="preview-card-head">
                    <div class="preview-org">
                        <span class="preview-org-icon">&#9638;</span>
                        <div>
                            <strong>Portal Penyelenggara</strong>
                            <span>HMTI Polinema (Terverifikasi)</span>
                        </div>
                    </div>
                    <span class="live-scanner-pill">Live Scanner</span>
                </div>

                <div class="preview-event-box">
                    <div class="preview-event-top">
                        <div>
                            <span class="preview-mini-label">EVENT MENDATANG</span>
                            <h4>National Tech Summit 2026</h4>
                            <p>Auditorium Utama Lt. 8 &bull; <strong>320/400 Kuota</strong></p>
                        </div>
                        <span class="preview-qr-box">QR</span>
                    </div>

                    <div class="preview-feed-row">
                        <span><i class="feed-dot"></i> Budi Gunawan (2141720088)</span>
                        <strong class="feed-tag">PRESENSI VALID</strong>
                    </div>
                    <div class="preview-feed-row">
                        <span><i class="feed-dot"></i> Aryakavi (2141720092)</span>
                        <strong class="feed-tag">SKPI TERINTEGRASI</strong>
                    </div>
                </div>

                <div class="preview-card-foot">
                    <span>Status Kemitraan: <strong>Aktif Resmi</strong></span>
                    <strong class="free-hassle">100% Bebas Ribet &#10004;</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Bar Organisasi & Himpunan Mahasiswa -->
    <div class="org-logos-band">
        <div class="landing-container">
            <p class="org-band-title">BEKERJASAMA DENGAN ORGANISASI &amp; HIMPUNAN MAHASISWA TERKEMUKA</p>
            <div class="org-logos-grid">
                <?php foreach ($orgs as $org): ?>
                    <div class="org-logo-box">
                        <?= e($org['nama_ukm']) ?>
                        <small><?= e($org['jumlah_event']) ?> Event Terdaftar</small>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Fitur Lengkap Penyelenggara -->
    <div class="landing-container features-wrap">
        <span class="section-eyebrow">&#10004; FITUR LENGKAP PENYELENGGARA</span>
        <h2 class="features-heading">Semua yang Anda Butuhkan untuk Menyukseskan Event Kampus</h2>
        <p class="features-sub">Otomatisasi seluruh alur operasional acara tanpa form manual Google Spreadsheet dan tanpa kendala sertifikat ganda.</p>

        <div class="features-grid">
            <?php foreach ($features as [$code, $title, $desc]): ?>
                <article class="feature-card">
                    <span class="feature-icon"><?= e($code) ?></span>
                    <h3><?= e($title) ?></h3>
                    <p><?= e($desc) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Alur Pendaftaran Mudah (5 Langkah) -->
    <div class="steps-band" id="cara-kerja">
        <div class="landing-container">
            <span class="steps-eyebrow">ALUR PENDAFTARAN MUDAH</span>
            <h2 class="steps-heading">Bagaimana Cara Kerja Menjadi Mitra?</h2>
            <p class="steps-sub">Hanya butuh 4 langkah mudah untuk mulai mempublikasikan dan mengelola acara kampus Anda secara profesional.</p>

            <div class="steps-grid">
                <?php foreach ($steps as $l): ?>
                    <div class="step-card">
                        <span class="step-num<?= ($l[0] === '1' || $l[0] === 1) ? ' is-first' : '' ?>"><?= (int)$l[0] ?></span>
                        <h3><?= e($l[1]) ?></h3>
                        <p><?= e($l[2]) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="steps-cta">
                <a href="index.php" class="btn btn-primary">Mulai Registrasi Organisasi &rsaquo;</a>
            </div>
        </div>
    </div>

    <!-- Pertanyaan Sering Diajukan (FAQ) -->
    <div class="landing-container faq-wrap" id="faq">
        <div class="landing-section-head">
            <h2>Pertanyaan Sering Diajukan</h2>
            <p>Temukan jawaban cepat atas pertanyaan mendasar seputar platform</p>
        </div>

        <div class="faq-list">
            <?php foreach ($faqs as [$question, $answer]): ?>
                <div class="faq-item">
                    <button type="button" class="faq-question" aria-expanded="false">
                        <span><?= e($question) ?></span>
                        <span class="faq-chevron">&#9662;</span>
                    </button>
                    <div class="faq-answer" hidden>
                        <p><?= e($answer) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Banner CTA Oranye Bawah -->
    <div class="cta-orange-banner">
        <div class="landing-container">
            <h2>Siap Mengadakan Event Kampus Terbaik Anda?</h2>
            <p>Bergabunglah dengan ratusan pengurus organisasi mahasiswa yang telah menyederhanakan registrasi, presensi, dan sertifikasi bersama EventIn.</p>
            <a href="index.php?page=register-admin" class="btn btn-white">Daftar Sebagai Penyelenggara</a>
        </div>
    </div>
</section>

<!-- ================= SECTION 4: SYARAT & KEBIJAKAN ================= -->
<?php foreach ($legalSections as $legal): ?>
    <section class="scroll-section legal-wrap" id="<?= e($legal['id']) ?>">
        <div class="landing-container">
            <div class="landing-section-head">
                <h2><?= e($legal['judul']) ?></h2>
                <p><?= e($legal['sub']) ?></p>
            </div>
            <div class="legal-copy">
                <?php foreach ($legal['paragraf'] as $paragraf): ?>
                    <p><?= e($paragraf) ?></p>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endforeach; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

<script src="../../assets/js/main.js"></script>
</body>
</html>
