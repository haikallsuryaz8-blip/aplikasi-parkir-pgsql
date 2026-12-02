<?php
// C:\laragon\www\aplikasi-parkir\auth\login.php
require_once __DIR__ . '/../config.php';

// Jika sudah login, redirect langsung ke dashboard masing-masing (Clean URL)
if (!empty($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: " . BASE_URL . "/admin");
    } elseif ($_SESSION['role'] === 'petugas') {
        header("Location: " . BASE_URL . "/petugas");
    } elseif ($_SESSION['role'] === 'owner') {
        header("Location: " . BASE_URL . "/owner");
    }
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi!';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM " . T_USER . " WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status_aktif'] != 1) {
                $error = 'Akun Anda dinonaktifkan oleh Administrator!';
            } else {
                $_SESSION['user_id'] = $user['id_user'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                // Catat log
                catatLog($pdo, $user['id_user'], "User {$user['username']} ({$user['role']}) berhasil login");

                // Redirect sesuai role (Clean URL tanpa /index.php)
                if ($user['role'] === 'admin') {
                    header("Location: " . BASE_URL . "/admin");
                } elseif ($user['role'] === 'petugas') {
                    header("Location: " . BASE_URL . "/petugas");
                } elseif ($user['role'] === 'owner') {
                    header("Location: " . BASE_URL . "/owner");
                }
                exit;
            }
        } else {
            $error = 'Kombinasi username atau password salah!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= APP_NAME ?></title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-900 via-slate-800 to-blue-950 min-h-screen flex items-center justify-center p-4 sm:p-6 text-slate-800 antialiased relative overflow-hidden">

    <!-- Decorative Glow Circles -->
    <div class="absolute -top-32 -left-32 w-96 h-96 bg-blue-500/20 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-indigo-500/20 rounded-full blur-3xl pointer-events-none"></div>

    <div class="w-full max-w-md relative z-10">
        <div class="bg-white/95 backdrop-blur-xl rounded-3xl shadow-2xl shadow-black/40 border border-white/20 p-7 sm:p-9 transition-all">
            <!-- School Header & Identity -->
            <div class="text-center mb-6">
                <img src="<?= BASE_URL ?>/public/images/logo-jp1.png" alt="Logo SMK Jakarta Pusat 1" class="w-16 h-16 object-contain mx-auto mb-3 drop-shadow-sm">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900"><?= APP_NAME ?></h1>
                <p class="text-xs font-semibold text-blue-600 uppercase tracking-wider mt-1">
                    <?= SCHOOL_NAME ?>
                </p>
                <div class="inline-flex items-center space-x-1.5 mt-2.5 px-3 py-1 rounded-full bg-slate-100 border border-slate-200 text-[11px] font-medium text-slate-600">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Tahun Ajaran 2026</span>
                </div>
            </div>

            <?php if (!empty($error)): ?>
                <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-center gap-2.5">
                    <i class="fa-solid fa-circle-exclamation text-rose-500 text-sm flex-shrink-0"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form id="formLogin" method="POST" action="<?= BASE_URL ?>/auth/login" class="space-y-4">
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Masuk Sebagai</label>
                    <div class="grid grid-cols-3 gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200">
                        <label class="cursor-pointer text-center">
                            <input type="radio" name="login_role" value="admin" class="sr-only peer" checked onchange="document.getElementById('username').placeholder='Username Admin (misal: admin)'">
                            <div class="py-2 px-2 rounded-lg text-xs font-medium text-slate-600 peer-checked:bg-white peer-checked:text-blue-700 peer-checked:font-semibold peer-checked:shadow-sm transition-all flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-user-shield text-xs"></i>
                                <span>Admin</span>
                            </div>
                        </label>
                        <label class="cursor-pointer text-center">
                            <input type="radio" name="login_role" value="petugas" class="sr-only peer" onchange="document.getElementById('username').placeholder='Username Petugas (misal: petugas)'">
                            <div class="py-2 px-2 rounded-lg text-xs font-medium text-slate-600 peer-checked:bg-white peer-checked:text-emerald-700 peer-checked:font-semibold peer-checked:shadow-sm transition-all flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-user-tie text-xs"></i>
                                <span>Petugas</span>
                            </div>
                        </label>
                        <label class="cursor-pointer text-center">
                            <input type="radio" name="login_role" value="owner" class="sr-only peer" onchange="document.getElementById('username').placeholder='Username Owner (misal: owner)'">
                            <div class="py-2 px-2 rounded-lg text-xs font-medium text-slate-600 peer-checked:bg-white peer-checked:text-purple-700 peer-checked:font-semibold peer-checked:shadow-sm transition-all flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-crown text-xs"></i>
                                <span>Owner</span>
                            </div>
                        </label>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Username</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <i class="fa-solid fa-user text-sm"></i>
                        </span>
                        <input type="text" id="inputUsername" name="username" required autofocus placeholder="Masukkan username"
                            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                            class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-600 focus:bg-white transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1.5">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </span>
                        <input type="password" id="inputPassword" name="password" required placeholder="Masukkan password"
                            class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-600 focus:bg-white transition">
                    </div>
                </div>

                <button type="submit" id="btnSubmit"
                    class="w-full mt-2 bg-blue-700 hover:bg-blue-800 text-white font-semibold py-2.5 px-4 rounded-xl shadow-md transition duration-150 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    <span>Masuk Aplikasi</span>
                </button>
            </form>

            <!-- Info Akun Uji Coba: Klik Langsung Auto-Login -->
            <div class="mt-6 pt-5 border-t border-slate-200">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Pilih Akun (1-Klik Masuk):</p>
                    <span class="text-[10px] text-blue-600 font-medium">Klik untuk login</span>
                </div>
                <div class="grid grid-cols-3 gap-2 text-[11px]">
                    <button type="button" onclick="autoLogin('admin', 'admin123')"
                        class="p-2.5 bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-blue-400 rounded-xl text-center cursor-pointer transition shadow-sm active:scale-95 group">
                        <span class="font-bold text-blue-700 block group-hover:underline">Admin</span>
                        <span class="text-slate-600 block font-mono text-[10px]">admin</span>
                        <span class="text-slate-400 block font-mono text-[9px]">admin123</span>
                    </button>
                    <button type="button" onclick="autoLogin('petugas', 'petugas123')"
                        class="p-2.5 bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-400 rounded-xl text-center cursor-pointer transition shadow-sm active:scale-95 group">
                        <span class="font-bold text-emerald-700 block group-hover:underline">Petugas</span>
                        <span class="text-slate-600 block font-mono text-[10px]">petugas</span>
                        <span class="text-slate-400 block font-mono text-[9px]">petugas123</span>
                    </button>
                    <button type="button" onclick="autoLogin('owner', 'owner123')"
                        class="p-2.5 bg-slate-50 hover:bg-purple-50 border border-slate-200 hover:border-purple-400 rounded-xl text-center cursor-pointer transition shadow-sm active:scale-95 group">
                        <span class="font-bold text-purple-700 block group-hover:underline">Owner</span>
                        <span class="text-slate-600 block font-mono text-[10px]">owner</span>
                        <span class="text-slate-400 block font-mono text-[9px]">owner123</span>
                    </button>
                </div>
            </div>
        </div>

        <script>
            function autoLogin(u, p) {
                document.getElementById('inputUsername').value = u;
                document.getElementById('inputPassword').value = p;
                const btn = document.getElementById('btnSubmit');
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Memproses Masuk...</span>';
                btn.classList.add('opacity-80', 'cursor-not-allowed');
                document.getElementById('formLogin').submit();
            }
        </script>

        <div class="bg-slate-50 px-6 py-3 border-t border-slate-200 text-center">
            <span class="text-[11px] text-slate-500">© 2026 <?= APP_NAME ?> • <?= SCHOOL_NAME ?></span>
        </div>
    </div>

</body>
</html>
