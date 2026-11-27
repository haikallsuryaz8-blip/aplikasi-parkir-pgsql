<?php
// C:\laragon\www\aplikasi-parkir\admin\tarif.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../layout.php';

requireAuth(['admin']);

$msg = '';
$err = '';

// Handle Tambah / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id_tarif = $_POST['id_tarif'] ?? '';
    $jenis_kendaraan = trim($_POST['jenis_kendaraan'] ?? '');
    $tarif_per_jam = floatval($_POST['tarif_per_jam'] ?? 0);

    if ($action === 'create') {
        if ($tarif_per_jam <= 0 || empty($jenis_kendaraan)) {
            $err = 'Jenis kendaraan dan tarif per jam valid wajib diisi!';
        } else {
            $stmt = $pdo->prepare("INSERT INTO " . T_TARIF . " (jenis_kendaraan, tarif_per_jam) VALUES (?, ?)");
            $stmt->execute([$jenis_kendaraan, $tarif_per_jam]);
            catatLog($pdo, $_SESSION['user_id'], "Admin menambah tarif baru: {$jenis_kendaraan} (Rp {$tarif_per_jam}/jam)");
            $msg = "Tarif untuk jenis kendaraan {$jenis_kendaraan} berhasil ditambahkan!";
        }
    } elseif ($action === 'update') {
        if ($tarif_per_jam <= 0 || empty($jenis_kendaraan) || empty($id_tarif)) {
            $err = 'Data perubahan tidak valid!';
        } else {
            $stmt = $pdo->prepare("UPDATE " . T_TARIF . " SET jenis_kendaraan = ?, tarif_per_jam = ? WHERE id_tarif = ?");
            $stmt->execute([$jenis_kendaraan, $tarif_per_jam, $id_tarif]);
            catatLog($pdo, $_SESSION['user_id'], "Admin mengubah tarif ID #{$id_tarif} menjadi Rp {$tarif_per_jam}/jam");
            $msg = "Tarif ID #{$id_tarif} berhasil diperbarui!";
        }
    }
}

// Handle Hapus
if (isset($_GET['hapus'])) {
    $id_hapus = intval($_GET['hapus']);
    try {
        $stmt = $pdo->prepare("DELETE FROM " . T_TARIF . " WHERE id_tarif = ?");
        $stmt->execute([$id_hapus]);
        catatLog($pdo, $_SESSION['user_id'], "Admin menghapus tarif ID #{$id_hapus}");
        $msg = "Tarif berhasil dihapus!";
    } catch (Exception $e) {
        $err = "Gagal menghapus tarif: Masih digunakan oleh riwayat transaksi!";
    }
}

$tarifs = $pdo->query("SELECT * FROM " . T_TARIF . " ORDER BY id_tarif ASC")->fetchAll();

renderHeader('Manajemen Tarif Parkir (CRUD)', 'tarif');
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <h3 class="text-base font-bold text-slate-800">Master Data Tarif Parkir</h3>
            <p class="text-xs text-slate-500">Atur besaran tarif per jam berdasarkan jenis kendaraan (Motor, Mobil, Truk/Lainnya).</p>
        </div>
        <button onclick="document.getElementById('modalTambah').classList.remove('hidden')"
            class="px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white font-semibold text-xs rounded-xl shadow transition flex items-center gap-2">
            <i class="fa-solid fa-plus"></i> Tambah Tarif Baru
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

    <!-- Tabel Data Tarif -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase tracking-wider font-semibold">
                        <th class="p-4 w-12 text-center">ID</th>
                        <th class="p-4">Jenis Kendaraan</th>
                        <th class="p-4">Tarif Per Jam</th>
                        <th class="p-4 w-28 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($tarifs)): ?>
                        <tr><td colspan="4" class="p-6 text-center text-slate-400">Belum ada master tarif.</td></tr>
                    <?php else: ?>
                        <?php foreach ($tarifs as $t): ?>
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="p-4 text-center font-bold text-slate-400">#<?= $t['id_tarif'] ?></td>
                                <td class="p-4 font-semibold text-slate-800 capitalize flex items-center gap-2">
                                    <?php if ($t['jenis_kendaraan'] === 'motor'): ?>
                                        <i class="fa-solid fa-motorcycle text-blue-600 text-sm"></i>
                                    <?php elseif ($t['jenis_kendaraan'] === 'mobil'): ?>
                                        <i class="fa-solid fa-car text-indigo-600 text-sm"></i>
                                    <?php else: ?>
                                        <i class="fa-solid fa-truck text-purple-600 text-sm"></i>
                                    <?php endif; ?>
                                    <span><?= htmlspecialchars($t['jenis_kendaraan']) ?></span>
                                </td>
                                <td class="p-4 font-bold text-emerald-700">
                                    Rp <?= number_format($t['tarif_per_jam'], 0, ',', '.') ?> / jam
                                </td>
                                <td class="p-4 text-center">
                                    <div class="inline-flex gap-1.5">
                                        <button onclick="openEditModal(<?= htmlspecialchars(json_encode($t)) ?>)"
                                            class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Edit">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        <a href="?hapus=<?= $t['id_tarif'] ?>" onclick="return confirm('Hapus tarif ini?')"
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

<!-- Modal Tambah -->
<div id="modalTambah" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex justify-between items-center mb-4 pb-3 border-b border-slate-100">
            <h4 class="font-bold text-sm text-slate-800">Tambah Tarif Parkir Baru</h4>
            <button onclick="document.getElementById('modalTambah').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="" class="space-y-4 text-xs">
            <input type="hidden" name="action" value="create">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Jenis Kendaraan</label>
                <select name="jenis_kendaraan" required class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
                    <option value="motor">Sepeda Motor</option>
                    <option value="mobil">Mobil</option>
                    <option value="lainnya">Lainnya / Bus / Truk</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tarif Per Jam (Rp)</label>
                <input type="number" name="tarif_per_jam" required placeholder="Contoh: 3000" min="500" step="500"
                    class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
            </div>
            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalTambah').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white rounded-xl font-semibold shadow">Simpan Tarif</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div id="modalEdit" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex justify-between items-center mb-4 pb-3 border-b border-slate-100">
            <h4 class="font-bold text-sm text-slate-800">Edit Tarif Parkir</h4>
            <button onclick="document.getElementById('modalEdit').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="" class="space-y-4 text-xs">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id_tarif" id="edit_id_tarif">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Jenis Kendaraan</label>
                <select name="jenis_kendaraan" id="edit_jenis_kendaraan" required class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
                    <option value="motor">Sepeda Motor</option>
                    <option value="mobil">Mobil</option>
                    <option value="lainnya">Lainnya / Bus / Truk</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tarif Per Jam (Rp)</label>
                <input type="number" name="tarif_per_jam" id="edit_tarif_per_jam" required min="500" step="500"
                    class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
            </div>
            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalEdit').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white rounded-xl font-semibold shadow">Perbarui Tarif</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(data) {
    document.getElementById('edit_id_tarif').value = data.id_tarif;
    document.getElementById('edit_jenis_kendaraan').value = data.jenis_kendaraan;
    document.getElementById('edit_tarif_per_jam').value = data.tarif_per_jam;
    document.getElementById('modalEdit').classList.remove('hidden');
}
</script>

<?php renderFooter(); ?>
