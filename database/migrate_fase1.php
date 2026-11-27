<?php
// C:\laragon\www\aplikasi-parkir\database\migrate_fase1.php
// Migrasi Database Lokal Laragon - FASE 1 (Non-Destruktif)
header('Content-Type: text/plain');

try {
    $pdo = new PDO("mysql:host=127.0.0.1;port=3306;dbname=db_parkir;charset=utf8mb4", "root", "", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "1. TERHUBUNG KE DATABASE LOKAL db_parkir (OK)\n";

    // 1. Periksa dan tambah kolom di tb_tarif
    echo "2. MEMERIKSA STRUKTUR tb_tarif...\n";
    $colsTarif = $pdo->query("SHOW COLUMNS FROM tb_tarif")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('tarif_maksimal_24jam', $colsTarif)) {
        $pdo->exec("ALTER TABLE tb_tarif ADD COLUMN tarif_maksimal_24jam DECIMAL(10,0) NOT NULL DEFAULT 0 AFTER tarif_per_jam");
        echo "   -> Kolom tarif_maksimal_24jam DITAMBAHKAN.\n";
    }
    if (!in_array('denda_karcis_hilang', $colsTarif)) {
        $pdo->exec("ALTER TABLE tb_tarif ADD COLUMN denda_karcis_hilang DECIMAL(10,0) NOT NULL DEFAULT 25000 AFTER tarif_maksimal_24jam");
        echo "   -> Kolom denda_karcis_hilang DITAMBAHKAN.\n";
    }

    // 2. Periksa dan tambah kolom di tb_transaksi
    echo "3. MEMERIKSA STRUKTUR tb_transaksi...\n";
    $colsTrx = $pdo->query("SHOW COLUMNS FROM tb_transaksi")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('biaya_parkir', $colsTrx)) {
        $pdo->exec("ALTER TABLE tb_transaksi ADD COLUMN biaya_parkir DECIMAL(10,0) NOT NULL DEFAULT 0 AFTER durasi_jam");
        echo "   -> Kolom biaya_parkir DITAMBAHKAN.\n";
    }
    if (!in_array('denda_tiket', $colsTrx)) {
        $pdo->exec("ALTER TABLE tb_transaksi ADD COLUMN denda_tiket DECIMAL(10,0) NOT NULL DEFAULT 0 AFTER biaya_parkir");
        echo "   -> Kolom denda_tiket DITAMBAHKAN.\n";
    }
    if (!in_array('uang_diterima', $colsTrx)) {
        $pdo->exec("ALTER TABLE tb_transaksi ADD COLUMN uang_diterima DECIMAL(10,0) NULL DEFAULT NULL AFTER biaya_total");
        echo "   -> Kolom uang_diterima DITAMBAHKAN.\n";
    }
    if (!in_array('uang_kembalian', $colsTrx)) {
        $pdo->exec("ALTER TABLE tb_transaksi ADD COLUMN uang_kembalian DECIMAL(10,0) NULL DEFAULT NULL AFTER uang_diterima");
        echo "   -> Kolom uang_kembalian DITAMBAHKAN.\n";
    }
    if (!in_array('status_kendaraan', $colsTrx)) {
        $pdo->exec("ALTER TABLE tb_transaksi ADD COLUMN status_kendaraan ENUM('parkir','menunggu_keluar','keluar') NOT NULL DEFAULT 'parkir' AFTER uang_kembalian");
        echo "   -> Kolom status_kendaraan DITAMBAHKAN.\n";
    }
    if (!in_array('status_pembayaran', $colsTrx)) {
        $pdo->exec("ALTER TABLE tb_transaksi ADD COLUMN status_pembayaran ENUM('belum_bayar','menunggu_verifikasi','lunas') NOT NULL DEFAULT 'belum_bayar' AFTER status_kendaraan");
        echo "   -> Kolom status_pembayaran DITAMBAHKAN.\n";
    }
    if (!in_array('metode_pembayaran', $colsTrx)) {
        $pdo->exec("ALTER TABLE tb_transaksi ADD COLUMN metode_pembayaran ENUM('TUNAI','QRIS','KARTU_EMONEY','UNKNOWN') NULL DEFAULT NULL AFTER status_pembayaran");
        echo "   -> Kolom metode_pembayaran DITAMBAHKAN.\n";
    }
    if (!in_array('id_user_keluar', $colsTrx)) {
        $pdo->exec("ALTER TABLE tb_transaksi ADD COLUMN id_user_keluar INT(11) NULL DEFAULT NULL AFTER id_user");
        $pdo->exec("ALTER TABLE tb_transaksi ADD CONSTRAINT fk_trx_user_keluar FOREIGN KEY (id_user_keluar) REFERENCES tb_user(id_user) ON UPDATE CASCADE ON DELETE SET NULL");
        echo "   -> Kolom id_user_keluar & FK DITAMBAHKAN.\n";
    }
    if (!in_array('keterangan_keluar', $colsTrx)) {
        $pdo->exec("ALTER TABLE tb_transaksi ADD COLUMN keterangan_keluar VARCHAR(150) NULL DEFAULT NULL AFTER id_area");
        echo "   -> Kolom keterangan_keluar DITAMBAHKAN.\n";
    }

    // 3. Pastikan kode_karcis memiliki UNIQUE constraint dan panjang cukup
    echo "4. MEMERIKSA CONSTRAINT kode_karcis...\n";
    $pdo->exec("ALTER TABLE tb_transaksi MODIFY kode_karcis VARCHAR(35) NOT NULL");
    echo "   -> Panjang kolom kode_karcis disesuaikan ke VARCHAR(35).\n";

    // 4. Migrasi data historis secara aman
    echo "5. MIGRASI DATA HISTORIS SECARA AMAN...\n";
    // Transaksi lama berstatus 'masuk' -> parkir & belum_bayar
    $stmt1 = $pdo->exec("UPDATE tb_transaksi SET status_kendaraan = 'parkir', status_pembayaran = 'belum_bayar', biaya_parkir = 0 WHERE status = 'masuk' AND (status_kendaraan IS NULL OR status_kendaraan = 'parkir')");
    echo "   -> Data aktif 'masuk' disinkronkan ($stmt1 baris).\n";

    // Transaksi lama berstatus 'keluar' -> keluar, lunas, metode UNKNOWN (tidak diasumsikan tunai)
    $stmt2 = $pdo->exec("UPDATE tb_transaksi SET status_kendaraan = 'keluar', status_pembayaran = 'lunas', biaya_parkir = biaya_total, metode_pembayaran = COALESCE(metode_pembayaran, 'UNKNOWN') WHERE status = 'keluar'");
    echo "   -> Data historis 'keluar' disinkronkan ke metode UNKNOWN ($stmt2 baris).\n";

    echo "\n=== MIGRASI FASE 1 SELESAI DENGAN SUKSES & TANPA KEHILANGAN DATA! ===\n";

} catch (Exception $e) {
    die("\nERROR MIGRASI FASE 1: " . $e->getMessage() . "\n");
}
