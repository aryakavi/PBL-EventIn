<?php
class Ukm
{
    private PDO $pdo;
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function countUKM(): int
    {
        $sql = "SELECT COALESCE(COUNT(*),0) FROM ukm";
        $stmt = $this->pdo->query($sql);

        return (int) $stmt->fetchColumn();
    }

    public function getUkmEvent()
    {
        $sql = "SELECT u.nama_ukm, u.id_ukm, u.deskripsi, u.singkatan, u.logo,
        COUNT(e.id_event) as jumlah_event FROM ukm u 
        LEFT JOIN admin_ukm ak on u.id_ukm = ak.id_ukm
        LEFT JOIN events e on ak.id_admin_ukm = e.id_pembuat
        GROUP BY u.id_ukm";

        $result = $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        return $result;
    }
    public function getUkms(): array
    {
        $sql = "SELECT id_ukm, nama_ukm, singkatan, deskripsi
                FROM ukm
                ORDER BY nama_ukm ASC";

        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countUkmEvent(int $id_ukm)
    {
        $sql = "SELECT COALESCE(COUNT(e.id_event),0) as jumlah_event FROM ukm u 
        LEFT JOIN admin_ukm ak on u.id_ukm = ak.id_ukm
        LEFT JOIN events e on ak.id_admin_ukm = e.id_pembuat
        GROUP BY u.id_ukm
        HAVING u.id_ukm=:id_ukm";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id_ukm' => $id_ukm
        ]);
        return $stmt->fetchColumn();
    }

    public function countPendaftarUkm(int $id_ukm)
    {
        $sql = "SELECT COALESCE(count(t.id_tiket),0)
        FROM tiket t
        LEFT JOIN pengguna p on t.id_pengguna=p.id_pengguna
        LEFT JOIN events e on t.id_event = e.id_event
        LEFT JOIN admin_ukm ak on e.id_pembuat = ak.id_admin_ukm
        LEFT JOIN ukm u on ak.id_ukm = u.id_ukm
        WHERE u.id_ukm=:id_ukm AND t.status_bayar ='Lunas'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id_ukm' => $id_ukm
        ]);
        return $stmt->fetchColumn();
    }

    public function countEventUkmAktif(int $id_ukm)
    {
        $sql = "SELECT COALESCE(count(*),0)
        FROM events e
        INNER JOIN admin_ukm ak on e.id_pembuat=ak.id_admin_ukm
        INNER JOIN ukm u on ak.id_ukm=u.id_ukm
        WHERE u.id_ukm=:id_ukm AND e.tanggal_selesai > now()";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id_ukm' => $id_ukm]);
        return $stmt->fetchColumn();
    }

    public function countPendapatanUkm(int $id_ukm)
    {
        $sql = "SELECT COALESCE(SUM(e.harga),0) FROM tiket t
        INNER JOIN events e on e.id_event = t.id_event
        INNER JOIN admin_ukm ak on e.id_pembuat=ak.id_admin_ukm
        INNER JOIN ukm u on ak.id_ukm=u.id_ukm
        WHERE u.id_ukm = :id_ukm
        AND t.status_bayar = 'Lunas'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id_ukm' => $id_ukm]);
        return $stmt->fetchColumn();
    }

    public function countEventUkmBulanIni(int $id_ukm): int
    {
        $sql = "SELECT COALESCE(COUNT(*),0)
        FROM events e
        INNER JOIN admin_ukm ak ON e.id_pembuat = ak.id_admin_ukm
        WHERE ak.id_ukm = :id_ukm
        AND date_trunc('month', e.tanggal_mulai) = date_trunc('month', now())";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id_ukm' => $id_ukm]);
        return (int) $stmt->fetchColumn();
    }

    public function countPendaftarUkmBulanIni(int $id_ukm): int
    {
        $sql = "SELECT COALESCE(COUNT(*),0)
        FROM tiket t
        INNER JOIN events e ON t.id_event = e.id_event
        INNER JOIN admin_ukm ak ON e.id_pembuat = ak.id_admin_ukm
        WHERE ak.id_ukm = :id_ukm
        AND t.status_bayar = 'Lunas'
        AND date_trunc('month', t.tanggal_daftar) = date_trunc('month', now())";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id_ukm' => $id_ukm]);
        return (int) $stmt->fetchColumn();
    }

    public function countTransaksiLunasUkm(int $id_ukm): int
    {
        $sql = "SELECT COALESCE(COUNT(*),0)
        FROM tiket t
        INNER JOIN events e ON t.id_event = e.id_event
        INNER JOIN admin_ukm ak ON e.id_pembuat = ak.id_admin_ukm
        WHERE ak.id_ukm = :id_ukm
        AND t.status_bayar = 'Lunas'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id_ukm' => $id_ukm]);
        return (int) $stmt->fetchColumn();
    }

    public function countEventUkmBerlangsung(int $id_ukm): int
    {
        $sql = "SELECT COALESCE(COUNT(*),0)
        FROM events e
        INNER JOIN admin_ukm ak ON e.id_pembuat = ak.id_admin_ukm
        WHERE ak.id_ukm = :id_ukm
        AND now() BETWEEN e.tanggal_mulai
        AND COALESCE(e.tanggal_selesai, e.tanggal_mulai)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id_ukm' => $id_ukm]);
        return (int) $stmt->fetchColumn();
    }

    public function countAbsensiUkm(int $id_ukm)
    {
        $sql = "SELECT COALESCE(count(k.id_kehadiran),0)
        FROM kehadiran k
        INNER JOIN tiket t on k.id_tiket = t.id_tiket
        LEFT JOIN pengguna p on t.id_pengguna=p.id_pengguna
        LEFT JOIN events e on t.id_event = e.id_event
        LEFT JOIN admin_ukm ak on e.id_pembuat = ak.id_admin_ukm
        LEFT JOIN ukm u on ak.id_ukm = u.id_ukm
        WHERE u.id_ukm=:id_ukm AND t.status_bayar ='Lunas'";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id_ukm' => $id_ukm
        ]);
        return $stmt->fetchColumn();
    }
}
