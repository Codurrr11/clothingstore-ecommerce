<?php
/**
 * RK ADMIN — DELIVERY SLIP / SHIPPING RECEIPT (print view)
 *
 * delivery-slip?id=<order id>. A 4×6 inch label to stick on the parcel:
 * ship-to address with a large PIN, a scannable order barcode, whether the
 * courier must collect cash (COD) or not (prepaid), the contents and the
 * return address. Prints on thermal label printers or plain paper.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();
require_once __DIR__ . '/includes/invoice-helpers.php';
require_once dirname(__DIR__) . '/includes/wallet.php';

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

$order_id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM `orders` WHERE `id` = :id LIMIT 1");
$stmt->execute([':id' => $order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$order) {
    header('Location: orders');
    exit;
}

$items_stmt = $pdo->prepare("SELECT `product_title`, `product_sku`, `quantity` FROM `order_items` WHERE `order_id` = :oid ORDER BY `id` ASC");
$items_stmt->execute([':oid' => $order_id]);
$items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
$pieces = array_sum(array_map(function ($i) { return (int)$i['quantity']; }, $items));

$invoice = rk_get_order_invoice($pdo, $order_id);
$seller  = $invoice ? (json_decode($invoice['seller_json'], true) ?: []) : rk_get_invoice_settings($pdo);

// Cash to collect only when the customer chose COD and has not paid yet
$is_cod  = stripos($order['payment_method'], 'cash on delivery') !== false || strtolower($order['payment_method']) === 'cod';
$amount_due = rk_wallet_due($order);
$collect = $is_cod && $amount_due > 0 && !in_array($order['payment_status'], ['paid', 'refunded'], true)
    && !in_array($order['status'], ['cancelled', 'rto'], true);

$h = function ($s) { return htmlspecialchars((string)$s); };
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Delivery Slip <?php echo $h($order['order_number']); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/admin-print.css?v=<?php echo rk_asset_v('assets/css/admin-print.css'); ?>">
    <style>@page { size: 4in 6in; margin: 0; }</style>
</head>
<body class="print-body print-body--label">

<div class="print-toolbar">
    <a href="order-details?id=<?php echo (int)$order_id; ?>" class="print-toolbar__btn"><i class="bi bi-arrow-left"></i> Back to order</a>
    <span class="print-toolbar__title">Delivery Slip · 4×6 in label</span>
    <button type="button" class="print-toolbar__btn print-toolbar__btn--primary" onclick="window.print()"><i class="bi bi-printer"></i> Print Slip</button>
</div>

<?php if ($order['status'] === 'cancelled'): ?>
    <div class="print-warning"><i class="bi bi-exclamation-triangle"></i> This order is cancelled. Do not ship it.</div>
<?php endif; ?>

<main class="sheet sheet--label slip">

    <header class="slip__head">
        <div>
            <div class="slip__brand"><?php echo $h($seller['legal_name'] ?? 'Clothing Store'); ?></div>
            <div class="slip__doc">Delivery Slip · Shipping Receipt</div>
        </div>
        <div class="slip__date">
            <div><?php echo date('d M Y', strtotime($order['created_at'])); ?></div>
            <div><?php echo $pieces; ?> pc<?php echo $pieces === 1 ? '' : 's'; ?></div>
        </div>
    </header>

    <section class="slip__barcode">
        <?php echo rk_code128_svg($order['order_number'], 56, 2); ?>
        <div class="slip__order-no"><?php echo $h($order['order_number']); ?></div>
    </section>

    <section class="slip__to">
        <div class="slip__label">Ship To</div>
        <div class="slip__to-name"><?php echo $h($order['customer_name']); ?></div>
        <div class="slip__to-addr">
            <?php echo nl2br($h($order['shipping_street'])); ?><br>
            <?php echo $h($order['shipping_city']); ?>, <?php echo $h($order['shipping_state']); ?>
        </div>
        <div class="slip__to-row">
            <span class="slip__pin">PIN <?php echo $h($order['shipping_pincode']); ?></span>
            <span class="slip__phone"><i class="bi bi-telephone"></i> <?php echo $h($order['customer_phone']); ?></span>
        </div>
    </section>

    <section class="slip__pay <?php echo $collect ? 'slip__pay--cod' : 'slip__pay--prepaid'; ?>">
        <?php if ($collect): ?>
            <div class="slip__pay-mode">COD</div>
            <div class="slip__pay-amt">Collect ₹<?php echo rk_money($amount_due); ?></div>
        <?php else: ?>
            <div class="slip__pay-mode">PREPAID</div>
            <div class="slip__pay-amt">Do not collect cash</div>
        <?php endif; ?>
    </section>

    <section class="slip__contents">
        <div class="slip__label">Contents</div>
        <ul>
            <?php foreach (array_slice($items, 0, 4) as $it): ?>
                <li><span><?php echo $h($it['product_title']); ?></span><span>× <?php echo (int)$it['quantity']; ?></span></li>
            <?php endforeach; ?>
            <?php if (count($items) > 4): ?>
                <li><span>+ <?php echo count($items) - 4; ?> more item<?php echo count($items) - 4 === 1 ? '' : 's'; ?></span><span></span></li>
            <?php endif; ?>
        </ul>
        <div class="slip__meta">
            <span>Value ₹<?php echo rk_money($order['total_amount']); ?></span>
            <?php if ($invoice): ?><span>Invoice <?php echo $h($invoice['invoice_number']); ?></span><?php endif; ?>
            <span>Weight: ________</span>
        </div>
    </section>

    <footer class="slip__from">
        <div class="slip__label">From / Return to</div>
        <div>
            <strong><?php echo $h($seller['legal_name'] ?? 'Clothing Store'); ?></strong>,
            <?php echo $h($seller['address_line'] ?? ''); ?>, <?php echo $h($seller['city'] ?? ''); ?>,
            <?php echo $h($seller['state'] ?? ''); ?> – <?php echo $h($seller['pincode'] ?? ''); ?>
            <?php if (!empty($seller['phone'])): ?> · <?php echo $h($seller['phone']); ?><?php endif; ?>
        </div>
        <?php if (!empty($seller['gstin'])): ?><div>GSTIN <?php echo $h($seller['gstin']); ?></div><?php endif; ?>
    </footer>
</main>

</body>
</html>
