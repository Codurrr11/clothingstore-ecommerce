<?php
/**
 * Order statuses in one place: the database enum, admin dropdowns, the
 * sidebar groups (Pending, Process, Ready to Ship …) and their counts.
 *
 * 'rto' (returned to origin: the courier brought it back) is a closed state
 * like 'cancelled': stock and the wallet portion go back automatically.
 *
 * A new status also needs a migration that widens the orders.status enum.
 */

const RK_ORDER_STATUSES = [
    'placed'        => 'Placed (New)',
    'pending'       => 'Pending',
    'confirmed'     => 'Confirmed',
    'processing'    => 'Processing',
    'ready_to_ship' => 'Ready to Ship',
    'shipped'       => 'Shipped / Dispatched',
    'delivered'     => 'Delivered',
    'cancelled'     => 'Cancelled',
    'rto'           => 'RTO (Returned to Origin)',
    'other'         => 'Other / On Hold',
];

/** Sidebar groups: key => [label, statuses]. */
const RK_ORDER_GROUPS = [
    'pending'       => ['Pending',       ['placed', 'pending']],
    'process'       => ['Process',       ['confirmed', 'processing']],
    'ready_to_ship' => ['Ready to Ship', ['ready_to_ship']],
    'shipped'       => ['Shipped',       ['shipped']],
    'delivered'     => ['Delivered',     ['delivered']],
    'cancelled'     => ['Cancelled',     ['cancelled']],
    'rto'           => ['RTO',           ['rto']],
    'other'         => ['Other',         ['other']],
];

/** States that end an order and release its stock and wallet money. */
const RK_ORDER_CLOSED = ['cancelled', 'rto'];

function rk_order_status_label(string $status): string {
    return RK_ORDER_STATUSES[$status] ?? ucfirst($status);
}

/** Number of orders in each sidebar group. */
function rk_order_group_counts(PDO $pdo): array {
    $by_status = $pdo->query("SELECT `status`, COUNT(*) FROM `orders` GROUP BY `status`")->fetchAll(PDO::FETCH_KEY_PAIR);
    $out = [];
    foreach (RK_ORDER_GROUPS as $key => [$label, $statuses]) {
        $out[$key] = 0;
        foreach ($statuses as $s) $out[$key] += (int)($by_status[$s] ?? 0);
    }
    return $out;
}
