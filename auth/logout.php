<?php
// C:\laragon\www\aplikasi-parkir\auth\logout.php
require_once __DIR__ . '/../config.php';

if (isset($_SESSION['user_id'])) {
    catatLog($pdo, $_SESSION['user_id'], "User {$_SESSION['username']} logout dari sistem");
}

session_unset();
session_destroy();

header("Location: " . BASE_URL . "/");
exit;
