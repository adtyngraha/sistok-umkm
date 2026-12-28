<?php
/**
 * Modul Laporan Stok, Inbound, Outbound & Keuangan (Khusus Admin) - Tahap 4
 */
$page_title = 'Laporan Stok & Keuangan';
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin']);

require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../../includes/header.php';

$report_type = $_GET['type'] ?? 'summary';
if (!in_array($report_type, ['summary', 'stock_in', 'stock_out', 'inventory'], true)) {
    $report_type = 'summary';
}

$start_date = trim($_GET['start_date'] ?? date('Y-m-01'));
$end_date = trim($_GET['end_date'] ?? date('Y-m-d'));

// Ringkasan KPI Periode
$stmt_in_sum = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount), 0) AS total FROM stock_in WHERE transaction_date BETWEEN :s AND :e");
$stmt_in_sum->execute(['s' => $start_date, 'e' => $end_date]);
$in_summary = $stmt_in_sum->fetch();

$stmt_out_sum = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount), 0) AS total FROM stock_out WHERE transaction_date BETWEEN :s AND :e");
$stmt_out_sum->execute(['s' => $start_date, 'e' => $end_date]);
$out_summary = $stmt_out_sum->fetch();

$inventory_val = $pdo->query("SELECT COALESCE(SUM(stock * purchase_price), 0) AS asset_val, COALESCE(SUM(stock), 0) AS total_units, COUNT(*) AS total_sku FROM products")->fetch();

// Data sesuai tab aktif
$in_rows = [];
$out_rows = [];
$inv_rows = [];

if ($report_type === 'summary' || $report_type === 'stock_in') {
    $stmt_in = $pdo->prepare("
        SELECT si.transaction_date, si.invoice_number, s.name AS supplier_name, u.name AS user_name,
               p.sku, p.name AS product_name, p.unit, sid.quantity, sid.purchase_price, sid.subtotal
        FROM stock_in si
        JOIN suppliers s ON si.supplier_id = s.id
        JOIN users u ON si.user_id = u.id
        JOIN stock_in_details sid ON si.id = sid.stock_in_id
        JOIN products p ON sid.product_id = p.id
        WHERE si.transaction_date BETWEEN :s AND :e
        ORDER BY si.transaction_date DESC, si.id DESC, sid.id ASC
    ");
    $stmt_in->execute(['s' => $start_date, 'e' => $end_date]);
    $in_rows = $stmt_in->fetchAll();
}

if ($report_type === 'summary' || $report_type === 'stock_out') {
    $stmt_out = $pdo->prepare("
        SELECT so.transaction_date, so.invoice_number, so.customer_name, u.name AS user_name,
               p.sku, p.name AS product_name, p.unit, sod.quantity, sod.selling_price, sod.subtotal
        FROM stock_out so
        JOIN users u ON so.user_id = u.id
        JOIN stock_out_details sod ON so.id = sod.stock_out_id
        JOIN products p ON sod.product_id = p.id
        WHERE so.transaction_date BETWEEN :s AND :e
        ORDER BY so.transaction_date DESC, so.id DESC, sod.id ASC
    ");
    $stmt_out->execute(['s' => $start_date, 'e' => $end_date]);
    $out_rows = $stmt_out->fetchAll();
}

if ($report_type === 'inventory') {
    $inv_rows = $pdo->query("
        SELECT p.*, c.name AS category_name, (p.stock * p.purchase_price) AS asset_value
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        ORDER BY p.name ASC
    ")->fetchAll();
}
?>

<div class="space-y-6">
    <!-- Header Halaman (Print hidden) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 print:hidden">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Laporan Stok &amp; Keuangan</h1>
            <p class="text-sm text-gray-500 mt-1">Rekapitulasi arus barang masuk, penjualan, dan nilai aset inventaris UMKM</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="<?= BASE_URL; ?>/modules/reports/export_csv.php?type=<?= urlencode($report_type); ?>&start_date=<?= urlencode($start_date); ?>&end_date=<?= urlencode($end_date); ?>" class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                <i class="fa-solid fa-file-csv"></i>
                <span>Export CSV / Excel</span>
            </a>
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white text-xs font-semibold rounded-xl shadow-sm transition">
                <i class="fa-solid fa-print"></i>
                <span>Cetak Laporan</span>
            </button>
        </div>
    </div>

    <!-- Filter & Tab Pilihan (Print hidden) -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 space-y-4 print:hidden">
        <div class="flex flex-wrap gap-2 border-b border-gray-100 pb-3">
            <?php
            $tabs = [
                'summary'   => ['label' => 'Ringkasan Periode', 'icon' => 'fa-chart-line'],
                'stock_out' => ['label' => 'Laporan Barang Keluar (Penjualan)', 'icon' => 'fa-cash-register'],
                'stock_in'  => ['label' => 'Laporan Barang Masuk (Restock)', 'icon' => 'fa-dolly'],
                'inventory' => ['label' => 'Laporan Posisi Stok & Aset', 'icon' => 'fa-boxes-stacked'],
            ];
            foreach ($tabs as $key => $tab):
                $active = ($report_type === $key);
            ?>
                <a href="?type=<?= $key; ?>&start_date=<?= urlencode($start_date); ?>&end_date=<?= urlencode($end_date); ?>" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-semibold transition <?= $active ? 'bg-purple-600 text-white shadow-sm' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'; ?>">
                    <i class="fa-solid <?= $tab['icon']; ?>"></i>
                    <span><?= $tab['label']; ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($report_type !== 'inventory'): ?>
        <form action="" method="GET" class="flex flex-col sm:flex-row items-end gap-3">
            <input type="hidden" name="type" value="<?= htmlspecialchars($report_type); ?>">
            <div class="w-full sm:w-48">
                <label class="block text-[11px] font-semibold text-gray-500 uppercase mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="<?= htmlspecialchars($start_date); ?>" required class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-purple-500">
            </div>
            <div class="w-full sm:w-48">
                <label class="block text-[11px] font-semibold text-gray-500 uppercase mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="<?= htmlspecialchars($end_date); ?>" required class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-purple-500">
            </div>
            <button type="submit" class="px-5 py-2 bg-purple-600 hover:bg-purple-700 text-white text-sm font-semibold rounded-lg transition">
                Tampilkan
            </button>
        </form>
        <?php endif; ?>
    </div>

    <!-- Kop Laporan (Hanya muncul saat cetak) -->
    <div class="hidden print:block border-b-2 border-gray-800 pb-4 mb-6">
        <div class="flex justify-between items-end">
            <div>
                <h1 class="text-2xl font-bold text-gray-900"><?= APP_NAME; ?></h1>
                <p class="text-xs text-gray-600"><?= APP_TAGLINE; ?></p>
            </div>
            <div class="text-right text-xs text-gray-600">
                <div class="font-bold text-sm text-gray-900 uppercase"><?= $tabs[$report_type]['label']; ?></div>
                <?php if ($report_type !== 'inventory'): ?>
                    <div>Periode: <?= formatTanggal($start_date); ?> s/d <?= formatTanggal($end_date); ?></div>
                <?php else: ?>
                    <div>Per Tanggal: <?= formatTanggal(date('Y-m-d')); ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Ringkasan KPI -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
            <div class="text-xs font-semibold text-gray-500 uppercase">Total Omzet Penjualan</div>
            <div class="text-xl font-bold text-blue-700 mt-1"><?= formatRupiah($out_summary['total']); ?></div>
            <div class="text-[11px] text-gray-400 mt-1"><?= (int)$out_summary['cnt']; ?> Transaksi Keluar</div>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
            <div class="text-xs font-semibold text-gray-500 uppercase">Total Pembelian Restock</div>
            <div class="text-xl font-bold text-emerald-700 mt-1"><?= formatRupiah($in_summary['total']); ?></div>
            <div class="text-[11px] text-gray-400 mt-1"><?= (int)$in_summary['cnt']; ?> Faktur Masuk</div>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
            <div class="text-xs font-semibold text-gray-500 uppercase">Selisih Arus Kas Barang</div>
            <?php $net = (float)$out_summary['total'] - (float)$in_summary['total']; ?>
            <div class="text-xl font-bold <?= $net >= 0 ? 'text-gray-900' : 'text-amber-600'; ?> mt-1"><?= formatRupiah($net); ?></div>
            <div class="text-[11px] text-gray-400 mt-1">Penjualan &minus; Pembelian Periode</div>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
            <div class="text-xs font-semibold text-gray-500 uppercase">Nilai Aset Stok Saat Ini</div>
            <div class="text-xl font-bold text-purple-700 mt-1"><?= formatRupiah($inventory_val['asset_val']); ?></div>
            <div class="text-[11px] text-gray-400 mt-1"><?= (int)$inventory_val['total_sku']; ?> SKU / <?= number_format((int)$inventory_val['total_units'], 0, ',', '.'); ?> Unit</div>
        </div>
    </div>

    <!-- Konten Detail Laporan -->
    <?php if ($report_type === 'inventory'): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 font-bold text-gray-800 text-sm">
                Laporan Posisi Stok &amp; Valuasi Aset Gudang
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-gray-600">
                    <thead class="bg-gray-50 uppercase font-semibold text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3 text-center w-10">No</th>
                            <th class="px-4 py-3">SKU</th>
                            <th class="px-4 py-3">Nama Barang</th>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3 text-center">Stok</th>
                            <th class="px-4 py-3 text-right">Harga Beli</th>
                            <th class="px-4 py-3 text-right">Harga Jual</th>
                            <th class="px-4 py-3 text-right">Nilai Aset Stok</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($inv_rows)): ?>
                            <tr><td colspan="8" class="px-4 py-8 text-center text-gray-400">Belum ada data barang.</td></tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($inv_rows as $r): ?>
                                <tr>
                                    <td class="px-4 py-2.5 text-center text-gray-400"><?= $no++; ?></td>
                                    <td class="px-4 py-2.5 font-mono font-semibold text-gray-800"><?= htmlspecialchars($r['sku']); ?></td>
                                    <td class="px-4 py-2.5 font-medium text-gray-900"><?= htmlspecialchars($r['name']); ?></td>
                                    <td class="px-4 py-2.5"><?= htmlspecialchars($r['category_name'] ?? '-'); ?></td>
                                    <td class="px-4 py-2.5 text-center font-bold <?= (int)$r['stock'] <= (int)$r['min_stock'] ? 'text-amber-600' : 'text-emerald-700'; ?>">
                                        <?= (int)$r['stock']; ?> <?= htmlspecialchars($r['unit']); ?>
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-mono"><?= formatRupiah($r['purchase_price']); ?></td>
                                    <td class="px-4 py-2.5 text-right font-mono"><?= formatRupiah($r['selling_price']); ?></td>
                                    <td class="px-4 py-2.5 text-right font-mono font-bold text-gray-900"><?= formatRupiah($r['asset_value']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($report_type === 'summary' || $report_type === 'stock_out'): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center">
                <span class="font-bold text-gray-800 text-sm">Rincian Transaksi Barang Keluar (Penjualan)</span>
                <span class="text-xs font-semibold text-blue-700">Total: <?= formatRupiah($out_summary['total']); ?></span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-gray-600">
                    <thead class="bg-gray-50 uppercase font-semibold text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">No. Nota</th>
                            <th class="px-4 py-3">Pelanggan</th>
                            <th class="px-4 py-3">Produk</th>
                            <th class="px-4 py-3 text-center">Qty</th>
                            <th class="px-4 py-3 text-right">Harga Jual</th>
                            <th class="px-4 py-3 text-right">Subtotal</th>
                            <th class="px-4 py-3">Kasir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($out_rows)): ?>
                            <tr><td colspan="8" class="px-4 py-8 text-center text-gray-400">Tidak ada transaksi penjualan pada periode ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($out_rows as $r): ?>
                                <tr>
                                    <td class="px-4 py-2.5"><?= date('d/m/Y', strtotime($r['transaction_date'])); ?></td>
                                    <td class="px-4 py-2.5 font-mono font-semibold text-blue-700"><?= htmlspecialchars($r['invoice_number']); ?></td>
                                    <td class="px-4 py-2.5"><?= htmlspecialchars($r['customer_name']); ?></td>
                                    <td class="px-4 py-2.5 font-medium text-gray-900"><?= htmlspecialchars($r['sku'] . ' - ' . $r['product_name']); ?></td>
                                    <td class="px-4 py-2.5 text-center font-semibold"><?= (int)$r['quantity']; ?> <?= htmlspecialchars($r['unit']); ?></td>
                                    <td class="px-4 py-2.5 text-right font-mono"><?= formatRupiah($r['selling_price']); ?></td>
                                    <td class="px-4 py-2.5 text-right font-mono font-semibold text-gray-900"><?= formatRupiah($r['subtotal']); ?></td>
                                    <td class="px-4 py-2.5 text-gray-500"><?= htmlspecialchars($r['user_name']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($report_type === 'summary' || $report_type === 'stock_in'): ?>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center">
                <span class="font-bold text-gray-800 text-sm">Rincian Transaksi Barang Masuk (Restock)</span>
                <span class="text-xs font-semibold text-emerald-700">Total: <?= formatRupiah($in_summary['total']); ?></span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-gray-600">
                    <thead class="bg-gray-50 uppercase font-semibold text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">No. Faktur</th>
                            <th class="px-4 py-3">Supplier</th>
                            <th class="px-4 py-3">Produk</th>
                            <th class="px-4 py-3 text-center">Qty</th>
                            <th class="px-4 py-3 text-right">Harga Beli</th>
                            <th class="px-4 py-3 text-right">Subtotal</th>
                            <th class="px-4 py-3">Petugas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($in_rows)): ?>
                            <tr><td colspan="8" class="px-4 py-8 text-center text-gray-400">Tidak ada transaksi barang masuk pada periode ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($in_rows as $r): ?>
                                <tr>
                                    <td class="px-4 py-2.5"><?= date('d/m/Y', strtotime($r['transaction_date'])); ?></td>
                                    <td class="px-4 py-2.5 font-mono font-semibold text-emerald-700"><?= htmlspecialchars($r['invoice_number']); ?></td>
                                    <td class="px-4 py-2.5"><?= htmlspecialchars($r['supplier_name']); ?></td>
                                    <td class="px-4 py-2.5 font-medium text-gray-900"><?= htmlspecialchars($r['sku'] . ' - ' . $r['product_name']); ?></td>
                                    <td class="px-4 py-2.5 text-center font-semibold">+<?= (int)$r['quantity']; ?> <?= htmlspecialchars($r['unit']); ?></td>
                                    <td class="px-4 py-2.5 text-right font-mono"><?= formatRupiah($r['purchase_price']); ?></td>
                                    <td class="px-4 py-2.5 text-right font-mono font-semibold text-gray-900"><?= formatRupiah($r['subtotal']); ?></td>
                                    <td class="px-4 py-2.5 text-gray-500"><?= htmlspecialchars($r['user_name']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Area Tanda Tangan Cetak -->
    <div class="hidden print:flex justify-end mt-10 pt-6 text-xs text-gray-700">
        <div class="text-center w-56">
            <p>Tangerang Selatan, <?= formatTanggal(date('Y-m-d')); ?></p>
            <p class="mt-1 font-semibold">Mengetahui, Owner / Admin</p>
            <div class="h-16"></div>
            <p class="font-bold underline"><?= htmlspecialchars($_SESSION['name']); ?></p>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
