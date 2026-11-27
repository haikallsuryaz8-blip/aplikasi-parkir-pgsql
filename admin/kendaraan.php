<?php
// C:\laragon\www\aplikasi-parkir\admin\kendaraan.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../layout.php';

requireAuth(['admin']);

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id_kendaraan = $_POST['id_kendaraan'] ?? '';
    $raw_plat = trim($_POST['plat_nomor'] ?? '');
    $jenis_kendaraan = trim($_POST['jenis_kendaraan'] ?? '');
    $warna = trim($_POST['warna'] ?? '');
    $pemilik = trim($_POST['pemilik'] ?? '');

    $valPlat = validasiPlatNomor($raw_plat);

    if ($action === 'create') {
        if (!$valPlat['valid']) {
            $err = $valPlat['pesan'];
        } elseif (empty($jenis_kendaraan)) {
            $err = 'Jenis kendaraan wajib dipilih!';
        } else {
            $plat_nomor = $valPlat['plat'];
            $stmt = $pdo->prepare("INSERT INTO " . T_KENDARAAN . " (plat_nomor, jenis_kendaraan, warna, pemilik, id_user) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$plat_nomor, $jenis_kendaraan, $warna, $pemilik, $_SESSION['user_id']]);
            catatLog($pdo, $_SESSION['user_id'], "Admin mendaftarkan kendaraan plat {$plat_nomor} ({$jenis_kendaraan})");
            $msg = "Kendaraan plat {$plat_nomor} berhasil didaftarkan!";
        }
    } elseif ($action === 'update') {
        if (!$valPlat['valid']) {
            $err = $valPlat['pesan'];
        } elseif (empty($jenis_kendaraan) || empty($id_kendaraan)) {
            $err = 'Data perubahan kendaraan tidak valid!';
        } else {
            $plat_nomor = $valPlat['plat'];
            $stmt = $pdo->prepare("UPDATE " . T_KENDARAAN . " SET plat_nomor = ?, jenis_kendaraan = ?, warna = ?, pemilik = ? WHERE id_kendaraan = ?");
            $stmt->execute([$plat_nomor, $jenis_kendaraan, $warna, $pemilik, $id_kendaraan]);
            catatLog($pdo, $_SESSION['user_id'], "Admin mengupdate data kendaraan ID #{$id_kendaraan} ({$plat_nomor})");
            $msg = "Data kendaraan berhasil diperbarui!";
        }
    }
}

if (isset($_GET['hapus'])) {
    $id_hapus = intval($_GET['hapus']);
    try {
        // Cek apakah kendaraan masih terkait transaksi aktif atau riwayat
        $cekTrx = $pdo->prepare("SELECT COUNT(*) FROM " . T_TRANSAKSI . " WHERE id_kendaraan = ?");
        $cekTrx->execute([$id_hapus]);
        if ($cekTrx->fetchColumn() > 0) {
            $err = "Gagal menghapus: Kendaraan ini memiliki data transaksi parkir! Tidak boleh dihapus agar laporan omzet tetap valid.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM " . T_KENDARAAN . " WHERE id_kendaraan = ?");
            $stmt->execute([$id_hapus]);
            catatLog($pdo, $_SESSION['user_id'], "Admin menghapus kendaraan ID #{$id_hapus}");
            $msg = "Data kendaraan berhasil dihapus!";
        }
    } catch (Exception $e) {
        $err = "Gagal menghapus kendaraan: Terkait riwayat transaksi parkir!";
    }
}

// Search & Filter
$search = trim($_GET['q'] ?? '');
if ($search) {
    $stmt = $pdo->prepare("SELECT k.*, u.nama_lengkap as pembuat FROM " . T_KENDARAAN . " k LEFT JOIN " . T_USER . " u ON k.id_user = u.id_user WHERE k.plat_nomor LIKE ? OR k.pemilik LIKE ? ORDER BY k.id_kendaraan DESC");
    $stmt->execute(["%$search%", "%$search%"]);
    $kendaraans = $stmt->fetchAll();
} else {
    $kendaraans = $pdo->query("SELECT k.*, u.nama_lengkap as pembuat FROM " . T_KENDARAAN . " k LEFT JOIN " . T_USER . " u ON k.id_user = u.id_user ORDER BY k.id_kendaraan DESC LIMIT 100")->fetchAll();
}

renderHeader('Manajemen Kendaraan (CRUD)', 'kendaraan');
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <h3 class="text-base font-bold text-slate-800">Master Data Kendaraan Terdaftar</h3>
            <p class="text-xs text-slate-500">Kelola database nomor polisi/plat kendaraan, jenis, warna, serta identitas pemilik.</p>
        </div>
        <button onclick="document.getElementById('modalTambahKendaraan').classList.remove('hidden')"
            class="px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white font-semibold text-xs rounded-xl shadow transition flex items-center gap-2">
            <i class="fa-solid fa-plus"></i> Tambah Kendaraan
        </button>
    </div>

    <?php if ($msg): ?>
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
            <span><?= htmlspecialchars($msg) ?></span>
        </div>
    <?php endif; ?>
    <?php if ($err): ?>
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation text-red-600 text-sm"></i>
            <span><?= htmlspecialchars($err) ?></span>
        </div>
    <?php endif; ?>

    <!-- Search Bar -->
    <div class="flex gap-2">
        <form method="GET" action="" class="flex-1 flex gap-2">
            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </span>
                <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nomor plat (contoh: B 1234 XYZ) atau nama pemilik..."
                    class="w-full pl-9 pr-4 py-2 bg-white border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-600 outline-none">
            </div>
            <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-xl transition">
                Cari
            </button>
            <?php if ($search): ?>
                <a href="kendaraan.php" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl flex items-center">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Tabel Data Kendaraan -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase tracking-wider font-semibold">
                        <th class="p-4 w-12 text-center">No</th>
                        <th class="p-4">Plat Nomor Polisi</th>
                        <th class="p-4">Jenis Kendaraan</th>
                        <th class="p-4">Warna</th>
                        <th class="p-4">Nama Pemilik</th>
                        <th class="p-4 w-28 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($kendaraans)): ?>
                        <tr><td colspan="6" class="p-6 text-center text-slate-400">Belum ada data kendaraan yang cocok.</td></tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($kendaraans as $k): ?>
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="p-4 text-center font-semibold text-slate-400"><?= $no++ ?></td>
                                <td class="p-4">
                                    <span class="inline-block px-3 py-1 font-mono font-bold bg-slate-900 text-amber-400 rounded-lg border border-slate-700 tracking-wider">
                                        <?= htmlspecialchars($k['plat_nomor']) ?>
                                    </span>
                                </td>
                                <td class="p-4 font-semibold text-slate-800 capitalize flex items-center gap-2">
                                    <?php if ($k['jenis_kendaraan'] === 'motor'): ?>
                                        <i class="fa-solid fa-motorcycle text-blue-600"></i>
                                    <?php elseif ($k['jenis_kendaraan'] === 'mobil'): ?>
                                        <i class="fa-solid fa-car text-indigo-600"></i>
                                    <?php else: ?>
                                        <i class="fa-solid fa-truck text-purple-600"></i>
                                    <?php endif; ?>
                                    <span><?= htmlspecialchars($k['jenis_kendaraan']) ?></span>
                                </td>
                                <td class="p-4 text-slate-600"><?= htmlspecialchars($k['warna'] ?: '-') ?></td>
                                <td class="p-4 font-medium text-slate-700"><?= htmlspecialchars($k['pemilik'] ?: 'Umum / Tamu') ?></td>
                                <td class="p-4 text-center">
                                    <div class="inline-flex gap-1.5">
                                        <button onclick="openEditKendaraan(<?= htmlspecialchars(json_encode($k)) ?>)"
                                            class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Edit">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        <a href="?hapus=<?= $k['id_kendaraan'] ?>" onclick="return confirm('Hapus data kendaraan ini?')"
                                            class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition" title="Hapus">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Kendaraan -->
<div id="modalTambahKendaraan" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex justify-between items-center mb-4 pb-3 border-b border-slate-100">
            <h4 class="font-bold text-sm text-slate-800">Tambah Kendaraan Baru</h4>
            <button onclick="document.getElementById('modalTambahKendaraan').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="" class="space-y-4 text-xs">
            <input type="hidden" name="action" value="create">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Plat Nomor Polisi</label>
                <input type="text" name="plat_nomor" required placeholder="Contoh: B 1234 JKT" style="text-transform: uppercase;"
                    class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none font-mono font-bold">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Jenis Kendaraan</label>
                <select name="jenis_kendaraan" required class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
                    <option value="motor">Sepeda Motor</option>
                    <option value="mobil">Mobil</option>
                    <option value="lainnya">Lainnya / Truk</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Warna Kendaraan</label>
                <input type="text" name="warna" placeholder="Contoh: Hitam Metalik"
                    class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Pemilik (Opsional)</label>
                <input type="text" name="pemilik" placeholder="Nama Guru / Siswa / Tamu"
                    class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
            </div>
            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalTambahKendaraan').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white rounded-xl font-semibold shadow">Simpan Kendaraan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Kendaraan -->
<div id="modalEditKendaraan" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex justify-between items-center mb-4 pb-3 border-b border-slate-100">
            <h4 class="font-bold text-sm text-slate-800">Edit Data Kendaraan</h4>
            <button onclick="document.getElementById('modalEditKendaraan').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="" class="space-y-4 text-xs">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id_kendaraan" id="edit_id_kendaraan">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Plat Nomor Polisi</label>
                <input type="text" name="plat_nomor" id="edit_plat_nomor" required style="text-transform: uppercase;"
                    class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none font-mono font-bold">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Jenis Kendaraan</label>
                <select name="jenis_kendaraan" id="edit_jenis_kendaraan" required class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
                    <option value="motor">Sepeda Motor</option>
                    <option value="mobil">Mobil</option>
                    <option value="lainnya">Lainnya / Truk</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Warna Kendaraan</label>
                <input type="text" name="warna" id="edit_warna"
                    class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Pemilik</label>
                <input type="text" name="pemilik" id="edit_pemilik"
                    class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
            </div>
            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalEditKendaraan').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white rounded-xl font-semibold shadow">Perbarui Data</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditKendaraan(data) {
    document.getElementById('edit_id_kendaraan').value = data.id_kendaraan;
    document.getElementById('edit_plat_nomor').value = data.plat_nomor;
    document.getElementById('edit_jenis_kendaraan').value = data.jenis_kendaraan;
    document.getElementById('edit_warna').value = data.warna;
    document.getElementById('edit_pemilik').value = data.pemilik;
    document.getElementById('modalEditKendaraan').classList.remove('hidden');
}
</script>

<?php renderFooter(); ?>
