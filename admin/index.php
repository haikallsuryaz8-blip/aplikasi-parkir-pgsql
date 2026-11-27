<?php
// C:\laragon\www\aplikasi-parkir\admin\index.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../layout.php';

requireAuth(['admin']);

// Statistik Dashboard
$totalUser = $pdo->query("SELECT COUNT(*) FROM " . T_USER)->fetchColumn();
$totalKendaraan = $pdo->query("SELECT COUNT(*) FROM " . T_KENDARAAN)->fetchColumn();
$totalArea = $pdo->query("SELECT COUNT(*) FROM " . T_AREA)->fetchColumn();
$totalTrxHariIni = $pdo->query("SELECT COUNT(*) FROM " . T_TRANSAKSI . " WHERE DATE(waktu_masuk) = CURDATE()")->fetchColumn();
$totalPendapatanHariIni = $pdo->query("SELECT COALESCE(SUM(biaya_total), 0) FROM " . T_TRANSAKSI . " WHERE DATE(waktu_keluar) = CURDATE() AND status = 'keluar'")->fetchColumn();

// Status Area Parkir
$areas = $pdo->query("SELECT * FROM " . T_AREA . " ORDER BY id_area ASC")->fetchAll();

// 5 Aktivitas Terakhir
$logs = $pdo->query("SELECT l.*, u.nama_lengkap, u.role FROM " . T_LOG . " l LEFT JOIN " . T_USER . " u ON l.id_user = u.id_user ORDER BY l.id_log DESC LIMIT 5")->fetchAll();

renderHeader('Dashboard Administrator', 'dashboard');
?>

<div class="space-y-6">
    <!-- Header Selamat Datang -->
    <div class="bg-gradient-to-r from-blue-800 to-indigo-900 rounded-2xl p-6 text-white shadow-lg flex flex-col sm:flex-row items-center justify-between gap-4">
        <div>
            <span class="inline-block px-3 py-1 bg-white/20 rounded-full text-xs font-semibold mb-2 tracking-wider uppercase">Portal Administrator</span>
            <h2 class="text-2xl font-bold">Selamat Datang, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?>!</h2>
            <p class="text-sm text-blue-200 mt-1">Kelola master tarif, area parkir, database kendaraan, akun pengguna, dan audit aktivitas sistem secara terpusat.</p>
        </div>
        <div class="flex gap-2">
            <a href="tarif.php" class="px-4 py-2 bg-white text-blue-900 font-semibold text-xs rounded-xl shadow hover:bg-blue-50 transition">
                <i class="fa-solid fa-tags mr-1"></i> Atur Tarif
            </a>
            <a href="user.php" class="px-4 py-2 bg-blue-700 hover:bg-blue-600 text-white font-semibold text-xs rounded-xl shadow transition">
                <i class="fa-solid fa-user-plus mr-1"></i> Kelola User
            </a>
        </div>
    </div>

    <!-- KPI Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Pendapatan Hari Ini</p>
                <h3 class="text-xl font-bold text-slate-800 mt-1">Rp <?= number_format($totalPendapatanHariIni, 0, ',', '.') ?></h3>
                <span class="text-[11px] text-emerald-600 font-medium"><i class="fa-solid fa-arrow-trend-up"></i> Real-time hari ini</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-money-bill-wave"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Transaksi Hari Ini</p>
                <h3 class="text-xl font-bold text-slate-800 mt-1"><?= number_format($totalTrxHariIni) ?> Tiket</h3>
                <span class="text-[11px] text-blue-600 font-medium"><i class="fa-solid fa-ticket"></i> Masuk/Keluar</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-receipt"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Kendaraan</p>
                <h3 class="text-xl font-bold text-slate-800 mt-1"><?= number_format($totalKendaraan) ?> Unit</h3>
                <span class="text-[11px] text-slate-500 font-medium"><i class="fa-solid fa-database"></i> Database master</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-car-side"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Pengguna Sistem</p>
                <h3 class="text-xl font-bold text-slate-800 mt-1"><?= number_format($totalUser) ?> Akun</h3>
                <span class="text-[11px] text-slate-500 font-medium">Admin, Petugas, Owner</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>
    </div>

    <!-- Status Area Parkir & Log Aktivitas -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Monitoring Kapasitas Area -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-map-location-dot text-blue-600"></i>
                    Status Kapasitas Slot Area Parkir
                </h3>
                <a href="area.php" class="text-xs text-blue-600 font-semibold hover:underline">Kelola Area &rarr;</a>
            </div>

            <div class="space-y-4">
                <?php foreach ($areas as $area): 
                    $persen = ($area['kapasitas'] > 0) ? round(($area['terisi'] / $area['kapasitas']) * 100) : 0;
                    $colorBar = $persen > 85 ? 'bg-red-500' : ($persen > 60 ? 'bg-amber-500' : 'bg-emerald-500');
                ?>
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                        <div class="flex justify-between items-center text-xs mb-1.5">
                            <span class="font-bold text-slate-700"><?= htmlspecialchars($area['nama_area']) ?></span>
                            <span class="font-semibold text-slate-600">
                                <?= $area['terisi'] ?> / <?= $area['kapasitas'] ?> Terisi (<?= $persen ?>%)
                            </span>
                        </div>
                        <div class="w-full bg-slate-200 rounded-full h-2.5 overflow-hidden">
                            <div class="<?= $colorBar ?> h-2.5 rounded-full transition-all" style="width: <?= min($persen, 100) ?>%"></div>
                        </div>
                        <div class="flex justify-between text-[11px] text-slate-500 mt-1.5">
                            <span>Sisa Slot: <strong class="text-slate-700"><?= max(0, $area['kapasitas'] - $area['terisi']) ?></strong></span>
                            <span class="text-slate-400">ID Area #<?= $area['id_area'] ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- 5 Log Aktivitas Terakhir -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-indigo-600"></i>
                    Log Aktivitas Terakhir (Audit Trail)
                </h3>
                <a href="log.php" class="text-xs text-blue-600 font-semibold hover:underline">Lihat Semua &rarr;</a>
            </div>

            <div class="divide-y divide-slate-100">
                <?php if (empty($logs)): ?>
                    <p class="text-xs text-slate-400 py-4 text-center">Belum ada aktivitas tercatat.</p>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <div class="py-3 flex items-start gap-3">
                            <div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-slate-600 text-xs flex-shrink-0 mt-0.5">
                                <i class="fa-solid fa-shield-halved"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold text-slate-800 truncate"><?= htmlspecialchars($log['aktivitas']) ?></p>
                                <div class="flex items-center gap-2 text-[11px] text-slate-500 mt-0.5">
                                    <span class="font-medium text-slate-700"><?= htmlspecialchars($log['nama_lengkap'] ?? 'System') ?></span>
                                    <span>•</span>
                                    <span><?= date('d M Y, H:i', strtotime($log['waktu_aktivitas'])) ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php renderFooter(); ?>
