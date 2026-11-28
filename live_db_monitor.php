<?php
// C:\laragon\www\aplikasi-parkir\live_db_monitor.php
require_once __DIR__ . '/config.php';

// Endpoint JSON untuk auto-polling real-time
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    header('Content-Type: application/json');
    try {
        // Ambil data transaksi terbaru dari PostgreSQL
        $stmt = $pdo->query("SELECT 
            t.id_parkir,
            t.kode_karcis,
            COALESCE(k.plat_nomor, '-') AS plat_nomor,
            COALESCE(k.jenis_kendaraan, '-') AS jenis_kendaraan,
            COALESCE(a.nama_area, '-') AS nama_area,
            TO_CHAR(t.waktu_masuk, 'YYYY-MM-DD HH24:MI:SS') AS waktu_masuk,
            COALESCE(TO_CHAR(t.waktu_keluar, 'YYYY-MM-DD HH24:MI:SS'), '-') AS waktu_keluar,
            t.durasi_jam,
            t.biaya_total,
            t.status,
            t.status_kendaraan,
            t.status_pembayaran,
            COALESCE(t.metode_pembayaran, '-') AS metode_pembayaran
        FROM " . T_TRANSAKSI . " t
        LEFT JOIN " . T_KENDARAAN . " k ON t.id_kendaraan = k.id_kendaraan
        LEFT JOIN " . T_AREA . " a ON t.id_area = a.id_area
        ORDER BY t.id_parkir DESC
        LIMIT 25");

        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Ambil summary statistik live
        $totalTrx = $pdo->query("SELECT COUNT(*) FROM " . T_TRANSAKSI)->fetchColumn();
        $totalMasuk = $pdo->query("SELECT COUNT(*) FROM " . T_TRANSAKSI . " WHERE status = 'masuk' OR status_kendaraan = 'parkir'")->fetchColumn();
        $totalLunas = $pdo->query("SELECT COUNT(*) FROM " . T_TRANSAKSI . " WHERE status = 'keluar' OR status_pembayaran = 'lunas'")->fetchColumn();
        $totalOmzet = $pdo->query("SELECT COALESCE(SUM(biaya_total), 0) FROM " . T_TRANSAKSI . " WHERE status = 'keluar' OR status_pembayaran = 'lunas'")->fetchColumn();

        echo json_encode([
            'success' => true,
            'summary' => [
                'total' => (int)$totalTrx,
                'masuk' => (int)$totalMasuk,
                'lunas' => (int)$totalLunas,
                'omzet' => number_format($totalOmzet, 0, ',', '.')
            ],
            'transaksi' => $data,
            'timestamp' => date('H:i:s') . ' WIB'
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live PostgreSQL Database Monitor • Sistem Parkir</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Font Plus Jakarta Sans & Fira Code -->
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-code { font-family: 'Fira Code', monospace; }
        @keyframes pulse-dot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(0.85); }
        }
        .pulse-live { animation: pulse-dot 1.5s infinite ease-in-out; }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen p-4 sm:p-8 antialiased selection:bg-blue-600 selection:text-white">

    <div class="max-w-7xl mx-auto space-y-6">

        <!-- Top Header & Live Status Indicator -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 flex items-center justify-center text-white text-2xl shadow-lg shadow-blue-500/20">
                    <i class="fa-solid fa-server"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">Live Database Viewer</h1>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 pulse-live"></span>
                            AUTO-SYNC LIVE (2s)
                        </span>
                    </div>
                    <p class="text-xs text-slate-400 mt-1">
                        Engine: <span class="text-blue-400 font-semibold uppercase">PostgreSQL Cloud (Neon.tech)</span> &bull; 
                        Tabel: <span class="text-amber-400 font-code"><?= T_TRANSAKSI ?></span> &bull; 
                        Terakhir Sync: <span id="lastSync" class="text-slate-300 font-code font-bold">-</span>
                    </p>
                </div>
            </div>

            <!-- Quick Action Buttons -->
            <div class="flex flex-wrap items-center gap-2">
                <a href="kios.php" target="_blank" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-lg shadow-blue-600/30">
                    <i class="fa-solid fa-plus-circle"></i> Buka Kios Masuk (Tab Baru)
                </a>
                <a href="petugas/transaksi.php" target="_blank" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-lg shadow-indigo-600/30">
                    <i class="fa-solid fa-cash-register"></i> Buka Kasir Keluar
                </a>
                <button onclick="fetchData()" class="p-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl transition" title="Refresh Sekarang">
                    <i class="fa-solid fa-rotate text-sm" id="syncIcon"></i>
                </button>
            </div>
        </div>

        <!-- KPI Metric Cards (Real-time from PostgreSQL) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-slate-900/90 border border-slate-800/80 p-5 rounded-2xl shadow-xl">
                <span class="text-xs text-slate-400 uppercase font-semibold tracking-wider">Total Transaksi DB</span>
                <div class="text-2xl sm:text-3xl font-extrabold text-white mt-1 font-code" id="statTotal">-</div>
                <span class="text-[11px] text-slate-500 mt-1 block">Baris di PostgreSQL</span>
            </div>
            <div class="bg-slate-900/90 border border-slate-800/80 p-5 rounded-2xl shadow-xl">
                <span class="text-xs text-amber-400 uppercase font-semibold tracking-wider">Sedang Parkir</span>
                <div class="text-2xl sm:text-3xl font-extrabold text-amber-300 mt-1 font-code" id="statMasuk">-</div>
                <span class="text-[11px] text-slate-500 mt-1 block">Status: Masuk</span>
            </div>
            <div class="bg-slate-900/90 border border-slate-800/80 p-5 rounded-2xl shadow-xl">
                <span class="text-xs text-emerald-400 uppercase font-semibold tracking-wider">Selesai / Lunas</span>
                <div class="text-2xl sm:text-3xl font-extrabold text-emerald-300 mt-1 font-code" id="statLunas">-</div>
                <span class="text-[11px] text-slate-500 mt-1 block">Status: Keluar</span>
            </div>
            <div class="bg-slate-900/90 border border-slate-800/80 p-5 rounded-2xl shadow-xl">
                <span class="text-xs text-blue-400 uppercase font-semibold tracking-wider">Total Kas Masuk</span>
                <div class="text-2xl sm:text-3xl font-extrabold text-blue-300 mt-1 font-code">Rp <span id="statOmzet">-</span></div>
                <span class="text-[11px] text-slate-500 mt-1 block">SUM(biaya_total) riil</span>
            </div>
        </div>

        <!-- Live PostgreSQL Table Viewer -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-table-list text-blue-500"></i> Baris Data Transaksi PostgreSQL (Real-Time)
                    </h2>
                    <p class="text-xs text-slate-400 mt-0.5">Tabel ini otomatis me-refresh dan membaca data baru setiap 2 detik tanpa perlu reload halaman.</p>
                </div>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-800">
                <table class="w-full text-left text-xs whitespace-nowrap">
                    <thead class="bg-slate-950 text-slate-400 uppercase tracking-wider font-bold border-b border-slate-800">
                        <tr>
                            <th class="py-3.5 px-4">ID</th>
                            <th class="py-3.5 px-4">Kode Karcis</th>
                            <th class="py-3.5 px-4">Plat Nomor</th>
                            <th class="py-3.5 px-4">Jenis</th>
                            <th class="py-3.5 px-4">Area</th>
                            <th class="py-3.5 px-4">Waktu Masuk</th>
                            <th class="py-3.5 px-4">Waktu Keluar</th>
                            <th class="py-3.5 px-4 text-center">Durasi</th>
                            <th class="py-3.5 px-4 text-right">Biaya Total</th>
                            <th class="py-3.5 px-4 text-center">Status Transaksi</th>
                            <th class="py-3.5 px-4 text-center">Status Bayar</th>
                            <th class="py-3.5 px-4">Metode Bayar</th>
                        </tr>
                    </thead>
                    <tbody id="trxBody" class="divide-y divide-slate-800 font-code text-slate-300">
                        <tr>
                            <td colspan="12" class="py-8 text-center text-slate-500 font-sans">
                                <i class="fa-solid fa-spinner fa-spin mr-2"></i> Mengambil data dari PostgreSQL...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- Script Polling Real-time -->
    <script>
        let isFetching = false;

        async function fetchData() {
            if (isFetching) return;
            isFetching = true;
            const icon = document.getElementById('syncIcon');
            if (icon) icon.classList.add('fa-spin');

            try {
                const res = await fetch('live_db_monitor.php?ajax=1&t=' + Date.now());
                const data = await res.json();

                if (data.success) {
                    // Update Summary
                    document.getElementById('statTotal').innerText = data.summary.total;
                    document.getElementById('statMasuk').innerText = data.summary.masuk;
                    document.getElementById('statLunas').innerText = data.summary.lunas;
                    document.getElementById('statOmzet').innerText = data.summary.omzet;
                    document.getElementById('lastSync').innerText = data.timestamp;

                    // Render Table Rows
                    const tbody = document.getElementById('trxBody');
                    if (data.transaksi.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="12" class="py-8 text-center text-slate-500 font-sans">Belum ada baris transaksi di database.</td></tr>';
                    } else {
                        tbody.innerHTML = data.transaksi.map(r => {
                            const isLunas = (r.status === 'keluar' || r.status_pembayaran === 'lunas');
                            const statusTrxBadge = isLunas 
                                ? '<span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-sans">KELUAR</span>'
                                : '<span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20 font-sans">PARKIR</span>';

                            const statusBayarBadge = isLunas
                                ? '<span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-500/10 text-blue-400 border border-blue-500/20 font-sans">LUNAS</span>'
                                : '<span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20 font-sans">BELUM BAYAR</span>';

                            return `
                                <tr class="hover:bg-slate-800/50 transition">
                                    <td class="py-3 px-4 font-bold text-white">#${r.id_parkir}</td>
                                    <td class="py-3 px-4 text-blue-400 font-bold">${r.kode_karcis}</td>
                                    <td class="py-3 px-4 font-bold text-slate-100">${r.plat_nomor}</td>
                                    <td class="py-3 px-4 text-slate-400 uppercase font-sans text-[11px]">${r.jenis_kendaraan}</td>
                                    <td class="py-3 px-4 text-slate-400 font-sans">${r.nama_area}</td>
                                    <td class="py-3 px-4 text-slate-400">${r.waktu_masuk}</td>
                                    <td class="py-3 px-4 ${r.waktu_keluar === '-' ? 'text-slate-600' : 'text-slate-300'}">${r.waktu_keluar}</td>
                                    <td class="py-3 px-4 text-center ${r.durasi_jam > 0 ? 'text-amber-400 font-bold' : 'text-slate-500'}">${r.durasi_jam} jam</td>
                                    <td class="py-3 px-4 text-right font-bold ${r.biaya_total > 0 ? 'text-emerald-400' : 'text-slate-600'}">Rp ${Number(r.biaya_total).toLocaleString('id-ID')}</td>
                                    <td class="py-3 px-4 text-center">${statusTrxBadge}</td>
                                    <td class="py-3 px-4 text-center">${statusBayarBadge}</td>
                                    <td class="py-3 px-4 font-sans text-slate-300">${r.metode_pembayaran}</td>
                                </tr>
                            `;
                        }).join('');
                    }
                }
            } catch (err) {
                console.error("Gagal auto-sync:", err);
            } finally {
                isFetching = false;
                if (icon) setTimeout(() => icon.classList.remove('fa-spin'), 300);
            }
        }

        // Jalankan saat pertama load
        fetchData();

        // Auto-refresh setiap 2 detik secara real-time
        setInterval(fetchData, 2000);
    </script>
</body>
</html>
