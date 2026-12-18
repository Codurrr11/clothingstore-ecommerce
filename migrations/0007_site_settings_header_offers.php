<?php
/**
 * Site branding settings and the storefront's top-bar offers.
 * get_site_settings() seeds the single settings row on first read.
 */
return function (PDO $pdo) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `site_settings` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `header_logo` VARCHAR(255) DEFAULT 'assets/images/logo/clothingstore-logo.png',
            `favicon` VARCHAR(255) DEFAULT 'assets/images/logo/clothingstore-favicon.png',
            `footer_logo` VARCHAR(255) DEFAULT 'assets/images/logo/clothingstore-logo.png',
            `social_instagram` VARCHAR(255) DEFAULT 'https://www.instagram.com/clothingstore',
            `social_facebook` VARCHAR(255) DEFAULT 'https://www.facebook.com/clothingstore',
            `social_whatsapp` VARCHAR(255) DEFAULT 'https://wa.me/919876543210',
            `social_pinterest` VARCHAR(255) DEFAULT 'https://www.pinterest.com/clothingstore',
            `social_youtube` VARCHAR(255) DEFAULT 'https://www.youtube.com/@clothingstore',
            `primary_address` TEXT DEFAULT NULL,
            `email_support_text` TEXT DEFAULT NULL,
            `call_support_text` TEXT DEFAULT NULL,
            `response_time` VARCHAR(100) DEFAULT '',
            `store_hours` VARCHAR(100) DEFAULT '',
            `contact_email` VARCHAR(190) DEFAULT '',
            `contact_phone` VARCHAR(40) DEFAULT '',
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // Older installs have the table without the contact fields
    $contact_columns = [
        'contact_phone'     => "VARCHAR(40) DEFAULT ''",
        'contact_email'     => "VARCHAR(190) DEFAULT ''",
        'store_hours'       => "VARCHAR(100) DEFAULT ''",
        'response_time'     => "VARCHAR(100) DEFAULT ''",
        'call_support_text' => 'TEXT DEFAULT NULL',
        'email_support_text'=> 'TEXT DEFAULT NULL',
        'primary_address'   => 'TEXT DEFAULT NULL'
    ];
    foreach ($contact_columns as $column => $definition) {
        $exists = $pdo->query("SHOW COLUMNS FROM `site_settings` LIKE " . $pdo->quote($column))->fetch();
        if (!$exists) {
            $pdo->exec("ALTER TABLE `site_settings` ADD COLUMN `{$column}` {$definition} AFTER `social_youtube`");
        }
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `header_offers` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `icon` VARCHAR(50) DEFAULT '💫',
            `text` VARCHAR(255) NOT NULL,
            `coupon_code` VARCHAR(50) DEFAULT '',
            `link_url` VARCHAR(255) DEFAULT '',
            `sort_order` INT NOT NULL DEFAULT 0,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $count = (int)$pdo->query("SELECT COUNT(*) FROM `header_offers`")->fetchColumn();
    if ($count === 0) {
        $pdo->exec("
            INSERT INTO `header_offers` (`icon`, `text`, `coupon_code`, `link_url`, `sort_order`, `is_active`)
            VALUES
            ('✨', 'FESTIVE SILK EDIT — COMPLIMENTARY FALL & PIKU ON ALL ORDERS', '', '', 1, 1),
            ('👑', 'PURE HANDLOOM SILK MARK CERTIFIED SAREES | FREE EXPRESS SHIPPING', '', '', 2, 1),
            ('🛍️', 'EXCLUSIVE BRIDAL WEAVES — BOOK A LIVE VIDEO SHOPPING SESSION', '', 'contact', 3, 1)
        ");
    }
};
