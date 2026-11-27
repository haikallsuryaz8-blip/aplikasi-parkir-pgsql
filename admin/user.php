<?php
// C:\laragon\www\aplikasi-parkir\admin\user.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../layout.php';

requireAuth(['admin']);

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id_user = $_POST['id_user'] ?? '';
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $username = strtolower(trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'petugas';
    $status_aktif = isset($_POST['status_aktif']) ? 1 : 0;

    if ($action === 'create') {
        if (empty($nama_lengkap) || empty($username) || empty($password)) {
            $err = 'Semua kolom wajib diisi lengkap!';
        } else {
            // Cek duplikat username
            $check = $pdo->prepare("SELECT id_user FROM " . T_USER . " WHERE username = ?");
            $check->execute([$username]);
            if ($check->fetch()) {
                $err = "Username '{$username}' sudah digunakan!";
            } else {
                $hashed = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO " . T_USER . " (nama_lengkap, username, password, role, status_aktif) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$nama_lengkap, $username, $hashed, $role, $status_aktif]);
                catatLog($pdo, $_SESSION['user_id'], "Admin membuat user baru: {$username} ({$role})");
                $msg = "User {$username} berhasil ditambahkan!";
            }
        }
    } elseif ($action === 'update') {
        if (empty($nama_lengkap) || empty($username) || empty($id_user)) {
            $err = 'Data perubahan user tidak valid!';
        } else {
            // Update password jika diisi
            if (!empty($password)) {
                $hashed = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE " . T_USER . " SET nama_lengkap = ?, username = ?, password = ?, role = ?, status_aktif = ? WHERE id_user = ?");
                $stmt->execute([$nama_lengkap, $username, $hashed, $role, $status_aktif, $id_user]);
            } else {
                $stmt = $pdo->prepare("UPDATE " . T_USER . " SET nama_lengkap = ?, username = ?, role = ?, status_aktif = ? WHERE id_user = ?");
                $stmt->execute([$nama_lengkap, $username, $role, $status_aktif, $id_user]);
            }
            catatLog($pdo, $_SESSION['user_id'], "Admin mengupdate data user ID #{$id_user} ({$username})");
            $msg = "Data user berhasil diperbarui!";
        }
    }
}

if (isset($_GET['hapus'])) {
    $id_hapus = intval($_GET['hapus']);
    if ($id_hapus == $_SESSION['user_id']) {
        $err = "Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif!";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM " . T_USER . " WHERE id_user = ?");
            $stmt->execute([$id_hapus]);
            catatLog($pdo, $_SESSION['user_id'], "Admin menghapus user ID #{$id_hapus}");
            $msg = "Akun user berhasil dihapus!";
        } catch (Exception $e) {
            $err = "Gagal menghapus user: Masih terikat riwayat transaksi atau log!";
        }
    }
}

$users = $pdo->query("SELECT * FROM " . T_USER . " ORDER BY id_user ASC")->fetchAll();

renderHeader('Manajemen Pengguna (CRUD User)', 'user');
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <h3 class="text-base font-bold text-slate-800">Master Data User & Hak Akses</h3>
            <p class="text-xs text-slate-500">Kelola akun pengguna dengan 3 tingkatan hak akses: Administrator, Petugas Kasir, dan Owner/Pengawas.</p>
        </div>
        <button onclick="document.getElementById('modalTambahUser').classList.remove('hidden')"
            class="px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white font-semibold text-xs rounded-xl shadow transition flex items-center gap-2">
            <i class="fa-solid fa-user-plus"></i> Tambah User Baru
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

    <!-- Tabel Data User -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase tracking-wider font-semibold">
                        <th class="p-4 w-12 text-center">ID</th>
                        <th class="p-4">Nama Lengkap</th>
                        <th class="p-4">Username</th>
                        <th class="p-4">Role Akses</th>
                        <th class="p-4 text-center">Status</th>
                        <th class="p-4 w-28 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($users as $u): ?>
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="p-4 text-center font-bold text-slate-400">#<?= $u['id_user'] ?></td>
                            <td class="p-4 font-bold text-slate-800"><?= htmlspecialchars($u['nama_lengkap']) ?></td>
                            <td class="p-4 text-slate-600 font-mono"><?= htmlspecialchars($u['username']) ?></td>
                            <td class="p-4">
                                <span class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider
                                    <?= $u['role'] === 'admin' ? 'bg-blue-100 text-blue-800 border border-blue-200' : ($u['role'] === 'petugas' ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-purple-100 text-purple-800 border border-purple-200') ?>">
                                    <?= strtoupper($u['role']) ?>
                                </span>
                            </td>
                            <td class="p-4 text-center">
                                <?php if ($u['status_aktif']): ?>
                                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600">
                                        <i class="fa-solid fa-circle text-[8px]"></i> Aktif
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-red-500">
                                        <i class="fa-solid fa-circle text-[8px]"></i> Nonaktif
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="p-4 text-center">
                                <div class="inline-flex gap-1.5">
                                    <button onclick="openEditUser(<?= htmlspecialchars(json_encode($u)) ?>)"
                                        class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Edit">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <?php if ($u['id_user'] != $_SESSION['user_id']): ?>
                                        <a href="?hapus=<?= $u['id_user'] ?>" onclick="return confirm('Hapus user ini?')"
                                            class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition" title="Hapus">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah User -->
<div id="modalTambahUser" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex justify-between items-center mb-4 pb-3 border-b border-slate-100">
            <h4 class="font-bold text-sm text-slate-800">Tambah Akun Pengguna Baru</h4>
            <button onclick="document.getElementById('modalTambahUser').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="" class="space-y-4 text-xs">
            <input type="hidden" name="action" value="create">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" required placeholder="Contoh: Administrator Parkir"
                    class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Username Login</label>
                <input type="text" name="username" required placeholder="Contoh: adminparkir"
                    class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none font-mono">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Password</label>
                <input type="password" name="password" required placeholder="Minimal 6 karakter"
                    class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Role / Hak Akses</label>
                <select name="role" required class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
                    <option value="petugas">Petugas (Kasir Transaksi & Struk)</option>
                    <option value="admin">Administrator (Full CRUD & Log)</option>
                    <option value="owner">Owner (Pengawas & Rekap Laporan)</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <input type="checkbox" name="status_aktif" id="status_aktif" checked class="w-4 h-4 text-blue-600 rounded">
                <label for="status_aktif" class="font-medium text-slate-700">Aktifkan akun pengguna ini</label>
            </div>
            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalTambahUser').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white rounded-xl font-semibold shadow">Simpan User</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit User -->
<div id="modalEditUser" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
        <div class="flex justify-between items-center mb-4 pb-3 border-b border-slate-100">
            <h4 class="font-bold text-sm text-slate-800">Edit Data Pengguna</h4>
            <button onclick="document.getElementById('modalEditUser').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="" class="space-y-4 text-xs">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id_user" id="edit_id_user">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" id="edit_nama_lengkap" required
                    class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Username Login</label>
                <input type="text" name="username" id="edit_username" required
                    class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none font-mono">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Password Baru (Kosongkan jika tidak diubah)</label>
                <input type="password" name="password" placeholder="Biarkan kosong jika tetap"
                    class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Role / Hak Akses</label>
                <select name="role" id="edit_role" required class="w-full p-2.5 bg-slate-50 border border-slate-300 rounded-xl focus:ring-2 focus:ring-blue-600 outline-none">
                    <option value="petugas">Petugas (Kasir Transaksi & Struk)</option>
                    <option value="admin">Administrator (Full CRUD & Log)</option>
                    <option value="owner">Owner (Pengawas & Rekap Laporan)</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <input type="checkbox" name="status_aktif" id="edit_status_aktif" class="w-4 h-4 text-blue-600 rounded">
                <label for="edit_status_aktif" class="font-medium text-slate-700">Akun Aktif</label>
            </div>
            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalEditUser').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white rounded-xl font-semibold shadow">Perbarui User</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditUser(data) {
    document.getElementById('edit_id_user').value = data.id_user;
    document.getElementById('edit_nama_lengkap').value = data.nama_lengkap;
    document.getElementById('edit_username').value = data.username;
    document.getElementById('edit_role').value = data.role;
    document.getElementById('edit_status_aktif').checked = (data.status_aktif == 1);
    document.getElementById('modalEditUser').classList.remove('hidden');
}
</script>

<?php renderFooter(); ?>
