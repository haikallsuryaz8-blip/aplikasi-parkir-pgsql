<?php
// C:\laragon\www\aplikasi-parkir\database\install_infinity_db.php
header('Content-Type: text/plain');

$host = 'localhost';
$user = 'if0_43446163';
$pass = 'OMiudjn4XB0TguN';
$db   = 'if0_43446163_db_parkir'; // DATABASE MANDIRI & TERPISAH

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "SUCCESS: Terhubung ke database mandiri $db!\n";
} catch (Exception $e) {
    die("KONEKSI GAGAL: " . $e->getMessage() . "\nPastikan database '$db' sudah dibuat di cPanel InfinityFree -> MySQL Databases!\n");
}

$schema = [
    // 1. tb_user
    "CREATE TABLE IF NOT EXISTS `tb_user` (
      `id_user` INT(11) NOT NULL AUTO_INCREMENT,
      `nama_lengkap` VARCHAR(50) NOT NULL,
      `username` VARCHAR(50) NOT NULL UNIQUE,
      `password` VARCHAR(100) NOT NULL,
      `role` ENUM('admin','petugas','owner') NOT NULL DEFAULT 'petugas',
      `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
      PRIMARY KEY (`id_user`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // 2. tb_tarif
    "CREATE TABLE IF NOT EXISTS `tb_tarif` (
      `id_tarif` INT(11) NOT NULL AUTO_INCREMENT,
      `jenis_kendaraan` ENUM('motor','mobil','lainnya') NOT NULL,
      `tarif_per_jam` DECIMAL(10,0) NOT NULL,
      PRIMARY KEY (`id_tarif`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // 3. tb_area_parkir
    "CREATE TABLE IF NOT EXISTS `tb_area_parkir` (
      `id_area` INT(11) NOT NULL AUTO_INCREMENT,
      `nama_area` VARCHAR(50) NOT NULL,
      `kapasitas` INT(5) NOT NULL,
      `terisi` INT(5) NOT NULL DEFAULT 0,
      PRIMARY KEY (`id_area`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // 4. tb_kendaraan
    "CREATE TABLE IF NOT EXISTS `tb_kendaraan` (
      `id_kendaraan` INT(11) NOT NULL AUTO_INCREMENT,
      `plat_nomor` VARCHAR(15) NOT NULL,
      `jenis_kendaraan` VARCHAR(20) NOT NULL,
      `warna` VARCHAR(20) DEFAULT NULL,
      `pemilik` VARCHAR(100) DEFAULT NULL,
      `id_user` INT(11) DEFAULT NULL,
      PRIMARY KEY (`id_kendaraan`),
      KEY `fk_kendaraan_user` (`id_user`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // 5. tb_transaksi
    "CREATE TABLE IF NOT EXISTS `tb_transaksi` (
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
      KEY `fk_trx_area` (`id_area`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // 6. tb_log_aktifitas
    "CREATE TABLE IF NOT EXISTS `tb_log_aktifitas` (
      `id_log` INT(11) NOT NULL AUTO_INCREMENT,
      `id_user` INT(11) DEFAULT NULL,
      `aktivitas` VARCHAR(255) NOT NULL,
      `waktu_aktivitas` DATETIME NOT NULL,
      PRIMARY KEY (`id_log`),
      KEY `fk_log_user` (`id_user`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
];

foreach ($schema as $sql) {
    $pdo->exec($sql);
}

// Seed User Default: Administrator, Petugas, Owner (password: admin123, petugas123, owner123)
$hash = '$2y$10$wBsk9G9wTq4O0Hovl135u.9877b0l3QW312a/B4R1d9Zz1eWzUee6';
$pdo->exec("INSERT INTO `tb_user` (`id_user`, `nama_lengkap`, `username`, `password`, `role`, `status_aktif`) VALUES
(1, 'Administrator Parkir', 'admin', '$hash', 'admin', 1),
(2, 'Petugas Parkir 01', 'petugas', '$hash', 'petugas', 1),
(3, 'Kepala Pengelola / Owner', 'owner', '$hash', 'owner', 1)
ON DUPLICATE KEY UPDATE `nama_lengkap` = VALUES(`nama_lengkap`)");

// Seed Tarif Standar
$pdo->exec("INSERT INTO `tb_tarif` (`id_tarif`, `jenis_kendaraan`, `tarif_per_jam`) VALUES
(1, 'motor', 2000),
(2, 'mobil', 5000),
(3, 'lainnya', 10000)
ON DUPLICATE KEY UPDATE `tarif_per_jam` = VALUES(`tarif_per_jam`)");

// Seed Area Parkir
$pdo->exec("INSERT INTO `tb_area_parkir` (`id_area`, `nama_area`, `kapasitas`, `terisi`) VALUES
(1, 'Area A - Motor Depan', 50, 0),
(2, 'Area B - Mobil Gedung Utama', 30, 0),
(3, 'Area C - Khusus VIP / Truk', 10, 0)
ON DUPLICATE KEY UPDATE `kapasitas` = VALUES(`kapasitas`)");

echo "DATABASE TERPISAH (if0_43446163_db_parkir) BERHASIL DIINISIALISASI 100%!\n";
@unlink(__FILE__);
