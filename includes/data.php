<?php
require_once __DIR__ . '/../app/models/Storage.php';
require_once __DIR__ . '/icons.php';
$storageModel = new Storage();
/**
 * Data & helper untuk landing page EventIn.
 * Semua konten dipisah di sini supaya index.php tetap bersih.
 */

// Jaring pengaman: kalau file ini tanpa sengaja dimuat dua kali (mis. satu lewat
// path relatif, satu lewat __DIR__), hentikan include kedua supaya tidak fatal
// "Cannot redeclare e()". Data & helper sudah tersedia dari include pertama.
if (function_exists('e')) {
    return;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Helper dipakai banyak view. Dibungkus function_exists() supaya file ini aman
 * walau tanpa sengaja dimuat dua kali (fatal: cannot redeclare e()).
 */
if (!function_exists('e')) {
    /** Escape output HTML. */
    function e(string|null $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }

    function format_angka(int|float|string $angka): string
    {
        return number_format((float) $angka, 0, ',', '.');
    }

    function format_tanggal_jam($tanggal): string
    {
        $format = new IntlDateFormatter(
            'id_ID',
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            'Asia/Jakarta',
            IntlDateFormatter::GREGORIAN,
            "EEEE, d MMMM yyyy (HH.mm)"
        );

        return $format->format(strtotime($tanggal));
    }

    function format_tanggal($tanggal): string
    {
        $format = new IntlDateFormatter(
            'id_ID',
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            'Asia/Jakarta',
            IntlDateFormatter::GREGORIAN,
            "EEEE, d MMMM yyyy"
        );

        return $format->format(strtotime($tanggal));
    }

    function format_jam($tanggal): string
    {
        $format = new IntlDateFormatter(
            'id_ID',
            IntlDateFormatter::NONE,
            IntlDateFormatter::SHORT,
            'Asia/Jakarta'
        );

        return $format->format(strtotime($tanggal));
    }

    /**
     * Cari file gambar event di assets/img (event-1.jpg / .jpeg / .png / .webp).
     * Mengembalikan path relatif, atau null kalau belum ada filenya.
     */
    function event_image(int $n): ?string
    {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $rel = "assets/img/event-{$n}.{$ext}";
            if (is_file(__DIR__ . '/../' . $rel)) {
                return $rel;
            }
        }
        return null;
    }
}

$routes = [
    'home'      => '?page=home#hero',
    'explore'   => '?page=home#explore',   // explore-events.php
    'partners'  => '?page=home#partners',
    'login' => '?page=login',
    'register' => '?page=register',
    'register-admin' => '?page=register-admin',
    'tiket' => '?page=tiket',
    'daftar_event' => '?page=detail_event',
    'konfirmasi' => '?page=konfirmasi_pembayaran',
    'pembayaran'    => '?page=pembayaran'  // event-detail.php
];

$stats = [];

$featured = [
    'ticket_title' => 'Simposium Nasional AI & Masa Depan Pendidikan Tinggi',
    'ticket_meta'  => 'Rabu, 25 April 2026 | Auditorium Gedung Sipil Lt. 8',
    'ticket_owner' => 'Budi Gunawan',
    'title'        => 'Simposium AI & Pendidikan Tinggi',
    'desc'         => 'Menghadirkan para ahli komputasi awan dan praktisi akademis guna mendiskusikan integrasi teknologi kecerdasan buatan dalam kurikulum masa kini. Dapatkan sertifikat berstandar nasional dan jalin relasi langsung dengan pelaku industri terkemuka.',
    'perks'        => [
        'Sertifikat Resmi Terintegrasi SKPI',
        'Sesi Networking Eksklusif Pembicara',
        'Konsumsi Lengkap & Goodie Bag',
    ],
];

$partners = ['Logo Mitra 1', 'Logo Mitra 2', 'Logo Mitra 3', 'Logo Mitra 4', 'Logo Mitra 5', 'Logo Mitra 6'];

$cardCategories = ['Semua', 'Workshop', 'Kompetisi', 'Webinar', 'Seminar', 'Workshop'];
$events = [];
foreach ($cardCategories as $i => $cat) {
    $n = $i + 1;
    $events[] = [
        'n'        => $n,
        'category' => $cat,
        'title'    => "Judul Event Eksklusif Ke-{$n} Kampus Utama",
        'date'     => '24 Maret 2026',
        'location' => 'Aula Utama Gedung C',
        'price'    => 'Rp 45.000',
    ];
}

$steps = [
    ['1', 'Daftar Akun',       'Buat profil mahasiswa menggunakan alamat email resmi institusi kampus Anda.'],
    ['2', 'Pilih Event',       'Temukan ratusan kegiatan menarik sesuai minat akademik dan organisasi.'],
    ['3', 'Ikuti Event',       'Hadiri sesi secara langsung maupun online via tautan video terintegrasi.'],
    ['4', 'Sertifikat Digital', 'Unduh sertifikat resmi otomatis langsung dari dashboard akun Anda.'],
];

$features = [
    ['F1', 'Dasbor Analitik',        'Pantau demografi dan statistik jumlah pendaftar secara langsung.'],
    ['F2', 'E-Sertifikat Otomatis',  'Buat template dan kirim sertifikat massal dalam satu klik.'],
    ['F3', 'Manajemen Presensi',     'Sistem absensi berbasis pindai QR code yang cepat dan aman.'],
    ['F4', 'Laporan Terpadu',        'Unduh berkas laporan pendaftaran dan keuangan yang siap saji.'],
];

$orgs = [
    ['Himpunan Mahasiswa Jurusan 1', '120 Anggota Terdaftar'],
    ['Himpunan Mahasiswa Jurusan 2', '160 Anggota Terdaftar'],
    ['Himpunan Mahasiswa Jurusan 3', '200 Anggota Terdaftar'],
    ['Unit Kegiatan Mahasiswa 4',    '178 Anggota Terdaftar'],
    ['Unit Kegiatan Mahasiswa 5',    '210 Anggota Terdaftar'],
    ['Unit Kegiatan Mahasiswa 6',    '242 Anggota Terdaftar'],
];


$faqs = [
    [
        'Apakah platform ini gratis bagi seluruh mahasiswa?',
        'Pembuatan akun mahasiswa gratis. Anda hanya membayar harga tiket pada event berbayar yang dipilih. Event gratis tetap dapat diikuti tanpa biaya.',
    ],
    [
        'Bagaimana cara melakukan verifikasi e-sertifikat yang sah?',
        'Setiap e-sertifikat memiliki kode QR dan nomor seri unik. Pindai QR tersebut atau masukkan nomor seri pada halaman verifikasi untuk memastikan sertifikat diterbitkan oleh EventIn dan terhubung dengan data kehadiran Anda.',
    ],
    [
        'Metode pembayaran apa saja yang saat ini didukung?',
        'EventIn mendukung QRIS, Virtual Account bank nasional (BCA, BNI, BRI, Mandiri), dompet digital, dan transfer bank manual. Bukti transfer manual akan diverifikasi oleh admin penyelenggara.',
    ],
    [
        'Bagaimana jika saya terlambat menghadiri event yang sudah dibeli?',
        'Tiket Anda tetap berlaku selama sesi presensi belum ditutup oleh panitia. Datanglah secepatnya dan tunjukkan e-tiket atau kode QR kepada petugas di lokasi. Kebijakan keterlambatan akhir tetap mengikuti ketentuan penyelenggara.',
    ],
    [
        'Bagaimana cara mengajukan pengembalian dana (refund)?',
        'Ajukan refund melalui menu Tiket Saya paling lambat 3 hari sebelum event dimulai. Refund juga diproses penuh apabila event dibatalkan oleh penyelenggara. Dana dikembalikan ke metode pembayaran semula dalam 7-14 hari kerja.',
    ],
];

// Konten halaman legal; dipakai bersama oleh landing dan beranda rework.
$legalSections = [
    [
        'id'       => 'syarat-ketentuan',
        'judul'    => 'Syarat & Ketentuan',
        'sub'      => 'Ketentuan penggunaan platform EventIn bagi peserta dan penyelenggara',
        'paragraf' => [
            'Dengan menggunakan EventIn, Anda menyetujui untuk memberikan data yang benar saat mendaftar akun dan memesan tiket. Tiket bersifat pribadi dan tidak dapat dipindahtangankan tanpa persetujuan penyelenggara.',
            'Penyelenggara bertanggung jawab atas kebenaran informasi event, kuota, harga, dan pelaksanaan kegiatan. EventIn menyediakan platform registrasi, pembayaran, presensi, dan penerbitan e-sertifikat, namun tidak menjadi pihak dalam sengketa antara peserta dan penyelenggara.',
            'EventIn berhak menonaktifkan akun yang terbukti menyalahgunakan platform, termasuk pemalsuan bukti pembayaran, pendaftaran ganda, atau penyalahgunaan e-tiket.',
        ],
    ],
    [
        'id'       => 'kebijakan-privasi',
        'judul'    => 'Kebijakan Privasi',
        'sub'      => 'Bagaimana EventIn mengelola dan melindungi data pengguna',
        'paragraf' => [
            'EventIn mengumpulkan data nama, email, nomor telepon, nomor induk mahasiswa, dan riwayat pendaftaran event. Data tersebut dipakai untuk keperluan registrasi, verifikasi pembayaran, presensi, penerbitan sertifikat, dan pelaporan kegiatan penyelenggara.',
            'Kami tidak menjual data pengguna kepada pihak ketiga. Data hanya dibagikan kepada penyelenggara event terkait dan penyedia layanan pembayaran sejauh diperlukan untuk menjalankan layanan.',
            'Anda dapat meminta pembaruan atau penghapusan data melalui menu Profil atau Pusat Bantuan. Permintaan penghapusan akan diproses setelah kewajiban administrasi event yang masih berjalan selesai.',
        ],
    ],
];

$footerNav = [
    'Beranda'      => 'home',
    'Jelajah Event' => 'explore',
    'Mitra Kampus' => 'partners',
];
$footerSupport = [
    'Pusat Bantuan'      => 'faq',
    'Syarat & Ketentuan' => 'syarat-ketentuan',
    'Kebijakan Privasi'  => 'kebijakan-privasi',
];
$socials       = ['Fb', 'Ig', 'X', 'In'];

$ringkasanPesanan = [
    'judul'    => 'Workshop Pembuatan Aplikasi Seluler Tanpa Kode (No-Code App)',
    'tiket'    => '1x Tiket Akses Mandiri Utama',
    'subtotal' => 'Rp 75.000',
    'admin'    => 'Rp 2.500',
    'total'    => 'Rp 77.500',
];

$daftarTiket = [
    [
        'id'           => 'tiket-1',
        'kategori'     => 'WORKSHOP',
        'status_tiket' => 'TERKONFIRMASI',
        'status'       => 'aktif',
        'judul'        => 'Workshop Pembuatan Aplikasi Seluler Tanpa Kode',
        'tanggal'      => 'Sabtu, 28 April 2026',
        'lokasi'       => 'Gedung D Lab Multimedia',
        'gambar'       => 'https://images.unsplash.com/photo-1531482615713-2afd69097998?auto=format&fit=crop&w=300&q=80',
        'kode'         => 'EVIN-9872109-APP',
        'pemilik'      => 'Shin Ryujin (Aryakavi)',
        'nim'          => '240910291',
        'akses'        => 'Akses Penuh + Sertifikat Utama',
        'meja'         => 'Lab Multimedia 2 - Meja 14',
        'sesi'         => 'Pagi (08:30 - 15:30 WIB)',
        'terbuka'      => false,
    ],
    [
        'id'           => 'tiket-2',
        'kategori'     => 'SEMINAR',
        'status_tiket' => 'TERKONFIRMASI',
        'status'       => 'aktif',
        'judul'        => 'Simposium Nasional Masa Depan Teknologi Blockchain',
        'tanggal'      => 'Selasa, 12 Mei 2026',
        'lokasi'       => 'Rektorat Lt. 4 Polinema',
        'gambar'       => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=300&q=80',
        'kode'         => 'EVIN-5541023-BLK',
        'pemilik'      => 'Shin Ryujin (Aryakavi)',
        'nim'          => '240910291',
        'akses'        => 'Peserta Reguler + E-Sertifikat SKPI',
        'meja'         => 'Auditorium Lt. 4 - Kursi B12',
        'sesi'         => 'Pagi (09:00 - 13:00 WIB)',
        'terbuka'      => false,
    ],
    [
        'id'           => 'tiket-3',
        'kategori'     => 'SEMINAR',
        'status_tiket' => 'SELESAI',
        'status'       => 'selesai',
        'judul'        => 'Webinar Kewirausahaan Startup Digital',
        'tanggal'      => 'Kamis, 10 April 2026',
        'lokasi'       => 'Online Zoom Meeting',
        'gambar'       => 'https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?auto=format&fit=crop&w=300&q=80',
        'kode'         => 'EVIN-2210847-WEB',
        'pemilik'      => 'Shin Ryujin (Aryakavi)',
        'nim'          => '240910291',
        'akses'        => 'Peserta Reguler + E-Sertifikat SKPI',
        'meja'         => 'Online - Ruang Utama',
        'sesi'         => 'Siang (13:00 - 16:00 WIB)',
        'terbuka'      => false,
    ],
    [
        'id'           => 'tiket-4',
        'kategori'     => 'WORKSHOP',
        'status_tiket' => 'DIBATALKAN',
        'status'       => 'batal',
        'judul'        => 'Workshop UI/UX Design Thinking',
        'tanggal'      => 'Jumat, 3 April 2026',
        'lokasi'       => 'Lab Multimedia D',
        'gambar'       => 'https://images.unsplash.com/photo-1586717791821-3f44a563fa4c?auto=format&fit=crop&w=300&q=80',
        'kode'         => 'EVIN-3390412-UIX',
        'pemilik'      => 'Shin Ryujin (Aryakavi)',
        'nim'          => '240910291',
        'akses'        => 'Akses Penuh',
        'meja'         => '-',
        'sesi'         => 'Pagi (08:00 - 12:00 WIB)',
        'terbuka'      => false,
    ],
];

$daftarPembayaran = [
    [
        'id'      => 'TX-100293',
        'peserta' => 'Shin Ryujin',
        'event'   => 'Simposium Nasional AI',
        'event_lengkap' => 'Simposium Nasional AI & Masa Depan Pendidikan Tinggi',
        'jumlah'  => 'Rp 75.000',
        'status'  => 'Menunggu',
        'metode'  => 'Virtual Account Bank Mandiri',
        'waktu'   => '24 April 2026, 14:32 WIB',
        'berkas'  => 'bni-transfer.png',
    ],
    [
        'id'      => 'TX-100294',
        'peserta' => 'Park Jinyoung',
        'event'   => 'Workshop No-Code App',
        'event_lengkap' => 'Workshop No-Code App Maker untuk Mahasiswa',
        'jumlah'  => 'Rp 75.000',
        'status'  => 'Diverifikasi',
        'metode'  => 'QRIS Kampus',
        'waktu'   => '24 April 2026, 15:10 WIB',
        'berkas'  => 'qris-jinyoung.png',
    ],
    [
        'id'      => 'TX-100295',
        'peserta' => 'Dewi Kurniasari',
        'event'   => 'Workshop No-Code App',
        'event_lengkap' => 'Workshop No-Code App Maker untuk Mahasiswa',
        'jumlah'  => 'Rp 75.000',
        'status'  => 'Menunggu',
        'metode'  => 'Transfer Bank BCA',
        'waktu'   => '25 April 2026, 09:15 WIB',
        'berkas'  => 'bca-dewi.jpg',
    ],
    [
        'id'      => 'TX-100296',
        'peserta' => 'Dewi Lestari',
        'event'   => 'Simposium Nasional AI',
        'event_lengkap' => 'Simposium Nasional AI & Masa Depan Pendidikan Tinggi',
        'jumlah'  => 'Rp 75.000',
        'status'  => 'Diverifikasi',
        'metode'  => 'Virtual Account Bank BNI',
        'waktu'   => '25 April 2026, 11:40 WIB',
        'berkas'  => 'bni-lestari.png',
    ],
    [
        'id'      => 'TX-100297',
        'peserta' => 'Ahmad Dani',
        'event'   => 'Simposium Nasional AI',
        'event_lengkap' => 'Simposium Nasional AI & Masa Depan Pendidikan Tinggi',
        'jumlah'  => 'Rp 75.000',
        'status'  => 'Ditolak',
        'metode'  => 'Transfer Bank BRI',
        'waktu'   => '25 April 2026, 13:05 WIB',
        'berkas'  => 'bri-ahmad.png',
    ],
];

$transaksiKonfirmasi = [
    'nomor'   => '#INV-2026-EVIN-847291',
    'event'   => 'Workshop Pembuatan Aplikasi Seluler Tanpa Kode (No-Code App)',
    'tiket'   => '1x Tiket Akses Mandiri Utama • Kursi Reguler',
    'waktu'   => 'Sabtu, 28 April 2026 | 09:00 - 13:00 WIB',
    'tempat'  => 'Lab Multimedia Gedung D, Kampus Utama',
    'metode'  => 'QRIS Mandiri Otomatis',
    'tanggal' => '24 April 2026, 14:32 WIB',
    'total'   => 'Rp 77.500',
];

$konfigurasiStatus = [
    'gagal' => [
        'tema'        => 'danger',
        'ikon'        => 'times',
        'pill'        => 'PEMESANAN GAGAL',
        'judul'       => 'Pemesanan Tiket Gagal!',
        'deskripsi'   => 'Maaf, pembayaran Anda tidak berhasil diverifikasi atau telah melewati batas waktu pembayaran yang ditentukan. Silakan lakukan pemesanan ulang tiket Anda.',
        'badge_label' => 'Gagal / Kadaluarsa',
        'btn_utama'   => ['teks' => 'Lihat Tiket Saya', 'ikon' => 'ticket', 'href' => $routes['tiket'], 'class' => 'btn-danger'],

        // 'btn_kedua'   => ['teks' => 'Hubungi Bantuan', 'ikon' => 'chat', 'href' => '#'],
    ],
    'menunggu' => [
        'tema'        => 'warning',
        'ikon'        => 'clock',
        'pill'        => 'PEMBAYARAN SEDANG DIVERIFIKASI',
        'judul'       => 'Pembayaran Sedang Diverifikasi!',
        'deskripsi'   => 'Terima kasih, pembayaran Anda sedang diproses dan diverifikasi otomatis oleh sistem. Proses ini biasanya memakan waktu beberapa menit. Kami akan segera memperbarui status Anda.',
        'badge_label' => 'Sedang Diverifikasi',
        'btn_utama'   => ['teks' => 'Lihat Tiket Saya', 'ikon' => 'ticket', 'href' => $routes['tiket'], 'class' => 'btn-primary'],

        // 'btn_kedua'   => ['teks' => 'Unduh Invoice (PDF)', 'ikon' => 'download', 'href' => '#'],
    ],
    'sukses' => [
        'tema'        => 'success',
        'ikon'        => 'check',
        'pill'        => 'PEMBAYARAN BERHASIL & TERKONFIRMASI',
        'judul'       => 'Pemesanan Tiket Berhasil!',
        'deskripsi'   => 'Terima kasih, pembayaran Anda telah diverifikasi otomatis oleh sistem. E-tiket resmi dan invoice digital telah dikirimkan ke <strong>{email}</strong>.',
        'badge_label' => 'Lunas Otomatis',
        'btn_utama'   => ['teks' => 'Lihat Tiket Saya', 'ikon' => 'ticket', 'href' => $routes['tiket'], 'class' => 'btn-primary'],
        // 'btn_kedua'   => ['teks' => 'Unduh Invoice (PDF)', 'ikon' => 'download', 'href' => '#'],
    ],


];

// Peta ikon SVG untuk halaman konfirmasi pembayaran
$ikonStatus = [
    'times' => '<path d="M18 6 6 18M6 6l12 12"></path>',
    'clock' => '<circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path>',
    'check' => '<path d="m5 12 4 4 10-10"></path>',
];

$ikonTombol = [
    'refresh'  => '<path d="M21 12a9 9 0 1 1-3-6.7L21 8"></path><path d="M21 3v5h-5"></path>',
    'chat'     => '<path d="M21 12a8 8 0 0 1-11.5 7.2L4 21l1.8-5.5A8 8 0 1 1 21 12Z"></path>',
    'download' => '<path d="M12 3v12"></path><path d="m7 10 5 5 5-5"></path><path d="M5 21h14"></path>',
    'ticket'   => '<path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4Z"></path><path d="M14 6v12"></path>',
];

$ikonTrust = [
    'shield'  => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6Z"></path><path d="m9 12 2 2 4-4"></path>',
    'lock'    => '<rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path>',
    'headset' => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"></path><rect x="2" y="14" width="4" height="6" rx="1"></rect><rect x="18" y="14" width="4" height="6" rx="1"></rect><path d="M20 20a3 3 0 0 1-3 2h-3"></path>',
];


$event = [
    'judul'          => 'Workshop Pembuatan Aplikasi Seluler Tanpa Kode (No-Code App)',
    'penyelenggara'  => 'Himpunan Mahasiswa Teknologi Informasi (HMTI) - POLINEMA',
    'inisial_org'    => 'H',
    'harga'          => 'Rp 75.000',
    'waktu'          => 'Sabtu, 28 April 2026 | 09:00 - 13:00',
    'lokasi'         => 'Laboratorium Multimedia Gedung D Lt. 2',
    'kursi_tersisa'  => 15,
    'kursi_total'    => 50,
    'persen_terisi'  => 70,
    'paragraf_1'     => 'Kegiatan workshop ini dirancang untuk membantu mahasiswa memahami cara membangun aplikasi seluler secara praktis tanpa harus menulis kode pemrograman dari awal. Peserta akan mempelajari perancangan antarmuka, pengelolaan basis data visual, hingga proses publikasi prototipe aplikasi.',
    'paragraf_2'     => 'Seluruh peserta yang terdaftar akan mendapatkan modul praktik digital, pendampingan langsung bersama praktisi industri, serta sertifikat resmi sebagai bukti partisipasi kegiatan akademik.',
];

// ===== Data halaman beranda (landing) =====

$statistikHero = [
    ['angka' => '500+', 'label' => 'Event Terdaftar'],
    ['angka' => '10K+', 'label' => 'Peserta Aktif'],
    ['angka' => '100+', 'label' => 'Mitra Industri'],
    ['angka' => '50+',  'label' => 'Mitra Kampus'],
];

$katalogEvent = [
    ['no' => 1, 'kategori' => 'SEMINAR',   'warna' => 'orange', 'gambar' => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=600&q=80'],
    ['no' => 2, 'kategori' => 'WORKSHOP',  'warna' => 'purple', 'gambar' => 'https://images.unsplash.com/photo-1531482615713-2afd69097998?auto=format&fit=crop&w=600&q=80'],
    ['no' => 3, 'kategori' => 'KOMPETISI', 'warna' => 'pink',   'gambar' => 'https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&w=600&q=80'],
    ['no' => 4, 'kategori' => 'WEBINAR',   'warna' => 'blue',   'gambar' => 'https://images.unsplash.com/photo-1591115765373-5207764f72e7?auto=format&fit=crop&w=600&q=80'],
    ['no' => 5, 'kategori' => 'SEMINAR',   'warna' => 'orange', 'gambar' => 'https://images.unsplash.com/photo-1505373877841-8d25f7d46678?auto=format&fit=crop&w=600&q=80'],
    ['no' => 6, 'kategori' => 'WORKSHOP',  'warna' => 'purple', 'gambar' => 'https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?auto=format&fit=crop&w=600&q=80'],
    ['no' => 7, 'kategori' => 'KOMPETISI', 'warna' => 'pink',   'gambar' => 'https://images.unsplash.com/photo-1475721027785-f74eccf877e2?auto=format&fit=crop&w=600&q=80'],
    ['no' => 8, 'kategori' => 'WEBINAR',   'warna' => 'blue',   'gambar' => 'https://images.unsplash.com/photo-1559223607-a43c990c692c?auto=format&fit=crop&w=600&q=80'],
    ['no' => 9, 'kategori' => 'SEMINAR',   'warna' => 'orange', 'gambar' => 'https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=600&q=80'],
];

$daftarOrganisasi = [
    'BEM POLINEMA',
    'HMTI POLINEMA',
    'HME POLINEMA',
    'UKM WORKSHOP',
    'UKM RISET & INOVASI',
    'GDSC CAMPUS',
];

$fiturMitra = [
    [
        'ikon'  => '&#128179;',
        'warna' => 'orange',
        'judul' => 'Manajemen Tiket Cepat & Transparan',
        'deskripsi' => 'Tiket gratis maupun berbayar dengan auto-verifikasi QRIS dan transfer. Rekap dana langsung tersinkronisasi tanpa rekap manual.',
        'tag'   => 'QRIS & Virtual Account Siap',
    ],
    [
        'ikon'  => '&#127941;',
        'warna' => 'blue',
        'judul' => 'E-Sertifikat Terintegrasi SKPI',
        'deskripsi' => 'Generator template otomatis dengan QR verifikasi keaslian sertifikat yang diakui universitas untuk poin kelulusan SKPI.',
        'tag'   => 'Validasi Hash Akademik',
    ],
    [
        'ikon'  => '&#9638;',
        'warna' => 'orange',
        'judul' => 'Presensi QR Code Real-time',
        'deskripsi' => 'Check-in cepat di pintu masuk gedung/lab tanpa antrean panjang. Scanner langsung dari kamera ponsel panitia.',
        'tag'   => 'Anti-Duplikasi Tiket',
    ],
    [
        'ikon'  => '&#128202;',
        'warna' => 'blue',
        'judul' => 'Laporan & Analitik Peserta',
        'deskripsi' => 'Statistik demografi jurusan, tingkat kehadiran, dan rekap keuangan transparan siap diekspor dalam format Excel atau PDF LPJ.',
        'tag'   => 'Ekspor LPJ Instan',
    ],
];

$langkahMitra = [
    ['no' => 1, 'judul' => 'Registrasi Organisasi',     'teks' => 'Daftarkan nama organisasi Anda (HMP/UKM/BEM/Komunitas) beserta data ketua umum organisasi.'],
    ['no' => 2, 'judul' => 'Verifikasi Kampus',         'teks' => 'Tim EventIn memverifikasi keabsahan institusi dalam waktu maksimal 1x24 jam.'],
    ['no' => 3, 'judul' => 'Daftarkan Akun Admin UKM',  'teks' => 'Daftarkan Admin yang akan memegang seluruh data event, peserta, dan detail event.'],
    ['no' => 4, 'judul' => 'Buat & Publikasikan Event', 'teks' => 'Atur detail event, kuota tiket, harga, kriteria peserta, dan unggah pamflet banner resmi acara Anda.'],
    ['no' => 5, 'judul' => 'Kelola Peserta & Sertifikat', 'teks' => 'Gunakan pemindai QR saat acara berlangsung dan kirim e-sertifikat terakreditasi langsung ke email mahasiswa.'],
];

$daftarFaqBeranda = [
    [
        'tanya' => 'Apakah platform ini gratis bagi seluruh mahasiswa?',
        'jawab' => 'Ya, pembuatan akun mahasiswa dan pendaftaran untuk seluruh kegiatan seminar, workshop, maupun webinar tidak dikenakan biaya langganan bulanan.',
    ],
    [
        'tanya' => 'Bagaimana cara melakukan verifikasi e-sertifikat yang sah?',
        'jawab' => 'Setiap e-sertifikat dilengkapi kode QR dan nomor seri unik yang dapat dipindai langsung oleh pihak akademik untuk memvalidasi keikutsertaan mahasiswa pada sistem SKPI.',
    ],
    [
        'tanya' => 'Metode pembayaran apa saja yang saat ini didukung?',
        'jawab' => 'Kami mendukung pembayaran instan melalui QRIS Mandiri, Virtual Account bank nasional, dompet digital (E-Wallet), serta transfer bank terbuka.',
    ],
    [
        'tanya' => 'Bagaimana jika saya terlambat menghadiri event yang sudah dibeli?',
        'jawab' => 'Peserta tetap dapat melakukan pemindaian QR check-in selama sesi presensi belum ditutup oleh panitia penyelenggara di lokasi kegiatan.',
    ],
    [
        'tanya' => 'Bagaimana cara mengajukan pengembalian dana (refund)?',
        'jawab' => 'Pengajuan refund dapat dilakukan melalui menu Tiket Saya paling lambat 3 hari sebelum kegiatan berlangsung atau apabila acara resmi dibatalkan oleh penyelenggara.',
    ],
];
