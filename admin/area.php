<?php
// C:\laragon\www\aplikasi-parkir\admin\area.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../layout.php';

requireAuth(['admin']);

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id_area = $_POST['id_area'] ?? '';
    $nama_area = trim($_POST['nama_area'] ?? '');
    $kapasitas = intval($_POST['kapasitas'] ?? 0);

    if ($action === 'create') {
        if (empty($nama_area) || $kapasitas <= 0) {
            $err = 'Nama area dan kapasitas minimal 1 wajib diisi!';
        } else {
            $stmt = $pdo->prepare("INSERT INTO " . T_AREA . " (nama_area, kapasitas, terisi) VALUES (?, ?, 0)");
            $stmt->execute([$nama_area, $kapasitas]);
            catatLog($pdo, $_SESSION['user_id'], "Admin menambah area parkir: {$nama_area} (Kapasitas: {$kapasitas})");
            $msg = "Area parkir {$nama_area} berhasil ditambahkan!";
        }
    } elseif ($action === 'update') {
        if (empty($nama_area) || $kapasitas <= 0 || empty($id_area)) {
            $err = 'Data perubahan area parkir tidak valid!';
        } else {
            $stmt = $pdo->prepare("UPDATE " . T_AREA . " SET nama_area = ?, kapasitas = ? WHERE id_area = ?");
            $stmt->execute([$nama_area, $kapasitas, $id_area]);
            catatLog($pdo, $_SESSION['user_id'], "Admin mengupdate area parkir ID #{$id_area} ({$nama_area})");
            $msg = "Area parkir berhasil diperbarui!";
        }
    }
}

if (isset($_GET['hapus'])) {
    $id_hapus = intval($_GET['hapus']);
    try {
        $stmt = $pdo->prepare("DELETE FROM " . T_AREA . " WHERE id_area = ?");
        $stmt->execute([$id_hapus]);
        catatLog($pdo, $_SESSION['user_id'], "Admin menghapus area parkir ID #{$id_hapus}");
        $msg = "Area parkir berhasil dihapus!";
    } catch (Exception $e) {
        $err = "Gagal menghapus area parkir: Masih terkait transaksi parkir!";
    }
}

$areas = $pdo->query("SELECT * FROM " . T_AREA . " ORDER BY id_area ASC")->fetchAll();

renderHeader('Manajemen Area Parkir (CRUD)', 'area');
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <h3 class="text-base font-bold text-slate-800">Master Data Area Parkir</h3>
            <p class="text-xs text-slate-500">Kelola zonasi lokasi parkir, kapasitas daya tampung, dan monitoring keterisian kendaraan.</p>
        </div>
        <button onclick="document.getElementById('modalTambahArea').classList.remove('hidden')"
            class="px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white font-semibold text-xs rounded-xl shadow transition flex items-center gap-2">
            <i class="fa-solid fa-plus"></i> Tambah Area Parkir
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

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <?php foreach ($areas as $a): 
            $persen = ($a['kapasitas'] > 0) ? round(($a['terisi'] / $a['kapasitas']) * 100) : 0;
            $sisa = max(0, $a['kapasitas'] - $a['terisi']);
            $barColor = $persen > 85 ? 'bg-red-500' : ($persen > 60 ? 'bg-amber-500' : 'bg-emerald-500');
        ?>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-600 border border-slate-200">
                            ID Area #<?= $a['id_area'] ?>
                        </span>
                        <div class="flex gap-1">
                            <button onclick="openEditArea(<?= htmlspecialchars(json_encode($a)) ?>)"
                                class="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Edit">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </button>
                            <a href="?hapus=<?= $a['id_area'] ?>" onclick="return confirm('Hapus area parkir ini?')"
                                class="p-1.5 text-red-600 hover:bg-red-50 rounded-lg transition" title="Hapus">
                                <i class="fa-solid fa-trash"></i>
                            </a>
                        </div>
                    </div>
                    <h4 class="font-bold text-slate-800 text-sm mb-1"><?= htmlspecialchars($a['nama_area']) ?></h4>
                    <p class="text-xs text-slate-500 mb-4">Daya tampung maksimal: <strong class="text-slate-700"><?= $a['kapasitas'] ?> Slot</strong></p>

                    <!-- Bar Keterisian -->
                    <div class="space-y-1 mb-4">
                        <div class="flex justify-between text-xs font-semibold text-slate-600">
                            <span>Keterisian: <?= $a['terisi'] ?> / <?= $a['kapasitas'] ?></span>
                            <span><?= $persen ?>%</span>
                        </div>
                        <div class="w-full bg-slate-100 rounded-full h-3 overflow-hidden border border-slate-200">
                            <div class="<?= $barColor ?> h-3 rounded-full transition-all" style="width: <?= min($persen, 100) ?>%"></div>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="text-slate-500">Sisa Slot Kosong:</span>
                    <span class="px-2 py-0.5 rounded font-bold <?= $sisa > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' ?>">
                        <?= $sisa ?> Slot
                    </span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Modal Tambah Area -->
<div id="modalTambahArea" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex justify-between items-center mb-4 pb-3 border-b border-slate-100">
            <h4 class="font-bold text-sm text-slate-800">Tambah Area Parkir Baru</h4>
            <button onclick="document.getElementById('modalTambahArea').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="" class="space-y-4 text-xs">
            <input type="hidden" name="action" value="create">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Area Parkir</label>
                <input type="text" name="nama_area" required placeholder="Contoh: Area A - Parkir Motor Utama"
                    class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Kapasitas Slot Maksimal</label>
                <input type="number" name="kapasitas" required placeholder="Contoh: 50" min="1"
                    class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
            </div>
            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalTambahArea').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white rounded-xl font-semibold shadow">Simpan Area</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Area -->
<div id="modalEditArea" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex justify-between items-center mb-4 pb-3 border-b border-slate-100">
            <h4 class="font-bold text-sm text-slate-800">Edit Area Parkir</h4>
            <button onclick="document.getElementById('modalEditArea').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="" class="space-y-4 text-xs">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id_area" id="edit_id_area">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Area Parkir</label>
                <input type="text" name="nama_area" id="edit_nama_area" required
                    class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Kapasitas Slot Maksimal</label>
                <input type="number" name="kapasitas" id="edit_kapasitas" required min="1"
                    class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
            </div>
            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalEditArea').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white rounded-xl font-semibold shadow">Perbarui Area</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditArea(data) {
    document.getElementById('edit_id_area').value = data.id_area;
    document.getElementById('edit_nama_area').value = data.nama_area;
    document.getElementById('edit_kapasitas').value = data.kapasitas;
    document.getElementById('modalEditArea').classList.remove('hidden');
}
</script>

<?php renderFooter(); ?>
