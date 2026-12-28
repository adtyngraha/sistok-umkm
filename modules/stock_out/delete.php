<?php
/**
 * Batalkan & Hapus Transaksi Barang Keluar (Khusus Admin) - Tahap 3
 */
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin']);

require_once __DIR__ . '/../../config/database.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . '/modules/stock_out/index.php');
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT invoice_number FROM stock_out WHERE id = :id FOR UPDATE");
    $stmt->execute(['id' => $id]);
    $trx = $stmt->fetch();

    if (!$trx) {
        throw new Exception('Transaksi penjualan tidak ditemukan!');
    }

    $stmt_det = $pdo->prepare("SELECT product_id, quantity FROM stock_out_details WHERE stock_out_id = :id");
    $stmt_det->execute(['id' => $id]);
    $details = $stmt_det->fetchAll();

    $stmt_upd = $pdo->prepare("UPDATE products SET stock = stock + :qty WHERE id = :id");
    foreach ($details as $d) {
        $stmt_upd->execute([
            'qty' => $d['quantity'],
            'id' => $d['product_id']
        ]);
    }

    $stmt_del = $pdo->prepare("DELETE FROM stock_out WHERE id = :id");
    $stmt_del->execute(['id' => $id]);

    $pdo->commit();
    set_flash('success', "Transaksi penjualan '{$trx['invoice_number']}' berhasil dibatalkan dan stok barang telah dikembalikan.");
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', $e->getMessage());
}

header('Location: ' . BASE_URL . '/modules/stock_out/index.php');
exit;
