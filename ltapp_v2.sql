-- phpMyAdmin SQL Dump
-- Hệ thống Quản lý Quán Cà phê v2: QR Order — VietQR — Loyalty & Barista System
-- Cơ sở dữ liệu: `ltapp` (Phiên bản nâng cấp `ltapp_v2.sql` — 13 bảng nghiệp vụ + bảng `migrations`)

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------
-- DỌN DẸP CÁC BẢNG CŨ NẾU TỒN TẠI
-- --------------------------------------------------------

DROP TABLE IF EXISTS `workout_logs`;
DROP TABLE IF EXISTS `workout_plan_items`;
DROP TABLE IF EXISTS `workout_plans`;
DROP TABLE IF EXISTS `meal_items`;
DROP TABLE IF EXISTS `meals`;
DROP TABLE IF EXISTS `exercises`;
DROP TABLE IF EXISTS `foods`;
DROP TABLE IF EXISTS `profiles`;

DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `customer_vouchers`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `vouchers`;
DROP TABLE IF EXISTS `bank_settings`;
DROP TABLE IF EXISTS `reservations`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `dining_tables`;
DROP TABLE IF EXISTS `customers`;
DROP TABLE IF EXISTS `personal_access_tokens`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `migrations`;

-- --------------------------------------------------------
-- 0. Bảng `migrations` (Đồng bộ đầy đủ 14 bản ghi Laravel Migration)
-- --------------------------------------------------------

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_personal_access_tokens_table', 1),
(3, '2026_11_24_000001_create_categories_table', 1),
(4, '2026_11_24_000002_create_products_table', 1),
(5, '2026_11_24_000003_create_dining_tables_table', 1),
(6, '2026_11_24_000004_create_customers_table', 1),
(7, '2026_11_24_000005_create_orders_table', 1),
(8, '2026_11_24_000006_create_order_items_table', 1),
(9, '2026_11_24_000007_create_payments_table', 1),
(10, '2026_11_24_000008_create_reservations_table', 1),
(11, '2026_11_25_000001_create_vouchers_table', 1),
(12, '2026_11_25_000002_create_customer_vouchers_table', 1),
(13, '2026_11_25_000003_create_bank_settings_table', 1),
(14, '2026_11_25_000004_upgrade_tables_customers_orders_payments_for_v2', 1);

-- --------------------------------------------------------
-- 1. Bảng `users` (Quản trị viên & Nhân viên pha chế / thu ngân)
-- --------------------------------------------------------

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL COMMENT 'Mật khẩu mã hóa Bcrypt',
  `role` enum('admin','staff') NOT NULL DEFAULT 'staff',
  `status` enum('active','locked') NOT NULL DEFAULT 'active',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tài khoản mẫu:
-- 1. admin@coffee.test  / Admin@123
-- 2. staff1@coffee.test / Staff@123
-- 3. staff2@coffee.test / Staff@123
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `status`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Quản trị viên Coffee', 'admin@coffee.test', '$2y$12$aOCFosbNBjZT2JiVHu5rleQMKlgy53KAqJaEil8ntI.r.nA27bsxK', 'admin', 'active', NULL, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(2, 'Nguyễn Văn Phục Vụ 1', 'staff1@coffee.test', '$2y$12$DkACCoPou6bqDGGq4CbD8uQTXpS1ijOQogmoqLlefk7h2aDqmnNmm', 'staff', 'active', NULL, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(3, 'Trần Thị Thu Ngân 2', 'staff2@coffee.test', '$2y$12$0cSJVdR48ofm1OTsrT4IFOnqvpByKp3L4qMQKp2ZBls3Di.sduRrq', 'staff', 'active', NULL, '2026-11-25 00:00:00', '2026-11-25 00:00:00');

-- --------------------------------------------------------
-- 2. Bảng `categories` (4 Danh mục thực đơn)
-- --------------------------------------------------------

CREATE TABLE `categories` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Cà phê', 'Các dòng cà phê phin truyền thống, Espresso và Cold Brew đậm vị.', '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(2, 'Trà trái cây', 'Trà hoa quả tươi mát, thanh nhiệt giải khát.', '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(3, 'Sinh tố', 'Sinh tố trái cây tươi nguyên chất xay cùng sữa đặc.', '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(4, 'Bánh ngọt', 'Bánh ngọt nướng mới mỗi ngày dùng kèm trà và cà phê.', '2026-11-25 00:00:00', '2026-11-25 00:00:00');

-- --------------------------------------------------------
-- 3. Bảng `products` (15 Món đồ uống mẫu — có 1 món out_of_stock)
-- --------------------------------------------------------

CREATE TABLE `products` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `price` int(10) UNSIGNED NOT NULL COMMENT 'Đơn giá VND',
  `status` enum('available','out_of_stock') NOT NULL DEFAULT 'available',
  `image_path` varchar(255) DEFAULT NULL COMMENT 'Đường dẫn tương đối trong storage (VD: products/abc.jpg)',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `products_category_id_foreign` (`category_id`),
  CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `products` (`id`, `category_id`, `name`, `price`, `status`, `image_path`, `created_at`, `updated_at`) VALUES
(1, 1, 'Cà phê đen đá', 25000, 'available', NULL, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(2, 1, 'Cà phê sữa đá', 29000, 'available', NULL, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(3, 1, 'Bạc xỉu cốt dừa', 35000, 'available', NULL, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(4, 1, 'Cold Brew cam sả', 45000, 'available', NULL, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(5, 2, 'Trà đào cam sả', 39000, 'available', NULL, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(6, 2, 'Trà vải hoa hồng', 39000, 'available', NULL, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(7, 2, 'Trà ổi hồng muối ớt', 42000, 'available', NULL, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(8, 2, 'Trà sen vàng macchiato', 45000, 'available', NULL, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(9, 3, 'Sinh tố bơ sáp Đắk Lắk', 45000, 'available', NULL, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(10, 3, 'Sinh tố xoài nhiệt đới', 42000, 'available', NULL, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(11, 3, 'Sinh tố dâu tây Đà Lạt', 49000, 'available', NULL, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(12, 4, 'Bánh Tiramisu cacao', 39000, 'available', NULL, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(13, 4, 'Bánh Croissant bơ Pháp', 32000, 'available', NULL, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(14, 4, 'Bánh Phô mai chanh dây', 39000, 'available', NULL, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(15, 4, 'Bánh Mousse Socola Bỉ', 45000, 'out_of_stock', NULL, '2026-11-25 00:00:00', '2026-11-25 00:00:00');

-- --------------------------------------------------------
-- 4. Bảng `dining_tables` (10 Bàn ăn kèm `qr_token` riêng từng bàn)
-- --------------------------------------------------------

CREATE TABLE `dining_tables` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `table_number` int(10) UNSIGNED NOT NULL,
  `capacity` int(10) UNSIGNED NOT NULL DEFAULT 4,
  `status` enum('empty','occupied') NOT NULL DEFAULT 'empty',
  `qr_token` varchar(64) NOT NULL COMMENT 'Token QR riêng từng bàn (COFFEE_QR|{qr_token})',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `dining_tables_table_number_unique` (`table_number`),
  UNIQUE KEY `dining_tables_qr_token_unique` (`qr_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `dining_tables` (`id`, `table_number`, `capacity`, `status`, `qr_token`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 'empty', 'TBL01_a1b2c3d4e5f6010203040506', '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(2, 2, 2, 'empty', 'TBL02_b2c3d4e5f6a1020304050607', '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(3, 3, 4, 'empty', 'TBL03_c3d4e5f6a1b2030405060708', '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(4, 4, 4, 'empty', 'TBL04_d4e5f6a1b2c3040506070809', '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(5, 5, 4, 'empty', 'TBL05_e5f6a1b2c3d4050607080910', '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(6, 6, 4, 'empty', 'TBL06_f6a1b2c3d4e5060708091011', '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(7, 7, 6, 'empty', 'TBL07_112233445566070809101112', '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(8, 8, 6, 'empty', 'TBL08_223344556677080910111213', '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(9, 9, 8, 'empty', 'TBL09_334455667788091011121314', '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(10, 10, 8, 'empty', 'TBL10_445566778899101112131415', '2026-11-25 00:00:00', '2026-11-25 00:00:00');

-- --------------------------------------------------------
-- 5. Bảng `customers` (Khách hàng thành viên — đăng nhập App bằng SĐT + Mật khẩu)
-- Mật khẩu mặc định của 5 tài khoản mẫu: 123456
-- --------------------------------------------------------

CREATE TABLE `customers` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `password` varchar(255) NOT NULL COMMENT 'Mật khẩu mã hóa Bcrypt (mẫu: 123456)',
  `points` int(10) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Điểm tích lũy (Chỉ Admin được sửa trực tiếp)',
  `status` enum('active','locked') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `customers_phone_unique` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `customers` (`id`, `name`, `phone`, `password`, `points`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Lê Minh Hoàng', '0901234567', '$2y$12$WRntM9ZLCQiGd1kuIM55ieH.fptJ5yvF2sWH4b3W.v17C9Ib4.7pq', 50, 'active', '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(2, 'Phạm Thu Hà', '0912345678', '$2y$12$WRntM9ZLCQiGd1kuIM55ieH.fptJ5yvF2sWH4b3W.v17C9Ib4.7pq', 120, 'active', '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(3, 'Đặng Quốc Bảo', '0923456789', '$2y$12$WRntM9ZLCQiGd1kuIM55ieH.fptJ5yvF2sWH4b3W.v17C9Ib4.7pq', 30, 'active', '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(4, 'Vũ Ngọc Ánh', '0934567890', '$2y$12$WRntM9ZLCQiGd1kuIM55ieH.fptJ5yvF2sWH4b3W.v17C9Ib4.7pq', 15, 'active', '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(5, 'Hoàng Gia Huy', '0945678901', '$2y$12$WRntM9ZLCQiGd1kuIM55ieH.fptJ5yvF2sWH4b3W.v17C9Ib4.7pq', 0, 'active', '2026-11-25 00:00:00', '2026-11-25 00:00:00');

-- --------------------------------------------------------
-- 6. Bảng `vouchers` (Kho ưu đãi đổi điểm: fixed, percent, free_item)
-- --------------------------------------------------------

CREATE TABLE `vouchers` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `type` enum('fixed','percent','free_item') NOT NULL,
  `discount_value` int(10) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Số tiền VND hoặc % giảm',
  `max_discount` int(10) UNSIGNED DEFAULT NULL COMMENT 'Trần giảm tối đa nếu type = percent',
  `free_product_id` bigint(20) UNSIGNED DEFAULT NULL,
  `points_required` int(10) UNSIGNED NOT NULL,
  `min_order_amount` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `vouchers_code_unique` (`code`),
  KEY `vouchers_free_product_id_foreign` (`free_product_id`),
  CONSTRAINT `vouchers_free_product_id_foreign` FOREIGN KEY (`free_product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `vouchers` (`id`, `code`, `name`, `description`, `type`, `discount_value`, `max_discount`, `free_product_id`, `points_required`, `min_order_amount`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'GIAM15K', 'Giảm 15.000đ cho đơn từ 40.000đ', 'Áp dụng giảm trực tiếp 15.000đ cho mọi hóa đơn có tạm tính từ 40.000đ trở lên.', 'fixed', 15000, NULL, NULL, 15, 40000, 1, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(2, 'GIAM25PT', 'Giảm 25% tối đa 30.000đ cho đơn từ 60.000đ', 'Ưu đãi giảm 25% giá trị đơn hàng (tối đa 30.000đ) cho hóa đơn từ 60.000đ.', 'percent', 25, 30000, NULL, 25, 60000, 1, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(3, 'FREE_CFSD', 'Đổi 1 ly Cà phê sữa đá miễn phí 0đ', 'Tặng miễn phí 1 ly Cà phê sữa đá đậm vị truyền thống giá 0đ.', 'free_item', 0, NULL, 2, 40, 0, 1, '2026-11-25 00:00:00', '2026-11-25 00:00:00'),
(4, 'FREE_TDCS', 'Đổi 1 ly Trà đào cam sả miễn phí 0đ', 'Tặng miễn phí 1 ly Trà đào cam sả thanh mát giá 0đ.', 'free_item', 0, NULL, 5, 50, 0, 1, '2026-11-25 00:00:00', '2026-11-25 00:00:00');

-- --------------------------------------------------------
-- 7. Bảng `orders` (Đơn hàng trả trước VietQR & Đơn tại bàn)
-- --------------------------------------------------------

CREATE TABLE `orders` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_code` varchar(32) NOT NULL COMMENT 'Mã đơn tuần tự: HDYYYYMMDD-XXXX',
  `user_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Nullable nếu khách tự đặt từ App',
  `barista_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Nhân viên duyệt thanh toán / pha chế',
  `table_id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `customer_voucher_id` bigint(20) UNSIGNED DEFAULT NULL,
  `order_date` datetime NOT NULL,
  `status` enum('pending','completed','cancelled') NOT NULL DEFAULT 'pending',
  `payment_status` enum('unpaid','pending_verification','paid') NOT NULL DEFAULT 'unpaid',
  `preparation_status` enum('waiting','preparing','served','cancelled') NOT NULL DEFAULT 'waiting',
  `total_amount` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `discount_amount` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `final_amount` int(10) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Luôn >= 0 sau khi áp dụng giảm giá / voucher',
  `points_redeemed` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `points_earned` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `cancel_reason` varchar(255) DEFAULT NULL,
  `transfer_content` varchar(100) DEFAULT NULL COMMENT 'Nội dung chuyển khoản chuẩn COFFEE HDYYYYMMDDXXXX',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_order_code_unique` (`order_code`),
  KEY `orders_user_id_foreign` (`user_id`),
  KEY `orders_barista_id_foreign` (`barista_id`),
  KEY `orders_table_id_foreign` (`table_id`),
  KEY `orders_customer_id_foreign` (`customer_id`),
  KEY `orders_customer_voucher_id_foreign` (`customer_voucher_id`),
  CONSTRAINT `orders_barista_id_foreign` FOREIGN KEY (`barista_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_table_id_foreign` FOREIGN KEY (`table_id`) REFERENCES `dining_tables` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 8. Bảng `customer_vouchers` (Ví voucher đã đổi của khách hàng)
-- --------------------------------------------------------

CREATE TABLE `customer_vouchers` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `voucher_id` bigint(20) UNSIGNED NOT NULL,
  `status` enum('unused','used') NOT NULL DEFAULT 'unused',
  `redeemed_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `customer_vouchers_customer_id_foreign` (`customer_id`),
  KEY `customer_vouchers_voucher_id_foreign` (`voucher_id`),
  KEY `customer_vouchers_order_id_foreign` (`order_id`),
  CONSTRAINT `customer_vouchers_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_vouchers_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `customer_vouchers_voucher_id_foreign` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Khóa ngoại hai chiều an toàn từ orders.customer_voucher_id -> customer_vouchers.id
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_customer_voucher_id_foreign` FOREIGN KEY (`customer_voucher_id`) REFERENCES `customer_vouchers` (`id`) ON DELETE SET NULL;

-- --------------------------------------------------------
-- 9. Bảng `order_items` (Chi tiết món trong đơn hàng)
-- --------------------------------------------------------

CREATE TABLE `order_items` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `price` int(10) UNSIGNED NOT NULL COMMENT 'Đơn giá tại thời điểm đặt món',
  `amount` int(10) UNSIGNED NOT NULL COMMENT 'Thành tiền = quantity * price',
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `order_items_order_id_foreign` (`order_id`),
  KEY `order_items_product_id_foreign` (`product_id`),
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 10. Bảng `payments` (Hóa đơn thanh toán: cash, transfer, card, vietqr, voucher)
-- --------------------------------------------------------

CREATE TABLE `payments` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Nullable nếu đơn 0đ tự động qua voucher hoặc auto_approve_demo',
  `payment_method` enum('cash','transfer','card','vietqr','voucher') NOT NULL DEFAULT 'cash',
  `amount` int(10) UNSIGNED NOT NULL,
  `amount_received` int(10) UNSIGNED NOT NULL,
  `change_amount` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `payment_time` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_order_id_unique` (`order_id`),
  KEY `payments_user_id_foreign` (`user_id`),
  CONSTRAINT `payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `payments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 11. Bảng `reservations` (Lịch đặt bàn trước)
-- --------------------------------------------------------

CREATE TABLE `reservations` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_name` varchar(100) NOT NULL,
  `customer_phone` varchar(15) NOT NULL,
  `guest_count` int(10) UNSIGNED NOT NULL,
  `table_id` bigint(20) UNSIGNED NOT NULL,
  `reservation_time` datetime NOT NULL,
  `status` enum('confirmed','cancelled','completed') NOT NULL DEFAULT 'confirmed',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `reservations_table_id_foreign` (`table_id`),
  CONSTRAINT `reservations_table_id_foreign` FOREIGN KEY (`table_id`) REFERENCES `dining_tables` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 12. Bảng `bank_settings` (Cấu hình tài khoản ngân hàng VietQR)
-- --------------------------------------------------------

CREATE TABLE `bank_settings` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `bank_id` varchar(20) NOT NULL COMMENT 'Mã ngân hàng chuẩn VietQR (MB, VCB, TCB, ACB, BIDV...)',
  `bank_name` varchar(100) NOT NULL,
  `account_no` varchar(50) NOT NULL,
  `account_name` varchar(100) NOT NULL,
  `qr_template` varchar(30) NOT NULL DEFAULT 'compact2',
  `auto_approve_demo` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = Tự động duyệt thanh toán khi khách bấm Đã chuyển khoản',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `bank_settings` (`id`, `bank_id`, `bank_name`, `account_no`, `account_name`, `qr_template`, `auto_approve_demo`, `created_at`, `updated_at`) VALUES
(1, 'MB', 'Ngân hàng TMCP Quân Đội (MB Bank)', '0123456789', 'COFFEE SHOP DEMO', 'compact2', 0, '2026-11-25 00:00:00', '2026-11-25 00:00:00');

-- --------------------------------------------------------
-- 13. Bảng `personal_access_tokens` (Laravel Sanctum cho cả User & Customer)
-- --------------------------------------------------------

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) UNSIGNED NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

