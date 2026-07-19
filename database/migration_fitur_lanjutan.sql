-- ============================================================
-- MIGRATION FITUR LANJUTAN SMK ICP PAY
-- Jalankan file ini SATU KALI melalui phpMyAdmin setelah
-- database/smk_icp_pay.sql telah diimpor.
-- Tidak menghapus data lama.
-- ============================================================

USE `smk_icp_pay`;

CREATE TABLE IF NOT EXISTS `tagihan_spp` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_tagihan` varchar(35) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `id_tarif` int(11) NOT NULL,
  `id_tahun_ajaran` int(11) NOT NULL,
  `bulan` varchar(20) NOT NULL,
  `tahun` year NOT NULL,
  `jatuh_tempo` date NOT NULL,
  `nominal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `denda` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` enum('belum_bayar','pending','lunas','terlambat') NOT NULL DEFAULT 'belum_bayar',
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `no_tagihan` (`no_tagihan`),
  UNIQUE KEY `tagihan_periode_siswa` (`id_siswa`,`bulan`,`tahun`,`id_tahun_ajaran`),
  KEY `id_tarif` (`id_tarif`),
  KEY `id_tahun_ajaran` (`id_tahun_ajaran`),
  KEY `status` (`status`),
  CONSTRAINT `tagihan_spp_ibfk_1` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tagihan_spp_ibfk_2` FOREIGN KEY (`id_tarif`) REFERENCES `tarif_spp` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `tagihan_spp_ibfk_3` FOREIGN KEY (`id_tahun_ajaran`) REFERENCES `tahun_ajaran` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `notifikasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) DEFAULT NULL,
  `judul` varchar(150) NOT NULL,
  `pesan` varchar(255) NOT NULL,
  `kategori` enum('pembayaran','tagihan','siswa','sistem','laporan') NOT NULL DEFAULT 'sistem',
  `tautan` varchar(255) DEFAULT NULL,
  `dibaca` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`),
  KEY `dibaca` (`dibaca`),
  CONSTRAINT `notifikasi_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `log_aktivitas` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) DEFAULT NULL,
  `aktivitas` varchar(150) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`),
  KEY `created_at` (`created_at`),
  CONSTRAINT `log_aktivitas_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
