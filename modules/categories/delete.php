<?php
/**
 * Hapus Kategori - Tahap 2
 */
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin', 'gudang']);

require_once __DIR__ . '/../../config/database.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . '/modules/categories/index.php');
    exit;
}

// Cek apakah kategori ada
$stmt = $pdo->prepare("SELECT name FROM categories WHERE id = :id");
$stmt->execute(['id' => $id]);
$category = $stmt->fetch();

if (!$category) {
    set_flash('error', 'Kategori tidak ditemukan!');
    header('Location: ' . BASE_URL . '/modules/categories/index.php');
    exit;
}

// Cek apakah masih digunakan oleh produk (Integrity Check)
$stmt_check = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = :id");
$stmt_check->execute(['id' => $id]);
$product_count = $stmt_check->fetchColumn();

if ($product_count > 0) {
    set_flash('error', "Kategori '{$category['name']}' tidak dapat dihapus karena masih digunakan oleh {$product_count} data barang!");
    header('Location: ' . BASE_URL . '/modules/categories/index.php');
    exit;
}

// Hapus kategori
$stmt_del = $pdo->prepare("DELETE FROM categories WHERE id = :id");
$deleted = $stmt_del->execute(['id' => $id]);

if ($deleted) {
    set_flash('success', "Kategori '{$category['name']}' berhasil dihapus!");
} else {
    set_flash('error', "Gagal menghapus kategori!");
}

header('Location: ' . BASE_URL . '/modules/categories/index.php');
exit;
