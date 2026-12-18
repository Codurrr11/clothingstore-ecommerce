<?php
/**
 * Checkout: price the bag with a coupon code (POST code, csrf_token).
 * Returns the discount and new totals; the order endpoint re-checks everything.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/coupons.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit; }
if (!is_customer_logged_in() || !verify_customer_csrf_token($_POST['csrf_token'] ?? '')) {
    echo json_encode(['ok' => false, 'message' => 'Please sign in again and reload checkout.']);
    exit;
}
$pdo = get_db_connection();
$customer_id = (int)$_SESSION['customer_id'];
$lines = rk_cart_price_lines($pdo, $customer_id);
if (!$lines) { echo json_encode(['ok' => false, 'message' => 'Your bag is empty.']); exit; }

$p = rk_coupon_price($pdo, (string)($_POST['code'] ?? ''), $customer_id, $lines);
echo json_encode([
    'ok'       => $p['ok'],
    'message'  => $p['message'],
    'code'     => $p['ok'] && $p['coupon'] ? $p['coupon']['code'] : '',
    'subtotal' => $p['subtotal'],
    'discount' => $p['discount'],
    'tax'      => $p['tax'],
    'total'    => $p['total'],
]);
