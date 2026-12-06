-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 06, 2026 at 02:11 AM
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
-- Database: `campora`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `ID_Admin` int NOT NULL,
  `Nama_Admin` varchar(100) NOT NULL,
  `Username` varchar(100) NOT NULL,
  `Email` varchar(50) NOT NULL,
  `No_Telepon` varchar(20) NOT NULL,
  `Password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `akun`
--

CREATE TABLE `akun` (
  `ID_Akun` int NOT NULL,
  `Kode_Akun` varchar(10) NOT NULL,
  `Nama_Akun` varchar(100) NOT NULL,
  `Jenis_Laporan` varchar(50) NOT NULL,
  `Saldo_Normal` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `akun`
--

INSERT INTO `akun` (`ID_Akun`, `Kode_Akun`, `Nama_Akun`, `Jenis_Laporan`, `Saldo_Normal`) VALUES
(1, '101', 'Kas', 'Neraca', 'Debit'),
(2, '102', 'Bank/QRIS', 'Neraca', 'Debit'),
(3, '103', 'Persediaan Barang Dagang', 'Neraca', 'Debit'),
(4, '104', 'Peralatan Toko', 'Neraca', 'Debit'),
(5, '201', 'Utang Usaha', 'Neraca', 'Kredit'),
(6, '301', 'Modal Pemilik', 'Neraca', 'Kredit'),
(7, '302', 'Prive', 'Neraca', 'Debit'),
(8, '401', 'Penjualan', 'Laba Rugi', 'Kredit'),
(9, '402', 'Pendapatan Lain-lain', 'Laba Rugi', 'Kredit'),
(10, '501', 'Harga Pokok Penjualan', 'Laba Rugi', 'Debit'),
(11, '502', 'Beban Listrik dan Air', 'Laba Rugi', 'Debit'),
(12, '503', 'Beban Administrasi QRIS', 'Laba Rugi', 'Debit'),
(13, '504', 'Beban Perlengkapan', 'Laba Rugi', 'Debit'),
(14, '505', 'Beban lainnya', 'Laba Rugi', 'Debit');

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `ID_Barang` int NOT NULL,
  `ID_Kategori` int NOT NULL,
  `Kode_Barang` varchar(30) NOT NULL,
  `Nama_Barang` varchar(50) NOT NULL,
  `Harga_Jual` decimal(15,2) NOT NULL,
  `Stock` int NOT NULL,
  `Gambar` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`ID_Barang`, `ID_Kategori`, `Kode_Barang`, `Nama_Barang`, `Harga_Jual`, `Stock`, `Gambar`) VALUES
(4, 1, 'TND-001', 'Tenda 2p single layer', '900000.00', 9, 'Assets/Images/produk/produk_6b13d160bb39f7.02028328.jpg'),
(5, 2, 'HDP-001', 'DayPack', '450000.00', 11, 'Assets/Images/produk/produk_6b13d1e0ada959.23614254.jpg'),
(6, 3, 'SB-501', 'Sleeping bag', '2000000.00', 9, 'Assets/Images/produk/produk_6b1435e8e35632.58295298.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `beban`
--

CREATE TABLE `beban` (
  `ID_Beban` int NOT NULL,
  `Nama_Beban` varchar(100) NOT NULL,
  `Keterangan` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `beban`
--

INSERT INTO `beban` (`ID_Beban`, `Nama_Beban`, `Keterangan`) VALUES
(1, 'Beban Listrik dan Air', 'Pembayaran listrik november');

-- --------------------------------------------------------

--
-- Table structure for table `detail_pembelian`
--

CREATE TABLE `detail_pembelian` (
  `ID_Detail_Pembelian` int NOT NULL,
  `ID_Pembelian` int NOT NULL,
  `ID_Barang` int NOT NULL,
  `Subtotal` decimal(15,2) NOT NULL,
  `Harga` decimal(15,2) NOT NULL,
  `Jumlah` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_pembelian`
--

INSERT INTO `detail_pembelian` (`ID_Detail_Pembelian`, `ID_Pembelian`, `ID_Barang`, `Subtotal`, `Harga`, `Jumlah`) VALUES
(4, 7, 4, '7000000.00', '700000.00', 10),
(5, 8, 5, '3960000.00', '330000.00', 12),
(6, 9, 4, '1400000.00', '700000.00', 2),
(7, 10, 6, '15000000.00', '1500000.00', 10);

-- --------------------------------------------------------

--
-- Table structure for table `detail_penjualan`
--

CREATE TABLE `detail_penjualan` (
  `ID_Detail_Penjualan` int NOT NULL,
  `ID_Penjualan` int NOT NULL,
  `ID_Barang` int NOT NULL,
  `Harga_Jual` decimal(15,2) NOT NULL,
  `Jumlah` int NOT NULL,
  `Subtotal` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_penjualan`
--

INSERT INTO `detail_penjualan` (`ID_Detail_Penjualan`, `ID_Penjualan`, `ID_Barang`, `Harga_Jual`, `Jumlah`, `Subtotal`) VALUES
(1, 1, 4, '900000.00', 1, '900000.00'),
(2, 2, 5, '450000.00', 1, '450000.00'),
(3, 3, 4, '900000.00', 1, '900000.00'),
(4, 4, 6, '2000000.00', 1, '2000000.00'),
(5, 5, 4, '900000.00', 1, '900000.00');

-- --------------------------------------------------------

--
-- Table structure for table `jurnal_umum`
--

CREATE TABLE `jurnal_umum` (
  `ID_Jurnal` int NOT NULL,
  `ID_Akun` int NOT NULL,
  `ID_Pembayaran` int DEFAULT NULL,
  `ID_Penerimaan` int DEFAULT NULL,
  `Tanggal_Jurnal` date NOT NULL,
  `Debit` decimal(15,2) NOT NULL,
  `Kredit` decimal(15,2) NOT NULL,
  `Keterangan` text NOT NULL,
  `Reff_Transaksi` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `jurnal_umum`
--

INSERT INTO `jurnal_umum` (`ID_Jurnal`, `ID_Akun`, `ID_Pembayaran`, `ID_Penerimaan`, `Tanggal_Jurnal`, `Debit`, `Kredit`, `Keterangan`, `Reff_Transaksi`) VALUES
(1, 1, NULL, 1, '2026-12-05', '450000.00', '0.00', 'Penjualan melalui POS - Cash', 'PJ-20261205154037'),
(2, 8, NULL, 1, '2026-12-05', '0.00', '450000.00', 'Penjualan melalui POS - Cash', 'PJ-20261205154037'),
(3, 2, NULL, 2, '2026-12-05', '900000.00', '0.00', 'Penjualan melalui POS - QRIS', 'PJ-20261205154308'),
(4, 8, NULL, 2, '2026-12-05', '0.00', '900000.00', 'Penjualan melalui POS - QRIS', 'PJ-20261205154308'),
(5, 3, 1, NULL, '2026-12-05', '1400000.00', '0.00', 'Pembelian persediaan barang dagang', 'AVS-001'),
(6, 1, 1, NULL, '2026-12-05', '0.00', '1400000.00', 'Pembayaran pembelian melalui Cash', 'AVS-001'),
(7, 3, 2, NULL, '2026-12-05', '15000000.00', '0.00', 'Pembelian persediaan barang dagang', 'MES-003'),
(8, 2, 2, NULL, '2026-12-05', '0.00', '15000000.00', 'Pembayaran pembelian melalui QRIS', 'MES-003'),
(9, 11, 3, NULL, '2026-12-08', '100000.00', '0.00', 'Pembayaran listrik november', 'BB-20261205163601'),
(10, 1, 3, NULL, '2026-12-08', '0.00', '100000.00', 'Pembayaran listrik november', 'BB-20261205163601'),
(11, 1, NULL, 3, '2026-12-05', '2000000.00', '0.00', 'Penjualan melalui POS - Cash', 'PJ-20261205165138'),
(12, 8, NULL, 3, '2026-12-05', '0.00', '2000000.00', 'Penjualan melalui POS - Cash', 'PJ-20261205165138'),
(13, 10, NULL, 3, '2026-12-05', '1500000.00', '0.00', 'Pengakuan HPP penjualan', 'PJ-20261205165138'),
(14, 3, NULL, 3, '2026-12-05', '0.00', '1500000.00', 'Pengakuan HPP penjualan', 'PJ-20261205165138'),
(15, 1, NULL, 4, '2026-12-05', '900000.00', '0.00', 'Penjualan melalui POS - Cash', 'PJ-20261205165648'),
(16, 8, NULL, 4, '2026-12-05', '0.00', '900000.00', 'Penjualan melalui POS - Cash', 'PJ-20261205165648'),
(17, 10, NULL, 4, '2026-12-05', '700000.00', '0.00', 'Pengakuan HPP penjualan', 'PJ-20261205165648'),
(18, 3, NULL, 4, '2026-12-05', '0.00', '700000.00', 'Pengakuan HPP penjualan', 'PJ-20261205165648'),
(19, 2, NULL, NULL, '2026-12-05', '20000000.00', '0.00', 'Setoran Modal Awal Pemilik', 'MODAL-AWAL'),
(20, 6, NULL, NULL, '2026-12-05', '0.00', '20000000.00', 'Setoran Modal Awal Pemilik', 'MODAL-AWAL');

-- --------------------------------------------------------

--
-- Table structure for table `kategori_barang`
--

CREATE TABLE `kategori_barang` (
  `ID_Kategori` int NOT NULL,
  `Nama_Kategori` varchar(100) NOT NULL,
  `Deskripsi_Kategori` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kategori_barang`
--

INSERT INTO `kategori_barang` (`ID_Kategori`, `Nama_Kategori`, `Deskripsi_Kategori`) VALUES
(1, 'Tenda', 'Perlengkapan tempat berlindung untuk kegiatan camping'),
(2, 'Bag', 'Tas untuk membawa perlengkapan outdoor'),
(3, 'Alat tidur', 'Perlengkapan tidur untuk kegiatan camping'),
(4, 'Alat masak', 'Peralatan memasak untuk kegiatan outdoor'),
(5, 'Penerangan', 'Peralatan penerangan untuk kegiatan outdoor'),
(6, 'Sepatu', 'Alas kaki untuk kegiatan outdoor dan pendakian'),
(7, 'Lainnya', 'Perlengkapan outdoor lainnya');

-- --------------------------------------------------------

--
-- Table structure for table `pelanggan`
--

CREATE TABLE `pelanggan` (
  `ID_Pelanggan` int NOT NULL,
  `Nama_Pelanggan` varchar(100) NOT NULL,
  `Alamat` text NOT NULL,
  `Email` varchar(50) NOT NULL,
  `No_Telepon` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pelanggan`
--

INSERT INTO `pelanggan` (`ID_Pelanggan`, `Nama_Pelanggan`, `Alamat`, `Email`, `No_Telepon`) VALUES
(1, 'Pembeli Umum', '-', '-', '-');

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `ID_Pembayaran` int NOT NULL,
  `ID_Pembelian` int DEFAULT NULL,
  `ID_Beban` int DEFAULT NULL,
  `Tanggal_Pembayaran` date NOT NULL,
  `Jumlah_Pembayaran` decimal(15,2) NOT NULL,
  `Metode_Pembayaran` varchar(30) NOT NULL,
  `Status_Pembayaran` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`ID_Pembayaran`, `ID_Pembelian`, `ID_Beban`, `Tanggal_Pembayaran`, `Jumlah_Pembayaran`, `Metode_Pembayaran`, `Status_Pembayaran`) VALUES
(1, 9, NULL, '2026-12-05', '1400000.00', 'Cash', 'Lunas'),
(2, 10, NULL, '2026-12-05', '15000000.00', 'QRIS', 'Lunas'),
(3, NULL, 1, '2026-12-08', '100000.00', 'Cash', 'Lunas');

-- --------------------------------------------------------

--
-- Table structure for table `pembelian`
--

CREATE TABLE `pembelian` (
  `ID_Pembelian` int NOT NULL,
  `ID_Supplier` int NOT NULL,
  `Nomor_Faktur` varchar(50) NOT NULL,
  `Tanggal_Pembelian` date NOT NULL,
  `Status_Pembelian` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pembelian`
--

INSERT INTO `pembelian` (`ID_Pembelian`, `ID_Supplier`, `Nomor_Faktur`, `Tanggal_Pembelian`, `Status_Pembelian`) VALUES
(7, 1, 'AVS-001', '2026-12-05', 'Diterima'),
(8, 3, 'MES-003', '2026-12-05', 'Diterima'),
(9, 1, 'AVS-001', '2026-12-05', 'Diterima'),
(10, 3, 'MES-003', '2026-12-05', 'Diterima');

-- --------------------------------------------------------

--
-- Table structure for table `penerimaan_uang`
--

CREATE TABLE `penerimaan_uang` (
  `ID_Penerimaan` int NOT NULL,
  `ID_Penjualan` int NOT NULL,
  `Metode_Penerimaan` varchar(30) NOT NULL,
  `Jumlah_Penerimaan` decimal(15,2) NOT NULL,
  `Tanggal_Penerimaan` date NOT NULL,
  `Jumlah` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `penerimaan_uang`
--

INSERT INTO `penerimaan_uang` (`ID_Penerimaan`, `ID_Penjualan`, `Metode_Penerimaan`, `Jumlah_Penerimaan`, `Tanggal_Penerimaan`, `Jumlah`) VALUES
(1, 2, 'Cash', '450000.00', '2026-12-05', 1),
(2, 3, 'QRIS', '900000.00', '2026-12-05', 1),
(3, 4, 'Cash', '2000000.00', '2026-12-05', 1),
(4, 5, 'Cash', '900000.00', '2026-12-05', 1);

-- --------------------------------------------------------

--
-- Table structure for table `penjualan`
--

CREATE TABLE `penjualan` (
  `ID_Penjualan` int NOT NULL,
  `ID_Pelanggan` int NOT NULL,
  `Tanggal_Penjualan` date NOT NULL,
  `Status_Penjualan` varchar(30) NOT NULL,
  `Nomor_Faktur` varchar(50) NOT NULL,
  `Metode_Pembayaran` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `penjualan`
--

INSERT INTO `penjualan` (`ID_Penjualan`, `ID_Pelanggan`, `Tanggal_Penjualan`, `Status_Penjualan`, `Nomor_Faktur`, `Metode_Pembayaran`) VALUES
(1, 1, '2026-12-05', 'Selesai', 'PJ-20261205102602', 'QRIS'),
(2, 1, '2026-12-05', 'Selesai', 'PJ-20261205154037', 'Cash'),
(3, 1, '2026-12-05', 'Selesai', 'PJ-20261205154308', 'QRIS'),
(4, 1, '2026-12-05', 'Selesai', 'PJ-20261205165138', 'Cash'),
(5, 1, '2026-12-05', 'Selesai', 'PJ-20261205165648', 'Cash');

-- --------------------------------------------------------

--
-- Table structure for table `supplier`
--

CREATE TABLE `supplier` (
  `ID_Supplier` int NOT NULL,
  `Nama_Supplier` varchar(50) NOT NULL,
  `Alamat` text NOT NULL,
  `Email` varchar(50) NOT NULL,
  `No_Telepon` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `supplier`
--

INSERT INTO `supplier` (`ID_Supplier`, `Nama_Supplier`, `Alamat`, `Email`, `No_Telepon`) VALUES
(1, 'Adventure Supply', 'Jl. Raya Bandung No. 10', 'adventuresupply@gmail.com', '081234567801'),
(2, 'Outdoor Gear Indonesia', 'Jl. Cibiru No. 25', 'outdoorgear@gmail.com', '081234567802'),
(3, 'Mountain Equipment Store', 'Jl. Setiabudi No. 18', 'mountainequipment@gmail.com', '081234567803'),
(4, 'Campers Adventure', 'Jl. Dipatiukur No. 35', 'campersadventure@gmail.com', '081234567804'),
(5, 'Nature Equipment', 'Jl. Buah Batu No. 42', 'natureequipment@gmail.com', '081234567805');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`ID_Admin`);

--
-- Indexes for table `akun`
--
ALTER TABLE `akun`
  ADD PRIMARY KEY (`ID_Akun`);

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`ID_Barang`),
  ADD KEY `fk_barang_kategori` (`ID_Kategori`);

--
-- Indexes for table `beban`
--
ALTER TABLE `beban`
  ADD PRIMARY KEY (`ID_Beban`);

--
-- Indexes for table `detail_pembelian`
--
ALTER TABLE `detail_pembelian`
  ADD PRIMARY KEY (`ID_Detail_Pembelian`),
  ADD KEY `fk_detail_pembelian` (`ID_Pembelian`),
  ADD KEY `fk_detail_pembelian_barang` (`ID_Barang`);

--
-- Indexes for table `detail_penjualan`
--
ALTER TABLE `detail_penjualan`
  ADD PRIMARY KEY (`ID_Detail_Penjualan`),
  ADD KEY `fk_detail_penjualan` (`ID_Penjualan`),
  ADD KEY `fk_detail_penjualan_barang` (`ID_Barang`);

--
-- Indexes for table `jurnal_umum`
--
ALTER TABLE `jurnal_umum`
  ADD PRIMARY KEY (`ID_Jurnal`),
  ADD KEY `fk_jurnal_akun` (`ID_Akun`),
  ADD KEY `fk_jurnal_pembayaran` (`ID_Pembayaran`),
  ADD KEY `fk_jurnal_penerimaan` (`ID_Penerimaan`);

--
-- Indexes for table `kategori_barang`
--
ALTER TABLE `kategori_barang`
  ADD PRIMARY KEY (`ID_Kategori`);

--
-- Indexes for table `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`ID_Pelanggan`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`ID_Pembayaran`),
  ADD KEY `fk_pembayaran_pembelian` (`ID_Pembelian`),
  ADD KEY `fk_pembayaran_beban` (`ID_Beban`);

--
-- Indexes for table `pembelian`
--
ALTER TABLE `pembelian`
  ADD PRIMARY KEY (`ID_Pembelian`),
  ADD KEY `fk_pembelian_supplier` (`ID_Supplier`);

--
-- Indexes for table `penerimaan_uang`
--
ALTER TABLE `penerimaan_uang`
  ADD PRIMARY KEY (`ID_Penerimaan`),
  ADD KEY `fk_penerimaan_penjualan` (`ID_Penjualan`);

--
-- Indexes for table `penjualan`
--
ALTER TABLE `penjualan`
  ADD PRIMARY KEY (`ID_Penjualan`),
  ADD KEY `fk_penjualan_pelanggan` (`ID_Pelanggan`);

--
-- Indexes for table `supplier`
--
ALTER TABLE `supplier`
  ADD PRIMARY KEY (`ID_Supplier`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `ID_Admin` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `akun`
--
ALTER TABLE `akun`
  MODIFY `ID_Akun` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `barang`
--
ALTER TABLE `barang`
  MODIFY `ID_Barang` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `beban`
--
ALTER TABLE `beban`
  MODIFY `ID_Beban` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `detail_pembelian`
--
ALTER TABLE `detail_pembelian`
  MODIFY `ID_Detail_Pembelian` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `detail_penjualan`
--
ALTER TABLE `detail_penjualan`
  MODIFY `ID_Detail_Penjualan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `jurnal_umum`
--
ALTER TABLE `jurnal_umum`
  MODIFY `ID_Jurnal` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `kategori_barang`
--
ALTER TABLE `kategori_barang`
  MODIFY `ID_Kategori` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `pelanggan`
--
ALTER TABLE `pelanggan`
  MODIFY `ID_Pelanggan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `ID_Pembayaran` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `pembelian`
--
ALTER TABLE `pembelian`
  MODIFY `ID_Pembelian` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `penerimaan_uang`
--
ALTER TABLE `penerimaan_uang`
  MODIFY `ID_Penerimaan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `penjualan`
--
ALTER TABLE `penjualan`
  MODIFY `ID_Penjualan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `supplier`
--
ALTER TABLE `supplier`
  MODIFY `ID_Supplier` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `barang`
--
ALTER TABLE `barang`
  ADD CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`ID_Kategori`) REFERENCES `kategori_barang` (`ID_Kategori`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `detail_pembelian`
--
ALTER TABLE `detail_pembelian`
  ADD CONSTRAINT `fk_detail_pembelian` FOREIGN KEY (`ID_Pembelian`) REFERENCES `pembelian` (`ID_Pembelian`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_pembelian_barang` FOREIGN KEY (`ID_Barang`) REFERENCES `barang` (`ID_Barang`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `detail_penjualan`
--
ALTER TABLE `detail_penjualan`
  ADD CONSTRAINT `fk_detail_penjualan` FOREIGN KEY (`ID_Penjualan`) REFERENCES `penjualan` (`ID_Penjualan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_penjualan_barang` FOREIGN KEY (`ID_Barang`) REFERENCES `barang` (`ID_Barang`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `jurnal_umum`
--
ALTER TABLE `jurnal_umum`
  ADD CONSTRAINT `fk_jurnal_akun` FOREIGN KEY (`ID_Akun`) REFERENCES `akun` (`ID_Akun`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_jurnal_pembayaran` FOREIGN KEY (`ID_Pembayaran`) REFERENCES `pembayaran` (`ID_Pembayaran`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_jurnal_penerimaan` FOREIGN KEY (`ID_Penerimaan`) REFERENCES `penerimaan_uang` (`ID_Penerimaan`);

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `fk_pembayaran_beban` FOREIGN KEY (`ID_Beban`) REFERENCES `beban` (`ID_Beban`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pembayaran_pembelian` FOREIGN KEY (`ID_Pembelian`) REFERENCES `pembelian` (`ID_Pembelian`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `pembelian`
--
ALTER TABLE `pembelian`
  ADD CONSTRAINT `fk_pembelian_supplier` FOREIGN KEY (`ID_Supplier`) REFERENCES `supplier` (`ID_Supplier`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `penerimaan_uang`
--
ALTER TABLE `penerimaan_uang`
  ADD CONSTRAINT `fk_penerimaan_penjualan` FOREIGN KEY (`ID_Penjualan`) REFERENCES `penjualan` (`ID_Penjualan`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `penjualan`
--
ALTER TABLE `penjualan`
  ADD CONSTRAINT `fk_penjualan_pelanggan` FOREIGN KEY (`ID_Pelanggan`) REFERENCES `pelanggan` (`ID_Pelanggan`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
