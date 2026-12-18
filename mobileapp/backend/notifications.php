<?php
if (!function_exists('rk_mobile_reply')) { http_response_code(404); exit; }

require_once dirname(__DIR__, 2) . '/includes/order-status.php';

$stmt = $pdo->prepare('SELECT order_number, status, COALESCE(updated_at, created_at) AS updated_at
    FROM orders WHERE customer_id = ? ORDER BY updated_at DESC, id DESC');
$stmt->execute([$customerId]);
$orders = array_map(static fn($row) => [
    'id' => $row['order_number'],
    'label' => rk_order_status_label($row['status']),
    'updatedAt' => date(DATE_ATOM, strtotime($row['updated_at'])),
    'stage' => match ($row['status']) {
        'pending', 'placed', 'confirmed' => 'confirmed',
        'processing', 'ready_to_ship' => 'processing',
        'shipped', 'delivered' => $row['status'],
        default => null,
    },
], $stmt->fetchAll(PDO::FETCH_ASSOC));

$events = [];
try {
    $stmt = $pdo->prepare("SELECT id, event, reference, amount_paise, created_at FROM rk_whatsapp_outbox
        WHERE customer_id = ? AND event IN ('registered','login','profile','password','payment','refund','wallet','wishlist')
        AND (event <> 'wishlist' OR status <> 'skipped') ORDER BY id DESC LIMIT 100");
    $stmt->execute([$customerId]);
    $events = array_map(static fn($row) => [
        'id' => (string)$row['id'], 'event' => $row['event'], 'reference' => $row['reference'],
        'amountInPaise' => (int)$row['amount_paise'], 'createdAt' => date(DATE_ATOM, strtotime($row['created_at'])),
    ], $stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $error) {
    // Order updates are available on storefronts where the WhatsApp queue has not been set up.
    if ((int)($error->errorInfo[1] ?? 0) !== 1146) throw $error;
}

rk_mobile_reply(['orders' => $orders, 'events' => $events]);
