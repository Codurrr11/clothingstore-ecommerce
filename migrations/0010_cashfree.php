<?php
/** Cashfree gateway settings (one row) and one payment attempt per order. */
return function (PDO $pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS cashfree_settings (id TINYINT PRIMARY KEY, enabled TINYINT NOT NULL DEFAULT 0, mode VARCHAR(12) NOT NULL DEFAULT 'sandbox', sandbox_app_id VARCHAR(255) NOT NULL DEFAULT '', sandbox_secret TEXT NULL, production_app_id VARCHAR(255) NOT NULL DEFAULT '', production_secret TEXT NULL)");
    $pdo->exec("INSERT IGNORE INTO cashfree_settings (id) VALUES (1)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS cashfree_orders (order_id INT PRIMARY KEY, attempt_key CHAR(64) NOT NULL UNIQUE, mode VARCHAR(12) NOT NULL, payment_session_id TEXT NULL, cart_snapshot MEDIUMTEXT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
};
