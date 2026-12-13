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
        } else if ($_SESSION['user']['role'] === 'admin' && $_SESSION['user']['id_ketum'] == false) {
            header('Location: ?page=admin');
            exit;
        }
        $daftarAdmin = [];
        $dataAdmin = $this->adminModel->getAdminUkm($_SESSION['user']['id_ukm']);
        foreach ($dataAdmin as $d) {
            $daftarAdmin[] = [
                'id_admin_ukm' => $d['id_admin_ukm'],
                'nama' => $d['nama'],
                'nim' => $d['nim'] ?? '-',
                'email' => $d['email'],
                'ukm' => $d['singkatan'],
                'status' => $d['status'],
            ];
        }

        require_once __DIR__ . '/../views/admin/kelola-admin.php';
    }

    public function ubahStatusAdmin(int $id_admin_ukm, bool $aktifkan)
    {
        try {
            $result = $aktifkan
                ? $this->adminModel->aktifkanAdmin($id_admin_ukm)
                : $this->adminModel->nonAktifkanAdmin($id_admin_ukm);

            $_SESSION['admin_message'] = [
                'success' => $result,
                'message' => $result
                    ? ($aktifkan ? 'Admin berhasil diaktifkan.' : 'Admin berhasil dinonaktifkan.')
                    : 'Gagal mengubah status admin.'
            ];
        } catch (Throwable $e) {
            $_SESSION['admin_message'] = [
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengubah status admin.'
            ];
        }
        header('Location: ?page=ketum/kelola-admin');
    }
}
