<?php
// Entry point Vercel Serverless (Clean URL Router)
$rawUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = trim($rawUri, '/');
$baseDir = dirname(__DIR__);

// Jika akses root '/'
if (empty($uri)) {
    session_start();
    if (empty($_SESSION['role'])) {
        require $baseDir . '/auth/login.php';
        exit;
    }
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

// 3. Cek file fisik yang memang berekstensi (contoh: 'admin/index.php' atau gambar/aset)
if (file_exists($baseDir . '/' . $uri) && !is_dir($baseDir . '/' . $uri)) {
    $ext = strtolower(pathinfo($uri, PATHINFO_EXTENSION));
    $mimeTypes = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'svg' => 'image/svg+xml',
        'webp' => 'image/webp',
        'css' => 'text/css',
        'js' => 'application/javascript',
    ];
    if (isset($mimeTypes[$ext])) {
        header('Content-Type: ' . $mimeTypes[$ext]);
        header('Cache-Control: public, max-age=86400');
        readfile($baseDir . '/' . $uri);
        exit;
    }
    require $baseDir . '/' . $uri;
    exit;
}

// Fallback ke index utama
require $baseDir . '/index.php';
