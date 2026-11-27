<?php
// Layout Header & Sidebar Component
// Usage: renderHeader($title, $activeMenu)
function renderHeader($title = 'Dashboard', $activeMenu = 'dashboard') {
    global $pdo;
    $role = $_SESSION['role'] ?? 'petugas';
    $nama = $_SESSION['nama_lengkap'] ?? 'Pengguna';
    $username = $_SESSION['username'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?> - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        @media print {
            .no-print { display: none !important; }
            .print-only { display: block !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 antialiased min-h-screen flex flex-col md:flex-row">

    <!-- Sidebar Desktop -->
    <aside class="no-print w-full md:w-64 bg-slate-900 text-white flex-shrink-0 flex flex-col justify-between border-r border-slate-800">
        <div>
            <!-- Brand -->
            <div class="p-5 border-b border-slate-800 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center text-white shadow-lg shadow-blue-500/30">
                    <i class="fa-solid fa-square-parking text-2xl"></i>
                </div>
                <div>
                    <h1 class="font-bold text-sm leading-tight tracking-wide text-white"><?= APP_NAME ?></h1>
                    <span class="text-[10px] text-blue-400 font-semibold tracking-wider uppercase"><?= SCHOOL_NAME ?></span>
                </div>
            </div>

            <!-- Profile Info Card -->
            <div class="p-4 mx-3 my-3 rounded-xl bg-slate-800/60 border border-slate-700/50 flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-slate-700 flex items-center justify-center font-bold text-blue-400 uppercase">
                    <?= substr($username, 0, 1) ?>
                </div>
                <div class="overflow-hidden">
                    <p class="text-xs font-semibold text-white truncate"><?= htmlspecialchars($nama) ?></p>
                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded text-[10px] font-bold tracking-wider uppercase 
                        <?= $role === 'admin' ? 'bg-blue-900/60 text-blue-300 border border-blue-700' : ($role === 'petugas' ? 'bg-emerald-900/60 text-emerald-300 border border-emerald-700' : 'bg-purple-900/60 text-purple-300 border border-purple-700') ?>">
                        <?= strtoupper($role) ?>
                    </span>
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="px-3 space-y-1 text-xs font-medium">
                <div class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Navigasi Utama</div>

                <?php if ($role === 'admin'): ?>
                    <a href="<?= BASE_URL ?>/admin/index.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition <?= $activeMenu === 'dashboard' ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-gauge-high w-4 text-center"></i>
                        <span>Dashboard Utama</span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/tarif.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition <?= $activeMenu === 'tarif' ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-tags w-4 text-center"></i>
                        <span>CRUD Tarif Parkir</span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/area.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition <?= $activeMenu === 'area' ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-map-location-dot w-4 text-center"></i>
                        <span>CRUD Area Parkir</span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/kendaraan.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition <?= $activeMenu === 'kendaraan' ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-car-side w-4 text-center"></i>
                        <span>CRUD Kendaraan</span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/user.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition <?= $activeMenu === 'user' ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-users-gear w-4 text-center"></i>
                        <span>CRUD User (Pengguna)</span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/log.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition <?= $activeMenu === 'log' ? 'bg-blue-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-clock-rotate-left w-4 text-center"></i>
                        <span>Akses Log Aktivitas</span>
                    </a>
                <?php endif; ?>

                <?php if ($role === 'petugas'): ?>
                    <a href="<?= BASE_URL ?>/petugas/index.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition <?= $activeMenu === 'dashboard' ? 'bg-emerald-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-gauge-high w-4 text-center"></i>
                        <span>Dashboard Kasir</span>
                    </a>
                    <a href="<?= BASE_URL ?>/petugas/transaksi.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition <?= $activeMenu === 'transaksi' ? 'bg-emerald-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-cash-register w-4 text-center"></i>
                        <span>Transaksi Masuk & Keluar</span>
                    </a>
                    <a href="<?= BASE_URL ?>/petugas/monitoring.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition <?= $activeMenu === 'monitoring' ? 'bg-emerald-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-square-parking w-4 text-center"></i>
                        <span>Status Slot Parkir</span>
                    </a>
                <?php endif; ?>

                <?php if ($role === 'owner'): ?>
                    <a href="<?= BASE_URL ?>/owner/index.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition <?= $activeMenu === 'dashboard' ? 'bg-purple-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-chart-line w-4 text-center"></i>
                        <span>Dashboard Owner</span>
                    </a>
                    <a href="<?= BASE_URL ?>/owner/laporan.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition <?= $activeMenu === 'laporan' ? 'bg-purple-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-file-invoice-dollar w-4 text-center"></i>
                        <span>Rekap Transaksi & Waktu</span>
                    </a>
                <?php endif; ?>
            </nav>
        </div>

        <!-- Footer Sidebar -->
        <div class="p-4 border-t border-slate-800">
            <a href="<?= BASE_URL ?>/auth/logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar dari sistem?')"
                class="flex items-center justify-center gap-2 w-full py-2 px-3 rounded-lg bg-red-600/20 text-red-300 border border-red-500/30 hover:bg-red-600 hover:text-white text-xs font-semibold transition">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Keluar / Logout</span>
            </a>
            <div class="text-[10px] text-slate-500 text-center mt-3">
                &copy; <?= date('Y') ?> SMK JAKARTA PUSAT 1
            </div>
        </div>
    </aside>

    <!-- Main Content Wrapper -->
    <main class="flex-1 flex flex-col min-w-0 overflow-y-auto">
        <!-- Top Navbar -->
        <header class="no-print bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <h2 class="text-lg font-bold text-slate-800"><?= $title ?></h2>
            </div>
            <div class="flex items-center gap-3 text-xs">
                <span class="text-slate-500 font-medium hidden sm:inline"><i class="fa-regular fa-calendar-days mr-1 text-slate-400"></i> <?= date('d M Y') ?></span>
                <span class="px-2.5 py-1 bg-slate-100 border border-slate-200 rounded-md font-semibold text-slate-700">
                    Sistem Aktif • v1.0
                </span>
            </div>
        </header>

        <!-- Page Body Content -->
        <div class="p-6">
<?php
}

function renderFooter() {
?>
        </div>
    </main>
</body>
</html>
<?php
}
?>
