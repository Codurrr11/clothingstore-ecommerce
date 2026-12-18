<?php
if (!function_exists('rk_mobile_reply')) { http_response_code(404); exit; }
require_once $root . '/includes/inventory.php';
require_once $root . '/includes/coupons.php';
require_once $root . '/includes/wallet.php';

if ($action === 'checkout') {
    $nonce = $input['attempt'] ?? '';
    if (!is_string($nonce) || !preg_match('/^[a-f0-9]{32}$/D', $nonce)) rk_mobile_reply(['message' => 'Invalid checkout attempt.'], 422);
    $attempt = hash('sha256', $customerId . ':' . $nonce);
    $stmt = $pdo->prepare('SELECT o.id, o.order_number, o.total_amount FROM wallet_checkout_attempts a JOIN orders o ON o.id = a.order_id WHERE a.attempt_key = ? AND o.customer_id = ?');
    $stmt->execute([$attempt, $customerId]);
    if ($existing = $stmt->fetch(PDO::FETCH_ASSOC)) {
        rk_mobile_reply(['success' => true, 'order_id' => (int)$existing['id'], 'order_number' => $existing['order_number'], 'total' => (float)$existing['total_amount']]);
    }
}

$items = $input['items'] ?? null;
if (!is_array($items) || !$items || count($items) > RK_GUEST_CART_MAX_LINES) {
    rk_mobile_reply(['message' => 'Add 1 to 20 different items to check out.'], 422);
}
$packed = [];
foreach ($items as $item) {
    $id = is_array($item) ? filter_var($item['productId'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
    $quantity = is_array($item) ? filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => RK_MAX_CART_QTY]]) : false;
    if (!$id || !$quantity || isset($packed[$id])) rk_mobile_reply(['message' => 'One of the items or quantities is invalid. Update your cart.'], 422);
    $packed[$id] = [count($packed) + 1, $id, $quantity, '', ''];
}
// Use the storefront's product lookup without writing either shopping bag.
$_COOKIE[RK_GUEST_CART_COOKIE] = json_encode(array_values($packed));
$mobileCheckoutRows = rk_guest_cart_rows($pdo);
if (count($mobileCheckoutRows) !== count($packed)) rk_mobile_reply(['message' => 'An item is no longer available. Update your cart.'], 422);

$priceLines = [];
foreach ($mobileCheckoutRows as $line) {
    $price = (float)$line['sale_price'] > 0 ? (float)$line['sale_price'] : (float)$line['price'];
    if ($line['stock_status'] === 'archived' || ($line['stock_status'] === 'out_of_stock' && empty($line['allow_preorder'])) || $price <= 0) {
        rk_mobile_reply(['message' => 'An item is no longer available. Update your cart.'], 422);
    }
    $priceLines[] = ['amount' => $price * $line['quantity'], 'gst' => rk_product_gst_rate($line)];
}
$coupon = rk_coupon_normalise(rk_mobile_string($input, 'couponCode', 64));
$price = rk_coupon_price($pdo, $coupon, $customerId, $priceLines);
if (!$price['ok']) rk_mobile_reply(['message' => $price['message']], 422);
if ($action === 'quote') {
    $totalInPaise = (int)round($price['total'] * 100);
    $balance = rk_wallet_balance($pdo, $customerId);
    $applied = ($input['useWallet'] ?? false) === true ? min($balance, $totalInPaise) : 0;
    $due = $totalInPaise - $applied;
    rk_mobile_reply(['total' => $price['total'], 'tax' => $price['tax'], 'delivery' => 0, 'discount' => $price['discount'],
        'balanceInPaise' => $balance, 'walletInPaise' => $applied, 'dueInPaise' => $due, 'codAvailable' => $due <= 1500000]);
}
$mobileExpectedTotal = $input['totalInPaise'] ?? null;
if (!is_int($mobileExpectedTotal) || $mobileExpectedTotal <= 0) rk_mobile_reply(['message' => 'Refresh your order total and try again.'], 422);
$mobileExpectedWallet = $input['walletInPaise'] ?? 0;
if (!is_int($mobileExpectedWallet) || $mobileExpectedWallet < 0 || $mobileExpectedWallet > $mobileExpectedTotal) {
    rk_mobile_reply(['message' => 'Refresh your wallet balance and try again.'], 422);
}
$address = $input['address'] ?? null;
if (!is_array($address)) rk_mobile_reply(['message' => 'Enter a delivery address.'], 422);
$receiptEmail = $customer['email'];
if (str_ends_with($receiptEmail, '@otp.invalid')) {
    $receiptEmail = strtolower(rk_mobile_string($input, 'receiptEmail', 190));
    if (!filter_var($receiptEmail, FILTER_VALIDATE_EMAIL) || str_ends_with($receiptEmail, '@otp.invalid')) {
        rk_mobile_reply(['message' => 'Enter a valid email address for your receipt.'], 422);
    }
}
$_SESSION['checkout_nonces'] = array_slice(array_merge($_SESSION['checkout_nonces'] ?? [], [$nonce]), -20);
$_POST = [
    'csrf_token' => get_customer_csrf_token(), 'checkout_nonce' => $nonce, 'payment' => 'cod',
    'name' => rk_mobile_string($address, 'fullName', 150), 'phone' => rk_mobile_string($address, 'phone', 25),
    'email' => $receiptEmail, 'address' => rk_mobile_string($address, 'line1', 500),
    'city' => rk_mobile_string($address, 'city', 100), 'state' => rk_mobile_string($address, 'state', 100),
    'pin' => rk_mobile_string($address, 'pincode', 6), 'notes' => 'Placed through the mobile app.',
    'save_to_book' => !empty($input['saveAddress']),
    'coupon_code' => $coupon,
    'use_wallet' => ($input['useWallet'] ?? false) === true,
];
require $root . '/ajax-order.php';
