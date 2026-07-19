-- ============================================================
-- MIGRATION UI & FITUR PREMIUM SMK ICP PAY
-- Jalankan setelah migration_fitur_lanjutan.sql
-- ============================================================
USE `smk_icp_pay`;

CREATE TABLE IF NOT EXISTS `konfigurasi_sistem` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_konfigurasi` varchar(100) NOT NULL,
  `nilai_konfigurasi` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nama_konfigurasi` (`nama_konfigurasi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `konfigurasi_sistem` (`nama_konfigurasi`, `nilai_konfigurasi`) VALUES
('denda_harian', '5000'),
('denda_maksimal', '100000'),
('jatuh_tempo_default', '10'),
('denda_aktif', '1')
ON DUPLICATE KEY UPDATE `nama_konfigurasi` = VALUES(`nama_konfigurasi`);

CREATE TABLE IF NOT EXISTS `pengumuman` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `judul` varchar(180) NOT NULL,
  `isi` text NOT NULL,
  `target_role` enum('semua','admin','petugas','siswa') NOT NULL DEFAULT 'semua',
  `tanggal_mulai` datetime NOT NULL,
  `tanggal_selesai` datetime DEFAULT NULL,
  `status` enum('draft','terbit','nonaktif') NOT NULL DEFAULT 'draft',
  `id_pembuat` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `target_role` (`target_role`),
  CONSTRAINT `pengumuman_ibfk_1` FOREIGN KEY (`id_pembuat`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `kalender_akademik` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `judul` varchar(180) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `jenis` enum('akademik','pembayaran','libur','rapat','lainnya') NOT NULL DEFAULT 'akademik',
  `warna` varchar(20) NOT NULL DEFAULT '#176BFF',
  `id_tahun_ajaran` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tanggal_mulai` (`tanggal_mulai`),
  CONSTRAINT `kalender_akademik_ibfk_1` FOREIGN KEY (`id_tahun_ajaran`) REFERENCES `tahun_ajaran` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `reminder_log` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_tagihan` int(11) NOT NULL,
  `jenis` enum('whatsapp','email') NOT NULL DEFAULT 'whatsapp',
  `tujuan` varchar(150) DEFAULT NULL,
  `pesan` text DEFAULT NULL,
  `status` enum('dibuat','dibuka','gagal') NOT NULL DEFAULT 'dibuat',
  `id_pengirim` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `id_tagihan` (`id_tagihan`),
  CONSTRAINT `reminder_log_ibfk_1` FOREIGN KEY (`id_tagihan`) REFERENCES `tagihan_spp` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reminder_log_ibfk_2` FOREIGN KEY (`id_pengirim`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `keringanan_spp` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) NOT NULL,
  `jenis` enum('diskon_nominal','diskon_persen','beasiswa','cicilan') NOT NULL,
  `nominal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `persentase` decimal(5,2) NOT NULL DEFAULT 0.00,
  `jumlah_cicilan` int(11) NOT NULL DEFAULT 1,
  `keterangan` varchar(255) DEFAULT NULL,
  `tanggal_mulai` date DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `id_siswa` (`id_siswa`),
  CONSTRAINT `keringanan_spp_ibfk_1` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `tagihan_spp`
  ADD COLUMN `diskon` decimal(15,2) NOT NULL DEFAULT 0.00 AFTER `nominal`;
