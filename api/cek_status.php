<?php
// C:\laragon\www\aplikasi-parkir\api\cek_status.php
// Endpoint JSON untuk auto-refresh / live polling status karcis di kasir/gate
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config.php';

$kode = trim($_GET['kode'] ?? $_GET['tiket'] ?? '');
$id = intval($_GET['id'] ?? 0);

if (empty($kode) && $id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Parameter kode tiket atau ID dibutuhkan!']);
    exit;
}

try {
    if (!empty($kode)) {
        $stmt = $pdo->prepare("SELECT id_parkir, kode_karcis, status, status_pembayaran, status_kendaraan, biaya_total, metode_pembayaran, waktu_keluar 
            FROM " . T_TRANSAKSI . " WHERE kode_karcis = ? LIMIT 1");
        $stmt->execute([$kode]);
    } else {
        $stmt = $pdo->prepare("SELECT id_parkir, kode_karcis, status, status_pembayaran, status_kendaraan, biaya_total, metode_pembayaran, waktu_keluar 
            FROM " . T_TRANSAKSI . " WHERE id_parkir = ? LIMIT 1");
        $stmt->execute([$id]);
    }

    $trx = $stmt->fetch();

    if (!$trx) {
        echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan!']);
        exit;
    }

    $isLunas = ($trx['status_pembayaran'] === 'lunas' || $trx['status_kendaraan'] === 'keluar' || $trx['status'] === 'keluar');

    echo json_encode([
        'success' => true,
        'id_parkir' => $trx['id_parkir'],
        'kode_karcis' => $trx['kode_karcis'],
        'is_lunas' => $isLunas,
        'status_pembayaran' => $trx['status_pembayaran'],
        'status_kendaraan' => $trx['status_kendaraan'],
        'biaya_total' => intval($trx['biaya_total']),
        'metode_pembayaran' => $trx['metode_pembayaran'],
        'waktu_keluar' => $trx['waktu_keluar']
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
