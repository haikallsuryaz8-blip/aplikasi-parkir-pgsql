<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "Testing config.php...<br>";
require_once __DIR__ . '/config.php';
echo "Connected to DB successfully!<br>";

echo "Testing index.php queries...<br>";
$slotInfo = $pdo->query("SELECT nama_area, kapasitas, terisi, (kapasitas - terisi) as sisa FROM " . T_AREA . " ORDER BY id_area ASC")->fetchAll();
echo "Slot info fetched: " . count($slotInfo) . " rows.<br>";

echo "ALL TESTS PASSED OK!";
