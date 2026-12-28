<?php
/**
 * Hapus Supplier - Tahap 2
 */
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin', 'gudang']);

require_once __DIR__ . '/../../config/database.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . '/modules/suppliers/index.php');
    exit;
}

// Cek apakah supplier ada
$stmt = $pdo->prepare("SELECT name FROM suppliers WHERE id = :id");
$stmt->execute(['id' => $id]);
$supplier = $stmt->fetch();

if (!$supplier) {
    set_flash('error', 'Data supplier tidak ditemukan!');
    header('Location: ' . BASE_URL . '/modules/suppliers/index.php');
    exit;
}

// Cek integritas relasi ke tabel barang masuk (stock_in)
$stmt_check = $pdo->prepare("SELECT COUNT(*) FROM stock_in WHERE supplier_id = :id");
$stmt_check->execute(['id' => $id]);
$inbound_count = $stmt_check->fetchColumn();

if ($inbound_count > 0) {
    set_flash('error', "Supplier '{$supplier['name']}' tidak dapat dihapus karena memiliki riwayat {$inbound_count} transaksi penerimaan barang!");
    header('Location: ' . BASE_URL . '/modules/suppliers/index.php');
    exit;
}

// Hapus data supplier
$stmt_del = $pdo->prepare("DELETE FROM suppliers WHERE id = :id");
$deleted = $stmt_del->execute(['id' => $id]);

if ($deleted) {
    set_flash('success', "Data supplier '{$supplier['name']}' berhasil dihapus!");
} else {
    set_flash('error', "Gagal menghapus data supplier!");
}

header('Location: ' . BASE_URL . '/modules/suppliers/index.php');
exit;
