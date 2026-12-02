-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 02, 2026 at 12:27 PM
-- Server version: 10.11.14-MariaDB-0ubuntu0.24.04.1
-- PHP Version: 8.3.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_elib_D121241001`
--

-- --------------------------------------------------------

--
-- Table structure for table `buku`
--

CREATE TABLE `buku` (
  `id_buku` int(10) UNSIGNED NOT NULL,
  `isbn` varchar(20) NOT NULL,
  `judul` varchar(180) NOT NULL,
  `penulis` varchar(120) NOT NULL,
  `tahun_terbit` smallint(5) UNSIGNED NOT NULL,
  `stok` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `id_penerbit` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `buku`
--

INSERT INTO `buku` (`id_buku`, `isbn`, `judul`, `penulis`, `tahun_terbit`, `stok`, `id_penerbit`) VALUES
(1, '978-602-6232-01-4', 'PHP Modern dan Arsitektur Web', 'Budi Raharjo', 2024, 5, 1),
(2, '978-602-6232-02-1', 'Sistem Basis Data Relasional', 'Fathansyah', 2023, 4, 1),
(3, '978-602-2918-03-5', 'Algoritma dan Struktur Data', 'Rinaldi Munir', 2023, 3, 2),
(4, '978-602-0451-04-6', 'Keamanan Aplikasi Web Modern', 'Onno W. Purbo', 2024, 4, 3),
(5, '978-602-0451-05-3', 'Pemrograman SQL dan Optimasi Query', 'Abdul Kadir', 2024, 3, 3),
(6, '978-602-4345-06-8', 'Jaringan Komputer dan Protokol TCP/IP', 'Andrew S. Tanenbaum', 2022, 4, 4),
(7, '978-602-4345-07-5', 'Rekayasa Perangkat Lunak Terstruktur', 'Roger S. Pressman', 2022, 2, 4),
(8, '978-602-5584-08-2', 'Sistem Operasi dan Manajemen Memori', 'Abraham Silberschatz', 2023, 3, 5),
(9, '978-602-5584-09-9', 'Desain Antarmuka Web Responsif', 'Andi Pratama', 2025, 5, 5),
(10, '978-602-2918-10-3', 'Matematika Diskrit untuk Informatika', 'Rinaldi Munir', 2021, 4, 2),
(11, '978-602-0000-11-0', 'Modul Praktikum Pemrograman Web Internal', 'Tim Pengajar Informatika Unhas', 2026, 6, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `denda`
--

CREATE TABLE `denda` (
  `id_denda` int(10) UNSIGNED NOT NULL,
  `id_peminjaman` int(10) UNSIGNED NOT NULL,
  `hari_terlambat` int(10) UNSIGNED NOT NULL,
  `jumlah_denda` decimal(10,2) NOT NULL,
  `status_bayar` enum('belum_lunas','lunas') NOT NULL DEFAULT 'belum_lunas',
  `tanggal_bayar` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `denda`
--

INSERT INTO `denda` (`id_denda`, `id_peminjaman`, `hari_terlambat`, `jumlah_denda`, `status_bayar`, `tanggal_bayar`) VALUES
(1, 1, 3, 6000.00, 'lunas', '2026-11-15'),
(2, 4, 15, 30000.00, 'belum_lunas', NULL),
(3, 8, 13, 26000.00, 'belum_lunas', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `mahasiswa`
--

CREATE TABLE `mahasiswa` (
  `nim` varchar(15) NOT NULL,
  `nama_mhs` varchar(120) NOT NULL,
  `program_studi` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `angkatan` year(4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `mahasiswa`
--

INSERT INTO `mahasiswa` (`nim`, `nama_mhs`, `program_studi`, `email`, `angkatan`) VALUES
('D121241001', 'Mohamad Alief Nauval Mohi', 'Teknik Informatika', 'alief.mohi@student.unhas.ac.id', '2024'),
('D121241002', 'Siti Rahmawati', 'Teknik Informatika', 'siti.rahmawati@student.unhas.ac.id', '2024'),
('D121241003', 'Ahmad Fauzan', 'Teknik Informatika', 'ahmad.fauzan@student.unhas.ac.id', '2024'),
('D121241004', 'Nurul Aulia', 'Sistem Informasi', 'nurul.aulia@student.unhas.ac.id', '2023'),
('D121241005', 'Rizky Pratama', 'Teknik Informatika', 'rizky.pratama@student.unhas.ac.id', '2024');

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id_peminjaman` int(10) UNSIGNED NOT NULL,
  `nim` varchar(15) NOT NULL,
  `id_buku` int(10) UNSIGNED NOT NULL,
  `tanggal_pinjam` date NOT NULL,
  `tanggal_jatuh_tempo` date NOT NULL,
  `tanggal_kembali` date DEFAULT NULL,
  `status` enum('dipinjam','dikembalikan','terlambat') NOT NULL DEFAULT 'dipinjam'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`id_peminjaman`, `nim`, `id_buku`, `tanggal_pinjam`, `tanggal_jatuh_tempo`, `tanggal_kembali`, `status`) VALUES
(1, 'D121241001', 1, '2026-11-05', '2026-11-12', '2026-11-15', 'dikembalikan'),
(2, 'D121241001', 2, '2026-11-26', '2026-12-03', NULL, 'dipinjam'),
(3, 'D121241001', 4, '2026-11-28', '2026-12-05', NULL, 'dipinjam'),
(4, 'D121241002', 3, '2026-11-10', '2026-11-17', NULL, 'terlambat'),
(5, 'D121241002', 5, '2026-11-27', '2026-12-04', NULL, 'dipinjam'),
(6, 'D121241003', 6, '2026-11-25', '2026-12-02', NULL, 'dipinjam'),
(7, 'D121241003', 11, '2026-11-29', '2026-12-06', NULL, 'dipinjam'),
(8, 'D121241004', 7, '2026-11-12', '2026-11-19', NULL, 'terlambat'),
(9, 'D121241005', 9, '2026-11-18', '2026-11-25', '2026-11-24', 'dikembalikan');

-- --------------------------------------------------------

--
-- Table structure for table `penerbit`
--

CREATE TABLE `penerbit` (
  `id_penerbit` int(10) UNSIGNED NOT NULL,
  `nama_penerbit` varchar(120) NOT NULL,
  `kota` varchar(80) NOT NULL,
  `email_kontak` varchar(120) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `penerbit`
--

INSERT INTO `penerbit` (`id_penerbit`, `nama_penerbit`, `kota`, `email_kontak`) VALUES
(1, 'Informatika Bandung', 'Bandung', 'redaksi@informatika-bdg.id'),
(2, 'Penerbit ITB', 'Bandung', 'layanan@itbpress.ac.id'),
(3, 'Andi Offset', 'Yogyakarta', 'kontak@andipublisher.com'),
(4, 'Erlangga', 'Jakarta', 'info@erlangga.co.id'),
(5, 'Unhas Press', 'Makassar', 'press@unhas.ac.id');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `buku`
--
ALTER TABLE `buku`
  ADD PRIMARY KEY (`id_buku`),
  ADD UNIQUE KEY `uq_buku_isbn` (`isbn`),
  ADD KEY `idx_buku_judul` (`judul`),
  ADD KEY `idx_buku_penerbit` (`id_penerbit`);

--
-- Indexes for table `denda`
--
ALTER TABLE `denda`
  ADD PRIMARY KEY (`id_denda`),
  ADD UNIQUE KEY `uq_denda_peminjaman` (`id_peminjaman`),
  ADD KEY `idx_denda_status` (`status_bayar`);

--
-- Indexes for table `mahasiswa`
--
ALTER TABLE `mahasiswa`
  ADD PRIMARY KEY (`nim`),
  ADD UNIQUE KEY `uq_mahasiswa_email` (`email`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id_peminjaman`),
  ADD KEY `idx_peminjaman_nim_status` (`nim`,`status`),
  ADD KEY `idx_peminjaman_buku` (`id_buku`);

--
-- Indexes for table `penerbit`
--
ALTER TABLE `penerbit`
  ADD PRIMARY KEY (`id_penerbit`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `buku`
--
ALTER TABLE `buku`
  MODIFY `id_buku` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `denda`
--
ALTER TABLE `denda`
  MODIFY `id_denda` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id_peminjaman` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `penerbit`
--
ALTER TABLE `penerbit`
  MODIFY `id_penerbit` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `buku`
--
ALTER TABLE `buku`
  ADD CONSTRAINT `fk_buku_penerbit` FOREIGN KEY (`id_penerbit`) REFERENCES `penerbit` (`id_penerbit`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `denda`
--
ALTER TABLE `denda`
  ADD CONSTRAINT `fk_denda_peminjaman` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON UPDATE CASCADE;

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `fk_peminjaman_buku` FOREIGN KEY (`id_buku`) REFERENCES `buku` (`id_buku`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_peminjaman_mahasiswa` FOREIGN KEY (`nim`) REFERENCES `mahasiswa` (`nim`) ON UPDATE CASCADE;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
-- =============================================================================
-- Referensi Pembuatan Akun Hak Akses Terkecil (Least Privilege)
-- Ganti placeholder sandi sebelum dijalankan oleh administrator basis data.
-- =============================================================================
-- CREATE DATABASE IF NOT EXISTS `db_elib_D121241001`
--     CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- CREATE USER IF NOT EXISTS 'elib_1001'@'127.0.0.1'
--     IDENTIFIED BY 'ganti_dengan_sandi_kuat';
-- GRANT SELECT, INSERT, UPDATE, DELETE
--     ON `db_elib_D121241001`.*
--     TO 'elib_1001'@'127.0.0.1';
-- FLUSH PRIVILEGES;

-- =============================================================================
-- Query Laporan Peminjaman (INNER JOIN mahasiswa & buku, LEFT JOIN penerbit & denda)
-- =============================================================================
-- SELECT
--     p.id_peminjaman,
--     m.nim,
--     m.nama_mhs,
--     b.judul,
--     b.penulis,
--     COALESCE(pb.nama_penerbit, 'Tanpa Penerbit / Koleksi Internal') AS nama_penerbit,
--     p.tanggal_pinjam,
--     p.tanggal_jatuh_tempo,
--     p.tanggal_kembali,
--     p.status,
--     COALESCE(d.hari_terlambat, 0) AS hari_terlambat,
--     COALESCE(d.jumlah_denda, 0.00) AS jumlah_denda,
--     d.status_bayar
-- FROM peminjaman AS p
-- INNER JOIN mahasiswa AS m
--     ON p.nim = m.nim
-- INNER JOIN buku AS b
--     ON p.id_buku = b.id_buku
-- LEFT JOIN penerbit AS pb
--     ON b.id_penerbit = pb.id_penerbit
-- LEFT JOIN denda AS d
--     ON p.id_peminjaman = d.id_peminjaman
-- ORDER BY p.tanggal_pinjam DESC, p.id_peminjaman DESC;
