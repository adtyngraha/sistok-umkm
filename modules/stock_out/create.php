<?php
/**
 * Buat Transaksi Barang Keluar / Kasir (Multi-Item + Proteksi Stok Minus) - Tahap 3
 */
$page_title = 'Buat Transaksi Penjualan';
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin', 'kasir']);

require_once __DIR__ . '/../../config/database.php';

// Ambil produk (prioritaskan yang memiliki stok > 0 untuk pilihan aktif)
$products = $pdo->query("SELECT id, sku, name, unit, selling_price, stock FROM products ORDER BY name ASC")->fetchAll();
$available_count = 0;
foreach ($products as $p) {
    if ((int)$p['stock'] > 0) $available_count++;
}

// Generate nomor nota otomatis: OUT-YYYYMMDD-XXX
$today_prefix = 'OUT-' . date('Ymd') . '-';
$stmt_seq = $pdo->prepare("SELECT COUNT(*) FROM stock_out WHERE invoice_number LIKE :prefix");
$stmt_seq->execute(['prefix' => $today_prefix . '%']);
$seq = (int)$stmt_seq->fetchColumn() + 1;
$default_invoice = $today_prefix . str_pad($seq, 3, '0', STR_PAD_LEFT);

$error = '';
$invoice_number = $default_invoice;
$customer_name = 'Umum';
$transaction_date = date('Y-m-d');
$notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $invoice_number = strtoupper(trim($_POST['invoice_number'] ?? ''));
    $customer_name = trim($_POST['customer_name'] ?? 'Umum') ?: 'Umum';
    $transaction_date = trim($_POST['transaction_date'] ?? date('Y-m-d'));
    $notes = trim($_POST['notes'] ?? '');

    $product_ids = $_POST['product_id'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    $prices = $_POST['selling_price'] ?? [];

    if ($invoice_number === '' || $transaction_date === '') {
        $error = 'Nomor Nota dan Tanggal Transaksi wajib diisi!';
    } elseif (!is_array($product_ids) || count($product_ids) === 0) {
        $error = 'Minimal harus ada 1 barang yang dijual!';
    } else {
        // Kumpulkan baris item yang valid
        $items = [];
        foreach ($product_ids as $idx => $pid) {
            $pid = (int)$pid;
            $qty = (int)($quantities[$idx] ?? 0);
            $price = (float)($prices[$idx] ?? 0);
            if ($pid > 0 && $qty > 0 && $price >= 0) {
                $items[] = [
                    'product_id' => $pid,
                    'quantity' => $qty,
                    'selling_price' => $price,
                    'subtotal' => $qty * $price
                ];
            }
        }

        if (empty($items)) {
            $error = 'Pastikan minimal satu barang dipilih dengan jumlah (Qty) lebih dari 0!';
        } else {
            try {
                $pdo->beginTransaction();

                // Cek duplikasi nomor nota
                $stmt_dup = $pdo->prepare("SELECT id FROM stock_out WHERE invoice_number = :inv");
                $stmt_dup->execute(['inv' => $invoice_number]);
                if ($stmt_dup->fetch()) {
                    throw new Exception("Nomor nota '{$invoice_number}' sudah terdaftar! Silakan gunakan nomor nota lain.");
                }

                $total_amount = 0;
                foreach ($items as $it) {
                    $total_amount += $it['subtotal'];
                }

                // Insert Header Transaksi Barang Keluar
                $stmt_out = $pdo->prepare("
                    INSERT INTO stock_out (invoice_number, customer_name, user_id, transaction_date, notes, total_amount)
                    VALUES (:invoice_number, :customer_name, :user_id, :transaction_date, :notes, :total_amount)
                ");
                $stmt_out->execute([
                    'invoice_number' => $invoice_number,
                    'customer_name' => $customer_name,
                    'user_id' => $_SESSION['user_id'],
                    'transaction_date' => $transaction_date,
                    'notes' => $notes,
                    'total_amount' => $total_amount
                ]);
                $stock_out_id = (int)$pdo->lastInsertId();

                // Lock row produk, validasi proteksi stok minus, simpan detail & kurangi stok
                $stmt_lock = $pdo->prepare("SELECT id, name, sku, stock, unit FROM products WHERE id = :id FOR UPDATE");
                $stmt_detail = $pdo->prepare("
                    INSERT INTO stock_out_details (stock_out_id, product_id, quantity, selling_price, subtotal)
                    VALUES (:stock_out_id, :product_id, :quantity, :selling_price, :subtotal)
                ");
                $stmt_deduct = $pdo->prepare("UPDATE products SET stock = stock - :qty WHERE id = :id");

                foreach ($items as $it) {
                    $stmt_lock->execute(['id' => $it['product_id']]);
                    $prod = $stmt_lock->fetch();
                    if (!$prod) {
                        throw new Exception("Produk dengan ID {$it['product_id']} tidak ditemukan.");
                    }

                    // PROTEKSI STOK MINUS
                    if ((int)$prod['stock'] < $it['quantity']) {
                        throw new Exception("Stok '{$prod['name']}' ({$prod['sku']}) tidak mencukupi! Tersedia: {$prod['stock']} {$prod['unit']}, diminta: {$it['quantity']} {$prod['unit']}.");
                    }

                    $stmt_detail->execute([
                        'stock_out_id' => $stock_out_id,
                        'product_id' => $it['product_id'],
                        'quantity' => $it['quantity'],
                        'selling_price' => $it['selling_price'],
                        'subtotal' => $it['subtotal']
                    ]);

                    $stmt_deduct->execute([
                        'qty' => $it['quantity'],
                        'id' => $it['product_id']
                    ]);
                }

                $pdo->commit();
                set_flash('success', "Transaksi Penjualan '{$invoice_number}' berhasil disimpan! Stok otomatis berkurang.");
                header('Location: ' . BASE_URL . '/modules/stock_out/detail.php?id=' . $stock_out_id);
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
        <a href="<?= BASE_URL; ?>/modules/stock_out/index.php" class="p-2 text-gray-500 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
            <h1 class="text-xl font-bold text-gray-900">Buat Transaksi Penjualan / Barang Keluar</h1>
            <p class="text-xs text-gray-500">Kasir &amp; Outbound &bull; Proteksi stok minus aktif</p>
        </div>
    </div>

    <?php if ($available_count === 0): ?>
        <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 flex items-center gap-2 text-sm">
            <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
            <span>Belum ada barang dengan stok tersedia (&gt; 0). Silakan minta Staff Gudang atau Admin untuk menambahkan stok barang terlebih dahulu.</span>
        </div>
    <?php endif; ?>

    <form action="" method="POST" class="space-y-6" id="stock-out-form">
        <?php if (!empty($error)): ?>
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm flex items-center gap-2">
                <i class="fa-solid fa-circle-exclamation flex-shrink-0"></i>
                <span><?= htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <!-- Header Nota -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-4">
            <h2 class="text-xs font-bold text-gray-500 uppercase tracking-wider border-b border-gray-100 pb-2">Informasi Nota Penjualan</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label for="invoice_number" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        No. Nota / Struk <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="invoice_number" name="invoice_number" required value="<?= htmlspecialchars($invoice_number); ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                </div>
                <div>
                    <label for="customer_name" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        Nama Pelanggan / Pembeli
                    </label>
                    <input type="text" id="customer_name" name="customer_name" value="<?= htmlspecialchars($customer_name); ?>" placeholder="Umum" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                </div>
                <div>
                    <label for="transaction_date" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">
                        Tanggal Transaksi <span class="text-red-500">*</span>
                    </label>
                    <input type="date" id="transaction_date" name="transaction_date" required value="<?= htmlspecialchars($transaction_date); ?>" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                </div>
            </div>
            <div>
                <label for="notes" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Catatan (Opsional)</label>
                <input type="text" id="notes" name="notes" value="<?= htmlspecialchars($notes); ?>" placeholder="Contoh: Pembayaran tunai / QRIS..." class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
            </div>
        </div>

        <!-- Daftar Item Penjualan -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <h2 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Keranjang Barang Keluar</h2>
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
                            <th class="px-3 py-2.5 w-24 text-center">Stok</th>
                            <th class="px-3 py-2.5 w-28 text-center">Qty Jual</th>
                            <th class="px-3 py-2.5 w-40 text-right">Harga Jual (Rp)</th>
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
                <div class="text-xs text-gray-500 flex items-center gap-2">
                    <i class="fa-solid fa-shield-halved text-blue-600"></i>
                    <span>Sistem otomatis mencegah penjualan melebihi jumlah stok tersedia.</span>
                </div>
                <div class="text-right">
                    <div class="text-xs text-gray-500 uppercase font-semibold">Total Pembayaran</div>
                    <div class="text-2xl font-bold text-blue-700 font-mono" id="grand-total">Rp 0</div>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="<?= BASE_URL; ?>/modules/stock_out/index.php" class="px-5 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-100 rounded-xl transition">Batal</a>
            <button type="submit" <?= $available_count === 0 ? 'disabled' : ''; ?> class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-semibold rounded-xl shadow-md shadow-blue-500/20 transition flex items-center gap-2">
                <i class="fa-solid fa-cash-register"></i>
                <span>Proses &amp; Cetak Nota</span>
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
        'selling_price' => (float)$p['selling_price'],
        'stock' => (int)$p['stock'],
    ];
}, $products)); ?>;

function formatRupiahJS(angka) {
    return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
}

function escapeHtml(str) {
    return String(str).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

function buildProductOptions() {
    let html = '<option value="">-- Pilih Barang --</option>';
    productsData.forEach(p => {
        const disabled = p.stock <= 0 ? 'disabled' : '';
        const labelStok = p.stock <= 0 ? 'Stok Habis' : `Stok: ${p.stock} ${escapeHtml(p.unit)}`;
        html += `<option value="${p.id}" data-price="${p.selling_price}" data-stock="${p.stock}" data-unit="${escapeHtml(p.unit)}" ${disabled}>${p.sku} - ${escapeHtml(p.name)} (${labelStok})</option>`;
    });
    return html;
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
        <td class="px-3 py-2.5 text-center text-xs font-semibold text-gray-500 stock-badge">-</td>
        <td class="px-3 py-2.5">
            <input type="number" name="quantity[]" min="1" value="1" required oninput="validateAndRecalc(this)" class="qty-input w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm text-center focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
        </td>
        <td class="px-3 py-2.5">
            <input type="number" name="selling_price[]" min="0" step="100" value="0" required oninput="recalcRow(this)" class="price-input w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm text-right font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white">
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
    const opt = selectEl.options[selectEl.selectedIndex];
    const price = parseFloat(opt.getAttribute('data-price') || 0);
    const stock = parseInt(opt.getAttribute('data-stock') || 0, 10);
    const unit = opt.getAttribute('data-unit') || '';

    row.querySelector('.price-input').value = price;
    const qtyInput = row.querySelector('.qty-input');
    const stockBadge = row.querySelector('.stock-badge');

    if (selectEl.value) {
        qtyInput.max = stock;
        if (parseInt(qtyInput.value || 1, 10) > stock) {
            qtyInput.value = stock > 0 ? stock : 1;
        }
        stockBadge.innerHTML = `<span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700">${stock} ${escapeHtml(unit)}</span>`;
    } else {
        qtyInput.removeAttribute('max');
        stockBadge.textContent = '-';
    }
    recalcRow(selectEl);
}

function validateAndRecalc(qtyEl) {
    const row = qtyEl.closest('tr');
    const maxAttr = qtyEl.getAttribute('max');
    if (maxAttr !== null) {
        const maxStock = parseInt(maxAttr, 10);
        const val = parseInt(qtyEl.value || 0, 10);
        if (val > maxStock) {
            alert(`Jumlah melebihi stok tersedia (${maxStock})!`);
            qtyEl.value = maxStock;
        }
    }
    recalcRow(qtyEl);
}

function recalcRow(el) {
    const row = el.closest('tr');
    const qty = parseFloat(row.querySelector('.qty-input').value || 0);
    const price = parseFloat(row.querySelector('.price-input').value || 0);
    row.querySelector('.subtotal-cell').textContent = formatRupiahJS(qty * price);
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
