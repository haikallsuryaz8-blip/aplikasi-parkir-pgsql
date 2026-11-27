<?php
// C:\laragon\www\aplikasi-parkir\kios.php
require_once __DIR__ . '/config.php';

$msg = '';
$err = '';
$strukBaruId = null;
$karcisBaru = null;

// Handle Tiket Mandiri
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_ambil_tiket'])) {
    $raw_plat = strtoupper(trim($_POST['plat_nomor'] ?? ''));
    $jenis_kendaraan = $_POST['jenis_kendaraan'] ?? 'motor';

    // Validasi Plat Nomor Standar Indonesia
    $valPlat = validasiPlatNomor($raw_plat);
    if (!$valPlat['valid']) {
        $err = $valPlat['pesan'];
    } else {
        $plat_nomor = $valPlat['plat'];

        // Cari area parkir yang masih tersedia secara otomatis
        $stmtArea = $pdo->prepare("SELECT * FROM " . T_AREA . " WHERE terisi < kapasitas ORDER BY (kapasitas - terisi) DESC LIMIT 1");
        $stmtArea->execute();
        $areaTersedia = $stmtArea->fetch();

        if (!$areaTersedia) {
            $err = "Maaf, seluruh area parkir saat ini sedang PENUH!";
        } else {
            $id_area = $areaTersedia['id_area'];

        // Cek apakah kendaraan masih tercatat di dalam
        $cekAktif = $pdo->prepare("SELECT t.id_parkir FROM " . T_TRANSAKSI . " t 
            JOIN " . T_KENDARAAN . " k ON t.id_kendaraan = k.id_kendaraan 
            WHERE k.plat_nomor = ? AND t.status = 'masuk' LIMIT 1");
        $cekAktif->execute([$plat_nomor]);
        
        if ($cekAktif->fetch()) {
            $err = "Kendaraan [{$plat_nomor}] sudah tercatat berada di dalam area parkir!";
        } else {
            // Ambil akun user gate sistem default (id: 1 admin/sistem)
            $id_user_gate = 1;

            // Kendaraan master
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

            // Ambil tarif
            $stmtT = $pdo->prepare("SELECT id_tarif FROM " . T_TARIF . " WHERE jenis_kendaraan = ? LIMIT 1");
            $stmtT->execute([$jenis_kendaraan]);
            $tarif = $stmtT->fetch();
            $id_tarif = $tarif ? $tarif['id_tarif'] : 1;

            // Kode Karcis
            $kode_karcis = 'PRK-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));

            // Simpan Transaksi Masuk
            $stmtTrx = $pdo->prepare("INSERT INTO " . T_TRANSAKSI . " (kode_karcis, id_kendaraan, waktu_masuk, id_tarif, durasi_jam, biaya_parkir, denda_tiket, biaya_total, status_kendaraan, status_pembayaran, status, id_user, id_area) 
                VALUES (?, ?, NOW(), ?, 0, 0, 0, 0, 'parkir', 'belum_bayar', 'masuk', ?, ?) RETURNING id_parkir");
            $stmtTrx->execute([$kode_karcis, $id_kendaraan, $id_tarif, $id_user_gate, $id_area]);
            $strukBaruId = $stmtTrx->fetchColumn();

            // Update slot terisi
            $pdo->prepare("UPDATE " . T_AREA . " SET terisi = terisi + 1 WHERE id_area = ?")->execute([$id_area]);

            // Ambil detail lengkap untuk pop up karcis
            $stmtKarcis = $pdo->prepare("SELECT t.*, k.plat_nomor, k.jenis_kendaraan, a.nama_area, tf.tarif_per_jam 
                FROM " . T_TRANSAKSI . " t 
                JOIN " . T_KENDARAAN . " k ON t.id_kendaraan = k.id_kendaraan 
                JOIN " . T_AREA . " a ON t.id_area = a.id_area 
                JOIN " . T_TARIF . " tf ON t.id_tarif = tf.id_tarif 
                WHERE t.id_parkir = ?");
            $stmtKarcis->execute([$strukBaruId]);
            $karcisBaru = $stmtKarcis->fetch();

            catatLog($pdo, $id_user_gate, "Kios Mandiri mengeluarkan tiket masuk: {$kode_karcis} [{$plat_nomor}]");
            $msg = "Palang terbuka! Silakan ambil tiket Anda dan masuk dengan tertib.";
        }
    }
}

// Cek Slot Parkir Saat Ini
$slotInfo = $pdo->query("SELECT nama_area, kapasitas, terisi, (kapasitas - terisi) as sisa FROM " . T_AREA . " ORDER BY id_area ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pintu Masuk (Gate-In) - Ambil Tiket Parkir</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-900 via-blue-950 to-slate-900 min-h-screen text-slate-100 flex flex-col justify-between p-4 sm:p-6">

    <!-- Navbar Atas Kios -->
    <header class="flex items-center justify-between border-b border-white/10 pb-4 max-w-5xl w-full mx-auto">
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-xl bg-blue-600 flex items-center justify-center text-white text-2xl font-bold shadow-lg shadow-blue-600/40">
                <i class="fa-solid fa-square-parking"></i>
            </div>
            <div>
                <h1 class="font-extrabold text-lg sm:text-xl tracking-tight text-white"><?= APP_NAME ?></h1>
                <p class="text-xs text-blue-300 font-medium">KIOS TIKET MANDIRI • GATE IN (PINTU MASUK)</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="<?= BASE_URL ?>/auth/login" class="px-3.5 py-2 bg-slate-800/80 hover:bg-slate-700 text-slate-300 hover:text-white rounded-xl text-xs font-semibold border border-white/10 flex items-center gap-1.5 transition shadow-sm">
                <i class="fa-solid fa-user-shield text-blue-400"></i> Portal Petugas
            </a>
        </div>
    </header>

    <!-- Konten Utama Kios Ambil Tiket -->
    <main class="max-w-4xl w-full mx-auto my-auto py-6">
        
        <?php if ($msg): ?>
            <div class="mb-6 p-4 rounded-2xl bg-emerald-950/80 border border-emerald-500/50 text-emerald-200 text-sm flex items-center gap-3 shadow-xl animate-bounce">
                <i class="fa-solid fa-circle-check text-2xl text-emerald-400"></i>
                <div class="font-bold text-base"><?= htmlspecialchars($msg) ?></div>
            </div>
        <?php endif; ?>

        <?php if ($err): ?>
            <div class="mb-6 p-4 rounded-2xl bg-red-950/80 border border-red-500/50 text-red-200 text-sm flex items-center gap-3 shadow-xl">
                <i class="fa-solid fa-triangle-exclamation text-2xl text-red-400"></i>
                <div class="font-bold"><?= htmlspecialchars($err) ?></div>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            <!-- Panel Tombol Ambil Tiket -->
            <div class="lg:col-span-7 bg-slate-800/90 backdrop-blur-xl border border-white/10 p-6 sm:p-8 rounded-3xl shadow-2xl">
                <div class="mb-6 text-center">
                    <span class="px-3 py-1 rounded-full bg-blue-500/20 text-blue-300 text-xs font-bold uppercase tracking-wider border border-blue-500/30">
                        Langkah 1: Masukkan Data & Tekan Tombol
                    </span>
                    <h2 class="text-2xl font-black text-white mt-3">Silakan Ambil Tiket Parkir</h2>
                    <p class="text-xs text-slate-400 mt-1">Tekan tombol besar di bawah untuk membuka palang pintu otomatis</p>
                </div>

                <form method="POST" action="" class="space-y-5">
                    <input type="hidden" name="action_ambil_tiket" value="1">

                    <!-- Plat Nomor Kendaraan -->
                    <div>
                        <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-2">
                            Nomor Plat Kendaraan Polisi
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400 text-xl font-bold">
                                <i class="fa-solid fa-car-side"></i>
                            </span>
                            <input type="text" name="plat_nomor" required autofocus
                                placeholder="CONTOH: B 1234 XYZ"
                                class="w-full pl-12 pr-4 py-4 bg-slate-900 border-2 border-slate-700 rounded-2xl text-xl sm:text-2xl font-black text-amber-400 tracking-widest placeholder:text-slate-600 focus:border-amber-400 focus:ring-4 focus:ring-amber-400/20 outline-none uppercase transition text-center sm:text-left">
                        </div>
                    </div>

                    <!-- Pilih Jenis Kendaraan -->
                    <div>
                        <label class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-2">
                            Pilih Jenis Kendaraan
                        </label>
                        <div class="grid grid-cols-3 gap-3">
                            <label class="relative flex flex-col items-center justify-center p-4 bg-slate-900 border-2 border-slate-700 rounded-2xl cursor-pointer hover:border-blue-500 transition group has-[:checked]:border-blue-500 has-[:checked]:bg-blue-600/20">
                                <input type="radio" name="jenis_kendaraan" value="motor" checked class="peer sr-only">
                                <i class="fa-solid fa-motorcycle text-2xl text-slate-400 peer-checked:text-blue-400 group-hover:scale-110 transition"></i>
                                <span class="text-xs font-bold mt-2 text-slate-300 peer-checked:text-white">Motor</span>
                                <span class="text-[10px] text-slate-500 peer-checked:text-blue-300">Rp 2.000/jam</span>
                            </label>

                            <label class="relative flex flex-col items-center justify-center p-4 bg-slate-900 border-2 border-slate-700 rounded-2xl cursor-pointer hover:border-blue-500 transition group has-[:checked]:border-blue-500 has-[:checked]:bg-blue-600/20">
                                <input type="radio" name="jenis_kendaraan" value="mobil" class="peer sr-only">
                                <i class="fa-solid fa-car text-2xl text-slate-400 peer-checked:text-blue-400 group-hover:scale-110 transition"></i>
                                <span class="text-xs font-bold mt-2 text-slate-300 peer-checked:text-white">Mobil</span>
                                <span class="text-[10px] text-slate-500 peer-checked:text-blue-300">Rp 5.000/jam</span>
                            </label>

                            <label class="relative flex flex-col items-center justify-center p-4 bg-slate-900 border-2 border-slate-700 rounded-2xl cursor-pointer hover:border-blue-500 transition group has-[:checked]:border-blue-500 has-[:checked]:bg-blue-600/20">
                                <input type="radio" name="jenis_kendaraan" value="lainnya" class="peer sr-only">
                                <i class="fa-solid fa-truck text-2xl text-slate-400 peer-checked:text-blue-400 group-hover:scale-110 transition"></i>
                                <span class="text-xs font-bold mt-2 text-slate-300 peer-checked:text-white">Lainnya</span>
                                <span class="text-[10px] text-slate-500 peer-checked:text-blue-300">Rp 8.000/jam</span>
                            </label>
                        </div>
                    </div>

                    <!-- Tombol Ambil Tiket Raksasa -->
                    <div class="pt-3">
                        <button type="submit"
                            class="w-full py-5 px-6 bg-gradient-to-r from-emerald-600 to-green-600 hover:from-emerald-500 hover:to-green-500 text-white rounded-2xl font-black text-lg sm:text-xl shadow-xl shadow-green-600/30 hover:shadow-green-600/50 hover:scale-[1.02] active:scale-[0.98] transition flex items-center justify-center gap-3 border border-emerald-400/40">
                            <i class="fa-solid fa-ticket-simple text-2xl animate-pulse"></i>
                            <span>TEKAN UNTUK AMBIL TIKET</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Panel Status Slot & Panduan -->
            <div class="lg:col-span-5 space-y-5">
                
                <!-- Ketersediaan Slot -->
                <div class="bg-slate-800/80 backdrop-blur border border-white/10 p-5 rounded-3xl shadow-xl">
                    <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider flex items-center justify-between mb-4">
                        <span>Status Slot Parkir Saat Ini</span>
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping"></span>
                    </h3>
                    <div class="space-y-3">
                        <?php foreach ($slotInfo as $s): ?>
                            <div class="p-3 bg-slate-900/80 rounded-2xl border border-slate-700/60 flex items-center justify-between">
                                <div>
                                    <div class="font-bold text-sm text-white"><?= htmlspecialchars($s['nama_area']) ?></div>
                                    <div class="text-[11px] text-slate-400">Total: <?= $s['kapasitas'] ?> | Terisi: <?= $s['terisi'] ?></div>
                                </div>
                                <div class="text-right">
                                    <span class="px-2.5 py-1 rounded-xl text-xs font-black <?= $s['sisa'] > 0 ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-red-500/20 text-red-400 border border-red-500/30' ?>">
                                        <?= $s['sisa'] > 0 ? $s['sisa'] . ' Kosong' : 'PENUH' ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Petunjuk Scan Saat Keluar -->
                <div class="bg-gradient-to-br from-blue-900/60 to-slate-900 border border-blue-500/30 p-5 rounded-3xl shadow-xl">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-600/30 flex items-center justify-center text-blue-400 text-lg flex-shrink-0">
                            <i class="fa-solid fa-qrcode"></i>
                        </div>
                        <div>
                            <h4 class="font-bold text-sm text-white">Pembayaran Praktis di Pintu Keluar</h4>
                            <p class="text-xs text-blue-200/80 mt-1 leading-relaxed">
                                Tiket Anda memiliki QR Code. Saat ingin keluar, cukup arahkan ke kamera kasir atau scan melalui HP/laptop untuk mendeteksi durasi parkir dan total tagihan secara otomatis!
                            </p>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </main>

    <!-- Modal Karcis Tiket yang Baru Terbit -->
    <?php if ($karcisBaru): ?>
        <div id="modalKarcis" class="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white text-slate-900 rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-slate-200 text-center animate-scale">
                
                <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-emerald-100 text-emerald-600 mb-3 text-2xl font-bold">
                    <i class="fa-solid fa-check"></i>
                </div>
                
                <h3 class="text-lg font-black tracking-tight text-slate-900">TIKET PARKIR BERHASIL DITERBITKAN</h3>
                <p class="text-xs text-slate-500 mt-0.5">Palang otomatis terbuka! Silakan ambil tiket.</p>

                <div class="my-4 p-4 bg-slate-50 rounded-2xl border border-dashed border-slate-300">
                    <div class="bg-slate-900 text-amber-400 font-black text-xl py-2 px-3 rounded-xl tracking-wider">
                        <?= htmlspecialchars($karcisBaru['plat_nomor']) ?>
                    </div>
                    <div class="text-xs font-mono font-bold text-slate-600 mt-2">
                        <?= htmlspecialchars($karcisBaru['kode_karcis']) ?>
                    </div>

                    <!-- QR Code Auto Generated -->
                    <div class="my-3 flex justify-center">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&margin=0&data=<?= urlencode($karcisBaru['kode_karcis']) ?>" 
                             alt="QR Code" class="w-36 h-36 border border-slate-200 p-2 rounded-xl bg-white shadow-sm" />
                    </div>

                    <div class="text-[11px] text-slate-500 grid grid-cols-2 gap-1 text-left pt-2 border-t border-slate-200">
                        <div>Kendaraan: <strong class="text-slate-800"><?= strtoupper($karcisBaru['jenis_kendaraan']) ?></strong></div>
                        <div>Area: <strong class="text-slate-800"><?= htmlspecialchars($karcisBaru['nama_area']) ?></strong></div>
                        <div class="col-span-2">Waktu: <strong class="text-slate-800"><?= date('d/m/Y H:i:s', strtotime($karcisBaru['waktu_masuk'])) ?></strong></div>
                    </div>
                </div>

                <div class="flex gap-2">
                    <a href="<?= BASE_URL ?>/petugas/cetak_struk.php?id=<?= $strukBaruId ?>" target="_blank"
                       class="flex-1 py-3 px-4 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-md">
                        <i class="fa-solid fa-print"></i> Cetak Fisik Tiket
                    </a>
                    <button onclick="document.getElementById('modalKarcis').classList.add('hidden')"
                       class="py-3 px-4 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-xl text-xs font-bold transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Footer -->
    <footer class="text-center text-xs text-slate-500 py-3 border-t border-white/10 max-w-5xl w-full mx-auto">
        &copy; <?= date('Y') ?> <?= SCHOOL_NAME ?> • Sistem Otomasi Karcis Parkir Terintegrasi
    </footer>

</body>
</html>
