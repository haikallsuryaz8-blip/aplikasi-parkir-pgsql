<?php
// C:\laragon\www\aplikasi-parkir\petugas\monitoring.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../layout.php';

requireAuth(['petugas', 'admin', 'owner']);

$areas = $pdo->query("SELECT * FROM " . T_AREA . " ORDER BY id_area ASC")->fetchAll();

// Kendaraan yang saat ini masih parkir di dalam
$parkirAktif = $pdo->query("SELECT t.*, k.plat_nomor, k.jenis_kendaraan, k.warna, k.pemilik, a.nama_area 
    FROM " . T_TRANSAKSI . " t 
    JOIN " . T_KENDARAAN . " k ON t.id_kendaraan = k.id_kendaraan 
    JOIN " . T_AREA . " a ON t.id_area = a.id_area 
    WHERE t.status = 'masuk' 
    ORDER BY t.waktu_masuk DESC")->fetchAll();

renderHeader('Monitoring Status Slot Area Parkir', 'monitoring');
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <h3 class="text-base font-bold text-slate-800">Status Ketersediaan Slot Parkir</h3>
            <p class="text-xs text-slate-500">Pemantauan real-time slot kosong dan kendaraan yang sedang aktif berada di area parkir.</p>
        </div>
        <a href="transaksi.php" class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-xs rounded-xl shadow transition flex items-center gap-2">
            <i class="fa-solid fa-plus"></i> Input Kendaraan Masuk
        </a>
    </div>

    <!-- Cards Slot per Area -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <?php foreach ($areas as $a): 
            $persen = ($a['kapasitas'] > 0) ? round(($a['terisi'] / $a['kapasitas']) * 100) : 0;
            $sisa = max(0, $a['kapasitas'] - $a['terisi']);
            $statusBg = $persen >= 90 ? 'border-red-300 bg-red-50/50' : ($persen >= 70 ? 'border-amber-300 bg-amber-50/50' : 'border-emerald-300 bg-emerald-50/50');
            $statusBadge = $persen >= 90 ? 'bg-red-600 text-white' : ($persen >= 70 ? 'bg-amber-600 text-white' : 'bg-emerald-600 text-white');
        ?>
            <div class="bg-white rounded-2xl border <?= $statusBg ?> p-5 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider <?= $statusBadge ?>">
                            <?= $persen >= 90 ? 'HAMPIR PENUH' : ($persen >= 70 ? 'CUKUP PADAT' : 'TERSEDIA') ?>
                        </span>
                        <span class="text-xs font-semibold text-slate-500">ID #<?= $a['id_area'] ?></span>
                    </div>
                    <h4 class="font-bold text-slate-800 text-sm mb-1"><?= htmlspecialchars($a['nama_area']) ?></h4>
                    <div class="flex items-baseline gap-1 my-3">
                        <span class="text-3xl font-black text-slate-800"><?= $sisa ?></span>
                        <span class="text-xs text-slate-500">/ <?= $a['kapasitas'] ?> Slot Kosong</span>
                    </div>

                    <!-- Progress Bar -->
                    <div class="w-full bg-slate-200 rounded-full h-3 overflow-hidden">
                        <div class="h-3 rounded-full transition-all <?= $persen >= 90 ? 'bg-red-600' : ($persen >= 70 ? 'bg-amber-500' : 'bg-emerald-500') ?>" style="width: <?= min(100, $persen) ?>%"></div>
                    </div>
                </div>

                <div class="pt-3 mt-4 border-t border-slate-200/60 flex items-center justify-between text-xs text-slate-600">
                    <span>Terisi: <strong class="text-slate-800"><?= $a['terisi'] ?> Unit</strong></span>
                    <span>Kepadatan: <strong><?= $persen ?>%</strong></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Tabel Kendaraan Aktif di Dalam -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <h4 class="font-bold text-slate-800 text-sm mb-4 pb-2 border-b border-slate-100 flex items-center gap-2">
            <i class="fa-solid fa-car-rear text-blue-600"></i>
            Daftar Kendaraan Aktif di Dalam Area (Total: <?= count($parkirAktif) ?> Kendaraan)
        </h4>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase tracking-wider font-semibold">
                        <th class="p-3 w-12 text-center">No</th>
                        <th class="p-3">Kode Karcis</th>
                        <th class="p-3">Plat Nomor</th>
                        <th class="p-3">Jenis Kendaraan</th>
                        <th class="p-3">Warna / Pemilik</th>
                        <th class="p-3">Area Parkir</th>
                        <th class="p-3">Waktu Masuk</th>
                        <th class="p-3 text-center">Durasi Sementara</th>
                        <th class="p-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($parkirAktif)): ?>
                        <tr><td colspan="9" class="p-6 text-center text-slate-400">Saat ini tidak ada kendaraan di dalam area parkir.</td></tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($parkirAktif as $p): 
                            $tMasuk = new DateTime($p['waktu_masuk']);
                            $diff = $tMasuk->diff(new DateTime());
                            $durasiStr = ($diff->d > 0 ? "{$diff->d}h " : '') . "{$diff->h} jam {$diff->i} mnt";
                        ?>
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="p-3 text-center font-bold text-slate-400"><?= $no++ ?></td>
                                <td class="p-3 font-mono font-bold text-blue-700"><?= htmlspecialchars($p['kode_karcis']) ?></td>
                                <td class="p-3">
                                    <span class="font-mono font-bold px-2 py-0.5 bg-slate-900 text-amber-400 rounded text-[11px]">
                                        <?= htmlspecialchars($p['plat_nomor']) ?>
                                    </span>
                                </td>
                                <td class="p-3 capitalize font-medium"><?= htmlspecialchars($p['jenis_kendaraan']) ?></td>
                                <td class="p-3 text-slate-600">
                                    <?= htmlspecialchars($p['warna'] ?: '-') ?> • <?= htmlspecialchars($p['pemilik'] ?: 'Tamu') ?>
                                </td>
                                <td class="p-3 text-slate-700 font-semibold"><?= htmlspecialchars($p['nama_area']) ?></td>
                                <td class="p-3 text-slate-500"><?= date('d/m/Y H:i', strtotime($p['waktu_masuk'])) ?></td>
                                <td class="p-3 text-center font-bold text-slate-700"><?= $durasiStr ?></td>
                                <td class="p-3 text-center">
                                    <a href="cetak_struk.php?id=<?= $p['id_parkir'] ?>" target="_blank"
                                        class="p-1.5 px-2.5 bg-blue-50 text-blue-700 hover:bg-blue-100 rounded-lg text-xs font-semibold inline-flex items-center gap-1 transition">
                                        <i class="fa-solid fa-print"></i> Karcis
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
