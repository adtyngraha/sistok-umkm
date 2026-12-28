<?php
require_once __DIR__ . '/../includes/auth_check.php';
$current_uri = $_SERVER['PHP_SELF'] ?? '';
?>
<!-- Backdrop Mobile Sidebar -->
<div id="mobile-sidebar-backdrop" onclick="toggleMobileSidebar()" class="fixed inset-0 bg-gray-900/50 z-40 hidden md:hidden print:hidden"></div>

<aside id="app-sidebar" class="w-64 flex-shrink-0 hidden md:block fixed md:static inset-y-0 left-0 z-50 md:z-auto p-4 md:p-0 bg-gray-50 md:bg-transparent overflow-y-auto md:overflow-visible print:hidden">
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 md:sticky md:top-24">
        <!-- Mobile Close Button -->
        <div class="flex items-center justify-between md:hidden pb-3 mb-3 border-b border-gray-100">
            <span class="font-bold text-sm text-gray-800">Menu Navigasi</span>
            <button type="button" onclick="toggleMobileSidebar()" class="p-1.5 text-gray-400 hover:text-gray-700 rounded-lg">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Profil Singkat User -->
        <div class="pb-4 mb-4 border-b border-gray-100">
            <div class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-1">Status Pengguna</div>
            <div class="font-bold text-gray-800 text-sm truncate"><?= htmlspecialchars($_SESSION['name'] ?? ''); ?></div>
            <div class="mt-1 inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold 
                <?= ($_SESSION['role_name'] ?? '') === 'admin' ? 'bg-purple-100 text-purple-700' : 
                   (($_SESSION['role_name'] ?? '') === 'gudang' ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-100 text-blue-700'); ?>">
                <i class="fa-solid fa-shield-halved mr-1 text-[10px]"></i>
                <?= htmlspecialchars($_SESSION['role_display'] ?? ''); ?>
            </div>
        </div>

        <!-- Menu Berdasarkan RBAC -->
        <nav class="space-y-1">
            <div class="text-[11px] font-bold text-gray-400 uppercase tracking-wider px-3 mb-1">Navigasi Utama</div>
            
            <a href="<?= BASE_URL; ?>/dashboard/index.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition <?= strpos($current_uri, '/dashboard/') !== false ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-600 hover:bg-gray-50'; ?>">
                <i class="fa-solid fa-chart-pie w-5 text-center"></i>
                <span>Dashboard</span>
            </a>

            <!-- Menu Master Data (Admin & Staff Gudang) -->
            <?php if (has_any_role(['admin', 'gudang'])): ?>
            <div class="text-[11px] font-bold text-gray-400 uppercase tracking-wider px-3 mt-4 mb-1">Master Stok</div>
            
            <a href="<?= BASE_URL; ?>/modules/products/index.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition <?= strpos($current_uri, '/modules/products/') !== false ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-600 hover:bg-gray-50'; ?>">
                <i class="fa-solid fa-box-open w-5 text-center"></i>
                <span>Data Barang</span>
            </a>
            
            <a href="<?= BASE_URL; ?>/modules/categories/index.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition <?= strpos($current_uri, '/modules/categories/') !== false ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-600 hover:bg-gray-50'; ?>">
                <i class="fa-solid fa-tags w-5 text-center"></i>
                <span>Kategori Barang</span>
            </a>

            <a href="<?= BASE_URL; ?>/modules/suppliers/index.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition <?= strpos($current_uri, '/modules/suppliers/') !== false ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-600 hover:bg-gray-50'; ?>">
                <i class="fa-solid fa-truck-field w-5 text-center"></i>
                <span>Data Supplier</span>
            </a>
            <?php endif; ?>

            <!-- Menu Transaksi Masuk (Admin & Gudang) -->
            <?php if (has_any_role(['admin', 'gudang'])): ?>
            <div class="text-[11px] font-bold text-gray-400 uppercase tracking-wider px-3 mt-4 mb-1">Inbound</div>
            <a href="<?= BASE_URL; ?>/modules/stock_in/index.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition <?= strpos($current_uri, '/modules/stock_in/') !== false ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-600 hover:bg-gray-50'; ?>">
                <i class="fa-solid fa-dolly w-5 text-center"></i>
                <span>Barang Masuk</span>
            </a>
            <?php endif; ?>

            <!-- Menu Transaksi Keluar (Admin & Kasir) -->
            <?php if (has_any_role(['admin', 'kasir'])): ?>
            <div class="text-[11px] font-bold text-gray-400 uppercase tracking-wider px-3 mt-4 mb-1">Outbound / Kasir</div>
            <a href="<?= BASE_URL; ?>/modules/stock_out/index.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition <?= (strpos($current_uri, '/modules/stock_out/') !== false && strpos($current_uri, 'stock_check.php') === false) ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-600 hover:bg-gray-50'; ?>">
                <i class="fa-solid fa-cash-register w-5 text-center"></i>
                <span>Barang Keluar</span>
            </a>
            <?php if (has_role('kasir')): ?>
            <a href="<?= BASE_URL; ?>/modules/stock_out/stock_check.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition <?= strpos($current_uri, 'stock_check.php') !== false ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-600 hover:bg-gray-50'; ?>">
                <i class="fa-solid fa-magnifying-glass w-5 text-center"></i>
                <span>Cek Ketersediaan Stok</span>
            </a>
            <?php endif; ?>
            <?php endif; ?>

            <!-- Menu Laporan & Pengaturan RBAC (Hanya Admin) -->
            <?php if (has_role('admin')): ?>
            <div class="text-[11px] font-bold text-purple-600 uppercase tracking-wider px-3 mt-4 mb-1">Laporan &amp; RBAC</div>
            <a href="<?= BASE_URL; ?>/modules/reports/index.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition <?= strpos($current_uri, '/modules/reports/') !== false ? 'bg-purple-50 text-purple-700 font-semibold' : 'text-gray-600 hover:bg-gray-50'; ?>">
                <i class="fa-solid fa-file-invoice-dollar w-5 text-center text-purple-600"></i>
                <span>Laporan Stok &amp; Keuangan</span>
            </a>
            <a href="<?= BASE_URL; ?>/modules/users/index.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition <?= strpos($current_uri, '/modules/users/') !== false ? 'bg-purple-50 text-purple-700 font-semibold' : 'text-gray-600 hover:bg-gray-50'; ?>">
                <i class="fa-solid fa-users-gear w-5 text-center text-purple-600"></i>
                <span>Kelola User &amp; Role</span>
            </a>
            <?php endif; ?>
        </nav>
    </div>
</aside>

<script>
function toggleMobileSidebar() {
    var sidebar = document.getElementById('app-sidebar');
    var backdrop = document.getElementById('mobile-sidebar-backdrop');
    if (sidebar && backdrop) {
        sidebar.classList.toggle('hidden');
        backdrop.classList.toggle('hidden');
    }
}
</script>
