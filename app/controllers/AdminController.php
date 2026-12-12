<?php
require_once __DIR__ . '/../models/AdminUkm.php';
class AdminController
{
    private $adminModel;
    public function __construct(PDO $pdo)
    {
        $this->adminModel = new AdminUkm($pdo);
    }

    public function fetchHalamanAdmin()
    {
        if ($_SESSION['user']['role'] === 'pengguna') {
            header('Location: ./');
            exit;
        } else if ($_SESSION['user']['role'] === 'admin' && $_SESSION['user']['id_ketum']==false) {
            // header('Location: ?page=admin');
            var_dump($_SESSION['user']);
            // exit;
        }
        require_once __DIR__.'/../views/admin/kelola-admin.php';
    }
}
