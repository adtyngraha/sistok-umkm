<?php
/**
 * Detail & Cetak Nota Penjualan / Barang Keluar - Tahap 3
 */
$page_title = 'Nota Penjualan';
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin', 'kasir']);

require_once __DIR__ . '/../../config/database.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . '/modules/stock_out/index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT so.*, u.name AS user_name
    FROM stock_out so
    JOIN users u ON so.user_id = u.id
    WHERE so.id = :id
");
$stmt->execute(['id' => $id]);
$trx = $stmt->fetch();

if (!$trx) {
    set_flash('error', 'Data transaksi penjualan tidak ditemukan!');
    header('Location: ' . BASE_URL . '/modules/stock_out/index.php');
    exit;
}

$stmt_det = $pdo->prepare("
    SELECT sod.*, p.sku, p.name AS product_name, p.unit
    FROM stock_out_details sod
    JOIN products p ON sod.product_id = p.id
    WHERE sod.stock_out_id = :id
    ORDER BY sod.id ASC
");
$stmt_det->execute(['id' => $id]);
$details = $stmt_det->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="max-w-3xl mx-auto space-y-6">
    <!-- Action Bar -->
    <div class="flex items-center justify-between print:hidden">
        <div class="flex items-center gap-3">
            <a href="<?= BASE_URL; ?>/modules/stock_out/index.php" class="p-2 text-gray-500 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-xl font-bold text-gray-900">Nota Penjualan (Outbound)</h1>
                <p class="text-xs text-gray-500">No. Nota: <?= htmlspecialchars($trx['invoice_number']); ?></p>
            </div>
        </div>
        <div class="flex gap-2">
            <a href="<?= BASE_URL; ?>/modules/stock_out/create.php" class="inline-flex items-center gap-2 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                <i class="fa-solid fa-plus"></i>
                <span>Transaksi Baru</span>
            </a>
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                <i class="fa-solid fa-print"></i>
                <span>Cetak Nota</span>
            </button>
        </div>
    </div>

    <!-- Dokumen Nota -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8 print:shadow-none print:border-0 print:p-0">
        <div class="flex flex-col sm:flex-row justify-between items-start border-b border-gray-200 pb-6 mb-6 gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-900"><?= APP_NAME; ?></h2>
                <p class="text-xs text-gray-500"><?= APP_TAGLINE; ?></p>
                <p class="text-xs font-semibold text-blue-700 mt-2 uppercase tracking-wider">Nota Penjualan Resmi</p>
            </div>
            <div class="sm:text-right">
                <div class="text-xs text-gray-400 uppercase font-semibold">Nomor Nota</div>
                <div class="text-lg font-bold font-mono text-gray-900"><?= htmlspecialchars($trx['invoice_number']); ?></div>
                <div class="text-xs text-gray-500 mt-1">Tanggal: <strong><?= formatTanggal($trx['transaction_date']); ?></strong></div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6 text-xs bg-gray-50 p-4 rounded-lg border border-gray-100">
            <div>
                <div class="text-gray-400 font-bold uppercase mb-1">Kepada Pelanggan</div>
                <div class="text-sm font-bold text-gray-900"><?= htmlspecialchars($trx['customer_name']); ?></div>
                <div class="text-gray-600 mt-1">Catatan: <?= htmlspecialchars($trx['notes'] ?: '-'); ?></div>
            </div>
            <div class="sm:text-right">
                <div class="text-gray-400 font-bold uppercase mb-1">Petugas Kasir</div>
                <div class="text-sm font-semibold text-gray-800"><?= htmlspecialchars($trx['user_name']); ?></div>
                <div class="text-gray-500 mt-1">Waktu: <?= date('d/m/Y H:i', strtotime($trx['created_at'])); ?> WIB</div>
            </div>
        </div>

        <div class="overflow-x-auto mb-6">
            <table class="w-full text-left text-sm border-collapse">
                <thead>
                    <tr class="border-y border-gray-200 bg-gray-50 text-xs uppercase text-gray-600">
                        <th class="px-4 py-3 w-10 text-center">No</th>
                        <th class="px-4 py-3">Barang</th>
                        <th class="px-4 py-3 text-center">Qty</th>
                        <th class="px-4 py-3 text-right">Harga Satuan</th>
                        <th class="px-4 py-3 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php $no = 1; $total_qty = 0; foreach ($details as $d): $total_qty += (int)$d['quantity']; ?>
                        <tr>
                            <td class="px-4 py-3 text-center text-gray-400"><?= $no++; ?></td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-900"><?= htmlspecialchars($d['product_name']); ?></div>
                                <div class="text-[11px] font-mono text-gray-400"><?= htmlspecialchars($d['sku']); ?></div>
                            </td>
                            <td class="px-4 py-3 text-center font-semibold text-gray-800"><?= (int)$d['quantity']; ?> <?= htmlspecialchars($d['unit']); ?></td>
                            <td class="px-4 py-3 text-right font-mono text-xs"><?= formatRupiah($d['selling_price']); ?></td>
                            <td class="px-4 py-3 text-right font-mono text-xs font-semibold text-gray-900"><?= formatRupiah($d['subtotal']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-gray-200 bg-gray-50 font-bold">
                        <td colspan="2" class="px-4 py-3 text-right text-xs uppercase text-gray-600">Total Bayar</td>
                        <td class="px-4 py-3 text-center text-sm text-gray-800"><?= $total_qty; ?> Unit</td>
                        <td></td>
                        <td class="px-4 py-3 text-right font-mono text-base text-blue-700"><?= formatRupiah($trx['total_amount']); ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="pt-6 border-t border-gray-100 text-center text-xs text-gray-500">
            <p class="font-semibold text-gray-700">Terima kasih atas kunjungan dan kepercayaan Anda!</p>
            <p class="mt-1">Dicetak melalui sistem <?= APP_NAME; ?> &bull; <?= date('d/m/Y H:i'); ?> WIB</p>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
