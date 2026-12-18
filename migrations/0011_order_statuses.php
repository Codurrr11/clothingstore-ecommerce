<?php
/** Widens orders.status to the statuses in RK_ORDER_STATUSES (older databases had six). */
return function (PDO $pdo) {
    $statuses = ['placed', 'pending', 'confirmed', 'processing', 'ready_to_ship', 'shipped', 'delivered', 'cancelled', 'rto', 'other'];
    $col = $pdo->query("SHOW COLUMNS FROM `orders` LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
    foreach ($statuses as $status) {
        if ($col && strpos($col['Type'], "'" . $status . "'") === false) {
            $pdo->exec("ALTER TABLE `orders` MODIFY `status` ENUM('" . implode("','", $statuses) . "') NOT NULL DEFAULT 'placed'");
            break;
        }
    }
};
