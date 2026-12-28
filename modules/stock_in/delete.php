<?php
/**
 * Batalkan & Hapus Transaksi Barang Masuk (Khusus Admin) - Tahap 3
 */
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin']);

require_once __DIR__ . '/../../config/database.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . '/modules/stock_in/index.php');
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT invoice_number FROM stock_in WHERE id = :id FOR UPDATE");
    $stmt->execute(['id' => $id]);
    $trx = $stmt->fetch();

    if (!$trx) {
        throw new Exception('Transaksi barang masuk tidak ditemukan!');
    }

    // Ambil detail item & pastikan pengurangan stok tidak membuat stok minus
    $stmt_det = $pdo->prepare("
        SELECT sid.product_id, sid.quantity, p.name, p.stock
        FROM stock_in_details sid
        JOIN products p ON sid.product_id = p.id
        WHERE sid.stock_in_id = :id
        FOR UPDATE
    ");
    $stmt_det->execute(['id' => $id]);
    $details = $stmt_det->fetchAll();

    foreach ($details as $d) {
        if ((int)$d['stock'] < (int)$d['quantity']) {
            throw new Exception("Tidak dapat membatalkan faktur '{$trx['invoice_number']}' karena stok barang '{$d['name']}' saat ini ({$d['stock']}) lebih kecil dari jumlah masuk ({$d['quantity']}). Barang kemungkinan sudah terjual.");
        }
    }

    $stmt_upd = $pdo->prepare("UPDATE products SET stock = stock - :qty WHERE id = :id");
    foreach ($details as $d) {
        $stmt_upd->execute([
            'qty' => $d['quantity'],
            'id' => $d['product_id']
        ]);
    }

    // Hapus stock_in (stock_in_details otomatis terhapus via ON DELETE CASCADE)
    $stmt_del = $pdo->prepare("DELETE FROM stock_in WHERE id = :id");
    $stmt_del->execute(['id' => $id]);

    $pdo->commit();
    set_flash('success', "Transaksi barang masuk '{$trx['invoice_number']}' berhasil dibatalkan dan stok dikembalikan.");
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', $e->getMessage());
}

header('Location: ' . BASE_URL . '/modules/stock_in/index.php');
exit;
