<?php
/**
 * Modul Master Supplier - Tahap 2
 */
$page_title = 'Data Supplier';
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin', 'gudang']); // Akses terbatas untuk Admin & Gudang

require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../../includes/header.php';

// Fitur Pencarian
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare("
        SELECT s.*, 
            (SELECT COUNT(*) FROM stock_in si WHERE si.supplier_id = s.id) AS total_inbound
        FROM suppliers s 
        WHERE s.name LIKE :search OR s.phone LIKE :search OR s.email LIKE :search OR s.address LIKE :search
        ORDER BY s.id DESC
    ");
    $stmt->execute(['search' => "%{$search}%"]);
} else {
    $stmt = $pdo->query("
        SELECT s.*, 
            (SELECT COUNT(*) FROM stock_in si WHERE si.supplier_id = s.id) AS total_inbound
        FROM suppliers s 
        ORDER BY s.id DESC
    ");
}
$suppliers = $stmt->fetchAll();
?>

<div class="space-y-6">
    <!-- Header Modul -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Data Supplier (Pemasok)</h1>
            <p class="text-sm text-gray-500 mt-1">Kelola data mitra distributor dan pemasok barang stok UMKM</p>
        </div>
        <a href="<?= BASE_URL; ?>/modules/suppliers/create.php" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Tambah Supplier</span>
        </a>
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
        <form action="" method="GET" class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-gray-400 text-sm"></i>
                <input type="text" name="search" value="<?= htmlspecialchars($search); ?>" placeholder="Cari nama supplier, telepon, atau email..." class="w-full pl-10 pr-4 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white text-sm font-medium rounded-lg transition">
                    Cari
                </button>
                <?php if ($search !== ''): ?>
                    <a href="<?= BASE_URL; ?>/modules/suppliers/index.php" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-medium rounded-lg transition">
                        Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Tabel Data Supplier -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="bg-gray-50 text-xs uppercase font-semibold text-gray-500 border-b border-gray-200">
                    <tr>
                        <th class="px-5 py-3 w-14 text-center">No</th>
                        <th class="px-5 py-3">Nama Mitra / Supplier</th>
                        <th class="px-5 py-3">Kontak / Telepon</th>
                        <th class="px-5 py-3">Email</th>
                        <th class="px-5 py-3">Alamat</th>
                        <th class="px-5 py-3 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($suppliers)): ?>
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-gray-400">
                                <div class="w-12 h-12 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-2 text-xl text-gray-300">
                                    <i class="fa-solid fa-truck-ramp-box"></i>
                                </div>
                                <p class="font-medium text-gray-500">Belum ada data supplier mitra.</p>
                                <p class="text-xs text-gray-400 mt-1">Silakan klik "Tambah Supplier" untuk mendaftarkan pemasok baru.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($suppliers as $sup): ?>
                            <tr class="hover:bg-gray-50/80 transition">
                                <td class="px-5 py-3.5 text-center font-medium text-gray-400"><?= $no++; ?></td>
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-gray-900"><?= htmlspecialchars($sup['name']); ?></div>
                                    <div class="text-[11px] text-gray-400">ID: SUP-<?= str_pad($sup['id'], 3, '0', STR_PAD_LEFT); ?></div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 text-gray-700 font-mono text-xs">
                                        <i class="fa-solid fa-phone text-gray-400 text-[10px]"></i>
                                        <?= htmlspecialchars($sup['phone']); ?>
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-gray-600">
                                    <?= htmlspecialchars($sup['email'] ?? '-') ?: '-'; ?>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-gray-500 max-w-xs truncate" title="<?= htmlspecialchars($sup['address'] ?? ''); ?>">
                                    <?= htmlspecialchars($sup['address'] ?? '-') ?: '-'; ?>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="<?= BASE_URL; ?>/modules/suppliers/edit.php?id=<?= $sup['id']; ?>" class="p-1.5 text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded-md transition" title="Edit Supplier">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <a href="<?= BASE_URL; ?>/modules/suppliers/delete.php?id=<?= $sup['id']; ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus data supplier \'<?= htmlspecialchars(addslashes($sup['name'])); ?>\'?');" class="p-1.5 text-red-600 hover:text-red-800 hover:bg-red-50 rounded-md transition" title="Hapus Supplier">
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
            <span>Total Supplier: <strong><?= count($suppliers); ?></strong></span>
            <span>Master Data Tahap 2</span>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
