
<?php
class Event
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll(): array
    {
        $sql = "SELECT
                    e.id_event,
                    e.nama_event,
                    e.tanggal_mulai,
                    e.lokasi,
                    e.harga,
                    e.poster,
                    k.nama_kategori
                FROM events e
                JOIN kategori_event k
                    ON e.id_kategori = k.id_kategori
                ORDER BY e.tanggal_mulai ASC";

        return $this->pdo->query($sql)->fetchAll();
    }

    public function getActiveEvent(): array
    {
        $sql = "SELECT
                    id_event,
                    nama_event,
                    tanggal_mulai,
                    lokasi,
                    harga,
                    poster,
                    nama_kategori
                FROM v_event_aktif 
                ORDER BY tanggal_mulai ASC";

        return $this->pdo->query($sql)->fetchAll();
    }

    public function countEvent(): int
    {
        $sql = "SELECT COALESCE(COUNT(*),0) FROM events";
        $stmt = $this->pdo->query($sql);

        return (int) $stmt->fetchColumn();
    }

    public function mostRecentEvent(): array|null
    {
        $sql = "SELECT e.id_event, e.nama_event, e.tanggal_mulai,
        e.tanggal_mulai, e.lokasi,e.deskripsi, u.singkatan
        FROM events e
        JOIN admin_ukm ak ON e.id_pembuat = ak.id_admin_ukm
        JOIN ukm u ON ak.id_ukm = u.id_ukm
        ORDER BY id_event DESC LIMIT 1";
        $stmt = $this->pdo->query($sql);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $hari = [
            'Minggu',
            'Senin',
            'Selasa',
            'Rabu',
            'Kamis',
            'Jumat',
            'Sabtu'
        ];

        $tanggal = new DateTime($result['tanggal_mulai']);
        $namaHari = $hari[(int) $tanggal->format('w')];
        $result['hari'] = $namaHari;
        return $result;
    }

    public function getEventById(int $id_event)
    {
        $sql = "SELECT e.id_event, e.nama_event, e.tanggal_mulai,
        e.tanggal_selesai, e.lokasi,e.deskripsi, e.harga,
        e.poster, e.kuota, u.id_ukm, u.nama_ukm, u.singkatan, u.logo, 
        us.nama, us.no_hp
        FROM events e
        JOIN admin_ukm ak ON e.id_pembuat = ak.id_admin_ukm
        JOIN ukm u ON ak.id_ukm = u.id_ukm
        JOIN pengguna us ON ak.id_pengguna = us.id_pengguna
        WHERE id_event=  :id_event";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id_event' => $id_event]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $hari = [
            'Minggu',
            'Senin',
            'Selasa',
            'Rabu',
            'Kamis',
            'Jumat',
            'Sabtu'
        ];

        $tanggal = new DateTime($result['tanggal_mulai']);
        $namaHari = $hari[(int) $tanggal->format('w')];
        $result['hari'] = $namaHari;
        return $result;
    }

    public function getEventByIdUkm(int $idUkm)
    {
        $sql = "SELECT e.nama_event, e.id_event, e.tanggal_mulai,e.tanggal_selesai, 
        e.harga, e.lokasi, e.kuota, e.deskripsi,  k.nama_kategori FROM events e
        LEFT JOIN kategori_event k on e.id_kategori = k.id_kategori
        INNER JOIN admin_ukm ak on e.id_pembuat= ak.id_admin_ukm
        INNER JOIN ukm u on ak.id_ukm = u.id_ukm
        WHERE u.id_ukm = :id_ukm AND e.deleted_at is null";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id_ukm' => $idUkm
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function insert(
        $id_pembuat,
        $id_kategori,
        $nama_event,
        $deskripsi,
        $tanggal_mulai,
        $tanggal_selesai,
        $lokasi,
        $kuota,
        $harga,
        $poster
    ) {

        // Validasi ID pembuat
        if (!filter_var($id_pembuat, FILTER_VALIDATE_INT) || $id_pembuat <= 0) {
            return [
                "success" => false,
                "message" => "ID pembuat tidak valid."
            ];
        }

        // Validasi kategori
        if (!filter_var($id_kategori, FILTER_VALIDATE_INT) || $id_kategori <= 0) {
            return [
                "success" => false,
                "message" => "Kategori event wajib dipilih."
            ];
        }

        // Validasi teks
        if (empty(trim($nama_event))) {
            return [
                "success" => false,
                "message" => "Nama event wajib diisi."
            ];
        }

        if (empty(trim($deskripsi))) {
            return [
                "success" => false,
                "message" => "Deskripsi event wajib diisi."
            ];
        }

        if (empty(trim($lokasi))) {
            return [
                "success" => false,
                "message" => "Lokasi event wajib diisi."
            ];
        }

        // Validasi tanggal
        try {
            $mulai = new DateTime($tanggal_mulai);
            $selesai = new DateTime($tanggal_selesai);
            $hariIni = new DateTime('today');
        } catch (Exception $e) {
            return [
                "success" => false,
                "message" => "Format tanggal event tidak valid."
            ];
        }

        if ($mulai >= $selesai) {
            return [
                'success' => false,
                'message' => 'Tanggal dan jam mulai harus lebih awal dari tanggal dan jam selesai.'
            ];
        }

        if ($mulai < $hariIni) {
            return [
                "success" => false,
                "message" => "Tanggal mulai event tidak boleh sebelum hari ini."
            ];
        }

        if ($selesai <= $mulai) {
            return [
                "success" => false,
                "message" => "Tanggal selesai harus setelah tanggal mulai."
            ];
        }

        // Validasi kuota
        if (
            !filter_var($kuota, FILTER_VALIDATE_INT) ||
            $kuota <= 0
        ) {
            return [
                "success" => false,
                "message" => "Kuota harus berupa bilangan bulat lebih dari 0."
            ];
        }

        // Validasi harga
        if (!is_numeric($harga) || $harga < 0) {
            return [
                "success" => false,
                "message" => "Harga harus berupa angka dan tidak boleh negatif."
            ];
        }

        // Validasi poster
        if (empty(trim($poster))) {
            return [
                "success" => false,
                "message" => "Poster event wajib diunggah."
            ];
        }

        // Simpan ke database
        try {
            $this->pdo->beginTransaction();

            $sql = "INSERT INTO events (
            id_pembuat, id_kategori, nama_event, deskripsi,
            tanggal_mulai, tanggal_selesai, lokasi, kuota, harga, poster
        ) VALUES (
            :id_pembuat, :id_kategori, :nama_event, :deskripsi,
            :tanggal_mulai, :tanggal_selesai, :lokasi, :kuota, :harga, :poster
        )";

            $query = $this->pdo->prepare($sql);

            $query->execute([
                'id_pembuat' => $id_pembuat,
                'id_kategori' => $id_kategori,
                'nama_event' => trim($nama_event),
                'deskripsi' => trim($deskripsi),
                'tanggal_mulai' => $tanggal_mulai,
                'tanggal_selesai' => $tanggal_selesai,
                'lokasi' => trim($lokasi),
                'kuota' => $kuota,
                'harga' => $harga,
                'poster' => $poster
            ]);

            $this->pdo->commit();

            return [
                "success" => true,
                "message" => "Event berhasil ditambahkan."
            ];
        } catch (PDOException $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            return [
                "success" => false,
                "message" => "Gagal menambahkan event. Silakan coba lagi."
            ];
        }
    }

    public function getIdEventByIdTiket(int $id_tiket)
    {
        $sql = "SELECT id_event FROM tiket WHERE id_tiket = :id_tiket";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            "id_tiket" => $id_tiket
        ]);
        return (int) $stmt->fetchColumn();
    }

    public function getEventForEdit(int $idEvent, int $idUkm): array|false
    {
        $sql = "SELECT
                e.id_event,
                e.id_kategori,
                e.nama_event,
                e.deskripsi,
                e.tanggal_mulai,
                e.tanggal_selesai,
                e.lokasi,
                e.kuota,
                e.harga,
                e.poster
            FROM events e
            INNER JOIN admin_ukm ak
                ON e.id_pembuat = ak.id_admin_ukm
            WHERE e.id_event = :id_event
                AND ak.id_ukm = :id_ukm";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id_event' => $idEvent,
            'id_ukm' => $idUkm
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function update(
        int $id_event,
        int $id_ukm,
        $id_kategori,
        $nama_event,
        $deskripsi,
        $tanggal_mulai,
        $tanggal_selesai,
        $lokasi,
        $kuota,
        $poster
    ): array {
        try {
            $mulai = new DateTime($tanggal_mulai);
            $selesai = new DateTime($tanggal_selesai);
            $batasTanggal = new DateTime('today');
            $batasTanggal->modify('+2 days');
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Format tanggal event tidak valid.'
            ];
        }

        $stmtTanggal = $this->pdo->prepare("
    SELECT tanggal_mulai
    FROM events
    WHERE id_event = :id_event
    AND id_pembuat IN (
        SELECT id_admin_ukm
        FROM admin_ukm
        WHERE id_ukm = :id_ukm
    )
");

        $stmtTanggal->execute([
            'id_event' => $id_event,
            'id_ukm' => $id_ukm
        ]);

        $tanggalLama = $stmtTanggal->fetchColumn();

        if ($tanggalLama === false) {
            return [
                'success' => false,
                'message' => 'Event tidak ditemukan.'
            ];
        }

        $tanggalLama = new DateTime($tanggalLama);
        $tanggalBaru = new DateTime($tanggal_mulai);

        if ($tanggalBaru->format('Y-m-d') !== $tanggalLama->format('Y-m-d')) {
            if ($mulai < $batasTanggal) {
                return [
                    'success' => false,
                    'message' => 'Tanggal mulai baru minimal dua hari dari hari ini.'
                ];
            }
        }

        if ($mulai >= $selesai) {
            return [
                'success' => false,
                'message' => 'Tanggal dan jam mulai harus lebih awal dari tanggal dan jam selesai.'
            ];
        }

        if (empty(trim($nama_event)) || empty(trim($deskripsi)) || empty(trim($lokasi))) {
            return [
                'success' => false,
                'message' => 'Semua informasi event wajib diisi.'
            ];
        }

        if (!filter_var($id_kategori, FILTER_VALIDATE_INT) || $id_kategori <= 0) {
            return [
                'success' => false,
                'message' => 'Kategori event wajib dipilih.'
            ];
        }

        if (!filter_var($kuota, FILTER_VALIDATE_INT) || $kuota <= 0) {
            return [
                'success' => false,
                'message' => 'Kuota harus berupa bilangan bulat lebih dari 0.'
            ];
        }

        $sql = "UPDATE events
            SET id_kategori = :id_kategori,
                nama_event = :nama_event,
                deskripsi = :deskripsi,
                tanggal_mulai = :tanggal_mulai,
                tanggal_selesai = :tanggal_selesai,
                lokasi = :lokasi,
                kuota = :kuota,
                poster = :poster
            WHERE id_event = :id_event
            AND id_pembuat IN (
                SELECT id_admin_ukm
                FROM admin_ukm
                WHERE id_ukm = :id_ukm
            )";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'id_kategori' => $id_kategori,
            'nama_event' => trim($nama_event),
            'deskripsi' => trim($deskripsi),
            'tanggal_mulai' => $tanggal_mulai,
            'tanggal_selesai' => $tanggal_selesai,
            'lokasi' => trim($lokasi),
            'kuota' => $kuota,
            'poster' => $poster,
            'id_event' => $id_event,
            'id_ukm' => $id_ukm
        ]);

        return [
            'success' => $stmt->rowCount() >= 0,
            'message' => 'Event berhasil diperbarui.'
        ];
    }

    public function softDelete(int $id_event, int $id_ukm): bool
    {
        $sql = "UPDATE events
            SET deleted_at = NOW()
            WHERE id_event = :id_event
            AND id_pembuat IN (
                SELECT id_admin_ukm
                FROM admin_ukm
                WHERE id_ukm = :id_ukm
            )
            AND deleted_at IS NULL
            AND (
                tanggal_selesai < NOW()
                OR NOT EXISTS (
                    SELECT 1
                    FROM tiket
                    WHERE tiket.id_event = events.id_event
                )
            )";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':id_event' => $id_event,
            ':id_ukm'   => $id_ukm
        ]);

        return $stmt->rowCount() > 0;
    }
}
