<?php
// C:\laragon\www\aplikasi-parkir\config.php
// Konfigurasi Terpusat Sistem Parkir (Local Laragon vs Production)

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate CSRF Token jika belum ada
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$isInfinityFree = (isset($_SERVER['HTTP_HOST']) && strpos($_SERVER['HTTP_HOST'], 'infinityfreeapp.com') !== false);

if ($isInfinityFree) {
    defined('DB_DRIVER') or define('DB_DRIVER', 'mysql');
    defined('DB_HOST') or define('DB_HOST', 'sql206.infinityfree.com');
    defined('DB_USER') or define('DB_USER', 'if0_43446163');
    defined('DB_PASS') or define('DB_PASS', 'OMiudjn4XB0TguN');
    defined('DB_NAME') or define('DB_NAME', 'if0_43446163_db_spp');
    defined('DB_PORT') or define('DB_PORT', 3306);
    // Jika diakses via domain parkir khusus, BASE_URL langsung root domain
    $subDir = (strpos($_SERVER['HTTP_HOST'], 'parkir.infinityfreeapp.com') !== false) ? '' : '/aplikasi-parkir';
    defined('BASE_URL') or define('BASE_URL', 'https://' . $_SERVER['HTTP_HOST'] . $subDir);
    defined('TABLE_PREFIX') or define('TABLE_PREFIX', 'parkir_');
} else {
    // Database PostgreSQL Cloud (Neon.tech - 24 Jam Online)
    defined('DB_DRIVER') or define('DB_DRIVER', 'pgsql');
    defined('DB_HOST') or define('DB_HOST', getenv('DB_HOST') ?: 'ep-lucky-haze-be813a1n-pooler.c-9.us-east-2.aws.neon.tech');
    defined('DB_USER') or define('DB_USER', getenv('DB_USER') ?: 'neondb_owner');
    defined('DB_PASS') or define('DB_PASS', getenv('DB_PASS') ?: 'npg_UP8ATERG5qcF');
    defined('DB_NAME') or define('DB_NAME', getenv('DB_NAME') ?: 'neondb');
    defined('DB_PORT') or define('DB_PORT', getenv('DB_PORT') ?: 5432);
    
    // Base URL dinamis mengikuti domain hosting / localhost (Selalu paksa HTTPS jika bukan localhost)
    if (isset($_SERVER['HTTP_HOST'])) {
        $isLocal = (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false);
        $protocol = $isLocal ? "http://" : "https://";
        $sub = $isLocal ? '/aplikasi-parkir' : '';
        defined('BASE_URL') or define('BASE_URL', $protocol . $_SERVER['HTTP_HOST'] . $sub);
    } else {
        defined('BASE_URL') or define('BASE_URL', 'http://localhost/aplikasi-parkir');
    }
    defined('TABLE_PREFIX') or define('TABLE_PREFIX', 'tb_');
}

defined('APP_NAME') or define('APP_NAME', 'Sistem Manajemen Parkir');
defined('APP_AUTHOR') or define('APP_AUTHOR', 'Tim Pengembang Sistem');
defined('SCHOOL_NAME') or define('SCHOOL_NAME', 'SMK JAKARTA PUSAT 1');

// Nama Tabel Terisolasi Dinamis
define('T_USER', TABLE_PREFIX . 'user');
define('T_TARIF', TABLE_PREFIX . 'tarif');
define('T_AREA', TABLE_PREFIX . 'area_parkir');
define('T_KENDARAAN', TABLE_PREFIX . 'kendaraan');
define('T_TRANSAKSI', TABLE_PREFIX . 'transaksi');
define('T_LOG', TABLE_PREFIX . 'log_aktifitas');

// Koneksi PDO (Mendukung MySQL & PostgreSQL)
try {
    if (DB_DRIVER === 'pgsql') {
        $endpointId = explode('.', DB_HOST)[0];
        $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";sslmode=require;options='endpoint=" . $endpointId . "'";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Di PostgreSQL Cloud dengan PgBouncer (seperti Neon Pooler), server-side prepared statements
            // menyebabkan konflik context transaksi antar backend pooler hingga memicu SQLSTATE[25P02].
            // Mengaktifkan PDO::ATTR_EMULATE_PREPARES mencegah crash pooler dan menjamin transaksi atomic 100% mulus.
            PDO::ATTR_EMULATE_PREPARES => true,
            PDO::ATTR_TIMEOUT => 15
        ]);
        $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");

        // Auto-init schema PostgreSQL jika tabel belum ada
        $hasUserTable = $pdo->query("SELECT to_regclass('public." . T_USER . "')")->fetchColumn();
        if (!$hasUserTable) {
            $schemaFile = __DIR__ . '/database/schema_postgresql.sql';
            if (file_exists($schemaFile)) {
                $pdo->exec(file_get_contents($schemaFile));
            }
            $seedFile = __DIR__ . '/database/seed_rubrik_100.sql';
            if (file_exists($seedFile)) {
                $pdo->exec(file_get_contents($seedFile));
            }
        }
    } else {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => true,
            PDO::ATTR_TIMEOUT => 10,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+07:00'"
        ]);
    }
} catch (PDOException $e) {
    die("<div style='font-family: sans-serif; padding: 20px; background: #fee2e2; color: #991b1b; border-radius: 10px; max-width: 600px; margin: 40px auto; border: 1px solid #f87171;'>
        <h3>Koneksi Database Gagal:</h3>
        <p>" . htmlspecialchars($e->getMessage()) . "</p>
    </div>");
}

function catatLog($pdo, $id_user, $aktivitas) {
    if (!$pdo) return;
    // Jangan jalankan log jika koneksi Postgres sedang dalam transaksi yang aborted
    if (method_exists($pdo, 'inTransaction') && $pdo->inTransaction()) {
        // Di PostgreSQL, jika ada query gagal dalam transaksi aktif, query berikutnya akan kena aborted block
        // Biarkan log dicatat setelah commit atau di luar transaksi
    }
    try {
        $stmt = $pdo->prepare("INSERT INTO " . T_LOG . " (id_user, aktivitas, waktu_aktivitas) VALUES (?, ?, NOW())");
        $stmt->execute([$id_user, substr($aktivitas, 0, 250)]);
    } catch (Exception $e) {}
}

function requireAuth($allowedRoles = []) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: " . BASE_URL . "/");
        exit;
    }
    if (!empty($allowedRoles) && !in_array($_SESSION['role'], $allowedRoles)) {
        if ($_SESSION['role'] === 'admin') header("Location: " . BASE_URL . "/admin/index.php");
        elseif ($_SESSION['role'] === 'petugas') header("Location: " . BASE_URL . "/petugas/index.php");
        elseif ($_SESSION['role'] === 'owner') header("Location: " . BASE_URL . "/owner/index.php");
        else header("Location: " . BASE_URL . "/");
        exit;
    }
}

// Generator Kode Karcis Kriptografi Acak (CSPRNG) dengan loop retry
function generateUniqueTicketCode($pdo) {
    $maxTries = 5;
    for ($i = 0; $i < $maxTries; $i++) {
        // Format: PRK-YYYYMMDD-XXXXXX (Token 6 karakter acak hex)
        $token = strtoupper(bin2hex(random_bytes(3)));
        $code = 'PRK-' . date('Ymd') . '-' . $token;

        $check = $pdo->prepare("SELECT id_parkir FROM " . T_TRANSAKSI . " WHERE kode_karcis = ? LIMIT 1");
        $check->execute([$code]);
        if (!$check->fetch()) {
            return $code;
        }
    }
    // Fallback microseconds
    return 'PRK-' . date('YmdHis') . '-' . strtoupper(substr(uniqid(), -4));
}

// Fungsi Perhitungan Tarif Progresif & Batas Plafon Maksimal 24 Jam
function kalkulasiBiayaParkir($waktuMasukStr, $waktuKeluarStr, $tarifPerJam, $tarifMaks24Jam = 0) {
    $tz = new DateTimeZone('Asia/Jakarta');
    $masuk = new DateTime($waktuMasukStr, $tz);
    $keluar = new DateTime($waktuKeluarStr, $tz);

    $selisihDetik = max(0, $keluar->getTimestamp() - $masuk->getTimestamp());

    // 0 s/d 3600 detik = 1 jam pertama
    if ($selisihDetik <= 3600) {
        $durasiJam = 1;
    } else {
        $sisaDetik = $selisihDetik - 3600;
        $durasiJam = 1 + intval(ceil($sisaDetik / 3600));
    }

    $diff = $masuk->diff($keluar);
    $durasiTeks = ($diff->d > 0 ? "{$diff->d} hari " : "") . "{$diff->h} jam {$diff->i} menit";

    // Hitung biaya
    if ($tarifMaks24Jam > 0) {
        $hariPenuh = intval(floor($durasiJam / 24));
        $sisaJam = $durasiJam % 24;
        $biayaSisa = min($sisaJam * $tarifPerJam, $tarifMaks24Jam);
        $totalBiaya = ($hariPenuh * $tarifMaks24Jam) + $biayaSisa;
    } else {
        $totalBiaya = $durasiJam * $tarifPerJam;
    }

    return [
        'durasi_jam' => $durasiJam,
        'durasi_teks' => $durasiTeks,
        'biaya_parkir' => $totalBiaya,
        'selisih_detik' => $selisihDetik
    ];
}

// Fungsi Validasi Standar Nomor Polisi / Plat Kendaraan Indonesia (Korlantas Polri)
// Format resmi: [1-2 Huruf Kode Wilayah] [1-4 Digit Angka] [1-3 Huruf Seri Akhir]
// Contoh valid: B 1234 XYZ, D 1 AB, RI 1, AD 8888 AA, DK 999 X
function validasiPlatNomor($plat) {
    $clean = strtoupper(trim(preg_replace('/\s+/', ' ', $plat)));
    
    // Cek panjang karakter wajar
    if (strlen($clean) < 3 || strlen($clean) > 12) {
        return ['valid' => false, 'pesan' => 'Panjang nomor plat tidak valid (3 - 12 karakter)!', 'plat' => $clean];
    }

    // Regex Plat Indonesia dengan spasi atau tanpa spasi
    // Format: ^([A-Z]{1,2})\s*([1-9][0-9]{0,3})\s*([A-Z]{0,3})$
    $pattern = '/^([A-Z]{1,2})\s*([1-9][0-9]{0,3})\s*([A-Z]{1,3})$/';
    
    if (preg_match($pattern, $clean, $matches)) {
        // Standarisasi format spasi rapi: "B 1234 ABC"
        $formatted = $matches[1] . ' ' . $matches[2] . ' ' . $matches[3];
        return ['valid' => true, 'pesan' => 'Plat valid', 'plat' => $formatted];
    }

    // Khusus kendaraan dinas tanpa huruf belakang (Contoh: RI 1, B 12)
    $patternDinas = '/^([A-Z]{1,2})\s*([1-9][0-9]{0,3})$/';
    if (preg_match($patternDinas, $clean, $matches)) {
        $formatted = $matches[1] . ' ' . $matches[2];
        return ['valid' => true, 'pesan' => 'Plat valid', 'plat' => $formatted];
    }

    return [
        'valid' => false, 
        'pesan' => "Format plat nomor [$clean] tidak valid! Gunakan format standar Indonesia (Contoh: B 1234 ABC atau D 888 XY).",
        'plat' => $clean
    ];
}
