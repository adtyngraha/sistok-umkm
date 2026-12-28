<?php
/**
 * Halaman Login Multi-Role dengan RBAC
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// Jika sudah login, langsung lempar ke dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/dashboard/index.php');
    exit;
}

$error = '';
$success = '';

if (isset($_GET['msg']) && $_GET['msg'] === 'logout_sukses') {
    $success = 'Anda telah berhasil logout dari sistem.';
}
if (isset($_GET['error']) && $_GET['error'] === 'silakan_login') {
    $error = 'Silakan login terlebih dahulu untuk mengakses sistem.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Username dan Password wajib diisi!';
    } else {
        // Query user dengan join ke tabel roles
        $stmt = $pdo->prepare("
            SELECT u.*, r.role_name, r.display_name AS role_display 
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.username = :username AND u.is_active = 1
            LIMIT 1
        ");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Set session login
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['role_name'] = $user['role_name'];
            $_SESSION['role_display'] = $user['role_display'];

            header('Location: ' . BASE_URL . '/dashboard/index.php');
            exit;
        } else {
            $error = 'Username atau Password salah!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-slate-100 to-blue-50 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full">
        <!-- Logo & Brand Header -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-blue-600 text-white shadow-lg shadow-blue-500/30 mb-3">
                <i class="fa-solid fa-boxes-stacked text-3xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-900"><?= APP_NAME; ?></h1>
            <p class="text-sm text-gray-600 mt-1"><?= APP_TAGLINE; ?></p>
        </div>

        <!-- Login Card -->
        <div class="bg-white rounded-2xl shadow-xl border border-gray-100 p-8">
            <h2 class="text-xl font-bold text-gray-800 mb-6 text-center">Masuk ke Akun Anda</h2>

            <?php if (!empty($error)): ?>
                <div class="mb-5 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation flex-shrink-0"></i>
                    <span><?= htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="mb-5 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-circle-check flex-shrink-0"></i>
                    <span><?= htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>

            <form action="" method="POST" class="space-y-4">
                <div>
                    <label for="username" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Username</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                            <i class="fa-solid fa-user text-sm"></i>
                        </span>
                        <input type="text" id="username" name="username" required autofocus placeholder="Masukkan username"
                            class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </span>
                        <input type="password" id="password" name="password" required placeholder="Masukkan password"
                            class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl shadow-md shadow-blue-500/20 transition-all flex items-center justify-center gap-2">
                    <i class="fa-solid fa-arrow-right-to-bracket text-sm"></i>
                    <span>Masuk</span>
                </button>
            </form>

            <!-- Card Akun Demo untuk Dosen / Penguji -->
            <div class="mt-6 pt-5 border-t border-gray-100">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Akun Demo (Uji Coba RBAC)</span>
                    <span class="text-[10px] bg-blue-50 text-blue-600 px-2 py-0.5 rounded-full font-medium">3 Role</span>
                </div>
                <div class="grid grid-cols-3 gap-2 text-center text-xs">
                    <button type="button" onclick="fillDemo('admin', 'admin123')" class="p-2 rounded-lg border border-purple-200 bg-purple-50/50 hover:bg-purple-100 text-purple-800 transition">
                        <div class="font-bold">Admin</div>
                        <div class="text-[10px] text-gray-500">admin123</div>
                    </button>
                    <button type="button" onclick="fillDemo('gudang', 'gudang123')" class="p-2 rounded-lg border border-emerald-200 bg-emerald-50/50 hover:bg-emerald-100 text-emerald-800 transition">
                        <div class="font-bold">Gudang</div>
                        <div class="text-[10px] text-gray-500">gudang123</div>
                    </button>
                    <button type="button" onclick="fillDemo('kasir', 'kasir123')" class="p-2 rounded-lg border border-blue-200 bg-blue-50/50 hover:bg-blue-100 text-blue-800 transition">
                        <div class="font-bold">Kasir</div>
                        <div class="text-[10px] text-gray-500">kasir123</div>
                    </button>
                </div>
            </div>
        </div>

        <!-- Kredit aplikasi -->
        <div class="text-center mt-6 text-xs text-gray-500">
            <p><?= APP_AUTHOR; ?></p>
            <p>Project Pemrograman Web</p>
        </div>
    </div>

    <script>
        function fillDemo(username, password) {
            document.getElementById('username').value = username;
            document.getElementById('password').value = password;
        }
    </script>
</body>
</html>
