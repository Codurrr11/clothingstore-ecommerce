<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__, 2) . '/admin/includes/db.php';

$pdo = get_db_connection();
if (!$pdo) {
    fwrite(STDERR, "The store database is unavailable.\n");
    exit(1);
}
$pdo->exec("CREATE TABLE IF NOT EXISTS customer_refund_details (
    customer_id INT UNSIGNED NOT NULL,
    method ENUM('bank', 'upi') NOT NULL,
    details VARBINARY(1024) NOT NULL,
    PRIMARY KEY (customer_id, method),
    FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
) ENGINE=InnoDB");
$pdo->exec("CREATE TABLE IF NOT EXISTS customer_refund_preferences (
    customer_id INT UNSIGNED PRIMARY KEY,
    method ENUM('wallet', 'bank') NOT NULL,
    FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
) ENGINE=InnoDB");
$pdo->exec("CREATE TABLE IF NOT EXISTS order_bank_refund_details (
    refund_id INT UNSIGNED PRIMARY KEY,
    destination VARBINARY(1024) NULL,
    transfer_reference VARCHAR(64) UNIQUE NULL,
    FOREIGN KEY (refund_id) REFERENCES order_refunds (id) ON DELETE CASCADE
) ENGINE=InnoDB");
echo "Customer refund details and preferences are ready.\n";
