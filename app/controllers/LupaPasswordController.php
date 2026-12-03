<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/ResetPassword.php';
require_once __DIR__ . '/../../includes/Mailer.php';

class LupaPasswordController
{
    private User $userModel;
    private ResetPassword $resetModel;

    public function __construct(PDO $pdo)
    {
        $this->userModel = new User($pdo);
        $this->resetModel = new ResetPassword($pdo);
    }

    private static function tokenValid(string $token): bool
    {
        return (bool) preg_match('/^[a-f0-9]{64}$/', $token);
    }

    // Respons selalu sama, terdaftar atau tidak, supaya email tidak bisa ditebak.
    public function kirimTautan(string $email): array
    {
        $email = trim($email);
        $umum = ['success' => true, 'message' => 'Jika email terdaftar, tautan reset kata sandi sudah dikirim. Periksa kotak masuk dan folder spam.'];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Format email tidak valid.'];
        }

        try {
            $user = $this->userModel->findByEmail($email);
            if (!$user) {
                return $umum;
            }

            $idPengguna = (int) $user['id_pengguna'];
            if ($this->resetModel->hitungPermintaanJamIni($idPengguna) >= ResetPassword::MAKS_PER_JAM) {
                return $umum;
            }

            [$token, $hash] = ResetPassword::buatToken();
            $this->resetModel->buat($idPengguna, $hash);

            $link = mail_base_url() . '/?page=reset-password&token=' . $token;
            $ok = (new Mailer())->kirim(
                $user['email'],
                $user['nama'],
                'Reset kata sandi EventIn',
                email_reset_password_html($user['nama'], $link, ResetPassword::TOKEN_MENIT)
            );
            if (!$ok) {
                error_log('LupaPassword: email gagal dikirim untuk id_pengguna ' . $idPengguna);
            }
        } catch (Throwable $e) {
            error_log('LupaPassword: ' . $e->getMessage());
        }

        return $umum;
    }

    // GET: hanya membaca.
    public function tampilForm(string $token): bool
    {
        return self::tokenValid($token) && $this->resetModel->valid(hash('sha256', $token));
    }

    public function ubah(string $token, string $password, string $konfirmasi): array
    {
        if (!self::tokenValid($token)) {
            return ['success' => false, 'fatal' => true, 'message' => 'Tautan tidak valid atau sudah kedaluwarsa.'];
        }
        if ($password === '' || $konfirmasi === '') {
            return ['success' => false, 'message' => 'Kata sandi baru wajib diisi.'];
        }
        if (strlen($password) < 8) {
            return ['success' => false, 'message' => 'Password minimal 8 karakter.'];
        }
        if ($password !== $konfirmasi) {
            return ['success' => false, 'message' => 'Konfirmasi password tidak cocok.'];
        }

        try {
            $ok = $this->resetModel->pakai(
                hash('sha256', $token),
                password_hash($password, PASSWORD_DEFAULT)
            );
        } catch (Throwable $e) {
            error_log('LupaPassword: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Terjadi kesalahan pada server. Coba lagi.'];
        }

        return $ok
            ? ['success' => true, 'message' => 'Kata sandi berhasil diubah. Silakan login.']
            : ['success' => false, 'fatal' => true, 'message' => 'Tautan tidak valid atau sudah kedaluwarsa.'];
    }
}
