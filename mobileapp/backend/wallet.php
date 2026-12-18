<?php
if (!function_exists('rk_mobile_reply')) { http_response_code(404); exit; }
require_once $root . '/includes/wallet.php';

$bank = $pdo->prepare("SELECT 1 FROM customer_refund_details WHERE customer_id = ? AND method = 'bank'");
$bank->execute([$customerId]);
$hasBank = (bool)$bank->fetchColumn();

if ($method === 'POST') {
    if (!verify_customer_csrf_token(rk_mobile_string($input, 'csrf', 128))) {
        rk_mobile_reply(['message' => 'Your session expired. Refresh the page and try again.'], 403);
    }
    $destination = $input['destination'] ?? null;
    if (!in_array($destination, ['wallet', 'bank'], true)) rk_mobile_reply(['message' => 'Choose RK Wallet or Bank account.'], 422);
    if ($destination === 'bank' && !$hasBank) rk_mobile_reply(['message' => 'Add your bank account in Personal Information first.'], 422);
    $pdo->prepare('INSERT INTO customer_refund_preferences (customer_id, method) VALUES (?, ?) ON DUPLICATE KEY UPDATE method = ?')
        ->execute([$customerId, $destination, $destination]);
}

$select = $pdo->prepare('SELECT method FROM customer_refund_preferences WHERE customer_id = ?');
$select->execute([$customerId]);
$preference = $select->fetchColumn() === 'bank' && $hasBank ? 'bank' : 'wallet';
$history = $pdo->prepare('SELECT l.id, l.amount_paise, l.kind, l.created_at, o.order_number FROM wallet_ledger l LEFT JOIN orders o ON o.id = l.order_id WHERE l.customer_id = ? ORDER BY l.id DESC LIMIT 50');
$history->execute([$customerId]);
$bankRefunds = $pdo->prepare("SELECT r.id, r.amount_paise, r.status, o.order_number FROM order_refunds r JOIN orders o ON r.order_id = o.id WHERE o.customer_id = ? AND r.method = 'bank' ORDER BY r.id DESC LIMIT 50");
$bankRefunds->execute([$customerId]);
$bankStatuses = ['PENDING' => 'Awaiting transfer', 'SUCCESS' => 'Completed', 'CANCELLED' => 'Cancelled'];
rk_mobile_reply([
    'balanceInPaise' => rk_wallet_balance($pdo, $customerId), 'destination' => $preference, 'hasBank' => $hasBank,
    'bankRefunds' => array_map(static fn($row) => [
        'id' => (string)$row['id'], 'amountInPaise' => (int)$row['amount_paise'],
        'status' => $bankStatuses[$row['status']] ?? 'In progress', 'orderNumber' => $row['order_number'],
    ], $bankRefunds->fetchAll(PDO::FETCH_ASSOC)),
    'activity' => array_map(static fn($row) => [
        'id' => (string)$row['id'], 'amountInPaise' => (int)$row['amount_paise'], 'kind' => $row['kind'],
        'date' => date(DATE_ATOM, strtotime($row['created_at'])), 'orderNumber' => $row['order_number'],
    ], $history->fetchAll(PDO::FETCH_ASSOC)),
]);
