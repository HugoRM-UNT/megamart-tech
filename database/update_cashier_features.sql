-- Update script for cashier features
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

ALTER TABLE `products`
  ADD COLUMN `barcode` varchar(64) NULL AFTER `name`,
  ADD UNIQUE KEY `products_barcode_unique` (`barcode`);

UPDATE `products` SET `barcode` = '750000000001' WHERE `id` = 1;
UPDATE `products` SET `barcode` = '750000000002' WHERE `id` = 2;
UPDATE `products` SET `barcode` = '750000000003' WHERE `id` = 3;
UPDATE `products` SET `barcode` = '750000000004' WHERE `id` = 4;
UPDATE `products` SET `barcode` = '750000000005' WHERE `id` = 5;
UPDATE `products` SET `barcode` = '750000000006' WHERE `id` = 6;
UPDATE `products` SET `barcode` = '750000000007' WHERE `id` = 7;
UPDATE `products` SET `barcode` = '750000000008' WHERE `id` = 8;
UPDATE `products` SET `barcode` = '750000000009' WHERE `id` = 9;
UPDATE `products` SET `barcode` = '750000000010' WHERE `id` = 10;
UPDATE `products` SET `barcode` = '750000000011' WHERE `id` = 11;
UPDATE `products` SET `barcode` = '750000000012' WHERE `id` = 12;
UPDATE `products` SET `barcode` = '750000000013' WHERE `id` = 13;
UPDATE `products` SET `barcode` = '750000000014' WHERE `id` = 14;
UPDATE `products` SET `barcode` = '750000000015' WHERE `id` = 15;
UPDATE `products` SET `barcode` = '750000000016' WHERE `id` = 16;
UPDATE `products` SET `barcode` = '750000000017' WHERE `id` = 17;
UPDATE `products` SET `barcode` = '750000000018' WHERE `id` = 18;
UPDATE `products` SET `barcode` = '750000000019' WHERE `id` = 19;
UPDATE `products` SET `barcode` = '750000000020' WHERE `id` = 20;
UPDATE `products` SET `barcode` = '750000000021' WHERE `id` = 21;

INSERT INTO `roles` (`name`, `created_at`, `updated_at`)
SELECT 'cashier', NOW(), NOW()
WHERE NOT EXISTS (
  SELECT 1 FROM `roles` WHERE `name` = 'cashier'
);

-- Optional sample cashier user; adjust password after import if needed.
INSERT INTO `users` (`name`, `email`, `phone`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`, `role_id`)
SELECT 'Cashier User', 'cashier@example.com', NULL, NOW(), '$2y$12$STK1UdsGeyNLaOEEKQPtIeqUCHpL.eNpqh6.zX489.KTKebZVq.oa', NULL, NOW(), NOW(), r.id
FROM `roles` r
WHERE r.name = 'cashier'
  AND NOT EXISTS (
    SELECT 1 FROM `users` u WHERE u.email = 'cashier@example.com'
  );

CREATE TABLE IF NOT EXISTS `sales` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `customer_name` varchar(255) NOT NULL,
  `customer_document` varchar(50) DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `discount_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(255) NOT NULL,
  `payment_status` varchar(255) NOT NULL DEFAULT 'completed',
  `notes` text DEFAULT NULL,
  `change_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `sale_status` varchar(255) NOT NULL DEFAULT 'completed',
  `sold_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sales_user_id_foreign` (`user_id`),
  CONSTRAINT `sales_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sale_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sale_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned DEFAULT NULL,
  `product_name` varchar(255) NOT NULL,
  `barcode` varchar(64) DEFAULT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `line_total` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_items_sale_id_foreign` (`sale_id`),
  KEY `sale_items_product_id_foreign` (`product_id`),
  CONSTRAINT `sale_items_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sale_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sale_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sale_id` bigint(20) unsigned NOT NULL,
  `method` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `reference` varchar(255) DEFAULT NULL,
  `metadata` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_payments_sale_id_foreign` (`sale_id`),
  CONSTRAINT `sale_payments_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;