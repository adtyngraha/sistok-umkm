<?php
/**
 * Modul Transaksi Barang Keluar / Penjualan Kasir (Outbound) - Tahap 3
 */
$page_title = 'Transaksi Barang Keluar';
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin', 'kasir']);

require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../../includes/header.php';

// Parameter Filter
$search = trim($_GET['search'] ?? '');
$start_date = trim($_GET['start_date'] ?? '');
$end_date = trim($_GET['end_date'] ?? '');

$query = "
    SELECT so.*, u.name AS user_name,
        (SELECT COALESCE(SUM(sod.quantity), 0) FROM stock_out_details sod WHERE sod.stock_out_id = so.id) AS total_qty,
        (SELECT COUNT(*) FROM stock_out_details sod WHERE sod.stock_out_id = so.id) AS total_items
    FROM stock_out so
    JOIN users u ON so.user_id = u.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $query .= " AND (so.invoice_number LIKE :search OR so.customer_name LIKE :search OR so.notes LIKE :search)";
    $params['search'] = "%{$search}%";
}
if ($start_date !== '') {
    $query .= " AND so.transaction_date >= :start_date";
    $params['start_date'] = $start_date;
}
if ($end_date !== '') {
    $query .= " AND so.transaction_date <= :end_date";
    $params['end_date'] = $end_date;
}

$query .= " ORDER BY so.transaction_date DESC, so.id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

$total_revenue = 0;
$total_qty_all = 0;
foreach ($transactions as $trx) {
    $total_revenue += (float)$trx['total_amount'];
    $total_qty_all += (int)$trx['total_qty'];
}
?>

<div class="space-y-6">
    <!-- Header Modul -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Barang Keluar / Penjualan (Kasir)</h1>
            <p class="text-sm text-gray-500 mt-1">Pencatatan penjualan dan pengeluaran barang dengan proteksi stok minus otomatis</p>
        </div>
        <a href="<?= BASE_URL; ?>/modules/stock_out/create.php" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Buat Transaksi Penjualan</span>
        </a>
    </div>

    <!-- Ringkasan -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200 flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500 uppercase">Jumlah Nota</div>
                <div class="text-xl font-bold text-gray-800 mt-1"><?= count($transactions); ?> Transaksi</div>
            </div>
            <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-receipt"></i>
            </div>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200 flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500 uppercase">Total Unit Terjual</div>
                <div class="text-xl font-bold text-gray-800 mt-1"><?= number_format($total_qty_all, 0, ',', '.'); ?> Unit</div>
            </div>
            <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-cart-shopping"></i>
            </div>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200 flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-gray-500 uppercase">Total Omzet Penjualan</div>
                <div class="text-xl font-bold text-blue-700 mt-1"><?= formatRupiah($total_revenue); ?></div>
            </div>
            <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-cash-register"></i>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
        <form action="" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div class="relative md:col-span-2">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-gray-400 text-sm"></i>
                <input type="text" name="search" value="<?= htmlspecialchars($search); ?>" placeholder="Cari nomor nota, nama pelanggan, atau catatan..." class="w-full pl-10 pr-4 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
            </div>
            <div>
                <input type="date" name="start_date" value="<?= htmlspecialchars($start_date); ?>" title="Dari Tanggal" class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
            </div>
            <div class="flex gap-2">
                <input type="date" name="end_date" value="<?= htmlspecialchars($end_date); ?>" title="Sampai Tanggal" class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition">
                <button type="submit" class="px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white text-sm font-medium rounded-lg transition">Filter</button>
                <?php if ($search !== '' || $start_date !== '' || $end_date !== ''): ?>
                    <a href="<?= BASE_URL; ?>/modules/stock_out/index.php" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-medium rounded-lg transition flex items-center">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Tabel Riwayat Transaksi Penjualan -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="bg-gray-50 text-xs uppercase font-semibold text-gray-500 border-b border-gray-200">
                    <tr>
                        <th class="px-4 py-3 w-12 text-center">No</th>
                        <th class="px-4 py-3">No. Nota</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Pelanggan</th>
                        <th class="px-4 py-3 text-center">Item / Qty</th>
                        <th class="px-4 py-3 text-right">Total Nominal</th>
                        <th class="px-4 py-3">Kasir</th>
                        <th class="px-4 py-3 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-gray-400">
                                <div class="w-12 h-12 rounded-full bg-gray-50 flex items-center justify-center mx-auto mb-2 text-xl text-gray-300">
                                    <i class="fa-solid fa-cash-register"></i>
                                </div>
                                <p class="font-medium text-gray-500">Belum ada transaksi barang keluar.</p>
                                <p class="text-xs text-gray-400 mt-1">Klik "Buat Transaksi Penjualan" untuk mencatat penjualan kasir.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($transactions as $t): ?>
                            <tr class="hover:bg-gray-50/80 transition">
                                <td class="px-4 py-3.5 text-center font-medium text-gray-400"><?= $no++; ?></td>
                                <td class="px-4 py-3.5 font-mono text-xs font-bold text-blue-700">
                                    <a href="<?= BASE_URL; ?>/modules/stock_out/detail.php?id=<?= $t['id']; ?>" class="hover:underline">
                                        <?= htmlspecialchars($t['invoice_number']); ?>
                                    </a>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-gray-700"><?= formatTanggal($t['transaction_date']); ?></td>
                                <td class="px-4 py-3.5 font-medium text-gray-900"><?= htmlspecialchars($t['customer_name']); ?></td>
                                <td class="px-4 py-3.5 text-center text-xs">
                                    <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-semibold">
                                        <?= (int)$t['total_items']; ?> Jenis (-<?= (int)$t['total_qty']; ?>)
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono text-xs font-bold text-gray-900">
                                    <?= formatRupiah($t['total_amount']); ?>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-gray-500"><?= htmlspecialchars($t['user_name']); ?></td>
                                <td class="px-4 py-3.5 text-center">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="<?= BASE_URL; ?>/modules/stock_out/detail.php?id=<?= $t['id']; ?>" class="p-1.5 text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded-md transition" title="Lihat Nota & Cetak">
                                            <i class="fa-solid fa-print"></i>
                                        </a>
                                        <?php if (has_role('admin')): ?>
                                            <a href="<?= BASE_URL; ?>/modules/stock_out/delete.php?id=<?= $t['id']; ?>" onclick="return confirm('Batalkan transaksi <?= htmlspecialchars(addslashes($t['invoice_number'])); ?>? Stok barang akan dikembalikan.');" class="p-1.5 text-red-600 hover:text-red-800 hover:bg-red-50 rounded-md transition" title="Batalkan & Kembalikan Stok (Admin)">
                                                <i class="fa-solid fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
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
