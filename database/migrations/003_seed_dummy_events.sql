-- Seed 10 event dummy untuk admin adminOrga@gmail.com.
-- Jalankan manual di Supabase SQL Editor. Aman dijalankan ulang karena
-- event dengan nama yang sama untuk admin yang sama tidak akan diduplikasi.
--
-- Poster memakai URL stok foto Unsplash. Storage::getImage() meneruskan URL
-- absolut apa adanya, jadi tidak perlu upload ke bucket Supabase.

-- Pastikan kolom status admin tersedia (dipakai AuthController saat login).
ALTER TABLE admin_ukm
    ADD COLUMN IF NOT EXISTS status VARCHAR(20) NOT NULL DEFAULT 'Aktif';

-- Pastikan kategori yang dipakai event dummy tersedia.
INSERT INTO kategori_event (nama_kategori)
SELECT v.nama
FROM (VALUES ('SEMINAR'), ('WORKSHOP'), ('KOMPETISI'), ('WEBINAR')) AS v(nama)
WHERE NOT EXISTS (
    SELECT 1
    FROM kategori_event k
    WHERE UPPER(TRIM(k.nama_kategori)) = v.nama
);

DO $$
DECLARE
    v_id_pengguna   INTEGER;
    v_id_ukm        INTEGER;
    v_id_admin_ukm  INTEGER;
BEGIN
    -- Cari akun pengguna berdasarkan email.
    SELECT id_pengguna
    INTO v_id_pengguna
    FROM pengguna
    WHERE LOWER(email) = LOWER('adminOrga@gmail.com')
    ORDER BY id_pengguna
    LIMIT 1;

    IF v_id_pengguna IS NULL THEN
        -- Buat akun baru. Password: admin1234 (bcrypt).
        INSERT INTO pengguna (nama, email, no_hp, nim, password_hash, role)
        VALUES (
            'Admin Organisasi',
            'adminOrga@gmail.com',
            '081234567890',
            NULL,
            '$2y$10$S.DCfNprYbClD4HbQqzyieiVB5T.fnzuA50Pt9kcRYJ3lbpZzwVUa',
            'admin'
        )
        RETURNING id_pengguna INTO v_id_pengguna;
    END IF;

    -- Cari relasi admin_ukm milik akun tersebut.
    SELECT id_admin_ukm
    INTO v_id_admin_ukm
    FROM admin_ukm
    WHERE id_pengguna = v_id_pengguna
    ORDER BY id_admin_ukm
    LIMIT 1;

    IF v_id_admin_ukm IS NULL THEN
        -- Pakai UKM yang sudah ada, atau buat UKM demo bila belum ada.
        SELECT id_ukm
        INTO v_id_ukm
        FROM ukm
        ORDER BY id_ukm
        LIMIT 1;

        IF v_id_ukm IS NULL THEN
            INSERT INTO ukm (nama_ukm, singkatan, deskripsi)
            VALUES (
                'Unit Kegiatan Mahasiswa Demo EventIn',
                'UKM DEMO',
                'Organisasi contoh untuk menampilkan event dummy di landing page.'
            )
            RETURNING id_ukm INTO v_id_ukm;
        END IF;

        -- Login admin mensyaratkan role 'admin' dan status 'Aktif'.
        UPDATE pengguna
        SET role = 'admin'
        WHERE id_pengguna = v_id_pengguna
          AND role <> 'admin';

        INSERT INTO admin_ukm (id_pengguna, id_ukm, status)
        VALUES (v_id_pengguna, v_id_ukm, 'Aktif')
        RETURNING id_admin_ukm INTO v_id_admin_ukm;
    END IF;
END $$;

WITH seed (
    nama_event,
    kategori,
    deskripsi,
    tanggal_mulai,
    tanggal_selesai,
    lokasi,
    kuota,
    harga,
    poster
) AS (
    VALUES
        (
            'Seminar Nasional AI & Transformasi Digital 2027',
            'SEMINAR',
            'Seminar nasional yang membahas penerapan kecerdasan buatan dalam pendidikan, industri kreatif, dan layanan publik. Menghadirkan pembicara dari kampus dan industri teknologi.',
            TIMESTAMP '2027-01-20 08:00:00',
            TIMESTAMP '2027-01-20 12:00:00',
            'Auditorium Gedung A Lt. 3',
            250,
            45000,
            'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=900&q=80'
        ),
        (
            'Workshop UI/UX Design Sprint untuk Mahasiswa',
            'WORKSHOP',
            'Workshop praktik merancang antarmuka aplikasi dalam satu hari, mulai dari riset pengguna, wireframe, prototipe, hingga uji kegunaan bersama mentor produk digital.',
            TIMESTAMP '2027-01-27 09:00:00',
            TIMESTAMP '2027-01-27 15:00:00',
            'Lab Multimedia Gedung D',
            40,
            75000,
            'https://images.unsplash.com/photo-1586717791821-3f44a563fa4c?auto=format&fit=crop&w=900&q=80'
        ),
        (
            'Kompetisi Hackathon Kampus Merdeka 2027',
            'KOMPETISI',
            'Kompetisi pemrograman 36 jam untuk membangun solusi digital bagi masalah kampus. Peserta dibagi ke dalam tim lintas jurusan dan dinilai oleh juri industri.',
            TIMESTAMP '2027-02-03 08:00:00',
            TIMESTAMP '2027-02-04 17:00:00',
            'Gedung Inovasi Lt. 2',
            120,
            50000,
            'https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&w=900&q=80'
        ),
        (
            'Webinar Karier Data Analyst untuk Fresh Graduate',
            'WEBINAR',
            'Webinar gratis yang membahas jalur karier data analyst, keterampilan yang dibutuhkan, portofolio, dan tips lolos wawancara kerja di perusahaan teknologi.',
            TIMESTAMP '2027-02-10 13:00:00',
            TIMESTAMP '2027-02-10 16:00:00',
            'Online Zoom Meeting',
            500,
            0,
            'https://images.unsplash.com/photo-1559223607-a43c990c692c?auto=format&fit=crop&w=900&q=80'
        ),
        (
            'Seminar Nasional Green Technology & Energi Terbarukan',
            'SEMINAR',
            'Diskusi tentang teknologi ramah lingkungan, transisi energi, dan peluang riset mahasiswa di bidang keberlanjutan bersama praktisi dan akademisi.',
            TIMESTAMP '2027-02-17 08:00:00',
            TIMESTAMP '2027-02-17 12:30:00',
            'Aula Gedung Sipil Lt. 8',
            200,
            35000,
            'https://images.unsplash.com/photo-1505373877841-8d25f7d46678?auto=format&fit=crop&w=900&q=80'
        ),
        (
            'Workshop Mobile App No-Code dengan FlutterFlow',
            'WORKSHOP',
            'Pelatihan membangun aplikasi seluler tanpa menulis kode dari awal. Peserta membuat prototipe aplikasi fungsional dan mempelajari cara mempublikasikannya.',
            TIMESTAMP '2027-02-24 09:00:00',
            TIMESTAMP '2027-02-24 15:30:00',
            'Lab Multimedia Gedung D Lt. 2',
            50,
            85000,
            'https://images.unsplash.com/photo-1531482615713-2afd69097998?auto=format&fit=crop&w=900&q=80'
        ),
        (
            'Kompetisi Business Plan Competition 2027',
            'KOMPETISI',
            'Kompetisi penyusunan rencana bisnis untuk mahasiswa. Tim mempresentasikan ide usaha, model bisnis, proyeksi keuangan, dan strategi pemasaran di hadapan investor.',
            TIMESTAMP '2027-03-03 08:00:00',
            TIMESTAMP '2027-03-03 17:00:00',
            'Gedung Rektorat Lt. 4',
            90,
            60000,
            'https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?auto=format&fit=crop&w=900&q=80'
        ),
        (
            'Webinar Startup Funding 101: Dari Ide ke Investor',
            'WEBINAR',
            'Webinar gratis tentang tahapan pendanaan startup, cara menyusun pitch deck, dan hal yang dicari investor saat pertemuan pertama.',
            TIMESTAMP '2027-03-10 13:00:00',
            TIMESTAMP '2027-03-10 15:30:00',
            'Online Google Meet',
            300,
            0,
            'https://images.unsplash.com/photo-1591115765373-5207764f72e7?auto=format&fit=crop&w=900&q=80'
        ),
        (
            'Seminar Kesehatan Mental & Work-Life Balance Mahasiswa',
            'SEMINAR',
            'Seminar tentang pengelolaan stres akademik, kebiasaan sehat, dan keseimbangan hidup sebagai mahasiswa. Menghadirkan psikolog kampus dan konselor sebaya.',
            TIMESTAMP '2027-03-17 08:30:00',
            TIMESTAMP '2027-03-17 12:00:00',
            'Auditorium Gedung B',
            180,
            25000,
            'https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=900&q=80'
        ),
        (
            'Workshop Public Speaking & Presentasi Akademik',
            'WORKSHOP',
            'Pelatihan berbicara di depan publik, menyusun presentasi akademik yang efektif, dan mengelola rasa gugup saat seminar atau sidang.',
            TIMESTAMP '2027-03-24 09:00:00',
            TIMESTAMP '2027-03-24 14:00:00',
            'Lab Bahasa Gedung C',
            60,
            40000,
            'https://images.unsplash.com/photo-1475721027785-f74eccf877e2?auto=format&fit=crop&w=900&q=80'
        )
),
admin AS (
    SELECT ak.id_admin_ukm
    FROM admin_ukm ak
    INNER JOIN pengguna p ON p.id_pengguna = ak.id_pengguna
    WHERE LOWER(p.email) = LOWER('adminOrga@gmail.com')
    ORDER BY ak.id_admin_ukm
    LIMIT 1
)
INSERT INTO events (
    id_pembuat,
    id_kategori,
    nama_event,
    deskripsi,
    tanggal_mulai,
    tanggal_selesai,
    lokasi,
    kuota,
    harga,
    poster
)
SELECT
    admin.id_admin_ukm,
    k.id_kategori,
    s.nama_event,
    s.deskripsi,
    s.tanggal_mulai,
    s.tanggal_selesai,
    s.lokasi,
    s.kuota,
    s.harga,
    s.poster
FROM seed s
CROSS JOIN admin
INNER JOIN kategori_event k
    ON UPPER(TRIM(k.nama_kategori)) = s.kategori
WHERE NOT EXISTS (
    SELECT 1
    FROM events e
    WHERE e.id_pembuat = admin.id_admin_ukm
      AND e.nama_event = s.nama_event
);

-- Ringkasan hasil.
SELECT COUNT(*) AS jumlah_event_admin
FROM events e
INNER JOIN admin_ukm ak ON ak.id_admin_ukm = e.id_pembuat
INNER JOIN pengguna p ON p.id_pengguna = ak.id_pengguna
WHERE LOWER(p.email) = LOWER('adminOrga@gmail.com');