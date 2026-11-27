<?php
// C:\laragon\www\aplikasi-parkir\petugas\index.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../layout.php';

requireAuth(['petugas', 'admin']);

// Statistik Hari Ini Kasir
$idKasir = $_SESSION['user_id'];
$trxMasukHariIni = $pdo->query("SELECT COUNT(*) FROM " . T_TRANSAKSI . " WHERE DATE(waktu_masuk) = CURDATE()")->fetchColumn();
$trxKeluarHariIni = $pdo->query("SELECT COUNT(*) FROM " . T_TRANSAKSI . " WHERE DATE(waktu_keluar) = CURDATE() AND status = 'keluar'")->fetchColumn();
$kendaraanDiDalam = $pdo->query("SELECT COUNT(*) FROM " . T_TRANSAKSI . " WHERE status = 'masuk'")->fetchColumn();
$pendapatanHariIni = $pdo->query("SELECT COALESCE(SUM(biaya_total), 0) FROM " . T_TRANSAKSI . " WHERE DATE(waktu_keluar) = CURDATE() AND status = 'keluar'")->fetchColumn();

// 10 Transaksi Terakhir
$transaksis = $pdo->query("SELECT t.*, k.plat_nomor, k.jenis_kendaraan, tf.tarif_per_jam, a.nama_area 
    FROM " . T_TRANSAKSI . " t 
    JOIN " . T_KENDARAAN . " k ON t.id_kendaraan = k.id_kendaraan 
    JOIN " . T_TARIF . " tf ON t.id_tarif = tf.id_tarif 
    JOIN " . T_AREA . " a ON t.id_area = a.id_area 
    ORDER BY t.id_parkir DESC LIMIT 10")->fetchAll();

renderHeader('Dashboard Petugas Parkir', 'dashboard');
?>

<div class="space-y-6">
    <!-- Header Kasir -->
    <div class="bg-gradient-to-r from-emerald-800 to-teal-900 rounded-2xl p-6 text-white shadow-lg flex flex-col sm:flex-row items-center justify-between gap-4">
        <div>
            <span class="inline-block px-3 py-1 bg-white/20 rounded-full text-xs font-semibold mb-2 tracking-wider uppercase">Terminal Petugas Parkir</span>
            <h2 class="text-2xl font-bold">Halo, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?>!</h2>
            <p class="text-sm text-emerald-100 mt-1">Layani cetak karcis masuk, pemindaian keluar, penghitungan tarif otomatis, dan cetak struk pembayaran.</p>
        </div>
        <a href="transaksi.php" class="px-5 py-2.5 bg-white text-emerald-900 font-bold text-xs rounded-xl shadow hover:bg-emerald-50 transition flex items-center gap-2">
            <i class="fa-solid fa-cash-register text-base"></i> Buka Kasir Transaksi
        </a>
    </div>

    <!-- KPI Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Kendaraan Aktif Parkir</p>
                <h3 class="text-2xl font-bold text-blue-700 mt-1"><?= number_format($kendaraanDiDalam) ?> Unit</h3>
                <span class="text-[11px] text-slate-500 font-medium">Sedang berada di dalam</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-square-parking"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Karcis Masuk Hari Ini</p>
                <h3 class="text-2xl font-bold text-slate-800 mt-1"><?= number_format($trxMasukHariIni) ?> Tiket</h3>
                <span class="text-[11px] text-emerald-600 font-medium"><i class="fa-solid fa-arrow-down"></i> Gerbang masuk</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-ticket"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Kendaraan Keluar</p>
                <h3 class="text-2xl font-bold text-slate-800 mt-1"><?= number_format($trxKeluarHariIni) ?> Unit</h3>
                <span class="text-[11px] text-amber-600 font-medium"><i class="fa-solid fa-arrow-up"></i> Selesai bayar</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-right-from-bracket"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Kas Pendapatan</p>
                <h3 class="text-xl font-bold text-emerald-700 mt-1">Rp <?= number_format($pendapatanHariIni, 0, ',', '.') ?></h3>
                <span class="text-[11px] text-slate-500 font-medium">Total setor hari ini</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-wallet"></i>
            </div>
        </div>
    </div>

    <!-- Riwayat Transaksi Terakhir -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-clock-rotate-left text-emerald-600"></i>
                10 Transaksi Parkir Terbaru
            </h3>
            <a href="transaksi.php" class="text-xs text-emerald-700 font-semibold hover:underline">Kelola Transaksi &rarr;</a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase tracking-wider font-semibold">
                        <th class="p-3">Kode Karcis</th>
                        <th class="p-3">Plat Nomor</th>
                        <th class="p-3">Jenis</th>
                        <th class="p-3">Area Parkir</th>
                        <th class="p-3">Waktu Masuk</th>
                        <th class="p-3">Waktu Keluar</th>
                        <th class="p-3">Biaya</th>
                        <th class="p-3 text-center">Status</th>
                        <th class="p-3 text-center">Struk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($transaksis)): ?>
                        <tr><td colspan="9" class="p-6 text-center text-slate-400">Belum ada transaksi parkir.</td></tr>
                    <?php else: ?>
                        <?php foreach ($transaksis as $t): ?>
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="p-3 font-mono font-bold text-blue-700"><?= htmlspecialchars($t['kode_karcis']) ?></td>
                                <td class="p-3">
                                    <span class="font-mono font-bold px-2 py-0.5 bg-slate-900 text-amber-400 rounded text-[11px]">
                                        <?= htmlspecialchars($t['plat_nomor']) ?>
                                    </span>
                                </td>
                                <td class="p-3 font-medium capitalize"><?= htmlspecialchars($t['jenis_kendaraan']) ?></td>
                                <td class="p-3 text-slate-600"><?= htmlspecialchars($t['nama_area']) ?></td>
                                <td class="p-3 text-slate-500"><?= date('d/m H:i', strtotime($t['waktu_masuk'])) ?></td>
                                <td class="p-3 text-slate-500"><?= $t['waktu_keluar'] ? date('d/m H:i', strtotime($t['waktu_keluar'])) : '-' ?></td>
                                <td class="p-3 font-bold <?= $t['status'] === 'keluar' ? 'text-emerald-700' : 'text-slate-400' ?>">
                                    Rp <?= number_format($t['biaya_total'], 0, ',', '.') ?>
                                </td>
                                <td class="p-3 text-center">
                                    <?php if ($t['status'] === 'masuk'): ?>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-blue-100 text-blue-800">Masuk</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">Selesai</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-3 text-center">
                                    <a href="cetak_struk.php?id=<?= $t['id_parkir'] ?>" target="_blank"
                                        class="p-1.5 px-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold inline-flex items-center gap-1 transition">
                                        <i class="fa-solid fa-print"></i> Struk
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php renderFooter(); ?>
