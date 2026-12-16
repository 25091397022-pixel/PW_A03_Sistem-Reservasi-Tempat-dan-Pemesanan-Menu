-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 16 Des 2026 pada 19.34
-- Versi server: 10.11.16-MariaDB
-- Versi PHP: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `db_reservasi_resto`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `areas`
--

CREATE TABLE `areas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `outlet_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `areas`
--

INSERT INTO `areas` (`id`, `outlet_id`, `name`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Lt 1 Indoor', 'Area utama lantai 1 ber-AC', 1, '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(2, 1, 'Lt 2 Outdoor', 'Area balkon semi-terbuka', 1, '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(3, 1, 'Lt 2 VIP', 'Ruang privat kapasitas besar', 1, '2026-12-16 06:08:23', '2026-12-16 06:08:23');

-- --------------------------------------------------------

--
-- Struktur dari tabel `dining_tables`
--

CREATE TABLE `dining_tables` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `area_id` bigint(20) UNSIGNED NOT NULL,
  `table_number` varchar(10) NOT NULL,
  `capacity` tinyint(3) UNSIGNED NOT NULL DEFAULT 4,
  `status` enum('available','reserved','occupied','inactive') NOT NULL DEFAULT 'available',
  `pos_x` int(11) NOT NULL DEFAULT 1,
  `pos_y` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `dining_tables`
--

INSERT INTO `dining_tables` (`id`, `area_id`, `table_number`, `capacity`, `status`, `pos_x`, `pos_y`, `created_at`, `updated_at`) VALUES
(1, 1, '01', 2, 'available', 1, 1, '2026-12-16 06:08:23', '2026-12-16 17:34:22'),
(2, 1, '02', 4, 'available', 2, 1, '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(3, 1, '03', 4, 'available', 3, 1, '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(4, 1, '04', 6, 'available', 1, 2, '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(5, 1, '05', 4, 'available', 2, 2, '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(6, 2, '06', 4, 'available', 1, 1, '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(7, 2, '07', 4, 'available', 2, 1, '2026-12-16 06:08:23', '2026-12-16 17:27:43'),
(8, 3, 'VIP-1', 10, 'available', 1, 1, '2026-12-16 06:08:23', '2026-12-16 06:08:23');

-- --------------------------------------------------------

--
-- Struktur dari tabel `menus`
--

CREATE TABLE `menus` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `menu_category_id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `stock` int(11) DEFAULT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `image_url` varchar(255) DEFAULT 'default-menu.jpg'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `menus`
--

INSERT INTO `menus` (`id`, `menu_category_id`, `code`, `name`, `description`, `price`, `image`, `stock`, `is_available`, `created_at`, `updated_at`, `image_url`) VALUES
(1, 1, 'FD001', 'Bubur Bakar Claypot', 'Bubur ayam khas Teman Setia disajikan panas dalam claypot dengan cakwe dan telur', 32000.00, 'menu-261216084307-23bc95.jpeg', 50, 1, '2026-12-16 06:08:23', '2026-12-16 07:43:07', 'default-menu.jpg'),
(2, 1, 'FD002', 'Nasi Goreng Setia', 'Nasi goreng rempah khas dengan sate ayam, telur mata sapi, dan acar', 35000.00, 'menu-261216180324-d4f39f.jpeg', 45, 1, '2026-12-16 06:08:23', '2026-12-16 17:03:24', 'default-menu.jpg'),
(3, 1, 'FD003', 'Mie Goreng Seafood', 'Mie goreng wok-hei dengan udang, cumi segar, dan sayuran', 34000.00, 'menu-261216180310-782782.jpeg', 40, 1, '2026-12-16 06:08:23', '2026-12-16 17:03:10', 'default-menu.jpg'),
(4, 2, 'SN001', 'Roti Bakar Cokelat Keju', 'Roti gandum tebal panggang mentega dengan lumeran cokelat dan parutan keju', 20000.00, 'menu-261216180343-cbf117.jpeg', 60, 1, '2026-12-16 06:08:23', '2026-12-16 17:03:43', 'default-menu.jpg'),
(5, 2, 'SN002', 'Roti Bakar Srikaya', 'Roti panggang klasik dengan selai srikaya pandan homemade', 18000.00, 'menu-261216180400-235f7e.jpeg', 60, 1, '2026-12-16 06:08:23', '2026-12-16 17:04:00', 'default-menu.jpg'),
(6, 3, 'BV001', 'Teh Tarik Panas', 'Teh hitam pilihan ditarik dengan susu kental manis racikan khas', 16000.00, 'menu-261216180446-45e64a.jpeg', 100, 1, '2026-12-16 06:08:23', '2026-12-16 17:04:46', 'default-menu.jpg'),
(7, 3, 'BV002', 'Kopi Susu Setia', 'Espresso robusta pilihan dengan gula aren organik dan susu segar', 22000.00, 'menu-261216180435-a9f63b.jpeg', 100, 1, '2026-12-16 06:08:23', '2026-12-16 17:04:35', 'default-menu.jpg'),
(8, 3, 'BV003', 'Es Teh Lemon Sereh', 'Minuman segar perpaduan teh, perasan lemon, dan aroma sereh', 18000.00, 'menu-261216180421-1b18d6.jpeg', 80, 1, '2026-12-16 06:08:23', '2026-12-16 17:04:21', 'default-menu.jpg'),
(9, 3, 'BV004', 'Es Batu', 'Es Batu Cube', 1000.00, 'menu-261216180820-f36ebf.jpeg', 1000, 1, '2026-12-16 17:06:29', '2026-12-16 17:08:20', 'default-menu.jpg');

-- --------------------------------------------------------

--
-- Struktur dari tabel `menu_categories`
--

CREATE TABLE `menu_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL,
  `type` enum('food','beverage','other') NOT NULL DEFAULT 'food',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `menu_categories`
--

INSERT INTO `menu_categories` (`id`, `name`, `type`, `created_at`, `updated_at`) VALUES
(1, 'Bubur & Makanan Utama', 'food', '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(2, 'Roti Bakar & Camilan', 'food', '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(3, 'Teh & Kopi Klasik', 'beverage', '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(4, 'Topping & Tambahan', 'other', '2026-12-16 06:08:23', '2026-12-16 06:08:23');

-- --------------------------------------------------------

--
-- Struktur dari tabel `orders`
--

CREATE TABLE `orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_number` varchar(30) NOT NULL,
  `reservation_id` bigint(20) UNSIGNED DEFAULT NULL,
  `dining_table_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `promo_id` bigint(20) UNSIGNED DEFAULT NULL,
  `guest_name` varchar(100) NOT NULL,
  `pax` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `order_type` enum('dine_in','takeaway') NOT NULL DEFAULT 'dine_in',
  `status` enum('draft','ordered','paid','cancelled') NOT NULL DEFAULT 'draft',
  `void_reason` varchar(255) DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `service_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `orders`
--

INSERT INTO `orders` (`id`, `order_number`, `reservation_id`, `dining_table_id`, `user_id`, `promo_id`, `guest_name`, `pax`, `order_type`, `status`, `void_reason`, `subtotal`, `discount_amount`, `service_amount`, `tax_amount`, `total_amount`, `created_at`, `updated_at`) VALUES
(1, 'TS-0101', NULL, 5, 2, NULL, 'Budi Santoso', 3, 'dine_in', 'paid', NULL, 116000.00, 0.00, 3480.00, 11948.00, 131428.00, '2026-12-15 06:08:23', '2026-12-16 06:08:23'),
(2, 'TS-0100', NULL, 2, 2, NULL, 'Siti Aminah', 2, 'dine_in', 'paid', NULL, 78000.00, 0.00, 2340.00, 8034.00, 88374.00, '2026-12-14 06:08:23', '2026-12-16 06:08:23'),
(3, 'TS-261216-423', NULL, 1, 2, 1, 'Zaskiya', 2, 'dine_in', 'paid', NULL, 86000.00, 8600.00, 2322.00, 7972.00, 87694.00, '2026-12-16 06:14:35', '2026-12-16 06:24:10'),
(4, 'ORD-261216-1B8C', 1, 1, 3, 2, 'Adia Mecca', 2, 'dine_in', 'paid', NULL, 106000.00, 15000.00, 2730.00, 9373.00, 103103.00, '2026-12-16 06:20:22', '2026-12-16 06:45:55'),
(5, 'TS-261216-119', NULL, 7, 2, 1, 'Intan', 4, 'dine_in', 'paid', NULL, 225000.00, 22500.00, 6075.00, 20858.00, 229433.00, '2026-12-16 06:47:22', '2026-12-16 17:27:43'),
(6, 'ORD-261216-CD06', 2, 8, 3, NULL, 'Zaskiya', 10, 'dine_in', 'draft', NULL, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-12-16 06:52:25', '2026-12-16 06:52:25'),
(7, 'TS-261216-176', NULL, 1, 2, 1, 'Abdul', 2, 'dine_in', 'cancelled', NULL, 32000.00, 0.00, 960.00, 3296.00, 36256.00, '2026-12-16 17:32:30', '2026-12-16 17:34:22');

-- --------------------------------------------------------

--
-- Struktur dari tabel `order_items`
--

CREATE TABLE `order_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `menu_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `unit_price` decimal(12,2) NOT NULL,
  `line_total` decimal(12,2) NOT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `kitchen_status` enum('new','cooking','ready','served') NOT NULL DEFAULT 'new',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `menu_id`, `quantity`, `unit_price`, `line_total`, `notes`, `kitchen_status`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 2, 32000.00, 64000.00, NULL, 'served', '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(2, 1, 6, 2, 16000.00, 32000.00, NULL, 'served', '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(3, 1, 4, 1, 20000.00, 20000.00, NULL, 'served', '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(4, 2, 2, 1, 35000.00, 35000.00, NULL, 'served', '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(5, 2, 7, 1, 22000.00, 22000.00, NULL, 'served', '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(6, 2, 8, 1, 18000.00, 18000.00, NULL, 'served', '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(7, 3, 5, 1, 18000.00, 18000.00, '', 'cooking', '2026-12-16 06:14:55', '2026-12-16 06:21:39'),
(8, 3, 1, 1, 32000.00, 32000.00, 'no kacang', 'cooking', '2026-12-16 06:15:16', '2026-12-16 06:21:43'),
(9, 3, 8, 2, 18000.00, 36000.00, '1 less sweet', 'cooking', '2026-12-16 06:15:41', '2026-12-16 06:21:44'),
(10, 4, 1, 1, 32000.00, 32000.00, NULL, 'served', '2026-12-16 06:20:22', '2026-12-16 06:43:33'),
(11, 4, 3, 1, 34000.00, 34000.00, NULL, 'served', '2026-12-16 06:20:22', '2026-12-16 06:43:33'),
(12, 4, 8, 1, 18000.00, 18000.00, NULL, 'served', '2026-12-16 06:20:22', '2026-12-16 06:43:32'),
(13, 4, 7, 1, 22000.00, 22000.00, NULL, 'served', '2026-12-16 06:20:22', '2026-12-16 06:43:31'),
(14, 5, 1, 2, 32000.00, 64000.00, '', 'cooking', '2026-12-16 06:47:31', '2026-12-16 06:51:24'),
(15, 5, 2, 1, 35000.00, 35000.00, '', 'cooking', '2026-12-16 06:47:35', '2026-12-16 06:51:26'),
(16, 5, 3, 1, 34000.00, 34000.00, '', 'cooking', '2026-12-16 06:47:39', '2026-12-16 06:51:27'),
(17, 5, 8, 4, 18000.00, 72000.00, '', 'cooking', '2026-12-16 06:47:48', '2026-12-16 06:51:28'),
(18, 5, 4, 1, 20000.00, 20000.00, '', 'cooking', '2026-12-16 06:47:55', '2026-12-16 06:51:30'),
(19, 7, 1, 1, 32000.00, 32000.00, 'no kacang', 'new', '2026-12-16 17:32:48', '2026-12-16 17:32:48');

-- --------------------------------------------------------

--
-- Struktur dari tabel `outlets`
--

CREATE TABLE `outlets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `address` text NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `open_time` time NOT NULL DEFAULT '07:00:00',
  `close_time` time NOT NULL DEFAULT '22:00:00',
  `service_rate` decimal(5,2) NOT NULL DEFAULT 3.00,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 10.00,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `outlets`
--

INSERT INTO `outlets` (`id`, `name`, `address`, `phone`, `open_time`, `close_time`, `service_rate`, `tax_rate`, `created_at`, `updated_at`) VALUES
(1, 'Teman Setia Surabaya', 'Jl. Tunjungan No. 45, Surabaya', '031-5551234', '07:00:00', '22:00:00', 3.00, 10.00, '2026-12-16 06:08:23', '2026-12-16 06:08:23');

-- --------------------------------------------------------

--
-- Struktur dari tabel `payments`
--

CREATE TABLE `payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `cashier_id` bigint(20) UNSIGNED NOT NULL,
  `method` enum('cash','qris','debit','transfer') NOT NULL DEFAULT 'cash',
  `amount` decimal(12,2) NOT NULL,
  `reference_no` varchar(50) DEFAULT NULL,
  `status` enum('pending','success','failed') NOT NULL DEFAULT 'success',
  `paid_at` datetime NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `payments`
--

INSERT INTO `payments` (`id`, `order_id`, `cashier_id`, `method`, `amount`, `reference_no`, `status`, `paid_at`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 'qris', 131428.00, 'QRIS-2026121501', 'success', '2026-12-15 13:08:23', '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(2, 2, 2, 'cash', 88374.00, NULL, 'success', '2026-12-14 13:08:23', '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(3, 3, 2, 'debit', 87694.00, NULL, 'success', '2026-12-16 13:24:10', '2026-12-16 06:24:10', '2026-12-16 06:24:10'),
(4, 4, 2, 'debit', 103103.00, NULL, 'success', '2026-12-16 13:45:55', '2026-12-16 06:45:55', '2026-12-16 06:45:55'),
(5, 5, 2, 'cash', 229433.00, NULL, 'success', '2026-12-17 00:27:43', '2026-12-16 17:27:43', '2026-12-16 17:27:43');

-- --------------------------------------------------------

--
-- Struktur dari tabel `promos`
--

CREATE TABLE `promos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(30) NOT NULL,
  `name` varchar(100) NOT NULL,
  `discount_type` enum('percent','nominal') NOT NULL DEFAULT 'percent',
  `discount_value` decimal(12,2) NOT NULL,
  `min_order` decimal(12,2) NOT NULL DEFAULT 0.00,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `promos`
--

INSERT INTO `promos` (`id`, `code`, `name`, `discount_type`, `discount_value`, `min_order`, `start_date`, `end_date`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'HEMAT10', 'Diskon Pembukaan 10%', 'percent', 10.00, 50000.00, '2026-01-01', '2026-12-31', 1, '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(2, 'POTONG15K', 'Potongan Langsung Rp 15.000', 'nominal', 15000.00, 100000.00, '2026-01-01', '2026-12-31', 1, '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(3, 'NATARUASIK', 'NATARU', 'percent', 26.00, 50000.00, '2026-12-23', '2027-01-04', 1, '2026-12-16 06:49:40', '2026-12-16 06:49:40');

-- --------------------------------------------------------

--
-- Struktur dari tabel `reservations`
--

CREATE TABLE `reservations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reservation_code` varchar(20) NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `dining_table_id` bigint(20) UNSIGNED NOT NULL,
  `guest_name` varchar(100) NOT NULL,
  `pax` tinyint(3) UNSIGNED NOT NULL,
  `reservation_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `status` enum('pending','confirmed','checked_in','completed','cancelled','no_show') NOT NULL DEFAULT 'pending',
  `deposit_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `reservations`
--

INSERT INTO `reservations` (`id`, `reservation_code`, `user_id`, `dining_table_id`, `guest_name`, `pax`, `reservation_date`, `start_time`, `end_time`, `status`, `deposit_amount`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'RSV-261216-149A', 3, 1, 'Adia Mecca', 2, '2026-12-16', '12:00:00', '14:00:00', 'completed', 0.00, '', '2026-12-16 06:20:22', '2026-12-16 06:45:55'),
(2, 'RSV-261216-C55E', 3, 8, 'Zaskiya', 10, '2026-12-16', '12:00:00', '14:00:00', 'cancelled', 0.00, '', '2026-12-16 06:52:25', '2026-12-16 06:52:42');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','cashier','customer') NOT NULL DEFAULT 'customer',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `name`, `username`, `email`, `phone`, `password`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Admin TSS-Dhana', 'admin', 'admin@temansetia.id', '081234567890', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1, '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(2, 'Kasir Vita', 'kasir1', 'kasir@temansetia.id', '081234567891', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'cashier', 1, '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(3, 'Zaskiya Pelanggan', NULL, 'zaskiya@gmail.com', '085611223344', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 1, '2026-12-16 06:08:23', '2026-12-16 06:08:23'),
(4, 'Dhana', NULL, 'ramadhanarizkycaecar@gmail.com', '082138700869', '$2y$12$14iriOkc74lCkdxOvHYY4OPWEOqxkXoVIonekTmIUCB311gGVRaAq', 'customer', 1, '2026-12-16 06:10:15', '2026-12-16 06:10:15');

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `areas`
--
ALTER TABLE `areas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_areas_outlet` (`outlet_id`);

--
-- Indeks untuk tabel `dining_tables`
--
ALTER TABLE `dining_tables`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_area_table` (`area_id`,`table_number`);

--
-- Indeks untuk tabel `menus`
--
ALTER TABLE `menus`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `fk_menus_category` (`menu_category_id`);

--
-- Indeks untuk tabel `menu_categories`
--
ALTER TABLE `menu_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `fk_orders_res` (`reservation_id`),
  ADD KEY `fk_orders_table` (`dining_table_id`),
  ADD KEY `fk_orders_user` (`user_id`),
  ADD KEY `fk_orders_promo` (`promo_id`);

--
-- Indeks untuk tabel `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_items_order` (`order_id`),
  ADD KEY `fk_items_menu` (`menu_id`);

--
-- Indeks untuk tabel `outlets`
--
ALTER TABLE `outlets`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_payments_order` (`order_id`),
  ADD KEY `fk_payments_cashier` (`cashier_id`);

--
-- Indeks untuk tabel `promos`
--
ALTER TABLE `promos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indeks untuk tabel `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reservation_code` (`reservation_code`),
  ADD KEY `idx_res_conflict` (`dining_table_id`,`reservation_date`,`start_time`,`end_time`,`status`),
  ADD KEY `fk_res_user` (`user_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `areas`
--
ALTER TABLE `areas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `dining_tables`
--
ALTER TABLE `dining_tables`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `menus`
--
ALTER TABLE `menus`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `menu_categories`
--
ALTER TABLE `menu_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT untuk tabel `outlets`
--
ALTER TABLE `outlets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `payments`
--
ALTER TABLE `payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `promos`
--
ALTER TABLE `promos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `areas`
--
ALTER TABLE `areas`
  ADD CONSTRAINT `fk_areas_outlet` FOREIGN KEY (`outlet_id`) REFERENCES `outlets` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `dining_tables`
--
ALTER TABLE `dining_tables`
  ADD CONSTRAINT `fk_tables_area` FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `menus`
--
ALTER TABLE `menus`
  ADD CONSTRAINT `fk_menus_category` FOREIGN KEY (`menu_category_id`) REFERENCES `menu_categories` (`id`);

--
-- Ketidakleluasaan untuk tabel `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_promo` FOREIGN KEY (`promo_id`) REFERENCES `promos` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_orders_res` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_orders_table` FOREIGN KEY (`dining_table_id`) REFERENCES `dining_tables` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_items_menu` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`),
  ADD CONSTRAINT `fk_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Ketidakleluasaan untuk tabel `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `fk_res_table` FOREIGN KEY (`dining_table_id`) REFERENCES `dining_tables` (`id`),
  ADD CONSTRAINT `fk_res_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
