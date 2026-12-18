<?php
/** Coupons, their redemptions, and the discount columns on orders and order lines. */
return function (PDO $pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `coupons` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `code` VARCHAR(30) NOT NULL UNIQUE,
        `description` VARCHAR(255) NULL,
        `type` VARCHAR(10) NOT NULL DEFAULT 'percent',      -- 'percent' or 'flat'
        `value` DECIMAL(10,2) NOT NULL,
        `min_order` DECIMAL(10,2) NOT NULL DEFAULT 0,        -- on the item subtotal before GST
        `max_discount` DECIMAL(10,2) NULL,                   -- cap for percent coupons
        `starts_at` DATETIME NULL,
        `ends_at` DATETIME NULL,
        `usage_limit` INT UNSIGNED NULL,                     -- total uses, NULL = unlimited
        `per_customer_limit` INT UNSIGNED NULL DEFAULT 1,    -- NULL = unlimited
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS `coupon_redemptions` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `coupon_id` INT UNSIGNED NOT NULL,
        `order_id` INT UNSIGNED NOT NULL,
        `customer_id` INT UNSIGNED NOT NULL,
        `discount` DECIMAL(10,2) NOT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY (`order_id`), INDEX (`coupon_id`), INDEX (`customer_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $cols = $pdo->query('SHOW COLUMNS FROM `orders`')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('coupon_code', $cols, true)) $pdo->exec("ALTER TABLE `orders` ADD COLUMN `coupon_code` VARCHAR(30) NULL DEFAULT NULL");
    if (!in_array('discount_amount', $cols, true)) $pdo->exec("ALTER TABLE `orders` ADD COLUMN `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00");
    $icols = $pdo->query('SHOW COLUMNS FROM `order_items`')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('discount_amount', $icols, true)) $pdo->exec("ALTER TABLE `order_items` ADD COLUMN `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00");
};
