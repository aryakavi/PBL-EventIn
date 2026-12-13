<?php
class AdminUkm
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }
    public function registerAdmin(
        string $nama,
        string $email,
        ?string $noHp,
        ?string $nim,
        string $passwordHash,
        int $idUkm
    ): int {
        try {
            $this->pdo->beginTransaction();

            $sql = "INSERT INTO pengguna
                        (nama, email, no_hp, nim, password_hash, role)
                    VALUES
                        (:nama, :email, :no_hp, :nim, :password_hash, :role)
                    RETURNING id_pengguna";

            $stmt = $this->pdo->prepare($sql);

            $stmt->execute([
                'nama' => $nama,
                'email' => $email,
                'no_hp' => $noHp,
                'nim' => $nim,
                'password_hash' => $passwordHash,
                'role' => 'admin'
            ]);

            $idPengguna = (int) $stmt->fetchColumn();

            $sql = "INSERT INTO admin_ukm (id_pengguna, id_ukm)
                    VALUES (:id_pengguna, :id_ukm)";

            $stmt = $this->pdo->prepare($sql);

            $stmt->execute([
                'id_pengguna' => $idPengguna,
                'id_ukm' => $idUkm
            ]);

            $this->pdo->commit();

            return $idPengguna;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    public function getAdminUkm(int $id_ukm)
    {
        $sql = "SELECT u.nama, u.nim, u.email,
        ak.status, ak.id_admin_ukm, uk.singkatan FROM admin_ukm ak 
        INNER JOIN pengguna u ON ak.id_pengguna = u.id_pengguna
        INNER JOIN ukm uk on uk.id_ukm = ak.id_ukm
        LEFT JOIN ketum k ON k.id_admin_ukm=ak.id_admin_ukm
        WHERE k.id_ketum is null
        AND ak.id_ukm=:id_ukm
        ORDER BY u.id_pengguna";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id_ukm'=>$id_ukm]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function nonAktifkanAdmin(int $id_admin_ukm)
    {
        try {
            $this->pdo->beginTransaction();

            $sql = "UPDATE admin_ukm SET status = 'Nonaktif'
                WHERE id_admin_ukm = :id_admin_ukm";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'id_admin_ukm' => $id_admin_ukm
            ]);

            $this->pdo->commit();

            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }

    public function aktifkanAdmin(int $id_admin_ukm)
    {
        try {
            $this->pdo->beginTransaction();

            $sql = "UPDATE admin_ukm SET status = 'Aktif'
                WHERE id_admin_ukm = :id_admin_ukm";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'id_admin_ukm' => $id_admin_ukm
            ]);

            $this->pdo->commit();

            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }
}
