<?php
/**
 * Coupons.
 *
 * Pricing with a coupon: the discount comes off the item subtotal (before
 * GST) and is shared across the lines in proportion to their value, so each
 * line's GST is charged on its discounted price, as a GST invoice requires.
 *   total = subtotal - discount + GST(on discounted lines)
 * Uses are counted from coupon_redemptions whose order is not cancelled/RTO,
 * so cancelling an order gives the use back automatically.
 */
require_once __DIR__ . '/inventory.php';

function rk_coupon_normalise(string $code): string {
    return strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', $code));
}

/** Uses that still count (order not cancelled or RTO); optionally for one customer. */
function rk_coupon_uses(PDO $pdo, int $coupon_id, ?int $customer_id = null): int {
    $sql = "SELECT COUNT(*) FROM `coupon_redemptions` r JOIN `orders` o ON o.id = r.order_id
            WHERE r.coupon_id = ? AND o.status NOT IN ('cancelled','rto')";
    $args = [$coupon_id];
    if ($customer_id !== null) { $sql .= ' AND r.customer_id = ?'; $args[] = $customer_id; }
    $s = $pdo->prepare($sql);
    $s->execute($args);
    return (int)$s->fetchColumn();
}

/**
 * Price a bag. $lines = [['amount' => line total before GST, 'gst' => rate %], …].
 * With $code '' it just prices without a coupon. Returns:
 *   ok, message, coupon (row|null), subtotal, discount, line_discounts[], tax, total
 * A bad coupon gives ok=false and the plain prices, so checkout can still show totals.
 */
function rk_coupon_price(PDO $pdo, string $code, int $customer_id, array $lines, bool $lock = false): array {
    $subtotal = round(array_sum(array_column($lines, 'amount')), 2);
    $plain = function ($ok, $message, $coupon = null, $discount = 0.0) use ($lines, $subtotal) {
        // Share the discount across lines by value; the last line takes the rounding
        $shares = []; $left = $discount; $n = count($lines);
        foreach (array_values($lines) as $i => $l) {
            $d = $i === $n - 1 ? $left : ($subtotal > 0 ? round($discount * $l['amount'] / $subtotal, 2) : 0);
            $d = min($d, $l['amount']);
            $shares[] = $d; $left = round($left - $d, 2);
        }
        $tax = 0.0;
        foreach (array_values($lines) as $i => $l) $tax += rk_gst_amount($l['amount'] - $shares[$i], $l['gst']);
        $tax = round($tax, 2);
        return ['ok' => $ok, 'message' => $message, 'coupon' => $coupon, 'subtotal' => $subtotal, 'discount' => round($discount, 2),
                'line_discounts' => $shares, 'tax' => $tax, 'total' => round($subtotal - $discount + $tax, 2)];
    };
    $code = rk_coupon_normalise($code);
    if ($code === '') return $plain(true, '');

    $s = $pdo->prepare('SELECT * FROM `coupons` WHERE `code` = ?' . ($lock ? ' FOR UPDATE' : ''));
    $s->execute([$code]);
    $c = $s->fetch(PDO::FETCH_ASSOC);
    $now = time();
    if (!$c || !$c['is_active']) return $plain(false, 'This coupon code is not valid.');
    if ($c['starts_at'] && strtotime($c['starts_at']) > $now) return $plain(false, 'This coupon is not active yet.');
    if ($c['ends_at'] && strtotime($c['ends_at']) < $now) return $plain(false, 'This coupon has expired.');
    if ($subtotal < (float)$c['min_order']) {
        return $plain(false, 'Add ₹' . number_format((float)$c['min_order'] - $subtotal, 2) . ' more to use this coupon (minimum order ₹' . number_format((float)$c['min_order']) . ').');
    }
    if ($c['usage_limit'] !== null && rk_coupon_uses($pdo, (int)$c['id']) >= (int)$c['usage_limit']) return $plain(false, 'This coupon has been fully redeemed.');
    if ($c['per_customer_limit'] !== null && $customer_id > 0 && rk_coupon_uses($pdo, (int)$c['id'], $customer_id) >= (int)$c['per_customer_limit']) {
        return $plain(false, 'You have already used this coupon.');
    }
    $discount = $c['type'] === 'flat' ? (float)$c['value'] : $subtotal * (float)$c['value'] / 100;
    if ($c['type'] === 'percent' && $c['max_discount'] !== null) $discount = min($discount, (float)$c['max_discount']);
    $discount = round(min($discount, $subtotal), 2);
    return $plain(true, 'Coupon ' . $code . ' applied: you save ₹' . number_format($discount, 2) . '.', $c, $discount);
}

/** Short human label, e.g. "10% off (up to ₹500)" or "₹200 off". */
function rk_coupon_label(array $c): string {
    if ($c['type'] === 'flat') return '₹' . number_format((float)$c['value']) . ' off';
    return rtrim(rtrim(number_format((float)$c['value'], 2), '0'), '.') . '% off' . ($c['max_discount'] !== null ? ' (up to ₹' . number_format((float)$c['max_discount']) . ')' : '');
}

/** A coupon problem found while placing an order; the message is safe to show. */
class RkCouponException extends RuntimeException {}

/** The customer's bag as pricing lines, priced the way checkout and orders are. */
function rk_cart_price_lines(PDO $pdo, int $customer_id): array {
    $s = $pdo->prepare("SELECT cc.quantity, p.price, p.sale_price, p.gst_percent
                        FROM customer_cart cc JOIN products p ON p.id = cc.product_id WHERE cc.customer_id = ?");
    $s->execute([$customer_id]);
    $lines = [];
    foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $unit = (float)$r['sale_price'] > 0 ? (float)$r['sale_price'] : (float)$r['price'];
        $qty  = min(max(1, (int)$r['quantity']), RK_MAX_CART_QTY);
        $lines[] = ['amount' => $unit * $qty, 'gst' => rk_product_gst_rate($r)];
    }
    return $lines;
}
