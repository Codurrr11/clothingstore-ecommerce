<?php
if (!function_exists('rk_mobile_reply')) { http_response_code(404); exit; }
require_once __DIR__ . '/whatsapp.php';

$select = $pdo->prepare('SELECT opted_in FROM rk_whatsapp_wishlist WHERE customer_id=?');
$select->execute([$customerId]);
$optedIn = (bool)$select->fetchColumn();
if ($method === 'GET') rk_mobile_reply(['enabled' => $optedIn]);

$ids = $input['ids'] ?? [];
if (!is_array($ids) || count($ids) > 500 || array_filter($ids, static fn($id) => !is_string($id) || !preg_match('/^[1-9][0-9]{0,9}$/D', $id))) {
    rk_mobile_reply(['message' => 'Invalid wishlist products.'], 422);
}

$operation = $input['operation'] ?? '';
if ($operation === 'preference') {
    if (!verify_customer_csrf_token(rk_mobile_string($input, 'csrf', 128))) rk_mobile_reply(['message' => 'Refresh the page and try again.'], 403);
    $optedIn = ($input['enabled'] ?? false) === true;
    if ($optedIn && !rk_wa_phone((string)$customer['phone'])) {
        rk_mobile_reply(['message' => 'Add a valid mobile number before enabling WhatsApp reminders.'], 422);
    }
} elseif (in_array($operation, ['add', 'remove'], true)) {
    if (!$optedIn) rk_mobile_reply(['enabled' => false]);
} else {
    rk_mobile_reply(['message' => 'Invalid wishlist action.'], 422);
}

$pdo->beginTransaction();
try {
    if ($operation === 'preference') {
        $pdo->prepare('INSERT INTO rk_whatsapp_wishlist (customer_id,opted_in,last_queued_at) VALUES (?,?,NOW()) ON DUPLICATE KEY UPDATE opted_in=VALUES(opted_in)')
            ->execute([$customerId, (int)$optedIn]);
        if (!$optedIn) {
            $pdo->prepare("UPDATE rk_whatsapp_outbox SET status='skipped',phone='' WHERE event='wishlist' AND customer_id=? AND status='queued'")
                ->execute([$customerId]);
        }
    }
    if ($optedIn) {
        $stmt = $operation === 'remove'
            ? $pdo->prepare('DELETE FROM customer_wishlist WHERE customer_id=? AND product_id=?')
            : $pdo->prepare("INSERT IGNORE INTO customer_wishlist(customer_id,product_id) SELECT ?,id FROM products WHERE id=? AND (stock_status IS NULL OR stock_status<>'archived')");
        foreach (array_unique($ids) as $id) $stmt->execute([$customerId, $id]);
    }
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $error;
}
rk_mobile_reply(['enabled' => $optedIn]);
