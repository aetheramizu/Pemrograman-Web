<?php

declare(strict_types=1);

/**
 * Entitas Buku dengan enkapsulasi ketat (PHP 8 Constructor Property Promotion).
 */
class Buku
{
    public function __construct(
        private int $idBuku,
        private string $isbn,
        private string $judul,
        private string $penulis,
        private int $tahunTerbit,
        private int $stok,
        private ?int $idPenerbit = null,
        private ?string $namaPenerbit = null
    ) {
    }

    public function getIdBuku(): int
    {
        return $this->idBuku;
    }

    public function getIsbn(): string
    {
        return $this->isbn;
    }

    public function getJudul(): string
    {
        return $this->judul;
    }

    public function getPenulis(): string
    {
        return $this->penulis;
    }

    public function getTahunTerbit(): int
    {
        return $this->tahunTerbit;
    }

    public function getStok(): int
    {
        return $this->stok;
    }

    public function getIdPenerbit(): ?int
    {
        return $this->idPenerbit;
    }

    public function getNamaPenerbit(): string
    {
        return $this->namaPenerbit ?? 'Koleksi Internal (Tanpa Penerbit)';
    }

    public function tersedia(): bool
    {
        return $this->stok > 0;
    }

    /**
     * Mengambil seluruh katalog buku beserta nama penerbit (LEFT JOIN).
     *
     * @return list<Buku>
     */
    public static function ambilSemua(PDO $pdo): array
    {
        $sql = 'SELECT
                    b.id_buku,
                    b.isbn,
                    b.judul,
                    b.penulis,
                    b.tahun_terbit,
                    b.stok,
                    b.id_penerbit,
                    pb.nama_penerbit
                FROM buku AS b
                LEFT JOIN penerbit AS pb
                    ON b.id_penerbit = pb.id_penerbit
                ORDER BY b.judul ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute();

        $daftar = [];
        foreach ($stmt->fetchAll() as $row) {
            $daftar[] = self::dariArray($row);
        }

        return $daftar;
    }

    /**
     * Mencari buku berdasarkan judul menggunakan LIKE (prepared statement).
     *
     * @return list<Buku>
     */
    public static function cariByJudul(PDO $pdo, string $keyword): array
    {
        $sql = 'SELECT
                    b.id_buku,
                    b.isbn,
                    b.judul,
                    b.penulis,
                    b.tahun_terbit,
                    b.stok,
                    b.id_penerbit,
                    pb.nama_penerbit
                FROM buku AS b
                LEFT JOIN penerbit AS pb
                    ON b.id_penerbit = pb.id_penerbit
                WHERE b.judul LIKE :judul
                ORDER BY b.judul ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['judul' => '%' . $keyword . '%']);

        $daftar = [];
        foreach ($stmt->fetchAll() as $row) {
            $daftar[] = self::dariArray($row);
        }

        return $daftar;
    }

    public static function cariById(PDO $pdo, int $idBuku): ?self
    {
        $sql = 'SELECT
                    b.id_buku,
                    b.isbn,
                    b.judul,
                    b.penulis,
                    b.tahun_terbit,
                    b.stok,
                    b.id_penerbit,
                    pb.nama_penerbit
                FROM buku AS b
                LEFT JOIN penerbit AS pb
                    ON b.id_penerbit = pb.id_penerbit
                WHERE b.id_buku = :id_buku';

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id_buku' => $idBuku]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        return self::dariArray($row);
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function dariArray(array $row): self
    {
        return new self(
            idBuku: (int) $row['id_buku'],
            isbn: (string) $row['isbn'],
            judul: (string) $row['judul'],
            penulis: (string) $row['penulis'],
            tahunTerbit: (int) $row['tahun_terbit'],
            stok: (int) $row['stok'],
            idPenerbit: $row['id_penerbit'] !== null ? (int) $row['id_penerbit'] : null,
            namaPenerbit: $row['nama_penerbit'] !== null ? (string) $row['nama_penerbit'] : null
        );
    }
}
