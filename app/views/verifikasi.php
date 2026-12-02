<?php
/**
 * @var array  $tampil  hasil VerifikasiController::tampil()
 * @var string $token
 */
$state = $tampil['state'];
$data = $tampil['data'] ?? [];
$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Verifikasi Kehadiran | EventIn</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f3f4f6; margin: 0; padding: 24px; color: #1f2937; }
        .card { max-width: 440px; margin: 40px auto; background: #fff; border-radius: 14px; padding: 28px; box-shadow: 0 4px 18px rgba(0,0,0,.08); text-align: center; }
        h1 { font-size: 1.3rem; margin: 0 0 8px; color: #1d4ed8; }
        p { line-height: 1.5; margin: 8px 0; }
        .muted { color: #6b7280; font-size: .9rem; }
        .btn { background: #1d4ed8; color: #fff; border: 0; padding: 12px 22px; border-radius: 8px; font-weight: bold; font-size: 1rem; cursor: pointer; margin-top: 14px; }
        .btn[disabled] { opacity: .6; cursor: wait; }
        .ok { color: #047857; } .err { color: #b91c1c; }
        #status { min-height: 1.5em; margin-top: 14px; font-weight: bold; }
    </style>
</head>

<body>
    <main class="card">
        <?php if ($state === 'siap'): ?>
            <h1>Verifikasi Kehadiran</h1>
            <p>Halo <strong><?= $h($data['nama']) ?></strong>,<br>
                konfirmasi kehadiran Anda di <strong><?= $h($data['nama_event']) ?></strong>.</p>
            <p class="muted">Izinkan akses lokasi saat browser meminta. Lokasi hanya dipakai sekali untuk memastikan Anda berada di area acara.</p>
            <p id="status" class="muted" role="status" aria-live="polite">Memuat...</p>
            <button id="btn" class="btn" type="button" hidden>Coba Lagi</button>

            <script>
                (function () {
                    var token = <?= json_encode($token) ?>;
                    var statusEl = document.getElementById('status');
                    var btn = document.getElementById('btn');
                    var selesai = false;

                    function tampil(pesan, kelas) {
                        statusEl.textContent = pesan;
                        statusEl.className = kelas || 'muted';
                    }

                    function kirim(pos) {
                        var body = new URLSearchParams({
                            token: token,
                            lat: pos.coords.latitude,
                            lng: pos.coords.longitude,
                            akurasi: pos.coords.accuracy
                        });
                        fetch('?page=verifikasi', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: body
                        })
                            .then(function (r) { return r.json(); })
                            .then(function (hasil) {
                                if (hasil.success) {
                                    selesai = true;
                                    btn.hidden = true;
                                    tampil('Berhasil! ' + hasil.message + ' Anda boleh menutup halaman ini.', 'ok');
                                } else {
                                    var final = ['selesai', 'kedaluwarsa', 'tidak_valid', 'event_selesai', 'konfigurasi'];
                                    tampil(hasil.message, 'err');
                                    btn.hidden = final.indexOf(hasil.kode) !== -1;
                                    btn.disabled = false;
                                }
                            })
                            .catch(function () {
                                tampil('Gagal menghubungi server. Coba lagi.', 'err');
                                btn.hidden = false;
                                btn.disabled = false;
                            });
                    }

                    function ambilLokasi() {
                        if (selesai) return;
                        if (!navigator.geolocation) {
                            tampil('Browser Anda tidak mendukung lokasi.', 'err');
                            return;
                        }
                        btn.disabled = true;
                        tampil('Meminta lokasi... tekan "Izinkan" pada browser.', 'muted');
                        navigator.geolocation.getCurrentPosition(kirim, function (err) {
                            var pesan = err.code === 1
                                ? 'Izin lokasi ditolak. Aktifkan izin lokasi lalu tekan "Coba Lagi", atau minta panitia menyetujui manual.'
                                : 'Lokasi tidak dapat dibaca. Coba di tempat terbuka.';
                            tampil(pesan, 'err');
                            btn.hidden = false;
                            btn.disabled = false;
                        }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
                    }

                    btn.addEventListener('click', ambilLokasi);
                    ambilLokasi();
                })();
            </script>

        <?php elseif ($state === 'kedaluwarsa'): ?>
            <h1>Tautan Kedaluwarsa</h1>
            <p>Masa berlaku tautan habis. Minta panitia di lokasi untuk mengirim ulang email verifikasi.</p>

        <?php elseif ($state === 'selesai'): ?>
            <h1>Sudah Diproses</h1>
            <p>Tautan ini sudah dipakai atau tidak lagi menunggu verifikasi.</p>

        <?php else: ?>
            <h1>Tautan Tidak Valid</h1>
            <p>Tautan tidak ditemukan, sudah dipakai, atau tidak berlaku.</p>
        <?php endif; ?>
    </main>
</body>

</html>
