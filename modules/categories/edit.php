<?php
/**
 * Edit Kategori - Tahap 2
 */
$page_title = 'Edit Kategori';
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin', 'gudang']);

require_once __DIR__ . '/../../config/database.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . '/modules/categories/index.php');
    exit;
}

// Ambil data kategori
$stmt = $pdo->prepare("SELECT * FROM categories WHERE id = :id");
$stmt->execute(['id' => $id]);
$category = $stmt->fetch();

if (!$category) {
    set_flash('error', 'Kategori tidak ditemukan!');
    header('Location: ' . BASE_URL . '/modules/categories/index.php');
    exit;
}

$error = '';
$name = $category['name'];
$description = $category['description'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($name === '') {
        $error = 'Nama kategori wajib diisi!';
    } else {
        // Cek duplikasi nama kategori untuk ID lain
        $stmt_check = $pdo->prepare("SELECT id FROM categories WHERE LOWER(name) = LOWER(:name) AND id != :id");
        $stmt_check->execute(['name' => $name, 'id' => $id]);
        if ($stmt_check->fetch()) {
            $error = 'Nama kategori tersebut sudah digunakan oleh kategori lain!';
        } else {
            $stmt_update = $pdo->prepare("UPDATE categories SET name = :name, description = :description WHERE id = :id");
            $success = $stmt_update->execute([
                'name' => $name,
                'description' => $description,
                'id' => $id
            ]);

            if ($success) {
                set_flash('success', "Kategori '{$name}' berhasil diperbarui!");
                header('Location: ' . BASE_URL . '/modules/categories/index.php');
                exit;
            } else {
                $error = 'Gagal memperbarui data kategori!';
            }
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center gap-3">
        <a href="<?= BASE_URL; ?>/modules/categories/index.php" class="p-2 text-gray-500 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
            <h1 class="text-xl font-bold text-gray-900">Edit Kategori</h1>
            <p class="text-xs text-gray-500">ID: #<?= $category['id']; ?> &bull; Master Data Stok</p>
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
                <label for="name" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                    Nama Kategori <span class="text-red-500">*</span>
                </label>
                <input type="text" id="name" name="name" required value="<?= htmlspecialchars($name); ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
            </div>

            <div>
                <label for="description" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                    Deskripsi / Catatan (Opsional)
                </label>
                <textarea id="description" name="description" rows="3" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition"><?= htmlspecialchars($description); ?></textarea>
            </div>

            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                <a href="<?= BASE_URL; ?>/modules/categories/index.php" class="px-4 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-100 rounded-xl transition">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-md shadow-blue-500/20 transition flex items-center gap-2">
                    <i class="fa-solid fa-save"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
