<?php
// C:\laragon\www\aplikasi-parkir\admin\log.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../layout.php';

requireAuth(['admin']);

$search = trim($_GET['q'] ?? '');
if ($search) {
    $stmt = $pdo->prepare("SELECT l.*, u.nama_lengkap, u.username, u.role FROM " . T_LOG . " l LEFT JOIN " . T_USER . " u ON l.id_user = u.id_user WHERE l.aktivitas LIKE ? OR u.nama_lengkap LIKE ? OR u.username LIKE ? ORDER BY l.id_log DESC LIMIT 200");
    $stmt->execute(["%$search%", "%$search%", "%$search%"]);
    $logs = $stmt->fetchAll();
} else {
    $logs = $pdo->query("SELECT l.*, u.nama_lengkap, u.username, u.role FROM " . T_LOG . " l LEFT JOIN " . T_USER . " u ON l.id_user = u.id_user ORDER BY l.id_log DESC LIMIT 200")->fetchAll();
}

renderHeader('Akses Log Aktivitas Sistem (Audit Trail)', 'log');
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <h3 class="text-base font-bold text-slate-800">Catatan Riwayat & Log Aktivitas Pengguna</h3>
            <p class="text-xs text-slate-500">Merekam jejak audit keamanan seluruh aktivitas sistem (login, transaksi karcis parkir, modifikasi master data).</p>
        </div>
        <form method="GET" action="" class="flex gap-2 w-full sm:w-auto">
            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari aktivitas atau nama..."
                class="px-3.5 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs focus:ring-2 focus:ring-blue-600 outline-none w-full sm:w-64">
            <button type="submit" class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-xl transition">
                Cari
            </button>
            <?php if ($search): ?>
                <a href="log.php" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl flex items-center">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Tabel Log -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase tracking-wider font-semibold">
                        <th class="p-4 w-12 text-center">ID Log</th>
                        <th class="p-4 w-44">Waktu Kejadian</th>
                        <th class="p-4 w-48">Pengguna</th>
                        <th class="p-4">Deskripsi Aktivitas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="4" class="p-6 text-center text-slate-400">Tidak ada riwayat log yang sesuai.</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $l): ?>
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="p-4 text-center font-mono font-bold text-slate-400">#<?= $l['id_log'] ?></td>
                                <td class="p-4 text-slate-500 whitespace-nowrap">
                                    <i class="fa-regular fa-clock mr-1 text-slate-400"></i>
                                    <?= date('d/m/Y H:i:s', strtotime($l['waktu_aktivitas'])) ?>
                                </td>
                                <td class="p-4">
                                    <p class="font-semibold text-slate-800"><?= htmlspecialchars($l['nama_lengkap'] ?? 'System') ?></p>
                                    <span class="text-[10px] text-slate-500 capitalize"><?= htmlspecialchars($l['role'] ?? '-') ?></span>
                                </td>
                                <td class="p-4 align-top">
                                    <div class="block w-full text-slate-700 font-medium bg-slate-50 px-3.5 py-2 rounded-lg border border-slate-200 leading-relaxed break-words">
                                        <?= htmlspecialchars($l['aktivitas']) ?>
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

<?php renderFooter(); ?>
