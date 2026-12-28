<?php
/**
 * Modul Master Kategori Barang - Tahap 2
 */
$page_title = 'Data Kategori Barang';
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin', 'gudang']); // Akses terbatas untuk Admin & Gudang

require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../../includes/header.php';

// Fitur Pencarian
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare("
        SELECT c.*, COUNT(p.id) AS total_products 
        FROM categories c 
        LEFT JOIN products p ON c.id = p.category_id 
        WHERE c.name LIKE :search OR c.description LIKE :search
        GROUP BY c.id 
        ORDER BY c.id DESC
    ");
    $stmt->execute(['search' => "%{$search}%"]);
} else {
    $stmt = $pdo->query("
        SELECT c.*, COUNT(p.id) AS total_products 
        FROM categories c 
        LEFT JOIN products p ON c.id = p.category_id 
        GROUP BY c.id 
        ORDER BY c.id DESC
    ");
}
$categories = $stmt->fetchAll();
?>

<div class="space-y-6">
    <!-- Header Modul -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Kategori Barang</h1>
            <p class="text-sm text-gray-500 mt-1">Kelola klasifikasi dan pengelompokan produk stok UMKM</p>
        </div>
        <a href="<?= BASE_URL; ?>/modules/categories/create.php" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Tambah Kategori</span>
        </a>
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
        <form action="" method="GET" class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-gray-400 text-sm"></i>
                <input type="text" name="search" value="<?= htmlspecialchars($search); ?>" placeholder="Cari nama kategori atau deskripsi..." class="w-full pl-10 pr-4 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white text-sm font-medium rounded-lg transition">
                    Cari
                </button>
                <?php if ($search !== ''): ?>
                    <a href="<?= BASE_URL; ?>/modules/categories/index.php" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-medium rounded-lg transition">
                        Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Tabel Data Kategori -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="bg-gray-50 text-xs uppercase font-semibold text-gray-500 border-b border-gray-200">
                    <tr>
                        <th class="px-5 py-3 w-16 text-center">No</th>
                        <th class="px-5 py-3">Nama Kategori</th>
                        <th class="px-5 py-3">Deskripsi</th>
                        <th class="px-5 py-3 text-center">Jumlah Produk</th>
                        <th class="px-5 py-3 text-center w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-gray-400">
                                <div class="w-12 h-12 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-2 text-xl text-gray-300">
                                    <i class="fa-solid fa-tags"></i>
                                </div>
                                <p class="font-medium text-gray-500">Belum ada data kategori.</p>
                                <p class="text-xs text-gray-400 mt-1">Silakan klik "Tambah Kategori" untuk menginput data baru.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($categories as $cat): ?>
                            <tr class="hover:bg-gray-50/80 transition">
                                <td class="px-5 py-3.5 text-center font-medium text-gray-400"><?= $no++; ?></td>
                                <td class="px-5 py-3.5 font-semibold text-gray-900">
                                    <?= htmlspecialchars($cat['name']); ?>
                                </td>
                                <td class="px-5 py-3.5 text-gray-500 text-xs">
                                    <?= htmlspecialchars($cat['description'] ?? '-') ?: '-'; ?>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700">
                                        <?= (int)$cat['total_products']; ?> Produk
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="<?= BASE_URL; ?>/modules/categories/edit.php?id=<?= $cat['id']; ?>" class="p-1.5 text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded-md transition" title="Edit Kategori">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <a href="<?= BASE_URL; ?>/modules/categories/delete.php?id=<?= $cat['id']; ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus kategori \'<?= htmlspecialchars(addslashes($cat['name'])); ?>\'?');" class="p-1.5 text-red-600 hover:text-red-800 hover:bg-red-50 rounded-md transition" title="Hapus Kategori">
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
        <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 text-xs text-gray-500 flex justify-between items-center">
            <span>Total Kategori: <strong><?= count($categories); ?></strong></span>
            <span>Master Data Tahap 2</span>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
