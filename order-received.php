<?php
/**
 * CLOTHING STORE — ORDER CONFIRMATION FOR GUESTS
 *
 * Guests have no order history, so this page is where they land after placing
 * an order. It opens only in the browser session that placed the order.
 */

require_once __DIR__ . '/includes/auth.php';

$pdo = get_db_connection();
$stmt = $pdo->prepare('SELECT * FROM `orders` WHERE `id` = ? LIMIT 1');
$stmt->execute([(int)($_GET['order_id'] ?? 0)]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order || !rk_order_belongs_to_visitor($order)) {
    require __DIR__ . '/404.php';
    exit;
}

$page_title  = 'Order received | Clothing Store';
$page_robots = 'noindex,nofollow';
$h = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
include __DIR__ . '/includes/header.php';
?>
<main class="site-main">
    <section style="max-width:680px;margin:60px auto;padding:36px 24px;text-align:center;background:#F7F7F9;border-radius:20px">
        <p style="color:#E91E63">Order <?php echo $h($order['order_number']); ?></p>
        <h1>Thank you, <?php echo $h($order['customer_name']); ?>!</h1>
        <p>Your order is placed. We have sent the details to <strong><?php echo $h($order['customer_email']); ?></strong> and will call <strong><?php echo $h($order['customer_phone']); ?></strong> if we need anything.</p>
        <p>
            <strong>Total:</strong> ₹<?php echo number_format((float)$order['total_amount'], 2); ?><br>
            <strong>Payment:</strong> <?php echo $h($order['payment_method']); ?><br>
            <strong>Delivering to:</strong> <?php echo $h($order['shipping_street'] . ', ' . $order['shipping_city'] . ', ' . $order['shipping_state'] . ' - ' . $order['shipping_pincode']); ?>
        </p>
        <p>Please keep your order number. Our team will need it if you contact us about this order.</p>
        <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:16px;margin-top:24px">
            <a href="shop" class="btn btn-dark">Continue shopping</a>
            <a href="contact" class="btn btn-outline-dark">Contact us</a>
        </div>
    </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
