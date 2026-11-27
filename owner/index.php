<?php
// C:\laragon\www\aplikasi-parkir\owner\index.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../layout.php';

requireAuth(['owner', 'admin']);

// Ringkasan Keuangan & Operasional (Support PostgreSQL & MySQL)
$isPgsql = (defined('DB_DRIVER') && DB_DRIVER === 'pgsql');

$totalPendapatanAll = $pdo->query("SELECT COALESCE(SUM(biaya_total), 0) FROM " . T_TRANSAKSI . " WHERE status = 'keluar' OR status_kendaraan = 'keluar'")->fetchColumn();
$totalTrxAll = $pdo->query("SELECT COUNT(*) FROM " . T_TRANSAKSI . " WHERE status = 'keluar' OR status_kendaraan = 'keluar'")->fetchColumn();

if ($isPgsql) {
    $pendapatanBulanIni = $pdo->query("SELECT COALESCE(SUM(biaya_total), 0) FROM " . T_TRANSAKSI . " 
        WHERE EXTRACT(MONTH FROM waktu_keluar) = EXTRACT(MONTH FROM CURRENT_DATE) 
        AND EXTRACT(YEAR FROM waktu_keluar) = EXTRACT(YEAR FROM CURRENT_DATE) 
        AND (status = 'keluar' OR status_kendaraan = 'keluar')")->fetchColumn();

    $pendapatanHariIni = $pdo->query("SELECT COALESCE(SUM(biaya_total), 0) FROM " . T_TRANSAKSI . " 
        WHERE CAST(waktu_keluar AS DATE) = CURRENT_DATE 
        AND (status = 'keluar' OR status_kendaraan = 'keluar')")->fetchColumn();
} else {
    $pendapatanBulanIni = $pdo->query("SELECT COALESCE(SUM(biaya_total), 0) FROM " . T_TRANSAKSI . " 
        WHERE MONTH(waktu_keluar) = MONTH(CURDATE()) AND YEAR(waktu_keluar) = YEAR(CURDATE()) 
        AND (status = 'keluar' OR status_kendaraan = 'keluar')")->fetchColumn();

    $pendapatanHariIni = $pdo->query("SELECT COALESCE(SUM(biaya_total), 0) FROM " . T_TRANSAKSI . " 
        WHERE DATE(waktu_keluar) = CURDATE() 
        AND (status = 'keluar' OR status_kendaraan = 'keluar')")->fetchColumn();
}

// Distribusi Kendaraan
$distribusi = $pdo->query("SELECT k.jenis_kendaraan, COUNT(t.id_parkir) as total_unit, COALESCE(SUM(t.biaya_total), 0) as total_omzet 
    FROM " . T_TRANSAKSI . " t 
    JOIN " . T_KENDARAAN . " k ON t.id_kendaraan = k.id_kendaraan 
    WHERE t.status = 'keluar' OR t.status_kendaraan = 'keluar'
    GROUP BY k.jenis_kendaraan")->fetchAll();

// 10 Transaksi Pendapatan Terkini
$transaksis = $pdo->query("SELECT t.*, k.plat_nomor, k.jenis_kendaraan, a.nama_area, 
    COALESCE(uk.nama_lengkap, u.nama_lengkap, 'Kasir Gate Out') as kasir 
    FROM " . T_TRANSAKSI . " t 
    JOIN " . T_KENDARAAN . " k ON t.id_kendaraan = k.id_kendaraan 
    JOIN " . T_AREA . " a ON t.id_area = a.id_area 
    LEFT JOIN " . T_USER . " u ON t.id_user = u.id_user 
    LEFT JOIN " . T_USER . " uk ON t.id_user_keluar = uk.id_user 
    WHERE t.status = 'keluar' OR t.status_kendaraan = 'keluar' 
    ORDER BY t.waktu_keluar DESC LIMIT 10")->fetchAll();

renderHeader('Dashboard Owner & Pengawas', 'dashboard');
?>

<div class="space-y-6">
    <!-- Header Owner -->
    <div class="bg-gradient-to-r from-purple-900 to-indigo-900 rounded-2xl p-6 text-white shadow-lg flex flex-col sm:flex-row items-center justify-between gap-4">
        <div>
            <span class="inline-block px-3 py-1 bg-white/20 rounded-full text-xs font-semibold mb-2 tracking-wider uppercase">Executive Owner Portal</span>
            <h2 class="text-2xl font-bold">Laporan Eksekutif, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?></h2>
            <p class="text-sm text-purple-200 mt-1">Pantau akumulasi omzet parkir, rekapitulasi waktu transaksi, dan audit performa kasir secara transparan.</p>
        </div>
        <a href="laporan.php" class="px-5 py-2.5 bg-white text-purple-950 font-bold text-xs rounded-xl shadow hover:bg-purple-50 transition flex items-center gap-2">
            <i class="fa-solid fa-file-invoice-dollar text-base"></i> Buka Rekap Laporan & Cetak
        </a>
    </div>

    <!-- KPI Grid Owner -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Pendapatan Hari Ini</p>
                <h3 class="text-xl font-bold text-purple-800 mt-1">Rp <?= number_format($pendapatanHariIni, 0, ',', '.') ?></h3>
                <span class="text-[11px] text-slate-500 font-medium"><?= date('d F Y') ?></span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-700 flex items-center justify-center text-xl">
                <i class="fa-solid fa-calendar-day"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Omzet Bulan Ini</p>
                <h3 class="text-xl font-bold text-emerald-700 mt-1">Rp <?= number_format($pendapatanBulanIni, 0, ',', '.') ?></h3>
                <span class="text-[11px] text-emerald-600 font-medium">Bulan <?= date('F Y') ?></span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-money-bill-trend-up"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Akumulasi Total Omzet</p>
                <h3 class="text-xl font-bold text-slate-800 mt-1">Rp <?= number_format($totalPendapatanAll, 0, ',', '.') ?></h3>
                <span class="text-[11px] text-slate-500 font-medium">Seluruh Transaksi Selesai</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-vault"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Transaksi</p>
                <h3 class="text-xl font-bold text-slate-800 mt-1"><?= number_format($totalTrxAll) ?> Kendaraan</h3>
                <span class="text-[11px] text-slate-500 font-medium">Lunas & Keluar</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-receipt"></i>
            </div>
        </div>
    </div>

    <!-- Breakdown Pendapatan per Jenis Kendaraan -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <?php foreach ($distribusi as $d): ?>
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Kategori: <?= htmlspecialchars($d['jenis_kendaraan']) ?></span>
                    <h4 class="text-lg font-bold text-slate-800 mt-1">Rp <?= number_format($d['total_omzet'], 0, ',', '.') ?></h4>
                    <p class="text-[11px] text-slate-500 mt-0.5"><?= number_format($d['total_unit']) ?> Kendaraan terlayani</p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center text-xl text-slate-700">
                    <?php if ($d['jenis_kendaraan'] === 'motor'): ?>
                        <i class="fa-solid fa-motorcycle text-blue-600"></i>
                    <?php elseif ($d['jenis_kendaraan'] === 'mobil'): ?>
                        <i class="fa-solid fa-car text-indigo-600"></i>
                    <?php else: ?>
                        <i class="fa-solid fa-truck text-purple-600"></i>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Riwayat Transaksi Keluar Terbaru -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-receipt text-purple-700"></i>
                10 Transaksi Pendapatan Terakhir
            </h3>
            <a href="laporan.php" class="text-xs text-purple-700 font-semibold hover:underline">Buka Laporan Lengkap &rarr;</a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase tracking-wider font-semibold">
                        <th class="p-3">Kode Karcis</th>
                        <th class="p-3">Plat Nomor</th>
                        <th class="p-3">Jenis</th>
                        <th class="p-3">Area</th>
                        <th class="p-3">Waktu Masuk - Keluar</th>
                        <th class="p-3 text-center">Durasi</th>
                        <th class="p-3">Total Biaya</th>
                        <th class="p-3">Kasir / Petugas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($transaksis)): ?>
                        <tr><td colspan="8" class="p-6 text-center text-slate-400">Belum ada data transaksi.</td></tr>
                    <?php else: ?>
                        <?php foreach ($transaksis as $t): ?>
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="p-3 font-mono font-bold text-purple-800"><?= htmlspecialchars($t['kode_karcis']) ?></td>
                                <td class="p-3 font-mono font-bold text-slate-800"><?= htmlspecialchars($t['plat_nomor']) ?></td>
                                <td class="p-3 capitalize"><?= htmlspecialchars($t['jenis_kendaraan']) ?></td>
                                <td class="p-3 text-slate-600"><?= htmlspecialchars($t['nama_area']) ?></td>
                                <td class="p-3 text-slate-500">
                                    <?= date('d/m H:i', strtotime($t['waktu_masuk'])) ?> &rarr; <?= date('d/m H:i', strtotime($t['waktu_keluar'])) ?>
                                </td>
                                <td class="p-3 text-center font-bold text-slate-700"><?= $t['durasi_jam'] ?> Jam</td>
                                <td class="p-3 font-bold text-emerald-700">Rp <?= number_format($t['biaya_total'], 0, ',', '.') ?></td>
                                <td class="p-3 text-slate-600"><?= htmlspecialchars($t['kasir'] ?? 'Petugas') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php renderFooter(); ?>
