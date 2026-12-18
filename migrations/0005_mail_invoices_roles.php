<?php
/** Mail settings, admin password resets, GST invoices, staff roles and subcategories. */
return function (PDO $pdo) {
    // Ensure smtp_settings table exists
    $smtp_table_sql = "
        CREATE TABLE IF NOT EXISTS `smtp_settings` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `mail_driver` VARCHAR(20) NOT NULL DEFAULT 'smtp',
            `smtp_host` VARCHAR(255) NOT NULL DEFAULT 'smtp.gmail.com',
            `smtp_port` INT UNSIGNED NOT NULL DEFAULT 587,
            `smtp_encryption` ENUM('tls', 'ssl', 'none') NOT NULL DEFAULT 'tls',
            `smtp_auth` TINYINT(1) NOT NULL DEFAULT 1,
            `smtp_username` VARCHAR(255) NOT NULL DEFAULT '',
            `smtp_password` VARCHAR(255) NOT NULL DEFAULT '',
            `from_email` VARCHAR(255) NOT NULL DEFAULT 'orders@clothingstore.com',
            `from_name` VARCHAR(255) NOT NULL DEFAULT 'Clothing Store',
            `reply_to_email` VARCHAR(255) NOT NULL DEFAULT '',
            `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'inactive',
            `last_tested_at` DATETIME NULL,
            `last_test_status` ENUM('success', 'failed') NULL,
            `last_test_message` TEXT NULL,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($smtp_table_sql);

    // Seed default record if empty
    $smtp_cnt = (int)$pdo->query("SELECT COUNT(*) FROM `smtp_settings`")->fetchColumn();
    if ($smtp_cnt === 0) {
        $pdo->exec("
            INSERT INTO `smtp_settings` 
                (`id`, `mail_driver`, `smtp_host`, `smtp_port`, `smtp_encryption`, `smtp_auth`, `smtp_username`, `smtp_password`, `from_email`, `from_name`, `status`)
            VALUES 
                (1, 'smtp', 'smtp.gmail.com', 587, 'tls', 1, '', '', 'orders@clothingstore.com', 'Clothing Store', 'inactive')
        ");
    }

    // Admin password reset links (admin/forgot-password, admin/reset-password).
    //     Only a SHA-256 of each emailed token is stored; links expire after an hour.
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `admin_password_resets` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `admin_id` INT UNSIGNED NOT NULL,
            `token_hash` CHAR(64) NOT NULL UNIQUE,
            `expires_at` DATETIME NOT NULL,
            `used_at` DATETIME NULL DEFAULT NULL,
            `request_ip` VARCHAR(45) NOT NULL DEFAULT '',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (`admin_id`),
            INDEX (`expires_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // GST invoicing: the seller's business details (one row) and one
    //     invoice per order. Invoice numbers run in sequence per Indian
    //     financial year (April–March), as GST rules require, and each
    //     invoice keeps a copy of the seller details it was issued with.
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `invoice_settings` (
            `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
            `legal_name` VARCHAR(150) NOT NULL DEFAULT 'Clothing Store',
            `gstin` VARCHAR(15) NOT NULL DEFAULT '',
            `pan` VARCHAR(10) NOT NULL DEFAULT '',
            `address_line` VARCHAR(255) NOT NULL DEFAULT 'Godowlia Crossing',
            `city` VARCHAR(100) NOT NULL DEFAULT 'Varanasi',
            `state` VARCHAR(100) NOT NULL DEFAULT 'Uttar Pradesh',
            `pincode` VARCHAR(10) NOT NULL DEFAULT '221001',
            `phone` VARCHAR(25) NOT NULL DEFAULT '',
            `email` VARCHAR(150) NOT NULL DEFAULT '',
            `hsn_default` VARCHAR(8) NOT NULL DEFAULT '5007',
            `invoice_prefix` VARCHAR(6) NOT NULL DEFAULT 'RK',
            `declaration` TEXT NULL,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $pdo->exec("INSERT IGNORE INTO `invoice_settings` (`id`) VALUES (1)");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `order_invoices` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `order_id` INT UNSIGNED NOT NULL UNIQUE,
            `invoice_number` VARCHAR(16) NOT NULL UNIQUE,
            `fy` CHAR(5) NOT NULL,
            `seq` INT UNSIGNED NOT NULL,
            `invoice_date` DATE NOT NULL,
            `seller_json` TEXT NOT NULL,
            `created_by` INT UNSIGNED NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `uniq_fy_seq` (`fy`, `seq`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Staff roles: each admin gets a JSON list of permitted page groups
    // (see admin/includes/auth.php). Admins who existed before roles keep
    // full access as Super Admins.
    $admin_cols = $pdo->query("SHOW COLUMNS FROM `admin_users`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('permissions', $admin_cols, true)) {
        $pdo->exec("ALTER TABLE `admin_users` ADD COLUMN `permissions` TEXT NULL AFTER `role`");
        $pdo->exec("UPDATE `admin_users` SET `role` = 'Super Admin'");
    }

    // Subcategories: a category may sit under one top-level parent
    // (two levels: Category > Subcategory). NULL = top-level.
    $cat_cols2 = $pdo->query("SHOW COLUMNS FROM `categories`")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('parent_id', $cat_cols2, true)) {
        $pdo->exec("ALTER TABLE `categories` ADD COLUMN `parent_id` INT UNSIGNED NULL DEFAULT NULL AFTER `id`, ADD INDEX `idx_parent` (`parent_id`)");
    }
};
