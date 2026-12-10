<?php

class ResetPassword
{
    public const TOKEN_MENIT = 30;
    public const MAKS_PER_JAM = 3;

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function buatToken(): array
    {
        $token = bin2hex(random_bytes(32));
        return [$token, hash('sha256', $token)];
    }

    public function hitungPermintaanJamIni(int $idPengguna): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(COUNT(*),0) FROM reset_password
             WHERE id_pengguna = :id AND dibuat_at > now() - interval '1 hour'"
        );
        $stmt->execute([':id' => $idPengguna]);
        return (int) $stmt->fetchColumn();
    }

    // Token lama yang belum dipakai dibuat kedaluwarsa, lalu token baru disimpan.
    public function buat(int $idPengguna, string $tokenHash): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->batalkanAktif($idPengguna);
            $stmt = $this->pdo->prepare(
                "INSERT INTO reset_password (id_pengguna, token_hash, expired_at)
                 VALUES (:id, :hash, now() + (:menit || ' minutes')::interval)"
            );
            $stmt->execute([
                ':id' => $idPengguna,
                ':hash' => $tokenHash,
                ':menit' => (string) self::TOKEN_MENIT,
            ]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function batalkanAktif(int $idPengguna): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE reset_password SET expired_at = now()
             WHERE id_pengguna = :id AND dipakai_at IS NULL AND expired_at > now()"
        );
        $stmt->execute([':id' => $idPengguna]);
    }

    // Hanya membaca. True jika token ada, belum dipakai, dan belum kedaluwarsa.
    public function valid(string $tokenHash): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT 1 FROM reset_password
             WHERE token_hash = :hash AND dipakai_at IS NULL AND expired_at > now()"
        );
        $stmt->execute([':hash' => $tokenHash]);
        return (bool) $stmt->fetchColumn();
    }

    // Atomik dan sekali pakai: token dipakai dan kata sandi diganti dalam satu transaksi.
    public function pakai(string $tokenHash, string $passwordHashBaru): bool
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "UPDATE reset_password SET dipakai_at = now()
                 WHERE token_hash = :hash AND dipakai_at IS NULL AND expired_at > now()
                 RETURNING id_pengguna"
            );
            $stmt->execute([':hash' => $tokenHash]);
            $idPengguna = $stmt->fetchColumn();
            if ($idPengguna === false) {
                $this->pdo->rollBack();
                return false;
            }

            $upd = $this->pdo->prepare("UPDATE pengguna SET password_hash = :ph WHERE id_pengguna = :id");
            $upd->execute([':ph' => $passwordHashBaru, ':id' => (int) $idPengguna]);

            $this->batalkanAktif((int) $idPengguna);
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
