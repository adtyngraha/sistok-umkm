-- ========================================================
-- Database SiStok UMKM (VERSI HOSTING / SHARED HOSTING)
-- Tanpa CREATE DATABASE & USE agar langsung bisa di-import
-- ke database yang sudah dibuat melalui cPanel / InfinityFree.
--
-- Mahasiswa: Aditya D. Nugraha
-- ========================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";

-- --------------------------------------------------------
-- 1. Tabel Roles (Untuk RBAC: Role-Based Access Control)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `roles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `role_name` VARCHAR(50) NOT NULL UNIQUE,
    `display_name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2. Tabel Users (Pengguna Sistem dengan Role)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `role_id` INT NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. Tabel Kategori Barang
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. Tabel Supplier (Pemasok Barang)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `suppliers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(25) NOT NULL,
    `address` TEXT NULL,
    `email` VARCHAR(100) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. Tabel Produk / Barang
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sku` VARCHAR(50) NOT NULL UNIQUE,
    `name` VARCHAR(200) NOT NULL,
    `category_id` INT NOT NULL,
    `unit` VARCHAR(30) NOT NULL DEFAULT 'Pcs',
    `purchase_price` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `selling_price` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `stock` INT NOT NULL DEFAULT 0,
    `min_stock` INT NOT NULL DEFAULT 5,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. Tabel Transaksi Barang Masuk (Restock / Inbound)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stock_in` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `invoice_number` VARCHAR(50) NOT NULL UNIQUE,
    `supplier_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `transaction_date` DATE NOT NULL,
    `notes` TEXT NULL,
    `total_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`supplier_id`) REFERENCES `suppliers`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Detail Item Barang Masuk
CREATE TABLE IF NOT EXISTS `stock_in_details` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `stock_in_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `quantity` INT NOT NULL,
    `purchase_price` DECIMAL(15, 2) NOT NULL,
    `subtotal` DECIMAL(15, 2) NOT NULL,
    FOREIGN KEY (`stock_in_id`) REFERENCES `stock_in`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 7. Tabel Transaksi Barang Keluar (Penjualan / Outbound)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stock_out` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `invoice_number` VARCHAR(50) NOT NULL UNIQUE,
    `customer_name` VARCHAR(150) NOT NULL DEFAULT 'Umum',
    `user_id` INT NOT NULL,
    `transaction_date` DATE NOT NULL,
    `notes` TEXT NULL,
    `total_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Detail Item Barang Keluar
CREATE TABLE IF NOT EXISTS `stock_out_details` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `stock_out_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `quantity` INT NOT NULL,
    `selling_price` DECIMAL(15, 2) NOT NULL,
    `subtotal` DECIMAL(15, 2) NOT NULL,
    FOREIGN KEY (`stock_out_id`) REFERENCES `stock_out`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- SEED DATA AKUN RBAC DEFAULT
-- ========================================================
INSERT IGNORE INTO `roles` (`id`, `role_name`, `display_name`, `description`) VALUES
(1, 'admin', 'Super Admin / Owner', 'Akses penuh ke semua modul, laporan keuangan, dan manajemen user'),
(2, 'gudang', 'Staff Gudang', 'Akses ke manajemen stok barang, kategori, supplier, dan barang masuk'),
(3, 'kasir', 'Kasir / Penjualan', 'Akses ke transaksi barang keluar, cek stok ketersediaan, dan nota');

-- Password default: 'admin123', 'gudang123', 'kasir123'
INSERT IGNORE INTO `users` (`id`, `role_id`, `name`, `username`, `password`, `is_active`) VALUES
(1, 1, 'Admin Demo (Owner)', 'admin', '$2y$12$0QLKsxHPMLjbU10kMlUbBuZfAdZYOJwtog.aYBDTd694iTiSFyufu', 1),
(2, 2, 'Budi Staff Gudang', 'gudang', '$2y$12$jrn3hG78AcXOGZ26VLXChOtGNtq3IRBw8PGHrAyC8ECJZvrY4fYnm', 1),
(3, 3, 'Siti Kasir Penjualan', 'kasir', '$2y$12$qO/Lio6JNaiI6q2CxS98FeklOj9/jjxTKn3TUp.cs5CXqG/RJZBfC', 1);
