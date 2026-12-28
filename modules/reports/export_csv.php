<?php
/**
 * Export Laporan ke CSV (Excel-friendly) - Tahap 4
 */
require_once __DIR__ . '/../../includes/auth_check.php';
require_role(['admin']);

require_once __DIR__ . '/../../config/database.php';

$report_type = $_GET['type'] ?? 'summary';
$start_date = trim($_GET['start_date'] ?? date('Y-m-01'));
$end_date = trim($_GET['end_date'] ?? date('Y-m-d'));

$filename = "laporan_{$report_type}_" . date('Ymd_His') . ".csv";

header('Content-Type: text/csv; charset=UTF-8');
header("Content-Disposition: attachment; filename=\"{$filename}\"");

$output = fopen('php://output', 'w');
// UTF-8 BOM agar Excel langsung mengenali karakter dan memisahkan kolom
fwrite($output, "\xEF\xBB\xBF");

if ($report_type === 'inventory') {
    fputcsv($output, ['SKU', 'Nama Barang', 'Kategori', 'Satuan', 'Stok Fisik', 'Min Stok', 'Harga Beli', 'Harga Jual', 'Nilai Aset Stok']);
    $rows = $pdo->query("
        SELECT p.sku, p.name, c.name AS category_name, p.unit, p.stock, p.min_stock, p.purchase_price, p.selling_price, (p.stock * p.purchase_price) AS asset_value
        FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.name ASC
    ")->fetchAll();
    foreach ($rows as $r) {
        fputcsv($output, [
            $r['sku'], $r['name'], $r['category_name'] ?? '-', $r['unit'],
            $r['stock'], $r['min_stock'], $r['purchase_price'], $r['selling_price'], $r['asset_value']
        ]);
    }
} elseif ($report_type === 'stock_in') {
    fputcsv($output, ['Tanggal', 'No. Faktur', 'Supplier', 'SKU', 'Nama Barang', 'Qty', 'Satuan', 'Harga Beli', 'Subtotal', 'Petugas']);
    $stmt = $pdo->prepare("
        SELECT si.transaction_date, si.invoice_number, s.name AS supplier_name, p.sku, p.name AS product_name,
               sid.quantity, p.unit, sid.purchase_price, sid.subtotal, u.name AS user_name
        FROM stock_in si
        JOIN suppliers s ON si.supplier_id = s.id
        JOIN users u ON si.user_id = u.id
        JOIN stock_in_details sid ON si.id = sid.stock_in_id
        JOIN products p ON sid.product_id = p.id
        WHERE si.transaction_date BETWEEN :s AND :e
        ORDER BY si.transaction_date DESC, si.id DESC
    ");
    $stmt->execute(['s' => $start_date, 'e' => $end_date]);
    while ($r = $stmt->fetch()) {
        fputcsv($output, array_values($r));
    }
} else {
    // summary or stock_out: export penjualan & jika summary tambahkan section barang masuk
    fputcsv($output, ['LAPORAN PENJUALAN (BARANG KELUAR)', "Periode: {$start_date} s/d {$end_date}"]);
    fputcsv($output, ['Tanggal', 'No. Nota', 'Pelanggan', 'SKU', 'Nama Barang', 'Qty', 'Satuan', 'Harga Jual', 'Subtotal', 'Kasir']);
    $stmt = $pdo->prepare("
        SELECT so.transaction_date, so.invoice_number, so.customer_name, p.sku, p.name AS product_name,
               sod.quantity, p.unit, sod.selling_price, sod.subtotal, u.name AS user_name
        FROM stock_out so
        JOIN users u ON so.user_id = u.id
        JOIN stock_out_details sod ON so.id = sod.stock_out_id
        JOIN products p ON sod.product_id = p.id
        WHERE so.transaction_date BETWEEN :s AND :e
        ORDER BY so.transaction_date DESC, so.id DESC
    ");
    $stmt->execute(['s' => $start_date, 'e' => $end_date]);
    while ($r = $stmt->fetch()) {
        fputcsv($output, array_values($r));
    }

    if ($report_type === 'summary') {
        fputcsv($output, []);
        fputcsv($output, ['LAPORAN RESTOCK (BARANG MASUK)', "Periode: {$start_date} s/d {$end_date}"]);
        fputcsv($output, ['Tanggal', 'No. Faktur', 'Supplier', 'SKU', 'Nama Barang', 'Qty', 'Satuan', 'Harga Beli', 'Subtotal', 'Petugas']);
        $stmt_in = $pdo->prepare("
            SELECT si.transaction_date, si.invoice_number, s.name AS supplier_name, p.sku, p.name AS product_name,
                   sid.quantity, p.unit, sid.purchase_price, sid.subtotal, u.name AS user_name
            FROM stock_in si
            JOIN suppliers s ON si.supplier_id = s.id
            JOIN users u ON si.user_id = u.id
            JOIN stock_in_details sid ON si.id = sid.stock_in_id
            JOIN products p ON sid.product_id = p.id
            WHERE si.transaction_date BETWEEN :s AND :e
            ORDER BY si.transaction_date DESC, si.id DESC
        ");
        $stmt_in->execute(['s' => $start_date, 'e' => $end_date]);
        while ($r = $stmt_in->fetch()) {
            fputcsv($output, array_values($r));
        }
    }
}

fclose($output);
exit;
