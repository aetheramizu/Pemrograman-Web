<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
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

$hasilKembali = null;
$csrfError = null;
$inputError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postToken = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals((string) $_SESSION['csrf_token'], $postToken)) {
        http_response_code(403);
        $csrfError = 'Kesalahan Keamanan (403): Token CSRF tidak cocok. Proses pengembalian dibatalkan.';
    } else {
        $rawId = $_POST['id_peminjaman'] ?? '';
        $idPeminjaman = filter_var($rawId, FILTER_VALIDATE_INT) !== false ? (int) $rawId : 0;

        if ($idPeminjaman <= 0) {
            $inputError = 'ID transaksi peminjaman tidak valid.';
        } else {
            $hasilKembali = Peminjaman::prosesPengembalian($pdo, $idPeminjaman);
            if ($hasilKembali['sukses']) {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            }
        }
    }
}

$daftarAktif = Peminjaman::ambilAktif($pdo);
$hariIni = new DateTimeImmutable('today');

$ringkasanStatusMatch = null;
if ($hasilKembali !== null && $hasilKembali['status_baru'] !== null) {
    $ringkasanStatusMatch = match ($hasilKembali['status_baru']) {
        'dikembalikan' => [
            'label' => 'Sudah Dikembalikan',
            'catatan' => $hasilKembali['hari_terlambat'] > 0
                ? 'Stok buku telah dipulihkan dan denda keterlambatan telah dicatat pada tabel denda.'
                : 'Buku kembali tepat waktu tanpa denda dan stok telah dipulihkan.',
        ],
        'dipinjam' => [
            'label' => 'Sedang Dipinjam',
            'catatan' => 'Transaksi masih aktif di tangan peminjam.',
        ],
        'terlambat' => [
            'label' => 'Terlambat Kembali',
            'catatan' => 'Melewati tanggal jatuh tempo dan memerlukan penyelesaian denda.',
        ],
        default => [
            'label' => 'Status Tidak Dikenal',
            'catatan' => 'Periksa data transaksi di basis data.',
        ],
    };
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengembalian &amp; Denda — E-Library Kampus Unhas</title>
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
            max-width: 1180px;
            margin: 0 auto;
            padding: 16px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }
        .brand { display: flex; align-items: baseline; gap: 12px; }
        .brand-mark { font-family: var(--font-serif); font-size: 20px; font-weight: 700; }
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
            max-width: 1180px;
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
        h1 { font-family: var(--font-serif); font-size: 30px; font-weight: 700; line-height: 1.2; }
        .alert {
            padding: 16px 20px;
            border-radius: 6px;
            margin-bottom: 22px;
            border: 1px solid;
            font-size: 14px;
        }
        .alert-title { font-weight: 700; margin-bottom: 4px; display: block; }
        .alert-success { background: var(--ok-soft); border-color: #B4DEC4; color: var(--ok); }
        .alert-error { background: var(--danger-soft); border-color: #F5C2C2; color: var(--danger); }
        .alert-csrf { background: #2C0B0E; border-color: #8B1E24; color: #FDE8E8; }
        .receipt-meta {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid rgba(30, 90, 56, 0.2);
            display: flex;
            gap: 18px;
            flex-wrap: wrap;
            font-size: 13px;
        }
        .panel {
            background: var(--bg-surface);
            border: 1px solid var(--border);
            border-radius: 6px;
            overflow: hidden;
        }
        .panel-head {
            padding: 18px 22px;
            border-bottom: 1px solid var(--border);
            background: #FAF8F4;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .panel-head h2 { font-family: var(--font-serif); font-size: 19px; }
        .panel-head span { font-size: 12.5px; font-family: var(--font-mono); color: var(--ink-muted); }
        table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        thead th {
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--ink-muted);
            padding: 12px 16px;
            border-bottom: 1px solid var(--border);
        }
        tbody td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--bg-subtle);
            vertical-align: middle;
        }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: #FCFAF6; }
        .mono { font-family: var(--font-mono); font-variant-numeric: tabular-nums; font-size: 12.5px; }
        .cell-title { font-weight: 600; }
        .cell-sub { font-size: 12px; color: var(--ink-muted); margin-top: 2px; }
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
        .btn-primary {
            padding: 8px 14px;
            background: var(--accent);
            color: #FFFFFF;
            border: 1px solid var(--accent);
            border-radius: 5px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }
        .btn-primary:hover { background: var(--accent-hover); }
        .empty {
            padding: 40px 24px;
            text-align: center;
            color: var(--ink-muted);
            font-size: 14px;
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
                <a href="daftar-peminjaman.php">Daftar &amp; Pencarian</a>
                <a href="kembali.php" class="active">Pengembalian &amp; Denda</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="page-head">
            <div>
                <div class="eyebrow">Pembaruan Status (UPDATE) · PHP 8 Match Expression</div>
                <h1>Pengembalian Buku &amp; Pencatatan Denda</h1>
            </div>
            <div class="mono" style="color: var(--ink-muted);">
                Tarif Keterlambatan: Rp<?= number_format(Peminjaman::DENDA_PER_HARI, 0, ',', '.') ?>/hari
            </div>
        </div>

        <?php if ($csrfError !== null): ?>
            <div class="alert alert-csrf" role="alert">
                <span class="alert-title">Proteksi CSRF Aktif — Akses Ditolak</span>
                <?= e($csrfError) ?>
            </div>
        <?php endif; ?>

        <?php if ($inputError !== null): ?>
            <div class="alert alert-error" role="alert">
                <span class="alert-title">Permintaan Tidak Valid</span>
                <?= e($inputError) ?>
            </div>
        <?php endif; ?>

        <?php if ($hasilKembali !== null): ?>
            <div class="alert <?= $hasilKembali['sukses'] ? 'alert-success' : 'alert-error' ?>" role="status">
                <span class="alert-title">
                    <?= $hasilKembali['sukses'] ? 'Pengembalian Berhasil Diproses' : 'Pengembalian Gagal' ?>
                </span>
                <div><?= e($hasilKembali['pesan']) ?></div>

                <?php if ($ringkasanStatusMatch !== null): ?>
                    <div class="receipt-meta">
                        <span>
                            Status Akhir (<code>match</code>):
                            <span class="badge <?= e(Peminjaman::kelasStatus((string) $hasilKembali['status_baru'])) ?>">
                                <?= e($ringkasanStatusMatch['label']) ?>
                            </span>
                        </span>
                        <span><?= e($ringkasanStatusMatch['catatan']) ?></span>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <section class="panel" aria-label="Daftar pinjaman aktif">
            <div class="panel-head">
                <h2>Peminjaman Aktif Menunggu Pengembalian</h2>
                <span><?= count($daftarAktif) ?> transaksi aktif</span>
            </div>

            <?php if ($daftarAktif === []): ?>
                <div class="empty">
                    Seluruh buku yang dipinjam telah dikembalikan.
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Mahasiswa</th>
                                <th>Judul Buku</th>
                                <th>Jatuh Tempo</th>
                                <th>Status (match)</th>
                                <th>Estimasi Denda</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daftarAktif as $row): ?>
                                <?php
                                $idPinjam = (int) $row['id_peminjaman'];
                                $status = (string) $row['status'];
                                $jatuhTempo = new DateTimeImmutable((string) $row['tanggal_jatuh_tempo']);
                                $estimasiHari = $hariIni > $jatuhTempo ? (int) $jatuhTempo->diff($hariIni)->days : 0;
                                $estimasiDenda = $estimasiHari * Peminjaman::DENDA_PER_HARI;
                                ?>
                                <tr>
                                    <td class="mono">#<?= $idPinjam ?></td>
                                    <td>
                                        <div class="cell-title"><?= e((string) $row['nama_mhs']) ?></div>
                                        <div class="cell-sub mono"><?= e((string) $row['nim']) ?></div>
                                    </td>
                                    <td>
                                        <div class="cell-title"><?= e((string) $row['judul']) ?></div>
                                        <div class="cell-sub">
                                            <?= e($row['nama_penerbit'] !== null ? (string) $row['nama_penerbit'] : 'Koleksi Internal') ?>
                                        </div>
                                    </td>
                                    <td class="mono"><?= e((string) $row['tanggal_jatuh_tempo']) ?></td>
                                    <td>
                                        <span class="badge <?= e(Peminjaman::kelasStatus($status)) ?>">
                                            <?= e(Peminjaman::labelStatus($status)) ?>
                                        </span>
                                    </td>
                                    <td class="mono">
                                        <?php if ($estimasiHari > 0): ?>
                                            <strong style="color: var(--danger);">
                                                Rp<?= number_format($estimasiDenda, 0, ',', '.') ?>
                                            </strong>
                                            <div class="cell-sub"><?= $estimasiHari ?> hari terlambat</div>
                                        <?php else: ?>
                                            Rp0 <span class="cell-sub">(tepat waktu)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" action="kembali.php">
                                            <input type="hidden" name="csrf_token" value="<?= e((string) $_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="id_peminjaman" value="<?= $idPinjam ?>">
                                            <button type="submit" class="btn-primary">Catat Pengembalian</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <footer class="footer">
            <span>Entitas Tambahan NIM (Digit 1): denda · Pencatatan otomatis saat melewati jatuh tempo</span>
            <span>UPDATE peminjaman &amp; stok dijalankan dalam satu transaksi ACID PDO</span>
        </footer>
    </main>
</body>
</html>
