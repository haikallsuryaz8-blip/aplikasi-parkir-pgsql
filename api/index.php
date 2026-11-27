<?php
// Entry point Vercel Serverless
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = trim($uri, '/');

$file = dirname(__DIR__) . '/' . ($uri ?: 'index.php');

if (!empty($uri) && file_exists(dirname(__DIR__) . '/' . $uri . '.php')) {
    require dirname(__DIR__) . '/' . $uri . '.php';
} elseif (file_exists($file) && !is_dir($file)) {
    require $file;
} else {
    require dirname(__DIR__) . '/index.php';
}
