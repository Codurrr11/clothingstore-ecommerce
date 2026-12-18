<?php
/**
 * Return shipments.
 *
 * A customer asks to return items from a delivered order within RK_RETURN_WINDOW_DAYS.
 * Admin flow (live admin's menu order):
 *   pending   customer requested
 *   process   approved; pickup arranged / parcel on its way back
 *   delivered parcel received at the store (tracked stock goes back)
 *   acknowledged  checked and closed (refund or exchange done)
 *   rejected  not accepted
 * The refund itself is done from the order's Payment & Refunds card.
 */
require_once __DIR__ . '/order-status.php';

const RK_RETURN_WINDOW_DAYS = 7;

const RK_RETURN_STATUSES = [
    'pending'      => 'Pending',
    'process'      => 'Process',
    'delivered'    => 'Delivered',
    'acknowledged' => 'Acknowledge',
    'rejected'     => 'Rejected',
];

/** Allowed admin moves from each status. */
const RK_RETURN_NEXT = [
    'pending'      => ['process', 'rejected'],
    'process'      => ['delivered', 'rejected'],
    'delivered'    => ['acknowledged'],
    'acknowledged' => [],
    'rejected'     => [],
];

const RK_RETURN_REASONS = [
    'damaged'     => 'Received damaged or defective',
    'wrong_item'  => 'Received a different item',
    'not_as_shown'=> 'Colour or design differs from the photos',
    'quality'     => 'Not happy with the quality',
    'changed_mind'=> 'Changed my mind',
    'other'       => 'Other',
];

function rk_return_counts(PDO $pdo): array {
    $by = $pdo->query('SELECT `status`, COUNT(*) FROM `return_requests` GROUP BY `status`')->fetchAll(PDO::FETCH_KEY_PAIR);
    $out = [];
    foreach (RK_RETURN_STATUSES as $k => $label) $out[$k] = (int)($by[$k] ?? 0);
    return $out;
}

/** Last day a delivered order can be returned, or null when it is not returnable. */
function rk_return_deadline(array $order): ?int {
    if ($order['status'] !== 'delivered') return null;
    $from = strtotime($order['delivered_at'] ?: $order['updated_at']);
    return $from ? $from + RK_RETURN_WINDOW_DAYS * 86400 : null;
}

/** An open (not rejected) return request for this order, if any. */
function rk_return_open_for_order(PDO $pdo, int $order_id): ?array {
    $s = $pdo->prepare("SELECT * FROM `return_requests` WHERE `order_id` = ? AND `status` <> 'rejected' ORDER BY `id` DESC LIMIT 1");
    $s->execute([$order_id]);
    return $s->fetch(PDO::FETCH_ASSOC) ?: null;
}

/**
 * Customer asks for a return. $qtys = [order_item_id => qty].
 * Returns the return number; throws RuntimeException with a shopper-safe message.
 */
function rk_return_create(PDO $pdo, int $customer_id, int $order_id, array $qtys, string $reason, string $details): string {
    $o = $pdo->prepare('SELECT * FROM `orders` WHERE `id` = ? AND `customer_id` = ?');
    $o->execute([$order_id, $customer_id]);
    $order = $o->fetch(PDO::FETCH_ASSOC);
    if (!$order) throw new RuntimeException('Order not found.');
    $deadline = rk_return_deadline($order);
    if ($deadline === null) throw new RuntimeException('Only delivered orders can be returned.');
    if (time() > $deadline) throw new RuntimeException('The ' . RK_RETURN_WINDOW_DAYS . '-day return window for this order has closed.');
    if (rk_return_open_for_order($pdo, $order_id)) throw new RuntimeException('A return request for this order is already in progress.');
    if (!isset(RK_RETURN_REASONS[$reason])) throw new RuntimeException('Please choose a reason for the return.');
    if (mb_strlen($details) > 1000) throw new RuntimeException('Please keep the details under 1000 characters.');

    $it = $pdo->prepare('SELECT `id`, `quantity` FROM `order_items` WHERE `order_id` = ?');
    $it->execute([$order_id]);
    $ordered = array_map('intval', $it->fetchAll(PDO::FETCH_KEY_PAIR));
    $items = [];
    foreach ($qtys as $item_id => $q) {
        $item_id = (int)$item_id; $q = (int)$q;
        if ($q <= 0) continue;
        if (!isset($ordered[$item_id]) || $q > $ordered[$item_id]) throw new RuntimeException('Please check the quantities you want to return.');
        $items[] = ['order_item_id' => $item_id, 'qty' => $q];
    }
    if (!$items) throw new RuntimeException('Select at least one saree to return.');

    $number = 'RET-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    $pdo->prepare('INSERT INTO `return_requests` (`return_number`,`order_id`,`customer_id`,`items`,`reason`,`details`) VALUES (?,?,?,?,?,?)')
        ->execute([$number, $order_id, $customer_id, json_encode($items), $reason, $details !== '' ? $details : null]);
    return $number;
}

/**
 * Admin moves a return to its next status. Receiving it back ('delivered')
 * restocks tracked items once. Returns a message for the admin.
 */
function rk_return_set_status(PDO $pdo, int $return_id, string $to, string $note, string $awb): string {
    $pdo->beginTransaction();
    try {
        $s = $pdo->prepare('SELECT * FROM `return_requests` WHERE `id` = ? FOR UPDATE');
        $s->execute([$return_id]);
        $ret = $s->fetch(PDO::FETCH_ASSOC);
        if (!$ret) throw new RuntimeException('Return request not found.');
        if (!in_array($to, RK_RETURN_NEXT[$ret['status']] ?? [], true)) {
            throw new RuntimeException('A ' . RK_RETURN_STATUSES[$ret['status']] . ' return cannot move to ' . (RK_RETURN_STATUSES[$to] ?? $to) . '.');
        }
        if ($to === 'rejected' && $note === '') throw new RuntimeException('Add a note telling the customer why the return was rejected.');

        if ($to === 'delivered' && !$ret['restocked']) {
            // Parcel is back: put tracked pieces into stock
            $upd = $pdo->prepare("UPDATE `products` p JOIN `order_items` oi ON oi.product_id = p.id
                SET p.stock_quantity = p.stock_quantity + ?, p.stock_status = IF(p.stock_status = 'out_of_stock', 'in_stock', p.stock_status)
                WHERE oi.id = ? AND p.track_inventory = 1 AND p.stock_quantity IS NOT NULL");
            foreach (json_decode($ret['items'], true) ?: [] as $line) {
                $upd->execute([(int)$line['qty'], (int)$line['order_item_id']]);
            }
            $pdo->prepare('UPDATE `return_requests` SET `restocked` = 1 WHERE `id` = ?')->execute([$return_id]);
        }
        $pdo->prepare('UPDATE `return_requests` SET `status` = ?, `admin_note` = COALESCE(NULLIF(?, \'\'), `admin_note`), `pickup_awb` = COALESCE(NULLIF(?, \'\'), `pickup_awb`) WHERE `id` = ?')
            ->execute([$to, mb_substr($note, 0, 500), mb_substr($awb, 0, 60), $return_id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    $msgs = [
        'process'      => 'Return approved. Arrange the pickup and add the tracking number.',
        'delivered'    => 'Marked as received back; tracked stock was restored.',
        'acknowledged' => 'Return closed. Refund it from the order\'s Payment & Refunds card if not done yet.',
        'rejected'     => 'Return rejected.',
    ];
    return $msgs[$to];
}

/** Items of a return with titles, prices and the amount they are worth (incl. GST). */
function rk_return_lines(PDO $pdo, array $ret): array {
    $wanted = [];
    foreach (json_decode($ret['items'], true) ?: [] as $line) $wanted[(int)$line['order_item_id']] = (int)$line['qty'];
    if (!$wanted) return [[], 0.0];
    $in = implode(',', array_keys($wanted));
    $rows = $pdo->query("SELECT * FROM `order_items` WHERE `id` IN ($in)")->fetchAll(PDO::FETCH_ASSOC);
    $lines = []; $value = 0.0;
    foreach ($rows as $r) {
        $q = $wanted[(int)$r['id']];
        $gst = $r['gst_percent'] !== null ? (float)$r['gst_percent'] : 5.0;
        $amount = round((float)$r['unit_price'] * $q * (1 + $gst / 100), 2);
        $value += $amount;
        $lines[] = ['title' => $r['product_title'], 'sku' => $r['product_sku'], 'image' => $r['product_image'], 'qty' => $q, 'amount' => $amount];
    }
    return [$lines, round($value, 2)];
}
