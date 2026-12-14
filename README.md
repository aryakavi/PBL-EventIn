# Buku Manual EventIn

---

## 1. Sampul

EventIn - Buku Manual Pengguna
Kelompok 3, TI-2F, Program Studi Teknik Informatika, Politeknik Negeri Malang
Aryakavi Raditya Imaran, Ahmad Raffi, Rifat Marciano, Hestia Nabila Safitri
Desember 2026

## 2. Pengantar

EventIn membantu peserta dan admin UKM mengelola event: melihat event, mendaftar, membayar, memegang tiket QR, mencatat kehadiran, dan menyusun laporan. Manual ini menjelaskan cara memakainya langkah demi langkah. Pembaca: peserta (mahasiswa) dan admin UKM.

## 3. Cara membuka produk

1. Buka peramban (Chrome, Edge, Firefox) di laptop atau HP.
2. Ketik https://pbl-eventin.onrender.com
3. Bila halaman lambat muncul pertama kali, tunggu sampai 1 menit lalu muat ulang. Server gratis perlu waktu bangun.
4. Tidak perlu instal aplikasi.

## 4. Peran dan akun uji

| Peran | Fungsi | Akun uji |
|---|---|---|
| Pengguna | Daftar event, bayar, tiket, absen | `[email uji]` / sandi: tanyakan ke tim |
| Admin UKM | Kelola event, verifikasi bayar, absensi, laporan | `[email uji]` / sandi: tanyakan ke tim |

Kata sandi tidak dituliskan di dokumen ini. Daftar akun uji ada di README repo. 

## 5. Alur utama

1. Peserta membuka beranda dan memilih event.
2. Event gratis: tekan Daftar, tiket langsung aktif.
3. Event berbayar: unggah bukti pembayaran, status Menunggu.
4. Admin memeriksa dan menyetujui, tiket menjadi aktif.
5. Saat acara, peserta membuktikan kehadiran lewat HP.
6. Admin mengunduh laporan.

## 6. Petunjuk per fitur

### 6.1 Daftar akun dan masuk

1. Tekan Daftar, isi data, kirim.
2. Masuk dengan email dan kata sandi.

### 6.2 Mendaftar event

1. Pilih event di beranda, buka detail.
2. Tekan Daftar Sekarang (gratis) atau lanjut ke Pembayaran (berbayar).
3. Event berbayar: unggah foto bukti, kirim. Status berubah Menunggu.

### 6.3 Tiket saya

1. Buka menu Tiket Saya.
2. Tab: Aktif, Menunggu, Telah Selesai, Ditolak, Kadaluarsa.
3. Tekan Lihat Detail untuk QR tiket.
Catatan: tombol Unduh E-Tiket (PDF) belum tersedia.

### 6.4 Absensi lokasi (peserta)

1. Buka tautan verifikasi dari surel atau dari admin, **di HP**.
2. Izinkan akses lokasi di peramban, aktifkan GPS.
3. Tekan tombol verifikasi, tunggu hasil.
4. Hasil Hadir atau Ditolak. Bila ditolak, mendekat ke area kampus lalu coba lagi, atau minta admin menyetujui manual.

### 6.5 Lupa kata sandi

1. Di halaman masuk, tekan Lupa kata sandi.
2. Isi email, kirim. Pesan selalu sama untuk semua email.
3. Buka surel, tekan tautan (berlaku 30 menit, sekali pakai), isi kata sandi baru.
4. Maksimal 3 permintaan per jam. Cek folder spam.

### 6.6 Admin: kelola event

1. Masuk sebagai admin UKM, buka Event.
2. Tekan Tambah Event, isi nama, tanggal, lokasi, harga, kuota.
Catatan: ubah dan hapus event belum tersedia.

### 6.7 Admin: verifikasi pembayaran

1. Buka Pembayaran, periksa bukti.
2. Tekan setujui atau tolak.

### 6.8 Admin: QR dan absensi

1. Buka QR dan Absensi, pilih event.
2. Lihat KPI: total hadir, belum hadir, persentase.
3. Kirim verifikasi ke peserta, atau tekan Setujui manual bila lokasi gagal.

### 6.9 Admin: laporan

1. Buka Laporan, pilih event.
2. Ekspor PDF atau CSV.

## 7. Kalau ada masalah

| Masalah | Penyebab | Cara |
|---|---|---|
| Halaman lambat pertama kali | Server tidur | Tunggu 1 menit, muat ulang |
| Lokasi ditolak | Akurasi GPS di atas 50 m, atau di luar area | Pakai HP, keluar ruangan, coba lagi; atau minta admin Setujui manual |
| Surel tidak datang | Masuk spam, atau batas 3 per jam | Cek spam, tunggu satu jam |
| Tautan kedaluwarsa | Lewat 30 menit atau sudah dipakai | Minta ulang |
| Tidak bisa daftar | Kuota penuh atau sudah punya tiket | Pilih event lain |
| Tiket Ditolak | Bukti bayar tidak sah | Daftar ulang dengan bukti benar `[CEK alurnya]` |

## 8. Kontak

Kelompok 3 TI-2F, Politeknik Negeri Malang.
Surel proyek: eventin.polinema@gmail.com
Repo: https://github.com/aryakavi/PBL-EventIn