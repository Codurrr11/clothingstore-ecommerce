<?php
return function (PDO $pdo) {
    $hasProductId = $pdo->query("SHOW COLUMNS FROM customer_try_on_gallery LIKE 'product_id'")->fetchColumn();
    if (!$hasProductId) {
        $pdo->exec('ALTER TABLE customer_try_on_gallery ADD COLUMN product_id BIGINT UNSIGNED NULL');
    }
};
