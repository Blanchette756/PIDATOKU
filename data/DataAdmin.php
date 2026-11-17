<?php
declare(strict_types=1);

final class DataAdmin
{
    public function __construct(private PDO $pdo)
    {
    }

    public function cariDariEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, nama, email, password_hash FROM admin WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $baris = $stmt->fetch();

        return $baris === false ? null : $baris;
    }

    public function simpan(string $nama, string $email, string $passwordHash): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO admin (nama, email, password_hash)
             VALUES (:nama, :email, :password_hash) AS baru
             ON DUPLICATE KEY UPDATE nama = baru.nama, password_hash = baru.password_hash'
        );
        $stmt->execute([
            'nama' => $nama,
            'email' => $email,
            'password_hash' => $passwordHash
        ]);
    }
}
