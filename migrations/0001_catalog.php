<?php
/** Admin accounts, categories, products, product images and tags. */
return function (PDO $pdo) {
    // Ensure admin_users table exists
    $table_sql = "
        CREATE TABLE IF NOT EXISTS `admin_users` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(100) NOT NULL,
            `email` VARCHAR(150) NOT NULL UNIQUE,
            `phone` VARCHAR(25) NOT NULL,
            `password` VARCHAR(255) NOT NULL,
            `role` VARCHAR(50) NOT NULL DEFAULT 'Store Manager',
            `avatar` VARCHAR(255) DEFAULT NULL,
            `status` ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
            `remember_token` VARCHAR(100) DEFAULT NULL,
            `last_login` DATETIME DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (`email`),
            INDEX (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($table_sql);

    // Ensure categories table exists
    $cat_table_sql = "
        CREATE TABLE IF NOT EXISTS `categories` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(150) NOT NULL,
            `image` VARCHAR(255) NOT NULL,
            `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
            `description` TEXT NULL,
            `featured_order` INT NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (`name`),
            INDEX (`is_featured`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($cat_table_sql);

    try {
        $cat_cols = $pdo->query("SHOW COLUMNS FROM `categories`")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('slug', $cat_cols, true)) {
            $pdo->exec("ALTER TABLE `categories` ADD COLUMN `slug` VARCHAR(150) NULL AFTER `name`, ADD INDEX (`slug`)");
            $all_c = $pdo->query("SELECT `id`, `name` FROM `categories`")->fetchAll();
            foreach ($all_c as $c_row) {
                $c_slug = trim(preg_replace('/[^a-z0-9]+/i', '-', strtolower(trim($c_row['name']))), '-');
                $pdo->prepare("UPDATE `categories` SET `slug` = :slug WHERE `id` = :id")->execute([':slug' => $c_slug, ':id' => $c_row['id']]);
            }
        }
        if (!in_array('is_featured', $cat_cols, true)) {
            $pdo->exec("ALTER TABLE `categories` ADD COLUMN `is_featured` TINYINT(1) NOT NULL DEFAULT 0 AFTER `image`, ADD INDEX (`is_featured`)");
        }
        if (!in_array('description', $cat_cols, true)) {
            $pdo->exec("ALTER TABLE `categories` ADD COLUMN `description` TEXT NULL AFTER `is_featured`");
        }
        if (!in_array('featured_order', $cat_cols, true)) {
            $pdo->exec("ALTER TABLE `categories` ADD COLUMN `featured_order` INT NOT NULL DEFAULT 0 AFTER `description`");
        }
    } catch (PDOException $e) {
        // Ignore if columns exist
    }

    // Ensure products table exists
    $prod_table_sql = "
        CREATE TABLE IF NOT EXISTS `products` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `category_id` INT UNSIGNED NOT NULL,
            `title` VARCHAR(255) NOT NULL,
            `slug` VARCHAR(255) NOT NULL UNIQUE,
            `sku` VARCHAR(100) NOT NULL,
            `price` DECIMAL(10,2) NOT NULL,
            `sale_price` DECIMAL(10,2) DEFAULT NULL,
            `stock_status` ENUM('in_stock', 'out_of_stock') NOT NULL DEFAULT 'in_stock',
            `fabric` VARCHAR(100) DEFAULT NULL,
            `weave` VARCHAR(150) DEFAULT NULL,
            `color` VARCHAR(100) DEFAULT NULL,
            `badge` VARCHAR(100) DEFAULT NULL,
            `short_description` TEXT DEFAULT NULL,
            `description` TEXT DEFAULT NULL,
            `wash_care` VARCHAR(255) DEFAULT NULL,
            `saree_length` VARCHAR(100) DEFAULT '5.5 meters',
            `blouse_piece` VARCHAR(100) DEFAULT '0.8m, unstitched',
            `border_detail` VARCHAR(150) DEFAULT NULL,
            `washing` VARCHAR(150) DEFAULT 'Dry clean only',
            `pallu_detail` VARCHAR(150) DEFAULT NULL,
            `occasion` VARCHAR(150) DEFAULT NULL,
            `primary_image` VARCHAR(255) DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            `transparency` VARCHAR(100) DEFAULT 'Opaque',
            `drape_style` VARCHAR(100) DEFAULT 'Nivi',
            `zari` VARCHAR(150) DEFAULT 'Tested gold-tone zari',
            `finish` VARCHAR(150) DEFAULT 'Fall & piku stitched',
            `country_of_origin` VARCHAR(100) DEFAULT 'India',
            `craft_heritage` TEXT DEFAULT NULL,
            `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
            INDEX (`category_id`),
            INDEX (`stock_status`),
            INDEX (`sku`),
            CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($prod_table_sql);

    // Ensure product_images table exists
    $img_table_sql = "
        CREATE TABLE IF NOT EXISTS `product_images` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `product_id` INT UNSIGNED NOT NULL,
            `image_path` VARCHAR(255) NOT NULL,
            `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
            `sort_order` INT NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (`product_id`),
            INDEX (`sort_order`),
            CONSTRAINT `fk_product_images_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($img_table_sql);

    // Ensure tags table exists
    $tags_table_sql = "
        CREATE TABLE IF NOT EXISTS `tags` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(100) NOT NULL UNIQUE,
            `slug` VARCHAR(120) NOT NULL UNIQUE,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (`name`),
            INDEX (`slug`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($tags_table_sql);

    // Ensure product_tags pivot table exists
    $prod_tags_table_sql = "
        CREATE TABLE IF NOT EXISTS `product_tags` (
            `product_id` INT UNSIGNED NOT NULL,
            `tag_id` INT UNSIGNED NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`product_id`, `tag_id`),
            INDEX (`tag_id`),
            CONSTRAINT `fk_product_tags_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_product_tags_tag` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $pdo->exec($prod_tags_table_sql);

    // Seed initial default tags if tags table is empty
    $tag_cnt = (int)$pdo->query("SELECT COUNT(*) FROM `tags`")->fetchColumn();
    if ($tag_cnt === 0) {
        $default_tags = [
            ['name' => 'Top Handpicked Sarees', 'slug' => 'top-handpicked-sarees'],
            ['name' => 'New Arrival Sarees',     'slug' => 'new-arrival-sarees'],
            ['name' => 'Instagram Collection',  'slug' => 'instagram-collection'],
            ['name' => 'Mangalagiri Sarees',    'slug' => 'mangalagiri-sarees'],
            ['name' => 'Fancy Sarees',          'slug' => 'fancy-sarees']
        ];
        $tag_ins = $pdo->prepare("INSERT INTO `tags` (`name`, `slug`) VALUES (:name, :slug)");
        foreach ($default_tags as $t) {
            try {
                $tag_ins->execute([':name' => $t['name'], ':slug' => $t['slug']]);
            } catch (PDOException $ex) {
                // Ignore duplicate
            }
        }
    }
};
