<?php
/**
 * Catat Transaksi Barang Masuk (Multi-Item + Auto Update Stok) - Tahap 3
 */
$page_title = 'Catat Barang Masuk';
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin', 'gudang']);

require_once __DIR__ . '/../../config/database.php';

// Ambil data supplier & produk
$suppliers = $pdo->query("SELECT id, name FROM suppliers ORDER BY name ASC")->fetchAll();
$products = $pdo->query("SELECT id, sku, name, unit, purchase_price, stock FROM products ORDER BY name ASC")->fetchAll();

// Generate nomor faktur otomatis: IN-YYYYMMDD-XXX
$today_prefix = 'IN-' . date('Ymd') . '-';
$stmt_seq = $pdo->prepare("SELECT COUNT(*) FROM stock_in WHERE invoice_number LIKE :prefix");
$stmt_seq->execute(['prefix' => $today_prefix . '%']);
$seq = (int)$stmt_seq->fetchColumn() + 1;
$default_invoice = $today_prefix . str_pad($seq, 3, '0', STR_PAD_LEFT);

$error = '';
$invoice_number = $default_invoice;
$supplier_id = '';
$transaction_date = date('Y-m-d');
$notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $invoice_number = strtoupper(trim($_POST['invoice_number'] ?? ''));
    $supplier_id = (int)($_POST['supplier_id'] ?? 0);
    $transaction_date = trim($_POST['transaction_date'] ?? date('Y-m-d'));
    $notes = trim($_POST['notes'] ?? '');
    $update_master_price = isset($_POST['update_master_price']);

    $product_ids = $_POST['product_id'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    $prices = $_POST['purchase_price'] ?? [];

    if ($invoice_number === '' || $supplier_id <= 0 || $transaction_date === '') {
        $error = 'Nomor Faktur, Supplier, dan Tanggal Transaksi wajib diisi!';
    } elseif (!is_array($product_ids) || count($product_ids) === 0) {
        $error = 'Minimal harus ada 1 barang yang dimasukkan!';
    } else {
        // Kumpulkan & validasi baris item
        $items = [];
        foreach ($product_ids as $idx => $pid) {
            $pid = (int)$pid;
            $qty = (int)($quantities[$idx] ?? 0);
            $price = (float)($prices[$idx] ?? 0);
            if ($pid > 0 && $qty > 0 && $price >= 0) {
                $items[] = [
                    'product_id' => $pid,
                    'quantity' => $qty,
                    'purchase_price' => $price,
                    'subtotal' => $qty * $price
                ];
            }
        }

        if (empty($items)) {
            $error = 'Pastikan minimal satu baris barang dipilih dengan jumlah (Qty) lebih dari 0!';
        } else {
            try {
                $pdo->beginTransaction();

                // Cek duplikasi nomor faktur
                $stmt_dup = $pdo->prepare("SELECT id FROM stock_in WHERE invoice_number = :inv");
                $stmt_dup->execute(['inv' => $invoice_number]);
                if ($stmt_dup->fetch()) {
                    throw new Exception("Nomor faktur '{$invoice_number}' sudah terdaftar! Silakan gunakan nomor faktur lain.");
                }

                $total_amount = 0;
                foreach ($items as $it) {
                    $total_amount += $it['subtotal'];
                }

                // Insert Header Transaksi Barang Masuk
                $stmt_in = $pdo->prepare("
                    INSERT INTO stock_in (invoice_number, supplier_id, user_id, transaction_date, notes, total_amount)
                    VALUES (:invoice_number, :supplier_id, :user_id, :transaction_date, :notes, :total_amount)
                ");
                $stmt_in->execute([
                    'invoice_number' => $invoice_number,
                    'supplier_id' => $supplier_id,
                    'user_id' => $_SESSION['user_id'],
                    'transaction_date' => $transaction_date,
                    'notes' => $notes,
                    'total_amount' => $total_amount
                ]);
                $stock_in_id = (int)$pdo->lastInsertId();

                // Insert Detail & Tambah Stok Produk
                $stmt_detail = $pdo->prepare("
                    INSERT INTO stock_in_details (stock_in_id, product_id, quantity, purchase_price, subtotal)
                    VALUES (:stock_in_id, :product_id, :quantity, :purchase_price, :subtotal)
                ");
                $stmt_upd_stock = $pdo->prepare("
                    UPDATE products SET stock = stock + :qty WHERE id = :id
                ");
                $stmt_upd_stock_price = $pdo->prepare("
                    UPDATE products SET stock = stock + :qty, purchase_price = :price WHERE id = :id
                ");
                $stmt_check_prod = $pdo->prepare("SELECT id FROM products WHERE id = :id FOR UPDATE");

                foreach ($items as $it) {
                    $stmt_check_prod->execute(['id' => $it['product_id']]);
                    if (!$stmt_check_prod->fetch()) {
                        throw new Exception("Produk dengan ID {$it['product_id']} tidak ditemukan.");
                    }

                    $stmt_detail->execute([
                        'stock_in_id' => $stock_in_id,
                        'product_id' => $it['product_id'],
                        'quantity' => $it['quantity'],
                        'purchase_price' => $it['purchase_price'],
                        'subtotal' => $it['subtotal']
                    ]);

                    if ($update_master_price) {
                        $stmt_upd_stock_price->execute([
                            'qty' => $it['quantity'],
                            'price' => $it['purchase_price'],
                            'id' => $it['product_id']
                        ]);
                    } else {
                        $stmt_upd_stock->execute([
                            'qty' => $it['quantity'],
                            'id' => $it['product_id']
                        ]);
                    }
                }

                $pdo->commit();
                set_flash('success', "Transaksi Barang Masuk '{$invoice_number}' berhasil disimpan! Stok barang otomatis bertambah.");
                header('Location: ' . BASE_URL . '/modules/stock_in/detail.php?id=' . $stock_in_id);
                exit;
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = $e->getMessage();
            }
        }
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex items-center gap-3">
        <a href="<?= BASE_URL; ?>/modules/stock_in/index.php" class="p-2 text-gray-500 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
            <h1 class="text-xl font-bold text-gray-900">Catat Transaksi Barang Masuk</h1>
            <p class="text-xs text-gray-500">Restock Barang dari Mitra Supplier &bull; Stok bertambah otomatis</p>
        </div>
    </div>

    <?php if (empty($suppliers) || empty($products)): ?>
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-sm">
                <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
                <span>
                    <?php if (empty($suppliers)): ?>
                        Data Supplier masih kosong! Tambahkan supplier terlebih dahulu.
                    <?php else: ?>
                        Data Barang masih kosong! Tambahkan master barang terlebih dahulu.
                    <?php endif; ?>
                </span>
            </div>
            <div class="flex gap-2">
                <?php if (empty($suppliers)): ?>
                    <a href="<?= BASE_URL; ?>/modules/suppliers/create.php" class="px-3 py-1.5 bg-amber-600 text-white text-xs font-semibold rounded-lg hover:bg-amber-700 transition">+ Tambah Supplier</a>
                <?php endif; ?>
                <?php if (empty($products)): ?>
                    <a href="<?= BASE_URL; ?>/modules/products/create.php" class="px-3 py-1.5 bg-blue-600 text-white text-xs font-semibold rounded-lg hover:bg-blue-700 transition">+ Tambah Barang</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <form action="" method="POST" class="space-y-6" id="stock-in-form">
        <?php if (!empty($error)): ?>
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm flex items-center gap-2">
                <i class="fa-solid fa-circle-exclamation flex-shrink-0"></i>
                <span><?= htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <!-- Header Faktur -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-4">
            <h2 class="text-xs font-bold text-gray-500 uppercase tracking-wider border-b border-gray-100 pb-2">Informasi Faktur Penerimaan</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="invoice_number" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        No. Faktur / Referensi <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="invoice_number" name="invoice_number" required value="<?= htmlspecialchars($invoice_number); ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                </div>
                <div>
                    <label for="supplier_id" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        Mitra Supplier <span class="text-red-500">*</span>
                    </label>
                    <select id="supplier_id" name="supplier_id" required class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                        <option value="">-- Pilih Supplier --</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= $s['id']; ?>" <?= (int)$supplier_id === (int)$s['id'] ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($s['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="transaction_date" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        Tanggal Masuk <span class="text-red-500">*</span>
                    </label>
                    <input type="date" id="transaction_date" name="transaction_date" required value="<?= htmlspecialchars($transaction_date); ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                </div>
            </div>
            <div>
                <label for="notes" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Catatan (Opsional)</label>
                <input type="text" id="notes" name="notes" value="<?= htmlspecialchars($notes); ?>" placeholder="Contoh: Pengiriman batch pagi, surat jalan #SJ-102..." class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
            </div>
        </div>

        <!-- Daftar Item Barang Masuk -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <h2 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Daftar Barang Diterima</h2>
                <button type="button" onclick="addItemRow()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold rounded-lg transition">
                    <i class="fa-solid fa-plus"></i>
                    <span>Tambah Baris Barang</span>
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm" id="items-table">
                    <thead class="bg-gray-50 text-xs uppercase font-semibold text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="px-3 py-2.5 min-w-[240px]">Produk / Barang</th>
                            <th class="px-3 py-2.5 w-28 text-center">Qty Masuk</th>
                            <th class="px-3 py-2.5 w-40 text-right">Harga Beli (Rp)</th>
                            <th class="px-3 py-2.5 w-40 text-right">Subtotal</th>
                            <th class="px-3 py-2.5 w-12 text-center">Hapus</th>
                        </tr>
                    </thead>
                    <tbody id="items-tbody" class="divide-y divide-gray-100">
                        <!-- Baris diisi oleh JS -->
                    </tbody>
                </table>
            </div>

            <div class="pt-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <label class="inline-flex items-center gap-2 text-xs text-gray-600 cursor-pointer">
                    <input type="checkbox" name="update_master_price" value="1" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    <span>Perbarui harga beli master barang jika berbeda dari faktur ini</span>
                </label>

                <div class="text-right">
                    <div class="text-xs text-gray-500 uppercase font-semibold">Total Pembelian</div>
                    <div class="text-2xl font-bold text-emerald-700 font-mono" id="grand-total">Rp 0</div>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="<?= BASE_URL; ?>/modules/stock_in/index.php" class="px-5 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-100 rounded-xl transition">Batal</a>
            <button type="submit" <?= (empty($suppliers) || empty($products)) ? 'disabled' : ''; ?> class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-sm font-semibold rounded-xl shadow-md shadow-emerald-500/20 transition flex items-center gap-2">
                <i class="fa-solid fa-check-double"></i>
                <span>Simpan &amp; Tambah Stok</span>
            </button>
        </div>
    </form>
</div>

<script>
const productsData = <?= json_encode(array_map(function($p) {
    return [
        'id' => (int)$p['id'],
        'sku' => $p['sku'],
        'name' => $p['name'],
        'unit' => $p['unit'],
        'purchase_price' => (float)$p['purchase_price'],
        'stock' => (int)$p['stock'],
    ];
}, $products)); ?>;

function formatRupiahJS(angka) {
    return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
}

function buildProductOptions() {
    let html = '<option value="">-- Pilih Barang --</option>';
    productsData.forEach(p => {
        html += `<option value="${p.id}" data-price="${p.purchase_price}">${p.sku} - ${escapeHtml(p.name)} (Stok: ${p.stock} ${escapeHtml(p.unit)})</option>`;
    });
    return html;
}

function escapeHtml(str) {
    return String(str).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

function addItemRow() {
    const tbody = document.getElementById('items-tbody');
    const tr = document.createElement('tr');
    tr.className = 'item-row';
    tr.innerHTML = `
        <td class="px-3 py-2.5">
            <select name="product_id[]" required onchange="onProductSelect(this)" class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
                ${buildProductOptions()}
            </select>
        </td>
        <td class="px-3 py-2.5">
            <input type="number" name="quantity[]" min="1" value="1" required oninput="recalcRow(this)" class="qty-input w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm text-center focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
        </td>
        <td class="px-3 py-2.5">
            <input type="number" name="purchase_price[]" min="0" step="100" value="0" required oninput="recalcRow(this)" class="price-input w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm text-right font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
        </td>
        <td class="px-3 py-2.5 text-right font-mono font-semibold text-gray-800 subtotal-cell">Rp 0</td>
        <td class="px-3 py-2.5 text-center">
            <button type="button" onclick="removeRow(this)" class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg transition" title="Hapus Baris">
                <i class="fa-solid fa-trash-can"></i>
            </button>
        </td>
    `;
    tbody.appendChild(tr);
}

function onProductSelect(selectEl) {
    const row = selectEl.closest('tr');
    const selectedOption = selectEl.options[selectEl.selectedIndex];
    const defaultPrice = parseFloat(selectedOption.getAttribute('data-price') || 0);
    row.querySelector('.price-input').value = defaultPrice;
    recalcRow(selectEl);
}

function recalcRow(el) {
    const row = el.closest('tr');
    const qty = parseFloat(row.querySelector('.qty-input').value || 0);
    const price = parseFloat(row.querySelector('.price-input').value || 0);
    const subtotal = qty * price;
    row.querySelector('.subtotal-cell').textContent = formatRupiahJS(subtotal);
    recalcGrandTotal();
}

function recalcGrandTotal() {
    let total = 0;
    document.querySelectorAll('#items-tbody .item-row').forEach(row => {
        const qty = parseFloat(row.querySelector('.qty-input').value || 0);
        const price = parseFloat(row.querySelector('.price-input').value || 0);
        total += (qty * price);
    });
    document.getElementById('grand-total').textContent = formatRupiahJS(total);
}

function removeRow(btn) {
    const tbody = document.getElementById('items-tbody');
    if (tbody.querySelectorAll('.item-row').length > 1) {
        btn.closest('tr').remove();
        recalcGrandTotal();
    } else {
        alert('Minimal harus terdapat 1 baris barang.');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    addItemRow();
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
