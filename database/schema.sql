-- Database Schema Aplikasi Parkir (SMK Jakarta Pusat 1)

CREATE DATABASE IF NOT EXISTS `db_parkir` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_parkir`;

-- 1. Tabel User (Admin, Petugas, Owner)
CREATE TABLE IF NOT EXISTS `tb_user` (
  `id_user` INT(11) NOT NULL AUTO_INCREMENT,
  `nama_lengkap` VARCHAR(50) NOT NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(100) NOT NULL,
  `role` ENUM('admin','petugas','owner') NOT NULL DEFAULT 'petugas',
  `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Tarif Parkir
CREATE TABLE IF NOT EXISTS `tb_tarif` (
  `id_tarif` INT(11) NOT NULL AUTO_INCREMENT,
  `jenis_kendaraan` ENUM('motor','mobil','lainnya') NOT NULL,
  `tarif_per_jam` DECIMAL(10,0) NOT NULL,
  PRIMARY KEY (`id_tarif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Area Parkir
CREATE TABLE IF NOT EXISTS `tb_area_parkir` (
  `id_area` INT(11) NOT NULL AUTO_INCREMENT,
  `nama_area` VARCHAR(50) NOT NULL,
  `kapasitas` INT(5) NOT NULL,
  `terisi` INT(5) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_area`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Kendaraan
CREATE TABLE IF NOT EXISTS `tb_kendaraan` (
  `id_kendaraan` INT(11) NOT NULL AUTO_INCREMENT,
  `plat_nomor` VARCHAR(15) NOT NULL,
  `jenis_kendaraan` VARCHAR(20) NOT NULL,
  `warna` VARCHAR(20) DEFAULT NULL,
  `pemilik` VARCHAR(100) DEFAULT NULL,
  `id_user` INT(11) DEFAULT NULL,
  PRIMARY KEY (`id_kendaraan`),
  KEY `fk_kendaraan_user` (`id_user`),
  CONSTRAINT `fk_kendaraan_user` FOREIGN KEY (`id_user`) REFERENCES `tb_user` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Transaksi Parkir
CREATE TABLE IF NOT EXISTS `tb_transaksi` (
  `id_parkir` INT(11) NOT NULL AUTO_INCREMENT,
  `kode_karcis` VARCHAR(30) NOT NULL UNIQUE,
  `id_kendaraan` INT(11) NOT NULL,
  `waktu_masuk` DATETIME NOT NULL,
  `waktu_keluar` DATETIME DEFAULT NULL,
  `id_tarif` INT(11) NOT NULL,
  `durasi_jam` INT(5) DEFAULT 0,
  `biaya_total` DECIMAL(10,0) DEFAULT 0,
  `status` ENUM('masuk','keluar') NOT NULL DEFAULT 'masuk',
  `id_user` INT(11) NOT NULL,
  `id_area` INT(11) NOT NULL,
  PRIMARY KEY (`id_parkir`),
  KEY `fk_trx_kendaraan` (`id_kendaraan`),
  KEY `fk_trx_tarif` (`id_tarif`),
  KEY `fk_trx_user` (`id_user`),
  KEY `fk_trx_area` (`id_area`),
  CONSTRAINT `fk_trx_kendaraan` FOREIGN KEY (`id_kendaraan`) REFERENCES `tb_kendaraan` (`id_kendaraan`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_trx_tarif` FOREIGN KEY (`id_tarif`) REFERENCES `tb_tarif` (`id_tarif`) ON UPDATE CASCADE,
  CONSTRAINT `fk_trx_user` FOREIGN KEY (`id_user`) REFERENCES `tb_user` (`id_user`) ON UPDATE CASCADE,
  CONSTRAINT `fk_trx_area` FOREIGN KEY (`id_area`) REFERENCES `tb_area_parkir` (`id_area`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Log Aktifitas
CREATE TABLE IF NOT EXISTS `tb_log_aktifitas` (
  `id_log` INT(11) NOT NULL AUTO_INCREMENT,
  `id_user` INT(11) DEFAULT NULL,
  `aktivitas` VARCHAR(255) NOT NULL,
  `waktu_aktivitas` DATETIME NOT NULL,
  PRIMARY KEY (`id_log`),
  KEY `fk_log_user` (`id_user`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`id_user`) REFERENCES `tb_user` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SEED DATA AWAL
-- Akun User: admin/admin123, petugas/petugas123, owner/owner123
INSERT INTO `tb_user` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `status_aktif`) VALUES
(1, 'Administrator Parkir', 'admin', '$2y$10$wBsk9G9wTq4O0Hovl135u.9877b0l3QW312a/B4R1d9Zz1eWzUee6', 'admin', 1),
(2, 'Petugas Parkir 01', 'petugas', '$2y$10$wBsk9G9wTq4O0Hovl135u.9877b0l3QW312a/B4R1d9Zz1eWzUee6', 'petugas', 1),
(3, 'Kepala Pengelola / Owner', 'owner', '$2y$10$wBsk9G9wTq4O0Hovl135u.9877b0l3QW312a/B4R1d9Zz1eWzUee6', 'owner', 1)
ON DUPLICATE KEY UPDATE `nama_lengkap` = VALUES(`nama_lengkap`);

-- Master Tarif Standar
INSERT INTO `tb_tarif` (`id_tarif`, `jenis_kendaraan`, `tarif_per_jam`) VALUES
(1, 'motor', 2000),
(2, 'mobil', 5000),
(3, 'lainnya', 10000)
ON DUPLICATE KEY UPDATE `tarif_per_jam` = VALUES(`tarif_per_jam`);

-- Master Area Parkir
INSERT INTO `tb_area_parkir` (`id_area`, `nama_area`, `kapasitas`, `terisi`) VALUES
(1, 'Area A - Motor Depan', 50, 0),
(2, 'Area B - Mobil Gedung Utama', 30, 0),
(3, 'Area C - Khusus VIP / Truk', 10, 0)
ON DUPLICATE KEY UPDATE `kapasitas` = VALUES(`kapasitas`);
