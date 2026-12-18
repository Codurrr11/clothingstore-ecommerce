<?php
/** Failed sign-ins, read by the login throttling in admin/includes/db.php. */
return function (PDO $pdo) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `login_attempts` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `scope` VARCHAR(20) NOT NULL,
            `ip` VARCHAR(45) NOT NULL,
            `identity` VARCHAR(190) NOT NULL,
            `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_scope_ip_time` (`scope`, `ip`, `attempted_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
};
