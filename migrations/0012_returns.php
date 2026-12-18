<?php
/** Return requests, and the delivery date that starts the return window. */
return function (PDO $pdo) {
    $cols = $pdo->query('SHOW COLUMNS FROM `orders`')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('delivered_at', $cols, true)) {
        $pdo->exec('ALTER TABLE `orders` ADD COLUMN `delivered_at` DATETIME NULL DEFAULT NULL');
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS `return_requests` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `return_number` VARCHAR(30) NOT NULL UNIQUE,
        `order_id` INT UNSIGNED NOT NULL,
        `customer_id` INT UNSIGNED NOT NULL,
        `items` TEXT NOT NULL,                 -- JSON [{order_item_id, qty}]
        `reason` VARCHAR(30) NOT NULL,
        `details` VARCHAR(1000) NULL,
        `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
        `pickup_awb` VARCHAR(60) NULL,         -- courier tracking for the pickup
        `admin_note` VARCHAR(500) NULL,
        `restocked` TINYINT(1) NOT NULL DEFAULT 0,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (`order_id`), INDEX (`customer_id`), INDEX (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
};
