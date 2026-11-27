<?php
require_once 'C:/laragon/www/aplikasi-parkir/config.php';

try {
    $plat_nomor = 'B 9999 TEST';
    $jenis_kendaraan = 'motor';
    $id_user_gate = 1;

    echo "1. Cek kendaraan aktif... ";
    $cekAktif = $pdo->prepare("SELECT t.id_parkir FROM " . T_TRANSAKSI . " t 
        JOIN " . T_KENDARAAN . " k ON t.id_kendaraan = k.id_kendaraan 
        WHERE k.plat_nomor = ? AND t.status_kendaraan = 'parkir'");
    $cekAktif->execute([$plat_nomor]);
    echo "OK.\n";

    echo "2. Cek area... ";
    $stmtArea = $pdo->query("SELECT * FROM " . T_AREA . " WHERE terisi < kapasitas ORDER BY (kapasitas - terisi) DESC LIMIT 1");
    $areaTersedia = $stmtArea->fetch();
    echo "Area ID: " . $areaTersedia['id_area'] . "\n";

    echo "3. Cek tarif... ";
    $stmtT = $pdo->prepare("SELECT id_tarif FROM " . T_TARIF . " WHERE jenis_kendaraan = ? LIMIT 1");
    $stmtT->execute([$jenis_kendaraan]);
    echo "Tarif ID: " . $stmtT->fetchColumn() . "\n";

    echo "4. Generate kode karcis... ";
    $kode = generateUniqueTicketCode($pdo);
    echo "Kode: $kode\n";

    echo "5. Coba transaksi lengkap gate-in...\n";
    $pdo->beginTransaction();

    // Check / insert kendaraan
    $stmtK = $pdo->prepare("SELECT id_kendaraan FROM " . T_KENDARAAN . " WHERE plat_nomor = ? LIMIT 1");
    $stmtK->execute([$plat_nomor]);
    $kendaraan = $stmtK->fetch();

    if ($kendaraan) {
        $id_kendaraan = $kendaraan['id_kendaraan'];
    } else {
        $stmtInsK = $pdo->prepare("INSERT INTO " . T_KENDARAAN . " (plat_nomor, jenis_kendaraan, id_user) VALUES (?, ?, ?) RETURNING id_kendaraan");
        $stmtInsK->execute([$plat_nomor, $jenis_kendaraan, $id_user_gate]);
        $id_kendaraan = $stmtInsK->fetchColumn();
    }
    echo "ID Kendaraan: $id_kendaraan\n";

    $waktu_masuk_wib = date('Y-m-d H:i:s');
    $id_tarif = 1;
    $id_area = $areaTersedia['id_area'];

    $stmtTrx = $pdo->prepare("INSERT INTO " . T_TRANSAKSI . " 
        (kode_karcis, id_kendaraan, waktu_masuk, id_tarif, durasi_jam, biaya_parkir, denda_tiket, biaya_total, status_kendaraan, status_pembayaran, status, id_user, id_area) 
        VALUES (?, ?, ?, ?, 0, 0, 0, 0, 'parkir', 'belum_bayar', 'masuk', ?, ?) RETURNING id_parkir");
    $stmtTrx->execute([$kode, $id_kendaraan, $waktu_masuk_wib, $id_tarif, $id_user_gate, $id_area]);
    $strukBaruId = $stmtTrx->fetchColumn();
    echo "ID Parkir baru: $strukBaruId\n";

    // Update area
    $pdo->prepare("UPDATE " . T_AREA . " SET terisi = terisi + 1 WHERE id_area = ?")->execute([$id_area]);
    echo "Update area OK.\n";

    // Catat log
    catatLog($pdo, $id_user_gate, "Test Kios mengeluarkan tiket: $kode");
    echo "Catat log OK.\n";

    $pdo->commit();
    echo "TRANSAKSI COMMIT BERHASIL!\n";

    // Bersihkan test data
    $pdo->query("DELETE FROM " . T_TRANSAKSI . " WHERE id_parkir = " . $strukBaruId);
    $pdo->query("DELETE FROM " . T_KENDARAAN . " WHERE id_kendaraan = " . $id_kendaraan);
    $pdo->query("UPDATE " . T_AREA . " SET terisi = terisi - 1 WHERE id_area = " . $id_area);
    echo "Pembersihan selesai tanpa kendala.\n";

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "GAGAL: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
