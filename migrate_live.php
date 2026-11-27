<?php
// Remote migration runner for InfinityFree
require_once __DIR__ . '/config.php';

header('Content-Type: text/plain');

echo "=== MEMULAI MIGRASI DATABASE INFINITYFREE ===\n";

try {
    // 1. Periksa dan tambah kolom di T_TARIF
    echo "1. Memeriksa tabel " . T_TARIF . "...\n";
    $colsTarif = $pdo->query("SHOW COLUMNS FROM " . T_TARIF)->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('tarif_maksimal_24jam', $colsTarif)) {
        $pdo->exec("ALTER TABLE " . T_TARIF . " ADD COLUMN tarif_maksimal_24jam DECIMAL(10,0) NOT NULL DEFAULT 0 AFTER tarif_per_jam");
        echo "   -> Kolom tarif_maksimal_24jam DITAMBAHKAN.\n";
    }
    if (!in_array('denda_karcis_hilang', $colsTarif)) {
        $pdo->exec("ALTER TABLE " . T_TARIF . " ADD COLUMN denda_karcis_hilang DECIMAL(10,0) NOT NULL DEFAULT 25000 AFTER tarif_maksimal_24jam");
        echo "   -> Kolom denda_karcis_hilang DITAMBAHKAN.\n";
    }

    // 2. Periksa dan tambah kolom di T_TRANSAKSI
    echo "2. Memeriksa tabel " . T_TRANSAKSI . "...\n";
    $colsTrx = $pdo->query("SHOW COLUMNS FROM " . T_TRANSAKSI)->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('biaya_parkir', $colsTrx)) {
        $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " ADD COLUMN biaya_parkir DECIMAL(10,0) NOT NULL DEFAULT 0 AFTER durasi_jam");
        echo "   -> Kolom biaya_parkir DITAMBAHKAN.\n";
    }
    if (!in_array('denda_tiket', $colsTrx)) {
        $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " ADD COLUMN denda_tiket DECIMAL(10,0) NOT NULL DEFAULT 0 AFTER biaya_parkir");
        echo "   -> Kolom denda_tiket DITAMBAHKAN.\n";
    }
    if (!in_array('uang_diterima', $colsTrx)) {
        $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " ADD COLUMN uang_diterima DECIMAL(10,0) NULL DEFAULT NULL AFTER biaya_total");
        echo "   -> Kolom uang_diterima DITAMBAHKAN.\n";
    }
    if (!in_array('uang_kembalian', $colsTrx)) {
        $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " ADD COLUMN uang_kembalian DECIMAL(10,0) NULL DEFAULT NULL AFTER uang_diterima");
        echo "   -> Kolom uang_kembalian DITAMBAHKAN.\n";
    }
    if (!in_array('status_kendaraan', $colsTrx)) {
        $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " ADD COLUMN status_kendaraan ENUM('parkir','menunggu_keluar','keluar') NOT NULL DEFAULT 'parkir' AFTER uang_kembalian");
        echo "   -> Kolom status_kendaraan DITAMBAHKAN.\n";
    }
    if (!in_array('status_pembayaran', $colsTrx)) {
        $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " ADD COLUMN status_pembayaran ENUM('belum_bayar','menunggu_verifikasi','lunas') NOT NULL DEFAULT 'belum_bayar' AFTER status_kendaraan");
        echo "   -> Kolom status_pembayaran DITAMBAHKAN.\n";
    }
    if (!in_array('metode_pembayaran', $colsTrx)) {
        $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " ADD COLUMN metode_pembayaran ENUM('TUNAI','QRIS','KARTU_EMONEY','UNKNOWN') NULL DEFAULT NULL AFTER status_pembayaran");
        echo "   -> Kolom metode_pembayaran DITAMBAHKAN.\n";
    }
    if (!in_array('id_user_keluar', $colsTrx)) {
        $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " ADD COLUMN id_user_keluar INT(11) NULL DEFAULT NULL AFTER id_user");
        echo "   -> Kolom id_user_keluar DITAMBAHKAN.\n";
    }
    if (!in_array('keterangan_keluar', $colsTrx)) {
        $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " ADD COLUMN keterangan_keluar VARCHAR(150) NULL DEFAULT NULL AFTER id_area");
        echo "   -> Kolom keterangan_keluar DITAMBAHKAN.\n";
    }

    // Ubah kode karcis varchar
    $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " MODIFY kode_karcis VARCHAR(35) NOT NULL");
    echo "3. Panjang kolom kode_karcis disesuaikan ke VARCHAR(35).\n";

    // Migrasi data historis
    echo "4. Menyinkronkan data historis...\n";
    $stmt1 = $pdo->exec("UPDATE " . T_TRANSAKSI . " SET status_kendaraan = 'parkir', status_pembayaran = 'belum_bayar', biaya_parkir = 0 WHERE status = 'masuk' AND (status_kendaraan IS NULL OR status_kendaraan = 'parkir')");
    $stmt2 = $pdo->exec("UPDATE " . T_TRANSAKSI . " SET status_kendaraan = 'keluar', status_pembayaran = 'lunas', biaya_parkir = biaya_total, metode_pembayaran = COALESCE(metode_pembayaran, 'UNKNOWN') WHERE status = 'keluar'");
    echo "   -> Sync data: {$stmt1} aktif, {$stmt2} selesai.\n";

    echo "\n=== SUKSES: MIGRASI DATABASE LIVE INFINITYFREE BERHASIL! ===\n";

} catch (Exception $e) {
    echo "\nGAGAL MIGRASI: " . $e->getMessage() . "\n";
}
