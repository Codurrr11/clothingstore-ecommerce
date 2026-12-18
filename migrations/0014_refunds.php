<?php
/** Refunds of an order's online or wallet portion. */
return function (PDO $pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS order_refunds (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        order_id INT UNSIGNED NOT NULL,
        method VARCHAR(12) NOT NULL,              -- 'cashfree' (original payment) or 'wallet'
        amount_paise BIGINT NOT NULL,
        refund_id VARCHAR(40) NOT NULL UNIQUE,    -- our id, also Cashfree's refund_id
        cf_refund_id VARCHAR(64) NULL,
        status VARCHAR(12) NOT NULL,              -- PENDING, ONHOLD, SUCCESS, CANCELLED, FAILED
        status_message VARCHAR(255) NULL,
        note VARCHAR(255) NOT NULL,
        admin_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (order_id)
    ) ENGINE=InnoDB");
};
