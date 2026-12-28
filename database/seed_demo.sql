-- ========================================================
-- SEED DATA DUMMY LENGKAP (UNTUK PRESENTASI & HOSTING)
-- Import file ini di phpMyAdmin SETELAH database_hosting.sql (atau database.sql)
-- agar Dashboard, Master Data, Stok Kritis, Barang Masuk,
-- Barang Keluar (Kasir), dan Laporan langsung terisi data contoh.
-- ========================================================

-- 1. Kategori Barang (4 Kategori)
INSERT IGNORE INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Sembako & Bahan Pokok', 'Beras, minyak goreng, gula, kopi, dan kebutuhan dapur harian'),
(2, 'Minuman Kemasan', 'Air mineral, teh botol, dan susu UHT siap jual'),
(3, 'Makanan Ringan & Snack', 'Biskuit, wafer, dan aneka camilan kemasan'),
(4, 'Perlengkapan & Kemasan', 'Kantong plastik kemasan dan perlengkapan toko UMKM');

-- 2. Mitra Supplier (3 Supplier)
INSERT IGNORE INTO `suppliers` (`id`, `name`, `phone`, `address`, `email`) VALUES
(1, 'PT Sumber Pangan Makmur', '0800-0000-0001', 'Alamat Contoh 1', 'supplier1@example.com'),
(2, 'CV Berkah Distribusi', '0800-0000-0002', 'Alamat Contoh 2', 'supplier2@example.com'),
(3, 'UD Mitra Jaya Grosir', '0800-0000-0003', 'Alamat Contoh 3', 'supplier3@example.com');

-- 3. Master Data Produk (10 Produk: Aman, Kritis, dan Habis)
INSERT IGNORE INTO `products` (`id`, `sku`, `name`, `category_id`, `unit`, `purchase_price`, `selling_price`, `stock`, `min_stock`) VALUES
(1, 'PRD-001', 'Minyak Goreng Sawit 2L', 1, 'Pouch', 30000.00, 35000.00, 24, 10),
(2, 'PRD-002', 'Beras Ramos Super 5kg', 1, 'Karung', 65000.00, 74000.00, 15, 5),
(3, 'PRD-003', 'Gula Pasir Kristal Putih 1kg', 1, 'Pack', 14500.00, 17500.00, 32, 10),
(4, 'PRD-004', 'Kopi Bubuk Robusta 250gr', 1, 'Pack', 18000.00, 23000.00, 4, 10),
(5, 'PRD-005', 'Air Mineral 600ml (Dus isi 24)', 2, 'Dus', 42000.00, 48000.00, 30, 8),
(6, 'PRD-006', 'Teh Melati Botol 350ml (Karton)', 2, 'Karton', 48000.00, 56000.00, 18, 6),
(7, 'PRD-007', 'Susu UHT Full Cream 1L', 2, 'Kotak', 16500.00, 20000.00, 3, 8),
(8, 'PRD-008', 'Biskuit Wafer Cokelat (Bal)', 3, 'Bal', 52000.00, 62000.00, 12, 4),
(9, 'PRD-009', 'Keripik Singkong Balado 200gr', 3, 'Pack', 11000.00, 15000.00, 0, 5),
(10, 'PRD-010', 'Plastik Kemasan HD 24 (Pack)', 4, 'Pack', 12000.00, 16000.00, 25, 10);

-- 4. Transaksi Barang Masuk / Inbound (3 Faktur)
INSERT IGNORE INTO `stock_in` (`id`, `invoice_number`, `supplier_id`, `user_id`, `transaction_date`, `notes`, `total_amount`) VALUES
(1, 'IN-20261202-001', 1, 2, '2026-12-02', 'Pengiriman rutin sembako awal bulan', 1575000.00),
(2, 'IN-20261205-001', 2, 2, '2026-12-05', 'Restock minuman kemasan', 2010000.00),
(3, 'IN-20261208-001', 3, 1, '2026-12-08', 'Pengadaan snack & plastik kemasan', 1080000.00);

INSERT IGNORE INTO `stock_in_details` (`id`, `stock_in_id`, `product_id`, `quantity`, `purchase_price`, `subtotal`) VALUES
(1, 1, 1, 20, 30000.00, 600000.00),
(2, 1, 2, 15, 65000.00, 975000.00),
(3, 2, 5, 25, 42000.00, 1050000.00),
(4, 2, 6, 20, 48000.00, 960000.00),
(5, 3, 8, 15, 52000.00, 780000.00),
(6, 3, 10, 25, 12000.00, 300000.00);

-- 5. Transaksi Barang Keluar / Penjualan Kasir (3 Nota)
INSERT IGNORE INTO `stock_out` (`id`, `invoice_number`, `customer_name`, `user_id`, `transaction_date`, `notes`, `total_amount`) VALUES
(1, 'OUT-20261206-001', 'Toko Kelontong Berkah', 3, '2026-12-06', 'Pembelian grosir tunai', 245000.00),
(2, 'OUT-20261209-001', 'Warung Bu Sari', 3, '2026-12-09', 'Pembayaran QRIS', 352000.00),
(3, 'OUT-20261210-001', 'Pelanggan Umum', 3, '2026-12-10', 'Pembelian langsung di kasir', 334000.00);

INSERT IGNORE INTO `stock_out_details` (`id`, `stock_out_id`, `product_id`, `quantity`, `selling_price`, `subtotal`) VALUES
(1, 1, 1, 4, 35000.00, 140000.00),
(2, 1, 3, 6, 17500.00, 105000.00),
(3, 2, 5, 5, 48000.00, 240000.00),
(4, 2, 6, 2, 56000.00, 112000.00),
(5, 3, 2, 2, 74000.00, 148000.00),
(6, 3, 8, 3, 62000.00, 186000.00);
