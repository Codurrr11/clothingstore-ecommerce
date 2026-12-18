<?php
/** Customer wallet: balances, the ledger, checkout attempts and the wallet columns on orders. */
return function (PDO $pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS wallet_accounts(customer_id INT UNSIGNED PRIMARY KEY,balance_paise BIGINT NOT NULL DEFAULT 0) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS wallet_ledger(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,customer_id INT UNSIGNED NOT NULL,amount_paise BIGINT NOT NULL,balance_paise BIGINT NOT NULL,kind VARCHAR(30) NOT NULL,reference_key VARCHAR(100) NOT NULL UNIQUE,order_id INT NULL,admin_id INT NULL,note VARCHAR(255) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX(customer_id,id)) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS wallet_checkout_attempts(attempt_key CHAR(64) PRIMARY KEY,customer_id INT UNSIGNED NOT NULL,order_id INT NULL) ENGINE=InnoDB");

    $cols = $pdo->query('SHOW COLUMNS FROM orders')->fetchAll(PDO::FETCH_COLUMN);
    foreach (['wallet_paid_paise' => 'BIGINT NOT NULL DEFAULT 0', 'wallet_refunded_paise' => 'BIGINT NOT NULL DEFAULT 0'] as $column => $definition) {
        if (!in_array($column, $cols, true)) {
            $pdo->exec("ALTER TABLE orders ADD COLUMN $column $definition");
        }
    }
};
