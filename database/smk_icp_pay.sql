-- ============================================================
-- DATABASE: smk_icp_pay
-- SMK ICP PAY - Sistem Pembayaran SPP
-- SMK Insan Cendekia Parung Panjang
-- ============================================================
--
-- Import file ini melalui phpMyAdmin.
-- Akun demo (semua password: admin123):
-- admin, petugas, 24050101 sampai 24050110
--
-- Perbaikan dari naskah SQL sumber: penulisan sintaks SQL dan hash
-- password disahkan agar dapat langsung diimpor dan diverifikasi
-- oleh password_verify(). Struktur tabel tidak diubah.
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `smk_icp_pay`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `smk_icp_pay`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `pembayaran_spp`;
DROP TABLE IF EXISTS `tarif_spp`;
DROP TABLE IF EXISTS `siswa`;
DROP TABLE IF EXISTS `kelas`;
DROP TABLE IF EXISTS `tahun_ajaran`;
DROP TABLE IF EXISTS `jurusan`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `pengaturan`;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- TABEL: pengaturan
-- ============================================================
CREATE TABLE `pengaturan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_sekolah` varchar(255) NOT NULL DEFAULT 'SMK Insan Cendekia Parung Panjang',
  `npsn` varchar(20) DEFAULT '69987654',
  `alamat` text DEFAULT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `website` varchar(100) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `kepala_sekolah` varchar(100) DEFAULT NULL,
  `nip_kepala_sekolah` varchar(30) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `pengaturan`
(`id`, `nama_sekolah`, `npsn`, `alamat`, `telepon`, `email`, `website`, `kepala_sekolah`, `nip_kepala_sekolah`)
VALUES
(1, 'SMK Insan Cendekia Parung Panjang', '69987654', 'Jl. Raya Parung Panjang KM 5, Bogor, Jawa Barat', '(021) 8976 5432', 'info@smkicp.sch.id', 'https://smkicp.sch.id', 'Dr. Ahmad Sudrajat, M.Pd', '196801011990031001');

-- ============================================================
-- TABEL: users
-- ============================================================
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `role` enum('admin','petugas','siswa') NOT NULL DEFAULT 'petugas',
  `foto` varchar(255) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Password seluruh akun di bawah ini adalah: admin123
INSERT INTO `users`
(`id`, `username`, `password`, `nama`, `email`, `role`, `status`)
VALUES
(1, 'admin', '$2y$10$u7H/Pr27Vb9SnqCmbISCvOGuzSx7Abka23tSrICt2KC8yzGyz6Eue', 'Admin Bendahara', 'admin@smkicp.sch.id', 'admin', 'aktif'),
(2, 'petugas', '$2y$10$u7H/Pr27Vb9SnqCmbISCvOGuzSx7Abka23tSrICt2KC8yzGyz6Eue', 'Petugas SPP', 'petugas@smkicp.sch.id', 'petugas', 'aktif');

-- ============================================================
-- TABEL: jurusan
-- ============================================================
CREATE TABLE `jurusan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode_jurusan` varchar(10) NOT NULL,
  `nama_jurusan` varchar(100) NOT NULL,
  `singkatan` varchar(10) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode_jurusan` (`kode_jurusan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `jurusan` (`id`, `kode_jurusan`, `nama_jurusan`, `singkatan`, `status`) VALUES
(1, 'RPL', 'Rekayasa Perangkat Lunak', 'RPL', 'aktif'),
(2, 'TKJ', 'Teknik Jaringan Komputer', 'TKJ', 'aktif'),
(3, 'MM', 'Multimedia', 'MM', 'aktif'),
(4, 'AK', 'Akuntansi', 'AK', 'aktif'),
(5, 'AKL', 'Akuntansi dan Keuangan Lembaga', 'AKL', 'aktif'),
(6, 'MP', 'Manajemen Perkantoran', 'MP', 'aktif');

-- ============================================================
-- TABEL: tahun_ajaran
-- ============================================================
CREATE TABLE `tahun_ajaran` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tahun_ajaran` varchar(20) NOT NULL,
  `semester` enum('ganjil','genap') NOT NULL DEFAULT 'ganjil',
  `tanggal_mulai` date DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'nonaktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `tahun_ajaran` (`id`, `tahun_ajaran`, `semester`, `tanggal_mulai`, `tanggal_selesai`, `status`) VALUES
(1, '2024/2025', 'ganjil', '2024-07-01', '2024-12-31', 'aktif'),
(2, '2024/2025', 'genap', '2025-01-01', '2025-06-30', 'nonaktif'),
(3, '2023/2024', 'ganjil', '2023-07-01', '2023-12-31', 'nonaktif'),
(4, '2023/2024', 'genap', '2024-01-01', '2024-06-30', 'nonaktif');

-- ============================================================
-- TABEL: kelas
-- ============================================================
CREATE TABLE `kelas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_kelas` varchar(50) NOT NULL,
  `tingkat` enum('X','XI','XII') NOT NULL,
  `id_jurusan` int(11) NOT NULL,
  `id_tahun_ajaran` int(11) NOT NULL,
  `wali_kelas` varchar(100) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `id_jurusan` (`id_jurusan`),
  KEY `id_tahun_ajaran` (`id_tahun_ajaran`),
  CONSTRAINT `kelas_ibfk_1` FOREIGN KEY (`id_jurusan`) REFERENCES `jurusan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `kelas_ibfk_2` FOREIGN KEY (`id_tahun_ajaran`) REFERENCES `tahun_ajaran` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `kelas`
(`id`, `nama_kelas`, `tingkat`, `id_jurusan`, `id_tahun_ajaran`, `wali_kelas`, `status`) VALUES
(1, 'XII RPL 1', 'XII', 1, 1, 'Budi Santoso, S.Kom', 'aktif'),
(2, 'XII TKJ 1', 'XII', 2, 1, 'Dewi Lestari, S.Kom', 'aktif'),
(3, 'XI RPL 1', 'XI', 1, 1, 'Ahmad Fauzi, S.Kom', 'aktif'),
(4, 'XI TKJ 1', 'XI', 2, 1, 'Siti Nurhaliza, S.Kom', 'aktif'),
(5, 'X AKL 1', 'X', 5, 1, 'Rina Wijayanti, S.E', 'aktif'),
(6, 'X MM 1', 'X', 3, 1, 'Yusuf Hidayat, S.E', 'aktif'),
(7, 'XII AKL 1', 'XII', 5, 1, 'Rina Wijayanti, S.E', 'aktif'),
(8, 'XI MM 1', 'XI', 3, 1, 'Yusuf Hidayat, S.E', 'aktif'),
(9, 'X TKJ 1', 'X', 2, 1, 'Dewi Lestari, S.Kom', 'aktif'),
(10, 'X RPL 1', 'X', 1, 1, 'Budi Santoso, S.Kom', 'aktif'),
(11, 'XI RPL 2', 'XI', 1, 1, 'Ahmad Fauzi, S.Kom', 'aktif'),
(12, 'XII MM 1', 'XII', 3, 1, 'Yusuf Hidayat, S.E', 'aktif');

-- ============================================================
-- TABEL: siswa
-- ============================================================
CREATE TABLE `siswa` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nis` varchar(20) NOT NULL,
  `nisn` varchar(20) DEFAULT NULL,
  `nama_siswa` varchar(100) NOT NULL,
  `jenis_kelamin` enum('Laki-laki','Perempuan') NOT NULL,
  `tempat_lahir` varchar(50) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `no_telepon` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `nama_wali` varchar(100) DEFAULT NULL,
  `no_telepon_wali` varchar(20) DEFAULT NULL,
  `id_kelas` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `tanggal_masuk` date DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `status` enum('aktif','nonaktif','lulus','pindah') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nis` (`nis`),
  KEY `id_kelas` (`id_kelas`),
  KEY `id_user` (`id_user`),
  CONSTRAINT `siswa_ibfk_1` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `siswa_ibfk_2` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `users`
(`id`, `username`, `password`, `nama`, `email`, `role`, `status`) VALUES
(3, '24050101', '$2y$10$u7H/Pr27Vb9SnqCmbISCvOGuzSx7Abka23tSrICt2KC8yzGyz6Eue', 'Muhammad Rizky Pratama', 'rizky@smkicp.sch.id', 'siswa', 'aktif'),
(4, '24050102', '$2y$10$u7H/Pr27Vb9SnqCmbISCvOGuzSx7Abka23tSrICt2KC8yzGyz6Eue', 'Nadya Safira', 'nadya@smkicp.sch.id', 'siswa', 'aktif'),
(5, '24050103', '$2y$10$u7H/Pr27Vb9SnqCmbISCvOGuzSx7Abka23tSrICt2KC8yzGyz6Eue', 'Alif Maulana', 'alif@smkicp.sch.id', 'siswa', 'aktif'),
(6, '24050104', '$2y$10$u7H/Pr27Vb9SnqCmbISCvOGuzSx7Abka23tSrICt2KC8yzGyz6Eue', 'Siti Aisyah', 'siti@smkicp.sch.id', 'siswa', 'aktif'),
(7, '24050105', '$2y$10$u7H/Pr27Vb9SnqCmbISCvOGuzSx7Abka23tSrICt2KC8yzGyz6Eue', 'Dimas Febriansyah', 'dimas@smkicp.sch.id', 'siswa', 'aktif'),
(8, '24050106', '$2y$10$u7H/Pr27Vb9SnqCmbISCvOGuzSx7Abka23tSrICt2KC8yzGyz6Eue', 'Alya Putri Andini', 'alya@smkicp.sch.id', 'siswa', 'aktif'),
(9, '24050107', '$2y$10$u7H/Pr27Vb9SnqCmbISCvOGuzSx7Abka23tSrICt2KC8yzGyz6Eue', 'Fachri Ramadhan', 'fachri@smkicp.sch.id', 'siswa', 'aktif'),
(10, '24050108', '$2y$10$u7H/Pr27Vb9SnqCmbISCvOGuzSx7Abka23tSrICt2KC8yzGyz6Eue', 'Putri Anisa Rahma', 'putri@smkicp.sch.id', 'siswa', 'aktif'),
(11, '24050109', '$2y$10$u7H/Pr27Vb9SnqCmbISCvOGuzSx7Abka23tSrICt2KC8yzGyz6Eue', 'Rizky Aprilianto', 'rizkyapr@smkicp.sch.id', 'siswa', 'aktif'),
(12, '24050110', '$2y$10$u7H/Pr27Vb9SnqCmbISCvOGuzSx7Abka23tSrICt2KC8yzGyz6Eue', 'Siti Nurhaliza', 'sitinur@smkicp.sch.id', 'siswa', 'aktif');

INSERT INTO `siswa`
(`id`, `nis`, `nisn`, `nama_siswa`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `alamat`, `no_telepon`, `nama_wali`, `no_telepon_wali`, `id_kelas`, `id_user`, `tanggal_masuk`, `status`) VALUES
(1, '24050101', '0012345601', 'Muhammad Rizky Pratama', 'Laki-laki', 'Bogor', '2007-03-15', 'Jl. Parung Panjang No. 10', '081234567801', 'Ahmad Pratama', '081234567811', 1, 3, '2024-07-15', 'aktif'),
(2, '24050102', '0012345602', 'Nadya Safira', 'Perempuan', 'Jakarta', '2007-05-20', 'Jl. Cibinong No. 5', '081234567802', 'Budi Safira', '081234567812', 4, 4, '2024-07-12', 'aktif'),
(3, '24050103', '0012345603', 'Alif Maulana', 'Laki-laki', 'Tangerang', '2008-01-10', 'Jl. Serpong No. 15', '081234567803', 'Candra Maulana', '081234567813', 10, 5, '2024-07-10', 'aktif'),
(4, '24050104', '0012345604', 'Siti Aisyah', 'Perempuan', 'Bogor', '2007-08-25', 'Jl. Cileungsi No. 8', '081234567804', 'Dedi Aisyah', '081234567814', 12, 6, '2024-07-08', 'aktif'),
(5, '24050105', '0012345605', 'Dimas Febriansyah', 'Laki-laki', 'Depok', '2007-11-02', 'Jl. Depok Raya No. 20', '081234567805', 'Eko Febriansyah', '081234567815', 4, 7, '2024-07-05', 'nonaktif'),
(6, '24050106', '0012345606', 'Alya Putri Andini', 'Perempuan', 'Bogor', '2007-04-18', 'Jl. Bogor Baru No. 12', '081234567806', 'Fajar Andini', '081234567816', 7, 8, '2024-07-03', 'aktif'),
(7, '24050107', '0012345607', 'Fachri Ramadhan', 'Laki-laki', 'Jakarta', '2007-09-30', 'Jl. Ciputat No. 7', '081234567807', 'Gunawan Ramadhan', '081234567817', 11, 9, '2024-07-01', 'aktif'),
(8, '24050108', '0012345608', 'Putri Anisa Rahma', 'Perempuan', 'Tangerang', '2008-02-14', 'Jl. BSD No. 3', '081234567808', 'Hadi Rahma', '081234567818', 9, 10, '2024-06-30', 'aktif'),
(9, '24050109', '0012345609', 'Rizky Aprilianto', 'Laki-laki', 'Bogor', '2007-04-05', 'Jl. Sentul No. 25', '081234567809', 'Irwan Aprilianto', '081234567819', 12, 11, '2024-06-28', 'aktif'),
(10, '24050110', '0012345610', 'Siti Nurhaliza', 'Perempuan', 'Depok', '2008-06-12', 'Jl. Margonda No. 30', '081234567810', 'Joko Nurhaliza', '081234567820', 5, 12, '2024-06-25', 'aktif');

-- ============================================================
-- TABEL: tarif_spp
-- ============================================================
CREATE TABLE `tarif_spp` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_kelas` int(11) DEFAULT NULL,
  `id_jurusan` int(11) DEFAULT NULL,
  `tingkat` enum('X','XI','XII') DEFAULT NULL,
  `id_tahun_ajaran` int(11) NOT NULL,
  `nominal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `keterangan` varchar(255) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `id_kelas` (`id_kelas`),
  KEY `id_jurusan` (`id_jurusan`),
  KEY `id_tahun_ajaran` (`id_tahun_ajaran`),
  CONSTRAINT `tarif_spp_ibfk_1` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tarif_spp_ibfk_2` FOREIGN KEY (`id_jurusan`) REFERENCES `jurusan` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tarif_spp_ibfk_3` FOREIGN KEY (`id_tahun_ajaran`) REFERENCES `tahun_ajaran` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `tarif_spp`
(`id`, `id_kelas`, `id_jurusan`, `tingkat`, `id_tahun_ajaran`, `nominal`, `keterangan`, `status`) VALUES
(1, NULL, NULL, 'XII', 1, 750000.00, 'SPP per bulan', 'aktif'),
(2, NULL, NULL, 'XI', 1, 750000.00, 'SPP per bulan', 'aktif'),
(3, NULL, NULL, 'X', 1, 700000.00, 'SPP per bulan', 'aktif'),
(4, NULL, 3, 'XII', 1, 850000.00, 'Jurusan MM', 'aktif'),
(5, NULL, 4, 'XII', 1, 800000.00, 'Jurusan AK', 'aktif'),
(6, NULL, 2, 'XI', 1, 750000.00, 'Jurusan TKJ', 'aktif'),
(7, NULL, 2, 'X', 1, 700000.00, 'Jurusan TKJ', 'aktif'),
(8, NULL, 1, 'XII', 1, 850000.00, 'Jurusan RPL', 'aktif'),
(9, NULL, 4, 'XI', 1, 750000.00, 'Jurusan AK', 'aktif'),
(10, NULL, 4, 'X', 1, 700000.00, 'Jurusan AK', 'aktif');

-- ============================================================
-- TABEL: pembayaran_spp
-- ============================================================
CREATE TABLE `pembayaran_spp` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_transaksi` varchar(30) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `id_tarif` int(11) NOT NULL,
  `id_tahun_ajaran` int(11) NOT NULL,
  `bulan` varchar(20) NOT NULL,
  `tahun` year NOT NULL,
  `nominal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `denda` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_bayar` decimal(15,2) NOT NULL DEFAULT 0.00,
  `metode_pembayaran` enum('tunai','transfer_bank','qris') NOT NULL DEFAULT 'tunai',
  `bukti_pembayaran` varchar(255) DEFAULT NULL,
  `status` enum('lunas','pending','terlambat','belum_bayar') NOT NULL DEFAULT 'belum_bayar',
  `keterangan` text DEFAULT NULL,
  `id_petugas` int(11) DEFAULT NULL,
  `tanggal_bayar` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `no_transaksi` (`no_transaksi`),
  KEY `id_siswa` (`id_siswa`),
  KEY `id_tarif` (`id_tarif`),
  KEY `id_tahun_ajaran` (`id_tahun_ajaran`),
  KEY `id_petugas` (`id_petugas`),
  CONSTRAINT `pembayaran_spp_ibfk_1` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pembayaran_spp_ibfk_2` FOREIGN KEY (`id_tarif`) REFERENCES `tarif_spp` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pembayaran_spp_ibfk_3` FOREIGN KEY (`id_tahun_ajaran`) REFERENCES `tahun_ajaran` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pembayaran_spp_ibfk_4` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `pembayaran_spp`
(`id`, `no_transaksi`, `id_siswa`, `id_tarif`, `id_tahun_ajaran`, `bulan`, `tahun`, `nominal`, `denda`, `total_bayar`, `metode_pembayaran`, `status`, `keterangan`, `id_petugas`, `tanggal_bayar`) VALUES
(1, 'TRX-20250528001', 1, 1, 1, 'Mei', 2025, 750000.00, 0.00, 750000.00, 'transfer_bank', 'lunas', 'Pembayaran SPP bulan Mei', 1, '2025-05-28 10:15:00'),
(2, 'QRIS-20250528002', 2, 2, 1, 'Mei', 2025, 750000.00, 0.00, 750000.00, 'qris', 'lunas', 'Pembayaran SPP bulan Mei', 1, '2025-05-28 11:30:00'),
(3, 'TRX-20250527003', 3, 3, 1, 'Mei', 2025, 700000.00, 0.00, 700000.00, 'transfer_bank', 'lunas', 'Pembayaran SPP bulan Mei', 1, '2025-05-27 09:00:00'),
(4, 'QRIS-20250527004', 4, 4, 1, 'Mei', 2025, 750000.00, 0.00, 750000.00, 'qris', 'pending', 'Menunggu verifikasi', NULL, NULL),
(5, 'TRX-20250527005', 5, 2, 1, 'Mei', 2025, 700000.00, 0.00, 700000.00, 'transfer_bank', 'terlambat', 'Pembayaran terlambat', 1, '2025-05-27 14:00:00'),
(6, 'QRIS-20250526006', 6, 1, 1, 'Mei', 2025, 750000.00, 0.00, 750000.00, 'qris', 'lunas', 'Pembayaran SPP bulan Mei', 1, '2025-05-26 10:00:00'),
(7, 'TRX-20250523007', 7, 2, 1, 'Mei', 2025, 700000.00, 0.00, 700000.00, 'transfer_bank', 'lunas', 'Pembayaran SPP bulan Mei', 1, '2025-05-23 08:30:00'),
(8, 'QRIS-20250523008', 8, 3, 1, 'Mei', 2025, 700000.00, 0.00, 700000.00, 'qris', 'pending', 'Menunggu verifikasi', NULL, NULL),
(9, 'TRX-20250522009', 9, 4, 1, 'Mei', 2025, 750000.00, 0.00, 750000.00, 'transfer_bank', 'terlambat', 'Pembayaran terlambat', 1, '2025-05-22 15:00:00'),
(10, 'QRIS-20250522010', 10, 3, 1, 'Mei', 2025, 700000.00, 0.00, 700000.00, 'qris', 'lunas', 'Pembayaran SPP bulan Mei', 1, '2025-05-22 09:45:00');

SET FOREIGN_KEY_CHECKS = 1;
