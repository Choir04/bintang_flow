-- =========================================================================
-- Bintang Florist & Digital Printing — Clean MySQL Database Export
-- Import file ini ke phpMyAdmin pada database: gjym9685_project
-- Kondisi awal: ZERO dummy transactions (Rp 0)
-- =========================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','kasir_operator') NOT NULL DEFAULT 'kasir_operator',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `payload` longtext NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `store_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `store_name` varchar(255) NOT NULL DEFAULT 'Bintang Florist & Digital Printing',
  `address` text,
  `phone` varchar(255) DEFAULT NULL,
  `banner_price_per_m2` bigint unsigned NOT NULL DEFAULT '20000',
  `express_1_2h_price` bigint unsigned NOT NULL DEFAULT '50000',
  `express_3_5h_price` bigint unsigned NOT NULL DEFAULT '45000',
  `express_6_12h_price` bigint unsigned NOT NULL DEFAULT '35000',
  `express_max_1d_price` bigint unsigned NOT NULL DEFAULT '30000',
  `design_fee` bigint unsigned NOT NULL DEFAULT '10000',
  `eyelet_fee` bigint unsigned NOT NULL DEFAULT '5000',
  `pocket_fee` bigint unsigned NOT NULL DEFAULT '10000',
  `remaining_cash_note` bigint NOT NULL DEFAULT '0',
  `debt_note` bigint NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(255) NOT NULL,
  `order_date` date NOT NULL,
  `customer_name` varchar(255) NOT NULL,
  `customer_phone` varchar(255) DEFAULT NULL,
  `has_express_item` tinyint(1) NOT NULL DEFAULT '0',
  `total_amount` bigint unsigned NOT NULL DEFAULT '0',
  `paid_amount` bigint unsigned NOT NULL DEFAULT '0',
  `payment_method` enum('Tunai','Transfer') NOT NULL DEFAULT 'Tunai',
  `work_status` enum('Proses Desain','Belum Cetak','Sudah Cetak','Sudah Finishing','Sudah Diambil') NOT NULL DEFAULT 'Proses Desain',
  `is_design_acc` tinyint(1) NOT NULL DEFAULT '0',
  `is_in_spreadsheet` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_invoice_number_unique` (`invoice_number`),
  KEY `orders_order_date_work_status_index` (`order_date`,`work_status`),
  KEY `orders_has_express_item_payment_method_index` (`has_express_item`,`payment_method`),
  KEY `orders_created_by_foreign` (`created_by`),
  CONSTRAINT `orders_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `item_type` enum('banner','non_banner') NOT NULL,
  `description` text NOT NULL,
  `is_express` tinyint(1) NOT NULL DEFAULT '0',
  `express_duration_label` varchar(255) DEFAULT NULL,
  `price_per_m2_applied` bigint unsigned DEFAULT NULL,
  `is_price_overridden` tinyint(1) NOT NULL DEFAULT '0',
  `actual_length_cm` decimal(10,2) DEFAULT NULL,
  `actual_width_cm` decimal(10,2) DEFAULT NULL,
  `billed_length_cm` int unsigned DEFAULT NULL,
  `billed_width_cm` int unsigned DEFAULT NULL,
  `quantity` int unsigned NOT NULL DEFAULT '1',
  `has_design` tinyint(1) NOT NULL DEFAULT '0',
  `has_eyelet` tinyint(1) NOT NULL DEFAULT '0',
  `pocket_count` int unsigned NOT NULL DEFAULT '0',
  `subtotal_amount` bigint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_order_id_foreign` (`order_id`),
  KEY `order_items_item_type_index` (`item_type`),
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `payment_date` date NOT NULL,
  `amount` bigint unsigned NOT NULL,
  `payment_method` enum('Tunai','Transfer') NOT NULL DEFAULT 'Tunai',
  `note` varchar(255) DEFAULT NULL,
  `received_by` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_payments_order_id_foreign` (`order_id`),
  KEY `order_payments_received_by_foreign` (`received_by`),
  KEY `order_payments_payment_date_payment_method_index` (`payment_date`,`payment_method`),
  CONSTRAINT `order_payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_payments_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `expenses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `expense_date` date NOT NULL,
  `description` text NOT NULL,
  `amount` bigint unsigned NOT NULL DEFAULT '0',
  `payment_method` enum('Tunai','Transfer') NOT NULL DEFAULT 'Tunai',
  `created_by` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `expenses_expense_date_index` (`expense_date`),
  KEY `expenses_expense_date_payment_method_index` (`expense_date`,`payment_method`),
  KEY `expenses_created_by_foreign` (`created_by`),
  CONSTRAINT `expenses_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `daily_cashes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cash_date` date NOT NULL,
  `morning_start` bigint unsigned NOT NULL DEFAULT '0',
  `morning_end` bigint unsigned NOT NULL DEFAULT '0',
  `night_end` bigint unsigned NOT NULL DEFAULT '0',
  `updated_by` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `daily_cashes_cash_date_unique` (`cash_date`),
  KEY `daily_cashes_updated_by_foreign` (`updated_by`),
  CONSTRAINT `daily_cashes_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data awal migrations
INSERT INTO `migrations` (`migration`, `batch`) VALUES
('0001_01_01_000000_create_users_table', 1),
('0001_01_01_000001_create_cache_table', 1),
('0001_01_01_000002_create_jobs_table', 1),
('2026_12_29_000001_add_role_and_is_active_to_users_table', 1),
('2026_12_29_000002_create_store_settings_table', 1),
('2026_12_29_000003_create_orders_table', 1),
('2026_12_29_000004_create_order_items_table', 1),
('2026_12_29_000005_create_expenses_table', 1),
('2026_12_29_000006_create_daily_cashes_table', 1),
('2026_12_30_000001_create_order_payments_table', 2),
('2026_12_30_000002_add_is_price_overridden_to_order_items_table', 2),
('2026_12_31_000001_add_payment_method_to_expenses_table', 3);

-- Data awal profil toko & tarif (catatan saldo Rp 0)
INSERT INTO `store_settings` (`id`, `store_name`, `address`, `phone`, `banner_price_per_m2`, `express_1_2h_price`, `express_3_5h_price`, `express_6_12h_price`, `express_max_1d_price`, `design_fee`, `eyelet_fee`, `pocket_fee`, `remaining_cash_note`, `debt_note`, `created_at`, `updated_at`) VALUES
(1, 'Bintang Florist & Digital Printing', NULL, NULL, 20000, 50000, 45000, 35000, 30000, 10000, 5000, 10000, 0, 0, NOW(), NOW());

-- Akun awal 2 role (admin@bintangflorist.local / admin123 & kasir@bintangflorist.local / kasir123)
INSERT INTO `users` (`name`, `email`, `password`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
('Owner Bintang Florist', 'admin@bintangflorist.local', '$2y$12$tOGDDEJhhAXLgwAq48d14.ByNx/vrH6Lf6WMACZQ5KQ7kHXtLKARu', 'admin', 1, NOW(), NOW()),
('Kasir & Operator', 'kasir@bintangflorist.local', '$2y$12$OXscwYDiE36Ay2uMsrrLFuKJZunlALVetcnJrYdvMkB6.JClUqwVq', 'kasir_operator', 1, NOW(), NOW());

SET FOREIGN_KEY_CHECKS = 1;
