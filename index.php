<?php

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
    if (!isset($_SESSION['user'])) {
        header('Location: ?page=login');
        exit;
    }

    $adminPages = [
        'admin' => 'index.php',
        'admin/event' => 'event.php',
        'admin/pembayaran' => 'pembayaran.php'
    ];

    if (isset($adminPages[$page])) {
        require __DIR__ . '/app/views/admin/' . $adminPages[$page];
        exit;
    }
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
        $result = $pembayaranController->addPembayaran($result['id_tiket']);
    }
    require __DIR__ . '/app/views/konfirmasi-pembayaran.php';
}

if ($page === 'admin/event') {
    if (!isset($_SESSION['user'])) {
        header('Location: ?page=login');
        exit;
    }

    if ($_SESSION['user']['role'] !== 'admin') {
        http_response_code(403);
        header('Location: ./');
        exit;
    }

    require __DIR__ . '/app/views/admin/event.php';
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

if ($page=='admin/konfirmasi_pembayaran' && $_SERVER['REQUEST_METHOD']=='POST') {
     require_once __DIR__.'/app/controllers/PembayaranController.php';
    $pembayaranController= new PembayaranController($pdo);
    $pembayaranController->konfirmasiPembayaran($_POST['id_tiket'], filter_var($_POST['terima'], FILTER_VALIDATE_BOOLEAN));
}

if ($page === 'admin/pembayaran') {
    require_once __DIR__.'/app/controllers/PembayaranController.php';
    $pembayaranController= new PembayaranController($pdo);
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
    $pendaftaranController->fetchHalamanQr($_SESSION['user']['id_ukm']);
    exit;
}

if ($page === 'admin/absensi') {
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        require_once __DIR__ . '/app/controllers/AbsensiController.php';

        $absensiController = new AbsensiController($pdo);

        $result = $absensiController->absensi(
            $_POST['kode_qr'],
            $_POST['id_event']
        );
?>
        <form id="redirectForm" action="?page=admin/qr" method="POST">
            <input type="hidden" name="event" value="<?= htmlspecialchars($_POST['id_event']) ?>">
        </form>

        <script>
            alert(<?= json_encode($result['message']) ?>);
            document.getElementById('redirectForm').submit();
        </script>
<?php
        exit;
    }
}

if ($page === 'admin/laporan') {
    if (!isset($_SESSION['user'])) {
        header('Location: ?page=login');
        exit;
    }

    if ($_SESSION['user']['role'] !== 'admin') {
        http_response_code(403);
        header('Location: ./');
        exit;
    }
    require __DIR__ . '/app/views/admin/laporan.php';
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
