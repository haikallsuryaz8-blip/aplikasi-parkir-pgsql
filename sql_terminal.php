<?php
// C:\laragon\www\aplikasi-parkir\sql_terminal.php
require_once __DIR__ . '/config.php';

$query = $_POST['query'] ?? "SELECT \n    t.id_parkir,\n    t.kode_karcis,\n    k.plat_nomor,\n    k.jenis_kendaraan,\n    t.waktu_masuk,\n    t.waktu_keluar,\n    t.durasi_jam,\n    t.biaya_total,\n    t.status,\n    t.status_kendaraan,\n    t.status_pembayaran,\n    t.metode_pembayaran\nFROM tb_transaksi t\nLEFT JOIN tb_kendaraan k ON t.id_kendaraan = k.id_kendaraan\nORDER BY t.id_parkir DESC\nLIMIT 15;";

$error = null;
$result = null;
$rowCount = 0;
$columns = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty(trim($_POST['query'] ?? ''))) {
    $sql = trim($_POST['query']);
    try {
        $stmt = $pdo->query($sql);
        if ($stmt) {
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $rowCount = count($result);
            if ($rowCount > 0) {
                $columns = array_keys($result[0]);
            }
        }
    } catch (PDOException $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PostgreSQL SQL Terminal & Explorer • Aplikasi Parkir</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;600&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        pre, code, textarea { font-family: 'Fira Code', monospace; }
    </style>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen p-4 sm:p-6">
    <div class="max-w-7xl mx-auto space-y-6">
        
        <!-- Header -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-slate-800 border border-slate-700/80 rounded-2xl p-5 shadow-xl">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl bg-blue-600/20 border border-blue-500/30 flex items-center justify-center text-blue-400 text-2xl">
                    <i class="fa-solid fa-database"></i>
                </div>
                <div>
                    <h1 class="text-xl font-bold text-white flex items-center gap-2">
                        PostgreSQL Live Terminal
                        <span class="text-xs px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 font-semibold">CONNECTED</span>
                    </h1>
                    <p class="text-xs text-slate-400">Database: <span class="text-blue-300 font-mono"><?= DB_NAME ?></span> &bull; Host: <span class="text-blue-300 font-mono"><?= DB_HOST ?></span></p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="index.php" class="px-4 py-2 bg-slate-700 hover:bg-slate-600 text-white rounded-xl text-xs font-semibold transition">
                    <i class="fa-solid fa-arrow-left mr-1"></i> Ke Web Parkir
                </a>
            </div>
        </div>

        <!-- Query Box -->
        <div class="bg-slate-800 border border-slate-700/80 rounded-2xl p-5 shadow-xl">
            <form method="POST" class="space-y-4">
                <div class="flex items-center justify-between">
                    <label class="text-sm font-bold text-slate-200 flex items-center gap-2">
                        <i class="fa-solid fa-terminal text-blue-400"></i> SQL Query (PostgreSQL)
                    </label>
                    <div class="flex gap-2">
                        <button type="button" onclick="setQuery('all')" class="text-xs px-2.5 py-1 rounded bg-slate-700 hover:bg-slate-600 text-slate-300">Semua Transaksi</button>
                        <button type="button" onclick="setQuery('aktif')" class="text-xs px-2.5 py-1 rounded bg-slate-700 hover:bg-slate-600 text-slate-300">Masih Parkir</button>
                        <button type="button" onclick="setQuery('lunas')" class="text-xs px-2.5 py-1 rounded bg-slate-700 hover:bg-slate-600 text-slate-300">Lunas / Keluar</button>
                    </div>
                </div>

                <textarea name="query" id="queryBox" rows="6" class="w-full bg-slate-950 border border-slate-700 text-emerald-400 rounded-xl p-4 text-sm focus:outline-none focus:border-blue-500 font-mono resize-y shadow-inner"><?= htmlspecialchars($query) ?></textarea>

                <div class="flex justify-end gap-3">
                    <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-bold rounded-xl shadow-lg shadow-blue-600/30 transition flex items-center gap-2 text-sm">
                        <i class="fa-solid fa-play"></i> Eksekusi Query (F5 / Run)
                    </button>
                </div>
            </form>
        </div>

        <!-- Error Alert -->
        <?php if ($error): ?>
            <div class="bg-rose-950/80 border border-rose-500/50 text-rose-300 p-4 rounded-xl flex items-start gap-3">
                <i class="fa-solid fa-triangle-exclamation text-rose-400 text-lg mt-0.5"></i>
                <div>
                    <h4 class="font-bold text-sm">Query Error:</h4>
                    <p class="text-xs font-mono mt-1"><?= htmlspecialchars($error) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Results Table -->
        <?php if ($result !== null): ?>
            <div class="bg-slate-800 border border-slate-700/80 rounded-2xl p-5 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-200">
                        Hasil Eksekusi: <span class="text-emerald-400"><?= $rowCount ?> baris ditemukan</span>
                    </h3>
                </div>

                <?php if ($rowCount > 0): ?>
                    <div class="overflow-x-auto rounded-xl border border-slate-700/60 max-h-[500px]">
                        <table class="w-full text-left text-xs whitespace-nowrap">
                            <thead class="bg-slate-950 text-slate-300 sticky top-0 border-b border-slate-700 uppercase font-semibold">
                                <tr>
                                    <?php foreach ($columns as $col): ?>
                                        <th class="py-3 px-4"><?= htmlspecialchars($col) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-700/50 font-mono">
                                <?php foreach ($result as $row): ?>
                                    <tr class="hover:bg-slate-700/30 transition">
                                        <?php foreach ($columns as $col): ?>
                                            <td class="py-2.5 px-4 text-slate-300">
                                                <?php 
                                                    $val = $row[$col];
                                                    if ($val === null) echo '<span class="text-slate-500 italic">null</span>';
                                                    else echo htmlspecialchars($val);
                                                ?>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-10 text-slate-500 text-sm">
                        Query berhasil dieksekusi, tidak ada baris data yang cocok.
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>

    <script>
        function setQuery(type) {
            const box = document.getElementById('queryBox');
            if (type === 'all') {
                box.value = "SELECT t.id_parkir, t.kode_karcis, k.plat_nomor, k.jenis_kendaraan, t.waktu_masuk, t.waktu_keluar, t.durasi_jam, t.biaya_total, t.status, t.status_kendaraan, t.status_pembayaran, t.metode_pembayaran\\nFROM tb_transaksi t\\nLEFT JOIN tb_kendaraan k ON t.id_kendaraan = k.id_kendaraan\\nORDER BY t.id_parkir DESC;";
            } else if (type === 'aktif') {
                box.value = "SELECT t.id_parkir, t.kode_karcis, k.plat_nomor, k.jenis_kendaraan, t.waktu_masuk, t.status_kendaraan, t.status_pembayaran\\nFROM tb_transaksi t\\nJOIN tb_kendaraan k ON t.id_kendaraan = k.id_kendaraan\\nWHERE t.status = 'masuk' OR t.status_kendaraan = 'parkir'\\nORDER BY t.id_parkir DESC;";
            } else if (type === 'lunas') {
                box.value = "SELECT t.id_parkir, t.kode_karcis, k.plat_nomor, k.jenis_kendaraan, t.waktu_masuk, t.waktu_keluar, t.durasi_jam, t.biaya_total, t.metode_pembayaran, t.status_pembayaran\\nFROM tb_transaksi t\\nJOIN tb_kendaraan k ON t.id_kendaraan = k.id_kendaraan\\nWHERE t.status = 'keluar' OR t.status_pembayaran = 'lunas'\\nORDER BY t.id_parkir DESC;";
            }
        }
    </script>
</body>
</html>
