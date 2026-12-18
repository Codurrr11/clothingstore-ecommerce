<?php
/**
 * Report, inventory and catalogue metadata, added without inventing quantities
 * or classifying old orders.
 */
return function (PDO $pdo) {
    $fields = [
        'products' => [
            'stock_quantity'      => 'INT UNSIGNED NULL DEFAULT NULL',
            'low_stock_threshold' => 'INT UNSIGNED NOT NULL DEFAULT 5',
            // Per-product GST and HSN; existing sarees keep the old flat 5%
            'gst_percent'         => 'DECIMAL(5,2) NOT NULL DEFAULT 5.00',
            'hsn_code'            => 'VARCHAR(8) NULL DEFAULT NULL',
            'unit'                => "VARCHAR(20) NOT NULL DEFAULT 'Piece'",
            'weight_grams'        => 'INT UNSIGNED NULL DEFAULT NULL',
            // Inventory: when on, checkout deducts stock_quantity
            'track_inventory'     => 'TINYINT(1) NOT NULL DEFAULT 0',
            'allow_preorder'      => 'TINYINT(1) NOT NULL DEFAULT 0',
            // Product group: sarees sharing a code are shown as options of each other
            'group_code'          => 'VARCHAR(60) NULL DEFAULT NULL',
            'group_title'         => 'VARCHAR(100) NULL DEFAULT NULL',
            'group_option_name'   => 'VARCHAR(100) NULL DEFAULT NULL',
        ],
        'orders' => [
            'is_preorder'     => 'TINYINT(1) NOT NULL DEFAULT 0',
            'shipping_charge' => 'DECIMAL(10,2) NULL DEFAULT NULL',
        ],
        'order_items' => [
            // Rate and HSN as charged; NULL on old orders (invoice falls back to the order rate)
            'gst_percent'    => 'DECIMAL(5,2) NULL DEFAULT NULL',
            'hsn_code'       => 'VARCHAR(8) NULL DEFAULT NULL',
            // Pieces taken from stock for this line, so a cancel puts back exactly that
            'stock_deducted' => 'INT UNSIGNED NOT NULL DEFAULT 0',
        ],
    ];
    foreach ($fields as $table => $columns) {
        $existing = $pdo->query('SHOW COLUMNS FROM `' . $table . '`')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($columns as $column => $definition) {
            if (!in_array($column, $existing, true)) {
                $pdo->exec('ALTER TABLE `' . $table . '` ADD COLUMN `' . $column . '` ' . $definition);
            }
        }
    }

    $keys = $pdo->query("SHOW INDEX FROM `products` WHERE `Key_name` = 'idx_group_code'")->fetchAll();
    if (!$keys) {
        $pdo->exec('ALTER TABLE `products` ADD INDEX `idx_group_code` (`group_code`)');
    }

    // Extra categories beyond the main products.category_id
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `product_categories` (
            `product_id` INT UNSIGNED NOT NULL,
            `category_id` INT UNSIGNED NOT NULL,
            PRIMARY KEY (`product_id`, `category_id`),
            INDEX (`category_id`),
            CONSTRAINT `fk_pc_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_pc_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    // Hand-picked related products, in display order
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `product_related` (
            `product_id` INT UNSIGNED NOT NULL,
            `related_id` INT UNSIGNED NOT NULL,
            `sort_order` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`product_id`, `related_id`),
            CONSTRAINT `fk_pr_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_pr_related` FOREIGN KEY (`related_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
};
