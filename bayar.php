<?php
// C:\laragon\www\aplikasi-parkir\bayar.php
// Portal Pembayaran Parkir Mandiri Mobile (Akses via Scan QR Tiket di HP)
require_once __DIR__ . '/config.php';

$kode_karcis = trim($_GET['tiket'] ?? $_GET['kode'] ?? '');
$trx = null;
$error = '';
$success = '';

if (!empty($kode_karcis)) {
    $stmt = $pdo->prepare("SELECT t.*, k.plat_nomor, k.jenis_kendaraan, tf.tarif_per_jam, tf.tarif_maks_24jam, a.nama_area
        FROM " . T_TRANSAKSI . " t
        JOIN " . T_KENDARAAN . " k ON t.id_kendaraan = k.id_kendaraan
        JOIN " . T_TARIF . " tf ON t.id_tarif = tf.id_tarif
        JOIN " . T_AREA . " a ON t.id_area = a.id_area
        WHERE t.kode_karcis = ? LIMIT 1");
    $stmt->execute([$kode_karcis]);
    $trx = $stmt->fetch();

    if (!$trx) {
        $error = "Data tiket parkir [$kode_karcis] tidak ditemukan di sistem!";
    }
} else {
    $error = "Kode tiket parkir tidak valid!";
}

// Cek apakah sudah lunas
$isLunas = ($trx && ($trx['status_pembayaran'] === 'lunas' || $trx['status_kendaraan'] === 'keluar' || $trx['status'] === 'keluar'));

// Hitung durasi dan estimasi tagihan jika belum lunas
$kalkulasi = null;
$waktuKeluarSekarang = date('Y-m-d H:i:s');
if ($trx && !$isLunas) {
    $kalkulasi = kalkulasiBiayaParkir(
        $trx['waktu_masuk'],
        $waktuKeluarSekarang,
        $trx['tarif_per_jam'],
        $trx['tarif_maks_24jam']
    );
}

// Handle submit pembayaran dari HP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_bayar_mandiri']) && $trx && !$isLunas) {
    $metode = $_POST['metode_pembayaran'] ?? 'QRIS';
    if (!in_array($metode, ['QRIS', 'GOPAY', 'OVO', 'DANA', 'SHOPEEPAY'])) {
        $metode = 'QRIS';
    }

    $durasiJam = $kalkulasi['durasi_jam'];
    $biayaTotal = $kalkulasi['biaya_parkir'];
    $waktuKeluarFinal = date('Y-m-d H:i:s');

    try {
        $pdo->beginTransaction();

        $stmtUp = $pdo->prepare("UPDATE " . T_TRANSAKSI . " SET 
            waktu_keluar = ?, 
            durasi_jam = ?, 
            biaya_parkir = ?, 
            biaya_total = ?, 
            status_kendaraan = 'keluar', 
            status_pembayaran = 'lunas', 
            metode_pembayaran = ?, 
            status = 'keluar',
            keterangan_keluar = 'Dibayar Mandiri via HP Pengunjung'
            WHERE id_parkir = ?");
        $stmtUp->execute([
            $waktuKeluarFinal,
            $durasiJam,
            $biayaTotal,
            $biayaTotal,
            $metode,
            $trx['id_parkir']
        ]);

        // Kurangi slot parkir
        $pdo->prepare("UPDATE " . T_AREA . " SET terisi = GREATEST(0, terisi - 1) WHERE id_area = ?")->execute([$trx['id_area']]);

        catatLog($pdo, $trx['id_user'] ?? 1, "Pembayaran Mandiri Mobile [{$metode}] Tiket {$trx['kode_karcis']} Total Rp " . number_format($biayaTotal, 0));

        $pdo->commit();

        $success = "Pembayaran Berhasil! Palang keluar akan terbuka otomatis saat mendeteksi kendaraan Anda.";
        $isLunas = true;

        // Re-fetch data
        $stmt->execute([$kode_karcis]);
        $trx = $stmt->fetch();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = "Gagal memproses pembayaran: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Pembayaran Parkir Mandiri - <?= htmlspecialchars($kode_karcis) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-mono-plat { font-family: 'JetBrains Mono', monospace; }
    </style>
</head>
<body class="bg-slate-100 min-h-screen text-slate-800 flex flex-col items-center justify-start p-3 sm:p-5">

    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden my-auto">
        <!-- Header -->
        <div class="bg-gradient-to-r from-blue-700 to-indigo-800 text-white p-5 text-center relative">
            <div class="w-12 h-12 bg-white/10 rounded-2xl flex items-center justify-center mx-auto mb-2 backdrop-blur-sm border border-white/20">
                <i class="fa-solid fa-mobile-screen-button text-2xl text-blue-200"></i>
            </div>
            <h1 class="font-extrabold text-lg tracking-tight"><?= APP_NAME ?></h1>
            <p class="text-xs text-blue-200 mt-0.5"><?= SCHOOL_NAME ?> • Portal Mandiri</p>
        </div>

        <div class="p-5 space-y-4">
            <?php if ($error): ?>
                <div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl text-center text-xs space-y-2">
                    <i class="fa-solid fa-circle-exclamation text-2xl text-red-500"></i>
                    <p class="font-bold"><?= htmlspecialchars($error) ?></p>
                    <p class="text-[11px] text-red-500">Pastikan Anda memindai kode QR tiket yang masih aktif dari mesin gerbang masuk.</p>
                </div>
            <?php elseif ($isLunas): ?>
                <!-- Status Sukses Lunas -->
                <div class="p-5 bg-emerald-50 border border-emerald-200 rounded-2xl text-center space-y-3">
                    <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto text-3xl shadow-inner">
                        <i class="fa-solid fa-circle-check"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-extrabold text-emerald-800">PEMBAYARAN SUKSES!</h2>
                        <p class="text-xs text-emerald-600 mt-1 font-medium">Tiket parkir ini telah resmi lunas terbayar.</p>
                    </div>

                    <div class="bg-white p-3.5 rounded-xl border border-emerald-100 text-left text-xs space-y-2 shadow-sm">
                        <div class="flex justify-between border-b pb-1.5 border-slate-100">
                            <span class="text-slate-500">Nomor Plat:</span>
                            <span class="font-bold font-mono text-slate-800"><?= htmlspecialchars($trx['plat_nomor']) ?></span>
                        </div>
                        <div class="flex justify-between border-b pb-1.5 border-slate-100">
                            <span class="text-slate-500">Metode Bayar:</span>
                            <span class="font-bold text-slate-800 uppercase"><?= htmlspecialchars($trx['metode_pembayaran'] ?? 'QRIS') ?></span>
                        </div>
                        <div class="flex justify-between border-b pb-1.5 border-slate-100">
                            <span class="text-slate-500">Total Biaya:</span>
                            <span class="font-bold text-emerald-700">Rp <?= number_format($trx['biaya_total'], 0, ',', '.') ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Waktu Keluar:</span>
                            <span class="font-medium text-slate-700"><?= date('d/m/Y H:i:s', strtotime($trx['waktu_keluar'])) ?> WIB</span>
                        </div>
                    </div>

                    <div class="p-3 bg-blue-50 border border-blue-200 rounded-xl text-blue-900 text-xs flex items-center gap-2 text-left">
                        <i class="fa-solid fa-circle-info text-blue-600 text-base"></i>
                        <span>Silakan menuju gerbang keluar. Palang gerbang otomatis terbuka. Hati-hati di jalan! 🙏</span>
                    </div>
                </div>
            <?php else: ?>
                <!-- Detail Tagihan & Pilihan Pembayaran -->
                <div class="bg-slate-900 text-yellow-400 p-3.5 rounded-xl text-center shadow-inner">
                    <span class="text-[10px] text-slate-400 uppercase tracking-widest block font-bold mb-1">Nomor Polisi Kendaraan</span>
                    <span class="text-2xl font-black font-mono-plat tracking-wider"><?= htmlspecialchars($trx['plat_nomor']) ?></span>
                </div>

                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 space-y-2 text-xs">
                    <div class="flex justify-between text-slate-600">
                        <span>No. Tiket</span>
                        <span class="font-mono font-bold text-slate-800"><?= htmlspecialchars($trx['kode_karcis']) ?></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Kategori / Area</span>
                        <span class="font-bold text-slate-800 uppercase"><?= htmlspecialchars($trx['jenis_kendaraan']) ?> • <?= htmlspecialchars($trx['nama_area']) ?></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Waktu Masuk</span>
                        <span class="font-medium text-slate-800"><?= date('d/m/Y H:i:s', strtotime($trx['waktu_masuk'])) ?></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Durasi Parkir</span>
                        <span class="font-bold text-indigo-700"><?= $kalkulasi['durasi_teks'] ?> (<?= $kalkulasi['durasi_jam'] ?> Jam)</span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Tarif / Jam</span>
                        <span class="font-medium text-slate-800">Rp <?= number_format($trx['tarif_per_jam'], 0, ',', '.') ?></span>
                    </div>
                    <div class="pt-2 border-t border-slate-200 flex justify-between items-center text-sm">
                        <span class="font-extrabold text-slate-700">TOTAL BAYAR:</span>
                        <span class="font-black text-xl text-blue-700">Rp <?= number_format($kalkulasi['biaya_parkir'], 0, ',', '.') ?></span>
                    </div>
                </div>

                <!-- Form Konfirmasi Bayar Mobile -->
                <form method="POST" action="" class="space-y-3" id="formBayar">
                    <input type="hidden" name="action_bayar_mandiri" value="1">
                    
                    <label class="block text-xs font-bold text-slate-700 uppercase">Pilih Saluran Pembayaran</label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="p-3 border-2 border-blue-600 bg-blue-50/60 rounded-xl cursor-pointer flex items-center gap-2.5 transition">
                            <input type="radio" name="metode_pembayaran" value="QRIS" checked class="text-blue-600">
                            <div>
                                <span class="font-bold text-xs text-slate-900 block">QRIS</span>
                                <span class="text-[10px] text-slate-500">Semua Bank / Dompet</span>
                            </div>
                        </label>
                        <label class="p-3 border border-slate-200 bg-white hover:bg-slate-50 rounded-xl cursor-pointer flex items-center gap-2.5 transition">
                            <input type="radio" name="metode_pembayaran" value="GOPAY" class="text-blue-600">
                            <div>
                                <span class="font-bold text-xs text-slate-900 block">GoPay / OVO</span>
                                <span class="text-[10px] text-slate-500">Direct Pay</span>
                            </div>
                        </label>
                    </div>

                    <button type="submit" id="btnSubmitBayar"
                        class="w-full py-3.5 bg-gradient-to-r from-emerald-600 to-green-600 hover:from-emerald-700 hover:to-green-700 text-white font-extrabold rounded-xl shadow-lg transition flex items-center justify-center gap-2 text-sm">
                        <i class="fa-solid fa-qrcode"></i>
                        <span>Bayar Sekarang (Rp <?= number_format($kalkulasi['biaya_parkir'], 0, ',', '.') ?>)</span>
                    </button>
                    
                    <p class="text-[10px] text-slate-400 text-center">
                        <i class="fa-solid fa-lock text-slate-400 mr-1"></i> Transaksi diamankan dengan enkripsi SSL resmi sekolah.
                    </p>
                </form>
            <?php endif; ?>
        </div>

        <div class="bg-slate-50 p-3 border-t border-slate-200 text-center text-[11px] text-slate-500">
            &copy; <?= date('Y') ?> <?= SCHOOL_NAME ?> • E-Parking System
        </div>
    </div>

</body>
</html>
