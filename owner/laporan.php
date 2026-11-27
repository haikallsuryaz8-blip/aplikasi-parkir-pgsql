<?php
// C:\laragon\www\aplikasi-parkir\owner\laporan.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../layout.php';

requireAuth(['owner', 'admin']);

// Filter Waktu yang Diminta (Harian, Mingguan, Bulanan, Rentang Tanggal)
$tglMulai = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tglSelesai = $_GET['tgl_selesai'] ?? date('Y-m-d');
$filterArea = $_GET['id_area'] ?? '';
$filterJenis = $_GET['jenis_kendaraan'] ?? '';

// Build Query Dinamis (Support PostgreSQL & MySQL)
$isPgsql = (defined('DB_DRIVER') && DB_DRIVER === 'pgsql');
$dateCast = $isPgsql ? "CAST(t.waktu_keluar AS DATE)" : "DATE(t.waktu_keluar)";

$sql = "SELECT t.*, k.plat_nomor, k.jenis_kendaraan, k.warna, k.pemilik, a.nama_area, tf.tarif_per_jam, 
    COALESCE(uk.nama_lengkap, u.nama_lengkap, 'Kasir Gate Out') as kasir 
    FROM " . T_TRANSAKSI . " t 
    JOIN " . T_KENDARAAN . " k ON t.id_kendaraan = k.id_kendaraan 
    JOIN " . T_TARIF . " tf ON t.id_tarif = tf.id_tarif 
    JOIN " . T_AREA . " a ON t.id_area = a.id_area 
    LEFT JOIN " . T_USER . " u ON t.id_user = u.id_user 
    LEFT JOIN " . T_USER . " uk ON t.id_user_keluar = uk.id_user 
    WHERE (t.status = 'keluar' OR t.status_kendaraan = 'keluar') AND {$dateCast} BETWEEN ? AND ?";
$params = [$tglMulai, $tglSelesai];

if (!empty($filterArea)) {
    $sql .= " AND t.id_area = ?";
    $params[] = $filterArea;
}
if (!empty($filterJenis)) {
    $sql .= " AND k.jenis_kendaraan = ?";
    $params[] = $filterJenis;
}

$sql .= " ORDER BY t.waktu_keluar DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$laporan = $stmt->fetchAll();

// Total Ringkasan
$totalOmzet = 0;
$totalDurasi = 0;
foreach ($laporan as $row) {
    $totalOmzet += $row['biaya_total'];
    $totalDurasi += $row['durasi_jam'];
}

$areas = $pdo->query("SELECT * FROM " . T_AREA . " ORDER BY id_area ASC")->fetchAll();

renderHeader('Rekap Transaksi Parkir (Owner Report)', 'laporan');
?>

<div class="space-y-6">
    <!-- Filter Section (No Print) -->
    <div class="no-print bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 pb-3 border-b border-slate-100">
            <div>
                <h3 class="font-bold text-slate-800 text-sm">Filter Rekapitulasi Berdasarkan Waktu</h3>
                <p class="text-xs text-slate-500">Pilih rentang tanggal waktu transaksi yang ingin diaudit dan diekspor.</p>
            </div>
            <button onclick="window.print()" class="px-4 py-2 bg-purple-700 hover:bg-purple-800 text-white font-bold text-xs rounded-xl shadow transition flex items-center gap-2">
                <i class="fa-solid fa-print"></i> Cetak Laporan Resmi
            </button>
        </div>

        <form method="GET" action="" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Dari Tanggal</label>
                <input type="date" name="tgl_mulai" value="<?= htmlspecialchars($tglMulai) ?>"
                    class="w-full p-2 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-purple-600 outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Sampai Tanggal</label>
                <input type="date" name="tgl_selesai" value="<?= htmlspecialchars($tglSelesai) ?>"
                    class="w-full p-2 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-purple-600 outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Filter Area</label>
                <select name="id_area" class="w-full p-2 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-purple-600 outline-none">
                    <option value="">Semua Area</option>
                    <?php foreach ($areas as $a): ?>
                        <option value="<?= $a['id_area'] ?>" <?= $filterArea == $a['id_area'] ? 'selected' : '' ?>><?= htmlspecialchars($a['nama_area']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Jenis Kendaraan</label>
                <select name="jenis_kendaraan" class="w-full p-2 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-purple-600 outline-none">
                    <option value="">Semua Jenis</option>
                    <option value="motor" <?= $filterJenis === 'motor' ? 'selected' : '' ?>>Sepeda Motor</option>
                    <option value="mobil" <?= $filterJenis === 'mobil' ? 'selected' : '' ?>>Mobil</option>
                    <option value="lainnya" <?= $filterJenis === 'lainnya' ? 'selected' : '' ?>>Lainnya / Truk</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-xl transition flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-filter"></i> Terapkan
                </button>
                <a href="laporan.php" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl transition">Reset</a>
            </div>
        </form>
    </div>

    <!-- Kop Surat Resmi Cetak (Hanya Tampil Saat Print) -->
    <div class="hidden print:block text-center border-b-2 border-slate-900 pb-4 mb-6">
        <h1 class="text-xl font-bold uppercase tracking-wider text-slate-900"><?= SCHOOL_NAME ?></h1>
        <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-widest"><?= APP_NAME ?></h2>
        <p class="text-xs text-slate-500 mt-1">Laporan Rekapitulasi Pendapatan & Transaksi Parkir Kendaraan</p>
        <p class="text-[11px] text-slate-600 font-mono mt-1">Periode: <?= date('d/m/Y', strtotime($tglMulai)) ?> s/d <?= date('d/m/Y', strtotime($tglSelesai)) ?></p>
    </div>

    <!-- Ringkasan Statistik Laporan -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs text-slate-500 font-semibold uppercase">Total Kendaraan Terlayani</span>
            <p class="text-xl font-black text-slate-800 mt-1"><?= number_format(count($laporan)) ?> Unit</p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs text-slate-500 font-semibold uppercase">Akumulasi Jam Parkir</span>
            <p class="text-xl font-black text-blue-700 mt-1"><?= number_format($totalDurasi) ?> Jam</p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <span class="text-xs text-slate-500 font-semibold uppercase">Total Pendapatan Bersih</span>
            <p class="text-xl font-black text-emerald-700 mt-1">Rp <?= number_format($totalOmzet, 0, ',', '.') ?></p>
        </div>
    </div>

    <!-- Tabel Rincian Transaksi -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-700 uppercase font-semibold">
                        <th class="p-3 w-10 text-center">No</th>
                        <th class="p-3">Kode Karcis</th>
                        <th class="p-3">Plat Nomor</th>
                        <th class="p-3">Jenis</th>
                        <th class="p-3">Area</th>
                        <th class="p-3">Masuk</th>
                        <th class="p-3">Keluar</th>
                        <th class="p-3 text-center">Durasi</th>
                        <th class="p-3 text-right">Biaya Total</th>
                        <th class="p-3">Kasir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($laporan)): ?>
                        <tr><td colspan="10" class="p-8 text-center text-slate-400">Tidak ada data transaksi parkir pada rentang waktu yang dipilih.</td></tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($laporan as $row): ?>
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="p-3 text-center font-bold text-slate-400"><?= $no++ ?></td>
                                <td class="p-3 font-mono font-bold text-purple-900"><?= htmlspecialchars($row['kode_karcis']) ?></td>
                                <td class="p-3 font-mono font-bold text-slate-800"><?= htmlspecialchars($row['plat_nomor']) ?></td>
                                <td class="p-3 capitalize"><?= htmlspecialchars($row['jenis_kendaraan']) ?></td>
                                <td class="p-3 text-slate-600"><?= htmlspecialchars($row['nama_area']) ?></td>
                                <td class="p-3 text-slate-500"><?= date('d/m/Y H:i', strtotime($row['waktu_masuk'])) ?></td>
                                <td class="p-3 text-slate-500"><?= date('d/m/Y H:i', strtotime($row['waktu_keluar'])) ?></td>
                                <td class="p-3 text-center font-bold text-slate-700"><?= $row['durasi_jam'] ?> Jam</td>
                                <td class="p-3 text-right font-bold text-emerald-800">Rp <?= number_format($row['biaya_total'], 0, ',', '.') ?></td>
                                <td class="p-3 text-slate-600"><?= htmlspecialchars($row['kasir'] ?? 'Petugas') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <!-- Baris Total -->
                        <tr class="bg-slate-50 border-t-2 border-slate-300 font-bold text-slate-800">
                            <td colspan="7" class="p-3 text-right uppercase tracking-wider">TOTAL PENDAPATAN:</td>
                            <td class="p-3 text-center"><?= number_format($totalDurasi) ?> Jam</td>
                            <td class="p-3 text-right text-emerald-800 text-sm">Rp <?= number_format($totalOmzet, 0, ',', '.') ?></td>
                            <td></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tanda Tangan Cetak (Hanya Tampil Saat Print) -->
    <div class="hidden print:grid grid-cols-2 gap-10 pt-10 text-xs text-center">
        <div>
            <p>Mengetahui,</p>
            <p class="font-bold">Kepala Pengelola / Owner</p>
            <div class="h-20"></div>
            <p class="font-bold underline">( <?= htmlspecialchars($_SESSION['nama_lengkap']) ?> )</p>
            <p class="text-slate-500">NIP / ID: <?= htmlspecialchars($_SESSION['username']) ?></p>
        </div>
        <div>
            <p>Jakarta, <?= date('d F Y') ?></p>
            <p class="font-bold">Penanggung Jawab Sistem (Administrator)</p>
            <div class="h-20"></div>
            <p class="font-bold underline">( ADMINISTRATOR UTAMA )</p>
            <p class="text-slate-500">ID Pengelola: ADMIN-01</p>
        </div>
    </div>
</div>

<?php renderFooter(); ?>
