<?php
/**
 * Tambah User Baru - Tahap 4
 */
$page_title = 'Tambah User';
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin']);

require_once __DIR__ . '/../../config/database.php';

$roles = $pdo->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();

$error = '';
$name = '';
$username = '';
$role_id = '';
$is_active = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $username = strtolower(trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';
    $role_id = (int)($_POST['role_id'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if ($name === '' || $username === '' || $password === '' || $role_id <= 0) {
        $error = 'Nama, Username, Password, dan Role wajib diisi!';
    } elseif (!preg_match('/^[a-z0-9_.-]{3,30}$/', $username)) {
        $error = 'Username hanya boleh huruf kecil, angka, titik, atau underscore (3-30 karakter)!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } else {
        $stmt_dup = $pdo->prepare("SELECT id FROM users WHERE username = :username");
        $stmt_dup->execute(['username' => $username]);
        if ($stmt_dup->fetch()) {
            $error = "Username '{$username}' sudah terdaftar! Gunakan username lain.";
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $stmt_ins = $pdo->prepare("
                INSERT INTO users (role_id, name, username, password, is_active)
                VALUES (:role_id, :name, :username, :password, :is_active)
            ");
            $ok = $stmt_ins->execute([
                'role_id' => $role_id,
                'name' => $name,
                'username' => $username,
                'password' => $hashed,
                'is_active' => $is_active
            ]);

            if ($ok) {
                set_flash('success', "User '{$username}' berhasil ditambahkan!");
                header('Location: ' . BASE_URL . '/modules/users/index.php');
                exit;
            } else {
                $error = 'Gagal menyimpan user ke database!';
            }
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center gap-3">
        <a href="<?= BASE_URL; ?>/modules/users/index.php" class="p-2 text-gray-500 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
            <h1 class="text-xl font-bold text-gray-900">Tambah User Baru</h1>
            <p class="text-xs text-gray-500">Pengaturan Akun &amp; Hak Akses RBAC</p>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <?php if (!empty($error)): ?>
            <div class="mb-5 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm flex items-center gap-2">
                <i class="fa-solid fa-circle-exclamation flex-shrink-0"></i>
                <span><?= htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-4">
            <div>
                <label for="name" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                <input type="text" id="name" name="name" required value="<?= htmlspecialchars($name); ?>" placeholder="Contoh: Andi Staff Gudang" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-purple-500 focus:bg-white transition">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="username" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Username <span class="text-red-500">*</span></label>
                    <input type="text" id="username" name="username" required value="<?= htmlspecialchars($username); ?>" placeholder="andi_gudang" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm font-mono lowercase focus:outline-none focus:ring-2 focus:ring-purple-500 focus:bg-white transition">
                </div>
                <div>
                    <label for="role_id" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Role / Hak Akses <span class="text-red-500">*</span></label>
                    <select id="role_id" name="role_id" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-purple-500 focus:bg-white transition">
                        <option value="">-- Pilih Role --</option>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $r['id']; ?>" <?= (int)$role_id === (int)$r['id'] ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($r['display_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Password <span class="text-red-500">*</span></label>
                <input type="password" id="password" name="password" required minlength="6" placeholder="Minimal 6 karakter" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-purple-500 focus:bg-white transition">
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer pt-1">
                <input type="checkbox" name="is_active" value="1" <?= $is_active ? 'checked' : ''; ?> class="rounded border-gray-300 text-purple-600 focus:ring-purple-500">
                <span>Akun Aktif (diizinkan login)</span>
            </label>

            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                <a href="<?= BASE_URL; ?>/modules/users/index.php" class="px-4 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-100 rounded-xl transition">Batal</a>
                <button type="submit" class="px-5 py-2.5 bg-purple-600 hover:bg-purple-700 text-white text-sm font-semibold rounded-xl shadow-md shadow-purple-500/20 transition flex items-center gap-2">
                    <i class="fa-solid fa-save"></i>
                    <span>Simpan User</span>
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
