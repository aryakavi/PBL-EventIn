<?php

// Env: MAIL_DRIVER (brevo|log), BREVO_API_KEY, MAIL_FROM, MAIL_FROM_NAME
// Render free memblokir SMTP, jadi pengiriman memakai HTTPS API.
class Mailer
{
    private string $driver;

    public function __construct()
    {
        $this->driver = strtolower((string) (getenv('MAIL_DRIVER') ?: 'brevo'));
    }

    public function kirim(string $to, string $namaTujuan, string $subjek, string $html): bool
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            error_log('Mailer: alamat tujuan tidak valid');
            return false;
        }

        return match ($this->driver) {
            'log' => $this->kirimLog($to, $subjek, $html),
            default => $this->kirimBrevo($to, $namaTujuan, $subjek, $html),
        };
    }

    private function kirimBrevo(string $to, string $namaTujuan, string $subjek, string $html): bool
    {
        $apiKey = getenv('BREVO_API_KEY');
        $from = getenv('MAIL_FROM');
        if (!$apiKey || !$from) {
            error_log('Mailer: BREVO_API_KEY atau MAIL_FROM belum diset');
            return false;
        }

        $payload = json_encode([
            'sender' => ['name' => getenv('MAIL_FROM_NAME') ?: 'EventIn', 'email' => $from],
            'to' => [['email' => $to, 'name' => $namaTujuan]],
            'subject' => $subjek,
            'htmlContent' => $html,
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init('https://api.brevo.com/v3/smtp/email');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'accept: application/json',
                'content-type: application/json',
                'api-key: ' . $apiKey,
            ],
        ]);
        $respon = curl_exec($ch);
        $kode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $galat = curl_error($ch);
        curl_close($ch);

        if ($respon === false || $kode < 200 || $kode >= 300) {
            error_log("Mailer Brevo gagal (HTTP $kode): $galat " . substr((string) $respon, 0, 300));
            return false;
        }
        return true;
    }

    // Untuk pengembangan lokal: tulis ke log PHP, tidak mengirim apa pun.
    private function kirimLog(string $to, string $subjek, string $html): bool
    {
        error_log("Mailer[log] to=$to subjek=$subjek isi=" . strip_tags($html));
        return true;
    }
}

function email_verifikasi_html(string $nama, string $namaEvent, string $link, int $menitBerlaku): string
{
    $n = htmlspecialchars($nama, ENT_QUOTES, 'UTF-8');
    $ev = htmlspecialchars($namaEvent, ENT_QUOTES, 'UTF-8');
    $l = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');

    return <<<HTML
<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;color:#1f2937">
  <h2 style="color:#1d4ed8">Verifikasi Kehadiran</h2>
  <p>Halo {$n},</p>
  <p>Tiket Anda untuk <strong>{$ev}</strong> telah dipindai panitia. Selesaikan check-in dengan membuka tautan di bawah ini <strong>saat berada di lokasi acara</strong> dan izinkan akses lokasi.</p>
  <p style="text-align:center;margin:28px 0">
    <a href="{$l}" style="background:#1d4ed8;color:#fff;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:bold">Verifikasi Lokasi Saya</a>
  </p>
  <p style="font-size:13px;color:#6b7280">Tautan berlaku {$menitBerlaku} menit dan hanya dapat dipakai sekali. Jika tombol tidak berfungsi, salin alamat ini:<br>{$l}</p>
  <p style="font-size:13px;color:#6b7280">Jika Anda tidak sedang mengikuti acara ini, abaikan email ini.</p>
</div>
HTML;
}

// URL dasar aplikasi untuk tautan di email. Utamakan env APP_BASE_URL.
function mail_base_url(): string
{
    $base = rtrim((string) getenv('APP_BASE_URL'), '/');
    if ($base !== '') {
        return $base;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    return ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir;
}

function email_reset_password_html(string $nama, string $link, int $menitBerlaku): string
{
    $n = htmlspecialchars($nama, ENT_QUOTES, 'UTF-8');
    $l = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');

    return <<<HTML
<div style="font-family:Arial,sans-serif;max-width:480px;margin:auto;color:#1f2937">
  <h2 style="color:#1d4ed8">Reset Kata Sandi</h2>
  <p>Halo {$n},</p>
  <p>Kami menerima permintaan untuk mengatur ulang kata sandi akun EventIn Anda.</p>
  <p style="text-align:center;margin:28px 0">
    <a href="{$l}" style="background:#1d4ed8;color:#fff;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:bold">Atur Kata Sandi Baru</a>
  </p>
  <p style="font-size:13px;color:#6b7280">Tautan berlaku {$menitBerlaku} menit dan hanya dapat dipakai sekali. Jika tombol tidak berfungsi, salin alamat ini:<br>{$l}</p>
  <p style="font-size:13px;color:#6b7280">Jika Anda tidak meminta reset, abaikan email ini. Kata sandi Anda tidak berubah.</p>
</div>
HTML;
}
