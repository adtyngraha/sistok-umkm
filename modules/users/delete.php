<?php
/**
 * Hapus User - Tahap 4
 */
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin']);

require_once __DIR__ . '/../../config/database.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . '/modules/users/index.php');
    exit;
}

if ($id === (int)$_SESSION['user_id']) {
    set_flash('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang login!');
    header('Location: ' . BASE_URL . '/modules/users/index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT username FROM users WHERE id = :id");
$stmt->execute(['id' => $id]);
$user = $stmt->fetch();

if (!$user) {
    set_flash('error', 'User tidak ditemukan!');
    header('Location: ' . BASE_URL . '/modules/users/index.php');
    exit;
}

$in_stmt = $pdo->prepare("SELECT COUNT(*) FROM stock_in WHERE user_id = :id");
$in_stmt->execute(['id' => $id]);
$in_count = (int)$in_stmt->fetchColumn();

$out_stmt = $pdo->prepare("SELECT COUNT(*) FROM stock_out WHERE user_id = :id");
$out_stmt->execute(['id' => $id]);
$out_count = (int)$out_stmt->fetchColumn();

if ($in_count > 0 || $out_count > 0) {
    set_flash('error', "User '{$user['username']}' tidak dapat dihapus karena tercatat pada riwayat transaksi. Silakan ubah statusnya menjadi Nonaktif melalui menu Edit.");
    header('Location: ' . BASE_URL . '/modules/users/index.php');
    exit;
}

$stmt_del = $pdo->prepare("DELETE FROM users WHERE id = :id");
if ($stmt_del->execute(['id' => $id])) {
    set_flash('success', "User '{$user['username']}' berhasil dihapus!");
} else {
    set_flash('error', 'Gagal menghapus user!');
}

header('Location: ' . BASE_URL . '/modules/users/index.php');
exit;
