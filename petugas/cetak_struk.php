<?php
// C:\laragon\www\aplikasi-parkir\petugas\cetak_struk.php
require_once __DIR__ . '/../config.php';

// Izin cetak terbuka untuk publik (kios karcis masuk mandiri dan kasir keluar)
// Tanpa memblokir pengunjung umum yang belum login

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT t.*, k.plat_nomor, k.jenis_kendaraan, tf.tarif_per_jam, a.nama_area, u.nama_lengkap as nama_petugas, uk.nama_lengkap as nama_kasir_keluar 
    FROM " . T_TRANSAKSI . " t 
    JOIN " . T_KENDARAAN . " k ON t.id_kendaraan = k.id_kendaraan 
    JOIN " . T_TARIF . " tf ON t.id_tarif = tf.id_tarif 
    JOIN " . T_AREA . " a ON t.id_area = a.id_area 
    LEFT JOIN " . T_USER . " u ON t.id_user = u.id_user 
    LEFT JOIN " . T_USER . " uk ON t.id_user_keluar = uk.id_user 
    WHERE t.id_parkir = ? LIMIT 1");
$stmt->execute([$id]);
$data = $stmt->fetch();

if (!$data) {
    die("Data transaksi parkir tidak ditemukan!");
}

$isKeluar = ($data['status_kendaraan'] === 'keluar' || $data['status'] === 'keluar');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= $isKeluar ? 'Struk Pembayaran' : 'Karcis Parkir Masuk' ?> - <?= htmlspecialchars($data['kode_karcis']) ?></title>
    <!-- QR Code Generator: CDN Terpercaya + Fallback Cdnjs + Fallback Image -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        if (typeof QRCode === 'undefined') {
            document.write('<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"><\/script>');
        }
    </script>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            background-color: #f1f5f9;
            margin: 0;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .struk-card {
            background: #ffffff;
            width: 320px;
            padding: 20px;
            border: 1px dashed #94a3b8;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            text-align: center;
        }
        .struk-header {
            border-bottom: 1px dashed #475569;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .title {
            font-size: 15px;
            font-weight: bold;
            margin: 0;
            text-transform: uppercase;
        }
        .sub {
            font-size: 10px;
            color: #475569;
            margin: 2px 0 0;
        }
        .plat-box {
            font-size: 20px;
            font-weight: 900;
            background: #0f172a;
            color: #facc15;
            padding: 6px;
            margin: 8px 0;
            border-radius: 4px;
            letter-spacing: 2px;
        }
        .karcis-box {
            margin: 6px 0;
            font-size: 12px;
            font-weight: bold;
            color: #334155;
            letter-spacing: 1px;
        }
        .table-info {
            width: 100%;
            font-size: 11px;
            text-align: left;
            margin-top: 8px;
            border-bottom: 1px dashed #475569;
            padding-bottom: 8px;
        }
        .table-info td {
            padding: 2.5px 0;
        }
        .total-box {
            margin-top: 8px;
            padding: 6px 0;
            font-size: 14px;
            font-weight: bold;
            display: flex;
            justify-content: space-between;
            border-bottom: 1px dashed #475569;
        }
        .footer-note {
            font-size: 9px;
            color: #64748b;
            margin-top: 10px;
            line-height: 1.4;
        }
        .action-btn {
            margin-top: 15px;
            display: flex;
            gap: 10px;
        }
        .btn {
            padding: 6px 14px;
            background: #1d4ed8;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-family: sans-serif;
            font-size: 11px;
            font-weight: bold;
            text-decoration: none;
        }
        .btn-close {
            background: #64748b;
        }
        @media print {
            body { background: transparent; padding: 0; }
            .struk-card { box-shadow: none; border: none; width: 100%; }
            .action-btn { display: none !important; }
        }
    </style>
</head>
<body>

    <div class="struk-card">
        <div class="struk-header">
            <h2 class="title"><?= APP_NAME ?></h2>
            <p class="sub"><?= SCHOOL_NAME ?></p>
            <p class="sub" style="font-weight:bold;"><?= $isKeluar ? 'STRUK PELUNASAN PARKIR' : 'KARCIS PARKIR MASUK' ?></p>
        </div>

        <div class="plat-box">
            <?= htmlspecialchars($data['plat_nomor']) ?>
        </div>

        <div class="karcis-box">
            No. Tiket: <?= htmlspecialchars($data['kode_karcis']) ?>
        </div>

        <table class="table-info">
            <tr>
                <td>Kategori</td>
                <td>: <strong><?= strtoupper($data['jenis_kendaraan']) ?></strong></td>
            </tr>
            <tr>
                <td>Area Parkir</td>
                <td>: <?= htmlspecialchars($data['nama_area']) ?></td>
            </tr>
            <tr>
                <td>Waktu Masuk</td>
                <td>: <?= date('d/m/Y H:i:s', strtotime($data['waktu_masuk'])) ?> WIB</td>
            </tr>
            <?php if ($isKeluar): ?>
                <tr>
                    <td>Waktu Keluar</td>
                    <td>: <?= date('d/m/Y H:i:s', strtotime($data['waktu_keluar'])) ?> WIB</td>
                </tr>
                <tr>
                    <td>Lama Parkir</td>
                    <td>: <?= $data['durasi_jam'] ?> Jam</td>
                </tr>
                <tr>
                    <td>Tarif / Jam</td>
                    <td>: Rp <?= number_format($data['tarif_per_jam'], 0, ',', '.') ?></td>
                </tr>
                <?php if ($data['denda_tiket'] > 0): ?>
                    <tr style="color:#b91c1c;">
                        <td>Denda Tiket Hilang</td>
                        <td>: Rp <?= number_format($data['denda_tiket'], 0, ',', '.') ?></td>
                    </tr>
                <?php endif; ?>
                <tr>
                    <td>Metode Bayar</td>
                    <td>: <strong><?php 
                        $metode = strtoupper($data['metode_pembayaran'] ?? 'TUNAI');
                        if ($metode === 'KARTU_EMONEY') echo 'MANDIRI E-MONEY';
                        elseif ($metode === 'FLAZZ') echo 'BCA FLAZZ';
                        elseif ($metode === 'QRIS') echo 'QRIS NASIONAL';
                        else echo htmlspecialchars($metode);
                    ?></strong></td>
                </tr>
                <?php if ($data['metode_pembayaran'] === 'TUNAI' && $data['uang_diterima'] > 0): ?>
                    <tr>
                        <td>Uang Diterima</td>
                        <td>: Rp <?= number_format($data['uang_diterima'], 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <td>Kembalian Kasir</td>
                        <td>: Rp <?= number_format($data['uang_kembalian'], 0, ',', '.') ?></td>
                    </tr>
                <?php endif; ?>
            <?php else: ?>
                <tr>
                    <td>Tarif Dasar</td>
                    <td>: Rp <?= number_format($data['tarif_per_jam'], 0, ',', '.') ?> / Jam</td>
                </tr>
            <?php endif; ?>
            <tr>
                <td>Petugas Kasir</td>
                <td>: <?= htmlspecialchars($isKeluar ? ($data['nama_kasir_keluar'] ?? 'Loket Keluar') : ($data['nama_petugas'] ?? 'Gate In')) ?></td>
            </tr>
        </table>

        <?php if ($isKeluar): ?>
            <div class="total-box">
                <span>TOTAL BAYAR:</span>
                <span>Rp <?= number_format($data['biaya_total'], 0, ',', '.') ?></span>
            </div>
            <p class="sub" style="margin-top: 6px; font-weight: bold; color: #15803d;">*** LUNAS / TERBAYAR RESMI ***</p>
        <?php else: 
            $urlBayarMandiri = BASE_URL . '/bayar.php?tiket=' . urlencode($data['kode_karcis']);
        ?>
            <!-- Render QR Code Client-Side dengan Double Fallback -->
            <div style="margin: 10px auto; text-align: center;">
                <div id="qrcodeStruk" style="display:inline-block; padding: 4px; background:#fff; border:1px solid #cbd5e1; border-radius:4px; min-width: 120px; min-height: 120px;">
                    <img id="qrFallbackImg" src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&margin=0&data=<?= urlencode($urlBayarMandiri) ?>" 
                         alt="QR Code" style="width: 120px; height: 120px; display: block;" 
                         onerror="this.src='https://quickchart.io/qr?text=<?= urlencode($urlBayarMandiri) ?>&size=120';" />
                </div>
                <div style="font-size: 10px; color: #1e40af; margin-top: 4px; font-weight: bold;">
                    📱 SCAN DENGAN KAMERA HP UNTUK BAYAR
                </div>
                <div style="font-size: 8px; color: #64748b; margin-top: 1px;">
                    Atau scan barcode di kasir gerbang keluar
                </div>
            </div>
            <script>
                document.addEventListener("DOMContentLoaded", function() {
                    var payUrl = "<?= $urlBayarMandiri ?>";
                    if (typeof QRCode !== 'undefined') {
                        var container = document.getElementById("qrcodeStruk");
                        container.innerHTML = ""; // Bersihkan fallback image
                        new QRCode(container, {
                            text: payUrl,
                            width: 120,
                            height: 120,
                            correctLevel: QRCode.CorrectLevel.M
                        });
                    }

                    // Auto-Polling: Cek jika pengunjung membayar lewat HP, halaman struk otomatis refresh jadi Struk Lunas!
                    var checkTimer = setInterval(function() {
                        fetch("<?= BASE_URL ?>/api/cek_status.php?id=<?= $data['id_parkir'] ?>")
                            .then(function(res) { return res.json(); })
                            .then(function(resData) {
                                if (resData.success && resData.is_lunas) {
                                    clearInterval(checkTimer);
                                    window.location.reload();
                                }
                            })
                            .catch(function(err) {});
                    }, 2500);
                });
            </script>
            <p class="sub" style="margin-top: 4px; font-weight: bold; color: #1d4ed8;">* SIMPAN TIKET INI JANGAN HILANG *</p>
        <?php endif; ?>

        <div class="footer-note">
            Barang berharga harap dibawa.<br>
            Kehilangan tiket dikenakan denda sesuai ketentuan.<br>
            <em>Terima Kasih Atas Kunjungan Anda</em>
        </div>
    </div>

    <div class="action-btn">
        <button onclick="window.print()" class="btn">🖨️ Cetak Struk</button>
        <button onclick="window.close()" class="btn btn-close">Tutup</button>
    </div>

</body>
</html>
