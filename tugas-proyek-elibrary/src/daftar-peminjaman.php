<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Buku.php';
require_once __DIR__ . '/Peminjaman.php';

session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$database = new Database();
$pdo = $database->getConnection();

$keyword = trim((string) ($_GET['q'] ?? ''));
$daftarPeminjaman = Peminjaman::ambilLaporan($pdo, $keyword);

$totalBaris = count($daftarPeminjaman);
$totalAktif = 0;
$totalTerlambat = 0;
$totalDendaBelumLunas = 0.0;

foreach ($daftarPeminjaman as $item) {
    if ($item['status'] === 'dipinjam') {
        $totalAktif++;
    } elseif ($item['status'] === 'terlambat') {
        $totalTerlambat++;
    }

    if (($item['status_bayar'] ?? null) === 'belum_lunas') {
        $totalDendaBelumLunas += (float) ($item['jumlah_denda'] ?? 0);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Peminjaman &amp; Pencarian — E-Library Kampus Unhas</title>
    <style>
        :root {
            --bg-paper: #F7F4EE;
            --bg-surface: #FFFFFF;
            --bg-subtle: #F1ECE2;
            --ink: #191816;
            --ink-muted: #5C574E;
            --border: #E2DACB;
            --border-strong: #C9BFA9;
            --accent: #8B1E24;
            --accent-hover: #6E161B;
            --ok: #1E5A38;
            --ok-soft: #EDF7F1;
            --warn: #965710;
            --warn-soft: #FDF5E6;
            --danger: #9B1C1C;
            --danger-soft: #FEF2F2;
            --font-serif: Georgia, "Times New Roman", serif;
            --font-sans: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            --font-mono: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: var(--bg-paper);
            color: var(--ink);
            font-family: var(--font-sans);
            line-height: 1.5;
            min-height: 100vh;
        }
        .masthead {
            background: var(--bg-surface);
            border-bottom: 1px solid var(--border);
        }
        .masthead-inner {
            max-width: 1220px;
            margin: 0 auto;
            padding: 16px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }
        .brand {
            display: flex;
            align-items: baseline;
            gap: 12px;
        }
        .brand-mark {
            font-family: var(--font-serif);
            font-size: 20px;
            font-weight: 700;
            color: var(--ink);
        }
        .brand-sub {
            font-size: 12px;
            color: var(--ink-muted);
            font-family: var(--font-mono);
            padding-left: 12px;
            border-left: 1px solid var(--border-strong);
        }
        .nav { display: flex; gap: 6px; }
        .nav a {
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            color: var(--ink-muted);
            padding: 8px 14px;
            border-radius: 5px;
        }
        .nav a:hover { background: var(--bg-subtle); color: var(--ink); }
        .nav a.active { background: var(--accent); color: #FFFFFF; }
        .container {
            max-width: 1220px;
            margin: 0 auto;
            padding: 32px 24px 56px;
        }
        .page-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
            padding-bottom: 18px;
            border-bottom: 2px solid var(--ink);
            margin-bottom: 24px;
            flex-wrap: wrap;
        }
        .eyebrow {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--accent);
            margin-bottom: 4px;
        }
        h1 {
            font-family: var(--font-serif);
            font-size: 30px;
            font-weight: 700;
            line-height: 1.2;
        }
        .metrics {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            background: var(--bg-surface);
            border: 1px solid var(--border);
            border-radius: 6px;
            margin-bottom: 22px;
            overflow: hidden;
        }
        .metric {
            padding: 16px 20px;
            border-right: 1px solid var(--border);
        }
        .metric:last-child { border-right: none; }
        .metric-label {
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--ink-muted);
            margin-bottom: 4px;
        }
        .metric-value {
            font-family: var(--font-mono);
            font-size: 22px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }
        .metric-value.danger { color: var(--danger); }
        .search-bar {
            background: var(--bg-surface);
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 18px 20px;
            margin-bottom: 22px;
            display: flex;
            gap: 12px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        .search-field { flex: 1 1 320px; }
        .search-field label {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            margin-bottom: 6px;
            color: var(--ink);
        }
        .search-field input[type="text"] {
            width: 100%;
            padding: 10px 13px;
            border: 1px solid var(--border-strong);
            border-radius: 5px;
            font-size: 14px;
            font-family: var(--font-sans);
        }
        .search-field input[type="text"]:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(139, 30, 36, 0.12);
        }
        .btn {
            padding: 10px 18px;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            border: 1px solid;
        }
        .btn-primary {
            background: var(--accent);
            border-color: var(--accent);
            color: #FFFFFF;
        }
        .btn-primary:hover { background: var(--accent-hover); }
        .btn-ghost {
            background: transparent;
            border-color: var(--border-strong);
            color: var(--ink-muted);
        }
        .btn-ghost:hover { background: var(--bg-subtle); color: var(--ink); }
        .search-banner {
            padding: 11px 16px;
            background: var(--bg-subtle);
            border: 1px solid var(--border);
            border-radius: 5px;
            margin-bottom: 18px;
            font-size: 13.5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .search-banner code {
            font-family: var(--font-mono);
            background: var(--bg-surface);
            border: 1px solid var(--border-strong);
            padding: 2px 7px;
            border-radius: 4px;
            color: var(--accent);
        }
        .table-wrap {
            background: var(--bg-surface);
            border: 1px solid var(--border);
            border-radius: 6px;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.5px;
        }
        thead th {
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--ink-muted);
            background: #FAF8F4;
            padding: 12px 14px;
            border-bottom: 1px solid var(--border);
            white-space: nowrap;
        }
        tbody td {
            padding: 14px;
            border-bottom: 1px solid var(--bg-subtle);
            vertical-align: top;
        }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: #FCFAF6; }
        .mono {
            font-family: var(--font-mono);
            font-variant-numeric: tabular-nums;
            font-size: 12.5px;
        }
        .cell-title { font-weight: 600; color: var(--ink); }
        .cell-sub { font-size: 12px; color: var(--ink-muted); margin-top: 2px; }
        .null-val { font-style: italic; color: var(--ink-muted); font-size: 12.5px; }
        .badge {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }
        .badge-active { background: var(--warn-soft); color: var(--warn); border: 1px solid #EBD3A3; }
        .badge-returned { background: var(--ok-soft); color: var(--ok); border: 1px solid #B7E0C7; }
        .badge-overdue { background: var(--danger-soft); color: var(--danger); border: 1px solid #F3BDBD; }
        .badge-neutral { background: var(--bg-subtle); color: var(--ink-muted); }
        .btn-sm {
            padding: 6px 11px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 4px;
            border: 1px solid var(--accent);
            background: #FFFFFF;
            color: var(--accent);
            cursor: pointer;
            white-space: nowrap;
        }
        .btn-sm:hover { background: var(--accent); color: #FFFFFF; }
        .empty-state {
            padding: 46px 24px;
            text-align: center;
        }
        .empty-state h3 {
            font-family: var(--font-serif);
            font-size: 19px;
            margin-bottom: 6px;
        }
        .empty-state p {
            font-size: 13.5px;
            color: var(--ink-muted);
            max-width: 560px;
            margin: 0 auto;
        }
        .footer {
            margin-top: 34px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
            font-size: 12px;
            color: var(--ink-muted);
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }
        @media (max-width: 820px) {
            .metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
    </style>
</head>
<body>
    <header class="masthead">
        <div class="masthead-inner">
            <div class="brand">
                <span class="brand-mark">E-Library Kampus</span>
                <span class="brand-sub">db_elib_D121241001 · Teknik Informatika Unhas</span>
            </div>
            <nav class="nav" aria-label="Navigasi utama">
                <a href="pinjam.php">Peminjaman Baru</a>
                <a href="daftar-peminjaman.php" class="active">Daftar &amp; Pencarian</a>
                <a href="kembali.php">Pengembalian &amp; Denda</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="page-head">
            <div>
                <div class="eyebrow">Laporan Relasional · INNER JOIN &amp; LEFT JOIN</div>
                <h1>Daftar Peminjaman &amp; Pencarian Judul</h1>
            </div>
            <a href="pinjam.php" class="btn btn-primary">+ Pinjam Buku</a>
        </div>

        <section class="metrics" aria-label="Ringkasan statistik">
            <div class="metric">
                <div class="metric-label">Transaksi Ditampilkan</div>
                <div class="metric-value"><?= $totalBaris ?></div>
            </div>
            <div class="metric">
                <div class="metric-label">Sedang Dipinjam</div>
                <div class="metric-value"><?= $totalAktif ?></div>
            </div>
            <div class="metric">
                <div class="metric-label">Terlambat Kembali</div>
                <div class="metric-value <?= $totalTerlambat > 0 ? 'danger' : '' ?>"><?= $totalTerlambat ?></div>
            </div>
            <div class="metric">
                <div class="metric-label">Denda Belum Lunas</div>
                <div class="metric-value <?= $totalDendaBelumLunas > 0 ? 'danger' : '' ?>">
                    Rp<?= number_format($totalDendaBelumLunas, 0, ',', '.') ?>
                </div>
            </div>
        </section>

        <form method="GET" action="daftar-peminjaman.php" class="search-bar" role="search">
            <div class="search-field">
                <label for="q">Pencarian Judul Buku (Fitur NIM Ganjil — SQL <code>LIKE</code> Prepared Statement)</label>
                <input
                    type="text"
                    id="q"
                    name="q"
                    value="<?= e($keyword) ?>"
                    placeholder="Ketik sebagian judul buku, mis. PHP, Basis Data, atau Algoritma..."
                >
            </div>
            <button type="submit" class="btn btn-primary">Cari Judul</button>
            <?php if ($keyword !== ''): ?>
                <a href="daftar-peminjaman.php" class="btn btn-ghost">Reset</a>
            <?php endif; ?>
        </form>

        <?php if ($keyword !== ''): ?>
            <div class="search-banner">
                <span>
                    Filter pencarian literal <code><?= e($keyword) ?></code>
                    menemukan <strong><?= $totalBaris ?></strong> transaksi.
                </span>
                <span class="mono">PDO::ATTR_EMULATE_PREPARES = false</span>
            </div>
        <?php endif; ?>

        <section class="table-wrap" aria-label="Tabel daftar peminjaman">
            <?php if ($daftarPeminjaman === []): ?>
                <div class="empty-state">
                    <h3>Tidak Ada Transaksi yang Cocok</h3>
                    <p>
                        Kata kunci <strong><?= e($keyword) ?></strong> diproses sebagai teks literal oleh
                        <em>prepared statement</em> (<code>WHERE b.judul LIKE :judul</code>), sehingga tidak
                        memengaruhi struktur query SQL dan tidak membocorkan data apa pun.
                    </p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Mahasiswa</th>
                            <th>Buku</th>
                            <th>Penerbit (LEFT JOIN)</th>
                            <th>Periode</th>
                            <th>Status</th>
                            <th>Denda</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftarPeminjaman as $row): ?>
                            <?php
                            $idPinjam = (int) $row['id_peminjaman'];
                            $status = (string) $row['status'];
                            $penerbit = $row['nama_penerbit'] !== null ? (string) $row['nama_penerbit'] : null;
                            $jumlahDenda = $row['jumlah_denda'] !== null ? (float) $row['jumlah_denda'] : 0.0;
                            $statusBayar = $row['status_bayar'] !== null ? (string) $row['status_bayar'] : null;
                            ?>
                            <tr>
                                <td class="mono">#<?= $idPinjam ?></td>
                                <td>
                                    <div class="cell-title"><?= e((string) $row['nama_mhs']) ?></div>
                                    <div class="cell-sub mono"><?= e((string) $row['nim']) ?> · <?= e((string) $row['program_studi']) ?></div>
                                </td>
                                <td>
                                    <div class="cell-title"><?= e((string) $row['judul']) ?></div>
                                    <div class="cell-sub"><?= e((string) $row['penulis']) ?> · <span class="mono"><?= e((string) $row['isbn']) ?></span></div>
                                </td>
                                <td>
                                    <?php if ($penerbit !== null): ?>
                                        <?= e($penerbit) ?>
                                    <?php else: ?>
                                        <span class="null-val">Koleksi Internal (NULL)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="mono" style="white-space: nowrap;">
                                    <div>Pinjam: <?= e((string) $row['tanggal_pinjam']) ?></div>
                                    <div class="cell-sub">Tempo: <?= e((string) $row['tanggal_jatuh_tempo']) ?></div>
                                    <?php if ($row['tanggal_kembali'] !== null): ?>
                                        <div class="cell-sub">Kembali: <?= e((string) $row['tanggal_kembali']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= e(Peminjaman::kelasStatus($status)) ?>">
                                        <?= e(Peminjaman::labelStatus($status)) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($jumlahDenda > 0): ?>
                                        <div class="mono cell-title">Rp<?= number_format($jumlahDenda, 0, ',', '.') ?></div>
                                        <div class="cell-sub">
                                            <?= (int) $row['hari_terlambat'] ?> hr · <?= e(Peminjaman::labelStatusDenda($statusBayar)) ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="null-val">Rp0</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($status !== 'dikembalikan'): ?>
                                        <form method="POST" action="kembali.php">
                                            <input type="hidden" name="csrf_token" value="<?= e((string) $_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="id_peminjaman" value="<?= $idPinjam ?>">
                                            <button type="submit" class="btn-sm">Kembalikan</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="cell-sub">Selesai</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

        <footer class="footer">
            <span>Query: INNER JOIN mahasiswa &amp; buku · LEFT JOIN penerbit &amp; denda</span>
            <span>Seluruh keluaran disanitasi dengan htmlspecialchars (ENT_QUOTES, UTF-8)</span>
        </footer>
    </main>
</body>
</html>
