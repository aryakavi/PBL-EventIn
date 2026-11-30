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
        $sql = "SELECT COUNT(*) FROM ukm";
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

    public function countUkmEvent(int $id_ukm){
        $sql = "SELECT COUNT(e.id_event) as jumlah_event FROM ukm u 
        LEFT JOIN admin_ukm ak on u.id_ukm = ak.id_ukm
        LEFT JOIN events e on ak.id_admin_ukm = e.id_pembuat
        GROUP BY u.id_ukm
        HAVING u.id_ukm=:id_ukm";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id_ukm'=>$id_ukm
        ]);
        return $stmt->fetchColumn();
    }

    public function countPendaftarUkm(int $id_ukm){
        $sql="SELECT COUNT(t.id_tiket)
        FROM tiket t
        INNER JOIN pengguna p on t.id_pengguna=p.id_pengguna
        INNER JOIN ";
    }
}
