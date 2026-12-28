<?php
/**
 * Edit User & Role - Tahap 4
 */
$page_title = 'Edit User';
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin']);

require_once __DIR__ . '/../../config/database.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . '/modules/users/index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute(['id' => $id]);
$user = $stmt->fetch();

if (!$user) {
    set_flash('error', 'User tidak ditemukan!');
    header('Location: ' . BASE_URL . '/modules/users/index.php');
    exit;
}

$roles = $pdo->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();
$is_self = ((int)$user['id'] === (int)$_SESSION['user_id']);

$error = '';
$name = $user['name'];
$username = $user['username'];
$role_id = $user['role_id'];
$is_active = (int)$user['is_active'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $username = strtolower(trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';
    $role_id = $is_self ? (int)$user['role_id'] : (int)($_POST['role_id'] ?? 0);
    $is_active = $is_self ? 1 : (isset($_POST['is_active']) ? 1 : 0);

    if ($name === '' || $username === '' || $role_id <= 0) {
        $error = 'Nama, Username, dan Role wajib diisi!';
    } elseif (!preg_match('/^[a-z0-9_.-]{3,30}$/', $username)) {
        $error = 'Username hanya boleh huruf kecil, angka, titik, atau underscore (3-30 karakter)!';
    } elseif ($password !== '' && strlen($password) < 6) {
        $error = 'Password baru minimal 6 karakter!';
    } else {
        $stmt_dup = $pdo->prepare("SELECT id FROM users WHERE username = :username AND id != :id");
        $stmt_dup->execute(['username' => $username, 'id' => $id]);
        if ($stmt_dup->fetch()) {
            $error = "Username '{$username}' sudah digunakan oleh user lain!";
        } else {
            if ($password !== '') {
                $hashed = password_hash($password, PASSWORD_BCRYPT);
                $stmt_upd = $pdo->prepare("
                    UPDATE users SET role_id = :role_id, name = :name, username = :username, password = :password, is_active = :is_active WHERE id = :id
                ");
                $ok = $stmt_upd->execute([
                    'role_id' => $role_id,
                    'name' => $name,
                    'username' => $username,
                    'password' => $hashed,
                    'is_active' => $is_active,
                    'id' => $id
                ]);
            } else {
                $stmt_upd = $pdo->prepare("
                    UPDATE users SET role_id = :role_id, name = :name, username = :username, is_active = :is_active WHERE id = :id
                ");
                $ok = $stmt_upd->execute([
                    'role_id' => $role_id,
                    'name' => $name,
                    'username' => $username,
                    'is_active' => $is_active,
                    'id' => $id
                ]);
            }

            if ($ok) {
                if ($is_self) {
                    $_SESSION['name'] = $name;
                    $_SESSION['username'] = $username;
                }
                set_flash('success', "Data user '{$username}' berhasil diperbarui!");
                header('Location: ' . BASE_URL . '/modules/users/index.php');
                exit;
            } else {
                $error = 'Gagal memperbarui data user!';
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
            <h1 class="text-xl font-bold text-gray-900">Edit User</h1>
            <p class="text-xs text-gray-500">Username: <?= htmlspecialchars($user['username']); ?></p>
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
                <input type="text" id="name" name="name" required value="<?= htmlspecialchars($name); ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-purple-500 focus:bg-white transition">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="username" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Username <span class="text-red-500">*</span></label>
                    <input type="text" id="username" name="username" required value="<?= htmlspecialchars($username); ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm font-mono lowercase focus:outline-none focus:ring-2 focus:ring-purple-500 focus:bg-white transition">
                </div>
                <div>
                    <label for="role_id" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Role / Hak Akses <span class="text-red-500">*</span></label>
                    <select id="role_id" name="role_id" <?= $is_self ? 'disabled' : 'required'; ?> class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-purple-500 focus:bg-white transition disabled:opacity-60">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $r['id']; ?>" <?= (int)$role_id === (int)$r['id'] ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($r['display_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($is_self): ?>
                        <span class="text-[11px] text-gray-400 mt-1 block">Role akun sendiri yang sedang login tidak dapat diubah.</span>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Password Baru (Opsional)</label>
                <input type="password" id="password" name="password" minlength="6" placeholder="Kosongkan jika tidak ingin mengubah password" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-purple-500 focus:bg-white transition">
            </div>

            <?php if (!$is_self): ?>
            <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer pt-1">
                <input type="checkbox" name="is_active" value="1" <?= $is_active ? 'checked' : ''; ?> class="rounded border-gray-300 text-purple-600 focus:ring-purple-500">
                <span>Akun Aktif (diizinkan login)</span>
            </label>
            <?php endif; ?>

            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                <a href="<?= BASE_URL; ?>/modules/users/index.php" class="px-4 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-100 rounded-xl transition">Batal</a>
                <button type="submit" class="px-5 py-2.5 bg-purple-600 hover:bg-purple-700 text-white text-sm font-semibold rounded-xl shadow-md shadow-purple-500/20 transition flex items-center gap-2">
                    <i class="fa-solid fa-save"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
