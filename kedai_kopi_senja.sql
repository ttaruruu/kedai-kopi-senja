-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 23 Nov 2026 pada 01.48
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `kedai_kopi_senja`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `bahan`
--

CREATE TABLE `bahan` (
  `id` int(11) NOT NULL,
  `kode` varchar(20) DEFAULT NULL,
  `nama_bahan` varchar(100) NOT NULL,
  `satuan_dasar` enum('g','ml','pcs') NOT NULL,
  `stok` decimal(12,2) DEFAULT 0.00,
  `batas_minimum` decimal(12,2) DEFAULT 0.00,
  `harga_per_satuan` decimal(12,2) DEFAULT 0.00,
  `tanggal_update_harga` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `bahan`
--

INSERT INTO `bahan` (`id`, `kode`, `nama_bahan`, `satuan_dasar`, `stok`, `batas_minimum`, `harga_per_satuan`, `tanggal_update_harga`) VALUES
(4, 'BHN-001', 'Biji kopi arabika', 'g', 4910.00, 0.00, 185.40, '2026-11-01 00:00:00'),
(5, 'BHN-002', 'Biji kopi robusta', 'g', 3000.00, 0.00, 116.40, '2026-11-01 00:00:00'),
(6, 'BHN-003', 'Susu UHT', 'ml', 60.00, 0.00, 18.54, '2026-11-01 00:00:00'),
(7, 'BHN-004', 'Gula pasir', 'g', 4940.00, 0.00, 16.48, '2026-11-01 00:00:00'),
(8, 'BHN-005', 'Gula aren cair', 'ml', 2000.00, 0.00, 45.00, '2026-11-01 00:00:00'),
(9, 'BHN-006', 'Sirup karamel', 'ml', 1000.00, 0.00, 87.55, '2026-11-01 00:00:00'),
(10, 'BHN-007', 'Cokelat bubuk', 'g', 1500.00, 0.00, 99.75, '2026-11-01 00:00:00'),
(11, 'BHN-008', 'Matcha bubuk', 'g', 500.00, 0.00, 432.60, '2026-11-01 00:00:00'),
(12, 'BHN-009', 'Teh celup', 'pcs', 96.00, 0.00, 824.00, '2026-11-01 00:00:00'),
(13, 'BHN-010', 'Lemon', 'pcs', 26.00, 0.00, 3000.00, '2026-11-01 00:00:00'),
(14, 'BHN-011', 'Es batu', 'g', 9360.00, 0.00, 4.12, '2026-11-01 00:00:00'),
(15, 'BHN-012', 'Roti tawar', 'pcs', 34.00, 0.00, 1500.00, '2026-11-01 00:00:00'),
(16, 'BHN-013', 'Keju slice', 'pcs', 46.00, 0.00, 2625.00, '2026-11-01 00:00:00'),
(17, 'BHN-014', 'Mentega', 'g', 980.00, 0.00, 63.00, '2026-11-01 00:00:00'),
(18, 'BHN-015', 'Kentang beku', 'g', 5000.00, 0.00, 39.14, '2026-11-01 00:00:00'),
(19, 'BHN-016', 'Gelas 12 oz', 'pcs', 197.00, 0.00, 436.50, '2026-11-01 00:00:00'),
(20, 'BHN-017', 'Gelas 16 oz', 'pcs', 194.00, 0.00, 550.00, '2026-11-01 00:00:00'),
(21, 'BHN-018', 'Tutup gelas', 'pcs', 391.00, 0.00, 157.50, '2026-11-01 00:00:00'),
(22, 'BHN-019', 'Sedotan', 'pcs', 294.00, 0.00, 103.00, '2026-11-01 00:00:00'),
(23, 'BHN-020', 'Whipped cream', 'ml', 1500.00, 0.00, 72.10, '2026-11-01 00:00:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_pesanan`
--

CREATE TABLE `detail_pesanan` (
  `id` int(11) NOT NULL,
  `pesanan_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `nama_menu` varchar(100) NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `detail_pesanan`
--

INSERT INTO `detail_pesanan` (`id`, `pesanan_id`, `menu_id`, `nama_menu`, `harga`, `jumlah`, `subtotal`) VALUES
(1, 1, 4, 'Cappuccino', 28000.00, 1, 28000.00),
(2, 1, 10, 'Cokelat Panas', 26000.00, 1, 26000.00),
(3, 2, 2, 'Americano', 22000.00, 1, 22000.00),
(4, 2, 11, 'Es Teh Manis', 12000.00, 1, 12000.00),
(5, 2, 14, 'Kentang Goreng', 25000.00, 1, 25000.00),
(6, 3, 11, 'Es Teh Manis', 12000.00, 1, 12000.00),
(7, 4, 2, 'Americano', 22000.00, 1, 22000.00),
(8, 5, 6, 'Kopi Susu Gula Aren', 26000.00, 4, 104000.00),
(9, 6, 2, 'Americano', 22000.00, 1, 22000.00),
(10, 6, 4, 'Cappuccino', 28000.00, 1, 28000.00),
(11, 7, 4, 'Cappuccino', 28000.00, 1, 28000.00),
(12, 8, 3, 'Latte', 28000.00, 1, 28000.00),
(13, 8, 8, 'Matcha Latte', 32000.00, 1, 32000.00),
(14, 9, 4, 'Cappuccino', 28000.00, 1, 28000.00),
(15, 9, 10, 'Cokelat Panas', 26000.00, 1, 26000.00),
(16, 10, 4, 'Cappuccino', 28000.00, 1, 28000.00),
(17, 11, 9, 'Teh Lemon', 18000.00, 3, 54000.00),
(18, 12, 13, 'Roti Bakar Keju', 22000.00, 2, 44000.00),
(19, 13, 1, 'Espresso', 18000.00, 1, 18000.00),
(20, 14, 1, 'Espresso', 18000.00, 1, 18000.00),
(21, 14, 5, 'Flat White', 30000.00, 1, 30000.00),
(22, 15, 9, 'Teh Lemon', 18000.00, 1, 18000.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `master_kategori_menu`
--

CREATE TABLE `master_kategori_menu` (
  `kode_kategori` varchar(20) NOT NULL,
  `nama_kategori` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `master_kategori_menu`
--

INSERT INTO `master_kategori_menu` (`kode_kategori`, `nama_kategori`) VALUES
('DRINK', 'Minuman'),
('FOOD', 'Makanan');

-- --------------------------------------------------------

--
-- Struktur dari tabel `menu`
--

CREATE TABLE `menu` (
  `id` int(11) NOT NULL,
  `kode` varchar(20) DEFAULT NULL,
  `nama_menu` varchar(100) NOT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `kode_kategori` varchar(20) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga` decimal(12,2) NOT NULL,
  `status` enum('Aktif','Nonaktif') DEFAULT 'Aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `menu`
--

INSERT INTO `menu` (`id`, `kode`, `nama_menu`, `kategori`, `kode_kategori`, `deskripsi`, `harga`, `status`, `created_at`) VALUES
(1, 'MNU-001', 'Espresso', 'Minuman', 'DRINK', NULL, 18000.00, 'Aktif', '2026-11-17 04:37:42'),
(2, 'MNU-002', 'Americano', 'Minuman', 'DRINK', NULL, 22000.00, 'Aktif', '2026-11-17 04:37:42'),
(3, 'MNU-003', 'Latte', 'Minuman', 'DRINK', NULL, 28000.00, 'Aktif', '2026-11-17 04:37:42'),
(4, 'MNU-004', 'Cappuccino', 'Minuman', 'DRINK', NULL, 28000.00, 'Aktif', '2026-11-17 04:37:42'),
(5, 'MNU-005', 'Flat White', 'Minuman', 'DRINK', NULL, 30000.00, 'Aktif', '2026-11-17 04:37:42'),
(6, 'MNU-006', 'Kopi Susu Gula Aren', 'Minuman', 'DRINK', NULL, 26000.00, 'Aktif', '2026-11-17 04:37:42'),
(7, 'MNU-007', 'Mocha', 'Minuman', 'DRINK', NULL, 32000.00, 'Aktif', '2026-11-17 04:37:42'),
(8, 'MNU-008', 'Matcha Latte', 'Minuman', 'DRINK', NULL, 32000.00, 'Aktif', '2026-11-17 04:37:42'),
(9, 'MNU-009', 'Teh Lemon', 'Minuman', 'DRINK', NULL, 18000.00, 'Aktif', '2026-11-17 04:37:42'),
(10, 'MNU-010', 'Cokelat Panas', 'Minuman', 'DRINK', NULL, 26000.00, 'Aktif', '2026-11-17 04:37:42'),
(11, 'MNU-011', 'Es Teh Manis', 'Minuman', 'DRINK', NULL, 12000.00, 'Aktif', '2026-11-17 04:37:42'),
(12, 'MNU-012', 'Roti Bakar Cokelat', 'Makanan', 'FOOD', NULL, 20000.00, 'Aktif', '2026-11-17 04:37:42'),
(13, 'MNU-013', 'Roti Bakar Keju', 'Makanan', 'FOOD', NULL, 22000.00, 'Aktif', '2026-11-17 04:37:42'),
(14, 'MNU-014', 'Kentang Goreng', 'Makanan', 'FOOD', NULL, 25000.00, 'Aktif', '2026-11-17 04:37:42');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pelanggan`
--

CREATE TABLE `pelanggan` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `nomor_hp` varchar(20) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `wajib_ganti_password` tinyint(1) NOT NULL DEFAULT 0,
  `token` varchar(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pelanggan`
--

INSERT INTO `pelanggan` (`id`, `nama`, `nomor_hp`, `email`, `password`, `wajib_ganti_password`, `token`, `created_at`) VALUES
(1, 'Pelanggan Tes', '081234567890', NULL, '$2y$10$W2fnvElta/LUjVJAAr.FROOWdgbgzF6VuZZnNcdJqoGSLs7Twu2Xu', 0, '10a6a3d3abb1781acd31f3c2018c2870d09ad434d6570931b2d7b75068aceba5', '2026-11-22 15:30:48');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pesanan`
--

CREATE TABLE `pesanan` (
  `id` int(11) NOT NULL,
  `nomor_meja` int(11) NOT NULL,
  `kasir_id` int(11) DEFAULT NULL,
  `pelanggan_id` int(11) DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `biaya_layanan` decimal(12,2) NOT NULL,
  `pajak` decimal(12,2) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `metode_pembayaran` enum('Tunai','QRIS') NOT NULL,
  `status` enum('Baru','Diproses','Selesai','Dibatalkan') DEFAULT 'Baru',
  `tanggal_pesanan` datetime DEFAULT current_timestamp(),
  `stok_dikurangi` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pesanan`
--

INSERT INTO `pesanan` (`id`, `nomor_meja`, `kasir_id`, `pelanggan_id`, `subtotal`, `biaya_layanan`, `pajak`, `total`, `metode_pembayaran`, `status`, `tanggal_pesanan`, `stok_dikurangi`) VALUES
(1, 1, 2, NULL, 54000.00, 2700.00, 5670.00, 62370.00, 'QRIS', 'Selesai', '2026-11-17 13:19:23', 0),
(2, 1, 2, NULL, 59000.00, 2950.00, 6195.00, 68145.00, 'Tunai', 'Selesai', '2026-11-17 13:36:00', 0),
(3, 6, 2, NULL, 12000.00, 600.00, 1260.00, 13860.00, 'Tunai', 'Dibatalkan', '2026-11-17 13:44:20', 0),
(4, 1, 2, NULL, 22000.00, 1100.00, 2310.00, 25410.00, 'Tunai', 'Selesai', '2026-11-17 13:52:10', 1),
(5, 1, 2, NULL, 104000.00, 5200.00, 10920.00, 120120.00, 'Tunai', 'Dibatalkan', '2026-11-17 14:06:02', 0),
(6, 1, 2, NULL, 50000.00, 2500.00, 5250.00, 57750.00, 'Tunai', 'Selesai', '2026-11-17 14:45:25', 1),
(7, 1, 2, NULL, 28000.00, 1400.00, 2940.00, 32340.00, 'Tunai', 'Selesai', '2026-11-17 14:45:41', 1),
(8, 1, 2, NULL, 60000.00, 3000.00, 6300.00, 69300.00, 'QRIS', 'Dibatalkan', '2026-11-18 12:27:52', 0),
(9, 1, 2, NULL, 54000.00, 2700.00, 5670.00, 62370.00, 'Tunai', 'Dibatalkan', '2026-11-18 13:16:14', 0),
(10, 1, 2, NULL, 28000.00, 1400.00, 2940.00, 32340.00, 'Tunai', 'Dibatalkan', '2026-11-19 10:38:25', 0),
(11, 7, 2, NULL, 54000.00, 2700.00, 5670.00, 62370.00, 'Tunai', 'Selesai', '2026-11-19 10:50:25', 1),
(12, 8, 2, NULL, 44000.00, 2200.00, 4620.00, 50820.00, 'Tunai', 'Selesai', '2026-11-19 12:33:47', 1),
(13, 1, NULL, 1, 18000.00, 900.00, 1890.00, 20790.00, 'Tunai', 'Selesai', '2026-11-23 00:07:51', 1),
(14, 10, 2, NULL, 48000.00, 2400.00, 5040.00, 55440.00, 'Tunai', 'Dibatalkan', '2026-11-23 00:18:47', 0),
(15, 9, NULL, 1, 18000.00, 900.00, 1890.00, 20790.00, 'Tunai', 'Selesai', '2026-11-23 03:35:02', 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `resep`
--

CREATE TABLE `resep` (
  `id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `bahan_id` int(11) NOT NULL,
  `jumlah` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `resep`
--

INSERT INTO `resep` (`id`, `menu_id`, `bahan_id`, `jumlah`) VALUES
(1, 1, 4, 18.00),
(2, 1, 19, 1.00),
(3, 1, 21, 1.00),
(4, 2, 4, 18.00),
(5, 2, 14, 120.00),
(6, 2, 20, 1.00),
(7, 2, 21, 1.00),
(8, 2, 22, 1.00),
(9, 3, 4, 18.00),
(10, 3, 6, 150.00),
(11, 3, 20, 1.00),
(12, 3, 21, 1.00),
(13, 4, 4, 18.00),
(14, 4, 6, 120.00),
(15, 4, 19, 1.00),
(16, 4, 21, 1.00),
(17, 5, 4, 18.00),
(18, 5, 6, 100.00),
(19, 5, 19, 1.00),
(20, 5, 21, 1.00),
(21, 6, 5, 18.00),
(22, 6, 6, 100.00),
(23, 6, 8, 20.00),
(24, 6, 14, 100.00),
(25, 6, 20, 1.00),
(26, 6, 21, 1.00),
(27, 6, 22, 1.00),
(28, 7, 4, 18.00),
(29, 7, 6, 120.00),
(30, 7, 10, 20.00),
(31, 7, 23, 15.00),
(32, 7, 20, 1.00),
(33, 7, 21, 1.00),
(34, 8, 11, 8.00),
(35, 8, 6, 150.00),
(36, 8, 7, 10.00),
(37, 8, 20, 1.00),
(38, 8, 21, 1.00),
(39, 9, 12, 1.00),
(40, 9, 13, 1.00),
(41, 9, 7, 15.00),
(42, 9, 14, 100.00),
(43, 9, 20, 1.00),
(44, 9, 21, 1.00),
(45, 9, 22, 1.00),
(46, 10, 10, 25.00),
(47, 10, 6, 180.00),
(48, 10, 7, 10.00),
(49, 10, 19, 1.00),
(50, 10, 21, 1.00),
(51, 11, 12, 1.00),
(52, 11, 7, 15.00),
(53, 11, 14, 100.00),
(54, 11, 20, 1.00),
(55, 11, 21, 1.00),
(56, 11, 22, 1.00),
(57, 12, 15, 3.00),
(58, 12, 17, 10.00),
(59, 12, 10, 15.00),
(60, 13, 15, 3.00),
(61, 13, 17, 10.00),
(62, 13, 16, 2.00),
(63, 14, 18, 200.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `reset_password`
--

CREATE TABLE `reset_password` (
  `id` int(11) NOT NULL,
  `pelanggan_id` int(11) NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `stok_masuk`
--

CREATE TABLE `stok_masuk` (
  `id` int(11) NOT NULL,
  `bahan_id` int(11) NOT NULL,
  `jumlah` decimal(12,2) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `tanggal_masuk` datetime DEFAULT current_timestamp(),
  `harga` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `stok_masuk`
--

INSERT INTO `stok_masuk` (`id`, `bahan_id`, `jumlah`, `keterangan`, `tanggal_masuk`, `harga`, `total`) VALUES
(1, 23, 1000.00, 'Penambahan stok', '2026-11-19 00:00:00', 72.10, 72100.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Manajer','Kasir') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nama`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'Admin Manajer', 'manajer', '$2y$10$vfZMufre84Pc2Xx2gz/bqu8X5YKjlNMaqVwITtOKWSa5h7QxWh7IG', 'Manajer', '2026-11-16 01:48:45'),
(2, 'Admin Kasir', 'kasir', '$2y$10$OvyOSfKqYJkch9sMw3joP./xQ88gx8ZNDH34V/9W7F8nkrxLSw1qe', 'Kasir', '2026-11-16 01:48:45');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `bahan`
--
ALTER TABLE `bahan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama_bahan` (`nama_bahan`),
  ADD UNIQUE KEY `kode` (`kode`);

--
-- Indeks untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pesanan_id` (`pesanan_id`),
  ADD KEY `menu_id` (`menu_id`);

--
-- Indeks untuk tabel `master_kategori_menu`
--
ALTER TABLE `master_kategori_menu`
  ADD PRIMARY KEY (`kode_kategori`);

--
-- Indeks untuk tabel `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`),
  ADD KEY `fk_menu_kategori` (`kode_kategori`);

--
-- Indeks untuk tabel `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unik_nomor_hp` (`nomor_hp`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kasir_id` (`kasir_id`),
  ADD KEY `idx_pelanggan_id` (`pelanggan_id`);

--
-- Indeks untuk tabel `resep`
--
ALTER TABLE `resep`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `menu_id` (`menu_id`,`bahan_id`),
  ADD KEY `bahan_id` (`bahan_id`);

--
-- Indeks untuk tabel `reset_password`
--
ALTER TABLE `reset_password`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pelanggan_id` (`pelanggan_id`);

--
-- Indeks untuk tabel `stok_masuk`
--
ALTER TABLE `stok_masuk`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bahan_id` (`bahan_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `bahan`
--
ALTER TABLE `bahan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT untuk tabel `menu`
--
ALTER TABLE `menu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT untuk tabel `pelanggan`
--
ALTER TABLE `pelanggan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT untuk tabel `resep`
--
ALTER TABLE `resep`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=64;

--
-- AUTO_INCREMENT untuk tabel `reset_password`
--
ALTER TABLE `reset_password`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `stok_masuk`
--
ALTER TABLE `stok_masuk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD CONSTRAINT `detail_pesanan_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`),
  ADD CONSTRAINT `detail_pesanan_ibfk_2` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`);

--
-- Ketidakleluasaan untuk tabel `menu`
--
ALTER TABLE `menu`
  ADD CONSTRAINT `fk_menu_kategori` FOREIGN KEY (`kode_kategori`) REFERENCES `master_kategori_menu` (`kode_kategori`);

--
-- Ketidakleluasaan untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `fk_pesanan_pelanggan` FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`),
  ADD CONSTRAINT `pesanan_ibfk_1` FOREIGN KEY (`kasir_id`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `resep`
--
ALTER TABLE `resep`
  ADD CONSTRAINT `resep_ibfk_1` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `resep_ibfk_2` FOREIGN KEY (`bahan_id`) REFERENCES `bahan` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `reset_password`
--
ALTER TABLE `reset_password`
  ADD CONSTRAINT `reset_password_ibfk_1` FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `stok_masuk`
--
ALTER TABLE `stok_masuk`
  ADD CONSTRAINT `stok_masuk_ibfk_1` FOREIGN KEY (`bahan_id`) REFERENCES `bahan` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
