<?php 
class KetuaUmum{
    private PDO $pdo;
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function getIdKetumByIdAdmin(int $id_admin_ukm){
        $sql="SELECT id_ketum FROM ketum 
        where id_admin_ukm=:id_admin_ukm";

        $stmt=$this->pdo->prepare($sql);
        $stmt->execute([
            'id_admin_ukm'=>$id_admin_ukm
        ]);
        return $stmt->fetchColumn();
    }
}

?>