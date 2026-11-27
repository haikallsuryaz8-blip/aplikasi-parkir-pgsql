<?php
// Entry point Vercel Serverless (Clean URL Router)
$rawUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = trim($rawUri, '/');
$baseDir = dirname(__DIR__);

// Jika akses root '/'
if (empty($uri)) {
    require $baseDir . '/index.php';
    exit;
}

// 1. Cek jika folder dipanggil (contoh: 'admin' atau 'owner' -> arahkan ke 'admin/index.php')
if (is_dir($baseDir . '/' . $uri) && file_exists($baseDir . '/' . $uri . '/index.php')) {
    require $baseDir . '/' . $uri . '/index.php';
    exit;
}

// 2. Cek jika file .php langsung (contoh: 'kios' -> 'kios.php', 'auth/login' -> 'auth/login.php', 'admin/tarif' -> 'admin/tarif.php')
if (file_exists($baseDir . '/' . $uri . '.php')) {
    require $baseDir . '/' . $uri . '.php';
    exit;
}

// 3. Cek file fisik yang memang berekstensi (contoh: 'admin/index.php')
if (file_exists($baseDir . '/' . $uri) && !is_dir($baseDir . '/' . $uri)) {
    require $baseDir . '/' . $uri;
    exit;
}

// Fallback ke index utama
require $baseDir . '/index.php';
