<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cashfree.php';
if (empty($_SESSION['guest_orders'])) { require_customer_login('payment-return?order_id=' . (int)($_GET['order_id'] ?? 0)); }
$pdo = get_db_connection();
$id = (int)($_GET['order_id'] ?? 0);
try {
    $order = rk_cf_order($pdo, $id);
    if (!rk_order_belongs_to_visitor($order)) throw new RuntimeException('Order not found');
} catch (Throwable $e) { require __DIR__ . '/404.php'; exit; }
$paid = $order['payment_status'] === 'paid';
$verification_error = false;
if (!$paid && $order['payment_status'] !== 'refunded') {
    try { $paid = rk_cf_verify($pdo, $id); } catch (Throwable $e) { $verification_error = true; }
}
$rk_guest_order = empty($order['customer_id']);
if ($paid && $rk_guest_order) { rk_guest_cart_clear(); }
$page_title = 'Payment status | Clothing Store';
$page_robots = 'noindex,nofollow';
include __DIR__ . '/includes/header.php';
?>
<main class="site-main"><section style="max-width:680px;margin:60px auto;padding:36px 24px;text-align:center;background:#F7F7F9;border-radius:20px">
<p style="color:#E91E63">Order <?= htmlspecialchars($order['order_number']) ?></p>
<?php if(!empty($order['wallet_paid_paise'])): ?><p>Wallet paid: Rs <?= rk_wallet_money((int)$order['wallet_paid_paise']) ?> | Gateway amount: Rs <?= number_format(rk_wallet_due($order),2) ?></p><?php endif; ?>
<h1><?= $paid ? 'Payment confirmed' : ($order['payment_status'] === 'refunded' ? 'Payment refunded' : 'Payment not confirmed yet') ?></h1>
<p><?= $paid ? 'Thank you! Your payment has been verified securely.' : ($verification_error ? 'We could not check the payment right now. If money was debited, please check again shortly before retrying payment.' : 'If you completed payment, check again shortly. Otherwise, you can retry securely below.') ?></p>
<div style="display:flex;flex-wrap:wrap;justify-content:center;gap:16px;margin:24px 0">
<a href="<?= $rk_guest_order ? 'order-received?order_id=' . $id : 'profile?tab=orders' ?>" class="btn btn-dark"><?= $rk_guest_order ? 'View order details' : 'View my orders' ?></a>
<?php if (!$paid && $order['payment_status'] !== 'refunded'): ?>
<a class="btn btn-outline-dark" href="payment-return?order_id=<?= $id ?>">Check status again</a>
<?php if (!$verification_error && $order['status'] !== 'cancelled'): ?><button class="btn btn-dark" id="retryPayment" data-order-id="<?= $id ?>">Retry payment</button><?php endif; ?>
<?php endif; ?></div><p id="paymentMessage" role="status"></p>
</section></main>
<script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>
<script src="assets/js/cashfree-payment.js?v=<?= filemtime(__DIR__ . '/assets/js/cashfree-payment.js') ?>"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
