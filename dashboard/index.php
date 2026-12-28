<?php
/**
 * Dashboard Multi-Role Lengkap (SiStok UMKM)
 */
$page_title = 'Dashboard';
require_once __DIR__ . '/../includes/auth_check.php';
require_login();

require_once __DIR__ . '/../config/database.php';
include __DIR__ . '/../includes/header.php';

$today = date('Y-m-d');
$month_start = date('Y-m-01');
$month_end = date('Y-m-t');

// Statistik Umum Inventaris
$total_products = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$low_stock_count = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock <= min_stock")->fetchColumn();
$out_of_stock_count = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock = 0")->fetchColumn();
$ready_stock_count = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock > 0")->fetchColumn();
$total_categories = (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$total_suppliers = (int)$pdo->query("SELECT COUNT(*) FROM suppliers")->fetchColumn();

// Statistik Transaksi Bulan Ini
$stmt_in_m = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount), 0) AS total FROM stock_in WHERE transaction_date BETWEEN :s AND :e");
$stmt_in_m->execute(['s' => $month_start, 'e' => $month_end]);
$in_month = $stmt_in_m->fetch();

$stmt_out_m = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount), 0) AS total FROM stock_out WHERE transaction_date BETWEEN :s AND :e");
$stmt_out_m->execute(['s' => $month_start, 'e' => $month_end]);
$out_month = $stmt_out_m->fetch();

// Statistik Penjualan Hari Ini (Khusus Kasir & Admin)
$stmt_out_today = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount), 0) AS total FROM stock_out WHERE transaction_date = :d");
$stmt_out_today->execute(['d' => $today]);
$out_today = $stmt_out_today->fetch();

// 5 Barang Stok Kritis
$critical_products = $pdo->query("
    SELECT p.*, c.name AS category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.stock <= p.min_stock 
    ORDER BY p.stock ASC 
    LIMIT 5
")->fetchAll();

// 5 Transaksi Barang Masuk Terakhir
$recent_in = [];
if (has_any_role(['admin', 'gudang'])) {
    $recent_in = $pdo->query("
        SELECT si.id, si.invoice_number, si.transaction_date, si.total_amount, s.name AS supplier_name
        FROM stock_in si
        JOIN suppliers s ON si.supplier_id = s.id
        ORDER BY si.transaction_date DESC, si.id DESC
        LIMIT 5
    ")->fetchAll();
}

// 5 Transaksi Barang Keluar Terakhir
$recent_out = [];
if (has_any_role(['admin', 'kasir'])) {
    $recent_out = $pdo->query("
        SELECT so.id, so.invoice_number, so.transaction_date, so.total_amount, so.customer_name
        FROM stock_out so
        ORDER BY so.transaction_date DESC, so.id DESC
        LIMIT 5
    ")->fetchAll();
}
?>

<div class="space-y-6">
    <!-- Header Halaman Dashboard -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Dashboard</h1>
            <p class="text-sm text-gray-500 mt-1">
                Selamat Datang, <span class="font-semibold text-gray-800"><?= htmlspecialchars($_SESSION['name']); ?></span>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold
                <?= $_SESSION['role_name'] === 'admin' ? 'bg-purple-100 text-purple-700' : 
                   ($_SESSION['role_name'] === 'gudang' ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-100 text-blue-700'); ?>">
                <i class="fa-solid fa-shield-halved"></i>
                Role: <?= htmlspecialchars($_SESSION['role_display']); ?>
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-gray-100 text-gray-600">
                <i class="fa-regular fa-calendar"></i>
                <?= formatTanggal($today); ?>
            </span>
        </div>
    </div>

    <?php if (has_role('admin')): ?>
        <!-- KPI ADMIN / OWNER -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-semibold text-gray-500 uppercase">Total Barang</div>
                    <div class="text-2xl font-bold text-gray-800 mt-1"><?= $total_products; ?> SKU</div>
                    <div class="text-[11px] text-gray-400 mt-1"><?= $total_categories; ?> Kategori &bull; <?= $total_suppliers; ?> Supplier</div>
                </div>
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-boxes-packing"></i>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border <?= $low_stock_count > 0 ? 'border-amber-300 bg-amber-50/20' : 'border-gray-200'; ?> p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-semibold <?= $low_stock_count > 0 ? 'text-amber-700' : 'text-gray-500'; ?> uppercase">Stok Kritis</div>
                    <div class="text-2xl font-bold <?= $low_stock_count > 0 ? 'text-amber-600' : 'text-gray-800'; ?> mt-1"><?= $low_stock_count; ?> Item</div>
                    <div class="text-[11px] text-gray-400 mt-1"><?= $out_of_stock_count; ?> item stok habis</div>
                </div>
                <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-semibold text-gray-500 uppercase">Barang Masuk (Bulan Ini)</div>
                    <div class="text-xl font-bold text-emerald-700 mt-1"><?= formatRupiah($in_month['total']); ?></div>
                    <div class="text-[11px] text-gray-400 mt-1"><?= (int)$in_month['cnt']; ?> Faktur Penerimaan</div>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-dolly"></i>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-semibold text-gray-500 uppercase">Penjualan (Bulan Ini)</div>
                    <div class="text-xl font-bold text-blue-700 mt-1"><?= formatRupiah($out_month['total']); ?></div>
                    <div class="text-[11px] text-gray-400 mt-1"><?= (int)$out_month['cnt']; ?> Nota Penjualan</div>
                </div>
                <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-cash-register"></i>
                </div>
            </div>
        </div>

        <!-- Aksi Cepat Admin -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <h2 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Aksi Cepat Owner / Admin</h2>
            <div class="flex flex-wrap gap-2.5">
                <a href="<?= BASE_URL; ?>/modules/stock_in/create.php" class="inline-flex items-center gap-2 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg transition shadow-sm">
                    <i class="fa-solid fa-dolly"></i>
                    <span>Catat Barang Masuk</span>
                </a>
                <a href="<?= BASE_URL; ?>/modules/stock_out/create.php" class="inline-flex items-center gap-2 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg transition shadow-sm">
                    <i class="fa-solid fa-cash-register"></i>
                    <span>Transaksi Penjualan</span>
                </a>
                <a href="<?= BASE_URL; ?>/modules/products/create.php" class="inline-flex items-center gap-2 px-3.5 py-2 bg-gray-800 hover:bg-gray-900 text-white text-xs font-semibold rounded-lg transition shadow-sm">
                    <i class="fa-solid fa-plus"></i>
                    <span>Tambah Barang</span>
                </a>
                <a href="<?= BASE_URL; ?>/modules/reports/index.php" class="inline-flex items-center gap-2 px-3.5 py-2 bg-purple-600 hover:bg-purple-700 text-white text-xs font-semibold rounded-lg transition shadow-sm">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                    <span>Lihat Laporan &amp; Cetak</span>
                </a>
                <a href="<?= BASE_URL; ?>/modules/users/index.php" class="inline-flex items-center gap-2 px-3.5 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition">
                    <i class="fa-solid fa-users-gear"></i>
                    <span>Kelola User</span>
                </a>
            </div>
        </div>

    <?php elseif (has_role('gudang')): ?>
        <!-- KPI STAFF GUDANG -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-semibold text-gray-500 uppercase">Total Barang</div>
                    <div class="text-2xl font-bold text-gray-800 mt-1"><?= $total_products; ?></div>
                    <div class="text-[11px] text-gray-400 mt-1">Dalam <?= $total_categories; ?> Kategori</div>
                </div>
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-boxes-packing"></i>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border <?= $low_stock_count > 0 ? 'border-amber-300 bg-amber-50/20' : 'border-gray-200'; ?> p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-semibold <?= $low_stock_count > 0 ? 'text-amber-700' : 'text-gray-500'; ?> uppercase">Stok Kritis</div>
                    <div class="text-2xl font-bold <?= $low_stock_count > 0 ? 'text-amber-600' : 'text-gray-800'; ?> mt-1"><?= $low_stock_count; ?> Item</div>
                    <div class="text-[11px] text-gray-400 mt-1">Perlu segera restock</div>
                </div>
                <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-semibold text-gray-500 uppercase">Mitra Supplier</div>
                    <div class="text-2xl font-bold text-gray-800 mt-1"><?= $total_suppliers; ?></div>
                    <div class="text-[11px] text-gray-400 mt-1">Pemasok terdaftar</div>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-truck-field"></i>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-semibold text-gray-500 uppercase">Inbound Bulan Ini</div>
                    <div class="text-2xl font-bold text-emerald-700 mt-1"><?= (int)$in_month['cnt']; ?> Faktur</div>
                    <div class="text-[11px] text-gray-400 mt-1"><?= formatRupiah($in_month['total']); ?></div>
                </div>
                <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-dolly"></i>
                </div>
            </div>
        </div>

        <!-- Aksi Cepat Staff Gudang -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <h2 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Aksi Cepat Staff Gudang</h2>
            <div class="flex flex-wrap gap-2.5">
                <a href="<?= BASE_URL; ?>/modules/stock_in/create.php" class="inline-flex items-center gap-2 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg transition shadow-sm">
                    <i class="fa-solid fa-dolly"></i>
                    <span>Catat Barang Masuk</span>
                </a>
                <a href="<?= BASE_URL; ?>/modules/products/create.php" class="inline-flex items-center gap-2 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg transition shadow-sm">
                    <i class="fa-solid fa-plus"></i>
                    <span>Tambah Barang Baru</span>
                </a>
                <a href="<?= BASE_URL; ?>/modules/suppliers/create.php" class="inline-flex items-center gap-2 px-3.5 py-2 bg-gray-800 hover:bg-gray-900 text-white text-xs font-semibold rounded-lg transition shadow-sm">
                    <i class="fa-solid fa-truck-ramp-box"></i>
                    <span>Tambah Supplier</span>
                </a>
                <a href="<?= BASE_URL; ?>/modules/products/index.php" class="inline-flex items-center gap-2 px-3.5 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition">
                    <i class="fa-solid fa-table-list"></i>
                    <span>Buka Master Barang</span>
                </a>
            </div>
        </div>

    <?php elseif (has_role('kasir')): ?>
        <!-- KPI KASIR / PENJUALAN -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-semibold text-gray-500 uppercase">Penjualan Hari Ini</div>
                    <div class="text-xl font-bold text-blue-700 mt-1"><?= formatRupiah($out_today['total']); ?></div>
                    <div class="text-[11px] text-gray-400 mt-1"><?= (int)$out_today['cnt']; ?> Transaksi hari ini</div>
                </div>
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-cash-register"></i>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-semibold text-gray-500 uppercase">Penjualan Bulan Ini</div>
                    <div class="text-xl font-bold text-emerald-700 mt-1"><?= formatRupiah($out_month['total']); ?></div>
                    <div class="text-[11px] text-gray-400 mt-1"><?= (int)$out_month['cnt']; ?> Nota terbit</div>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-semibold text-gray-500 uppercase">Produk Siap Jual</div>
                    <div class="text-2xl font-bold text-gray-800 mt-1"><?= $ready_stock_count; ?> SKU</div>
                    <div class="text-[11px] text-gray-400 mt-1">Dari <?= $total_products; ?> total barang</div>
                </div>
                <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border <?= $out_of_stock_count > 0 ? 'border-red-200' : 'border-gray-200'; ?> p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-semibold text-gray-500 uppercase">Produk Stok Habis</div>
                    <div class="text-2xl font-bold <?= $out_of_stock_count > 0 ? 'text-red-600' : 'text-gray-800'; ?> mt-1"><?= $out_of_stock_count; ?> SKU</div>
                    <div class="text-[11px] text-gray-400 mt-1">Tidak dapat dijual sementara</div>
                </div>
                <div class="w-12 h-12 rounded-xl bg-red-50 text-red-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-ban"></i>
                </div>
            </div>
        </div>

        <!-- Aksi Cepat Kasir -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <h2 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Aksi Cepat Kasir</h2>
            <div class="flex flex-wrap gap-2.5">
                <a href="<?= BASE_URL; ?>/modules/stock_out/create.php" class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg transition shadow-sm">
                    <i class="fa-solid fa-plus"></i>
                    <span>Buat Transaksi Penjualan Baru</span>
                </a>
                <a href="<?= BASE_URL; ?>/modules/stock_out/index.php" class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-800 hover:bg-gray-900 text-white text-xs font-semibold rounded-lg transition shadow-sm">
                    <i class="fa-solid fa-receipt"></i>
                    <span>Riwayat Nota Penjualan</span>
                </a>
                <a href="<?= BASE_URL; ?>/modules/stock_out/stock_check.php" class="inline-flex items-center gap-2 px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <span>Cek Ketersediaan Stok</span>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Peringatan Stok Kritis (Admin & Gudang) -->
    <?php if (has_any_role(['admin', 'gudang']) && !empty($critical_products)): ?>
        <div class="bg-white rounded-xl shadow-sm border border-amber-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between bg-amber-50/50">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-bell text-amber-500"></i>
                    <h2 class="font-bold text-gray-800 text-sm">Peringatan Ketersediaan Stok (Perlu Restock)</h2>
                </div>
                <a href="<?= BASE_URL; ?>/modules/products/index.php?stock_status=critical" class="text-xs text-blue-600 hover:underline">
                    Lihat Semua &rarr;
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-600">
                    <thead class="bg-gray-50 text-xs uppercase font-semibold text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="px-5 py-3">Kode SKU</th>
                            <th class="px-5 py-3">Nama Produk</th>
                            <th class="px-5 py-3">Kategori</th>
                            <th class="px-5 py-3 text-center">Sisa Stok</th>
                            <th class="px-5 py-3 text-center">Batas Min.</th>
                            <th class="px-5 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($critical_products as $cp): 
                            $is_zero = ((int)$cp['stock'] === 0);
                        ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-5 py-3 font-mono text-xs font-semibold text-gray-900"><?= htmlspecialchars($cp['sku']); ?></td>
                                <td class="px-5 py-3 font-medium text-gray-900"><?= htmlspecialchars($cp['name']); ?></td>
                                <td class="px-5 py-3 text-xs text-gray-500"><?= htmlspecialchars($cp['category_name'] ?? '-'); ?></td>
                                <td class="px-5 py-3 text-center font-bold <?= $is_zero ? 'text-red-600' : 'text-amber-600'; ?>">
                                    <?= (int)$cp['stock']; ?> <?= htmlspecialchars($cp['unit']); ?>
                                </td>
                                <td class="px-5 py-3 text-center text-xs text-gray-400">
                                    <?= (int)$cp['min_stock']; ?> <?= htmlspecialchars($cp['unit']); ?>
                                </td>
                                <td class="px-5 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $is_zero ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700'; ?>">
                                        <?= $is_zero ? 'Stok Habis' : 'Stok Kritis'; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Riwayat Transaksi Terbaru Sesuai Role -->
    <div class="grid grid-cols-1 <?= has_role('admin') ? 'lg:grid-cols-2' : ''; ?> gap-6">
        <?php if (has_any_role(['admin', 'gudang'])): ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h2 class="font-bold text-gray-800 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-dolly text-emerald-600"></i>
                        <span>Transaksi Barang Masuk Terbaru</span>
                    </h2>
                    <a href="<?= BASE_URL; ?>/modules/stock_in/index.php" class="text-xs text-blue-600 hover:underline">Semua &rarr;</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-gray-600">
                        <thead class="bg-gray-50 uppercase text-gray-500 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-2.5">Faktur</th>
                                <th class="px-4 py-2.5">Supplier</th>
                                <th class="px-4 py-2.5 text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (empty($recent_in)): ?>
                                <tr><td colspan="3" class="px-4 py-6 text-center text-gray-400">Belum ada transaksi barang masuk.</td></tr>
                            <?php else: ?>
                                <?php foreach ($recent_in as $ri): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-2.5">
                                            <a href="<?= BASE_URL; ?>/modules/stock_in/detail.php?id=<?= $ri['id']; ?>" class="font-mono font-bold text-emerald-700 hover:underline">
                                                <?= htmlspecialchars($ri['invoice_number']); ?>
                                            </a>
                                            <div class="text-[10px] text-gray-400"><?= date('d/m/Y', strtotime($ri['transaction_date'])); ?></div>
                                        </td>
                                        <td class="px-4 py-2.5 font-medium text-gray-800"><?= htmlspecialchars($ri['supplier_name']); ?></td>
                                        <td class="px-4 py-2.5 text-right font-mono font-semibold text-gray-900"><?= formatRupiah($ri['total_amount']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <?php if (has_any_role(['admin', 'kasir'])): ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h2 class="font-bold text-gray-800 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-cash-register text-blue-600"></i>
                        <span>Transaksi Penjualan Terbaru</span>
                    </h2>
                    <a href="<?= BASE_URL; ?>/modules/stock_out/index.php" class="text-xs text-blue-600 hover:underline">Semua &rarr;</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-gray-600">
                        <thead class="bg-gray-50 uppercase text-gray-500 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-2.5">No. Nota</th>
                                <th class="px-4 py-2.5">Pelanggan</th>
                                <th class="px-4 py-2.5 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (empty($recent_out)): ?>
                                <tr><td colspan="3" class="px-4 py-6 text-center text-gray-400">Belum ada transaksi penjualan.</td></tr>
                            <?php else: ?>
                                <?php foreach ($recent_out as $ro): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-2.5">
                                            <a href="<?= BASE_URL; ?>/modules/stock_out/detail.php?id=<?= $ro['id']; ?>" class="font-mono font-bold text-blue-700 hover:underline">
                                                <?= htmlspecialchars($ro['invoice_number']); ?>
                                            </a>
                                            <div class="text-[10px] text-gray-400"><?= date('d/m/Y', strtotime($ro['transaction_date'])); ?></div>
                                        </td>
                                        <td class="px-4 py-2.5 font-medium text-gray-800"><?= htmlspecialchars($ro['customer_name']); ?></td>
                                        <td class="px-4 py-2.5 text-right font-mono font-semibold text-gray-900"><?= formatRupiah($ro['total_amount']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
