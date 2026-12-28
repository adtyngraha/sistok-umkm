<?php
/**
 * Hapus Data Barang - Tahap 2
 */
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin', 'gudang']);

require_once __DIR__ . '/../../config/database.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . '/modules/products/index.php');
    exit;
}

// Cek data produk
$stmt = $pdo->prepare("SELECT sku, name FROM products WHERE id = :id");
$stmt->execute(['id' => $id]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('error', 'Data barang tidak ditemukan!');
    header('Location: ' . BASE_URL . '/modules/products/index.php');
    exit;
}

// Cek relasi transaksi di stock_in_details dan stock_out_details
$in_stmt = $pdo->prepare("SELECT COUNT(*) FROM stock_in_details WHERE product_id = :id");
$in_stmt->execute(['id' => $id]);
$in_count = (int)$in_stmt->fetchColumn();

$out_stmt = $pdo->prepare("SELECT COUNT(*) FROM stock_out_details WHERE product_id = :id");
$out_stmt->execute(['id' => $id]);
$out_count = (int)$out_stmt->fetchColumn();

if ($in_count > 0 || $out_count > 0) {
    $total_trx = $in_count + $out_count;
    set_flash('error', "Barang '{$product['name']}' (SKU: {$product['sku']}) tidak dapat dihapus karena sudah terikat dengan {$total_trx} riwayat transaksi masuk/keluar!");
    header('Location: ' . BASE_URL . '/modules/products/index.php');
    exit;
}

// Hapus barang
$stmt_del = $pdo->prepare("DELETE FROM products WHERE id = :id");
$deleted = $stmt_del->execute(['id' => $id]);

if ($deleted) {
    set_flash('success', "Barang '{$product['name']}' (SKU: {$product['sku']}) berhasil dihapus dari inventaris!");
} else {
    set_flash('error', 'Gagal menghapus data barang!');
}

header('Location: ' . BASE_URL . '/modules/products/index.php');
exit;
