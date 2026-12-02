-- Verifikasi kehadiran berbasis lokasi. Jalankan manual di Supabase (SQL Editor).
-- Aman dijalankan ulang (IF NOT EXISTS / ON CONFLICT).

BEGIN;

CREATE TABLE IF NOT EXISTS lokasi_geofence (
    id_lokasi    SERIAL PRIMARY KEY,
    nama         VARCHAR(150) NOT NULL UNIQUE,
    polygon_json TEXT NOT NULL,           -- [[lat,lng],[lat,lng],...]
    toleransi_m  INTEGER NOT NULL DEFAULT 10
);

INSERT INTO lokasi_geofence (nama, polygon_json, toleransi_m)
VALUES (
    'Politeknik Negeri Malang',
    '[[-7.9468370,112.6174804],[-7.9490767,112.6157584],[-7.9439953,112.6129441],[-7.9420972,112.6136388]]',
    10
)
ON CONFLICT (nama) DO NOTHING;

ALTER TABLE events
    ADD COLUMN IF NOT EXISTS id_lokasi INTEGER REFERENCES lokasi_geofence(id_lokasi);

UPDATE events
   SET id_lokasi = (SELECT id_lokasi FROM lokasi_geofence WHERE nama = 'Politeknik Negeri Malang')
 WHERE id_lokasi IS NULL;

-- Baris lama otomatis berstatus 'Hadir' (default), baris baru diisi eksplisit oleh aplikasi.
ALTER TABLE kehadiran
    ADD COLUMN IF NOT EXISTS status             VARCHAR(20) NOT NULL DEFAULT 'Hadir',
    ADD COLUMN IF NOT EXISTS metode             VARCHAR(10) NOT NULL DEFAULT 'lokasi',
    ADD COLUMN IF NOT EXISTS token_hash         CHAR(64),
    ADD COLUMN IF NOT EXISTS token_expired_at   TIMESTAMP,
    ADD COLUMN IF NOT EXISTS lat                DOUBLE PRECISION,
    ADD COLUMN IF NOT EXISTS lng                DOUBLE PRECISION,
    ADD COLUMN IF NOT EXISTS akurasi_m          DOUBLE PRECISION,
    ADD COLUMN IF NOT EXISTS jarak_tepi_m       DOUBLE PRECISION,
    ADD COLUMN IF NOT EXISTS waktu_verifikasi   TIMESTAMP,
    ADD COLUMN IF NOT EXISTS id_admin_penyetuju INTEGER,
    ADD COLUMN IF NOT EXISTS email_status       VARCHAR(20) NOT NULL DEFAULT 'belum';

ALTER TABLE kehadiran DROP CONSTRAINT IF EXISTS kehadiran_status_chk;
ALTER TABLE kehadiran ADD CONSTRAINT kehadiran_status_chk
    CHECK (status IN ('Menunggu', 'Hadir', 'Ditolak', 'Kedaluwarsa'));

ALTER TABLE kehadiran DROP CONSTRAINT IF EXISTS kehadiran_metode_chk;
ALTER TABLE kehadiran ADD CONSTRAINT kehadiran_metode_chk
    CHECK (metode IN ('lokasi', 'manual'));

CREATE UNIQUE INDEX IF NOT EXISTS kehadiran_token_hash_uq
    ON kehadiran (token_hash) WHERE token_hash IS NOT NULL;

-- Baris lama: waktu_verifikasi = waktu_checkin supaya laporan konsisten.
UPDATE kehadiran SET waktu_verifikasi = waktu_checkin
 WHERE status = 'Hadir' AND waktu_verifikasi IS NULL;

COMMIT;
