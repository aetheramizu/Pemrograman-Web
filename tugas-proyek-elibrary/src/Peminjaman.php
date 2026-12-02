<?php

declare(strict_types=1);

/**
 * Entitas dan layanan transaksi Peminjaman + perhitungan Denda (entitas NIM digit 1).
 * Parameter NIM D121241001: batas pinjam aktif = (1 mod 3) + 2 = 3 buku.
 */
class Peminjaman
{
    public const BATAS_PINJAM_AKTIF = 3;
    public const DENDA_PER_HARI = 2000;

    public function __construct(
        private ?int $idPeminjaman,
        private string $nim,
        private int $idBuku,
        private string $tanggalPinjam,
        private string $tanggalJatuhTempo,
        private ?string $tanggalKembali = null,
        private string $status = 'dipinjam'
    ) {
    }

    public function getIdPeminjaman(): ?int
    {
        return $this->idPeminjaman;
    }

    public function getNim(): string
    {
        return $this->nim;
    }

    public function getIdBuku(): int
    {
        return $this->idBuku;
    }

    public function getTanggalPinjam(): string
    {
        return $this->tanggalPinjam;
    }

    public function getTanggalJatuhTempo(): string
    {
        return $this->tanggalJatuhTempo;
    }

    public function getTanggalKembali(): ?string
    {
        return $this->tanggalKembali;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    /**
     * Ekspresi match PHP 8 untuk label status peminjaman.
     */
    public static function labelStatus(string $status): string
    {
        return match ($status) {
            'dipinjam' => 'Sedang Dipinjam',
            'dikembalikan' => 'Sudah Dikembalikan',
            'terlambat' => 'Terlambat Kembali',
            default => 'Status Tidak Dikenal',
        };
    }

    /**
     * Ekspresi match PHP 8 untuk kelas badge CSS status peminjaman.
     */
    public static function kelasStatus(string $status): string
    {
        return match ($status) {
            'dipinjam' => 'badge-active',
            'dikembalikan' => 'badge-returned',
            'terlambat' => 'badge-overdue',
            default => 'badge-neutral',
        };
    }

    /**
     * Ekspresi match PHP 8 untuk label status pelunasan denda.
     */
    public static function labelStatusDenda(?string $statusBayar): string
    {
        return match ($statusBayar) {
            'lunas' => 'Lunas',
            'belum_lunas' => 'Belum Lunas',
            default => 'Tidak Ada Denda',
        };
    }

    /**
     * Mengambil daftar mahasiswa beserta jumlah pinjaman aktif saat ini.
     *
     * @return list<array<string, mixed>>
     */
    public static function ambilDaftarMahasiswa(PDO $pdo): array
    {
        $sql = "SELECT
                    m.nim,
                    m.nama_mhs,
                    m.program_studi,
                    COUNT(CASE WHEN p.status IN ('dipinjam', 'terlambat') THEN 1 END) AS pinjam_aktif
                FROM mahasiswa AS m
                LEFT JOIN peminjaman AS p
                    ON m.nim = p.nim
                GROUP BY m.nim, m.nama_mhs, m.program_studi
                ORDER BY m.nim ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public static function hitungPinjamAktif(PDO $pdo, string $nim): int
    {
        $sql = "SELECT COUNT(*) AS total
                FROM peminjaman
                WHERE nim = :nim
                  AND status IN ('dipinjam', 'terlambat')";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['nim' => $nim]);
        $row = $stmt->fetch();

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Memproses transaksi peminjaman baru secara atomik (ACID).
     *
     * @return array{sukses: bool, pesan: string, id_peminjaman: ?int}
     */
    public function simpanTransaksi(PDO $pdo): array
    {
        try {
            $pdo->beginTransaction();

            $stmtMhs = $pdo->prepare('SELECT nim, nama_mhs FROM mahasiswa WHERE nim = :nim');
            $stmtMhs->execute(['nim' => $this->nim]);
            $mahasiswa = $stmtMhs->fetch();

            if ($mahasiswa === false) {
                $pdo->rollBack();

                return [
                    'sukses' => false,
                    'pesan' => 'Mahasiswa dengan NIM tersebut tidak terdaftar di sistem.',
                    'id_peminjaman' => null,
                ];
            }

            $aktif = self::hitungPinjamAktif($pdo, $this->nim);
            if ($aktif >= self::BATAS_PINJAM_AKTIF) {
                $pdo->rollBack();

                return [
                    'sukses' => false,
                    'pesan' => sprintf(
                        'Peminjaman ditolak: %s (%s) sudah meminjam %d dari maksimal %d buku aktif.',
                        (string) $mahasiswa['nama_mhs'],
                        $this->nim,
                        $aktif,
                        self::BATAS_PINJAM_AKTIF
                    ),
                    'id_peminjaman' => null,
                ];
            }

            $stmtBuku = $pdo->prepare('SELECT id_buku, judul, stok FROM buku WHERE id_buku = :id_buku FOR UPDATE');
            $stmtBuku->execute(['id_buku' => $this->idBuku]);
            $buku = $stmtBuku->fetch();

            if ($buku === false) {
                $pdo->rollBack();

                return [
                    'sukses' => false,
                    'pesan' => 'Buku yang dipilih tidak ditemukan dalam katalog.',
                    'id_peminjaman' => null,
                ];
            }

            if ((int) $buku['stok'] < 1) {
                $pdo->rollBack();

                return [
                    'sukses' => false,
                    'pesan' => 'Stok buku "' . (string) $buku['judul'] . '" sedang habis.',
                    'id_peminjaman' => null,
                ];
            }

            $stmtInsert = $pdo->prepare(
                'INSERT INTO peminjaman (nim, id_buku, tanggal_pinjam, tanggal_jatuh_tempo, status)
                 VALUES (:nim, :id_buku, :tanggal_pinjam, :tanggal_jatuh_tempo, :status)'
            );
            $stmtInsert->execute([
                'nim' => $this->nim,
                'id_buku' => $this->idBuku,
                'tanggal_pinjam' => $this->tanggalPinjam,
                'tanggal_jatuh_tempo' => $this->tanggalJatuhTempo,
                'status' => $this->status,
            ]);

            $idBaru = (int) $pdo->lastInsertId();
            $this->idPeminjaman = $idBaru;

            $stmtStok = $pdo->prepare('UPDATE buku SET stok = stok - 1 WHERE id_buku = :id_buku');
            $stmtStok->execute(['id_buku' => $this->idBuku]);

            $pdo->commit();

            return [
                'sukses' => true,
                'pesan' => sprintf(
                    'Peminjaman #%d berhasil dicatat untuk %s — "%s" (jatuh tempo %s).',
                    $idBaru,
                    (string) $mahasiswa['nama_mhs'],
                    (string) $buku['judul'],
                    $this->tanggalJatuhTempo
                ),
                'id_peminjaman' => $idBaru,
            ];
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('E-Library Peminjaman Error: ' . $e->getMessage());

            return [
                'sukses' => false,
                'pesan' => 'Terjadi kesalahan saat menyimpan transaksi peminjaman.',
                'id_peminjaman' => null,
            ];
        }
    }

    /**
     * Laporan peminjaman memakai INNER JOIN (mahasiswa, buku) dan LEFT JOIN (penerbit, denda),
     * dengan pencarian judul buku menggunakan LIKE (parameter NIM ganjil).
     *
     * @return list<array<string, mixed>>
     */
    public static function ambilLaporan(PDO $pdo, string $keywordJudul = ''): array
    {
        $sql = 'SELECT
                    p.id_peminjaman,
                    m.nim,
                    m.nama_mhs,
                    m.program_studi,
                    b.id_buku,
                    b.isbn,
                    b.judul,
                    b.penulis,
                    pb.nama_penerbit,
                    p.tanggal_pinjam,
                    p.tanggal_jatuh_tempo,
                    p.tanggal_kembali,
                    p.status,
                    d.hari_terlambat,
                    d.jumlah_denda,
                    d.status_bayar
                FROM peminjaman AS p
                INNER JOIN mahasiswa AS m
                    ON p.nim = m.nim
                INNER JOIN buku AS b
                    ON p.id_buku = b.id_buku
                LEFT JOIN penerbit AS pb
                    ON b.id_penerbit = pb.id_penerbit
                LEFT JOIN denda AS d
                    ON p.id_peminjaman = d.id_peminjaman';

        $params = [];
        if ($keywordJudul !== '') {
            $sql .= ' WHERE b.judul LIKE :judul';
            $params['judul'] = '%' . $keywordJudul . '%';
        }

        $sql .= ' ORDER BY p.id_peminjaman DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Mengambil transaksi yang masih aktif (dipinjam atau terlambat) untuk halaman pengembalian.
     *
     * @return list<array<string, mixed>>
     */
    public static function ambilAktif(PDO $pdo): array
    {
        $sql = "SELECT
                    p.id_peminjaman,
                    m.nim,
                    m.nama_mhs,
                    b.judul,
                    pb.nama_penerbit,
                    p.tanggal_pinjam,
                    p.tanggal_jatuh_tempo,
                    p.status,
                    d.jumlah_denda,
                    d.status_bayar
                FROM peminjaman AS p
                INNER JOIN mahasiswa AS m
                    ON p.nim = m.nim
                INNER JOIN buku AS b
                    ON p.id_buku = b.id_buku
                LEFT JOIN penerbit AS pb
                    ON b.id_penerbit = pb.id_penerbit
                LEFT JOIN denda AS d
                    ON p.id_peminjaman = d.id_peminjaman
                WHERE p.status IN ('dipinjam', 'terlambat')
                ORDER BY p.tanggal_jatuh_tempo ASC, p.id_peminjaman ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Memproses pengembalian buku (UPDATE status menjadi dikembalikan),
     * menambah stok buku kembali, dan mencatat/memperbarui denda bila terlambat.
     *
     * @return array{
     *     sukses: bool,
     *     pesan: string,
     *     status_baru: ?string,
     *     hari_terlambat: int,
     *     jumlah_denda: float,
     *     judul: string,
     *     nama_mhs: string
     * }
     */
    public static function prosesPengembalian(PDO $pdo, int $idPeminjaman): array
    {
        try {
            $pdo->beginTransaction();

            $sql = 'SELECT
                        p.id_peminjaman,
                        p.id_buku,
                        p.tanggal_jatuh_tempo,
                        p.status,
                        b.judul,
                        m.nama_mhs
                    FROM peminjaman AS p
                    INNER JOIN buku AS b
                        ON p.id_buku = b.id_buku
                    INNER JOIN mahasiswa AS m
                        ON p.nim = m.nim
                    WHERE p.id_peminjaman = :id_peminjaman
                    FOR UPDATE';

            $stmt = $pdo->prepare($sql);
            $stmt->execute(['id_peminjaman' => $idPeminjaman]);
            $row = $stmt->fetch();

            if ($row === false) {
                $pdo->rollBack();

                return [
                    'sukses' => false,
                    'pesan' => 'Transaksi peminjaman tidak ditemukan.',
                    'status_baru' => null,
                    'hari_terlambat' => 0,
                    'jumlah_denda' => 0.0,
                    'judul' => '',
                    'nama_mhs' => '',
                ];
            }

            if ($row['status'] === 'dikembalikan') {
                $pdo->rollBack();

                return [
                    'sukses' => false,
                    'pesan' => 'Buku pada transaksi #' . $idPeminjaman . ' sudah dikembalikan sebelumnya.',
                    'status_baru' => 'dikembalikan',
                    'hari_terlambat' => 0,
                    'jumlah_denda' => 0.0,
                    'judul' => (string) $row['judul'],
                    'nama_mhs' => (string) $row['nama_mhs'],
                ];
            }

            $hariIni = new DateTimeImmutable('today');
            $jatuhTempo = new DateTimeImmutable((string) $row['tanggal_jatuh_tempo']);
            $hariTerlambat = 0;

            if ($hariIni > $jatuhTempo) {
                $hariTerlambat = (int) $jatuhTempo->diff($hariIni)->days;
            }

            $jumlahDenda = (float) ($hariTerlambat * self::DENDA_PER_HARI);

            $stmtUpdate = $pdo->prepare(
                "UPDATE peminjaman
                 SET status = 'dikembalikan',
                     tanggal_kembali = :tanggal_kembali
                 WHERE id_peminjaman = :id_peminjaman"
            );
            $stmtUpdate->execute([
                'tanggal_kembali' => $hariIni->format('Y-m-d'),
                'id_peminjaman' => $idPeminjaman,
            ]);

            $stmtStok = $pdo->prepare('UPDATE buku SET stok = stok + 1 WHERE id_buku = :id_buku');
            $stmtStok->execute(['id_buku' => (int) $row['id_buku']]);

            if ($hariTerlambat > 0) {
                $stmtCekDenda = $pdo->prepare(
                    'SELECT id_denda FROM denda WHERE id_peminjaman = :id_peminjaman'
                );
                $stmtCekDenda->execute(['id_peminjaman' => $idPeminjaman]);
                $dendaAda = $stmtCekDenda->fetch();

                if ($dendaAda !== false) {
                    $stmtUpdDenda = $pdo->prepare(
                        'UPDATE denda
                         SET hari_terlambat = :hari,
                             jumlah_denda = :jumlah
                         WHERE id_peminjaman = :id_peminjaman'
                    );
                    $stmtUpdDenda->execute([
                        'hari' => $hariTerlambat,
                        'jumlah' => $jumlahDenda,
                        'id_peminjaman' => $idPeminjaman,
                    ]);
                } else {
                    $stmtInsDenda = $pdo->prepare(
                        "INSERT INTO denda (id_peminjaman, hari_terlambat, jumlah_denda, status_bayar)
                         VALUES (:id_peminjaman, :hari, :jumlah, 'belum_lunas')"
                    );
                    $stmtInsDenda->execute([
                        'id_peminjaman' => $idPeminjaman,
                        'hari' => $hariTerlambat,
                        'jumlah' => $jumlahDenda,
                    ]);
                }
            }

            $pdo->commit();

            $pesan = sprintf(
                'Pengembalian transaksi #%d ("%s" oleh %s) berhasil dicatat.',
                $idPeminjaman,
                (string) $row['judul'],
                (string) $row['nama_mhs']
            );

            if ($hariTerlambat > 0) {
                $pesan .= sprintf(
                    ' Terlambat %d hari dengan denda Rp%s (belum lunas).',
                    $hariTerlambat,
                    number_format($jumlahDenda, 0, ',', '.')
                );
            }

            return [
                'sukses' => true,
                'pesan' => $pesan,
                'status_baru' => 'dikembalikan',
                'hari_terlambat' => $hariTerlambat,
                'jumlah_denda' => $jumlahDenda,
                'judul' => (string) $row['judul'],
                'nama_mhs' => (string) $row['nama_mhs'],
            ];
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('E-Library Pengembalian Error: ' . $e->getMessage());

            return [
                'sukses' => false,
                'pesan' => 'Terjadi kesalahan saat memproses pengembalian buku.',
                'status_baru' => null,
                'hari_terlambat' => 0,
                'jumlah_denda' => 0.0,
                'judul' => '',
                'nama_mhs' => '',
            ];
        }
    }
}
