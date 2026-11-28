<?php
// C:\laragon\www\aplikasi-parkir\database_center.php
require_once __DIR__ . '/config.php';

// Endpoint AJAX untuk ambil data tabel mana saja secara real-time
if (isset($_GET['action']) && $_GET['action'] === 'get_table_data') {
    header('Content-Type: application/json');
    $tab = $_GET['tab'] ?? 'transaksi';

    try {
        if ($tab === 'transaksi') {
            $stmt = $pdo->query("SELECT 
                t.id_parkir,
                t.kode_karcis,
                COALESCE(k.plat_nomor, '-') AS plat_nomor,
                COALESCE(k.jenis_kendaraan, '-') AS jenis_kendaraan,
                COALESCE(a.nama_area, '-') AS nama_area,
                COALESCE(tf.tarif_per_jam, 0) AS tarif_per_jam,
                TO_CHAR(t.waktu_masuk, 'YYYY-MM-DD HH24:MI:SS') AS waktu_masuk,
                COALESCE(TO_CHAR(t.waktu_keluar, 'YYYY-MM-DD HH24:MI:SS'), '-') AS waktu_keluar,
                t.durasi_jam,
                t.biaya_total,
                t.status AS status_gerbang,
                t.status_kendaraan,
                t.status_pembayaran,
                COALESCE(t.metode_pembayaran, '-') AS metode_pembayaran,
                COALESCE(u.nama_lengkap, '-') AS petugas_input
            FROM " . T_TRANSAKSI . " t
            LEFT JOIN " . T_KENDARAAN . " k ON t.id_kendaraan = k.id_kendaraan
            LEFT JOIN " . T_AREA . " a ON t.id_area = a.id_area
            LEFT JOIN " . T_TARIF . " tf ON t.id_tarif = tf.id_tarif
            LEFT JOIN " . T_USER . " u ON t.id_user = u.id_user
            ORDER BY t.id_parkir DESC");
        } elseif ($tab === 'kendaraan') {
            $stmt = $pdo->query("SELECT 
                k.id_kendaraan,
                k.plat_nomor,
                k.jenis_kendaraan,
                COALESCE(k.warna, '-') AS warna,
                COALESCE(k.pemilik, '-') AS pemilik,
                COALESCE(u.nama_lengkap, '-') AS didaftarkan_oleh
            FROM " . T_KENDARAAN . " k
            LEFT JOIN " . T_USER . " u ON k.id_user = u.id_user
            ORDER BY k.id_kendaraan DESC");
        } elseif ($tab === 'area') {
            $stmt = $pdo->query("SELECT 
                id_area,
                nama_area,
                kapasitas,
                terisi,
                (kapasitas - terisi) AS slot_kosong,
                ROUND((terisi::decimal / NULLIF(kapasitas, 0)) * 100, 1) AS persentase_terisi
            FROM " . T_AREA . " ORDER BY id_area ASC");
        } elseif ($tab === 'tarif') {
            $stmt = $pdo->query("SELECT 
                id_tarif,
                jenis_kendaraan,
                tarif_per_jam
            FROM " . T_TARIF . " ORDER BY id_tarif ASC");
        } elseif ($tab === 'user') {
            $stmt = $pdo->query("SELECT 
                id_user,
                username,
                nama_lengkap,
                role,
                status
            FROM " . T_USER . " ORDER BY id_user ASC");
        } elseif ($tab === 'log') {
            $stmt = $pdo->query("SELECT 
                l.id_log,
                COALESCE(u.nama_lengkap, 'Sistem') AS nama_pengguna,
                COALESCE(u.role, 'system') AS role,
                l.aktivitas,
                TO_CHAR(l.waktu_aktivitas, 'YYYY-MM-DD HH24:MI:SS') AS waktu_aktivitas
            FROM " . T_LOG . " l
            LEFT JOIN " . T_USER . " u ON l.id_user = u.id_user
            ORDER BY l.id_log DESC LIMIT 50");
        } else {
            throw new Exception("Tabel tidak valid");
        }

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Ringkasan global untuk header
        $totalTrx = $pdo->query("SELECT COUNT(*) FROM " . T_TRANSAKSI)->fetchColumn();
        $totalKendaraan = $pdo->query("SELECT COUNT(*) FROM " . T_KENDARAAN)->fetchColumn();
        $totalOmzet = $pdo->query("SELECT COALESCE(SUM(biaya_total), 0) FROM " . T_TRANSAKSI . " WHERE status = 'keluar' OR status_pembayaran = 'lunas'")->fetchColumn();
        $totalSlotTerisi = $pdo->query("SELECT COALESCE(SUM(terisi), 0) FROM " . T_AREA)->fetchColumn();

        echo json_encode([
            'success' => true,
            'tab' => $tab,
            'summary' => [
                'total_trx' => (int)$totalTrx,
                'total_kendaraan' => (int)$totalKendaraan,
                'omzet' => number_format($totalOmzet, 0, ',', '.'),
                'terisi' => (int)$totalSlotTerisi
            ],
            'columns' => count($rows) > 0 ? array_keys($rows[0]) : [],
            'data' => $rows,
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
    <title>Database Center • Sistem Manajemen Parkir</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-code { font-family: 'Fira Code', monospace; }
        @keyframes pulse-ring {
            0% { transform: scale(0.95); opacity: 0.8; }
            50% { transform: scale(1.05); opacity: 0.4; }
            100% { transform: scale(0.95); opacity: 0.8; }
        }
        .pulse-live { animation: pulse-ring 2s infinite ease-in-out; }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen p-4 sm:p-8 antialiased selection:bg-blue-600 selection:text-white">

    <div class="max-w-7xl mx-auto space-y-6">

        <!-- Header Panel -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 flex items-center justify-center text-white text-2xl shadow-xl shadow-blue-500/20">
                    <i class="fa-solid fa-database"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight">Pusat Data Parkir (Database Center)</h1>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 pulse-live"></span>
                            AUTO-SYNC (2s)
                        </span>
                    </div>
                    <p class="text-xs text-slate-400 mt-1">
                        Satu halaman terpadu untuk melihat seluruh isi database PostgreSQL Cloud secara langsung dan real-time.
                    </p>
                </div>
            </div>

            <!-- Action shortcuts -->
            <div class="flex items-center gap-2">
                <a href="kios.php" target="_blank" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-lg shadow-blue-600/30">
                    <i class="fa-solid fa-ticket"></i> Kios Tiket Masuk
                </a>
                <a href="petugas/transaksi.php" target="_blank" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-lg shadow-indigo-600/30">
                    <i class="fa-solid fa-cash-register"></i> Kasir Keluar
                </a>
                <button onclick="loadCurrentTable()" class="p-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl transition" title="Refresh Sekarang">
                    <i class="fa-solid fa-rotate" id="refreshIcon"></i>
                </button>
            </div>
        </div>

        <!-- Global Metric Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-slate-900/90 border border-slate-800 p-5 rounded-2xl shadow-xl">
                <span class="text-xs text-slate-400 uppercase font-semibold">Total Transaksi</span>
                <div class="text-2xl sm:text-3xl font-extrabold text-white mt-1 font-code" id="statTrx">-</div>
                <span class="text-[11px] text-slate-500 mt-1 block">Tabel tb_transaksi</span>
            </div>
            <div class="bg-slate-900/90 border border-slate-800 p-5 rounded-2xl shadow-xl">
                <span class="text-xs text-blue-400 uppercase font-semibold">Master Kendaraan</span>
                <div class="text-2xl sm:text-3xl font-extrabold text-blue-300 mt-1 font-code" id="statKendaraan">-</div>
                <span class="text-[11px] text-slate-500 mt-1 block">Tabel tb_kendaraan</span>
            </div>
            <div class="bg-slate-900/90 border border-slate-800 p-5 rounded-2xl shadow-xl">
                <span class="text-xs text-amber-400 uppercase font-semibold">Slot Terisi Saat Ini</span>
                <div class="text-2xl sm:text-3xl font-extrabold text-amber-300 mt-1 font-code" id="statTerisi">-</div>
                <span class="text-[11px] text-slate-500 mt-1 block">Kendaraan di dalam</span>
            </div>
            <div class="bg-slate-900/90 border border-slate-800 p-5 rounded-2xl shadow-xl">
                <span class="text-xs text-emerald-400 uppercase font-semibold">Total Pendapatan</span>
                <div class="text-2xl sm:text-3xl font-extrabold text-emerald-300 mt-1 font-code">Rp <span id="statOmzet">-</span></div>
                <span class="text-[11px] text-slate-500 mt-1 block">Uang parkir lunas</span>
            </div>
        </div>

        <!-- Tab Navigasi Seluruh Tabel Database -->
        <div class="flex items-center gap-2 overflow-x-auto pb-2 border-b border-slate-800">
            <button onclick="switchTab('transaksi')" id="tab-transaksi" class="tab-btn px-5 py-2.5 rounded-xl font-bold text-xs flex items-center gap-2 bg-blue-600 text-white shadow-lg shadow-blue-600/30">
                <i class="fa-solid fa-receipt"></i> Transaksi Parkir (tb_transaksi)
            </button>
            <button onclick="switchTab('kendaraan')" id="tab-kendaraan" class="tab-btn px-5 py-2.5 rounded-xl font-bold text-xs flex items-center gap-2 bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800">
                <i class="fa-solid fa-car"></i> Data Kendaraan (tb_kendaraan)
            </button>
            <button onclick="switchTab('area')" id="tab-area" class="tab-btn px-5 py-2.5 rounded-xl font-bold text-xs flex items-center gap-2 bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800">
                <i class="fa-solid fa-square-parking"></i> Area & Slot (tb_area_parkir)
            </button>
            <button onclick="switchTab('tarif')" id="tab-tarif" class="tab-btn px-5 py-2.5 rounded-xl font-bold text-xs flex items-center gap-2 bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800">
                <i class="fa-solid fa-tags"></i> Master Tarif (tb_tarif)
            </button>
            <button onclick="switchTab('user')" id="tab-user" class="tab-btn px-5 py-2.5 rounded-xl font-bold text-xs flex items-center gap-2 bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800">
                <i class="fa-solid fa-users"></i> Akun Pengguna (tb_user)
            </button>
            <button onclick="switchTab('log')" id="tab-log" class="tab-btn px-5 py-2.5 rounded-xl font-bold text-xs flex items-center gap-2 bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800">
                <i class="fa-solid fa-clock-rotate-left"></i> Audit Log (tb_log_aktifitas)
            </button>
        </div>

        <!-- Main Dynamic Table Container -->
        <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-white flex items-center gap-2" id="tableTitle">
                        <i class="fa-solid fa-table text-blue-500"></i> Memuat Data Tabel...
                    </h2>
                    <span class="text-xs text-slate-400" id="tableSubtitle">Auto-sync real-time aktif</span>
                </div>
                <div class="text-xs text-slate-400 font-code">
                    Sync Terakhir: <span id="lastSyncTime" class="text-blue-300 font-bold">-</span>
                </div>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-800 max-h-[600px]">
                <table class="w-full text-left text-xs whitespace-nowrap">
                    <thead class="bg-slate-950 text-slate-300 uppercase tracking-wider font-bold border-b border-slate-800 sticky top-0" id="tableHead">
                        <!-- Diisi otomatis oleh JavaScript -->
                    </thead>
                    <tbody id="tableBody" class="divide-y divide-slate-800 font-code text-slate-300">
                        <tr>
                            <td class="py-12 text-center text-slate-500 font-sans">
                                <i class="fa-solid fa-spinner fa-spin mr-2"></i> Mengambil data dari PostgreSQL...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- Script Polling Interaktif Real-Time -->
    <script>
        let currentTab = 'transaksi';
        let isFetching = false;

        const tabTitles = {
            transaksi: 'Tabel Transaksi Parkir (tb_transaksi)',
            kendaraan: 'Tabel Master Kendaraan (tb_kendaraan)',
            area: 'Tabel Area & Kapasitas Parkir (tb_area_parkir)',
            tarif: 'Tabel Master Tarif Parkir (tb_tarif)',
            user: 'Tabel Akun Pengguna (tb_user)',
            log: 'Tabel Audit Log Aktifitas Petugas (tb_log_aktifitas)'
        };

        function switchTab(tab) {
            currentTab = tab;
            // Update styling button tab
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.className = 'tab-btn px-5 py-2.5 rounded-xl font-bold text-xs flex items-center gap-2 bg-slate-900 text-slate-400 hover:text-white hover:bg-slate-800 transition';
            });
            const activeBtn = document.getElementById('tab-' + tab);
            if (activeBtn) {
                activeBtn.className = 'tab-btn px-5 py-2.5 rounded-xl font-bold text-xs flex items-center gap-2 bg-blue-600 text-white shadow-lg shadow-blue-600/30 transition';
            }

            document.getElementById('tableTitle').innerHTML = `<i class="fa-solid fa-table text-blue-500"></i> ${tabTitles[tab]}`;
            loadCurrentTable();
        }

        async function loadCurrentTable() {
            if (isFetching) return;
            isFetching = true;

            const icon = document.getElementById('refreshIcon');
            if (icon) icon.classList.add('fa-spin');

            try {
                const res = await fetch(`database_center.php?action=get_table_data&tab=${currentTab}&t=${Date.now()}`);
                const data = await res.json();

                if (data.success) {
                    // Update KPI Summary
                    document.getElementById('statTrx').innerText = data.summary.total_trx;
                    document.getElementById('statKendaraan').innerText = data.summary.total_kendaraan;
                    document.getElementById('statTerisi').innerText = data.summary.terisi;
                    document.getElementById('statOmzet').innerText = data.summary.omzet;
                    document.getElementById('lastSyncTime').innerText = data.timestamp;

                    // Render Table Headers
                    const thead = document.getElementById('tableHead');
                    thead.innerHTML = '<tr>' + data.columns.map(c => `<th class="py-3.5 px-4">${c.replace(/_/g, ' ')}</th>`).join('') + '</tr>';

                    // Render Table Body
                    const tbody = document.getElementById('tableBody');
                    if (data.data.length === 0) {
                        tbody.innerHTML = `<tr><td colspan="${data.columns.length}" class="py-12 text-center text-slate-500 font-sans">Tidak ada data di tabel ini.</td></tr>`;
                    } else {
                        tbody.innerHTML = data.data.map(row => {
                            return `<tr class="hover:bg-slate-800/40 transition">` +
                                data.columns.map(col => {
                                    let val = row[col];
                                    if (val === null || val === '') return '<td class="py-3 px-4 text-slate-600 italic">null</td>';
                                    
                                    // Beri highlight untuk status
                                    if (val === 'keluar' || val === 'lunas') {
                                        return `<td class="py-3 px-4"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 uppercase font-sans">${val}</span></td>`;
                                    }
                                    if (val === 'masuk' || val === 'parkir' || val === 'belum_bayar') {
                                        return `<td class="py-3 px-4"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20 uppercase font-sans">${val}</span></td>`;
                                    }
                                    if (col === 'biaya_total' || col === 'tarif_per_jam') {
                                        return `<td class="py-3 px-4 font-bold text-emerald-400 font-code">Rp ${Number(val).toLocaleString('id-ID')}</td>`;
                                    }

                                    return `<td class="py-3 px-4 text-slate-300 font-code">${val}</td>`;
                                }).join('') +
                            `</tr>`;
                        }).join('');
                    }
                }
            } catch (e) {
                console.error("Gagal load tabel:", e);
            } finally {
                isFetching = false;
                if (icon) setTimeout(() => icon.classList.remove('fa-spin'), 300);
            }
        }

        // Jalankan awal
        switchTab('transaksi');

        // Auto polling real-time setiap 2 detik
        setInterval(loadCurrentTable, 2000);
    </script>
</body>
</html>
