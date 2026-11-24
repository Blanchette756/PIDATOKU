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

    public function sisaBlokirLogin(string $alamatIp, string $email, int $batasGagal, int $jendelaDetik): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) AS jumlah,
                    TIMESTAMPDIFF(SECOND, NOW(), MIN(dicoba_pada) + INTERVAL :jendela_sisa SECOND) AS sisa_detik
             FROM percobaan_login
             WHERE (alamat_ip = :alamat_ip OR email = :email)
               AND dicoba_pada > NOW() - INTERVAL :jendela SECOND'
        );
        $stmt->bindValue('jendela_sisa', $jendelaDetik, PDO::PARAM_INT);
        $stmt->bindValue('alamat_ip', $alamatIp);
        $stmt->bindValue('email', $email);
        $stmt->bindValue('jendela', $jendelaDetik, PDO::PARAM_INT);
        $stmt->execute();
        $hasil = $stmt->fetch();

        if ((int) $hasil['jumlah'] < $batasGagal) {
            return 0;
        }

        return max(1, (int) $hasil['sisa_detik']);
    }

    public function catatLoginGagal(string $alamatIp, string $email): void
    {
        $this->pdo->prepare('DELETE FROM percobaan_login WHERE dicoba_pada < NOW() - INTERVAL 1 DAY')->execute();

        $stmt = $this->pdo->prepare('INSERT INTO percobaan_login (alamat_ip, email) VALUES (:alamat_ip, :email)');
        $stmt->execute(['alamat_ip' => $alamatIp, 'email' => $email]);
    }

    public function hapusLoginGagal(string $alamatIp, string $email): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM percobaan_login WHERE alamat_ip = :alamat_ip OR email = :email');
        $stmt->execute(['alamat_ip' => $alamatIp, 'email' => $email]);
    }
}
