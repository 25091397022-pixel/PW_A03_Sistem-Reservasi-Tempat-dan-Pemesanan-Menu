-- Database: db_reservasi_resto
-- Proyek Pemrograman Web - Kelompok A03 (UNESA 2026)
-- Outlet Referensi: Teman Setia Surabaya

CREATE DATABASE IF NOT EXISTS `db_reservasi_resto` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_reservasi_resto`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `promos`;
DROP TABLE IF EXISTS `menus`;
DROP TABLE IF EXISTS `menu_categories`;
DROP TABLE IF EXISTS `reservations`;
DROP TABLE IF EXISTS `dining_tables`;
DROP TABLE IF EXISTS `areas`;
DROP TABLE IF EXISTS `outlets`;
DROP TABLE IF EXISTS `users`;

-- 1. users
CREATE TABLE `users` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `username` VARCHAR(50) NULL UNIQUE,
    `email` VARCHAR(100) NULL UNIQUE,
    `phone` VARCHAR(20) NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'cashier', 'customer') NOT NULL DEFAULT 'customer',
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. outlets
CREATE TABLE `outlets` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `address` TEXT NOT NULL,
    `phone` VARCHAR(20) NULL,
    `open_time` TIME NOT NULL DEFAULT '07:00:00',
    `close_time` TIME NOT NULL DEFAULT '22:00:00',
    `service_rate` DECIMAL(5,2) NOT NULL DEFAULT 3.00,
    `tax_rate` DECIMAL(5,2) NOT NULL DEFAULT 10.00,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. areas
CREATE TABLE `areas` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `outlet_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(50) NOT NULL,
    `description` VARCHAR(255) NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_areas_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. dining_tables
CREATE TABLE `dining_tables` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `area_id` BIGINT UNSIGNED NOT NULL,
    `table_number` VARCHAR(10) NOT NULL,
    `capacity` TINYINT UNSIGNED NOT NULL DEFAULT 4,
    `status` ENUM('available', 'reserved', 'occupied', 'inactive') NOT NULL DEFAULT 'available',
    `pos_x` INT NOT NULL DEFAULT 1,
    `pos_y` INT NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_area_table` (`area_id`, `table_number`),
    CONSTRAINT `fk_tables_area` FOREIGN KEY (`area_id`) REFERENCES `areas`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. reservations
CREATE TABLE `reservations` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `reservation_code` VARCHAR(20) NOT NULL UNIQUE,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `dining_table_id` BIGINT UNSIGNED NOT NULL,
    `guest_name` VARCHAR(100) NOT NULL,
    `pax` TINYINT UNSIGNED NOT NULL,
    `reservation_date` DATE NOT NULL,
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `status` ENUM('pending', 'confirmed', 'checked_in', 'completed', 'cancelled', 'no_show') NOT NULL DEFAULT 'pending',
    `deposit_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_res_conflict` (`dining_table_id`, `reservation_date`, `start_time`, `end_time`, `status`),
    CONSTRAINT `fk_res_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_res_table` FOREIGN KEY (`dining_table_id`) REFERENCES `dining_tables`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 6. menu_categories
CREATE TABLE `menu_categories` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL,
    `type` ENUM('food', 'beverage', 'other') NOT NULL DEFAULT 'food',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 7. menus
CREATE TABLE `menus` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `menu_category_id` BIGINT UNSIGNED NOT NULL,
    `code` VARCHAR(20) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `price` DECIMAL(12,2) NOT NULL,
    `image` VARCHAR(255) NULL,
    `stock` INT NULL,
    `is_available` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_menus_category` FOREIGN KEY (`menu_category_id`) REFERENCES `menu_categories`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 8. promos
CREATE TABLE `promos` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(30) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `discount_type` ENUM('percent', 'nominal') NOT NULL DEFAULT 'percent',
    `discount_value` DECIMAL(12,2) NOT NULL,
    `min_order` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 9. orders
CREATE TABLE `orders` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_number` VARCHAR(30) NOT NULL UNIQUE,
    `reservation_id` BIGINT UNSIGNED NULL,
    `dining_table_id` BIGINT UNSIGNED NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `promo_id` BIGINT UNSIGNED NULL,
    `guest_name` VARCHAR(100) NOT NULL,
    `pax` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `order_type` ENUM('dine_in', 'takeaway') NOT NULL DEFAULT 'dine_in',
    `status` ENUM('draft', 'ordered', 'paid', 'cancelled') NOT NULL DEFAULT 'draft',
    `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `service_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `tax_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_orders_res` FOREIGN KEY (`reservation_id`) REFERENCES `reservations`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_orders_table` FOREIGN KEY (`dining_table_id`) REFERENCES `dining_tables`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_orders_promo` FOREIGN KEY (`promo_id`) REFERENCES `promos`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 10. order_items
CREATE TABLE `order_items` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` BIGINT UNSIGNED NOT NULL,
    `menu_id` BIGINT UNSIGNED NOT NULL,
    `quantity` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `unit_price` DECIMAL(12,2) NOT NULL,
    `line_total` DECIMAL(12,2) NOT NULL,
    `notes` VARCHAR(255) NULL,
    `kitchen_status` ENUM('new', 'cooking', 'ready', 'served') NOT NULL DEFAULT 'new',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_items_menu` FOREIGN KEY (`menu_id`) REFERENCES `menus`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 11. payments
CREATE TABLE `payments` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` BIGINT UNSIGNED NOT NULL,
    `cashier_id` BIGINT UNSIGNED NOT NULL,
    `method` ENUM('cash', 'qris', 'debit', 'transfer') NOT NULL DEFAULT 'cash',
    `amount` DECIMAL(12,2) NOT NULL,
    `reference_no` VARCHAR(50) NULL,
    `status` ENUM('pending', 'success', 'failed') NOT NULL DEFAULT 'success',
    `paid_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_payments_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ==========================================
-- SEED DATA AWAL - TEMAN SETIA SURABAYA
-- ==========================================
-- Password semua akun demo adalah: password
INSERT INTO `users` (`name`, `username`, `email`, `phone`, `password`, `role`) VALUES
('Admin TSS-Dhana', 'admin', 'admin@temansetia.id', '081234567890', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Kasir Vita', 'kasir1', 'kasir@temansetia.id', '081234567891', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'cashier'),
('Zaskiya Pelanggan', NULL, 'zaskiya@gmail.com', '085611223344', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer');

INSERT INTO `outlets` (`name`, `address`, `phone`, `open_time`, `close_time`, `service_rate`, `tax_rate`) VALUES
('Teman Setia Surabaya', 'Jl. Tunjungan No. 45, Surabaya', '031-5551234', '07:00:00', '22:00:00', 3.00, 10.00);

INSERT INTO `areas` (`outlet_id`, `name`, `description`) VALUES
(1, 'Lt 1 Indoor', 'Area utama lantai 1 ber-AC'),
(1, 'Lt 2 Outdoor', 'Area balkon semi-terbuka'),
(1, 'Lt 2 VIP', 'Ruang privat kapasitas besar');

INSERT INTO `dining_tables` (`area_id`, `table_number`, `capacity`, `status`, `pos_x`, `pos_y`) VALUES
(1, '01', 2, 'available', 1, 1),
(1, '02', 4, 'available', 2, 1),
(1, '03', 4, 'available', 3, 1),
(1, '04', 6, 'available', 1, 2),
(1, '05', 4, 'available', 2, 2),
(2, '06', 4, 'available', 1, 1),
(2, '07', 4, 'available', 2, 1),
(3, 'VIP-1', 10, 'available', 1, 1);

INSERT INTO `menu_categories` (`name`, `type`) VALUES
('Bubur & Makanan Utama', 'food'),
('Roti Bakar & Camilan', 'food'),
('Teh & Kopi Klasik', 'beverage'),
('Topping & Tambahan', 'other');

INSERT INTO `menus` (`menu_category_id`, `code`, `name`, `description`, `price`, `stock`, `is_available`) VALUES
(1, 'FD001', 'Bubur Bakar Claypot', 'Bubur ayam khas Teman Setia disajikan panas dalam claypot dengan cakwe dan telur', 32000, 50, 1),
(1, 'FD002', 'Nasi Goreng Setia', 'Nasi goreng rempah khas dengan sate ayam, telur mata sapi, dan acar', 35000, 45, 1),
(1, 'FD003', 'Mie Goreng Seafood', 'Mie goreng wok-hei dengan udang, cumi segar, dan sayuran', 34000, 40, 1),
(2, 'SN001', 'Roti Bakar Cokelat Keju', 'Roti gandum tebal panggang mentega dengan lumeran cokelat dan parutan keju', 20000, 60, 1),
(2, 'SN002', 'Roti Bakar Srikaya', 'Roti panggang klasik dengan selai srikaya pandan homemade', 18000, 60, 1),
(3, 'BV001', 'Teh Tarik Panas', 'Teh hitam pilihan ditarik dengan susu kental manis racikan khas', 16000, 100, 1),
(3, 'BV002', 'Kopi Susu Setia', 'Espresso robusta pilihan dengan gula aren organik dan susu segar', 22000, 100, 1),
(3, 'BV003', 'Es Teh Lemon Sereh', 'Minuman segar perpaduan teh, perasan lemon, dan aroma sereh', 18000, 80, 1);

INSERT INTO `promos` (`code`, `name`, `discount_type`, `discount_value`, `min_order`, `start_date`, `end_date`, `is_active`) VALUES
('HEMAT10', 'Diskon Pembukaan 10%', 'percent', 10.00, 50000, '2026-01-01', '2026-12-31', 1),
('POTONG15K', 'Potongan Langsung Rp 15.000', 'nominal', 15000.00, 100000, '2026-01-01', '2026-12-31', 1);

-- Data contoh transaksi selesai agar Dashboard langsung terisi saat dibuka
INSERT INTO `orders` (`order_number`, `dining_table_id`, `user_id`, `guest_name`, `pax`, `order_type`, `status`, `subtotal`, `discount_amount`, `service_amount`, `tax_amount`, `total_amount`, `created_at`) VALUES
('TS-0101', 5, 2, 'Budi Santoso', 3, 'dine_in', 'paid', 116000, 0, 3480, 11948, 131428, NOW() - INTERVAL 1 DAY),
('TS-0100', 2, 2, 'Siti Aminah', 2, 'dine_in', 'paid', 78000, 0, 2340, 8034, 88374, NOW() - INTERVAL 2 DAY);

INSERT INTO `order_items` (`order_id`, `menu_id`, `quantity`, `unit_price`, `line_total`, `kitchen_status`) VALUES
(1, 1, 2, 32000, 64000, 'served'),
(1, 6, 2, 16000, 32000, 'served'),
(1, 4, 1, 20000, 20000, 'served'),
(2, 2, 1, 35000, 35000, 'served'),
(2, 7, 1, 22000, 22000, 'served'),
(2, 8, 1, 18000, 18000, 'served');

INSERT INTO `payments` (`order_id`, `cashier_id`, `method`, `amount`, `reference_no`, `status`, `paid_at`) VALUES
(1, 2, 'qris', 131428, 'QRIS-2026121501', 'success', NOW() - INTERVAL 1 DAY),
(2, 2, 'cash', 88374, NULL, 'success', NOW() - INTERVAL 2 DAY);
