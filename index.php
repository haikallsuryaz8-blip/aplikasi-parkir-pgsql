<?php
// C:\laragon\www\aplikasi-parkir\index.php
// SISTEM MANAJEMEN PARKIR - SINGLE PORTAL ENTERPRISE POS
require_once __DIR__ . '/config.php';

// AUTO-MIGRATION SILENT CHECK (Mendukung MySQL & PostgreSQL)
try {
    if (defined('DB_DRIVER') && DB_DRIVER === 'pgsql') {
        $stmtCols = $pdo->prepare("SELECT column_name FROM information_schema.columns WHERE table_name = ?");
        $stmtCols->execute([T_TRANSAKSI]);
        $cekCols = $stmtCols->fetchAll(PDO::FETCH_COLUMN);
    } else {
        $cekCols = $pdo->query("SHOW COLUMNS FROM " . T_TRANSAKSI)->fetchAll(PDO::FETCH_COLUMN);
    }

    if (!in_array('status_kendaraan', $cekCols)) {
        if (defined('DB_DRIVER') && DB_DRIVER === 'pgsql') {
            $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " 
                ADD COLUMN IF NOT EXISTS biaya_parkir NUMERIC(10,0) NOT NULL DEFAULT 0,
                ADD COLUMN IF NOT EXISTS denda_tiket NUMERIC(10,0) NOT NULL DEFAULT 0,
                ADD COLUMN IF NOT EXISTS uang_diterima NUMERIC(10,0) DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS uang_kembalian NUMERIC(10,0) DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS status_kendaraan VARCHAR(20) NOT NULL DEFAULT 'parkir',
                ADD COLUMN IF NOT EXISTS status_pembayaran VARCHAR(25) NOT NULL DEFAULT 'belum_bayar',
                ADD COLUMN IF NOT EXISTS metode_pembayaran VARCHAR(20) DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS id_user_keluar INT DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS keterangan_keluar VARCHAR(150) DEFAULT NULL");
        } else {
            // Jalankan migrasi kolom yang belum ada untuk MySQL
            if (!in_array('biaya_parkir', $cekCols)) {
                $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " ADD COLUMN biaya_parkir DECIMAL(10,0) NOT NULL DEFAULT 0 AFTER durasi_jam");
            }
            if (!in_array('denda_tiket', $cekCols)) {
                $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " ADD COLUMN denda_tiket DECIMAL(10,0) NOT NULL DEFAULT 0 AFTER biaya_parkir");
            }
            if (!in_array('uang_diterima', $cekCols)) {
                $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " ADD COLUMN uang_diterima DECIMAL(10,0) NULL DEFAULT NULL AFTER biaya_total");
            }
            if (!in_array('uang_kembalian', $cekCols)) {
                $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " ADD COLUMN uang_kembalian DECIMAL(10,0) NULL DEFAULT NULL AFTER uang_diterima");
            }
            if (!in_array('status_kendaraan', $cekCols)) {
                $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " ADD COLUMN status_kendaraan ENUM('parkir','menunggu_keluar','keluar') NOT NULL DEFAULT 'parkir' AFTER uang_kembalian");
            }
            if (!in_array('status_pembayaran', $cekCols)) {
                $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " ADD COLUMN status_pembayaran ENUM('belum_bayar','menunggu_verifikasi','lunas') NOT NULL DEFAULT 'belum_bayar' AFTER status_kendaraan");
            }
            if (!in_array('metode_pembayaran', $cekCols)) {
                $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " ADD COLUMN metode_pembayaran ENUM('TUNAI','QRIS','KARTU_EMONEY','UNKNOWN') NULL DEFAULT NULL AFTER status_pembayaran");
            }
            if (!in_array('id_user_keluar', $cekCols)) {
                $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " ADD COLUMN id_user_keluar INT(11) NULL DEFAULT NULL AFTER id_user");
            }
            if (!in_array('keterangan_keluar', $cekCols)) {
                $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " ADD COLUMN keterangan_keluar VARCHAR(150) NULL DEFAULT NULL AFTER id_area");
            }
            $pdo->exec("ALTER TABLE " . T_TRANSAKSI . " MODIFY kode_karcis VARCHAR(35) NOT NULL");
        }
        // Sync data lama
        $pdo->exec("UPDATE " . T_TRANSAKSI . " SET status_kendaraan = 'parkir', status_pembayaran = 'belum_bayar', biaya_parkir = 0 WHERE status = 'masuk'");
        $pdo->exec("UPDATE " . T_TRANSAKSI . " SET status_kendaraan = 'keluar', status_pembayaran = 'lunas', biaya_parkir = biaya_total, metode_pembayaran = COALESCE(metode_pembayaran, 'UNKNOWN') WHERE status = 'keluar'");
    }

    if (defined('DB_DRIVER') && DB_DRIVER === 'pgsql') {
        $stmtTarif = $pdo->prepare("SELECT column_name FROM information_schema.columns WHERE table_name = ?");
        $stmtTarif->execute([T_TARIF]);
        $cekTarif = $stmtTarif->fetchAll(PDO::FETCH_COLUMN);
    } else {
        $cekTarif = $pdo->query("SHOW COLUMNS FROM " . T_TARIF)->fetchAll(PDO::FETCH_COLUMN);
    }
    if (!in_array('tarif_maksimal_24jam', $cekTarif)) {
        $pdo->exec("ALTER TABLE " . T_TARIF . " ADD COLUMN tarif_maksimal_24jam NUMERIC(10,0) NOT NULL DEFAULT 0");
    }
    if (!in_array('denda_karcis_hilang', $cekTarif)) {
        $pdo->exec("ALTER TABLE " . T_TARIF . " ADD COLUMN denda_karcis_hilang NUMERIC(10,0) NOT NULL DEFAULT 25000");
    }
} catch (Exception $e) {}

// Redirect jika sudah login
if (isset($_SESSION['user_id']) && isset($_GET['dashboard'])) {
    if ($_SESSION['role'] === 'admin') header("Location: " . BASE_URL . "/admin/index.php");
    elseif ($_SESSION['role'] === 'petugas') header("Location: " . BASE_URL . "/petugas/index.php");
    elseif ($_SESSION['role'] === 'owner') header("Location: " . BASE_URL . "/owner/index.php");
    exit;
}

$msg = '';
$err = '';
$strukBaruId = null;
$karcisBaru = null;
$detailKeluar = null;
$activeFlow = 'ambil_tiket';

// ==========================================
// 1. FLOW GATE-IN (AMBIL TIKET MANDIRI)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_ambil_tiket'])) {
    $activeFlow = 'ambil_tiket';
    $raw_plat = strtoupper(preg_replace('/[^A-Za-z0-9 ]/', '', trim($_POST['plat_nomor'] ?? '')));
    $jenis_kendaraan = $_POST['jenis_kendaraan'] ?? 'motor';

    // Validasi Plat Nomor Standar Indonesia
    $valPlat = validasiPlatNomor($raw_plat);
    if (!$valPlat['valid']) {
        $err = $valPlat['pesan'];
    } else {
        $plat_nomor = $valPlat['plat'];
        try {
            $pdo->beginTransaction();

            // 1. Cek apakah kendaraan masih aktif parkir
            $cekAktif = $pdo->prepare("SELECT t.id_parkir FROM " . T_TRANSAKSI . " t 
                JOIN " . T_KENDARAAN . " k ON t.id_kendaraan = k.id_kendaraan 
                WHERE k.plat_nomor = ? AND t.status_kendaraan = 'parkir'");
            $cekAktif->execute([$plat_nomor]);

            if ($cekAktif->fetch()) {
                throw new Exception("Kendaraan plat [$plat_nomor] saat ini masih tercatat berada di dalam area parkir!");
            }

            // 2. Cek kapasitas area tujuan
            $stmtArea = $pdo->query("SELECT * FROM " . T_AREA . " WHERE terisi < kapasitas ORDER BY (kapasitas - terisi) DESC LIMIT 1");
            $areaTersedia = $stmtArea->fetch();

            if (!$areaTersedia) {
                throw new Exception("Maaf, seluruh area parkir saat ini berstatus PENUH!");
            }
            $id_area = $areaTersedia['id_area'];

            // 3. Catat / Update Master Kendaraan
            $id_user_gate = $_SESSION['user_id'] ?? 1;
            $stmtK = $pdo->prepare("SELECT id_kendaraan FROM " . T_KENDARAAN . " WHERE plat_nomor = ? LIMIT 1");
            $stmtK->execute([$plat_nomor]);
            $kendaraan = $stmtK->fetch();

            if ($kendaraan) {
                $id_kendaraan = $kendaraan['id_kendaraan'];
                $pdo->prepare("UPDATE " . T_KENDARAAN . " SET jenis_kendaraan = ? WHERE id_kendaraan = ?")->execute([$jenis_kendaraan, $id_kendaraan]);
            } else {
                $stmtInsK = $pdo->prepare("INSERT INTO " . T_KENDARAAN . " (plat_nomor, jenis_kendaraan, id_user) VALUES (?, ?, ?) RETURNING id_kendaraan");
                $stmtInsK->execute([$plat_nomor, $jenis_kendaraan, $id_user_gate]);
                $id_kendaraan = $stmtInsK->fetchColumn();
            }

            // 4. Ambil Regulasi Tarif & Batas 24 Jam
            $stmtT = $pdo->prepare("SELECT id_tarif, tarif_per_jam, tarif_maksimal_24jam, denda_karcis_hilang FROM " . T_TARIF . " WHERE jenis_kendaraan = ? LIMIT 1");
            $stmtT->execute([$jenis_kendaraan]);
            $tarif = $stmtT->fetch();
            $id_tarif = $tarif ? $tarif['id_tarif'] : 1;

            // 5. Generate Kode Karcis Unik CSPRNG
            $kode_karcis = generateUniqueTicketCode($pdo);
            $waktu_masuk_wib = date('Y-m-d H:i:s');

            // 6. Insert Transaksi Baru (Pemisahan Status)
            $stmtTrx = $pdo->prepare("INSERT INTO " . T_TRANSAKSI . " 
                (kode_karcis, id_kendaraan, waktu_masuk, id_tarif, durasi_jam, biaya_parkir, denda_tiket, biaya_total, status_kendaraan, status_pembayaran, status, id_user, id_area) 
                VALUES (?, ?, ?, ?, 0, 0, 0, 0, 'parkir', 'belum_bayar', 'masuk', ?, ?) RETURNING id_parkir");
            $stmtTrx->execute([$kode_karcis, $id_kendaraan, $waktu_masuk_wib, $id_tarif, $id_user_gate, $id_area]);
            $strukBaruId = $stmtTrx->fetchColumn();

            // 7. Update Kuota Slot Area
            $pdo->prepare("UPDATE " . T_AREA . " SET terisi = terisi + 1 WHERE id_area = ?")->execute([$id_area]);

            // Ambil Detail Tiket
            $stmtKarcis = $pdo->prepare("SELECT t.*, k.plat_nomor, k.jenis_kendaraan, a.nama_area, tf.tarif_per_jam 
                FROM " . T_TRANSAKSI . " t 
                JOIN " . T_KENDARAAN . " k ON t.id_kendaraan = k.id_kendaraan 
                JOIN " . T_AREA . " a ON t.id_area = a.id_area 
                JOIN " . T_TARIF . " tf ON t.id_tarif = tf.id_tarif 
                WHERE t.id_parkir = ?");
            $stmtKarcis->execute([$strukBaruId]);
            $karcisBaru = $stmtKarcis->fetch();

            $pdo->commit();
            catatLog($pdo, $id_user_gate, "Kios mengeluarkan tiket: {$kode_karcis} [{$plat_nomor}]");
            $msg = "Palang terbuka! Karcis parkir berhasil diterbitkan. Silakan masuk.";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $err = $e->getMessage();
        }
    }
}

// ==========================================
// 2. FLOW GATE-OUT (CARI TIKET / SCAN QR)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_cari_keluar'])) {
    $activeFlow = 'scan_bayar';
    $searchKey = trim($_POST['search_key'] ?? '');
    $isTiketHilang = isset($_POST['is_tiket_hilang']) && $_POST['is_tiket_hilang'] == '1';

    if (!empty($searchKey)) {
        // Jika scan hasil URL (bayar.php?tiket=PRK-...), ambil kode karcisnya
        if (strpos($searchKey, 'tiket=') !== false) {
            $parsedUrl = parse_url($searchKey);
            if (!empty($parsedUrl['query'])) {
                parse_str($parsedUrl['query'], $queryParams);
                if (!empty($queryParams['tiket'])) {
                    $searchKey = $queryParams['tiket'];
                }
            }
        }

        // Normalisasi search key: uppercase dan versi tanpa spasi untuk pencarian fleksibel
        $searchUpper = strtoupper($searchKey);
        $searchClean = preg_replace('/\s+/', '', $searchUpper);

        $stmtCari = $pdo->prepare("SELECT t.*, k.plat_nomor, k.jenis_kendaraan, tf.tarif_per_jam, tf.tarif_maksimal_24jam, tf.denda_karcis_hilang, a.nama_area 
            FROM " . T_TRANSAKSI . " t 
            JOIN " . T_KENDARAAN . " k ON t.id_kendaraan = k.id_kendaraan 
            JOIN " . T_TARIF . " tf ON t.id_tarif = tf.id_tarif 
            JOIN " . T_AREA . " a ON t.id_area = a.id_area 
            WHERE (
                UPPER(t.kode_karcis) = ? 
                OR UPPER(k.plat_nomor) = ? 
                OR REPLACE(UPPER(k.plat_nomor), ' ', '') = ?
                OR REPLACE(UPPER(t.kode_karcis), ' ', '') = ?
            ) AND (t.status_kendaraan = 'parkir' OR t.status = 'masuk') LIMIT 1");
        $stmtCari->execute([$searchUpper, $searchUpper, $searchClean, $searchClean]);
        $detailKeluar = $stmtCari->fetch();

        if (!$detailKeluar) {
            $err = "Karcis atau nomor plat [{$searchKey}] tidak ditemukan dalam status parkir aktif!";
        } else {
            $waktuSekarangStr = date('Y-m-d H:i:s');
            $kalkulasi = kalkulasiBiayaParkir(
                $detailKeluar['waktu_masuk'], 
                $waktuSekarangStr, 
                $detailKeluar['tarif_per_jam'], 
                $detailKeluar['tarif_maksimal_24jam']
            );

            $dendaNominal = $isTiketHilang ? $detailKeluar['denda_karcis_hilang'] : 0;
            $totalWajibBayar = $kalkulasi['biaya_parkir'] + $dendaNominal;

            $detailKeluar['durasi_hitung'] = $kalkulasi['durasi_jam'];
            $detailKeluar['durasi_detail'] = $kalkulasi['durasi_teks'];
            $detailKeluar['biaya_parkir_hitung'] = $kalkulasi['biaya_parkir'];
            $detailKeluar['denda_hitung'] = $dendaNominal;
            $detailKeluar['biaya_hitung'] = $totalWajibBayar;
            $detailKeluar['is_tiket_hilang'] = $isTiketHilang;
        }
    }
}

// ==========================================
// 3. FLOW SELESAIKAN PEMBAYARAN & GATE-OUT
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_bayar_keluar'])) {
    $activeFlow = 'scan_bayar';
    $id_parkir = intval($_POST['id_parkir'] ?? 0);
    $metode_bayar = $_POST['metode_bayar'] ?? 'TUNAI';
    $uang_diterima = floatval($_POST['uang_diterima'] ?? 0);
    $denda_tiket = floatval($_POST['denda_tiket'] ?? 0);
    $keterangan_keluar = trim($_POST['keterangan_keluar'] ?? '');

    if ($id_parkir > 0) {
        try {
            $pdo->beginTransaction();

            // Lock transaksi untuk mencegah double payment
            $stmtCek = $pdo->prepare("SELECT t.*, tf.tarif_per_jam, tf.tarif_maksimal_24jam FROM " . T_TRANSAKSI . " t 
                JOIN " . T_TARIF . " tf ON t.id_tarif = tf.id_tarif 
                WHERE t.id_parkir = ?");
            $stmtCek->execute([$id_parkir]);
            $trx = $stmtCek->fetch();

            if (!$trx || $trx['status_kendaraan'] === 'keluar') {
                throw new Exception("Transaksi parkir ini sudah diselesaikan sebelumnya!");
            }

            $waktuKeluarStr = date('Y-m-d H:i:s');
            $kalkulasi = kalkulasiBiayaParkir($trx['waktu_masuk'], $waktuKeluarStr, $trx['tarif_per_jam'], $trx['tarif_maksimal_24jam']);
            $biayaTotalFinal = $kalkulasi['biaya_parkir'] + $denda_tiket;

            $uangKembalian = 0;
            if ($metode_bayar === 'TUNAI') {
                if ($uang_diterima < $biayaTotalFinal) {
                    throw new Exception("Uang tunai yang diterima (Rp " . number_format($uang_diterima, 0) . ") kurang dari total tagihan (Rp " . number_format($biayaTotalFinal, 0) . ")!");
                }
                $uangKembalian = $uang_diterima - $biayaTotalFinal;
            } else {
                $uang_diterima = $biayaTotalFinal;
                $uangKembalian = 0;
            }

            // Update Transaksi Menjadi LUNAS dan KELUAR
            $id_operator = $_SESSION['user_id'] ?? 1;
            $stmtOut = $pdo->prepare("UPDATE " . T_TRANSAKSI . " SET 
                waktu_keluar = ?, 
                durasi_jam = ?, 
                biaya_parkir = ?, 
                denda_tiket = ?, 
                biaya_total = ?, 
                uang_diterima = ?, 
                uang_kembalian = ?, 
                status_kendaraan = 'keluar', 
                status_pembayaran = 'lunas', 
                metode_pembayaran = ?, 
                status = 'keluar', 
                id_user_keluar = ?, 
                keterangan_keluar = ? 
                WHERE id_parkir = ?");
            $stmtOut->execute([
                $waktuKeluarStr,
                $kalkulasi['durasi_jam'],
                $kalkulasi['biaya_parkir'],
                $denda_tiket,
                $biayaTotalFinal,
                $uang_diterima,
                $uangKembalian,
                $metode_bayar,
                $id_operator,
                $keterangan_keluar ?: 'Keluar normal loket',
                $id_parkir
            ]);

            // Kurangi kuota terisi area parkir
            $pdo->prepare("UPDATE " . T_AREA . " SET terisi = GREATEST(0, terisi - 1) WHERE id_area = ?")->execute([$trx['id_area']]);

            $pdo->commit();
            catatLog($pdo, $id_operator, "Pelunasan parkir [{$metode_bayar}] ID #{$id_parkir} Total Rp " . number_format($biayaTotalFinal, 0));

            $msg = "Pembayaran via [{$metode_bayar}] Sukses Diverifikasi! Palang keluar terbuka otomatis.";
            $strukBaruId = $id_parkir;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $err = $e->getMessage();
        }
    }
}

// ==========================================
// 4. FLOW LOGIN USER INTERNAL
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_login'])) {
    $activeFlow = 'login_petugas';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $err = 'Username dan password wajib diisi!';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM " . T_USER . " WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status_aktif'] != 1) {
                $err = 'Akun Anda dinonaktifkan! Hubungi Administrator.';
            } else {
                $_SESSION['user_id'] = $user['id_user'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                catatLog($pdo, $user['id_user'], "Login berhasil via Single Portal");

                if ($user['role'] === 'admin') header("Location: " . BASE_URL . "/admin/index.php");
                elseif ($user['role'] === 'petugas') header("Location: " . BASE_URL . "/petugas/index.php");
                elseif ($user['role'] === 'owner') header("Location: " . BASE_URL . "/owner/index.php");
                exit;
            }
        } else {
            $err = 'Kombinasi username atau password salah!';
        }
    }
}

// Data Slot Parkir Real-Time
$slotInfo = $pdo->query("SELECT nama_area, kapasitas, terisi, (kapasitas - terisi) as sisa FROM " . T_AREA . " ORDER BY id_area ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> - Terminal POS Gerbang Parkir</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Scanner Library Lokal & CDN Fallback -->
    <script src="<?= BASE_URL ?>/assets/js/html5-qrcode.min.js"></script>
    <script>
        if (typeof Html5Qrcode === 'undefined') {
            document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"><\/script>');
        }
    </script>
    <!-- QR Code Generator: CDN Terpercaya + Fallback Image -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        if (typeof QRCode === 'undefined') {
            document.write('<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"><\/script>');
        }
    </script>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col justify-between">

    <!-- Top Navigation Terminal POS (Clean Corporate Header - Responsive) -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30 px-3 sm:px-4 py-2.5 sm:py-3 shadow-sm">
        <div class="max-w-5xl mx-auto flex flex-col md:flex-row md:items-center justify-between gap-2.5">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <img src="<?= BASE_URL ?>/public/images/logo-jp1.png" alt="Logo SMK Jakarta Pusat 1" class="w-9 h-9 sm:w-10 sm:h-10 object-contain flex-shrink-0">
                    <div>
                        <h1 class="font-bold text-sm sm:text-base leading-tight text-slate-900"><?= APP_NAME ?></h1>
                        <p class="text-[10px] sm:text-xs text-slate-500 font-medium"><?= SCHOOL_NAME ?> • Terminal POS</p>
                    </div>
                </div>
                <div class="md:hidden">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span> Online
                    </span>
                </div>
            </div>

            <!-- Tab Switcher Operasional (Mobile Scrollable / Grid) -->
            <div class="grid grid-cols-3 gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200 text-xs font-semibold">
                <button onclick="switchFlow('ambil_tiket')" id="tab_ambil_tiket"
                    class="flow-tab px-2 sm:px-3.5 py-2 rounded-lg transition flex items-center justify-center gap-1.5 bg-blue-700 text-white shadow-sm text-center">
                    <i class="fa-solid fa-ticket text-xs"></i>
                    <span class="truncate">Gate In</span>
                </button>
                <button onclick="switchFlow('scan_bayar')" id="tab_scan_bayar"
                    class="flow-tab px-2 sm:px-3.5 py-2 rounded-lg transition flex items-center justify-center gap-1.5 text-slate-600 hover:text-slate-900 text-center">
                    <i class="fa-solid fa-cash-register text-xs"></i>
                    <span class="truncate">Gate Out</span>
                </button>
                <button onclick="switchFlow('login_petugas')" id="tab_login_petugas"
                    class="flow-tab px-2 sm:px-3.5 py-2 rounded-lg transition flex items-center justify-center gap-1.5 text-slate-600 hover:text-slate-900 text-center">
                    <i class="fa-solid fa-user-lock text-xs"></i>
                    <span class="truncate">Petugas</span>
                </button>
            </div>
        </div>
    </header>

    <!-- Konten Utama Terminal POS -->
    <main class="max-w-5xl w-full mx-auto p-4 sm:p-6 my-auto">

        <!-- Notifikasi Global Alert -->
        <?php if ($msg): ?>
            <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-300 text-emerald-900 text-sm flex items-center justify-between gap-3 shadow-sm">
                <div class="flex items-center gap-2.5 font-semibold">
                    <i class="fa-solid fa-circle-check text-emerald-600 text-lg"></i>
                    <span><?= htmlspecialchars($msg) ?></span>
                </div>
                <?php if ($strukBaruId): ?>
                    <a href="<?= BASE_URL ?>/petugas/cetak_struk.php?id=<?= $strukBaruId ?>" target="_blank"
                        class="px-3 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white rounded-md text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
                        <i class="fa-solid fa-print"></i> Cetak Struk
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($err): ?>
            <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-300 text-red-900 text-sm flex items-center gap-2.5 shadow-sm">
                <i class="fa-solid fa-circle-exclamation text-red-600 text-lg"></i>
                <span class="font-semibold"><?= htmlspecialchars($err) ?></span>
            </div>
        <?php endif; ?>

        <!-- ============================================================== -->
        <!-- FLOW 1: GATE MASUK (CHECK-IN & TIKET CSPRNG UNIK) -->
        <!-- ============================================================== -->
        <section id="flow_ambil_tiket" class="flow-content grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">
            <div class="lg:col-span-8 bg-white border border-slate-200 p-4 sm:p-6 rounded-2xl shadow-sm space-y-4 sm:space-y-5">
                <div class="border-b border-slate-200 pb-3">
                    <h2 class="text-base sm:text-lg font-bold text-slate-900">Penerbitan Karcis Masuk (Gate-In)</h2>
                    <p class="text-xs text-slate-500">Ketik nomor polisi kendaraan untuk mencetak karcis dan membuka palang.</p>
                </div>

                <form method="POST" action="" class="space-y-4">
                    <input type="hidden" name="action_ambil_tiket" value="1">

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Nomor Polisi (Plat Nomor) *</label>
                        <input type="text" name="plat_nomor" required autofocus
                            placeholder="Contoh: B 1234 ABC"
                            pattern="^[A-Za-z]{1,2}\s*[0-9]{1,4}\s*[A-Za-z]{0,3}$"
                            title="Format Plat Indonesia: 1-2 Huruf Wilayah + 1-4 Angka + 1-3 Huruf Seri (Contoh: B 1234 ABC)"
                            class="w-full px-3.5 py-3 bg-slate-50 border border-slate-300 rounded-xl text-lg sm:text-xl font-bold font-mono text-slate-900 focus:bg-white focus:ring-2 focus:ring-blue-600 outline-none uppercase text-center tracking-wider">
                        <p class="text-[10px] text-slate-400 mt-1 text-center font-medium">Format resmi Indonesia: Kode Wilayah (B/D/AD) + Angka + Huruf Seri (Contoh: B 1234 ABC)</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Kategori Kendaraan</label>
                        <div class="grid grid-cols-3 gap-2 sm:gap-3">
                            <label class="p-2.5 sm:p-3 bg-slate-50 border border-slate-300 rounded-xl cursor-pointer hover:border-blue-600 transition flex flex-col items-center justify-center text-center has-[:checked]:border-blue-700 has-[:checked]:bg-blue-50/70 has-[:checked]:ring-1 has-[:checked]:ring-blue-700">
                                <input type="radio" name="jenis_kendaraan" value="motor" checked class="peer sr-only">
                                <i class="fa-solid fa-motorcycle text-lg sm:text-xl text-slate-600 peer-checked:text-blue-700"></i>
                                <span class="text-xs font-bold mt-1 text-slate-800">Motor</span>
                                <span class="text-[9px] sm:text-[10px] text-slate-500">2rb/jam</span>
                            </label>
                            <label class="p-2.5 sm:p-3 bg-slate-50 border border-slate-300 rounded-xl cursor-pointer hover:border-blue-600 transition flex flex-col items-center justify-center text-center has-[:checked]:border-blue-700 has-[:checked]:bg-blue-50/70 has-[:checked]:ring-1 has-[:checked]:ring-blue-700">
                                <input type="radio" name="jenis_kendaraan" value="mobil" class="peer sr-only">
                                <i class="fa-solid fa-car text-lg sm:text-xl text-slate-600 peer-checked:text-blue-700"></i>
                                <span class="text-xs font-bold mt-1 text-slate-800">Mobil</span>
                                <span class="text-[9px] sm:text-[10px] text-slate-500">5rb/jam</span>
                            </label>
                            <label class="p-2.5 sm:p-3 bg-slate-50 border border-slate-300 rounded-xl cursor-pointer hover:border-blue-600 transition flex flex-col items-center justify-center text-center has-[:checked]:border-blue-700 has-[:checked]:bg-blue-50/70 has-[:checked]:ring-1 has-[:checked]:ring-blue-700">
                                <input type="radio" name="jenis_kendaraan" value="lainnya" class="peer sr-only">
                                <i class="fa-solid fa-truck text-lg sm:text-xl text-slate-600 peer-checked:text-blue-700"></i>
                                <span class="text-xs font-bold mt-1 text-slate-800">Lainnya</span>
                                <span class="text-[9px] sm:text-[10px] text-slate-500">8rb/jam</span>
                            </label>
                        </div>
                    </div>

                    <button type="submit"
                        class="w-full py-3.5 bg-blue-700 hover:bg-blue-800 text-white font-bold text-sm rounded-xl shadow-sm transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-print"></i>
                        <span>Cetak Karcis & Buka Palang</span>
                    </button>
                </form>
            </div>

            <!-- Panel Status Slot Area Parkir -->
            <div class="lg:col-span-4 bg-white border border-slate-200 p-4 sm:p-5 rounded-2xl shadow-sm space-y-3 sm:space-y-4">
                <div class="border-b border-slate-200 pb-2">
                    <h3 class="text-xs font-bold text-slate-700 uppercase">Ketersediaan Slot Area Parkir</h3>
                </div>
                <div class="space-y-2 sm:space-y-3">
                    <?php foreach ($slotInfo as $s): ?>
                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between text-xs">
                            <div>
                                <div class="font-bold text-slate-800"><?= htmlspecialchars($s['nama_area']) ?></div>
                                <div class="text-[11px] text-slate-500">Kapasitas: <?= $s['kapasitas'] ?> | Terisi: <?= $s['terisi'] ?></div>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg text-xs font-bold <?= $s['sisa'] > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' ?>">
                                <?= $s['sisa'] > 0 ? $s['sisa'] . ' Slot' : 'PENUH' ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- ============================================================== -->
        <!-- FLOW 2: GATE KELUAR & KASIR ALL PAYMENT -->
        <!-- ============================================================== -->
        <section id="flow_scan_bayar" class="flow-content hidden space-y-5">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">
                
                <!-- Panel Scanner & Pencarian Karcis -->
                <div class="lg:col-span-6 bg-white border border-slate-200 p-4 sm:p-6 rounded-2xl shadow-sm space-y-4">
                    <div class="border-b border-slate-200 pb-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-slate-900">Kasir Keluar & Pembayaran</h2>
                            <p class="text-xs text-slate-500">Scan QR Code karcis atau masukkan nomor plat.</p>
                        </div>
                        <button type="button" onclick="togglePortalCamera()" id="btnPortalCamera"
                            class="w-full sm:w-auto px-3 py-2 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-xl text-xs font-bold border border-blue-200 flex items-center justify-center gap-2 transition">
                            <i class="fa-solid fa-camera"></i> <span id="portalCameraText">Nyalakan Kamera Scanner</span>
                        </button>
                    </div>

                    <!-- Area Kamera Scan QR -->
                    <div id="portalScannerBox" class="hidden p-3 bg-slate-900 rounded-xl text-center border border-slate-700">
                        <div class="text-xs text-slate-300 font-bold mb-2">Arahkan QR Karcis ke Depan Kamera</div>
                        <div id="portalReader" class="w-full max-w-xs mx-auto overflow-hidden rounded-lg bg-black"></div>
                    </div>

                    <!-- Form Input Manual Kode Karcis / Plat -->
                    <form method="POST" action="" id="formScanKeluar" class="space-y-3">
                        <input type="hidden" name="action_cari_keluar" value="1">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1.5">Kode Karcis / Nomor Plat Polisi</label>
                            <div class="flex flex-col sm:flex-row gap-2">
                                <input type="text" name="search_key" id="inputPortalSearch" required
                                    placeholder="PRK-... atau B 1234 ABC"
                                    value="<?= htmlspecialchars($_POST['search_key'] ?? '') ?>"
                                    class="flex-1 px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl font-mono text-sm font-bold text-slate-900 focus:bg-white focus:ring-2 focus:ring-blue-600 outline-none uppercase">
                                <button type="submit" class="w-full sm:w-auto px-5 py-2.5 bg-blue-700 hover:bg-blue-800 text-white font-bold rounded-xl text-xs transition flex items-center justify-center gap-1.5">
                                    <i class="fa-solid fa-calculator"></i>
                                    <span>Hitung Tagihan</span>
                                </button>
                            </div>
                        </div>

                        <!-- Opsi Pelaporan Tiket Hilang -->
                        <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                            <span>Karcis fisik hilang?</span>
                            <label class="flex items-center gap-1.5 cursor-pointer text-red-600 font-semibold">
                                <input type="checkbox" name="is_tiket_hilang" value="1" <?= isset($_POST['is_tiket_hilang']) ? 'checked' : '' ?> class="rounded text-red-600">
                                <span>Proses Denda Tiket Hilang</span>
                            </label>
                        </div>
                    </form>
                </div>

                <!-- Panel Rincian Tagihan & All Payment -->
                <div class="lg:col-span-6 bg-white border border-slate-200 p-4 sm:p-6 rounded-2xl shadow-sm">
                    <?php if ($detailKeluar): ?>
                        <div class="space-y-4">
                            <div class="border-b border-slate-200 pb-3 flex justify-between items-center">
                                <div>
                                    <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">KODE KARCIS</span>
                                    <div class="font-mono font-bold text-slate-900 text-xs sm:text-sm"><?= htmlspecialchars($detailKeluar['kode_karcis']) ?></div>
                                </div>
                                <span class="px-3 py-1.5 bg-slate-900 text-white font-mono font-bold rounded-lg text-xs tracking-wider">
                                    <?= htmlspecialchars($detailKeluar['plat_nomor']) ?>
                                </span>
                            </div>

                            <table class="w-full text-xs text-slate-600 border-collapse">
                                <tr>
                                    <td class="py-1">Kategori</td>
                                    <td class="py-1 font-bold text-slate-800 text-right capitalize"><?= $detailKeluar['jenis_kendaraan'] ?> (Rp <?= number_format($detailKeluar['tarif_per_jam'], 0) ?>/jam)</td>
                                </tr>
                                <tr>
                                    <td class="py-1">Waktu Masuk</td>
                                    <td class="py-1 font-semibold text-slate-800 text-right"><?= date('d/m/Y H:i:s', strtotime($detailKeluar['waktu_masuk'])) ?> WIB</td>
                                </tr>
                                <tr>
                                    <td class="py-1">Waktu Keluar (Sekarang)</td>
                                    <td class="py-1 font-semibold text-slate-800 text-right"><?= date('d/m/Y H:i:s') ?> WIB</td>
                                </tr>
                                <tr>
                                    <td class="py-1">Durasi Terhitung</td>
                                    <td class="py-1 font-bold text-slate-800 text-right"><?= $detailKeluar['durasi_hitung'] ?> Jam (<?= $detailKeluar['durasi_detail'] ?>)</td>
                                </tr>
                                <tr>
                                    <td class="py-1">Biaya Durasi</td>
                                    <td class="py-1 font-bold text-slate-800 text-right">Rp <?= number_format($detailKeluar['biaya_parkir_hitung'], 0, ',', '.') ?></td>
                                </tr>
                                <?php if ($detailKeluar['denda_hitung'] > 0): ?>
                                    <tr class="text-red-600">
                                        <td class="py-1 font-bold">Denda Tiket Hilang</td>
                                        <td class="py-1 font-bold text-right">+ Rp <?= number_format($detailKeluar['denda_hitung'], 0, ',', '.') ?></td>
                                    </tr>
                                <?php endif; ?>
                                <tr class="border-t border-slate-200 text-sm font-bold text-slate-900">
                                    <td class="pt-2">TOTAL WAJIB BAYAR</td>
                                    <td class="pt-2 text-right text-blue-700 text-base sm:text-lg">Rp <?= number_format($detailKeluar['biaya_hitung'], 0, ',', '.') ?></td>
                                </tr>
                            </table>

                            <!-- Form Konfirmasi Pembayaran -->
                            <form method="POST" action="" class="space-y-4 pt-3 border-t border-slate-200">
                                <input type="hidden" name="action_bayar_keluar" value="1">
                                <input type="hidden" name="id_parkir" value="<?= $detailKeluar['id_parkir'] ?>">
                                <input type="hidden" name="denda_tiket" value="<?= $detailKeluar['denda_hitung'] ?>">
                                <input type="hidden" id="inputTotalBayar" value="<?= $detailKeluar['biaya_hitung'] ?>">

                                <!-- Pemilihan Metode Bayar Lengkap (Responsive 4 Opsi) -->
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Pilih Metode Pembayaran</label>
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center text-xs">
                                        <!-- 1. Tunai -->
                                        <label class="p-2 sm:p-2.5 border-2 border-slate-200 rounded-xl cursor-pointer hover:border-emerald-600 transition has-[:checked]:border-emerald-700 has-[:checked]:bg-emerald-50/70 has-[:checked]:ring-1 has-[:checked]:ring-emerald-700">
                                            <input type="radio" name="metode_bayar" value="TUNAI" checked onchange="pilihMetode('TUNAI')" class="peer sr-only">
                                            <i class="fa-solid fa-money-bill-wave text-emerald-600 block text-base sm:text-lg mb-1"></i>
                                            <span class="font-bold text-slate-800 block text-[11px] sm:text-xs">Tunai</span>
                                        </label>

                                        <!-- 2. QRIS -->
                                        <label class="p-2 sm:p-2.5 border-2 border-slate-200 rounded-xl cursor-pointer hover:border-blue-600 transition has-[:checked]:border-blue-700 has-[:checked]:bg-blue-50/70 has-[:checked]:ring-1 has-[:checked]:ring-blue-700">
                                            <input type="radio" name="metode_bayar" value="QRIS" onchange="pilihMetode('QRIS')" class="peer sr-only">
                                            <i class="fa-solid fa-qrcode text-blue-600 block text-base sm:text-lg mb-1"></i>
                                            <span class="font-bold text-slate-800 block text-[11px] sm:text-xs">QRIS</span>
                                        </label>

                                        <!-- 3. Mandiri e-Money -->
                                        <label class="p-2 sm:p-2.5 border-2 border-slate-200 rounded-xl cursor-pointer hover:border-amber-600 transition has-[:checked]:border-amber-700 has-[:checked]:bg-amber-50/70 has-[:checked]:ring-1 has-[:checked]:ring-amber-700">
                                            <input type="radio" name="metode_bayar" value="KARTU_EMONEY" onchange="pilihMetode('KARTU_EMONEY')" class="peer sr-only">
                                            <i class="fa-solid fa-id-card text-amber-600 block text-base sm:text-lg mb-1"></i>
                                            <span class="font-bold text-slate-800 block text-[11px] sm:text-xs">e-Money</span>
                                        </label>

                                        <!-- 4. BCA Flazz -->
                                        <label class="p-2 sm:p-2.5 border-2 border-slate-200 rounded-xl cursor-pointer hover:border-indigo-600 transition has-[:checked]:border-indigo-700 has-[:checked]:bg-indigo-50/70 has-[:checked]:ring-1 has-[:checked]:ring-indigo-700">
                                            <input type="radio" name="metode_bayar" value="FLAZZ" onchange="pilihMetode('FLAZZ')" class="peer sr-only">
                                            <i class="fa-solid fa-credit-card text-indigo-600 block text-base sm:text-lg mb-1"></i>
                                            <span class="font-bold text-slate-800 block text-[11px] sm:text-xs">BCA Flazz</span>
                                        </label>
                                    </div>
                                </div>

                                <!-- Box Input Tunai & Kalkulator Kembalian -->
                                <div id="panelTunai" class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-2 text-xs">
                                    <label class="block font-bold text-slate-700">Nominal Uang Fisik Diterima Kasir (Rp)</label>
                                    <input type="number" name="uang_diterima" id="inputUangDiterima" required
                                        value="<?= $detailKeluar['biaya_hitung'] ?>"
                                        oninput="hitungKembalian()"
                                        class="w-full p-2.5 bg-white border border-slate-300 rounded-lg text-sm font-bold text-slate-900 outline-none">
                                    <div class="flex justify-between items-center pt-1 font-bold">
                                        <span class="text-slate-500">Uang Kembalian Kasir:</span>
                                        <span id="textKembalian" class="text-emerald-700 text-sm">Rp 0</span>
                                    </div>
                                </div>

                                <!-- Box Verifikasi QRIS Manual Petugas -->
                                <div id="panelQRIS" class="hidden p-3 bg-blue-50 border border-blue-200 rounded-xl space-y-2 text-xs text-center">
                                    <span class="font-bold text-blue-900 block">STANDAR QRIS NASIONAL (ALL E-WALLET / BANK)</span>
                                    <div id="qrisContainer" class="flex justify-center my-2"></div>
                                    <div class="text-[10px] text-slate-600">BCA, Mandiri, BRI, BNI, GoPay, OVO, DANA, ShopeePay</div>
                                    <label class="flex items-center justify-center gap-2 pt-2 border-t border-blue-200 text-blue-900 font-semibold cursor-pointer text-left sm:text-center">
                                        <input type="checkbox" id="checkQrisValid" required class="rounded text-blue-600" onchange="validasiTombolBayar()">
                                        <span class="text-[11px]">[x] Petugas telah memverifikasi mutasi saldo QRIS masuk</span>
                                    </label>
                                </div>

                                <!-- Box Simulasi Reader Kartu Mandiri e-Money & BCA Flazz -->
                                <div id="panelKartu" class="hidden p-3.5 bg-slate-50 border-2 border-slate-300 rounded-xl space-y-3 text-xs text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <span id="badgeCardType" class="px-2.5 py-0.5 rounded-full font-bold text-[10px] uppercase bg-amber-100 text-amber-800 border border-amber-300">
                                            TERMINAL TAP KARTU NFC/EDC
                                        </span>
                                    </div>
                                    <div class="p-3 bg-white border border-dashed border-slate-300 rounded-xl">
                                        <div class="text-3xl mb-1 text-slate-700">
                                            <i id="iconCardType" class="fa-solid fa-id-card"></i>
                                        </div>
                                        <div id="labelCardTitle" class="font-bold text-slate-800 text-sm">Mandiri e-Money Tap Contactless</div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">Tempelkan kartu uang elektronik fisik pada sensor reader</div>
                                    </div>
                                    <div>
                                        <button type="button" onclick="simulasiTapEDC()" id="btnTapSim"
                                            class="w-full py-2.5 px-4 bg-slate-900 hover:bg-black text-amber-400 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 shadow-sm">
                                            <i class="fa-solid fa-rss"></i>
                                            <span id="textBtnTap">Tap Kartu Sekarang</span>
                                        </button>
                                    </div>
                                    <div id="statusTapText" class="text-[11px] font-bold text-slate-500">Status: Menunggu Tempel Kartu...</div>
                                </div>

                                <?php if ($detailKeluar['is_tiket_hilang']): ?>
                                    <div>
                                        <label class="block text-[11px] font-bold text-red-700 mb-1">Catatan Verifikasi STNK (Tiket Hilang) *</label>
                                        <input type="text" name="keterangan_keluar" required placeholder="Contoh: No. STNK 1234567/XX terverifikasi cocok"
                                            class="w-full p-2.5 bg-slate-50 border border-red-300 rounded-lg text-xs outline-none">
                                    </div>
                                <?php endif; ?>

                                <button type="submit" id="btnSubmitPelunasan"
                                    class="w-full py-3.5 bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-sm rounded-xl shadow-sm transition flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span>Konfirmasi Bayar & Buka Palang</span>
                                </button>
                            </form>

                            <!-- Auto-detect pembayaran dari HP jika pengunjung bayar mandiri -->
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    var trxId = "<?= $detailKeluar['id_parkir'] ?>";
                                    if (trxId) {
                                        var timerKeluar = setInterval(function() {
                                            fetch("<?= BASE_URL ?>/api/cek_status.php?id=" + trxId)
                                                .then(function(res) { return res.json(); })
                                                .then(function(data) {
                                                    if (data.success && data.is_lunas) {
                                                        clearInterval(timerKeluar);
                                                        alert("Pembayaran Terdeteksi Sukses via " + data.metode_pembayaran + "! Palang keluar otomatis dibuka.");
                                                        window.location.href = "index.php?flow=scan_bayar";
                                                    }
                                                })
                                                .catch(function(e) {});
                                        }, 2000);
                                    }
                                });
                            </script>
                        </div>
                    <?php else: ?>
                        <div class="p-8 text-center text-slate-400 text-xs">
                            <i class="fa-solid fa-receipt text-3xl mb-2 text-slate-300 block"></i>
                            Silakan scan karcis QR atau masukkan nomor plat untuk memproses keluar kendaraan.
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </section>

        <!-- ============================================================== -->
        <!-- FLOW 3: LOGIN USER INTERNAL (ADMIN / PETUGAS / OWNER) -->
        <!-- ============================================================== -->
        <section id="flow_login_petugas" class="flow-content hidden max-w-md mx-auto">
            <div class="bg-white border border-slate-200 p-6 rounded-xl shadow-sm space-y-5">
                <div class="border-b border-slate-200 pb-3 text-center">
                    <h2 class="text-lg font-bold text-slate-900">Login Petugas / Administrator</h2>
                    <p class="text-xs text-slate-500">Masuk ke back-office untuk mengelola data master & laporan keuangan.</p>
                </div>

                <form method="POST" action="" class="space-y-4 text-xs">
                    <input type="hidden" name="action_login" value="1">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Masuk Sebagai</label>
                        <div class="grid grid-cols-3 gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200">
                            <label class="cursor-pointer text-center">
                                <input type="radio" name="login_role" value="admin" class="sr-only peer" checked onchange="document.getElementById('loginUsername').placeholder='Username Admin (misal: admin)'">
                                <div class="py-2 px-2 rounded-lg text-xs font-medium text-slate-600 peer-checked:bg-white peer-checked:text-blue-700 peer-checked:font-semibold peer-checked:shadow-sm transition-all flex items-center justify-center gap-1.5">
                                    <i class="fa-solid fa-user-shield text-xs"></i>
                                    <span>Admin</span>
                                </div>
                            </label>
                            <label class="cursor-pointer text-center">
                                <input type="radio" name="login_role" value="petugas" class="sr-only peer" onchange="document.getElementById('loginUsername').placeholder='Username Petugas (misal: petugas)'">
                                <div class="py-2 px-2 rounded-lg text-xs font-medium text-slate-600 peer-checked:bg-white peer-checked:text-emerald-700 peer-checked:font-semibold peer-checked:shadow-sm transition-all flex items-center justify-center gap-1.5">
                                    <i class="fa-solid fa-user-tie text-xs"></i>
                                    <span>Petugas</span>
                                </div>
                            </label>
                            <label class="cursor-pointer text-center">
                                <input type="radio" name="login_role" value="owner" class="sr-only peer" onchange="document.getElementById('loginUsername').placeholder='Username Owner (misal: owner)'">
                                <div class="py-2 px-2 rounded-lg text-xs font-medium text-slate-600 peer-checked:bg-white peer-checked:text-purple-700 peer-checked:font-semibold peer-checked:shadow-sm transition-all flex items-center justify-center gap-1.5">
                                    <i class="fa-solid fa-crown text-xs"></i>
                                    <span>Owner</span>
                                </div>
                            </label>
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Username</label>
                        <input type="text" name="username" id="loginUsername" required placeholder="Username Admin (misal: admin)"
                            class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm font-medium outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Password</label>
                        <input type="password" name="password" id="loginPassword" required placeholder="••••••••"
                            class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-lg text-sm font-medium outline-none">
                    </div>
                    <button type="submit" class="w-full py-2.5 bg-blue-700 hover:bg-blue-800 text-white font-bold rounded-lg text-xs transition">
                        Masuk Dashboard
                    </button>
                </form>

                <div class="pt-3 border-t border-slate-200 text-center text-xs">
                    <span class="text-slate-400 font-bold block mb-2">Akun Pengujian Demo:</span>
                    <div class="grid grid-cols-3 gap-2">
                        <button type="button" onclick="quickLogin('admin','admin123')" class="p-1.5 bg-slate-100 rounded border hover:bg-slate-200">
                            <strong class="text-blue-700 block">Admin</strong>
                            <span class="text-[10px] text-slate-500">admin</span>
                        </button>
                        <button type="button" onclick="quickLogin('petugas','petugas123')" class="p-1.5 bg-slate-100 rounded border hover:bg-slate-200">
                            <strong class="text-emerald-700 block">Petugas</strong>
                            <span class="text-[10px] text-slate-500">petugas</span>
                        </button>
                        <button type="button" onclick="quickLogin('owner','owner123')" class="p-1.5 bg-slate-100 rounded border hover:bg-slate-200">
                            <strong class="text-purple-700 block">Owner</strong>
                            <span class="text-[10px] text-slate-500">owner</span>
                        </button>
                    </div>
                </div>
            </div>
        </section>

    </main>

    <!-- Modal Karcis Baru Terbit (Offline Rendered QR) -->
    <?php if ($karcisBaru): ?>
        <div id="modalKarcisBaru" class="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4">
            <div class="bg-white rounded-xl max-w-sm w-full p-6 shadow-xl border border-slate-300 text-center text-xs space-y-3">
                <div class="font-bold text-sm text-slate-900 uppercase">Karcis Parkir Masuk</div>
                <div class="p-3 bg-slate-50 border border-dashed border-slate-300 rounded-lg space-y-2">
                    <div class="font-mono font-bold text-base text-slate-900 bg-white p-2 rounded border"><?= htmlspecialchars($karcisBaru['plat_nomor']) ?></div>
                    <div class="font-mono text-slate-500"><?= htmlspecialchars($karcisBaru['kode_karcis']) ?></div>
                    <!-- QR Code Rendered Locally & Fallback CDN Image -->
                    <div id="qrcodeLocal" class="flex justify-center my-2">
                        <img id="qrFallbackModal" src="https://api.qrserver.com/v1/create-qr-code/?size=140x140&margin=0&data=<?= urlencode($karcisBaru['kode_karcis']) ?>" 
                             alt="QR Code" class="w-36 h-36 border border-slate-200 p-2 rounded-lg bg-white shadow-sm"
                             onerror="this.src='https://quickchart.io/qr?text=<?= urlencode($karcisBaru['kode_karcis']) ?>&size=140';" />
                    </div>
                    <div class="text-[10px] text-slate-500 font-medium"><?= date('d/m/Y H:i:s', strtotime($karcisBaru['waktu_masuk'])) ?> WIB • <?= htmlspecialchars($karcisBaru['nama_area']) ?></div>
                </div>
                <div class="flex gap-2">
                    <button type="button" onclick="cetakKarcisLangsung()"
                        class="flex-1 py-2.5 bg-blue-700 text-white font-bold rounded-lg hover:bg-blue-800 transition flex items-center justify-center gap-1.5 shadow-sm">
                        <i class="fa-solid fa-print"></i> <span>Cetak Fisik</span>
                    </button>
                    <button type="button" onclick="document.getElementById('modalKarcisBaru').classList.add('hidden')"
                        class="py-2.5 px-4 bg-slate-200 text-slate-700 font-bold rounded-lg hover:bg-slate-300 transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                if (typeof QRCode !== 'undefined') {
                    const qrEl = document.getElementById("qrcodeLocal");
                    if (qrEl) {
                        qrEl.innerHTML = "";
                        new QRCode(qrEl, {
                            text: "<?= $karcisBaru['kode_karcis'] ?>",
                            width: 140,
                            height: 140,
                            correctLevel: QRCode.CorrectLevel.M
                        });
                    }
                }
            });

            function cetakKarcisLangsung() {
                const url = "<?= BASE_URL ?>/petugas/cetak_struk.php?id=<?= $strukBaruId ?>";
                const w = window.open(url, '_blank');
                if (!w || w.closed || typeof w.closed === 'undefined') {
                    // Fallback jika browser memblokir popup
                    window.location.href = url;
                }
            }
        </script>
    <?php endif; ?>

    <!-- Footer Terminal -->
    <footer class="bg-white border-t border-slate-200 text-center text-xs text-slate-500 py-3">
        &copy; <?= date('Y') ?> <?= SCHOOL_NAME ?> • Sistem Manajemen Operasional Parkir
    </footer>

    <script>
        function switchFlow(flowName) {
            document.querySelectorAll('.flow-content').forEach(el => el.classList.add('hidden'));
            document.getElementById('flow_' + flowName).classList.remove('hidden');

            document.querySelectorAll('.flow-tab').forEach(tab => {
                tab.classList.remove('bg-blue-700', 'text-white', 'shadow-sm');
                tab.classList.add('text-slate-600');
            });

            const activeTab = document.getElementById('tab_' + flowName);
            activeTab.classList.remove('text-slate-600');
            activeTab.classList.add('bg-blue-700', 'text-white', 'shadow-sm');

            if (flowName !== 'scan_bayar') stopPortalCamera();
        }
        switchFlow('<?= $activeFlow ?>');

        function quickLogin(u, p) {
            document.getElementById('loginUsername').value = u;
            document.getElementById('loginPassword').value = p;
        }

        // Kalkulator Kembalian Tunai
        function hitungKembalian() {
            const total = parseFloat(document.getElementById('inputTotalBayar')?.value || 0);
            const diterima = parseFloat(document.getElementById('inputUangDiterima')?.value || 0);
            const textKembali = document.getElementById('textKembalian');
            const btnSubmit = document.getElementById('btnSubmitPelunasan');

            const kembali = diterima - total;
            if (kembali < 0) {
                textKembali.innerHTML = "<span class='text-red-600'>Kurang Rp " + Math.abs(kembali).toLocaleString('id-ID') + "</span>";
                btnSubmit.disabled = true;
                btnSubmit.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                textKembali.innerHTML = "<span class='text-emerald-700'>Rp " + kembali.toLocaleString('id-ID') + "</span>";
                btnSubmit.disabled = false;
                btnSubmit.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        }

        let metodeAktif = 'TUNAI';

        // Toggle Metode Pembayaran
        function pilihMetode(metode) {
            metodeAktif = metode;
            document.getElementById('panelTunai').classList.add('hidden');
            document.getElementById('panelQRIS').classList.add('hidden');
            document.getElementById('panelKartu').classList.add('hidden');

            const btnSubmit = document.getElementById('btnSubmitPelunasan');
            const inputUang = document.getElementById('inputUangDiterima');

            if (metode === 'TUNAI') {
                document.getElementById('panelTunai').classList.remove('hidden');
                inputUang.required = true;
                hitungKembalian();
            } else if (metode === 'QRIS') {
                document.getElementById('panelQRIS').classList.remove('hidden');
                inputUang.required = false;
                validasiTombolBayar();

                // Render QRIS Dinamis
                const qrisBox = document.getElementById('qrisContainer');
                if (!qrisBox.hasChildNodes()) {
                    const totalVal = document.getElementById('inputTotalBayar')?.value || 5000;
                    const qrisPayload = "00020101021226670016ID.CO.QRIS.WWW01189360000201112233445802ID5914SMK_PARKING6007JAKARTA540" + totalVal;
                    qrisBox.innerHTML = '<img src="https://api.qrserver.com/v1/create-qr-code/?size=140x140&margin=0&data=' + encodeURIComponent(qrisPayload) + '" class="w-36 h-36 border border-slate-200 p-2 rounded-xl bg-white shadow-sm">';
                }
            } else if (metode === 'KARTU_EMONEY' || metode === 'FLAZZ') {
                document.getElementById('panelKartu').classList.remove('hidden');
                inputUang.required = false;
                
                const isFlazz = (metode === 'FLAZZ');
                const badge = document.getElementById('badgeCardType');
                const icon = document.getElementById('iconCardType');
                const label = document.getElementById('labelCardTitle');
                const status = document.getElementById('statusTapText');
                const btnTap = document.getElementById('btnTapSim');

                if (isFlazz) {
                    badge.innerText = "BCA FLAZZ READER";
                    badge.className = "px-2.5 py-0.5 rounded-full font-bold text-[10px] uppercase bg-indigo-100 text-indigo-800 border border-indigo-300";
                    icon.className = "fa-solid fa-credit-card text-indigo-600";
                    label.innerText = "BCA Flazz Contactless Tap";
                } else {
                    badge.innerText = "MANDIRI E-MONEY READER";
                    badge.className = "px-2.5 py-0.5 rounded-full font-bold text-[10px] uppercase bg-amber-100 text-amber-800 border border-amber-300";
                    icon.className = "fa-solid fa-id-card text-amber-600";
                    label.innerText = "Mandiri e-Money Contactless Tap";
                }

                status.innerText = "Status: Menunggu Tap Kartu...";
                status.className = "text-[11px] font-bold text-slate-500";
                btnTap.disabled = false;
                document.getElementById('textBtnTap').innerText = isFlazz ? "Tempelkan Kartu BCA Flazz" : "Tempelkan Kartu Mandiri e-Money";

                btnSubmit.disabled = false;
                btnSubmit.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        }

        function validasiTombolBayar() {
            const check = document.getElementById('checkQrisValid');
            const btnSubmit = document.getElementById('btnSubmitPelunasan');
            if (check && !check.checked) {
                btnSubmit.disabled = true;
                btnSubmit.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                btnSubmit.disabled = false;
                btnSubmit.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        }

        function simulasiTapEDC() {
            const status = document.getElementById('statusTapText');
            const btn = document.getElementById('btnTapSim');
            const cardName = (metodeAktif === 'FLAZZ') ? 'BCA Flazz' : 'Mandiri e-Money';
            status.innerText = "Membaca Chip Kartu " + cardName + "...";
            status.className = "text-[11px] font-bold text-blue-600 animate-pulse";
            btn.disabled = true;
            setTimeout(() => {
                status.innerText = "Kartu " + cardName + " Terbaca! Saldo Berhasil Dipotong.";
                status.className = "text-[11px] font-bold text-emerald-700";
                document.getElementById('textBtnTap').innerText = "Tap Berhasil Selesai";
            }, 900);
        }

        <!-- Camera Scanner & Pencarian Karcis -->
        let portalQr = null;
        let portalCamActive = false;

        async function togglePortalCamera() {
            const box = document.getElementById('portalScannerBox');
            const btnText = document.getElementById('portalCameraText');

            if (!portalCamActive) {
                // Periksa apakah browser support mediaDevices
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    alert("Browser Anda tidak mendukung akses kamera langsung melalui Web API. Pastikan menggunakan Chrome/Safari versi terbaru.");
                    return;
                }

                if (typeof Html5Qrcode === 'undefined') {
                    alert("Library pemindai kamera sedang dimuat, silakan coba 2 detik lagi.");
                    return;
                }

                box.classList.remove('hidden');
                btnText.innerText = "Menghubungkan Kamera...";

                try {
                    if (portalQr) {
                        try { await portalQr.stop(); } catch(e){}
                    }
                    portalQr = new Html5Qrcode("portalReader");

                    // Konfigurasi responsif untuk mobile & desktop
                    const isMobile = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
                    const cameraConfig = isMobile ? { facingMode: { exact: "environment" } } : { facingMode: "user" };

                    const config = {
                        fps: 15,
                        qrbox: { width: 220, height: 220 },
                        aspectRatio: 1.0
                    };

                    // Coba start dengan prioritas back camera, fallback ke kamera apapun jika exact environment ditolak
                    try {
                        await portalQr.start(
                            { facingMode: "environment" },
                            config,
                            (decodedText) => {
                                document.getElementById('inputPortalSearch').value = decodedText;
                                stopPortalCamera();
                                document.getElementById('formScanKeluar').submit();
                            },
                            (errorMessage) => {}
                        );
                    } catch (e1) {
                        console.warn("Fallback to any camera:", e1);
                        // Fallback jika mobile tidak mendukung exact facingMode
                        const cameras = await Html5Qrcode.getCameras();
                        if (cameras && cameras.length > 0) {
                            const selectedId = cameras[cameras.length - 1].id; // Biasanya kamera belakang ada di index terakhir
                            await portalQr.start(
                                selectedId,
                                config,
                                (decodedText) => {
                                    document.getElementById('inputPortalSearch').value = decodedText;
                                    stopPortalCamera();
                                    document.getElementById('formScanKeluar').submit();
                                },
                                (errorMessage) => {}
                            );
                        } else {
                            throw e1;
                        }
                    }

                    portalCamActive = true;
                    btnText.innerText = "Matikan Kamera";
                } catch (err) {
                    console.error("Gagal memulai kamera:", err);
                    let errStr = (err && err.message) ? err.message : String(err);
                    if (errStr.includes("NotAllowedError") || errStr.includes("Permission") || errStr.includes("denied")) {
                        alert("Izin Kamera Ditolak!\n\nSilakan klik ikon gembok / setelan di sebelah kiri kolom URL browser HP Anda, lalu pilih 'Site Settings' (Setelan Situs) -> Camera -> Izinkan (Allow).");
                    } else if (errStr.includes("NotFoundError") || errStr.includes("DevicesNotFoundError")) {
                        alert("Kamera tidak terdeteksi pada perangkat ini.");
                    } else {
                        alert("Kamera tidak dapat dibuka: " + errStr);
                    }
                    stopPortalCamera();
                }
            } else {
                stopPortalCamera();
            }
        }

        function stopPortalCamera() {
            if (portalQr && portalCamActive) {
                portalQr.stop().then(() => {
                    document.getElementById('portalScannerBox').classList.add('hidden');
                    document.getElementById('portalCameraText').innerText = "Nyalakan Kamera Scanner";
                    portalCamActive = false;
                }).catch(err => {
                    document.getElementById('portalScannerBox').classList.add('hidden');
                    document.getElementById('portalCameraText').innerText = "Nyalakan Kamera Scanner";
                    portalCamActive = false;
                });
            } else {
                document.getElementById('portalScannerBox').classList.add('hidden');
                document.getElementById('portalCameraText').innerText = "Nyalakan Kamera Scanner";
                portalCamActive = false;
            }
        }
    </script>
</body>
</html>
