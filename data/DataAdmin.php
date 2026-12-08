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
             VALUES (:nama, :email, :password_hash)
             ON DUPLICATE KEY UPDATE nama = :nama_baru, password_hash = :password_hash_baru'
        );
        $stmt->execute([
            'nama' => $nama,
            'email' => $email,
            'password_hash' => $passwordHash,
            'nama_baru' => $nama,
            'password_hash_baru' => $passwordHash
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

    public function resetBaruDiminta(int $adminId, int $jedaDetik): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM reset_password
             WHERE admin_id = :admin_id AND dibuat_pada > NOW() - INTERVAL :jeda SECOND'
        );
        $stmt->bindValue('admin_id', $adminId, PDO::PARAM_INT);
        $stmt->bindValue('jeda', $jedaDetik, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn() > 0;
    }

    public function simpanTokenReset(int $adminId, string $tokenHash, int $masaBerlakuDetik): void
    {
        $this->pdo->beginTransaction();

        try {
            $hapus = $this->pdo->prepare('DELETE FROM reset_password WHERE admin_id = :admin_id AND dipakai_pada IS NULL');
            $hapus->execute(['admin_id' => $adminId]);

            $stmt = $this->pdo->prepare(
                'INSERT INTO reset_password (admin_id, token_hash, kedaluwarsa_pada)
                 VALUES (:admin_id, :token_hash, NOW() + INTERVAL :masa SECOND)'
            );
            $stmt->bindValue('admin_id', $adminId, PDO::PARAM_INT);
            $stmt->bindValue('token_hash', $tokenHash);
            $stmt->bindValue('masa', $masaBerlakuDetik, PDO::PARAM_INT);
            $stmt->execute();

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function gantiPasswordDenganToken(string $tokenHash, string $passwordHashBaru): ?array
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                'SELECT r.id, a.id AS admin_id, a.email
                 FROM reset_password r JOIN admin a ON a.id = r.admin_id
                 WHERE r.token_hash = :token_hash AND r.dipakai_pada IS NULL AND r.kedaluwarsa_pada > NOW()
                 FOR UPDATE'
            );
            $stmt->execute(['token_hash' => $tokenHash]);
            $reset = $stmt->fetch();

            if ($reset === false) {
                $this->pdo->rollBack();
                return null;
            }

            $this->pdo->prepare('UPDATE admin SET password_hash = :password_hash WHERE id = :id')
                ->execute(['password_hash' => $passwordHashBaru, 'id' => $reset['admin_id']]);
            $this->pdo->prepare('UPDATE reset_password SET dipakai_pada = NOW() WHERE id = :id')
                ->execute(['id' => $reset['id']]);
            $this->pdo->prepare('DELETE FROM reset_password WHERE admin_id = :admin_id AND dipakai_pada IS NULL')
                ->execute(['admin_id' => $reset['admin_id']]);
            $this->pdo->prepare('DELETE FROM percobaan_login WHERE email = :email')
                ->execute(['email' => $reset['email']]);

            $this->pdo->commit();
            return ['id' => (int) $reset['admin_id'], 'email' => $reset['email']];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
