<?php
/**
 * products.is_featured, used by the dashboard and the product form. The local
 * and deployment databases have it, but no earlier setup code created it, so a
 * database built from code alone would break the dashboard.
 */
return function (PDO $pdo) {
    $cols = $pdo->query('SHOW COLUMNS FROM `products`')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('is_featured', $cols, true)) {
        $pdo->exec("ALTER TABLE `products` ADD COLUMN `is_featured` TINYINT(1) NOT NULL DEFAULT 0");
    }
};
