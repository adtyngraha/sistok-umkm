<?php
/**
 * Detail & Cetak Bukti Transaksi Barang Masuk - Tahap 3
 */
$page_title = 'Detail Barang Masuk';
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin', 'gudang']);

require_once __DIR__ . '/../../config/database.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . '/modules/stock_in/index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT si.*, s.name AS supplier_name, s.phone AS supplier_phone, s.address AS supplier_address, u.name AS user_name
    FROM stock_in si
    JOIN suppliers s ON si.supplier_id = s.id
    JOIN users u ON si.user_id = u.id
    WHERE si.id = :id
");
$stmt->execute(['id' => $id]);
$trx = $stmt->fetch();

if (!$trx) {
    set_flash('error', 'Data transaksi barang masuk tidak ditemukan!');
    header('Location: ' . BASE_URL . '/modules/stock_in/index.php');
    exit;
}

$stmt_det = $pdo->prepare("
    SELECT sid.*, p.sku, p.name AS product_name, p.unit
    FROM stock_in_details sid
    JOIN products p ON sid.product_id = p.id
    WHERE sid.stock_in_id = :id
    ORDER BY sid.id ASC
");
$stmt_det->execute(['id' => $id]);
$details = $stmt_det->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="max-w-4xl mx-auto space-y-6">
    <!-- Action Bar (Disembunyikan saat cetak) -->
    <div class="flex items-center justify-between print:hidden">
        <div class="flex items-center gap-3">
            <a href="<?= BASE_URL; ?>/modules/stock_in/index.php" class="p-2 text-gray-500 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-xl font-bold text-gray-900">Bukti Penerimaan Barang (Inbound)</h1>
                <p class="text-xs text-gray-500">Faktur: <?= htmlspecialchars($trx['invoice_number']); ?></p>
            </div>
        </div>
        <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white text-xs font-semibold rounded-xl shadow-sm transition">
            <i class="fa-solid fa-print"></i>
            <span>Cetak Bukti Penerimaan</span>
        </button>
    </div>

    <!-- Dokumen Faktur -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 print:shadow-none print:border-0 print:p-0">
        <div class="flex flex-col sm:flex-row justify-between items-start border-b border-gray-200 pb-6 mb-6 gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-900"><?= APP_NAME; ?></h2>
                <p class="text-xs text-gray-500"><?= APP_TAGLINE; ?></p>
                <p class="text-xs font-semibold text-emerald-700 mt-2 uppercase tracking-wider">Bukti Penerimaan Barang Masuk</p>
            </div>
            <div class="sm:text-right">
                <div class="text-xs text-gray-400 uppercase font-semibold">Nomor Faktur</div>
                <div class="text-lg font-bold font-mono text-gray-900"><?= htmlspecialchars($trx['invoice_number']); ?></div>
                <div class="text-xs text-gray-500 mt-1">Tanggal: <strong><?= formatTanggal($trx['transaction_date']); ?></strong></div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-6 text-sm">
            <div class="bg-gray-50 p-4 rounded-lg border border-gray-100">
                <div class="text-xs font-bold text-gray-400 uppercase mb-1">Dari Mitra Supplier</div>
                <div class="font-bold text-gray-900"><?= htmlspecialchars($trx['supplier_name']); ?></div>
                <div class="text-xs text-gray-600 mt-0.5">Telp: <?= htmlspecialchars($trx['supplier_phone']); ?></div>
                <?php if (!empty($trx['supplier_address'])): ?>
                    <div class="text-xs text-gray-500 mt-0.5"><?= htmlspecialchars($trx['supplier_address']); ?></div>
                <?php endif; ?>
            </div>
            <div class="bg-gray-50 p-4 rounded-lg border border-gray-100">
                <div class="text-xs font-bold text-gray-400 uppercase mb-1">Informasi Pencatatan</div>
                <div class="text-xs text-gray-700">Petugas Input: <strong><?= htmlspecialchars($trx['user_name']); ?></strong></div>
                <div class="text-xs text-gray-700 mt-1">Waktu Rekam: <?= date('d/m/Y H:i', strtotime($trx['created_at'])); ?> WIB</div>
                <div class="text-xs text-gray-600 mt-1">Catatan: <?= htmlspecialchars($trx['notes'] ?: '-'); ?></div>
            </div>
        </div>

        <div class="overflow-x-auto mb-6">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="border-y border-gray-200 bg-gray-50 text-xs uppercase text-gray-600">
                        <th class="px-4 py-3 w-12 text-center">No</th>
                        <th class="px-4 py-3">SKU</th>
                        <th class="px-4 py-3">Nama Barang</th>
                        <th class="px-4 py-3 text-center">Qty</th>
                        <th class="px-4 py-3 text-right">Harga Beli</th>
                        <th class="px-4 py-3 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php $no = 1; $total_qty = 0; foreach ($details as $d): $total_qty += (int)$d['quantity']; ?>
                        <tr>
                            <td class="px-4 py-3 text-center text-gray-400"><?= $no++; ?></td>
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-gray-800"><?= htmlspecialchars($d['sku']); ?></td>
                            <td class="px-4 py-3 font-medium text-gray-900"><?= htmlspecialchars($d['product_name']); ?></td>
                            <td class="px-4 py-3 text-center font-semibold text-emerald-700">+<?= (int)$d['quantity']; ?> <?= htmlspecialchars($d['unit']); ?></td>
                            <td class="px-4 py-3 text-right font-mono text-xs"><?= formatRupiah($d['purchase_price']); ?></td>
                            <td class="px-4 py-3 text-right font-mono text-xs font-semibold text-gray-900"><?= formatRupiah($d['subtotal']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-gray-200 bg-gray-50 font-bold">
                        <td colspan="3" class="px-4 py-3 text-right text-xs uppercase text-gray-600">Total Item &amp; Pembelian</td>
                        <td class="px-4 py-3 text-center text-sm text-emerald-700"><?= $total_qty; ?> Unit</td>
                        <td></td>
                        <td class="px-4 py-3 text-right font-mono text-base text-gray-900"><?= formatRupiah($trx['total_amount']); ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="pt-6 border-t border-gray-100 flex justify-between text-xs text-gray-500">
            <div>Status: <span class="font-semibold text-emerald-700">Stok Berhasil Diterima &amp; Ditambahkan</span></div>
            <div>Dicetak pada: <?= date('d/m/Y H:i'); ?> WIB</div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
