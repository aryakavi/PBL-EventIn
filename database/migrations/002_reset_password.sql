-- Fitur lupa kata sandi. Jalankan manual di Supabase (SQL Editor).
-- Hanya MENAMBAH satu tabel baru. Tabel lama tidak diubah. Aman dijalankan ulang.

CREATE TABLE IF NOT EXISTS reset_password (
    id_reset     SERIAL PRIMARY KEY,
    id_pengguna  INTEGER NOT NULL REFERENCES pengguna(id_pengguna) ON DELETE CASCADE,
    token_hash   CHAR(64) NOT NULL UNIQUE,
    expired_at   TIMESTAMP NOT NULL,
    dipakai_at   TIMESTAMP,
    dibuat_at    TIMESTAMP NOT NULL DEFAULT now()
);

CREATE INDEX IF NOT EXISTS reset_password_pengguna_idx
    ON reset_password (id_pengguna, dibuat_at);
