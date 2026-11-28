<?php
// C:\laragon\www\aplikasi-parkir\petugas\transaksi.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../layout.php';

requireAuth(['petugas', 'admin']);

$msg = '';
$err = '';
$strukBaruId = null;

// Handle Transaksi Masuk Manual dari Kasir
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_masuk'])) {
    $raw_plat = strtoupper(trim($_POST['plat_nomor'] ?? ''));
    $jenis_kendaraan = $_POST['jenis_kendaraan'] ?? 'motor';
    $id_area = intval($_POST['id_area'] ?? 0);
    $warna = trim($_POST['warna'] ?? '');
    $pemilik = trim($_POST['pemilik'] ?? '');

    $valPlat = validasiPlatNomor($raw_plat);
    if (!$valPlat['valid']) {
        $err = $valPlat['pesan'];
    } elseif (empty($id_area)) {
        $err = 'Area parkir wajib dipilih!';
    } else {
        $plat_nomor = $valPlat['plat'];
        $area = $pdo->prepare("SELECT * FROM " . T_AREA . " WHERE id_area = ?");
        $area->execute([$id_area]);
        $areaData = $area->fetch();

        if (!$areaData) {
            $err = 'Area parkir tidak ditemukan!';
        } elseif ($areaData['terisi'] >= $areaData['kapasitas']) {
            $err = "Area parkir {$areaData['nama_area']} sudah penuh! Silakan pilih area lain.";
        } else {
            $cekAktif = $pdo->prepare("SELECT t.id_parkir FROM " . T_TRANSAKSI . " t 
                JOIN " . T_KENDARAAN . " k ON t.id_kendaraan = k.id_kendaraan 
                WHERE k.plat_nomor = ? AND t.status = 'masuk' LIMIT 1");
            $cekAktif->execute([$plat_nomor]);
            if ($cekAktif->fetch()) {
                $err = "Kendaraan plat {$plat_nomor} saat ini statusnya masih berada di dalam area parkir!";
            } else {
                $stmtK = $pdo->prepare("SELECT id_kendaraan FROM " . T_KENDARAAN . " WHERE plat_nomor = ? LIMIT 1");
                $stmtK->execute([$plat_nomor]);
                $kendaraan = $stmtK->fetch();

                if ($kendaraan) {
                    $id_kendaraan = $kendaraan['id_kendaraan'];
                    $pdo->prepare("UPDATE " . T_KENDARAAN . " SET jenis_kendaraan = ?, warna = COALESCE(NULLIF(?, ''), warna), pemilik = COALESCE(NULLIF(?, ''), pemilik) WHERE id_kendaraan = ?")
                        ->execute([$jenis_kendaraan, $warna, $pemilik, $id_kendaraan]);
                } else {
                    $stmtInsK = $pdo->prepare("INSERT INTO " . T_KENDARAAN . " (plat_nomor, jenis_kendaraan, warna, pemilik, id_user) VALUES (?, ?, ?, ?, ?) RETURNING id_kendaraan");
                    $stmtInsK->execute([$plat_nomor, $jenis_kendaraan, $warna, $pemilik, $_SESSION['user_id']]);
                    $id_kendaraan = $stmtInsK->fetchColumn();
                }

                $stmtT = $pdo->prepare("SELECT id_tarif FROM " . T_TARIF . " WHERE jenis_kendaraan = ? LIMIT 1");
                $stmtT->execute([$jenis_kendaraan]);
                $tarif = $stmtT->fetch();
                $id_tarif = $tarif ? $tarif['id_tarif'] : 1;

                $kode_karcis = 'PRK-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));

                $waktu_masuk_wib = date('Y-m-d H:i:s');
                $stmtTrx = $pdo->prepare("INSERT INTO " . T_TRANSAKSI . " (kode_karcis, id_kendaraan, waktu_masuk, id_tarif, durasi_jam, biaya_parkir, denda_tiket, biaya_total, status_kendaraan, status_pembayaran, status, id_user, id_area) 
                    VALUES (?, ?, ?, ?, 0, 0, 0, 0, 'parkir', 'belum_bayar', 'masuk', ?, ?) RETURNING id_parkir");
                $stmtTrx->execute([$kode_karcis, $id_kendaraan, $waktu_masuk_wib, $id_tarif, $_SESSION['user_id'], $id_area]);
                $strukBaruId = $stmtTrx->fetchColumn();

                $pdo->prepare("UPDATE " . T_AREA . " SET terisi = terisi + 1 WHERE id_area = ?")->execute([$id_area]);

                catatLog($pdo, $_SESSION['user_id'], "Petugas mencetak karcis masuk: {$kode_karcis} Plat {$plat_nomor}");
                $msg = "Karcis parkir masuk berhasil diterbitkan! Kode Karcis: {$kode_karcis}";
            }
        }
    }
}

// Handle Transaksi Keluar & Pembayaran
$detailKeluar = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_cari_keluar'])) {
    $searchKey = trim($_POST['search_key'] ?? '');
    if (!empty($searchKey)) {
        $stmtCari = $pdo->prepare("SELECT t.*, k.plat_nomor, k.jenis_kendaraan, k.warna, k.pemilik, tf.tarif_per_jam, a.nama_area 
            FROM " . T_TRANSAKSI . " t 
            JOIN " . T_KENDARAAN . " k ON t.id_kendaraan = k.id_kendaraan 
            JOIN " . T_TARIF . " tf ON t.id_tarif = tf.id_tarif 
            JOIN " . T_AREA . " a ON t.id_area = a.id_area 
            WHERE (t.kode_karcis = ? OR k.plat_nomor = ?) AND t.status = 'masuk' LIMIT 1");
        $stmtCari->execute([$searchKey, $searchKey]);
        $detailKeluar = $stmtCari->fetch();

        if (!$detailKeluar) {
            $err = "Karcis atau plat nomor '{$searchKey}' tidak ditemukan pada daftar parkir aktif!";
        } else {
            $tz = new DateTimeZone('Asia/Jakarta');
            $waktuMasuk = new DateTime($detailKeluar['waktu_masuk'], $tz);
            $waktuSekarang = new DateTime('now', $tz);
            
            $selisihDetik = max(0, $waktuSekarang->getTimestamp() - $waktuMasuk->getTimestamp());
            
            if ($selisihDetik <= 3600) {
                $totalJam = 1;
            } else {
                $sisaDetik = $selisihDetik - 3600;
                $jamTambahan = ceil($sisaDetik / 3600);
                $totalJam = 1 + intval($jamTambahan);
            }

            $diff = $waktuMasuk->diff($waktuSekarang);
            $biayaTotal = $totalJam * $detailKeluar['tarif_per_jam'];

            $detailKeluar['durasi_hitung'] = $totalJam;
            $detailKeluar['biaya_hitung'] = $biayaTotal;
            $detailKeluar['durasi_detail'] = "{$diff->d} hari {$diff->h} jam {$diff->i} menit";
        }
    }
}

// Eksekusi Konfirmasi Keluar / Bayar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_proses_keluar'])) {
    $id_parkir = intval($_POST['id_parkir'] ?? 0);
    $durasi_jam = intval($_POST['durasi_jam'] ?? 1);
    $biaya_total = floatval($_POST['biaya_total'] ?? 0);
    $id_area = intval($_POST['id_area'] ?? 0);

    if ($id_parkir > 0) {
        $stmtOut = $pdo->prepare("UPDATE " . T_TRANSAKSI . " SET 
            waktu_keluar = NOW(), 
            durasi_jam = ?, 
            biaya_parkir = ?,
            biaya_total = ?, 
            status = 'keluar',
            status_kendaraan = 'keluar',
            status_pembayaran = 'lunas',
            metode_pembayaran = 'Tunai (Loket)',
            keterangan_keluar = 'Keluar dan dibayar tunai di loket petugas'
            WHERE id_parkir = ?");
        $stmtOut->execute([$durasi_jam, $biaya_total, $biaya_total, $id_parkir]);

        $pdo->prepare("UPDATE " . T_AREA . " SET terisi = GREATEST(0, terisi - 1) WHERE id_area = ?")->execute([$id_area]);

        catatLog($pdo, $_SESSION['user_id'], "Petugas memproses keluar parkir ID #{$id_parkir} (Biaya: Rp {$biaya_total})");
        $msg = "Pembayaran parkir berhasil diselesaikan! Biaya: Rp " . number_format($biaya_total, 0, ',', '.');
        $strukBaruId = $id_parkir;
    }
}

$areas = $pdo->query("SELECT * FROM " . T_AREA . " ORDER BY id_area ASC")->fetchAll();
$tarifs = $pdo->query("SELECT * FROM " . T_TARIF . " ORDER BY id_tarif ASC")->fetchAll();

renderHeader('Kasir Parkir & Scanner Tiket Keluar', 'transaksi');
?>

<!-- HTML5-QRCODE LIBRARY FOR CAMERA SCANNER -->
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

<div class="space-y-6">
    <!-- Alert Notifikasi -->
    <?php if ($msg): ?>
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                <span class="font-semibold"><?= htmlspecialchars($msg) ?></span>
            </div>
            <?php if ($strukBaruId): ?>
                <a href="cetak_struk.php?id=<?= $strukBaruId ?>" target="_blank"
                    class="px-3 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg text-xs font-bold transition flex items-center gap-1.5 shadow">
                    <i class="fa-solid fa-print"></i> Cetak Struk Sekarang
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if ($err): ?>
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs flex items-center gap-2 shadow-sm">
            <i class="fa-solid fa-circle-exclamation text-red-600 text-base"></i>
            <span><?= htmlspecialchars($err) ?></span>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- KOLOM 1: GATE KELUAR DENGAN SCANNER KAMERA HP/LAPTOP (COL-SPAN 7) -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-qrcode"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-800 text-sm">Gate Keluar (Scan Tiket / Plat)</h3>
                        <p class="text-[11px] text-slate-500">Scan QR Code tiket dari kamera HP / Laptop untuk deteksi durasi dan tarif otomatis.</p>
                    </div>
                </div>
                <button type="button" onclick="toggleCameraScanner()" id="btnCameraToggle"
                    class="px-3.5 py-1.5 rounded-xl bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold text-xs flex items-center gap-1.5 transition border border-blue-200">
                    <i class="fa-solid fa-camera"></i> <span id="cameraBtnText">Nyalakan Kamera</span>
                </button>
            </div>

            <!-- Area Video Scanner Kamera -->
            <div id="cameraScannerBox" class="hidden p-4 bg-slate-900 rounded-2xl text-center border-2 border-emerald-500">
                <div class="text-xs text-slate-300 font-bold mb-2 flex items-center justify-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-ping"></span>
                    Arahkan QR Code Tiket Parkir ke Depan Kamera
                </div>
                <div id="reader" class="w-full max-w-sm mx-auto overflow-hidden rounded-xl bg-black"></div>
                <p class="text-[10px] text-slate-400 mt-2">Kamera otomatis membaca kode tiket dan menghitung biaya.</p>
            </div>

            <!-- Form Pencarian Karcis (Manual / Dari Scanner) -->
            <form method="POST" action="" id="formCariKeluar" class="space-y-3 text-xs">
                <input type="hidden" name="action_cari_keluar" value="1">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Kode Karcis Tiket atau Nomor Plat Polisi</label>
                    <div class="flex gap-2">
                        <div class="relative flex-1">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                <i class="fa-solid fa-barcode"></i>
                            </span>
                            <input type="text" name="search_key" id="inputSearchKey" required placeholder="Contoh: PRK-2026... atau B 1234 XYZ" style="text-transform: uppercase;"
                                value="<?= htmlspecialchars($_POST['search_key'] ?? '') ?>"
                                class="w-full pl-10 pr-4 py-3 bg-slate-50 border border-slate-300 rounded-xl font-mono text-base font-bold focus:ring-2 focus:ring-emerald-600 focus:bg-white outline-none">
                        </div>
                        <button type="submit" class="px-6 py-3 bg-emerald-700 hover:bg-emerald-800 text-white font-bold rounded-xl transition flex items-center gap-2 shadow-sm text-sm">
                            <i class="fa-solid fa-magnifying-glass"></i> Periksa
                        </button>
                    </div>
                </div>
            </form>

            <!-- Box Rincian Biaya & Konfirmasi Bayar jika Ditemukan -->
            <?php if ($detailKeluar): ?>
                <div class="p-5 bg-gradient-to-br from-emerald-50 to-teal-50 border-2 border-emerald-400 rounded-2xl text-xs space-y-4 shadow-md">
                    <div class="flex justify-between items-center pb-3 border-b border-emerald-200">
                        <div>
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">KODE KARCIS:</span>
                            <span class="font-black text-emerald-900 text-base font-mono"><?= htmlspecialchars($detailKeluar['kode_karcis']) ?></span>
                        </div>
                        <span class="px-3 py-1.5 bg-slate-900 text-amber-400 font-mono font-black rounded-xl text-sm tracking-wider shadow">
                            <?= htmlspecialchars($detailKeluar['plat_nomor']) ?>
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-slate-700">
                        <div class="p-2.5 bg-white/80 rounded-xl border border-emerald-100">
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Jenis Kendaraan:</span>
                            <strong class="text-slate-900 text-sm capitalize flex items-center gap-1.5 mt-0.5">
                                <i class="fa-solid <?= $detailKeluar['jenis_kendaraan'] === 'motor' ? 'fa-motorcycle' : 'fa-car' ?> text-emerald-600"></i>
                                <?= $detailKeluar['jenis_kendaraan'] ?>
                            </strong>
                        </div>
                        <div class="p-2.5 bg-white/80 rounded-xl border border-emerald-100">
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Area Parkir:</span>
                            <strong class="text-slate-900 text-sm mt-0.5 block"><?= htmlspecialchars($detailKeluar['nama_area']) ?></strong>
                        </div>
                        <div class="p-2.5 bg-white/80 rounded-xl border border-emerald-100">
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Waktu Masuk:</span>
                            <strong class="text-slate-900 text-xs mt-0.5 block"><?= date('d/m/Y H:i:s', strtotime($detailKeluar['waktu_masuk'])) ?></strong>
                        </div>
                        <div class="p-2.5 bg-white/80 rounded-xl border border-emerald-100">
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Waktu Scan Keluar:</span>
                            <strong class="text-slate-900 text-xs mt-0.5 block"><?= date('d/m/Y H:i:s') ?></strong>
                        </div>
                    </div>

                    <!-- Perhitungan Durasi dan Biaya Progresif -->
                    <div class="p-4 bg-emerald-900 text-white rounded-xl shadow-inner flex justify-between items-center">
                        <div>
                            <span class="text-emerald-300 block text-xs font-semibold">Total Durasi Parkir:</span>
                            <div class="font-extrabold text-base text-white mt-0.5"><?= $detailKeluar['durasi_hitung'] ?> Jam</div>
                            <span class="text-[10px] text-emerald-400">(<?= $detailKeluar['durasi_detail'] ?>)</span>
                        </div>
                        <div class="text-right">
                            <span class="text-emerald-300 block text-xs font-semibold">Total Biaya Parkir:</span>
                            <div class="font-black text-2xl text-amber-300 tracking-tight mt-0.5">
                                Rp <?= number_format($detailKeluar['biaya_hitung'], 0, ',', '.') ?>
                            </div>
                            <span class="text-[10px] text-slate-300">Tarif: Rp <?= number_format($detailKeluar['tarif_per_jam'], 0, ',', '.') ?> / Jam</span>
                        </div>
                    </div>

                    <!-- Form Submit Pembayaran Selesai -->
                    <form method="POST" action="" class="pt-2">
                        <input type="hidden" name="action_proses_keluar" value="1">
                        <input type="hidden" name="id_parkir" value="<?= $detailKeluar['id_parkir'] ?>">
                        <input type="hidden" name="id_area" value="<?= $detailKeluar['id_area'] ?>">
                        <input type="hidden" name="durasi_jam" value="<?= $detailKeluar['durasi_hitung'] ?>">
                        <input type="hidden" name="biaya_total" value="<?= $detailKeluar['biaya_hitung'] ?>">

                        <button type="submit"
                            class="w-full py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white font-black text-sm rounded-xl shadow-lg shadow-emerald-600/30 transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-circle-check text-base"></i>
                            <span>BAYAR & BUKA PALANG KELUAR</span>
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div class="p-8 bg-slate-50 rounded-2xl border border-dashed border-slate-300 text-center text-slate-400 text-xs">
                    <i class="fa-solid fa-qrcode text-3xl mb-2 text-slate-300 block"></i>
                    Arahkan tiket ke kamera atau masukkan kode karcis untuk menghitung otomatis lama parkir dan tagihan tarifnya.
                </div>
            <?php endif; ?>
        </div>

        <!-- KOLOM 2: MANUAL INPUT CHECK-IN KASIR (COL-SPAN 5) -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-700 flex items-center justify-center text-lg">
                    <i class="fa-solid fa-ticket"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-800 text-sm">Gate Masuk Manual (Kasir)</h3>
                    <p class="text-[11px] text-slate-500">Alternatif jika pengendara tidak melalui kios mandiri.</p>
                </div>
            </div>

            <form method="POST" action="" class="space-y-4 text-xs">
                <input type="hidden" name="action_masuk" value="1">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1.5">Nomor Polisi / Plat Kendaraan *</label>
                    <input type="text" name="plat_nomor" required placeholder="Contoh: B 1234 XYZ" style="text-transform: uppercase;"
                        class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl font-mono text-sm font-bold tracking-wider focus:ring-2 focus:ring-blue-600 focus:bg-white outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Jenis Kendaraan</label>
                        <select name="jenis_kendaraan" required class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
                            <option value="motor">Sepeda Motor</option>
                            <option value="mobil">Mobil</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Area Parkir *</label>
                        <select name="id_area" required class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
                            <?php foreach ($areas as $a): 
                                $sisa = max(0, $a['kapasitas'] - $a['terisi']);
                            ?>
                                <option value="<?= $a['id_area'] ?>" <?= $sisa <= 0 ? 'disabled' : '' ?>>
                                    <?= htmlspecialchars($a['nama_area']) ?> (Sisa <?= $sisa ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <button type="submit"
                    class="w-full py-3 bg-blue-700 hover:bg-blue-800 text-white font-bold rounded-xl shadow-md transition flex items-center justify-center gap-2 text-xs">
                    <i class="fa-solid fa-print"></i>
                    <span>Cetak Karcis Masuk (Kasir)</span>
                </button>
            </form>
        </div>

    </div>
</div>

<script>
let html5QrCode = null;
let cameraActive = false;

function toggleCameraScanner() {
    const box = document.getElementById('cameraScannerBox');
    const btnText = document.getElementById('cameraBtnText');
    const toggleBtn = document.getElementById('btnCameraToggle');

    if (!cameraActive) {
        box.classList.remove('hidden');
        btnText.innerText = "Matikan Kamera";
        toggleBtn.classList.replace('text-blue-700', 'text-red-700');
        toggleBtn.classList.replace('bg-blue-50', 'bg-red-50');

        html5QrCode = new Html5Qrcode("reader");
        const config = { fps: 10, qrbox: { width: 220, height: 220 } };

        html5QrCode.start(
            { facingMode: "environment" },
            config,
            (decodedText, decodedResult) => {
                // QR Berhasil terbaca
                console.log("QR Code Terbaca: ", decodedText);
                document.getElementById('inputSearchKey').value = decodedText;
                
                // Matikan kamera dan langsung submit form pencarian
                stopScanner();
                document.getElementById('formCariKeluar').submit();
            },
            (errorMessage) => {
                // Error scanning frame, abaikan
            }
        ).catch(err => {
            alert("Tidak dapat mengakses kamera: " + err);
            stopScanner();
        });

        cameraActive = true;
    } else {
        stopScanner();
    }
}

function stopScanner() {
    if (html5QrCode && cameraActive) {
        html5QrCode.stop().then(() => {
            document.getElementById('cameraScannerBox').classList.add('hidden');
            document.getElementById('cameraBtnText').innerText = "Nyalakan Kamera";
            const toggleBtn = document.getElementById('btnCameraToggle');
            toggleBtn.classList.replace('text-red-700', 'text-blue-700');
            toggleBtn.classList.replace('bg-red-50', 'bg-blue-50');
            cameraActive = false;
        }).catch(err => console.log(err));
    }
}
</script>

<?php renderFooter(); ?>
