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

$errors = [];
$csrfError = null;
$successMessage = null;

$selectedNim = '';
$selectedBuku = 0;
$hariIni = new DateTimeImmutable('today');
$defaultJatuhTempo = $hariIni->modify('+7 days')->format('Y-m-d');
$selectedJatuhTempo = $defaultJatuhTempo;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postToken = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals((string) $_SESSION['csrf_token'], $postToken)) {
        http_response_code(403);
        $csrfError = 'Kesalahan Keamanan (403): Token CSRF tidak cocok atau tidak valid. '
            . 'Permintaan peminjaman ditolak untuk melindungi sesi pengguna.';
    } else {
        $selectedNim = strtoupper(trim((string) ($_POST['nim'] ?? '')));
        $rawBuku = $_POST['id_buku'] ?? '';
        $selectedBuku = filter_var($rawBuku, FILTER_VALIDATE_INT) !== false ? (int) $rawBuku : 0;
        $selectedJatuhTempo = trim((string) ($_POST['tanggal_jatuh_tempo'] ?? ''));

        if (!preg_match('/^[A-Z0-9]{8,15}$/', $selectedNim)) {
            $errors[] = 'Format NIM tidak valid. Gunakan 8 sampai 15 karakter alfanumerik (contoh: D121241001).';
        }

        if ($selectedBuku <= 0) {
            $errors[] = 'Silakan pilih buku yang valid dari katalog perpustakaan.';
        }

        $parsedTempo = DateTimeImmutable::createFromFormat('Y-m-d', $selectedJatuhTempo);
        $validTanggal = $parsedTempo !== false && $parsedTempo->format('Y-m-d') === $selectedJatuhTempo;
        if (!$validTanggal) {
            $errors[] = 'Format tanggal jatuh tempo tidak valid.';
        } elseif ($parsedTempo < $hariIni) {
            $errors[] = 'Tanggal jatuh tempo tidak boleh lebih awal dari hari ini.';
        } elseif ($parsedTempo > $hariIni->modify('+30 days')) {
            $errors[] = 'Durasi peminjaman maksimal adalah 30 hari dari tanggal peminjaman.';
        }

        if ($errors === []) {
            $transaksi = new Peminjaman(
                idPeminjaman: null,
                nim: $selectedNim,
                idBuku: $selectedBuku,
                tanggalPinjam: $hariIni->format('Y-m-d'),
                tanggalJatuhTempo: $selectedJatuhTempo,
                tanggalKembali: null,
                status: 'dipinjam'
            );

            $hasil = $transaksi->simpanTransaksi($pdo);
            if ($hasil['sukses']) {
                $successMessage = $hasil['pesan'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $selectedBuku = 0;
                $selectedJatuhTempo = $defaultJatuhTempo;
            } else {
                $errors[] = $hasil['pesan'];
            }
        }
    }
}

$daftarMahasiswa = Peminjaman::ambilDaftarMahasiswa($pdo);
$daftarBuku = Buku::ambilSemua($pdo);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Peminjaman Buku — E-Library Kampus Unhas</title>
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
            --accent-soft: #FBF1F1;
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
            line-height: 1.55;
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
            letter-spacing: -0.01em;
        }
        .brand-sub {
            font-size: 12px;
            color: var(--ink-muted);
            font-family: var(--font-mono);
            padding-left: 12px;
            border-left: 1px solid var(--border-strong);
        }
        .nav {
            display: flex;
            gap: 6px;
        }
        .nav a {
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            color: var(--ink-muted);
            padding: 8px 14px;
            border-radius: 5px;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .nav a:hover {
            background: var(--bg-subtle);
            color: var(--ink);
        }
        .nav a.active {
            background: var(--accent);
            color: #FFFFFF;
        }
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
            margin-bottom: 28px;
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
            letter-spacing: -0.015em;
            line-height: 1.2;
        }
        .param-pill {
            font-family: var(--font-mono);
            font-size: 12px;
            color: var(--ink-muted);
            background: var(--bg-surface);
            border: 1px solid var(--border);
            padding: 7px 12px;
            border-radius: 5px;
        }
        .param-pill strong { color: var(--ink); }
        .alert {
            padding: 14px 18px;
            border-radius: 6px;
            margin-bottom: 22px;
            border: 1px solid;
            font-size: 14px;
        }
        .alert-title {
            font-weight: 700;
            margin-bottom: 4px;
            display: block;
        }
        .alert-success {
            background: var(--ok-soft);
            border-color: #B4DEC4;
            color: var(--ok);
        }
        .alert-error {
            background: var(--danger-soft);
            border-color: #F5C2C2;
            color: var(--danger);
        }
        .alert-csrf {
            background: #2C0B0E;
            border-color: #8B1E24;
            color: #FDE8E8;
        }
        .alert ul { margin-left: 18px; margin-top: 4px; }
        .grid {
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
            gap: 28px;
            align-items: start;
        }
        .panel {
            background: var(--bg-surface);
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 26px;
        }
        .panel-title {
            font-family: var(--font-serif);
            font-size: 19px;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .panel-desc {
            font-size: 13.5px;
            color: var(--ink-muted);
            margin-bottom: 20px;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--bg-subtle);
        }
        .field { margin-bottom: 18px; }
        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--ink);
            margin-bottom: 6px;
        }
        select, input[type="date"] {
            width: 100%;
            padding: 10px 12px;
            font-family: var(--font-sans);
            font-size: 14px;
            color: var(--ink);
            background: #FFFFFF;
            border: 1px solid var(--border-strong);
            border-radius: 5px;
        }
        select:focus, input[type="date"]:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(139, 30, 36, 0.12);
        }
        .hint {
            font-size: 12px;
            color: var(--ink-muted);
            margin-top: 5px;
        }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            padding: 11px 18px;
            background: var(--accent);
            color: #FFFFFF;
            border: 1px solid var(--accent);
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .btn-primary:hover { background: var(--accent-hover); }
        .security-note {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid var(--bg-subtle);
            font-size: 12px;
            color: var(--ink-muted);
            display: flex;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            font-family: var(--font-mono);
        }
        .quota-list { list-style: none; }
        .quota-item {
            padding: 12px 0;
            border-bottom: 1px solid var(--bg-subtle);
        }
        .quota-item:last-child { border-bottom: none; padding-bottom: 0; }
        .quota-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 10px;
            margin-bottom: 6px;
        }
        .quota-name { font-size: 14px; font-weight: 600; }
        .quota-nim {
            font-family: var(--font-mono);
            font-size: 12px;
            color: var(--ink-muted);
            margin-left: 6px;
        }
        .quota-count {
            font-family: var(--font-mono);
            font-size: 12.5px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }
        .quota-count.full { color: var(--danger); }
        .quota-count.ok { color: var(--ok); }
        .bar-track {
            height: 6px;
            background: var(--bg-subtle);
            border-radius: 3px;
            overflow: hidden;
        }
        .bar-fill { height: 100%; background: var(--ok); border-radius: 3px; }
        .bar-fill.warn { background: var(--warn); }
        .bar-fill.full { background: var(--danger); }
        .footer {
            margin-top: 38px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
            font-size: 12px;
            color: var(--ink-muted);
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }
        @media (max-width: 860px) {
            .grid { grid-template-columns: 1fr; }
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
                <a href="pinjam.php" class="active">Peminjaman Baru</a>
                <a href="daftar-peminjaman.php">Daftar &amp; Pencarian</a>
                <a href="kembali.php">Pengembalian &amp; Denda</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="page-head">
            <div>
                <div class="eyebrow">Sirkulasi Perpustakaan · Formulir Aman</div>
                <h1>Catat Peminjaman Buku</h1>
            </div>
            <div class="param-pill">
                Batas Aktif: <strong><?= Peminjaman::BATAS_PINJAM_AKTIF ?> Buku</strong> · Denda: <strong>Rp<?= number_format(Peminjaman::DENDA_PER_HARI, 0, ',', '.') ?>/hari</strong>
            </div>
        </div>

        <?php if ($csrfError !== null): ?>
            <div class="alert alert-csrf" role="alert">
                <span class="alert-title">Proteksi CSRF Aktif — Akses Ditolak</span>
                <?= e($csrfError) ?>
            </div>
        <?php endif; ?>

        <?php if ($successMessage !== null): ?>
            <div class="alert alert-success" role="status">
                <span class="alert-title">Transaksi Berhasil Disimpan</span>
                <?= e($successMessage) ?>
            </div>
        <?php endif; ?>

        <?php if ($errors !== []): ?>
            <div class="alert alert-error" role="alert">
                <span class="alert-title">Peminjaman Tidak Dapat Diproses</span>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="grid">
            <section class="panel" aria-labelledby="form-heading">
                <h2 class="panel-title" id="form-heading">Formulir Transaksi Peminjaman</h2>
                <p class="panel-desc">
                    Setiap permintaan diverifikasi menggunakan token CSRF, validasi tipe ketat,
                    transaksi ACID PDO, serta pemeriksaan kuota maksimal <?= Peminjaman::BATAS_PINJAM_AKTIF ?> buku aktif.
                </p>

                <form method="POST" action="pinjam.php" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e((string) $_SESSION['csrf_token']) ?>">

                    <div class="field">
                        <label for="nim">Mahasiswa Peminjam</label>
                        <select id="nim" name="nim" required>
                            <option value="">— Pilih mahasiswa terdaftar —</option>
                            <?php foreach ($daftarMahasiswa as $mhs): ?>
                                <?php
                                $nimOpt = (string) $mhs['nim'];
                                $aktifOpt = (int) $mhs['pinjam_aktif'];
                                $labelMhs = sprintf(
                                    '%s — %s (%d/%d aktif)',
                                    $nimOpt,
                                    (string) $mhs['nama_mhs'],
                                    $aktifOpt,
                                    Peminjaman::BATAS_PINJAM_AKTIF
                                );
                                ?>
                                <option value="<?= e($nimOpt) ?>" <?= $selectedNim === $nimOpt ? 'selected' : '' ?>>
                                    <?= e($labelMhs) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="hint">Mahasiswa yang sudah memiliki 3 buku aktif akan ditolak secara otomatis oleh server.</div>
                    </div>

                    <div class="field">
                        <label for="id_buku">Judul Buku</label>
                        <select id="id_buku" name="id_buku" required>
                            <option value="">— Pilih buku dari katalog —</option>
                            <?php foreach ($daftarBuku as $buku): ?>
                                <?php
                                $labelBuku = sprintf(
                                    '%s — %s [Stok: %d · %s]',
                                    $buku->getJudul(),
                                    $buku->getPenulis(),
                                    $buku->getStok(),
                                    $buku->getNamaPenerbit()
                                );
                                ?>
                                <option value="<?= $buku->getIdBuku() ?>" <?= $selectedBuku === $buku->getIdBuku() ? 'selected' : '' ?>>
                                    <?= e($labelBuku) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="hint">Stok buku berkurang secara atomik setelah transaksi berhasil disimpan.</div>
                    </div>

                    <div class="field">
                        <label for="tanggal_jatuh_tempo">Tanggal Jatuh Tempo Pengembalian</label>
                        <input
                            type="date"
                            id="tanggal_jatuh_tempo"
                            name="tanggal_jatuh_tempo"
                            value="<?= e($selectedJatuhTempo) ?>"
                            min="<?= e($hariIni->format('Y-m-d')) ?>"
                            max="<?= e($hariIni->modify('+30 days')->format('Y-m-d')) ?>"
                            required
                        >
                        <div class="hint">Keterlambatan melewati jatuh tempo dikenakan denda Rp<?= number_format(Peminjaman::DENDA_PER_HARI, 0, ',', '.') ?> per hari.</div>
                    </div>

                    <button type="submit" class="btn-primary">Proses Peminjaman Buku</button>
                </form>

                <div class="security-note">
                    <span>Proteksi: CSRF + Prepared Statements</span>
                    <span>Akun DB: elib_1001</span>
                </div>
            </section>

            <aside class="panel" aria-labelledby="quota-heading">
                <h2 class="panel-title" id="quota-heading">Status Kuota Peminjaman Anggota</h2>
                <p class="panel-desc">
                    Ringkasan buku berstatus <em>dipinjam</em> atau <em>terlambat</em> per mahasiswa
                    terhadap batas maksimum <?= Peminjaman::BATAS_PINJAM_AKTIF ?> buku.
                </p>

                <ul class="quota-list">
                    <?php foreach ($daftarMahasiswa as $mhs): ?>
                        <?php
                        $aktif = (int) $mhs['pinjam_aktif'];
                        $persen = min(100, (int) round(($aktif / Peminjaman::BATAS_PINJAM_AKTIF) * 100));
                        $kelasBar = match (true) {
                            $aktif >= Peminjaman::BATAS_PINJAM_AKTIF => 'full',
                            $aktif === Peminjaman::BATAS_PINJAM_AKTIF - 1 => 'warn',
                            default => '',
                        };
                        ?>
                        <li class="quota-item">
                            <div class="quota-row">
                                <div>
                                    <span class="quota-name"><?= e((string) $mhs['nama_mhs']) ?></span>
                                    <span class="quota-nim"><?= e((string) $mhs['nim']) ?></span>
                                </div>
                                <span class="quota-count <?= $aktif >= Peminjaman::BATAS_PINJAM_AKTIF ? 'full' : 'ok' ?>">
                                    <?= $aktif ?> / <?= Peminjaman::BATAS_PINJAM_AKTIF ?>
                                </span>
                            </div>
                            <div class="bar-track">
                                <div class="bar-fill <?= e($kelasBar) ?>" style="width: <?= $persen ?>%;"></div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </aside>
        </div>

        <footer class="footer">
            <span>Mohamad Alief Nauval Mohi (D121241001) · Tugas Proyek Modul 5–7 Pemrograman Web</span>
            <span>PHP <?= e(PHP_VERSION) ?> · PDO Native Prepared Statements · PSR-12</span>
        </footer>
    </main>
</body>
</html>
