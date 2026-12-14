<?php

require_once __DIR__ . '/../models/User.php';

class PenggunaController
{
    private User $userModel;

    public function __construct(PDO $pdo)
    {
        $this->userModel = new User($pdo);
    }

    public function fetchHalamanEditProfile()
    {
        require_once __DIR__ . '/../../includes/data.php';

        if (!isset($_SESSION['user'])) {
            header('Location: ?page=login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nama = trim($_POST['nama_lengkap'] ?? '');
            $nim = trim($_POST['nomor_induk'] ?? '');
            $noHp = trim($_POST['telepon'] ?? '');

            if ($nama === '' || $noHp === '') {
                $_SESSION['profile_message'] = [
                    'success' => false,
                    'message' => 'Nama lengkap dan nomor HP wajib diisi.'
                ];

                header('Location: ?page=profile&mode=edit');
                exit;
            }

            $result = $this->userModel->updateProfile(
                (int) $_SESSION['user']['id_pengguna'],
                $nama,
                $nim !== '' ? $nim : null,
                $noHp !== '' ? $noHp : null
            );

            $_SESSION['profile_message'] = [
                'success' => $result,
                'message' => $result
                    ? 'Profil berhasil diperbarui.'
                    : 'Profil gagal diperbarui.'
            ];

            if ($result) {
                $_SESSION['user']['nama'] = $nama;
            }

            header('Location: ?page=profile');
            exit;
        }

        $dataUser = $this->userModel->getProfile(
            (int) $_SESSION['user']['id_pengguna']
        );

        if (!$dataUser) {
            header('Location: ./');
            exit;
        }

        $profil = [
            'nama_singkat' => explode(' ', $dataUser['nama'])[0],
            'role'         => $dataUser['role']=='admin'?'PENYELENGGARA':'PESERTA',
            'inisial_nav'  => strtoupper(substr($dataUser['nama'], 0, 1)),
            'inisial_card' => strtoupper(substr($dataUser['nama'], 0, 1)),
            'nama_lengkap' => $dataUser['nama'],
            'nomor_induk'  => $dataUser['nim'] ?? '',
            'email'        => $dataUser['email'],
            'telepon'      => $dataUser['no_hp'] ?? '',
        ];

        $footerNav = [
            'Beranda'       => 'home',
            'Jelajah Event' => 'explore',
            'Mitra Kampus'  => 'partners',
        ];
        $footerSupport = [
            'Pusat Bantuan'      => 'faq',
            'Syarat & Ketentuan' => 'syarat-ketentuan',
            'Kebijakan Privasi'  => 'kebijakan-privasi',
        ];
        $socials       = ['Fb', 'Ig', 'X', 'In'];

        require_once __DIR__ . '/../views/profil.php';
    }
}
