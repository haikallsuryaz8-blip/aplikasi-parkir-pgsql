<?php
// Script yang akan dieksekusi sekali di server InfinityFree melalui web
header('Content-Type: text/plain');

require_once __DIR__ . '/config.php';

try {
    $stmt = $pdo->prepare("UPDATE " . T_USER . " SET nama_lengkap = 'Administrator Parkir' WHERE username = 'admin'");
    $stmt->execute();
    echo "SUCCESS: Nama user admin di InfinityFree berhasil diubah menjadi 'Administrator Parkir'!\n";
    @unlink(__FILE__);
    echo "File update helper dihapus demi keamanan.\n";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
