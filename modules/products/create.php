<?php
/**
 * Tambah Barang Baru - Tahap 2
 */
$page_title = 'Tambah Barang';
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin', 'gudang']);

require_once __DIR__ . '/../../config/database.php';

// Ambil daftar kategori
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

// Auto-generate saran SKU
$max_id = (int)$pdo->query("SELECT MAX(id) FROM products")->fetchColumn();
$default_sku = 'PRD-' . str_pad($max_id + 1, 3, '0', STR_PAD_LEFT);

$error = '';
$sku = $default_sku;
$name = '';
$category_id = '';
$unit = 'Pcs';
$purchase_price = 0;
$selling_price = 0;
$stock = 0;
$min_stock = 5;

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
        // Cek duplikasi SKU
        $stmt_check = $pdo->prepare("SELECT id FROM products WHERE sku = :sku");
        $stmt_check->execute(['sku' => $sku]);
        if ($stmt_check->fetch()) {
            $error = "Kode SKU '{$sku}' sudah terdaftar! Gunakan kode SKU lain.";
        } else {
            $stmt_insert = $pdo->prepare("
                INSERT INTO products 
                (sku, name, category_id, unit, purchase_price, selling_price, stock, min_stock) 
                VALUES 
                (:sku, :name, :category_id, :unit, :purchase_price, :selling_price, :stock, :min_stock)
            ");
            $success = $stmt_insert->execute([
                'sku' => $sku,
                'name' => $name,
                'category_id' => $category_id,
                'unit' => $unit,
                'purchase_price' => $purchase_price,
                'selling_price' => $selling_price,
                'stock' => $stock,
                'min_stock' => $min_stock
            ]);

            if ($success) {
                set_flash('success', "Barang '{$name}' (SKU: {$sku}) berhasil ditambahkan ke inventaris!");
                header('Location: ' . BASE_URL . '/modules/products/index.php');
                exit;
            } else {
                $error = 'Gagal menyimpan data barang ke database!';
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
            <h1 class="text-xl font-bold text-gray-900">Tambah Data Barang</h1>
            <p class="text-xs text-gray-500">Pendaftaran Produk Stok Inventaris Baru &bull; Tahap 2</p>
        </div>
    </div>

    <?php if (empty($categories)): ?>
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 flex items-center justify-between">
            <div class="flex items-center gap-2 text-sm">
                <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
                <span>Belum ada data kategori! Anda harus menambahkan kategori terlebih dahulu sebelum input barang.</span>
            </div>
            <a href="<?= BASE_URL; ?>/modules/categories/create.php" class="px-3 py-1.5 bg-amber-600 text-white text-xs font-semibold rounded-lg hover:bg-amber-700 transition">
                + Buat Kategori
            </a>
        </div>
    <?php endif; ?>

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
                    <input type="text" id="sku" name="sku" required value="<?= htmlspecialchars($sku); ?>" placeholder="Contoh: PRD-001" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                    <span class="text-[11px] text-gray-400 mt-1 block">Dapat diubah atau dibiarkan sesuai kode otomatis.</span>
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
                <input type="text" id="name" name="name" required value="<?= htmlspecialchars($name); ?>" placeholder="Contoh: Minyak Goreng Bimoli 2 Liter, Kertas HVS A4 70gr..." class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <!-- Satuan -->
                <div>
                    <label for="unit" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        Satuan Produk <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="unit" name="unit" list="unit-suggestions" required value="<?= htmlspecialchars($unit); ?>" placeholder="Pcs, Box..." class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                    <datalist id="unit-suggestions">
                        <?php foreach ($common_units as $u): ?>
                            <option value="<?= $u; ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <!-- Stok Awal -->
                <div>
                    <label for="stock" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        Jumlah Stok Awal
                    </label>
                    <input type="number" id="stock" name="stock" min="0" required value="<?= (int)$stock; ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                </div>

                <!-- Batas Minimum Stok -->
                <div>
                    <label for="min_stock" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        Batas Min. Stok (Alert)
                    </label>
                    <input type="number" id="min_stock" name="min_stock" min="0" required value="<?= (int)$min_stock; ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                    <span class="text-[10px] text-gray-400 mt-0.5 block">Peringatan saat stok &le; angka ini.</span>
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
                        <input type="number" step="100" id="purchase_price" name="purchase_price" min="0" required value="<?= (float)$purchase_price; ?>" placeholder="0" class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                    </div>
                </div>

                <div>
                    <label for="selling_price" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        Harga Jual Konsumen (Rp)
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-xs font-semibold text-gray-400">Rp</span>
                        <input type="number" step="100" id="selling_price" name="selling_price" min="0" required value="<?= (float)$selling_price; ?>" placeholder="0" class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                <a href="<?= BASE_URL; ?>/modules/products/index.php" class="px-4 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-100 rounded-xl transition">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-md shadow-blue-500/20 transition flex items-center gap-2">
                    <i class="fa-solid fa-save"></i>
                    <span>Simpan Data Barang</span>
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
