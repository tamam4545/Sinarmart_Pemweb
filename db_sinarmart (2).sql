-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 04, 2026 at 01:19 AM
-- Server version: 10.4.32-MariaDB-log
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_sinarmart`
--

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `kode` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `kategori` varchar(50) NOT NULL,
  `satuan` varchar(30) NOT NULL,
  `harga_beli` decimal(12,2) NOT NULL,
  `harga_jual` decimal(12,2) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `stok_minimum` int(11) NOT NULL DEFAULT 0,
  `aktif` tinyint(1) NOT NULL DEFAULT 1
) ;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`kode`, `nama`, `kategori`, `satuan`, `harga_beli`, `harga_jual`, `stok`, `stok_minimum`, `aktif`) VALUES
('B001', 'Beras 5 kg', 'Sembako', 'kantong', 62000.00, 68000.00, 40, 10, 1),
('B002', 'Minyak 1 L', 'Sembako', 'botol', 16000.00, 18000.00, 60, 15, 1),
('B003', 'Teh Botol', 'Minuman', 'botol', 3800.00, 5000.00, 120, 24, 1),
('B004', 'Air Mineral 600 ml', 'Minuman', 'botol', 2000.00, 3000.00, 10, 24, 1),
('B005', 'Gula 1 kg', 'Sembako', 'kantong', 14000.00, 16000.00, 8, 12, 1);

--
-- Triggers `barang`
--
DELIMITER $$
CREATE TRIGGER `tg_barang_au` AFTER UPDATE ON `barang` FOR EACH ROW BEGIN
  IF NOT (OLD.harga_beli <=> NEW.harga_beli AND OLD.harga_jual <=> NEW.harga_jual) THEN
    INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
    VALUES (@pengguna_id, 'barang', 'UBAH_HARGA',
            CONCAT('beli=', OLD.harga_beli, ';jual=', OLD.harga_jual),
            CONCAT('beli=', NEW.harga_beli, ';jual=', NEW.harga_jual),
            @alasan_ubah);
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `detail_penerimaan`
--

CREATE TABLE `detail_penerimaan` (
  `id` int(11) NOT NULL,
  `penerimaan_id` int(11) NOT NULL,
  `kode_barang` varchar(20) NOT NULL,
  `jumlah_faktur` int(11) NOT NULL,
  `jumlah_baik` int(11) NOT NULL DEFAULT 0,
  `jumlah_rusak` int(11) NOT NULL DEFAULT 0,
  `catatan` text DEFAULT NULL
) ;

--
-- Dumping data for table `detail_penerimaan`
--

INSERT INTO `detail_penerimaan` (`id`, `penerimaan_id`, `kode_barang`, `jumlah_faktur`, `jumlah_baik`, `jumlah_rusak`, `catatan`) VALUES
(1, 1, 'B004', 24, 22, 2, '2 botol penyok');

-- --------------------------------------------------------

--
-- Table structure for table `detail_transaksi`
--

CREATE TABLE `detail_transaksi` (
  `id` int(11) NOT NULL,
  `transaksi_id` int(11) NOT NULL,
  `kode_barang` varchar(20) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga_satuan` decimal(12,2) NOT NULL,
  `harga_beli` decimal(12,2) NOT NULL
) ;

--
-- Dumping data for table `detail_transaksi`
--

INSERT INTO `detail_transaksi` (`id`, `transaksi_id`, `kode_barang`, `jumlah`, `harga_satuan`, `harga_beli`) VALUES
(1, 1, 'B001', 1, 68000.00, 62000.00),
(2, 1, 'B002', 2, 18000.00, 16000.00),
(3, 1, 'B003', 3, 5000.00, 3800.00),
(4, 2, 'B001', 1, 68000.00, 62000.00),
(5, 2, 'B002', 2, 18000.00, 16000.00),
(6, 2, 'B003', 3, 5000.00, 3800.00);

-- --------------------------------------------------------

--
-- Table structure for table `jejak_perubahan`
--

CREATE TABLE `jejak_perubahan` (
  `id` int(11) NOT NULL,
  `waktu` datetime NOT NULL DEFAULT current_timestamp(),
  `pengguna_id` int(11) NOT NULL,
  `tabel` varchar(50) NOT NULL,
  `aksi` varchar(50) NOT NULL,
  `nilai_lama` text DEFAULT NULL,
  `nilai_baru` text DEFAULT NULL,
  `alasan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pemasok`
--

CREATE TABLE `pemasok` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `kontak` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pemasok`
--

INSERT INTO `pemasok` (`id`, `nama`, `kontak`) VALUES
(1, 'CV Tirta Makmur', '0812-0000-0001');

-- --------------------------------------------------------

--
-- Table structure for table `penerimaan`
--

CREATE TABLE `penerimaan` (
  `id` int(11) NOT NULL,
  `no_faktur` varchar(50) NOT NULL,
  `pemasok_id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `status_verifikasi` enum('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `status_bayar` enum('tunai','utang') NOT NULL,
  `jatuh_tempo` date DEFAULT NULL,
  `dibuat_oleh` int(11) NOT NULL,
  `diverifikasi_oleh` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `penerimaan`
--

INSERT INTO `penerimaan` (`id`, `no_faktur`, `pemasok_id`, `tanggal`, `status_verifikasi`, `status_bayar`, `jatuh_tempo`, `dibuat_oleh`, `diverifikasi_oleh`) VALUES
(1, 'FKT-20261205-001', 1, '2026-12-05', 'menunggu', 'utang', '2026-12-19', 3, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `peran` enum('pemilik','kasir','admin_gudang','pemasok') NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id`, `nama`, `username`, `password_hash`, `peran`, `aktif`) VALUES
(1, 'Pemilik', 'pemilik', 'ce6a7ecb9ee3c6d2b1c1d77fca97eb3afcd8aa8e226dfb2b71895c33a9888c97', 'pemilik', 1),
(2, 'Rina', 'rina', 'ce6a7ecb9ee3c6d2b1c1d77fca97eb3afcd8aa8e226dfb2b71895c33a9888c97', 'kasir', 1),
(3, 'Admin Gudang', 'admin_gudang', 'ce6a7ecb9ee3c6d2b1c1d77fca97eb3afcd8aa8e226dfb2b71895c33a9888c97', 'admin_gudang', 1),
(6, 'Pemasok', 'pemasok', 'ce6a7ecb9ee3c6d2b1c1d77fca97eb3afcd8aa8e226dfb2b71895c33a9888c97', 'pemasok', 1);

-- --------------------------------------------------------

--
-- Table structure for table `retur`
--

CREATE TABLE `retur` (
  `id` int(11) NOT NULL,
  `no_retur` varchar(50) NOT NULL,
  `transaksi_id` int(11) NOT NULL,
  `kode_barang` varchar(20) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `alasan` text NOT NULL,
  `tindakan` enum('uang_kembali','tukar_barang') NOT NULL,
  `layak_jual` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `disetujui_oleh` int(11) DEFAULT NULL
) ;

--
-- Dumping data for table `retur`
--

INSERT INTO `retur` (`id`, `no_retur`, `transaksi_id`, `kode_barang`, `jumlah`, `alasan`, `tindakan`, `layak_jual`, `status`, `disetujui_oleh`) VALUES
(1, 'RTR-20261206-0001', 1, 'B003', 1, 'Botol bocor', 'uang_kembali', 0, 'menunggu', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `shift`
--

CREATE TABLE `shift` (
  `id` int(11) NOT NULL,
  `kasir_id` int(11) NOT NULL,
  `waktu_buka` datetime NOT NULL,
  `waktu_tutup` datetime DEFAULT NULL,
  `modal_awal` decimal(12,2) NOT NULL,
  `uang_fisik` decimal(12,2) DEFAULT NULL,
  `selisih` decimal(12,2) DEFAULT NULL,
  `terkunci` tinyint(1) NOT NULL DEFAULT 0,
  `catatan_klarifikasi` text DEFAULT NULL
) ;

--
-- Dumping data for table `shift`
--

INSERT INTO `shift` (`id`, `kasir_id`, `waktu_buka`, `waktu_tutup`, `modal_awal`, `uang_fisik`, `selisih`, `terkunci`, `catatan_klarifikasi`) VALUES
(1, 2, '2026-12-05 07:00:00', NULL, 200000.00, NULL, NULL, 0, 'Catatan laci: \"ambil Rp5.000\" tanpa waktu, tujuan,\n     dan persetujuan pemilik');

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id` int(11) NOT NULL,
  `no_transaksi` varchar(50) NOT NULL,
  `kunci_idempoten` varchar(100) DEFAULT NULL,
  `shift_id` int(11) NOT NULL,
  `waktu` datetime NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `diskon` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL,
  `metode_bayar` enum('tunai','qris','transfer') NOT NULL,
  `nominal_bayar` decimal(12,2) NOT NULL,
  `kembalian` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('lunas','diduga_duplikat') NOT NULL DEFAULT 'lunas'
) ;

--
-- Dumping data for table `transaksi`
--

INSERT INTO `transaksi` (`id`, `no_transaksi`, `kunci_idempoten`, `shift_id`, `waktu`, `subtotal`, `diskon`, `total`, `metode_bayar`, `nominal_bayar`, `kembalian`, `status`) VALUES
(1, 'TRX-20261205-0007', 'KUNCI-RINA-0007', 1, '2026-12-05 09:41:00', 119000.00, 5950.00, 113050.00, 'tunai', 120000.00, 6950.00, 'lunas'),
(2, 'TRX-20261205-0008', NULL, 1, '2026-12-05 09:42:00', 119000.00, 5950.00, 113050.00, 'tunai', 120000.00, 6950.00, 'lunas');

--
-- Triggers `transaksi`
--
DELIMITER $$
CREATE TRIGGER `tg_transaksi_bd` BEFORE DELETE ON `transaksi` FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transaksi tidak boleh dihapus';
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `tg_transaksi_bu` BEFORE UPDATE ON `transaksi` FOR EACH ROW BEGIN
  IF NOT (OLD.status = 'lunas' AND NEW.status = 'diduga_duplikat'
          AND NEW.no_transaksi <=> OLD.no_transaksi
          AND NEW.kunci_idempoten <=> OLD.kunci_idempoten
          AND NEW.shift_id <=> OLD.shift_id
          AND NEW.waktu <=> OLD.waktu
          AND NEW.subtotal <=> OLD.subtotal
          AND NEW.diskon <=> OLD.diskon
          AND NEW.total <=> OLD.total
          AND NEW.metode_bayar <=> OLD.metode_bayar
          AND NEW.nominal_bayar <=> OLD.nominal_bayar
          AND NEW.kembalian <=> OLD.kembalian) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transaksi lunas tidak boleh diubah; koreksi melalui retur';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `role` enum('kasir','admin_gudang','pemilik') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`kode`);

--
-- Indexes for table `detail_penerimaan`
--
ALTER TABLE `detail_penerimaan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `penerimaan_id` (`penerimaan_id`),
  ADD KEY `kode_barang` (`kode_barang`);

--
-- Indexes for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `transaksi_id` (`transaksi_id`),
  ADD KEY `kode_barang` (`kode_barang`);

--
-- Indexes for table `jejak_perubahan`
--
ALTER TABLE `jejak_perubahan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pengguna_id` (`pengguna_id`);

--
-- Indexes for table `pemasok`
--
ALTER TABLE `pemasok`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `penerimaan`
--
ALTER TABLE `penerimaan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_faktur` (`no_faktur`),
  ADD KEY `pemasok_id` (`pemasok_id`),
  ADD KEY `dibuat_oleh` (`dibuat_oleh`),
  ADD KEY `diverifikasi_oleh` (`diverifikasi_oleh`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `retur`
--
ALTER TABLE `retur`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_retur` (`no_retur`),
  ADD KEY `transaksi_id` (`transaksi_id`),
  ADD KEY `kode_barang` (`kode_barang`),
  ADD KEY `disetujui_oleh` (`disetujui_oleh`);

--
-- Indexes for table `shift`
--
ALTER TABLE `shift`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kasir_id` (`kasir_id`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_transaksi` (`no_transaksi`),
  ADD UNIQUE KEY `kunci_idempoten` (`kunci_idempoten`),
  ADD KEY `shift_id` (`shift_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `detail_penerimaan`
--
ALTER TABLE `detail_penerimaan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jejak_perubahan`
--
ALTER TABLE `jejak_perubahan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pemasok`
--
ALTER TABLE `pemasok`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `penerimaan`
--
ALTER TABLE `penerimaan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `retur`
--
ALTER TABLE `retur`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shift`
--
ALTER TABLE `shift`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_penerimaan`
--
ALTER TABLE `detail_penerimaan`
  ADD CONSTRAINT `detail_penerimaan_ibfk_1` FOREIGN KEY (`penerimaan_id`) REFERENCES `penerimaan` (`id`),
  ADD CONSTRAINT `detail_penerimaan_ibfk_2` FOREIGN KEY (`kode_barang`) REFERENCES `barang` (`kode`);

--
-- Constraints for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD CONSTRAINT `detail_transaksi_ibfk_1` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`),
  ADD CONSTRAINT `detail_transaksi_ibfk_2` FOREIGN KEY (`kode_barang`) REFERENCES `barang` (`kode`);

--
-- Constraints for table `jejak_perubahan`
--
ALTER TABLE `jejak_perubahan`
  ADD CONSTRAINT `jejak_perubahan_ibfk_1` FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`);

--
-- Constraints for table `penerimaan`
--
ALTER TABLE `penerimaan`
  ADD CONSTRAINT `penerimaan_ibfk_1` FOREIGN KEY (`pemasok_id`) REFERENCES `pemasok` (`id`),
  ADD CONSTRAINT `penerimaan_ibfk_2` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id`),
  ADD CONSTRAINT `penerimaan_ibfk_3` FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `pengguna` (`id`);

--
-- Constraints for table `retur`
--
ALTER TABLE `retur`
  ADD CONSTRAINT `retur_ibfk_1` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`),
  ADD CONSTRAINT `retur_ibfk_2` FOREIGN KEY (`kode_barang`) REFERENCES `barang` (`kode`),
  ADD CONSTRAINT `retur_ibfk_3` FOREIGN KEY (`disetujui_oleh`) REFERENCES `pengguna` (`id`);

--
-- Constraints for table `shift`
--
ALTER TABLE `shift`
  ADD CONSTRAINT `shift_ibfk_1` FOREIGN KEY (`kasir_id`) REFERENCES `pengguna` (`id`);

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`shift_id`) REFERENCES `shift` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
