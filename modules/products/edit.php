<?php
/**
 * Edit Data Barang - Tahap 2
 */
$page_title = 'Edit Data Barang';
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin', 'gudang']);

require_once __DIR__ . '/../../config/database.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . '/modules/products/index.php');
    exit;
}

// Ambil data produk
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
$stmt->execute(['id' => $id]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('error', 'Data barang tidak ditemukan!');
    header('Location: ' . BASE_URL . '/modules/products/index.php');
    exit;
}

// Ambil list kategori
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

$error = '';
$sku = $product['sku'];
$name = $product['name'];
$category_id = $product['category_id'];
$unit = $product['unit'];
$purchase_price = $product['purchase_price'];
$selling_price = $product['selling_price'];
$stock = $product['stock'];
$min_stock = $product['min_stock'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sku = strtoupper(trim($_POST['sku'] ?? ''));
    $name = trim($_POST['name'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $unit = trim($_POST['unit'] ?? 'Pcs');
    $purchase_price = (float)($_POST['purchase_price'] ?? 0);
    $selling_price = (float)($_POST['selling_price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $min_stock = (int)($_POST['min_stock'] ?? 5);

    // Validasi
    if ($sku === '' || $name === '' || $category_id <= 0 || $unit === '') {
        $error = 'Kode SKU, Nama Barang, Kategori, dan Satuan wajib diisi!';
    } elseif ($purchase_price < 0 || $selling_price < 0) {
        $error = 'Harga beli dan harga jual tidak boleh bernilai negatif!';
    } elseif ($stock < 0 || $min_stock < 0) {
        $error = 'Jumlah stok dan batas minimum stok tidak boleh negatif!';
    } else {
        // Cek duplikasi SKU untuk produk lain
        $stmt_check = $pdo->prepare("SELECT id FROM products WHERE sku = :sku AND id != :id");
        $stmt_check->execute(['sku' => $sku, 'id' => $id]);
        if ($stmt_check->fetch()) {
            $error = "Kode SKU '{$sku}' sudah digunakan oleh barang lain!";
        } else {
            $stmt_update = $pdo->prepare("
                UPDATE products 
                SET sku = :sku, name = :name, category_id = :category_id, unit = :unit,
                    purchase_price = :purchase_price, selling_price = :selling_price, 
                    stock = :stock, min_stock = :min_stock 
                WHERE id = :id
            ");
            $success = $stmt_update->execute([
                'sku' => $sku,
                'name' => $name,
                'category_id' => $category_id,
                'unit' => $unit,
                'purchase_price' => $purchase_price,
                'selling_price' => $selling_price,
                'stock' => $stock,
                'min_stock' => $min_stock,
                'id' => $id
            ]);

            if ($success) {
                set_flash('success', "Data barang '{$name}' (SKU: {$sku}) berhasil diperbarui!");
                header('Location: ' . BASE_URL . '/modules/products/index.php');
                exit;
            } else {
                $error = 'Gagal memperbarui data barang!';
            }
        }
    }
}

$common_units = ['Pcs', 'Box', 'Dus', 'Pack', 'Botol', 'Karung', 'Rim', 'Kg', 'Liter', 'Butir', 'Roll', 'Unit'];

include __DIR__ . '/../../includes/header.php';
?>

<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center gap-3">
        <a href="<?= BASE_URL; ?>/modules/products/index.php" class="p-2 text-gray-500 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
            <h1 class="text-xl font-bold text-gray-900">Edit Data Barang</h1>
            <p class="text-xs text-gray-500">ID: #<?= $product['id']; ?> &bull; SKU: <?= htmlspecialchars($product['sku']); ?></p>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <?php if (!empty($error)): ?>
            <div class="mb-5 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm flex items-center gap-2">
                <i class="fa-solid fa-circle-exclamation flex-shrink-0"></i>
                <span><?= htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <!-- Kode SKU -->
                <div>
                    <label for="sku" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        Kode SKU (Kode Unik) <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="sku" name="sku" required value="<?= htmlspecialchars($sku); ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                </div>

                <!-- Kategori -->
                <div>
                    <label for="category_id" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        Kategori Barang <span class="text-red-500">*</span>
                    </label>
                    <select id="category_id" name="category_id" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id']; ?>" <?= (int)$category_id === (int)$cat['id'] ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Nama Barang -->
            <div>
                <label for="name" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                    Nama Lengkap Produk <span class="text-red-500">*</span>
                </label>
                <input type="text" id="name" name="name" required value="<?= htmlspecialchars($name); ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <!-- Satuan -->
                <div>
                    <label for="unit" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        Satuan Produk <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="unit" name="unit" list="unit-suggestions" required value="<?= htmlspecialchars($unit); ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                    <datalist id="unit-suggestions">
                        <?php foreach ($common_units as $u): ?>
                            <option value="<?= $u; ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <!-- Stok -->
                <div>
                    <label for="stock" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        Jumlah Stok Fisik
                    </label>
                    <input type="number" id="stock" name="stock" min="0" required value="<?= (int)$stock; ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                </div>

                <!-- Batas Minimum Stok -->
                <div>
                    <label for="min_stock" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        Batas Min. Stok (Alert)
                    </label>
                    <input type="number" id="min_stock" name="min_stock" min="0" required value="<?= (int)$min_stock; ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                </div>
            </div>

            <!-- Penetapan Harga -->
            <div class="pt-4 border-t border-gray-100 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="purchase_price" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        Harga Beli / Kulakan (Rp)
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-xs font-semibold text-gray-400">Rp</span>
                        <input type="number" step="100" id="purchase_price" name="purchase_price" min="0" required value="<?= (float)$purchase_price; ?>" class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                    </div>
                </div>

                <div>
                    <label for="selling_price" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        Harga Jual Konsumen (Rp)
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-xs font-semibold text-gray-400">Rp</span>
                        <input type="number" step="100" id="selling_price" name="selling_price" min="0" required value="<?= (float)$selling_price; ?>" class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                <a href="<?= BASE_URL; ?>/modules/products/index.php" class="px-4 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-100 rounded-xl transition">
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
