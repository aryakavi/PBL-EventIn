<?php
class User
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findByEmail(string $email): array|false
    {
        $sql = "SELECT *
                FROM pengguna
                WHERE email = :email";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'email' => $email
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findAdminUkm(int $idPengguna)
    {
        $sql = "SELECT *
                FROM admin_ukm
                WHERE id_pengguna = :id_pengguna";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id_pengguna' => $idPengguna
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function countPesertaMhs(): int
    {
        $sql = "SELECT COUNT(*) FROM pengguna WHERE role = 'pengguna' AND nim is not null";
        $stmt = $this->pdo->query($sql);

        return (int) $stmt->fetchColumn();
    }

    public function registerPengguna(
        string $nama,
        string $email,
        ?string $noHp,
        ?string $nim,
        string $passwordHash
    ): int {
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
            'role' => 'pengguna'
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function getProfile(int $idPengguna): array|false
    {
        $sql = "SELECT nama, nim, email, no_hp, role
            FROM pengguna
            WHERE id_pengguna = :id_pengguna";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id_pengguna' => $idPengguna
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateProfile(
        int $idPengguna,
        string $nama,
        ?string $nim,
        ?string $noHp
    ): bool {
        $sql = "UPDATE pengguna
            SET nama = :nama,
                nim = :nim,
                no_hp = :no_hp
            WHERE id_pengguna = :id_pengguna";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'nama' => $nama,
            'nim' => $nim,
            'no_hp' => $noHp,
            'id_pengguna' => $idPengguna
        ]);
    }
}
