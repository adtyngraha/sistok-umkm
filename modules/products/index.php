<?php
/**
 * Modul Master Data Barang / Produk - Tahap 2
 */
$page_title = 'Data Barang';
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin', 'gudang']); // Akses terbatas untuk Admin & Gudang

require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../../includes/header.php';

// Ambil list semua kategori untuk dropdown filter
$categories_list = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

// Parameter Filter & Pencarian
$search = trim($_GET['search'] ?? '');
$category_filter = (int)($_GET['category_id'] ?? 0);
$stock_status = trim($_GET['stock_status'] ?? '');

$query = "
    SELECT p.*, c.name AS category_name 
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

if ($stock_status === 'out') {
    $query .= " AND p.stock = 0";
} elseif ($stock_status === 'critical') {
    $query .= " AND p.stock > 0 AND p.stock <= p.min_stock";
} elseif ($stock_status === 'safe') {
    $query .= " AND p.stock > p.min_stock";
}

$query .= " ORDER BY p.id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Statistik Ringkas Stok
$stat_total = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$stat_critical = $pdo->query("SELECT COUNT(*) FROM products WHERE stock <= min_stock AND stock > 0")->fetchColumn();
$stat_out = $pdo->query("SELECT COUNT(*) FROM products WHERE stock = 0")->fetchColumn();
?>

<div class="space-y-6">
    <!-- Header Modul -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Master Data Barang</h1>
            <p class="text-sm text-gray-500 mt-1">Kelola data inventaris produk, penetapan harga beli/jual, dan kontrol batas stok minimum</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="<?= BASE_URL; ?>/modules/products/create.php" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Tambah Barang</span>
            </a>
        </div>
    </div>

    <!-- Mini Ringkasan Status Stok -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <a href="<?= BASE_URL; ?>/modules/products/index.php" class="bg-white p-4 rounded-xl shadow-sm border border-gray-200 flex items-center justify-between hover:border-blue-300 transition">
            <div>
                <div class="text-xs font-semibold text-gray-500 uppercase">Total Barang Terdaftar</div>
                <div class="text-xl font-bold text-gray-800 mt-1"><?= (int)$stat_total; ?> Item</div>
            </div>
            <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-boxes-stacked"></i>
            </div>
        </a>

        <a href="<?= BASE_URL; ?>/modules/products/index.php?stock_status=critical" class="bg-white p-4 rounded-xl shadow-sm border <?= $stat_critical > 0 ? 'border-amber-300 bg-amber-50/20' : 'border-gray-200'; ?> flex items-center justify-between hover:border-amber-400 transition">
            <div>
                <div class="text-xs font-semibold <?= $stat_critical > 0 ? 'text-amber-700' : 'text-gray-500'; ?> uppercase">Stok Kritis / Menipis</div>
                <div class="text-xl font-bold <?= $stat_critical > 0 ? 'text-amber-600' : 'text-gray-800'; ?> mt-1"><?= (int)$stat_critical; ?> Item</div>
            </div>
            <div class="w-10 h-10 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
        </a>

        <a href="<?= BASE_URL; ?>/modules/products/index.php?stock_status=out" class="bg-white p-4 rounded-xl shadow-sm border <?= $stat_out > 0 ? 'border-red-300 bg-red-50/20' : 'border-gray-200'; ?> flex items-center justify-between hover:border-red-400 transition">
            <div>
                <div class="text-xs font-semibold <?= $stat_out > 0 ? 'text-red-700' : 'text-gray-500'; ?> uppercase">Stok Habis (Kosong)</div>
                <div class="text-xl font-bold <?= $stat_out > 0 ? 'text-red-600' : 'text-gray-800'; ?> mt-1"><?= (int)$stat_out; ?> Item</div>
            </div>
            <div class="w-10 h-10 rounded-lg bg-red-100 text-red-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-ban"></i>
            </div>
        </a>
    </div>

    <!-- Filter & Pencarian Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
        <form action="" method="GET" class="flex flex-col md:flex-row gap-3">
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-gray-400 text-sm"></i>
                <input type="text" name="search" value="<?= htmlspecialchars($search); ?>" placeholder="Cari nama barang atau kode SKU..." class="w-full pl-10 pr-4 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
            </div>

            <div class="w-full md:w-52">
                <select name="category_id" class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories_list as $cat): ?>
                        <option value="<?= $cat['id']; ?>" <?= $category_filter === (int)$cat['id'] ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="w-full md:w-44">
                <select name="stock_status" class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                    <option value="">Semua Status Stok</option>
                    <option value="safe" <?= $stock_status === 'safe' ? 'selected' : ''; ?>>Stok Aman</option>
                    <option value="critical" <?= $stock_status === 'critical' ? 'selected' : ''; ?>>Stok Kritis (&le; Min)</option>
                    <option value="out" <?= $stock_status === 'out' ? 'selected' : ''; ?>>Stok Habis (0)</option>
                </select>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white text-sm font-medium rounded-lg transition">
                    Filter
                </button>
                <?php if ($search !== '' || $category_filter > 0 || $stock_status !== ''): ?>
                    <a href="<?= BASE_URL; ?>/modules/products/index.php" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-medium rounded-lg transition flex items-center justify-center">
                        Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Tabel Data Barang -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="bg-gray-50 text-xs uppercase font-semibold text-gray-500 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-3 w-12 text-center">No</th>
                        <th class="px-4 py-3">Kode SKU</th>
                        <th class="px-4 py-3">Nama Produk</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3 text-right">Harga Beli</th>
                        <th class="px-4 py-3 text-right">Harga Jual</th>
                        <th class="px-4 py-3 text-center">Sisa Stok</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="9" class="px-5 py-12 text-center text-gray-400">
                                <div class="w-12 h-12 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-2 text-xl text-gray-300">
                                    <i class="fa-solid fa-box-open"></i>
                                </div>
                                <p class="font-medium text-gray-500">Tidak ada data produk yang sesuai.</p>
                                <p class="text-xs text-gray-400 mt-1">Klik "Tambah Barang" untuk menambahkan data barang baru.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($products as $p): 
                            $is_out = ((int)$p['stock'] === 0);
                            $is_critical = (!$is_out && (int)$p['stock'] <= (int)$p['min_stock']);
                        ?>
                            <tr class="hover:bg-gray-50/80 transition">
                                <td class="px-4 py-3.5 text-center font-medium text-gray-400"><?= $no++; ?></td>
                                <td class="px-4 py-3.5 font-mono text-xs font-semibold text-gray-900">
                                    <?= htmlspecialchars($p['sku']); ?>
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-gray-900">
                                    <?= htmlspecialchars($p['name']); ?>
                                    <span class="block text-[11px] font-normal text-gray-400">Satuan: <?= htmlspecialchars($p['unit']); ?></span>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-gray-600">
                                    <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700">
                                        <?= htmlspecialchars($p['category_name'] ?? 'Tanpa Kategori'); ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono text-xs text-gray-600">
                                    <?= formatRupiah($p['purchase_price']); ?>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono text-xs font-semibold text-gray-900">
                                    <?= formatRupiah($p['selling_price']); ?>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="font-bold text-sm <?= $is_out ? 'text-red-600' : ($is_critical ? 'text-amber-600' : 'text-emerald-700'); ?>">
                                        <?= (int)$p['stock']; ?>
                                    </span>
                                    <span class="text-[10px] text-gray-400 block">Min: <?= (int)$p['min_stock']; ?></span>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <?php if ($is_out): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-700">
                                            Habis
                                        </span>
                                    <?php elseif ($is_critical): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700">
                                            Kritis
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700">
                                            Aman
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="<?= BASE_URL; ?>/modules/products/edit.php?id=<?= $p['id']; ?>" class="p-1.5 text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded-md transition" title="Edit Barang">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                        <a href="<?= BASE_URL; ?>/modules/products/delete.php?id=<?= $p['id']; ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus barang \'<?= htmlspecialchars(addslashes($p['name'])); ?>\' (SKU: <?= $p['sku']; ?>)?');" class="p-1.5 text-red-600 hover:text-red-800 hover:bg-red-50 rounded-md transition" title="Hapus Barang">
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
            <span>Menampilkan <strong><?= count($products); ?></strong> barang</span>
            <span>Master Data Tahap 2</span>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
