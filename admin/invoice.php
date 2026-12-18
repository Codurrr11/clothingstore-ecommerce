<?php
/**
 * RK ADMIN — GST TAX INVOICE (print view)
 *
 * invoice?id=<order id>. The invoice is issued from Order Details
 * (action generate_invoice); this page only shows an existing one, using the
 * seller details saved when it was issued. One A4 page in the storefront's
 * wine-and-zari look; styles in assets/css/admin-invoice.css.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();
require_once __DIR__ . '/includes/invoice-helpers.php';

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

$invoice = rk_get_order_invoice($pdo, $order_id);
if (!$invoice) {
    $_SESSION['flash_msg']  = 'No invoice has been generated for this order yet. Use "Generate Invoice" first.';
    $_SESSION['flash_type'] = 'error';
    header('Location: order-details?id=' . $order_id);
    exit;
}

$items_stmt = $pdo->prepare("SELECT * FROM `order_items` WHERE `order_id` = :oid ORDER BY `id` ASC");
$items_stmt->execute([':oid' => $order_id]);
$items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);

$seller       = json_decode($invoice['seller_json'], true) ?: rk_get_invoice_settings($pdo);
$seller_state = rk_gst_state($seller['state'] ?? '');
$buyer_state  = rk_gst_state($order['shipping_state']);
$intra        = $seller_state && $buyer_state && $seller_state[1] === $buyer_state[1];

[$lines, $rate] = rk_invoice_lines($order, $items, $seller['hsn_default'] ?? '5007');
$half_rate = $rate === null ? null : $rate / 2; // null: lines carry different GST rates
$discount  = (float)($order['discount_amount'] ?? 0);
$taxable   = (float)$order['subtotal'] - $discount;
$tax       = (float)$order['tax_amount'];
$total     = (float)$order['total_amount'];
// CGST and SGST are each half; give any odd paisa to SGST so they sum exactly
$cgst = round($tax / 2, 2);
$sgst = round($tax - $cgst, 2);

$branding = get_site_settings();
$logo = rk_site_logo_url($branding['header_logo'] ?? '');
$logo = preg_match('#^(https?:|data:|//)#i', $logo) ? $logo : '../' . ltrim($logo, '/');

$h = function ($s) { return htmlspecialchars((string)$s); };
$pct = function ($r) { if ($r === null) return ''; return rtrim(rtrim(number_format($r, 2), '0'), '.') . '%'; };
$place_of_supply = $buyer_state ? $buyer_state[0] . ' (' . $buyer_state[1] . ')' : $order['shipping_state'];
$is_paid = $order['payment_status'] === 'paid';

// GST summary by HSN code, as printed on most GST bills
$hsn_rows = rk_invoice_hsn_rows($lines);
$pieces = array_sum(array_column($lines, 'qty'));
$seller_addr = implode(', ', array_filter([$seller['address_line'] ?? '', $seller['city'] ?? '', $seller['state'] ?? '']))
    . (!empty($seller['pincode']) ? ' – ' . $seller['pincode'] : '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Invoice <?php echo $h($invoice['invoice_number']); ?> — <?php echo $h($seller['legal_name'] ?? 'Clothing Store'); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Satisfy&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/admin-print.css?v=<?php echo rk_asset_v('assets/css/admin-print.css'); ?>">
    <link rel="stylesheet" href="assets/css/admin-invoice.css?v=<?php echo rk_asset_v('assets/css/admin-invoice.css'); ?>">
    <style>@page { size: A4; margin: 0; }</style>
</head>
<body class="print-body">

<div class="print-toolbar">
    <a href="order-details?id=<?php echo (int)$order_id; ?>" class="print-toolbar__btn"><i class="bi bi-arrow-left"></i> Back to order</a>
    <span class="print-toolbar__title">Tax Invoice <?php echo $h($invoice['invoice_number']); ?></span>
    <button type="button" class="print-toolbar__btn print-toolbar__btn--primary" onclick="window.print()"><i class="bi bi-printer"></i> Print / Save PDF</button>
</div>

<?php if (($seller['gstin'] ?? '') === ''): ?>
    <div class="print-warning">
        <i class="bi bi-exclamation-triangle"></i>
        This invoice was issued before a GSTIN was saved, so it shows none. Add your GSTIN in
        <a href="invoice-settings">Invoice &amp; GST Settings</a>; invoices issued after that will include it.
    </div>
<?php endif; ?>

<main class="sheet sheet--a4 bill<?php echo $order['status'] === 'cancelled' ? ' is-cancelled' : ''; ?>">

    <!-- Wine header band -->
    <header class="bill__band">
        <div class="bill__brand">
            <span class="bill__logo"><img src="<?php echo $h($logo); ?>" alt=""></span>
            <div>
                <div class="bill__brand-name"><?php echo $h($seller['legal_name'] ?? 'Clothing Store'); ?></div>
                <div class="bill__brand-tag">Handwoven Heritage Silks</div>
            </div>
        </div>
        <div class="bill__title">
            <div class="bill__title-label">Tax Invoice</div>
            <div class="bill__title-no"><?php echo $h($invoice['invoice_number']); ?></div>
            <div class="bill__title-copy">Original for Recipient</div>
        </div>
    </header>
    <div class="bill__zari" aria-hidden="true"></div>

    <!-- Seller contact and registration -->
    <div class="bill__seller">
        <span><i class="bi bi-geo-alt"></i> <?php echo $h($seller_addr); ?></span>
        <?php if (!empty($seller['phone'])): ?><span><i class="bi bi-telephone"></i> <?php echo $h($seller['phone']); ?></span><?php endif; ?>
        <?php if (!empty($seller['email'])): ?><span><i class="bi bi-envelope"></i> <?php echo $h($seller['email']); ?></span><?php endif; ?>
    </div>
    <div class="bill__ids">
        <span><b>GSTIN</b> <?php echo $h(($seller['gstin'] ?? '') ?: '—'); ?></span>
        <?php if (!empty($seller['pan'])): ?><span><b>PAN</b> <?php echo $h($seller['pan']); ?></span><?php endif; ?>
        <?php if ($seller_state): ?><span><b>State</b> <?php echo $h($seller_state[0] . ' (' . $seller_state[1] . ')'); ?></span><?php endif; ?>
    </div>

    <div class="bill__body">

        <!-- Key facts -->
        <section class="bill__facts">
            <div><span>Invoice date</span><strong><?php echo date('d M Y', strtotime($invoice['invoice_date'])); ?></strong></div>
            <div><span>Order no.</span><strong><?php echo $h($order['order_number']); ?></strong></div>
            <div><span>Order date</span><strong><?php echo date('d M Y', strtotime($order['created_at'])); ?></strong></div>
            <div><span>Place of supply</span><strong><?php echo $h($place_of_supply); ?></strong></div>
            <div>
                <span>Payment</span>
                <strong><?php echo $h($order['payment_method']); ?></strong>
                <em class="bill__pay bill__pay--<?php echo $is_paid ? 'paid' : 'due'; ?>"><?php echo $is_paid ? 'Paid' : 'Payment ' . $h($order['payment_status']); ?></em>
            </div>
        </section>

        <!-- Customer -->
        <section class="bill__parties">
            <div class="bill__party">
                <div class="bill__label">Billed to</div>
                <div class="bill__party-name"><?php echo $h($order['customer_name']); ?></div>
                <p><?php echo nl2br($h($order['shipping_street'])); ?>, <?php echo $h($order['shipping_city']); ?>,<br>
                   <?php echo $h($order['shipping_state']); ?> – <?php echo $h($order['shipping_pincode']); ?></p>
                <p class="bill__muted"><?php echo $h($order['customer_phone']); ?><?php echo $order['customer_email'] ? ' · ' . $h($order['customer_email']) : ''; ?></p>
                <p class="bill__muted">GSTIN: Unregistered (B2C)</p>
            </div>
            <div class="bill__party">
                <div class="bill__label">Delivered to</div>
                <div class="bill__party-name"><?php echo $h($order['customer_name']); ?></div>
                <p><?php echo nl2br($h($order['shipping_street'])); ?>, <?php echo $h($order['shipping_city']); ?>,<br>
                   <?php echo $h($order['shipping_state']); ?> – <?php echo $h($order['shipping_pincode']); ?></p>
                <p class="bill__muted"><?php echo $h($order['customer_phone']); ?></p>
            </div>
        </section>

        <!-- Sarees -->
        <table class="bill__items">
            <thead>
                <tr>
                    <th class="c">#</th>
                    <th>Saree</th>
                    <th class="c">HSN</th>
                    <th class="c">Qty</th>
                    <th class="r">Rate</th>
                    <th class="r">Taxable</th>
                    <?php if ($intra): ?>
                        <th class="r">CGST <?php echo $pct($half_rate); ?></th>
                        <th class="r">SGST <?php echo $pct($half_rate); ?></th>
                    <?php else: ?>
                        <th class="r">IGST <?php echo $pct($rate); ?></th>
                    <?php endif; ?>
                    <th class="r">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lines as $i => $l):
                    $l_cgst = round($l['tax'] / 2, 2); $l_sgst = round($l['tax'] - $l_cgst, 2); ?>
                    <tr>
                        <td class="c"><span class="bill__idx"><?php echo $i + 1; ?></span></td>
                        <td>
                            <div class="bill__item-name"><?php echo $h($l['title']); ?></div>
                            <div class="bill__muted">SKU <?php echo $h($l['sku']); ?><?php echo $l['detail'] ? ' · ' . $h($l['detail']) : ''; ?></div>
                        </td>
                        <td class="c"><?php echo $h($l['hsn']); ?></td>
                        <td class="c"><?php echo (int)$l['qty']; ?></td>
                        <td class="r">₹<?php echo rk_money($l['rate']); ?></td>
                        <td class="r">₹<?php echo rk_money($l['taxable']); ?></td>
                        <?php if ($intra): ?>
                            <td class="r">₹<?php echo rk_money($l_cgst); ?></td>
                            <td class="r">₹<?php echo rk_money($l_sgst); ?></td>
                        <?php else: ?>
                            <td class="r">₹<?php echo rk_money($l['tax']); ?></td>
                        <?php endif; ?>
                        <td class="r bill__strong">₹<?php echo rk_money($l['taxable'] + $l['tax']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Words, GST summary, totals -->
        <section class="bill__summary">
            <div class="bill__left">
                <div class="bill__words">
                    <div class="bill__label">Amount in words</div>
                    <p><?php echo $h(rk_amount_in_words($total)); ?></p>
                </div>

                <table class="bill__hsn">
                    <thead>
                        <tr>
                            <th>HSN · Rate</th>
                            <th class="r">Taxable value</th>
                            <?php if ($intra): ?><th class="r">CGST</th><th class="r">SGST</th><?php else: ?><th class="r">IGST</th><?php endif; ?>
                            <th class="r">Total tax</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hsn_rows as $r): $code = $r['hsn'];
                            $r_cgst = round($r['tax'] / 2, 2); $r_sgst = round($r['tax'] - $r_cgst, 2); ?>
                            <tr>
                                <td><?php echo $h($code); ?> · <?php echo $pct($r['gst']); ?></td>
                                <td class="r">₹<?php echo rk_money($r['taxable']); ?></td>
                                <?php if ($intra): ?>
                                    <td class="r">₹<?php echo rk_money($r_cgst); ?></td>
                                    <td class="r">₹<?php echo rk_money($r_sgst); ?></td>
                                <?php else: ?>
                                    <td class="r">₹<?php echo rk_money($r['tax']); ?></td>
                                <?php endif; ?>
                                <td class="r">₹<?php echo rk_money($r['tax']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php if (!empty($seller['declaration'])): ?>
                    <div class="bill__note">
                        <div class="bill__label">Terms</div>
                        <p><?php echo nl2br($h($seller['declaration'])); ?></p>
                    </div>
                <?php endif; ?>
                <p class="bill__muted">Tax is not payable on reverse charge basis.</p>
            </div>

            <div class="bill__totals">
                <div class="bill__row"><span>Sarees (<?php echo (int)$pieces; ?> pc<?php echo $pieces === 1 ? '' : 's'; ?>)</span><span>₹<?php echo rk_money($taxable + $discount); ?></span></div>
                <?php if ($discount > 0): ?>
                    <div class="bill__row"><span>Coupon discount<?php echo !empty($order['coupon_code']) ? ' (' . htmlspecialchars($order['coupon_code']) . ')' : ''; ?></span><span>− ₹<?php echo rk_money($discount); ?></span></div>
                    <div class="bill__row"><span>Taxable value</span><span>₹<?php echo rk_money($taxable); ?></span></div>
                <?php endif; ?>
                <?php if ($intra): ?>
                    <div class="bill__row"><span>CGST<?php echo $rate === null ? '' : ' @ ' . $pct($half_rate); ?></span><span>₹<?php echo rk_money($cgst); ?></span></div>
                    <div class="bill__row"><span>SGST<?php echo $rate === null ? '' : ' @ ' . $pct($half_rate); ?></span><span>₹<?php echo rk_money($sgst); ?></span></div>
                <?php else: ?>
                    <div class="bill__row"><span>IGST<?php echo $rate === null ? '' : ' @ ' . $pct($rate); ?></span><span>₹<?php echo rk_money($tax); ?></span></div>
                <?php endif; ?>
                <div class="bill__grand">
                    <span>Invoice total</span>
                    <strong>₹<?php echo rk_money($total); ?></strong>
                </div>
                <div class="bill__row bill__row--due"><span><?php echo $is_paid ? 'Balance due' : 'Amount due'; ?></span><span>₹<?php echo rk_money($is_paid ? 0 : $total); ?></span></div>
            </div>
        </section>
    </div>

    <!-- Thank-you & signature -->
    <footer class="bill__foot">
        <div class="bill__thanks">
            <div class="bill__script">Thank you for choosing handwoven heritage</div>
            <p class="bill__muted">Every RK saree is woven by hand; small irregularities in the weave are the mark of the loom, not a flaw.</p>
        </div>
        <?php if ($is_paid): ?><div class="bill__stamp" aria-hidden="true">Paid</div><?php endif; ?>
        <div class="bill__sign">
            <div class="bill__sign-for">For <?php echo $h($seller['legal_name'] ?? 'Clothing Store'); ?></div>
            <div class="bill__sign-line">Authorised Signatory</div>
        </div>
    </footer>
    <div class="bill__computer">This is a computer-generated invoice and does not require a physical signature.</div>
    <div class="bill__zari bill__zari--bottom" aria-hidden="true"></div>
</main>

</body>
</html>
