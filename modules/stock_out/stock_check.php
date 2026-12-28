<?php
/**
 * Cek Ketersediaan Stok Barang (Read-Only untuk Kasir & Admin) - Tahap 3
 */
$page_title = 'Cek Ketersediaan Stok';
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin', 'kasir']);

require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../../includes/header.php';

$search = trim($_GET['search'] ?? '');
$category_filter = (int)($_GET['category_id'] ?? 0);
$categories_list = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

$query = "
    SELECT p.id, p.sku, p.name, p.unit, p.selling_price, p.stock, p.min_stock, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $query .= " AND (p.name LIKE :search OR p.sku LIKE :search)";
    $params['search'] = "%{$search}%";
}
if ($category_filter > 0) {
    $query .= " AND p.category_id = :category_id";
    $params['category_id'] = $category_filter;
}
$query .= " ORDER BY p.name ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Cek Ketersediaan Stok Barang</h1>
            <p class="text-sm text-gray-500 mt-1">Lihat daftar harga jual dan sisa stok produk siap jual di kasir secara real-time</p>
        </div>
        <a href="<?= BASE_URL; ?>/modules/stock_out/create.php" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
            <i class="fa-solid fa-cash-register text-xs"></i>
            <span>Ke Kasir Penjualan</span>
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
        <form action="" method="GET" class="flex flex-col md:flex-row gap-3">
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-gray-400 text-sm"></i>
                <input type="text" name="search" value="<?= htmlspecialchars($search); ?>" placeholder="Cari nama produk atau kode SKU..." class="w-full pl-10 pr-4 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
            </div>
            <div class="w-full md:w-56">
                <select name="category_id" class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories_list as $cat): ?>
                        <option value="<?= $cat['id']; ?>" <?= $category_filter === (int)$cat['id'] ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white text-sm font-medium rounded-lg transition">Cari</button>
                <?php if ($search !== '' || $category_filter > 0): ?>
                    <a href="<?= BASE_URL; ?>/modules/stock_out/stock_check.php" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-medium rounded-lg transition flex items-center">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="bg-gray-50 text-xs uppercase font-semibold text-gray-500 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-3 w-12 text-center">No</th>
                        <th class="px-4 py-3">Kode SKU</th>
                        <th class="px-4 py-3">Nama Produk</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3 text-right">Harga Jual</th>
                        <th class="px-4 py-3 text-center">Stok Tersedia</th>
                        <th class="px-4 py-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-400">Tidak ada barang ditemukan.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($products as $p): 
                            $is_out = ((int)$p['stock'] === 0);
                            $is_low = (!$is_out && (int)$p['stock'] <= (int)$p['min_stock']);
                        ?>
                            <tr class="hover:bg-gray-50/80 transition">
                                <td class="px-4 py-3.5 text-center text-gray-400"><?= $no++; ?></td>
                                <td class="px-4 py-3.5 font-mono text-xs font-semibold text-gray-900"><?= htmlspecialchars($p['sku']); ?></td>
                                <td class="px-4 py-3.5 font-semibold text-gray-900"><?= htmlspecialchars($p['name']); ?></td>
                                <td class="px-4 py-3.5 text-xs"><span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700"><?= htmlspecialchars($p['category_name'] ?? '-'); ?></span></td>
                                <td class="px-4 py-3.5 text-right font-mono text-xs font-semibold text-gray-900"><?= formatRupiah($p['selling_price']); ?></td>
                                <td class="px-4 py-3.5 text-center font-bold <?= $is_out ? 'text-red-600' : ($is_low ? 'text-amber-600' : 'text-emerald-700'); ?>">
                                    <?= (int)$p['stock']; ?> <?= htmlspecialchars($p['unit']); ?>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <?php if ($is_out): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-700">Habis</span>
                                    <?php elseif ($is_low): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700">Menipis</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700">Tersedia</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
