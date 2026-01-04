-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 13 Des 2025 pada 15.04
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_akungemil`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_menu`
--

CREATE TABLE `detail_menu` (
  `id_detail_menu` int(11) NOT NULL,
  `id_menu` int(11) NOT NULL,
  `id_produk` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `detail_menu`
--

INSERT INTO `detail_menu` (`id_detail_menu`, `id_menu`, `id_produk`) VALUES
(1, 2, 1),
(2, 2, 2),
(3, 2, 3),
(4, 2, 4),
(5, 2, 5),
(6, 2, 6),
(7, 2, 7),
(8, 2, 8),
(9, 2, 9),
(10, 2, 10),
(11, 2, 11),
(12, 2, 12),
(13, 2, 13),
(14, 2, 14),
(15, 2, 16),
(16, 2, 17),
(17, 3, 2),
(18, 3, 3),
(19, 3, 4),
(20, 3, 5),
(21, 3, 6),
(22, 3, 7),
(23, 3, 8),
(24, 3, 12),
(25, 3, 13),
(26, 3, 14),
(27, 4, 1),
(28, 4, 2),
(29, 4, 4),
(30, 4, 7),
(31, 4, 8),
(32, 4, 9),
(33, 4, 10),
(34, 4, 12),
(35, 4, 13),
(36, 4, 14),
(37, 4, 16),
(38, 4, 17),
(39, 4, 19),
(40, 5, 1),
(41, 5, 2),
(42, 5, 3),
(43, 5, 4),
(44, 5, 5),
(45, 5, 6),
(46, 5, 12),
(47, 5, 13),
(48, 5, 14),
(49, 6, 1),
(50, 6, 2),
(51, 6, 3),
(52, 6, 4),
(53, 6, 5),
(54, 6, 6),
(55, 6, 7),
(56, 6, 8),
(57, 6, 9),
(58, 6, 10),
(59, 6, 11),
(60, 6, 12),
(61, 6, 13),
(62, 6, 14),
(63, 6, 15),
(64, 6, 16),
(65, 6, 17),
(66, 6, 18),
(67, 6, 19),
(68, 7, 1),
(69, 7, 2),
(70, 7, 3),
(71, 7, 4),
(72, 7, 5),
(73, 7, 6),
(74, 7, 9),
(75, 7, 10),
(76, 7, 12),
(77, 7, 13),
(78, 7, 14),
(79, 7, 16),
(80, 7, 17);

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_pesanan`
--

CREATE TABLE `detail_pesanan` (
  `id_detail` int(11) NOT NULL,
  `id_pesanan` int(11) NOT NULL,
  `id_menu` int(11) NOT NULL,
  `id_produk` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `detail_pesanan`
--

INSERT INTO `detail_pesanan` (`id_detail`, `id_pesanan`, `id_menu`, `id_produk`, `jumlah`, `catatan`) VALUES
(4, 4, 7, 0, 1, ''),
(8, 4, 2, 10, 1, ''),
(9, 4, 3, 7, 1, ''),
(10, 4, 6, 7, 1, ''),
(11, 4, 2, 7, 1, ''),
(12, 4, 4, 7, 14, ''),
(13, 4, 4, 7, 14, ''),
(14, 5, 2, 7, 5, ''),
(17, 6, 2, 7, 3, ''),
(18, 6, 2, 9, 2, ''),
(19, 6, 2, 8, 1, ''),
(20, 7, 2, 12, 100, ''),
(21, 8, 2, 9, 4, ''),
(22, 9, 2, 10, 1, ''),
(23, 10, 2, 7, 1, ''),
(24, 11, 2, 9, 1, ''),
(25, 11, 4, 19, 1, ''),
(26, 11, 2, 13, 1, ''),
(27, 12, 2, 7, 5, ''),
(28, 14, 2, 3, 100, 'Banyakin daging broooo!!!!!'),
(29, 15, 2, 13, 7, ''),
(30, 16, 2, 9, 67, '6767676767676767'),
(32, 18, 2, 9, 69, ''),
(33, 18, 2, 8, 1, 'chicken\r\n'),
(34, 18, 2, 11, 1, 'nerf miner nerf miner nerf miner nerf miner nerf miner nerf miner nerf miner nerf miner '),
(36, 20, 2, 8, 2, ''),
(37, 20, 2, 13, 2, ''),
(38, 21, 2, 8, 9, ''),
(40, 22, 2, 7, 3, ''),
(42, 23, 2, 9, 1, ''),
(43, 24, 2, 13, 20, ''),
(44, 27, 2, 7, 4, '1 pedas banget, 1 pedas, 2 tidak pedas'),
(45, 28, 2, 8, 7, '3 pedes, 4 gk pedes'),
(46, 29, 2, 9, 4, '');

-- --------------------------------------------------------

--
-- Struktur dari tabel `menu`
--

CREATE TABLE `menu` (
  `id_menu` int(11) NOT NULL,
  `nama_menu` varchar(100) NOT NULL,
  `lokasi` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `menu`
--

INSERT INTO `menu` (`id_menu`, `nama_menu`, `lokasi`, `created_at`) VALUES
(2, 'Warteg Local', 'Jl Cimanggis, Pinggir STMI, Parking motor Rp. 2000', '2025-12-07 12:08:06'),
(3, 'Warteg Mantap', 'Jl, Cilandak', '2025-12-07 13:15:40'),
(4, 'Warteg Classy', 'Jl. CIlandak', '2025-12-07 13:16:17'),
(5, 'Padang Manggar', 'Jl, Manggar', '2025-12-07 13:16:29'),
(6, 'Resto Retorier', 'Jl. France', '2025-12-07 13:16:44'),
(7, 'Malay Padang', 'Jl, Durian Runtuh', '2025-12-07 13:17:06');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pegawai`
--

CREATE TABLE `pegawai` (
  `id_pegawai` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `shift` enum('Pagi','Siang','Malam') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pegawai`
--

INSERT INTO `pegawai` (`id_pegawai`, `nama`, `shift`) VALUES
(5, 'Arinoto', 'Siang'),
(7, 'Joni', 'Pagi'),
(6, 'Nevvo Dwi Alfito', 'Malam');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pencatatan_pesanan`
--

CREATE TABLE `pencatatan_pesanan` (
  `id_log` int(11) NOT NULL,
  `id_pesanan` int(11) NOT NULL,
  `id_pegawai` int(11) NOT NULL,
  `aksi` enum('Terima','Selesai','Masalah') NOT NULL,
  `waktu_aksi` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pencatatan_pesanan`
--

INSERT INTO `pencatatan_pesanan` (`id_log`, `id_pesanan`, `id_pegawai`, `aksi`, `waktu_aksi`) VALUES
(1, 20, 6, 'Selesai', '2025-12-11 20:51:52'),
(2, 22, 5, '', '2025-12-12 08:01:38'),
(3, 22, 5, '', '2025-12-12 08:01:53'),
(4, 22, 5, 'Selesai', '2025-12-12 08:02:19'),
(5, 24, 6, '', '2025-12-12 08:22:32'),
(6, 24, 6, '', '2025-12-12 08:23:11'),
(7, 24, 6, 'Selesai', '2025-12-12 08:23:44'),
(8, 27, 5, '', '2025-12-12 19:59:50'),
(10, 27, 5, '', '2025-12-12 20:00:39'),
(12, 27, 5, 'Selesai', '2025-12-12 20:01:09');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengguna`
--

CREATE TABLE `pengguna` (
  `id_pengguna` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pengguna`
--

INSERT INTO `pengguna` (`id_pengguna`, `nama`, `password`) VALUES
(1, 'arsa075', '$2y$10$/JX6SgcX8sSnZfluv/R84.LcDMaUKCkEyY8VQIqfKwfY68LUExhc.'),
(2, 'Nevvo092', '$2y$10$9bN7rNX9P1CsbjAYCc.0EO6Phv.yoqSiFFntuF9k6eSSikBDKkGlq'),
(3, 'helmy079', '$2y$10$nMNBZA/UGpcEhOpfVzHk6.yzzGkyW8Vl3cdJedWcvHTWYgUKLjQhW');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pesanan`
--

CREATE TABLE `pesanan` (
  `id_pesanan` int(11) NOT NULL,
  `id_pengguna` int(11) DEFAULT NULL,
  `status` enum('pending','diproses','selesai','menunggu','cancelled') DEFAULT 'pending',
  `total_harga` decimal(10,2) DEFAULT NULL,
  `waktu_pesan` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pesanan`
--

INSERT INTO `pesanan` (`id_pesanan`, `id_pengguna`, `status`, `total_harga`, `waktu_pesan`) VALUES
(4, 1, '', 387000.00, '2025-12-07 20:29:22'),
(5, 1, '', 60000.00, '2025-12-08 07:59:19'),
(6, 1, '', 70000.00, '2025-12-08 08:10:35'),
(7, 1, '', 500000.00, '2025-12-08 08:23:53'),
(8, 1, '', 48000.00, '2025-12-08 08:27:46'),
(9, 1, 'diproses', 15000.00, '2025-12-08 08:29:34'),
(10, 1, 'diproses', 12000.00, '2025-12-08 09:02:39'),
(11, 1, 'diproses', 34000.00, '2025-12-08 09:08:38'),
(12, 1, 'diproses', 60000.00, '2025-12-08 09:57:38'),
(14, 2, '', 2000000.00, '2025-12-11 08:04:16'),
(15, 2, 'diproses', 56000.00, '2025-12-11 08:05:27'),
(16, 2, '', 804000.00, '2025-12-11 08:08:04'),
(18, 2, 'diproses', 851000.00, '2025-12-11 08:22:08'),
(20, 3, 'selesai', 36000.00, '2025-12-11 09:16:33'),
(21, 3, '', 90000.00, '2025-12-11 21:16:36'),
(22, 1, 'selesai', 36000.00, '2025-12-12 08:00:31'),
(23, 1, 'cancelled', 12000.00, '2025-12-12 08:05:41'),
(24, 1, 'selesai', 160000.00, '2025-12-12 08:19:32'),
(25, 1, 'cancelled', 0.00, '2025-12-12 08:25:26'),
(26, 3, 'pending', 0.00, '2025-12-12 08:35:46'),
(27, 1, 'selesai', 48000.00, '2025-12-12 19:58:49'),
(28, 1, 'diproses', 70000.00, '2025-12-12 20:10:04'),
(29, 1, 'diproses', 48000.00, '2025-12-12 20:16:36');

-- --------------------------------------------------------

--
-- Struktur dari tabel `produk`
--

CREATE TABLE `produk` (
  `id_produk` int(11) NOT NULL,
  `nama_produk` varchar(100) NOT NULL,
  `desc_produk` text DEFAULT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `harga_satuan` decimal(10,2) NOT NULL,
  `produk_dibuat` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `produk`
--

INSERT INTO `produk` (`id_produk`, `nama_produk`, `desc_produk`, `kategori`, `harga_satuan`, `produk_dibuat`) VALUES
(1, 'Ayam Bakar Spicy', 'Ayam yang dipedaskan, dibumbukan, lalu dibakar', 'Makanan', 46000.00, '2025-12-07 08:47:56'),
(2, 'Nasi Goreng Special', 'Nasi goreng dengan telur, ayam, dan sayuran segar', 'Makanan', 25000.00, '2025-12-07 08:53:42'),
(3, 'Mie Goreng Jawa', 'Mie goreng khas Jawa dengan bumbu rempah lengkap', 'Makanan', 20000.00, '2025-12-07 08:53:42'),
(4, 'Ayam Goreng Kremes', 'Ayam goreng dengan tepung kremes renyah', 'Makanan', 22000.00, '2025-12-07 08:53:42'),
(5, 'Soto Ayam', 'Soto ayam dengan suwiran ayam dan tauge segar', 'Makanan', 18000.00, '2025-12-07 08:53:42'),
(6, 'Bakso Urat', 'Bakso sapi urat dengan kuah kaldu sapi', 'Makanan', 15000.00, '2025-12-07 08:53:42'),
(7, 'Siomay Bandung', 'Siomay khas Bandung dengan bumbu kacang', 'Makanan', 12000.00, '2025-12-07 08:53:43'),
(8, 'Batagor', 'Bakso tahu goreng dengan bumbu kacang', 'Makanan', 10000.00, '2025-12-07 08:53:43'),
(9, 'Lontong Sayur', 'Lontong dengan sayur labu siam dan telur', 'Makanan', 12000.00, '2025-12-07 08:53:43'),
(10, 'Gado-gado', 'Salad sayur Indonesia dengan bumbu kacang', 'Makanan', 15000.00, '2025-12-07 08:53:43'),
(11, 'Ketoprak', 'Ketoprak dengan lontong, tahu, dan bihun', 'Makanan', 13000.00, '2025-12-07 08:53:43'),
(12, 'Es Teh Manis', 'Es teh dengan gula Jawa asli', 'Minuman', 5000.00, '2025-12-07 08:53:43'),
(13, 'Es Jeruk', 'Es jeruk peras segar tanpa pengawet', 'Minuman', 8000.00, '2025-12-07 08:53:43'),
(14, 'Kopi Hitam', 'Kopi hitam robusta pilihan', 'Minuman', 7000.00, '2025-12-07 08:53:43'),
(15, 'Cappuccino', 'Cappuccino dengan busa susu lembut', 'Minuman', 15000.00, '2025-12-07 08:53:43'),
(16, 'Es Cendol', 'Cendol dengan santan dan gula merah', 'Minuman', 10000.00, '2025-12-07 08:53:43'),
(17, 'Jus Alpukat', 'Jus alpukat dengan susu kental manis', 'Minuman', 12000.00, '2025-12-07 08:53:43'),
(18, 'Milkshake Coklat', 'Milkshake coklat dengan whipped cream', 'Minuman', 18000.00, '2025-12-07 08:53:43'),
(19, 'Thai Tea', 'Teh Thailand dengan rasa unik', 'Minuman', 14000.00, '2025-12-07 08:53:43');

-- --------------------------------------------------------

--
-- Struktur dari tabel `transaksi`
--

CREATE TABLE `transaksi` (
  `id_transaksi` int(11) NOT NULL,
  `id_pesanan` int(11) DEFAULT NULL,
  `metode` enum('tunai','qris') NOT NULL,
  `jumlah` decimal(10,2) NOT NULL,
  `status` enum('pending','berhasil','gagal') DEFAULT 'pending',
  `waktu_transaksi` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `transaksi`
--

INSERT INTO `transaksi` (`id_transaksi`, `id_pesanan`, `metode`, `jumlah`, `status`, `waktu_transaksi`) VALUES
(1, 21, 'qris', 90000.00, 'berhasil', '2025-12-11 21:17:02'),
(2, 22, 'tunai', 36000.00, 'berhasil', '2025-12-12 08:00:59'),
(3, 22, 'tunai', 36000.00, 'berhasil', '2025-12-12 08:01:03'),
(4, 24, 'tunai', 160000.00, 'berhasil', '2025-12-12 08:20:50'),
(5, 27, 'tunai', 48000.00, 'berhasil', '2025-12-12 19:59:16');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `detail_menu`
--
ALTER TABLE `detail_menu`
  ADD PRIMARY KEY (`id_detail_menu`),
  ADD KEY `id_menu` (`id_menu`),
  ADD KEY `id_produk` (`id_produk`);

--
-- Indeks untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_pesanan` (`id_pesanan`),
  ADD KEY `id_menu` (`id_menu`);

--
-- Indeks untuk tabel `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`id_menu`),
  ADD UNIQUE KEY `nama_menu` (`nama_menu`);

--
-- Indeks untuk tabel `pegawai`
--
ALTER TABLE `pegawai`
  ADD PRIMARY KEY (`id_pegawai`),
  ADD UNIQUE KEY `nama` (`nama`,`shift`);

--
-- Indeks untuk tabel `pencatatan_pesanan`
--
ALTER TABLE `pencatatan_pesanan`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `id_pesanan` (`id_pesanan`),
  ADD KEY `id_pegawai` (`id_pegawai`);

--
-- Indeks untuk tabel `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `nama` (`nama`);

--
-- Indeks untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD KEY `id_pengguna` (`id_pengguna`);

--
-- Indeks untuk tabel `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id_produk`),
  ADD UNIQUE KEY `nama_produk` (`nama_produk`);

--
-- Indeks untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD KEY `id_pesanan` (`id_pesanan`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `detail_menu`
--
ALTER TABLE `detail_menu`
  MODIFY `id_detail_menu` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT untuk tabel `menu`
--
ALTER TABLE `menu`
  MODIFY `id_menu` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `pegawai`
--
ALTER TABLE `pegawai`
  MODIFY `id_pegawai` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `pencatatan_pesanan`
--
ALTER TABLE `pencatatan_pesanan`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT untuk tabel `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_pengguna` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id_pesanan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT untuk tabel `produk`
--
ALTER TABLE `produk`
  MODIFY `id_produk` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id_transaksi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `detail_menu`
--
ALTER TABLE `detail_menu`
  ADD CONSTRAINT `detail_menu_ibfk_1` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `detail_menu_ibfk_2` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD CONSTRAINT `detail_pesanan_ibfk_1` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `detail_pesanan_ibfk_2` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pencatatan_pesanan`
--
ALTER TABLE `pencatatan_pesanan`
  ADD CONSTRAINT `pencatatan_pesanan_ibfk_1` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `pencatatan_pesanan_ibfk_2` FOREIGN KEY (`id_pegawai`) REFERENCES `pegawai` (`id_pegawai`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `pesanan_ibfk_1` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
