-- Verifikasi kehadiran berbasis lokasi. Jalankan manual di Supabase (SQL Editor).
-- Hanya MENAMBAH satu tabel baru. Tabel lama (kehadiran, tiket, events, dst.) tidak diubah.
-- Aman dijalankan ulang.

CREATE TABLE IF NOT EXISTS verifikasi_kehadiran (
    id_verifikasi      SERIAL PRIMARY KEY,
    id_tiket           INTEGER NOT NULL UNIQUE REFERENCES tiket(id_tiket) ON DELETE CASCADE,
    id_petugas         INTEGER,
    status             VARCHAR(20) NOT NULL DEFAULT 'Menunggu'
                       CHECK (status IN ('Menunggu', 'Hadir', 'Ditolak', 'Kedaluwarsa')),
    metode             VARCHAR(10) NOT NULL DEFAULT 'lokasi'
                       CHECK (metode IN ('lokasi', 'manual')),
    token_hash         CHAR(64),
    token_expired_at   TIMESTAMP,
    email_status       VARCHAR(20) NOT NULL DEFAULT 'belum',
    lat                DOUBLE PRECISION,
    lng                DOUBLE PRECISION,
    akurasi_m          DOUBLE PRECISION,
    jarak_tepi_m       DOUBLE PRECISION,
    waktu_verifikasi   TIMESTAMP,
    id_admin_penyetuju INTEGER,
    dibuat_at          TIMESTAMP NOT NULL DEFAULT now()
);

CREATE UNIQUE INDEX IF NOT EXISTS verifikasi_kehadiran_token_uq
    ON verifikasi_kehadiran (token_hash) WHERE token_hash IS NOT NULL;
