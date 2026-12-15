-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 14, 2026 at 05:44 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_topup_game`
--

-- --------------------------------------------------------

--
-- Table structure for table `detail_transaksi`
--

CREATE TABLE `detail_transaksi` (
  `id` int NOT NULL,
  `transaksi_id` int NOT NULL,
  `product_id` int NOT NULL,
  `akun_tujuan` varchar(150) NOT NULL,
  `jumlah` int NOT NULL,
  `harga_satuan` int NOT NULL,
  `subtotal` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dummy_players`
--

CREATE TABLE `dummy_players` (
  `id` int NOT NULL,
  `game_id` int NOT NULL,
  `player_id` varchar(50) NOT NULL,
  `server_id` varchar(50) DEFAULT NULL,
  `nickname` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `dummy_players`
--

INSERT INTO `dummy_players` (`id`, `game_id`, `player_id`, `server_id`, `nickname`) VALUES
(1, 1, '12345678', '1234', 'AldousPro5'),
(2, 1, '87654321', '2025', 'LaylaGold'),
(3, 2, '987654321', NULL, 'BooyahLima'),
(4, 2, '112233445', NULL, 'HeadshotID'),
(5, 3, '800123456', 'Asia', 'TravelerLima'),
(6, 3, '600987654', 'America', 'PaimonStore');

-- --------------------------------------------------------

--
-- Table structure for table `games`
--

CREATE TABLE `games` (
  `id` int NOT NULL,
  `nama_game` varchar(100) NOT NULL,
  `slug` varchar(50) NOT NULL,
  `tipe_form` enum('mlbb','ff','genshin') NOT NULL,
  `deskripsi` text NOT NULL,
  `gambar` varchar(150) DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `games`
--

INSERT INTO `games` (`id`, `nama_game`, `slug`, `tipe_form`, `deskripsi`, `gambar`, `status_aktif`) VALUES
(1, 'Mobile Legends', 'mobile-legends', 'mlbb', 'Top up Diamond Mobile Legends proses cepat dan aman.', 'mlbb.jpg', 1),
(2, 'Free Fire', 'free-fire', 'ff', 'Top up Diamond Free Fire simulasi langsung masuk.', 'ff.jpg', 1),
(3, 'Genshin Impact', 'genshin-impact', 'genshin', 'Top up Genesis Crystal & Welkin Moon berbagai region.', 'genshin.jpg', 1);

-- --------------------------------------------------------

--
-- Table structure for table `point_histories`
--

CREATE TABLE `point_histories` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `transaksi_id` int DEFAULT NULL,
  `perubahan_poin` int NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int NOT NULL,
  `game_id` int NOT NULL,
  `nama_produk` varchar(100) NOT NULL,
  `harga` int NOT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `game_id`, `nama_produk`, `harga`, `status_aktif`) VALUES
(1, 1, '86 Diamonds', 22000, 1),
(2, 1, '172 Diamonds', 44000, 1),
(3, 1, 'Weekly Diamond Pass', 28000, 1),
(4, 2, '140 Diamonds', 20000, 1),
(5, 2, '355 Diamonds', 50000, 1),
(6, 2, '720 Diamonds', 97000, 1),
(7, 3, 'Blessing of the Welkin Moon', 79000, 1),
(8, 3, '300 Genesis Crystals', 79000, 1),
(9, 3, '980 Genesis Crystals', 249000, 1);

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id` int NOT NULL,
  `kode_invoice` varchar(40) NOT NULL,
  `user_id` int DEFAULT NULL,
  `email_pembeli` varchar(100) NOT NULL,
  `game_id` int NOT NULL,
  `akun_tujuan` varchar(150) NOT NULL,
  `voucher_id` int DEFAULT NULL,
  `poin_digunakan` int NOT NULL DEFAULT '0',
  `potongan_harga` int NOT NULL DEFAULT '0',
  `subtotal` int NOT NULL,
  `total` int NOT NULL,
  `poin_didapat` int NOT NULL DEFAULT '0',
  `status_pembayaran` enum('Pending','Success','Failed') NOT NULL DEFAULT 'Pending',
  `status_pesanan` enum('Menunggu Pembayaran','Menunggu Diproses','Diproses','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu Pembayaran',
  `tanggal` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('member','admin') NOT NULL DEFAULT 'member',
  `poin` int NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vouchers`
--

CREATE TABLE `vouchers` (
  `id` int NOT NULL,
  `kode` varchar(30) NOT NULL,
  `tipe_diskon` enum('persen','flat') NOT NULL,
  `nilai_diskon` int NOT NULL,
  `kuota` int NOT NULL,
  `berlaku_sampai` date NOT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `vouchers`
--

INSERT INTO `vouchers` (`id`, `kode`, `tipe_diskon`, `nilai_diskon`, `kuota`, `berlaku_sampai`, `status_aktif`) VALUES
(1, 'HEMAT10', 'persen', 10, 50, '2027-12-31', 1),
(2, 'POTONG5K', 'flat', 5000, 30, '2027-12-31', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_detail_trx` (`transaksi_id`),
  ADD KEY `fk_detail_product` (`product_id`);

--
-- Indexes for table `dummy_players`
--
ALTER TABLE `dummy_players`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_dummy_game` (`game_id`);

--
-- Indexes for table `games`
--
ALTER TABLE `games`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `point_histories`
--
ALTER TABLE `point_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_poin_user` (`user_id`),
  ADD KEY `fk_poin_trx` (`transaksi_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_products_game` (`game_id`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_invoice` (`kode_invoice`),
  ADD KEY `fk_trx_user` (`user_id`),
  ADD KEY `fk_trx_game` (`game_id`),
  ADD KEY `fk_trx_voucher` (`voucher_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `vouchers`
--
ALTER TABLE `vouchers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dummy_players`
--
ALTER TABLE `dummy_players`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `games`
--
ALTER TABLE `games`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `point_histories`
--
ALTER TABLE `point_histories`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vouchers`
--
ALTER TABLE `vouchers`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD CONSTRAINT `fk_detail_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_trx` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `dummy_players`
--
ALTER TABLE `dummy_players`
  ADD CONSTRAINT `fk_dummy_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `point_histories`
--
ALTER TABLE `point_histories`
  ADD CONSTRAINT `fk_poin_trx` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_poin_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `fk_trx_game` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_trx_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_trx_voucher` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
