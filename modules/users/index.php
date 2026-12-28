<?php
/**
 * Modul Manajemen User & Hak Akses RBAC (Khusus Admin) - Tahap 4
 */
$page_title = 'Kelola User & Role';
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin']);

require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../../includes/header.php';

$users = $pdo->query("
    SELECT u.*, r.role_name, r.display_name AS role_display 
    FROM users u 
    JOIN roles r ON u.role_id = r.id 
    ORDER BY u.id ASC
")->fetchAll();

$roles = $pdo->query("SELECT * FROM roles ORDER BY id ASC")->fetchAll();
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Kelola User &amp; Role (RBAC)</h1>
            <p class="text-sm text-gray-500 mt-1">Atur akun pengguna dan pembagian hak akses sistem berbasis peran</p>
        </div>
        <a href="<?= BASE_URL; ?>/modules/users/create.php" class="inline-flex items-center gap-2 px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
            <i class="fa-solid fa-user-plus text-xs"></i>
            <span>Tambah User Baru</span>
        </a>
    </div>

    <!-- Tabel Daftar User -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="bg-gray-50 text-xs uppercase font-semibold text-gray-500 border-b border-gray-200">
                    <tr>
                        <th class="px-5 py-3 w-14 text-center">No</th>
                        <th class="px-5 py-3">Nama Lengkap</th>
                        <th class="px-5 py-3">Username</th>
                        <th class="px-5 py-3">Role / Hak Akses</th>
                        <th class="px-5 py-3 text-center">Status Akun</th>
                        <th class="px-5 py-3 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php $no = 1; foreach ($users as $u): 
                        $is_self = ((int)$u['id'] === (int)$_SESSION['user_id']);
                    ?>
                        <tr class="hover:bg-gray-50/80 transition">
                            <td class="px-5 py-3.5 text-center text-gray-400"><?= $no++; ?></td>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-gray-900">
                                    <?= htmlspecialchars($u['name']); ?>
                                    <?php if ($is_self): ?>
                                        <span class="ml-1.5 text-[10px] px-2 py-0.5 bg-blue-50 text-blue-600 rounded-full font-semibold">Anda</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-gray-700"><?= htmlspecialchars($u['username']); ?></td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
                                    <?= $u['role_name'] === 'admin' ? 'bg-purple-100 text-purple-700' : 
                                       ($u['role_name'] === 'gudang' ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-100 text-blue-700'); ?>">
                                    <?= htmlspecialchars($u['role_display']); ?>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <?php if ((int)$u['is_active'] === 1): ?>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700">Aktif</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-500">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="<?= BASE_URL; ?>/modules/users/edit.php?id=<?= $u['id']; ?>" class="p-1.5 text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded-md transition" title="Edit User">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                    <?php if (!$is_self): ?>
                                        <a href="<?= BASE_URL; ?>/modules/users/delete.php?id=<?= $u['id']; ?>" onclick="return confirm('Yakin ingin menghapus user \'<?= htmlspecialchars(addslashes($u['username'])); ?>\'?');" class="p-1.5 text-red-600 hover:text-red-800 hover:bg-red-50 rounded-md transition" title="Hapus User">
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

    <!-- Matriks Hak Akses RBAC -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <h2 class="text-sm font-bold text-gray-800 mb-3 flex items-center gap-2">
            <i class="fa-solid fa-shield-halved text-purple-600"></i>
            <span>Matriks Hak Akses Role (RBAC)</span>
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
            <?php foreach ($roles as $r): ?>
                <div class="p-4 rounded-xl border border-gray-200 bg-gray-50/70">
                    <div class="font-bold text-gray-900 mb-1"><?= htmlspecialchars($r['display_name']); ?> <span class="font-mono text-gray-400">(<?= htmlspecialchars($r['role_name']); ?>)</span></div>
                    <p class="text-gray-600 leading-relaxed"><?= htmlspecialchars($r['description']); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
