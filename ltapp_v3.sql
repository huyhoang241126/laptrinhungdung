-- MariaDB dump 10.20-13.1.2-MariaDB, for Linux (x86_64)
--
-- Host: 127.0.0.1    Database: ltapp
-- ------------------------------------------------------
-- Server version	10.4.28-MariaDB

SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT;
SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS;
SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION;
SET NAMES utf8mb4;
SET @OLD_TIME_ZONE=@@TIME_ZONE;
SET TIME_ZONE='+00:00';
SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO';

--
-- Table structure for table `bank_settings`
--

DROP TABLE IF EXISTS `bank_settings`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `bank_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `bank_id` varchar(20) NOT NULL,
  `bank_name` varchar(100) NOT NULL,
  `account_no` varchar(50) NOT NULL,
  `account_name` varchar(100) NOT NULL,
  `qr_template` varchar(30) NOT NULL DEFAULT 'compact2',
  `auto_approve_demo` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `bank_settings`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `bank_settings` WRITE;
ALTER TABLE `bank_settings` DISABLE KEYS;
INSERT INTO `bank_settings` VALUES
(1,'MB','Ngân hàng TMCP Quân Đội (MB Bank)','0123456789','COFFEE SHOP DEMO','compact2',0,'2026-11-29 20:04:30','2026-11-29 20:04:30');
ALTER TABLE `bank_settings` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `active_key` tinyint(3) unsigned GENERATED ALWAYS AS (if(`deleted_at` is null,1,NULL)) VIRTUAL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_name_active_unique` (`name`,`active_key`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `categories`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `categories` WRITE;
ALTER TABLE `categories` DISABLE KEYS;
INSERT INTO `categories` VALUES
(1,'Cà phê','Các dòng cà phê phin truyền thống, Espresso và Cold Brew đậm vị.','2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT),
(2,'Trà trái cây','Trà hoa quả tươi mát, thanh nhiệt giải khát.','2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT),
(3,'Sinh tố','Sinh tố trái cây tươi nguyên chất xay cùng sữa đặc.','2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT),
(4,'Bánh ngọt','Bánh ngọt nướng mới mỗi ngày dùng kèm trà và cà phê.','2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT);
ALTER TABLE `categories` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `customer_vouchers`
--

DROP TABLE IF EXISTS `customer_vouchers`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `customer_vouchers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` bigint(20) unsigned NOT NULL,
  `voucher_id` bigint(20) unsigned NOT NULL,
  `status` enum('unused','used','expired') NOT NULL DEFAULT 'unused',
  `redeemed_at` datetime NOT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `order_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_vouchers_customer_id_foreign` (`customer_id`),
  KEY `customer_vouchers_voucher_id_foreign` (`voucher_id`),
  KEY `customer_vouchers_order_id_foreign` (`order_id`),
  CONSTRAINT `customer_vouchers_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_vouchers_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `customer_vouchers_voucher_id_foreign` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `customer_vouchers`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `customer_vouchers` WRITE;
ALTER TABLE `customer_vouchers` DISABLE KEYS;
INSERT INTO `customer_vouchers` VALUES
(1,2,4,'used','2026-11-30 05:20:40',NULL,'2026-11-30 05:20:53',2,'2026-11-29 22:20:40','2026-11-29 22:20:53');
ALTER TABLE `customer_vouchers` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `customers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `birthday` date DEFAULT NULL,
  `birthday_voucher_year` smallint(5) unsigned DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `points` int(10) unsigned NOT NULL DEFAULT 0,
  `lifetime_points` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','locked') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `active_key` tinyint(3) unsigned GENERATED ALWAYS AS (if(`deleted_at` is null,1,NULL)) VIRTUAL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customers_phone_active_unique` (`phone`,`active_key`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `customers`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `customers` WRITE;
ALTER TABLE `customers` DISABLE KEYS;
INSERT INTO `customers` VALUES
(1,'Lê Minh Hoàng','0901234567',NULL,NULL,'$2y$12$Bej9ld748tlwCkWswTZ/lu3f6hDVrUL90NvVoJ8KomYQk9lyoOb5y',50,50,'active','2026-11-29 20:04:30','2026-11-29 20:04:30',NULL,DEFAULT),
(2,'Phạm Thu Hà','0912345678',NULL,NULL,'$2y$12$Bej9ld748tlwCkWswTZ/lu3f6hDVrUL90NvVoJ8KomYQk9lyoOb5y',74,124,'active','2026-11-29 20:04:30','2026-11-29 22:20:40',NULL,DEFAULT),
(3,'Đặng Quốc Bảo','0923456789',NULL,NULL,'$2y$12$Bej9ld748tlwCkWswTZ/lu3f6hDVrUL90NvVoJ8KomYQk9lyoOb5y',30,30,'active','2026-11-29 20:04:30','2026-11-29 20:04:30',NULL,DEFAULT),
(4,'Vũ Ngọc Ánh','0934567890',NULL,NULL,'$2y$12$Bej9ld748tlwCkWswTZ/lu3f6hDVrUL90NvVoJ8KomYQk9lyoOb5y',15,15,'active','2026-11-29 20:04:30','2026-11-29 20:04:30',NULL,DEFAULT),
(5,'Hoàng Gia Huy','0945678901',NULL,NULL,'$2y$12$Bej9ld748tlwCkWswTZ/lu3f6hDVrUL90NvVoJ8KomYQk9lyoOb5y',0,0,'active','2026-11-29 20:04:30','2026-11-29 20:04:30',NULL,DEFAULT);
ALTER TABLE `customers` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `dining_tables`
--

DROP TABLE IF EXISTS `dining_tables`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `dining_tables` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `table_number` int(10) unsigned NOT NULL,
  `capacity` int(10) unsigned NOT NULL DEFAULT 4,
  `status` enum('empty','occupied') NOT NULL DEFAULT 'empty',
  `qr_token` varchar(64) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dining_tables_table_number_unique` (`table_number`),
  UNIQUE KEY `dining_tables_qr_token_unique` (`qr_token`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `dining_tables`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `dining_tables` WRITE;
ALTER TABLE `dining_tables` DISABLE KEYS;
INSERT INTO `dining_tables` VALUES
(1,1,2,'empty','TBL01_b65f34bf3a383327ba8a1ba1','2026-11-29 20:04:29','2026-11-29 22:22:29'),
(2,2,2,'empty','TBL02_a38d86a52d5afae86df69b39','2026-11-29 20:04:29','2026-11-29 20:04:29'),
(3,3,4,'empty','TBL03_c57de29b6366711d553148ea','2026-11-29 20:04:29','2026-11-29 20:04:29'),
(4,4,4,'empty','TBL04_a88b2199c381327556180b2d','2026-11-29 20:04:29','2026-11-29 20:04:29'),
(5,5,4,'empty','TBL05_ef55bfecdd670a4d170b1c21','2026-11-29 20:04:29','2026-11-29 20:04:29'),
(6,6,4,'empty','TBL06_1f337a81025bba1371f383b5','2026-11-29 20:04:30','2026-11-29 20:04:30'),
(7,7,6,'empty','TBL07_15d570bc4adbbe1c11e61845','2026-11-29 20:04:30','2026-11-29 20:04:30'),
(8,8,6,'empty','TBL08_7b3e755e0d681fb6cc1cbfd3','2026-11-29 20:04:30','2026-11-29 20:04:30'),
(9,9,8,'empty','TBL09_e1a91b9a4419c6366892cc40','2026-11-29 20:04:30','2026-11-29 20:04:30'),
(10,10,8,'empty','TBL10_0dbde08506ec31c05039b03c','2026-11-29 20:04:30','2026-11-29 20:04:30'),
(11,11,4,'empty','TBL11_4f31ac04821db8622ff77866','2026-11-30 04:18:55','2026-11-30 04:18:55'),
(12,99,4,'empty','TBL99_46060e659c9b635978948013','2026-11-30 04:19:02','2026-11-30 04:19:02');
ALTER TABLE `dining_tables` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `migrations`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `migrations` WRITE;
ALTER TABLE `migrations` DISABLE KEYS;
INSERT INTO `migrations` VALUES
(1,'0001_01_01_000000_create_users_table',1),
(2,'0001_01_01_000001_create_personal_access_tokens_table',1),
(3,'2026_11_24_000001_create_categories_table',1),
(4,'2026_11_24_000002_create_products_table',1),
(5,'2026_11_24_000003_create_dining_tables_table',1),
(6,'2026_11_24_000004_create_customers_table',1),
(7,'2026_11_24_000005_create_orders_table',1),
(8,'2026_11_24_000006_create_order_items_table',1),
(9,'2026_11_24_000007_create_payments_table',1),
(10,'2026_11_24_000008_create_reservations_table',1),
(11,'2026_11_25_000001_create_vouchers_table',1),
(12,'2026_11_25_000002_create_customer_vouchers_table',1),
(13,'2026_11_25_000003_create_bank_settings_table',1),
(14,'2026_11_25_000004_upgrade_tables_customers_orders_payments_for_v2',1),
(15,'2026_11_30_000001_create_product_options_and_order_item_options_tables',2),
(16,'2026_11_30_000002_upgrade_orders_and_create_refunds_settings_tables',3),
(17,'2026_11_30_000003_upgrade_loyalty_point_transactions_tiers_and_vouchers',4),
(18,'2026_11_30_000004_add_soft_deletes_and_conditional_uniques_to_core_tables',5),
(19,'2026_11_30_000005_add_description_and_menu_suggestion_tables',6),
(20,'2026_11_30_000006_create_suggestion_sizes_table',7);
ALTER TABLE `migrations` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `order_item_options`
--

DROP TABLE IF EXISTS `order_item_options`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `order_item_options` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_item_id` bigint(20) unsigned NOT NULL,
  `option_id` bigint(20) unsigned DEFAULT NULL,
  `group_name` varchar(100) DEFAULT NULL,
  `option_name` varchar(100) NOT NULL,
  `extra_price` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_item_options_option_id_foreign` (`option_id`),
  KEY `idx_oio_order_item` (`order_item_id`),
  CONSTRAINT `order_item_options_option_id_foreign` FOREIGN KEY (`option_id`) REFERENCES `product_options` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_item_options_order_item_id_foreign` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `order_item_options`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `order_item_options` WRITE;
ALTER TABLE `order_item_options` DISABLE KEYS;
ALTER TABLE `order_item_options` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `order_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `price` int(10) unsigned NOT NULL,
  `amount` int(10) unsigned NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_order_id_foreign` (`order_id`),
  KEY `order_items_product_id_foreign` (`product_id`),
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `order_items`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `order_items` WRITE;
ALTER TABLE `order_items` DISABLE KEYS;
INSERT INTO `order_items` VALUES
(1,1,10,1,42000,42000,'Ít đường','2026-11-29 21:15:22','2026-11-29 21:15:22'),
(2,2,5,1,39000,39000,'Món đổi thưởng miễn phí','2026-11-29 22:20:53','2026-11-29 22:20:53');
ALTER TABLE `order_items` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_code` varchar(32) NOT NULL,
  `order_type` enum('dine_in','takeaway') NOT NULL DEFAULT 'dine_in',
  `queue_number` int(10) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `barista_id` bigint(20) unsigned DEFAULT NULL,
  `table_id` bigint(20) unsigned DEFAULT NULL,
  `customer_id` bigint(20) unsigned DEFAULT NULL,
  `customer_voucher_id` bigint(20) unsigned DEFAULT NULL,
  `order_date` datetime NOT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `estimated_ready_at` timestamp NULL DEFAULT NULL,
  `status` enum('pending','completed','cancelled') NOT NULL DEFAULT 'pending',
  `payment_status` enum('unpaid','pending_verification','paid','refunded') NOT NULL DEFAULT 'unpaid',
  `payment_method` varchar(30) NOT NULL DEFAULT 'vietqr',
  `preparation_status` enum('waiting','preparing','served','cancelled') NOT NULL DEFAULT 'waiting',
  `total_amount` int(10) unsigned NOT NULL DEFAULT 0,
  `discount_amount` int(10) unsigned NOT NULL DEFAULT 0,
  `final_amount` int(10) unsigned NOT NULL DEFAULT 0,
  `points_redeemed` int(10) unsigned NOT NULL DEFAULT 0,
  `points_earned` int(10) unsigned NOT NULL DEFAULT 0,
  `cancel_reason` varchar(255) DEFAULT NULL,
  `transfer_content` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_order_code_unique` (`order_code`),
  KEY `orders_customer_id_foreign` (`customer_id`),
  KEY `orders_user_id_foreign` (`user_id`),
  KEY `orders_barista_id_foreign` (`barista_id`),
  KEY `orders_customer_voucher_id_foreign` (`customer_voucher_id`),
  KEY `orders_table_id_foreign` (`table_id`),
  KEY `idx_orders_date_queue` (`order_date`,`queue_number`),
  KEY `idx_orders_expire_lookup` (`status`,`payment_status`,`expires_at`),
  CONSTRAINT `orders_barista_id_foreign` FOREIGN KEY (`barista_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_customer_voucher_id_foreign` FOREIGN KEY (`customer_voucher_id`) REFERENCES `customer_vouchers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_table_id_foreign` FOREIGN KEY (`table_id`) REFERENCES `dining_tables` (`id`),
  CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `orders`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `orders` WRITE;
ALTER TABLE `orders` DISABLE KEYS;
INSERT INTO `orders` VALUES
(1,'HD20261130-0001','dine_in',NULL,NULL,1,1,2,NULL,'2026-11-30 04:15:22',NULL,NULL,'completed','paid','vietqr','served',42000,0,42000,0,4,NULL,'COFFEE HD202611300001','2026-11-29 21:15:22','2026-11-29 21:15:57'),
(2,'HD20261130-0002','takeaway',1,NULL,1,NULL,2,1,'2026-11-30 05:20:53',NULL,'2026-11-29 22:24:53','completed','paid','voucher','served',39000,39000,0,0,0,NULL,NULL,'2026-11-29 22:20:53','2026-11-29 22:21:14');
ALTER TABLE `orders` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `payment_method` enum('cash','transfer','card','vietqr','voucher') NOT NULL DEFAULT 'cash',
  `amount` int(10) unsigned NOT NULL,
  `amount_received` int(10) unsigned NOT NULL,
  `change_amount` int(10) unsigned NOT NULL DEFAULT 0,
  `payment_time` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_order_id_unique` (`order_id`),
  KEY `payments_user_id_foreign` (`user_id`),
  CONSTRAINT `payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `payments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `payments`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `payments` WRITE;
ALTER TABLE `payments` DISABLE KEYS;
INSERT INTO `payments` VALUES
(1,1,1,'vietqr',42000,42000,0,'2026-11-30 04:15:36','2026-11-29 21:15:36','2026-11-29 21:15:36'),
(2,2,NULL,'voucher',0,0,0,'2026-11-30 05:20:53','2026-11-29 22:20:53','2026-11-29 22:20:53');
ALTER TABLE `payments` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `personal_access_tokens`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `personal_access_tokens` WRITE;
ALTER TABLE `personal_access_tokens` DISABLE KEYS;
INSERT INTO `personal_access_tokens` VALUES
(2,'App\\Models\\Customer',2,'customer-mobile','ffe53c8040f33db202581379269d2fc422dcb54956f3b45ddcd8259b12ab85df','[\"*\"]','2026-11-30 04:22:28',NULL,'2026-11-30 04:18:01','2026-11-30 04:22:28');
ALTER TABLE `personal_access_tokens` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `point_transactions`
--

DROP TABLE IF EXISTS `point_transactions`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `point_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` bigint(20) unsigned NOT NULL,
  `type` enum('earn','redeem','refund','admin_adjust','expire') NOT NULL,
  `points` int(11) NOT NULL,
  `balance_after` int(10) unsigned NOT NULL,
  `order_id` bigint(20) unsigned DEFAULT NULL,
  `voucher_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `note` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `point_transactions_order_id_foreign` (`order_id`),
  KEY `point_transactions_voucher_id_foreign` (`voucher_id`),
  KEY `point_transactions_created_by_foreign` (`created_by`),
  KEY `idx_pt_customer_created` (`customer_id`,`created_at`,`id`),
  CONSTRAINT `point_transactions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `point_transactions_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `point_transactions_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `point_transactions_voucher_id_foreign` FOREIGN KEY (`voucher_id`) REFERENCES `vouchers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `point_transactions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `point_transactions` WRITE;
ALTER TABLE `point_transactions` DISABLE KEYS;
INSERT INTO `point_transactions` VALUES
(1,1,'admin_adjust',50,50,NULL,NULL,NULL,'Số dư đầu kỳ (Backfill)','2026-11-29 20:04:30'),
(2,2,'admin_adjust',74,74,NULL,NULL,NULL,'Số dư đầu kỳ (Backfill)','2026-11-29 20:04:30'),
(3,3,'admin_adjust',30,30,NULL,NULL,NULL,'Số dư đầu kỳ (Backfill)','2026-11-29 20:04:30'),
(4,4,'admin_adjust',15,15,NULL,NULL,NULL,'Số dư đầu kỳ (Backfill)','2026-11-29 20:04:30');
ALTER TABLE `point_transactions` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `product_option_groups`
--

DROP TABLE IF EXISTS `product_option_groups`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `product_option_groups` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('single','multiple') NOT NULL DEFAULT 'single',
  `is_required` tinyint(1) NOT NULL DEFAULT 0,
  `min_select` smallint(5) unsigned NOT NULL DEFAULT 0,
  `max_select` smallint(5) unsigned NOT NULL DEFAULT 1,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pog_product_active_sort` (`product_id`,`is_active`,`sort_order`),
  CONSTRAINT `product_option_groups_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `product_option_groups`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `product_option_groups` WRITE;
ALTER TABLE `product_option_groups` DISABLE KEYS;
INSERT INTO `product_option_groups` VALUES
(1,1,'Chọn Size','single',1,1,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(2,1,'Mức đường','single',1,1,1,2,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(3,1,'Mức đá','single',1,1,1,3,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(4,1,'Topping thêm','multiple',0,0,2,4,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(5,2,'Chọn Size','single',1,1,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(6,2,'Mức đường','single',1,1,1,2,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(7,2,'Mức đá','single',1,1,1,3,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(8,2,'Topping thêm','multiple',0,0,2,4,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(9,3,'Chọn Size','single',1,1,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(10,3,'Mức đường','single',1,1,1,2,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(11,3,'Mức đá','single',1,1,1,3,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(12,3,'Topping thêm','multiple',0,0,2,4,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(13,4,'Chọn Size','single',1,1,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(14,4,'Mức đường','single',1,1,1,2,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(15,4,'Mức đá','single',1,1,1,3,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(16,4,'Topping thêm','multiple',0,0,2,4,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(17,5,'Chọn Size','single',1,1,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(18,5,'Mức đường','single',1,1,1,2,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(19,5,'Mức đá','single',1,1,1,3,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(20,5,'Topping thêm','multiple',0,0,2,4,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(21,6,'Chọn Size','single',1,1,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(22,6,'Mức đường','single',1,1,1,2,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(23,6,'Mức đá','single',1,1,1,3,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(24,6,'Topping thêm','multiple',0,0,2,4,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(25,7,'Chọn Size','single',1,1,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(26,7,'Mức đường','single',1,1,1,2,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(27,7,'Mức đá','single',1,1,1,3,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(28,7,'Topping thêm','multiple',0,0,2,4,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(29,8,'Chọn Size','single',1,1,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(30,8,'Mức đường','single',1,1,1,2,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(31,8,'Mức đá','single',1,1,1,3,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(32,8,'Topping thêm','multiple',0,0,2,4,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(33,9,'Chọn Size','single',1,1,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(34,9,'Mức đường','single',1,1,1,2,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(35,9,'Mức đá','single',1,1,1,3,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(36,9,'Topping thêm','multiple',0,0,2,4,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(37,10,'Chọn Size','single',1,1,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(38,10,'Mức đường','single',1,1,1,2,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(39,10,'Mức đá','single',1,1,1,3,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(40,10,'Topping thêm','multiple',0,0,2,4,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(41,11,'Chọn Size','single',1,1,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(42,11,'Mức đường','single',1,1,1,2,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(43,11,'Mức đá','single',1,1,1,3,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(44,11,'Topping thêm','multiple',0,0,2,4,1,'2026-11-29 21:28:18','2026-11-29 21:28:18');
ALTER TABLE `product_option_groups` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `product_options`
--

DROP TABLE IF EXISTS `product_options`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `product_options` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `group_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `extra_price` int(10) unsigned NOT NULL DEFAULT 0,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_po_group_active_sort` (`group_id`,`is_active`,`sort_order`),
  CONSTRAINT `product_options_group_id_foreign` FOREIGN KEY (`group_id`) REFERENCES `product_option_groups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=144 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `product_options`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `product_options` WRITE;
ALTER TABLE `product_options` DISABLE KEYS;
INSERT INTO `product_options` VALUES
(1,1,'Size M',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(2,1,'Size L',7000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(3,2,'100% đường',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(4,2,'70% đường',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(5,2,'50% đường',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(6,2,'Không đường',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(7,3,'100% đá',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(8,3,'Ít đá',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(9,3,'Đá riêng',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(10,3,'Không đá',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(11,4,'Trân châu đen',5000,0,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(12,4,'Thạch trái cây',5000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(13,4,'Kem cheese',5000,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(14,5,'Size M',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(15,5,'Size L',7000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(16,6,'100% đường',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(17,6,'70% đường',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(18,6,'50% đường',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(19,6,'Không đường',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(20,7,'100% đá',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(21,7,'Ít đá',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(22,7,'Đá riêng',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(23,7,'Không đá',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(24,8,'Trân châu đen',5000,0,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(25,8,'Thạch trái cây',5000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(26,8,'Kem cheese',5000,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(27,9,'Size M',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(28,9,'Size L',7000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(29,10,'100% đường',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(30,10,'70% đường',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(31,10,'50% đường',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(32,10,'Không đường',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(33,11,'100% đá',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(34,11,'Ít đá',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(35,11,'Đá riêng',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(36,11,'Không đá',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(37,12,'Trân châu đen',5000,0,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(38,12,'Thạch trái cây',5000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(39,12,'Kem cheese',5000,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(40,13,'Size M',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(41,13,'Size L',7000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(42,14,'100% đường',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(43,14,'70% đường',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(44,14,'50% đường',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(45,14,'Không đường',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(46,15,'100% đá',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(47,15,'Ít đá',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(48,15,'Đá riêng',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(49,15,'Không đá',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(50,16,'Trân châu đen',5000,0,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(51,16,'Thạch trái cây',5000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(52,16,'Kem cheese',5000,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(53,17,'Size M',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(54,17,'Size L',7000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(55,18,'100% đường',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(56,18,'70% đường',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(57,18,'50% đường',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(58,18,'Không đường',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(59,19,'100% đá',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(60,19,'Ít đá',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(61,19,'Đá riêng',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(62,19,'Không đá',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(63,20,'Trân châu đen',5000,0,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(64,20,'Thạch trái cây',5000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(65,20,'Kem cheese',5000,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(66,21,'Size M',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(67,21,'Size L',7000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(68,22,'100% đường',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(69,22,'70% đường',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(70,22,'50% đường',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(71,22,'Không đường',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(72,23,'100% đá',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(73,23,'Ít đá',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(74,23,'Đá riêng',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(75,23,'Không đá',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(76,24,'Trân châu đen',5000,0,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(77,24,'Thạch trái cây',5000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(78,24,'Kem cheese',5000,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(79,25,'Size M',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(80,25,'Size L',7000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(81,26,'100% đường',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(82,26,'70% đường',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(83,26,'50% đường',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(84,26,'Không đường',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(85,27,'100% đá',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(86,27,'Ít đá',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(87,27,'Đá riêng',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(88,27,'Không đá',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(89,28,'Trân châu đen',5000,0,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(90,28,'Thạch trái cây',5000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(91,28,'Kem cheese',5000,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(92,29,'Size M',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(93,29,'Size L',7000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(94,30,'100% đường',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(95,30,'70% đường',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(96,30,'50% đường',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(97,30,'Không đường',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(98,31,'100% đá',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(99,31,'Ít đá',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(100,31,'Đá riêng',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(101,31,'Không đá',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(102,32,'Trân châu đen',5000,0,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(103,32,'Thạch trái cây',5000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(104,32,'Kem cheese',5000,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(105,33,'Size M',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(106,33,'Size L',7000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(107,34,'100% đường',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(108,34,'70% đường',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(109,34,'50% đường',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(110,34,'Không đường',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(111,35,'100% đá',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(112,35,'Ít đá',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(113,35,'Đá riêng',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(114,35,'Không đá',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(115,36,'Trân châu đen',5000,0,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(116,36,'Thạch trái cây',5000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(117,36,'Kem cheese',5000,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(118,37,'Size M',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(119,37,'Size L',7000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(120,38,'100% đường',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(121,38,'70% đường',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(122,38,'50% đường',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(123,38,'Không đường',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(124,39,'100% đá',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(125,39,'Ít đá',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(126,39,'Đá riêng',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(127,39,'Không đá',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(128,40,'Trân châu đen',5000,0,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(129,40,'Thạch trái cây',5000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(130,40,'Kem cheese',5000,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(131,41,'Size M',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(132,41,'Size L',7000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(133,42,'100% đường',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(134,42,'70% đường',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(135,42,'50% đường',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(136,42,'Không đường',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(137,43,'100% đá',0,1,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(138,43,'Ít đá',0,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(139,43,'Đá riêng',0,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(140,43,'Không đá',0,0,1,4,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(141,44,'Trân châu đen',5000,0,1,1,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(142,44,'Thạch trái cây',5000,0,1,2,'2026-11-29 21:28:18','2026-11-29 21:28:18'),
(143,44,'Kem cheese',5000,0,1,3,'2026-11-29 21:28:18','2026-11-29 21:28:18');
ALTER TABLE `product_options` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `products` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` int(10) unsigned NOT NULL,
  `status` enum('available','out_of_stock') NOT NULL DEFAULT 'available',
  `image_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `active_key` tinyint(3) unsigned GENERATED ALWAYS AS (if(`deleted_at` is null,1,NULL)) VIRTUAL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `products_name_active_unique` (`name`,`active_key`),
  KEY `products_category_id_foreign` (`category_id`),
  CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `products`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `products` WRITE;
ALTER TABLE `products` DISABLE KEYS;
INSERT INTO `products` VALUES
(1,1,'Cà phê đen đá',NULL,25000,'available',NULL,'2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT),
(2,1,'Cà phê sữa đá',NULL,29000,'available',NULL,'2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT),
(3,1,'Bạc xỉu cốt dừa',NULL,35000,'available',NULL,'2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT),
(4,1,'Cold Brew cam sả',NULL,45000,'available',NULL,'2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT),
(5,2,'Trà đào cam sả',NULL,39000,'available',NULL,'2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT),
(6,2,'Trà vải hoa hồng',NULL,39000,'available',NULL,'2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT),
(7,2,'Trà ổi hồng muối ớt',NULL,42000,'available',NULL,'2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT),
(8,2,'Trà sen vàng macchiato',NULL,45000,'available',NULL,'2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT),
(9,3,'Sinh tố bơ sáp Đắk Lắk',NULL,45000,'available',NULL,'2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT),
(10,3,'Sinh tố xoài nhiệt đới',NULL,42000,'available',NULL,'2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT),
(11,3,'Sinh tố dâu tây Đà Lạt',NULL,49000,'available',NULL,'2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT),
(12,4,'Bánh Tiramisu cacao',NULL,39000,'available',NULL,'2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT),
(13,4,'Bánh Croissant bơ Pháp',NULL,32000,'available',NULL,'2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT),
(14,4,'Bánh Phô mai chanh dây',NULL,39000,'available',NULL,'2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT),
(15,4,'Bánh Mousse Socola Bỉ',NULL,45000,'out_of_stock',NULL,'2026-11-29 20:04:29','2026-11-29 20:04:29',NULL,DEFAULT),
(17,4,'abb',NULL,20000,'available',NULL,'2026-11-30 04:20:03','2026-11-30 04:25:07','2026-11-30 04:25:07',DEFAULT);
ALTER TABLE `products` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `refunds`
--

DROP TABLE IF EXISTS `refunds`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `refunds` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `amount` int(10) unsigned NOT NULL,
  `points_clawed_back` int(10) unsigned NOT NULL DEFAULT 0,
  `points_shortfall` int(10) unsigned NOT NULL DEFAULT 0,
  `reason` varchar(255) NOT NULL,
  `refunded_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `refunds_order_id_unique` (`order_id`),
  KEY `refunds_refunded_by_foreign` (`refunded_by`),
  CONSTRAINT `refunds_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  CONSTRAINT `refunds_refunded_by_foreign` FOREIGN KEY (`refunded_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `refunds`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `refunds` WRITE;
ALTER TABLE `refunds` DISABLE KEYS;
ALTER TABLE `refunds` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `reservations`
--

DROP TABLE IF EXISTS `reservations`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `reservations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_name` varchar(100) NOT NULL,
  `customer_phone` varchar(15) NOT NULL,
  `guest_count` int(10) unsigned NOT NULL,
  `table_id` bigint(20) unsigned NOT NULL,
  `reservation_time` datetime NOT NULL,
  `status` enum('confirmed','cancelled','completed') NOT NULL DEFAULT 'confirmed',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reservations_table_id_foreign` (`table_id`),
  CONSTRAINT `reservations_table_id_foreign` FOREIGN KEY (`table_id`) REFERENCES `dining_tables` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `reservations`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `reservations` WRITE;
ALTER TABLE `reservations` DISABLE KEYS;
INSERT INTO `reservations` VALUES
(1,'abc','0987654321',2,1,'2026-11-30 11:30:00','cancelled','2026-11-30 03:30:51','2026-11-30 03:31:00');
ALTER TABLE `reservations` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(100) NOT NULL,
  `value` text DEFAULT NULL,
  `group` varchar(50) NOT NULL DEFAULT 'general',
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `settings`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `settings` WRITE;
ALTER TABLE `settings` DISABLE KEYS;
INSERT INTO `settings` VALUES
(1,'avg_prep_minutes_per_order','4','operations','Thời gian pha chế trung bình mỗi đơn hàng (phút)','2026-11-29 21:56:21','2026-11-29 21:56:21'),
(2,'unpaid_order_expire_minutes','10','operations','Thời gian tự động hủy đơn VietQR chưa thanh toán (phút)','2026-11-29 21:56:21','2026-11-29 22:43:25'),
(3,'cash_order_expire_minutes','60','operations','Thời gian tự động hủy đơn chờ thu tiền mặt tại quầy (phút)','2026-11-29 22:43:25','2026-11-29 22:43:25'),
(4,'tier_bronze_min_points','0','loyalty','Điểm tích lũy trọn đời tối thiểu đạt hạng Đồng','2026-11-29 22:43:25','2026-11-29 22:43:25'),
(5,'tier_silver_min_points','100','loyalty','Điểm tích lũy trọn đời tối thiểu đạt hạng Bạc','2026-11-29 22:43:25','2026-11-29 22:43:25'),
(6,'tier_gold_min_points','300','loyalty','Điểm tích lũy trọn đời tối thiểu đạt hạng Vàng','2026-11-29 22:43:25','2026-11-29 22:43:25'),
(7,'tier_bronze_multiplier','1.0','loyalty','Hệ số nhân điểm tích lũy hạng Đồng','2026-11-29 22:43:25','2026-11-29 22:43:25'),
(8,'tier_silver_multiplier','1.2','loyalty','Hệ số nhân điểm tích lũy hạng Bạc','2026-11-29 22:43:25','2026-11-29 22:43:25'),
(9,'tier_gold_multiplier','1.5','loyalty','Hệ số nhân điểm tích lũy hạng Vàng','2026-11-29 22:43:25','2026-11-29 22:43:25'),
(10,'birthday_voucher_code','FREE_CFSD','loyalty','Mã voucher tự động tặng vào ví khách hàng dịp sinh nhật','2026-11-29 22:43:25','2026-11-29 22:43:25'),
(11,'birthday_voucher_valid_days','14','loyalty','Số ngày hiệu lực của voucher tặng sinh nhật','2026-11-29 22:43:25','2026-11-29 22:43:25');
ALTER TABLE `settings` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `suggestion_dishes`
--

DROP TABLE IF EXISTS `suggestion_dishes`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `suggestion_dishes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `normalized_name` varchar(180) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `price_min` int(10) unsigned NOT NULL DEFAULT 0,
  `price_max` int(10) unsigned NOT NULL DEFAULT 0,
  `suggested_price` int(10) unsigned NOT NULL DEFAULT 0,
  `default_sizes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`default_sizes`)),
  `default_toppings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`default_toppings`)),
  `source` varchar(30) NOT NULL DEFAULT 'template',
  `popularity_score` int(10) unsigned NOT NULL DEFAULT 50,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `suggestion_dishes_name_unique` (`name`),
  KEY `suggestion_dishes_normalized_name_index` (`normalized_name`),
  KEY `suggestion_dishes_category_name_index` (`category_name`),
  KEY `suggestion_dishes_source_index` (`source`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `suggestion_dishes`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `suggestion_dishes` WRITE;
ALTER TABLE `suggestion_dishes` DISABLE KEYS;
INSERT INTO `suggestion_dishes` VALUES
(1,'Trà sữa trân châu đường đen','tra sua tran chau duong den','Trà sữa','Hồng trà ủ đậm quyện sữa béo, đường đen nấu dẻo và trân châu dai mềm.',35000,48000,42000,'[{\"name\":\"Size M\",\"extra_price\":0,\"is_default\":true},{\"name\":\"Size L\",\"extra_price\":7000,\"is_default\":false}]','[{\"name\":\"Tr\\u00e2n ch\\u00e2u \\u0111en\",\"extra_price\":7000,\"is_default\":true},{\"name\":\"Kem cheese\",\"extra_price\":10000,\"is_default\":false},{\"name\":\"Pudding tr\\u1ee9ng\",\"extra_price\":8000,\"is_default\":false}]','template',98,'2026-11-30 05:06:47','2026-11-30 05:06:47'),
(2,'Trà sữa ô long nướng','tra sua o long nuong','Trà sữa','Trà ô long rang khói nhẹ kết hợp sữa tươi thanh béo, hậu vị thơm lâu.',38000,52000,45000,'[{\"name\":\"Size M\",\"extra_price\":0,\"is_default\":true},{\"name\":\"Size L\",\"extra_price\":7000,\"is_default\":false}]','[{\"name\":\"Tr\\u00e2n ch\\u00e2u tr\\u1eafng\",\"extra_price\":7000,\"is_default\":false},{\"name\":\"Kem cheese\",\"extra_price\":10000,\"is_default\":false},{\"name\":\"Th\\u1ea1ch d\\u1eeba\",\"extra_price\":6000,\"is_default\":false}]','popular',94,'2026-11-30 05:06:47','2026-11-30 05:06:47'),
(3,'Trà sữa matcha kem cheese','tra sua matcha kem cheese','Trà sữa','Matcha Uji Nhật Bản vị chát thanh, phủ lớp kem cheese mặn béo mịn.',42000,55000,48000,'[{\"name\":\"Size M\",\"extra_price\":0,\"is_default\":true},{\"name\":\"Size L\",\"extra_price\":8000,\"is_default\":false}]','[{\"name\":\"Kem cheese\",\"extra_price\":10000,\"is_default\":true},{\"name\":\"Tr\\u00e2n ch\\u00e2u tr\\u1eafng\",\"extra_price\":7000,\"is_default\":false},{\"name\":\"Pudding tr\\u1ee9ng\",\"extra_price\":8000,\"is_default\":false}]','popular',91,'2026-11-30 05:06:47','2026-11-30 05:06:47'),
(4,'Sữa tươi trân châu đường đen','sua tuoi tran chau duong den','Trà sữa','Sữa tươi thanh trùng kết hợp trân châu nấu đường đen sóng sánh.',38000,50000,45000,'[{\"name\":\"Size M\",\"extra_price\":0,\"is_default\":true},{\"name\":\"Size L\",\"extra_price\":7000,\"is_default\":false}]','[{\"name\":\"Tr\\u00e2n ch\\u00e2u \\u0111en\",\"extra_price\":7000,\"is_default\":true},{\"name\":\"Kem s\\u1eefa\",\"extra_price\":9000,\"is_default\":false},{\"name\":\"Th\\u1ea1ch ph\\u00f4 mai\",\"extra_price\":8000,\"is_default\":false}]','template',93,'2026-11-30 05:06:47','2026-11-30 05:06:47'),
(5,'Hồng trà sữa truyền thống','hong tra sua truyen thong','Trà sữa','Vị trà đen cổ điển đậm đà, cân bằng cùng bột sữa thơm béo.',30000,42000,35000,'[{\"name\":\"Size M\",\"extra_price\":0,\"is_default\":true},{\"name\":\"Size L\",\"extra_price\":6000,\"is_default\":false}]','[{\"name\":\"Tr\\u00e2n ch\\u00e2u \\u0111en\",\"extra_price\":6000,\"is_default\":false},{\"name\":\"Pudding tr\\u1ee9ng\",\"extra_price\":8000,\"is_default\":false},{\"name\":\"Th\\u1ea1ch d\\u1eeba\",\"extra_price\":6000,\"is_default\":false}]','template',88,'2026-11-30 05:06:47','2026-11-30 05:06:47'),
(6,'Cà phê muối','ca phe muoi','Cà phê','Cà phê phin đậm đà kết hợp lớp kem muối béo mặn hài hòa.',32000,45000,39000,'[{\"name\":\"Size M\",\"extra_price\":0,\"is_default\":true},{\"name\":\"Size L\",\"extra_price\":7000,\"is_default\":false}]','[{\"name\":\"Kem mu\\u1ed1i\",\"extra_price\":8000,\"is_default\":true},{\"name\":\"Shot espresso\",\"extra_price\":10000,\"is_default\":false}]','popular',97,'2026-11-30 05:06:47','2026-11-30 05:06:47'),
(7,'Cà phê trứng','ca phe trung','Cà phê','Lòng đỏ trứng đánh bông mịn cùng mật ong phủ trên nền cà phê nóng.',39000,52000,45000,'[{\"name\":\"Size M\",\"extra_price\":0,\"is_default\":true},{\"name\":\"Size L\",\"extra_price\":8000,\"is_default\":false}]','[{\"name\":\"Shot espresso\",\"extra_price\":10000,\"is_default\":false},{\"name\":\"S\\u1ed1t socola\",\"extra_price\":5000,\"is_default\":false}]','template',86,'2026-11-30 05:06:47','2026-11-30 05:06:47'),
(8,'Latte hạnh nhân','latte hanh nhan','Cà phê','Espresso rang vừa hòa sữa nóng tạo hình và syrup hạnh nhân thơm dịu.',42000,55000,48000,'[{\"name\":\"Size M\",\"extra_price\":0,\"is_default\":true},{\"name\":\"Size L\",\"extra_price\":8000,\"is_default\":false}]','[{\"name\":\"Shot espresso\",\"extra_price\":10000,\"is_default\":false},{\"name\":\"S\\u1eefa y\\u1ebfn m\\u1ea1ch\",\"extra_price\":10000,\"is_default\":false},{\"name\":\"Syrup vani\",\"extra_price\":6000,\"is_default\":false}]','popular',84,'2026-11-30 05:06:47','2026-11-30 05:06:47'),
(9,'Caramel Macchiato','caramel macchiato','Cà phê','Sữa tươi đánh bọt mịn, espresso đậm vị và sốt caramel ngọt dịu.',45000,58000,49000,'[{\"name\":\"Size M\",\"extra_price\":0,\"is_default\":true},{\"name\":\"Size L\",\"extra_price\":8000,\"is_default\":false}]','[{\"name\":\"Syrup caramel\",\"extra_price\":6000,\"is_default\":true},{\"name\":\"Kem s\\u1eefa\",\"extra_price\":8000,\"is_default\":false},{\"name\":\"Shot espresso\",\"extra_price\":10000,\"is_default\":false}]','template',89,'2026-11-30 05:06:47','2026-11-30 05:06:47'),
(10,'Americano cam tươi','americano cam tuoi','Cà phê','Double espresso thanh mát hòa cùng nước cam vàng ép lạnh tự nhiên.',42000,55000,46000,'[{\"name\":\"Size M\",\"extra_price\":0,\"is_default\":true},{\"name\":\"Size L\",\"extra_price\":7000,\"is_default\":false}]','[{\"name\":\"Shot espresso\",\"extra_price\":10000,\"is_default\":false},{\"name\":\"\\u0110\\u00e0o mi\\u1ebfng\",\"extra_price\":8000,\"is_default\":false}]','popular',85,'2026-11-30 05:06:47','2026-11-30 05:06:47'),
(11,'Trà mãng cầu xiêm','tra mang cau xiem','Trà trái cây','Trà lài ướp hương nhẹ kết hợp mãng cầu xiêm dầm tươi chua ngọt mát lạnh.',39000,52000,45000,'[{\"name\":\"Size M\",\"extra_price\":0,\"is_default\":true},{\"name\":\"Size L\",\"extra_price\":7000,\"is_default\":false}]','[{\"name\":\"Th\\u1ea1ch tr\\u00e1i c\\u00e2y\",\"extra_price\":6000,\"is_default\":false},{\"name\":\"Nha \\u0111am\",\"extra_price\":6000,\"is_default\":false},{\"name\":\"Tr\\u00e2n ch\\u00e2u tr\\u1eafng\",\"extra_price\":7000,\"is_default\":false}]','popular',92,'2026-11-30 05:06:47','2026-11-30 05:06:47'),
(12,'Trà chanh giã tay','tra chanh gia tay','Trà trái cây','Chanh nước hoa giã tay giữ tinh dầu thơm nồng cùng trà lục thanh mát.',30000,42000,35000,'[{\"name\":\"Size M\",\"extra_price\":0,\"is_default\":true},{\"name\":\"Size L\",\"extra_price\":6000,\"is_default\":false}]','[{\"name\":\"Th\\u1ea1ch d\\u1eeba\",\"extra_price\":6000,\"is_default\":false},{\"name\":\"Nha \\u0111am\",\"extra_price\":6000,\"is_default\":false}]','popular',90,'2026-11-30 05:06:47','2026-11-30 05:06:47'),
(13,'Trà dâu tằm pha lê','tra dau tam pha le','Trà trái cây','Mứt dâu tằm Đà Lạt chua ngọt tự nhiên kết hợp trân châu trắng giòn.',38000,49000,42000,'[{\"name\":\"Size M\",\"extra_price\":0,\"is_default\":true},{\"name\":\"Size L\",\"extra_price\":7000,\"is_default\":false}]','[{\"name\":\"Tr\\u00e2n ch\\u00e2u tr\\u1eafng\",\"extra_price\":7000,\"is_default\":true},{\"name\":\"Th\\u1ea1ch tr\\u00e1i c\\u00e2y\",\"extra_price\":6000,\"is_default\":false}]','template',83,'2026-11-30 05:06:47','2026-11-30 05:06:47'),
(14,'Trà sen vàng kem cheese','tra sen vang kem cheese','Trà trái cây','Trà ô long thanh nhẹ dùng kèm hạt sen bùi bùi và lớp kem cheese béo.',42000,55000,48000,'[{\"name\":\"Size M\",\"extra_price\":0,\"is_default\":true},{\"name\":\"Size L\",\"extra_price\":7000,\"is_default\":false}]','[{\"name\":\"H\\u1ea1t sen\",\"extra_price\":8000,\"is_default\":true},{\"name\":\"Kem cheese\",\"extra_price\":10000,\"is_default\":false},{\"name\":\"Th\\u1ea1ch d\\u1eeba\",\"extra_price\":6000,\"is_default\":false}]','template',87,'2026-11-30 05:06:47','2026-11-30 05:06:47'),
(15,'Sinh tố việt quất sữa chua','sinh to viet quat sua chua','Sinh tố','Việt quất xay mịn cùng sữa chua Hy Lạp thanh mát, bổ sung vitamin.',42000,55000,48000,'[{\"name\":\"Size M\",\"extra_price\":0,\"is_default\":true},{\"name\":\"Size L\",\"extra_price\":8000,\"is_default\":false}]','[{\"name\":\"Tr\\u00e2n ch\\u00e2u tr\\u1eafng\",\"extra_price\":7000,\"is_default\":false},{\"name\":\"Th\\u1ea1ch tr\\u00e1i c\\u00e2y\",\"extra_price\":6000,\"is_default\":false}]','template',80,'2026-11-30 05:06:47','2026-11-30 05:06:47'),
(16,'Sinh tố dừa sáp hạt điều','sinh to dua sap hat dieu','Sinh tố','Cơm dừa sáp dẻo béo xay cùng sữa đặc và hạt điều rang giòn.',45000,59000,52000,'[{\"name\":\"Size M\",\"extra_price\":0,\"is_default\":true},{\"name\":\"Size L\",\"extra_price\":8000,\"is_default\":false}]','[{\"name\":\"Kem t\\u01b0\\u01a1i whipping\",\"extra_price\":7000,\"is_default\":false},{\"name\":\"Th\\u1ea1ch d\\u1eeba\",\"extra_price\":6000,\"is_default\":false}]','popular',78,'2026-11-30 05:06:47','2026-11-30 05:06:47'),
(17,'Bánh su kem bơ sữa','banh su kem bo sua','Bánh ngọt','Vỏ bánh choux mềm xốp, nhân kem custard vani mát lạnh không ngấy.',28000,39000,35000,'[]','[{\"name\":\"S\\u1ed1t socola\",\"extra_price\":5000,\"is_default\":false},{\"name\":\"Kem t\\u01b0\\u01a1i whipping\",\"extra_price\":7000,\"is_default\":false}]','template',82,'2026-11-30 05:06:47','2026-11-30 05:06:47'),
(18,'Bánh bông lan trứng muối','banh bong lan trung muoi','Bánh ngọt','Cốt bông lan mềm ẩm, sốt phô mai dầu trứng đậm đà và chà bông.',35000,49000,42000,'[]','[{\"name\":\"S\\u1ed1t ph\\u00f4 mai th\\u00eam\",\"extra_price\":8000,\"is_default\":false}]','popular',86,'2026-11-30 05:06:47','2026-11-30 05:06:47');
ALTER TABLE `suggestion_dishes` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `suggestion_sizes`
--

DROP TABLE IF EXISTS `suggestion_sizes`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `suggestion_sizes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category_group` varchar(50) NOT NULL,
  `category_tags` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`category_tags`)),
  `name` varchar(100) NOT NULL,
  `normalized_name` varchar(120) NOT NULL,
  `default_extra_price` int(10) unsigned NOT NULL DEFAULT 0,
  `size_rank` smallint(5) unsigned NOT NULL DEFAULT 1,
  `reason` varchar(200) NOT NULL,
  `popularity` int(10) unsigned NOT NULL DEFAULT 50,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `suggestion_sizes_group_name_unique` (`category_group`,`normalized_name`),
  KEY `suggestion_sizes_category_group_index` (`category_group`),
  KEY `suggestion_sizes_normalized_name_index` (`normalized_name`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `suggestion_sizes`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `suggestion_sizes` WRITE;
ALTER TABLE `suggestion_sizes` DISABLE KEYS;
INSERT INTO `suggestion_sizes` VALUES
(1,'drink','[\"C\\u00e0 ph\\u00ea\",\"Tr\\u00e0 s\\u1eefa\",\"Tr\\u00e0 tr\\u00e1i c\\u00e2y\",\"Sinh t\\u1ed1\"]','Size S','size s',0,1,'Phổ biến với Đồ uống',82,'2026-11-30 05:17:35','2026-11-30 05:17:35'),
(2,'drink','[\"C\\u00e0 ph\\u00ea\",\"Tr\\u00e0 s\\u1eefa\",\"Tr\\u00e0 tr\\u00e1i c\\u00e2y\",\"Sinh t\\u1ed1\"]','Size M','size m',5000,2,'Phổ biến với Đồ uống',98,'2026-11-30 05:17:35','2026-11-30 05:17:35'),
(3,'drink','[\"C\\u00e0 ph\\u00ea\",\"Tr\\u00e0 s\\u1eefa\",\"Tr\\u00e0 tr\\u00e1i c\\u00e2y\",\"Sinh t\\u1ed1\"]','Size L','size l',10000,3,'Phổ biến với Đồ uống',95,'2026-11-30 05:17:35','2026-11-30 05:17:35'),
(4,'drink','[\"C\\u00e0 ph\\u00ea\",\"Tr\\u00e0 s\\u1eefa\",\"Tr\\u00e0 tr\\u00e1i c\\u00e2y\",\"Sinh t\\u1ed1\"]','Size XL','size xl',15000,4,'Phổ biến với Đồ uống',70,'2026-11-30 05:17:35','2026-11-30 05:17:35'),
(5,'bakery','[\"B\\u00e1nh ng\\u1ecdt\"]','Miếng','mieng',0,1,'Phổ biến với Bánh ngọt',96,'2026-11-30 05:17:35','2026-11-30 05:17:35'),
(6,'bakery','[\"B\\u00e1nh ng\\u1ecdt\"]','Hộp 4 miếng','hop 4 mieng',90000,2,'Phổ biến với Bánh ngọt',85,'2026-11-30 05:17:35','2026-11-30 05:17:35'),
(7,'bakery','[\"B\\u00e1nh ng\\u1ecdt\"]','Nguyên cái','nguyen cai',180000,3,'Phổ biến với Bánh ngọt',90,'2026-11-30 05:17:35','2026-11-30 05:17:35'),
(8,'food','[\"M\\u00f3n \\u0103n\",\"\\u0110\\u1ed3 \\u0103n\"]','Phần thường','phan thuong',0,1,'Phổ biến với Món ăn',95,'2026-11-30 05:17:35','2026-11-30 05:17:35'),
(9,'food','[\"M\\u00f3n \\u0103n\",\"\\u0110\\u1ed3 \\u0103n\"]','Phần lớn','phan lon',15000,2,'Phổ biến với Món ăn',90,'2026-11-30 05:17:35','2026-11-30 05:17:35'),
(10,'food','[\"M\\u00f3n \\u0103n\",\"\\u0110\\u1ed3 \\u0103n\"]','Thêm trứng','them trung',8000,3,'Phổ biến với Món ăn',86,'2026-11-30 05:17:35','2026-11-30 05:17:35'),
(11,'food','[\"M\\u00f3n \\u0103n\",\"\\u0110\\u1ed3 \\u0103n\"]','Thêm thịt','them thit',18000,4,'Phổ biến với Món ăn',88,'2026-11-30 05:17:35','2026-11-30 05:17:35');
ALTER TABLE `suggestion_sizes` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `suggestion_toppings`
--

DROP TABLE IF EXISTS `suggestion_toppings`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `suggestion_toppings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `normalized_name` varchar(120) NOT NULL,
  `category_tags` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`category_tags`)),
  `dish_keywords` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`dish_keywords`)),
  `suggested_price` int(10) unsigned NOT NULL DEFAULT 0,
  `popularity_score` int(10) unsigned NOT NULL DEFAULT 50,
  `source` varchar(30) NOT NULL DEFAULT 'template',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `suggestion_toppings_name_unique` (`name`),
  KEY `suggestion_toppings_normalized_name_index` (`normalized_name`),
  KEY `suggestion_toppings_source_index` (`source`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `suggestion_toppings`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `suggestion_toppings` WRITE;
ALTER TABLE `suggestion_toppings` DISABLE KEYS;
INSERT INTO `suggestion_toppings` VALUES
(1,'Trân châu đen','tran chau den','[\"Tr\\u00e0 s\\u1eefa\",\"Tr\\u00e0 tr\\u00e1i c\\u00e2y\",\"C\\u00e0 ph\\u00ea\"]','[\"tra sua\",\"sua tuoi\",\"duong den\",\"hong tra\",\"bac xiu\",\"ca phe sua\"]',7000,99,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(2,'Trân châu trắng','tran chau trang','[\"Tr\\u00e0 s\\u1eefa\",\"Tr\\u00e0 tr\\u00e1i c\\u00e2y\",\"Sinh t\\u1ed1\"]','[\"tra sua\",\"o long\",\"matcha\",\"tra dao\",\"tra vai\",\"tra dau\",\"mang cau\"]',7000,95,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(3,'Trân châu hoàng kim','tran chau hoang kim','[\"Tr\\u00e0 s\\u1eefa\",\"Tr\\u00e0 tr\\u00e1i c\\u00e2y\"]','[\"tra sua\",\"hong tra\",\"o long\",\"sua tuoi\"]',8000,88,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(4,'Pudding trứng','pudding trung','[\"Tr\\u00e0 s\\u1eefa\"]','[\"tra sua\",\"hong tra\",\"matcha\",\"socola\",\"duong den\"]',8000,92,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(5,'Thạch dừa','thach dua','[\"Tr\\u00e0 s\\u1eefa\",\"Tr\\u00e0 tr\\u00e1i c\\u00e2y\",\"Sinh t\\u1ed1\"]','[\"tra sua\",\"tra chanh\",\"tra dao\",\"tra vai\",\"o long\",\"sinh to\"]',6000,89,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(6,'Thạch trái cây','thach trai cay','[\"Tr\\u00e0 tr\\u00e1i c\\u00e2y\",\"Tr\\u00e0 s\\u1eefa\",\"Sinh t\\u1ed1\"]','[\"tra trai cay\",\"tra dao\",\"tra vai\",\"tra oi\",\"mang cau\",\"dau tay\",\"viet quat\",\"tra dau\"]',6000,87,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(7,'Thạch phô mai','thach pho mai','[\"Tr\\u00e0 s\\u1eefa\"]','[\"tra sua\",\"sua tuoi\",\"matcha\",\"hong tra\"]',8000,85,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(8,'Kem cheese','kem cheese','[\"Tr\\u00e0 s\\u1eefa\",\"Tr\\u00e0 tr\\u00e1i c\\u00e2y\",\"C\\u00e0 ph\\u00ea\"]','[\"tra sua\",\"matcha\",\"o long\",\"tra sen\",\"macchiato\",\"ca phe\"]',10000,96,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(9,'Kem sữa','kem sua','[\"C\\u00e0 ph\\u00ea\",\"Tr\\u00e0 s\\u1eefa\",\"Tr\\u00e0 tr\\u00e1i c\\u00e2y\"]','[\"ca phe\",\"macchiato\",\"tra sua\",\"sua tuoi\",\"bac xiu\"]',8000,90,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(10,'Kem muối','kem muoi','[\"C\\u00e0 ph\\u00ea\",\"Tr\\u00e0 s\\u1eefa\"]','[\"ca phe\",\"muoi\",\"bac xiu\",\"cold brew\",\"latte\"]',8000,94,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(11,'Shot espresso','shot espresso','[\"C\\u00e0 ph\\u00ea\"]','[\"ca phe\",\"espresso\",\"latte\",\"americano\",\"bac xiu\",\"macchiato\",\"cold brew\"]',10000,97,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(12,'Syrup caramel','syrup caramel','[\"C\\u00e0 ph\\u00ea\",\"Tr\\u00e0 s\\u1eefa\"]','[\"ca phe\",\"latte\",\"macchiato\",\"caramel\",\"bac xiu\",\"su kem\"]',6000,84,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(13,'Syrup vani','syrup vani','[\"C\\u00e0 ph\\u00ea\",\"Tr\\u00e0 s\\u1eefa\"]','[\"ca phe\",\"latte\",\"cappuccino\",\"espresso\",\"bac xiu\"]',6000,81,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(14,'Syrup hazelnut','syrup hazelnut','[\"C\\u00e0 ph\\u00ea\"]','[\"ca phe\",\"latte\",\"espresso\",\"americano\",\"bac xiu\"]',7000,79,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(15,'Sữa yến mạch','sua yen mach','[\"C\\u00e0 ph\\u00ea\",\"Tr\\u00e0 s\\u1eefa\"]','[\"latte\",\"ca phe\",\"matcha\",\"espresso\"]',10000,77,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(16,'Đào miếng','dao mieng','[\"Tr\\u00e0 tr\\u00e1i c\\u00e2y\",\"C\\u00e0 ph\\u00ea\"]','[\"tra dao\",\"cam sa\",\"americano\",\"tra trai cay\"]',8000,86,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(17,'Vải ngâm','vai ngam','[\"Tr\\u00e0 tr\\u00e1i c\\u00e2y\"]','[\"tra vai\",\"hoa hong\",\"tra trai cay\"]',8000,82,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(18,'Nha đam','nha dam','[\"Tr\\u00e0 tr\\u00e1i c\\u00e2y\",\"Sinh t\\u1ed1\"]','[\"tra chanh\",\"mang cau\",\"tra trai cay\",\"oi hong\",\"sinh to\"]',6000,83,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(19,'Hạt sen','hat sen','[\"Tr\\u00e0 tr\\u00e1i c\\u00e2y\",\"Tr\\u00e0 s\\u1eefa\"]','[\"tra sen\",\"o long\",\"macchiato\"]',8000,80,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(20,'Kem tươi whipping','kem tuoi whipping','[\"Sinh t\\u1ed1\",\"C\\u00e0 ph\\u00ea\",\"B\\u00e1nh ng\\u1ecdt\"]','[\"sinh to\",\"bo\",\"dau tay\",\"dua\",\"banh\",\"su kem\",\"mousse\",\"chocolate\"]',7000,76,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(21,'Sốt socola','sot socola','[\"B\\u00e1nh ng\\u1ecdt\",\"C\\u00e0 ph\\u00ea\",\"Sinh t\\u1ed1\"]','[\"banh\",\"su kem\",\"croissant\",\"tiramisu\",\"mousse\",\"ca phe trung\"]',5000,75,'template','2026-11-30 05:06:47','2026-11-30 05:06:47'),
(22,'Sốt phô mai thêm','sot pho mai them','[\"B\\u00e1nh ng\\u1ecdt\"]','[\"banh\",\"bong lan\",\"pho mai\",\"croissant\"]',8000,74,'template','2026-11-30 05:06:47','2026-11-30 05:06:47');
ALTER TABLE `suggestion_toppings` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','staff') NOT NULL DEFAULT 'staff',
  `status` enum('active','locked') NOT NULL DEFAULT 'active',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `users`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `users` WRITE;
ALTER TABLE `users` DISABLE KEYS;
INSERT INTO `users` VALUES
(1,'Quản trị viên Coffee','admin@coffee.test','$2y$12$cnql23aWQ4oy/XSwkAEtQeSR.pU/ZwB8l.LT3cquTNWvMISERrmDi','admin','active',NULL,'2026-11-29 20:04:29','2026-11-29 20:04:29'),
(2,'Nguyễn Văn Phục Vụ 1','staff1@coffee.test','$2y$12$OTMacNts6Py7.OrvI/a00.f3tG8cN0V2YXj46W1e4QRQJY6tsx3bW','staff','active',NULL,'2026-11-29 20:04:29','2026-11-29 20:04:29'),
(3,'Trần Thị Thu Ngân 2','staff2@coffee.test','$2y$12$fc5FcSfpXCpjRzqN77kREeCD1X00oX.LDAwiHN664Fl.Q7i08UKuC','staff','active',NULL,'2026-11-29 20:04:29','2026-11-29 20:04:29');
ALTER TABLE `users` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `vouchers`
--

DROP TABLE IF EXISTS `vouchers`;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
CREATE TABLE `vouchers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `type` enum('fixed','percent','free_item') NOT NULL,
  `discount_value` int(10) unsigned NOT NULL DEFAULT 0,
  `max_discount` int(10) unsigned DEFAULT NULL,
  `free_product_id` bigint(20) unsigned DEFAULT NULL,
  `points_required` int(10) unsigned NOT NULL,
  `min_order_amount` int(10) unsigned NOT NULL DEFAULT 0,
  `starts_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `valid_days` smallint(5) unsigned DEFAULT NULL,
  `usage_limit_total` int(10) unsigned DEFAULT NULL,
  `per_customer_limit` int(10) unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `active_key` tinyint(3) unsigned GENERATED ALWAYS AS (if(`deleted_at` is null,1,NULL)) VIRTUAL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vouchers_code_active_unique` (`code`,`active_key`),
  KEY `vouchers_free_product_id_foreign` (`free_product_id`),
  CONSTRAINT `vouchers_free_product_id_foreign` FOREIGN KEY (`free_product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET character_set_client = @saved_cs_client;

--
-- Dumping data for table `vouchers`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `vouchers` WRITE;
ALTER TABLE `vouchers` DISABLE KEYS;
INSERT INTO `vouchers` VALUES
(1,'GIAM15K','Giảm 15.000đ cho đơn từ 40.000đ','Áp dụng giảm trực tiếp 15.000đ cho mọi hóa đơn có tạm tính từ 40.000đ trở lên.','fixed',15000,NULL,NULL,15,40000,NULL,NULL,NULL,NULL,NULL,1,'2026-11-29 20:04:30','2026-11-29 20:04:30',NULL,DEFAULT),
(2,'GIAM25PT','Giảm 25% tối đa 30.000đ cho đơn từ 60.000đ','Ưu đãi giảm 25% giá trị đơn hàng (tối đa 30.000đ) cho hóa đơn từ 60.000đ.','percent',25,30000,NULL,25,60000,NULL,NULL,NULL,NULL,NULL,1,'2026-11-29 20:04:30','2026-11-29 20:04:30',NULL,DEFAULT),
(3,'FREE_CFSD','Đổi 1 ly Cà phê sữa đá miễn phí 0đ','Tặng miễn phí 1 ly Cà phê sữa đá đậm vị truyền thống giá 0đ.','free_item',0,NULL,2,40,0,NULL,NULL,NULL,NULL,NULL,1,'2026-11-29 20:04:30','2026-11-29 20:04:30',NULL,DEFAULT),
(4,'FREE_TDCS','Đổi 1 ly Trà đào cam sả miễn phí 0đ','Tặng miễn phí 1 ly Trà đào cam sả thanh mát giá 0đ.','free_item',0,NULL,5,50,0,NULL,NULL,NULL,NULL,NULL,1,'2026-11-29 20:04:30','2026-11-29 20:04:30',NULL,DEFAULT);
ALTER TABLE `vouchers` ENABLE KEYS;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Dumping routines for database 'ltapp'
--
SET TIME_ZONE=@OLD_TIME_ZONE;

SET SQL_MODE=@OLD_SQL_MODE;
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS;
SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT;
SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS;
SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION;

-- Dump completed on 2026-11-30 19:18:13
