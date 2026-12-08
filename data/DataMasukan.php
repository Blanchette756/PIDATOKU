<?php
declare(strict_types=1);

final class DataMasukan
{
    public function __construct(private PDO $pdo)
    {
    }

    public function simpan(string $namaLengkap, string $email, string $kategori, string $detailPesan): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO masukan (nama_lengkap, email, kategori, detail_pesan)
             VALUES (:nama_lengkap, :email, :kategori, :detail_pesan)'
        );
        $stmt->execute([
            'nama_lengkap' => $namaLengkap,
            'email' => $email,
            'kategori' => $kategori,
            'detail_pesan' => $detailPesan
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function daftar(int $halaman, int $perHalaman, ?string $kategori = null): array
    {
        $syarat = $kategori !== null ? 'WHERE kategori = :kategori' : '';

        $stmtJumlah = $this->pdo->prepare("SELECT COUNT(*) FROM masukan {$syarat}");
        if ($kategori !== null) {
            $stmtJumlah->bindValue('kategori', $kategori);
        }
        $stmtJumlah->execute();
        $total = (int) $stmtJumlah->fetchColumn();

        $offset = ($halaman - 1) * $perHalaman;
        $stmt = $this->pdo->prepare(
            "SELECT id, nama_lengkap, email, kategori, detail_pesan, created_at
             FROM masukan {$syarat}
             ORDER BY created_at DESC, id DESC
             LIMIT :batas OFFSET :lewati"
        );
        if ($kategori !== null) {
            $stmt->bindValue('kategori', $kategori);
        }
        $stmt->bindValue('batas', $perHalaman, PDO::PARAM_INT);
        $stmt->bindValue('lewati', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => $stmt->fetchAll(),
            'total' => $total
        ];
    }
}
