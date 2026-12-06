<?php
date_default_timezone_set('Asia/Jakarta');
$activeNav = 'home';
$base = '';

ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/koneksi.php';
require_once __DIR__ . '/app/controllers/EventController.php';

$page = $_GET['page'] ?? null;
$eventController = new EventController($pdo);
$categories = $eventController->getCategory();

if ($page === null) {
    header('Location: ?page=home#hero');
    exit;
}

if ($page === 'login') {
    require_once __DIR__ . '/app/controllers/AuthController.php';

    $authController = new AuthController($pdo);

    $loginResult = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $loginResult = $authController->login(
            $_POST['email'] ?? '',
            $_POST['password'] ?? ''
        );

        if ($loginResult['success']) {
            if ($_SESSION['user']['role'] === 'pengguna') {
                header('Location: ./');
                exit;
            } else if ($_SESSION['user']['role'] === 'admin') {
                header('Location: ?page=admin');
                exit;
            }
        }
    }

    $cardData = $authController->cardStatistic();
    require __DIR__ . '/app/views/login.php';
    exit;
}

if ($page === 'lupa-password') {
    require_once __DIR__ . '/app/controllers/LupaPasswordController.php';
    $lupaController = new LupaPasswordController($pdo);
    $hasil = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $hasil = $lupaController->kirimTautan($_POST['email'] ?? '');
    }

    require __DIR__ . '/app/views/lupa-password.php';
    exit;
}

if ($page === 'reset-password') {
    require_once __DIR__ . '/app/controllers/LupaPasswordController.php';
    $lupaController = new LupaPasswordController($pdo);
    header('Referrer-Policy: no-referrer');
    header('Cache-Control: no-store');

    $hasil = null;
    $token = (string) ($_POST['token'] ?? $_GET['token'] ?? '');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $hasil = $lupaController->ubah(
            $token,
            (string) ($_POST['password'] ?? ''),
            (string) ($_POST['konfirmasi_password'] ?? '')
        );
        if ($hasil['success']) {
            $_SESSION['registerMessage'] = $hasil['message'];
            header('Location: ?page=login');
            exit;
        }
        $tokenOk = empty($hasil['fatal']);
    } else {
        $tokenOk = $lupaController->tampilForm($token);
    }

    require __DIR__ . '/app/views/reset-password.php';
    exit;
}

if ($page === 'register') {
    require_once __DIR__ . '/app/controllers/AuthController.php';
    $authController = new AuthController($pdo);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $registerResult = $authController->registerPengguna([
            'nama' => $_POST['nama'],
            'email' => $_POST['email'],
            'no_hp' => $_POST['no_hp'] ?? '',
            'nim' => $_POST['nim'],
            'password' => $_POST['password'],
            'konfirmasi_password' => $_POST['konfirmasi_password']
        ]);

        if ($registerResult['success']) {
            $_SESSION['registerMessage'] = $registerResult['message'];
            header('Location:?page=login');
            exit;
        }
    }

    $cardData = $authController->cardStatistic();

    require __DIR__ . '/app/views/register.php';
    exit;
}

if ($page === 'register-admin') {
    require_once __DIR__ . '/app/controllers/AuthController.php';
    $authController = new AuthController($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $registerResult = $authController->registerAdmin([
            'nama' => $_POST['nama'],
            'email' => $_POST['email'],
            'no_hp' => $_POST['no_hp'] ?? '',
            'nim' => $_POST['nim'],
            'password' => $_POST['password'],
            'konfirmasi_password' => $_POST['konfirmasi_password'],
            'id_ukm' => $_POST['organisasi']
        ]);
        if ($registerResult['success']) {
            $_SESSION['registerMessage'] = $registerResult['message'];
            header('Location:?page=login');
            exit;
        }
    }
    $ukm = $authController->getUkms();
    $cardData = $authController->cardStatistic();
    require __DIR__ . '/app/views/register-admin.php';
    exit;
}

if ($page === 'logout') {
    require_once __DIR__ . '/app/controllers/AuthController.php';

    $authController = new AuthController($pdo);
    $authController->logout();

    header('Location: ./');
    exit;
}

if ($page === 'admin') {
    require_once __DIR__ . '/app/controllers/DashboardController.php';
    $dashboardController = new DashboardController($pdo);
    $dashboardController->fetchDashboardAdmin();
}

if ($page === 'tiket') {
    require_once __DIR__ . '/app/controllers/PendaftaranController.php';
    $daftarController = new PendaftaranController($pdo);
    $daftarTiket = $daftarController->fetchHalamanTiket($_SESSION['user']['id_pengguna']);
    require __DIR__ . '/app/views/tiket-saya.php';
}

if ($page === 'detail_event') {
    if (!isset($_POST['id_event'])) {
        header('Location: ?page=home');
        exit;
    }
    $ev = $eventController->getDetailEvent((int) $_POST['id_event']);
    require __DIR__ . '/app/views/detail-event.php';
}

if ($page === 'pembayaran') {
    require_once __DIR__ . '/app/controllers/PembayaranController.php';

    $pembayaranController = new PembayaranController($pdo);

    $dataPembayaran = $pembayaranController->fetchHalamanPembayaran(
        (int) $_POST['id_event']
    );

    $ringkasanPesanan = $dataPembayaran['ringkasanPesanan'];
    $rekInfo = $dataPembayaran['rekInfo'];
    $event = $dataPembayaran['event'];

    require __DIR__ . '/app/views/pembayaran.php';
    exit;
}

if ($page === 'konfirmasi_pembayaran') {
    require_once __DIR__ . '/app/controllers/PendaftaranController.php';
    $daftarController = new PendaftaranController($pdo);
    $result = $daftarController->pesanTiket($_POST['id_event'], $_SESSION['user']['id_pengguna'], $_POST['status']);
    if (isset($result['status']) && $result['status'] == 'Menunggu') {
        require __DIR__ . '/app/controllers/PembayaranController.php';
        $pembayaranController = new PembayaranController($pdo);
        $pembayaranController->addPembayaran($result['id_tiket']);
    }
    $status = strtolower($_POST['status']);
    if ($status == 'lunas') {
        $status = 'sukses';
    }
    if (!$result['success']) {
        $status = 'gagal';
    }
    $statusAktif = $konfigurasiStatus[$status];
    $statusAktif['deskripsi'] = $result['message'];
    $transaksiKonfirmasi = $result['detail'];

    require __DIR__ . '/app/views/konfirmasi-pembayaran.php';
}

if ($page === 'admin/event') {
    $eventController->fetchHalamanEventAdmin();
    exit;
}

if ($page === 'admin/tambah-event') {
    if (!isset($_SESSION['user'])) {
        header('Location: ?page=login');
        exit;
    }

    if ($_SESSION['user']['role'] !== 'admin') {
        http_response_code(403);
        header('Location: ./');
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $result = $eventController->addEvent($_POST);
    }

    exit;
}

if ($page == 'admin/konfirmasi_pembayaran' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    require_once __DIR__ . '/app/controllers/PembayaranController.php';
    $pembayaranController = new PembayaranController($pdo);
    $pembayaranController->konfirmasiPembayaran($_POST['id_tiket'], filter_var($_POST['terima'], FILTER_VALIDATE_BOOLEAN));
}

if ($page === 'admin/pembayaran') {
    require_once __DIR__ . '/app/controllers/PembayaranController.php';
    $pembayaranController = new PembayaranController($pdo);
    $pembayaranController->fetchPembayaranAdmin((int)$_SESSION['user']['id_ukm']);
    exit;
}

if ($page === 'admin/qr') {
    if (!isset($_SESSION['user'])) {
        header('Location: ?page=login');
        exit;
    }

    if ($_SESSION['user']['role'] !== 'admin') {
        http_response_code(403);
        header('Location: ./');
        exit;
    }
    require_once __DIR__ . '/app/controllers/PendaftaranController.php';
    $pendaftaranController = new PendaftaranController($pdo);
    $eventQr = $_POST['event'] ?? $_GET['event'] ?? '';
    $pendaftaranController->fetchHalamanQr(
        $_SESSION['user']['id_ukm'],
        $eventQr !== '' ? (int) $eventQr : null
    );
    exit;
}

if ($page === 'verifikasi') {
    require_once __DIR__ . '/app/controllers/VerifikasiController.php';
    $verifikasiController = new VerifikasiController($pdo);
    header('Referrer-Policy: no-referrer');
    header('Cache-Control: no-store');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($verifikasiController->proses(
            (string) ($_POST['token'] ?? ''),
            $_POST['lat'] ?? null,
            $_POST['lng'] ?? null,
            $_POST['akurasi'] ?? null
        ));
        exit;
    }

    $token = (string) ($_GET['token'] ?? '');
    $tampil = $verifikasiController->tampil($token);
    require __DIR__ . '/app/views/verifikasi.php';
    exit;
}

if ($page === 'admin/absensi') {
    if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
        http_response_code(403);
        header('Location: ?page=login');
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_once __DIR__ . '/app/controllers/AbsensiController.php';

        $absensiController = new AbsensiController($pdo);
        $aksi = $_POST['aksi'] ?? 'scan';
        $idEvent = (int) ($_POST['id_event'] ?? 0);

        if ($aksi === 'scan') {
            $result = $absensiController->absensi($_POST['kode_qr'] ?? '', $idEvent);
        } else {
            $result = $absensiController->aksiPetugas($aksi, (int) ($_POST['id_tiket'] ?? 0));
        }

        $_SESSION['flash_absensi'] = $result;

        // PRG: kembali ke halaman scan dengan event yang sama.
        header('Location: ?page=admin/qr&event=' . $idEvent);
        exit;
    }

    header('Location: ?page=admin/qr');
    exit;
}

if ($page === 'admin/laporan') {
    require_once __DIR__.'/app/controllers/LaporanController.php';
    $laporanController= new LaporanController($pdo);
    $laporanController->fetchHalamanLaporan($_SESSION['user']['id_ukm']);
    exit;
}

if ($page === 'home') {
    if (isset($_SESSION['user']['role'])) {
        if ($_SESSION['user']['role'] == 'admin') {
            header('Location: ?page=admin');
            exit;
        }
    }
    require_once __DIR__ . '/app/controllers/DashboardController.php';

    $dashboardController = new DashboardController($pdo);

    $eventsDb = $eventController->index();
    $orgs = $dashboardController->getUkm();
    $stats = $dashboardController->index();
    $featured = $dashboardController->recentEvent();
    array_unshift(
        $categories,
        ['nama_kategori' => 'Semua']
    );


    require __DIR__ . '/app/views/home.php';
    exit;
}
