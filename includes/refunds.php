<?php
/**
 * Order refunds.
 *
 * An order can be paid in two parts: the wallet portion (orders.wallet_paid_paise)
 * and the rest ("other payment": Cashfree online, or cash on delivery). The
 * wallet portion always goes back to the wallet (rk_wallet_refund_order). The
 * other portion is refunded with rk_refund_create(), either to the original
 * payment method through the Cashfree Refund API, or instantly to the
 * customer's wallet. Every refund is a row in order_refunds; Cashfree refunds
 * start PENDING and are settled by the refund webhook or "Check status".
 */
require_once __DIR__ . '/wallet.php';
require_once __DIR__ . '/cashfree.php';
require_once __DIR__ . '/inventory.php';

/** Cashfree refund states that still count against the refundable amount. */
const RK_REFUND_LIVE_STATES = ['PENDING', 'ONHOLD', 'SUCCESS'];

/**
 * Money on an order and where it can go back to (all in paise):
 *   wallet_paid / wallet_returned   wallet portion
 *   other_paid                      online/COD portion actually received
 *   other_method                    'cashfree', 'cod' or '' (nothing received)
 *   other_refunded                  refunds of that portion that are live (pending or done)
 *   other_refundable                what may still be refunded
 */
function rk_refund_summary(PDO $pdo, array $order): array {
    $total = (int)round((float)$order['total_amount'] * 100);
    $wallet_paid = (int)($order['wallet_paid_paise'] ?? 0);
    $other_due = max(0, $total - $wallet_paid);

    $cf = $pdo->prepare('SELECT mode FROM cashfree_orders WHERE order_id=?');
    $cf->execute([(int)$order['id']]);
    $cf_mode = $cf->fetchColumn();

    // The other portion counts as received once the order is paid (or was, before a refund)
    $received = in_array($order['payment_status'], ['paid', 'refunded'], true);
    $other_paid = $received ? $other_due : 0;
    $other_method = $other_paid > 0 ? ($cf_mode ? 'cashfree' : 'cod') : '';

    $in = "'" . implode("','", RK_REFUND_LIVE_STATES) . "'";
    $s = $pdo->prepare("SELECT COALESCE(SUM(amount_paise),0) FROM order_refunds WHERE order_id=? AND status IN ($in)");
    $s->execute([(int)$order['id']]);
    $other_refunded = (int)$s->fetchColumn();

    return [
        'wallet_paid'      => $wallet_paid,
        'wallet_returned'  => (int)($order['wallet_refunded_paise'] ?? 0),
        'other_paid'       => $other_paid,
        'other_method'     => $other_method,
        'cashfree_mode'    => $cf_mode ?: null,
        'other_refunded'   => $other_refunded,
        'other_refundable' => max(0, $other_paid - $other_refunded),
    ];
}

function rk_refund_rows(PDO $pdo, int $order_id): array {
    $s = $pdo->prepare('SELECT r.*, a.name AS admin_name FROM order_refunds r LEFT JOIN admin_users a ON a.id=r.admin_id WHERE r.order_id=? ORDER BY r.id DESC');
    $s->execute([$order_id]);
    return $s->fetchAll(PDO::FETCH_ASSOC);
}

/** Mark the order refunded once every rupee received has gone back successfully. */
function rk_refund_finalise(PDO $pdo, int $order_id): void {
    $o = $pdo->prepare('SELECT * FROM orders WHERE id=?');
    $o->execute([$order_id]);
    $order = $o->fetch(PDO::FETCH_ASSOC);
    if (!$order || $order['payment_status'] !== 'paid') return;
    $sum = rk_refund_summary($pdo, $order);
    $done = $pdo->prepare("SELECT COALESCE(SUM(amount_paise),0) FROM order_refunds WHERE order_id=? AND status='SUCCESS'");
    $done->execute([$order_id]);
    if ($sum['wallet_returned'] >= $sum['wallet_paid'] && (int)$done->fetchColumn() >= $sum['other_paid']) {
        $pdo->prepare("UPDATE orders SET payment_status='refunded', updated_at=NOW() WHERE id=?")->execute([$order_id]);
    }
}

/**
 * Refund the online/COD portion of an order.
 *   $method  'original' -> Cashfree Refund API to the payment method used
 *            'wallet'   -> instantly to the customer's wallet
 * Optionally cancels the order first (which also returns the wallet portion
 * and restocks). Returns a message for the admin; throws RuntimeException.
 */
function rk_refund_create(PDO $pdo, int $order_id, string $method, int $amount, string $note, ?int $admin_id, bool $cancel): string {
    if (!in_array($method, ['original', 'wallet'], true)) throw new RuntimeException('Choose where the refund should go.');
    if ($note === '' || strlen($note) > 255) throw new RuntimeException('Enter a reason for the refund (up to 255 characters).');

    $pdo->beginTransaction();
    try {
        $o = $pdo->prepare('SELECT * FROM orders WHERE id=? FOR UPDATE');
        $o->execute([$order_id]);
        $order = $o->fetch(PDO::FETCH_ASSOC);
        if (!$order) throw new RuntimeException('Order not found.');
        if ($method === 'wallet' && empty($order['customer_id'])) throw new RuntimeException('This is a guest order, so there is no wallet to refund to.');
        if ($cancel && $order['status'] !== 'cancelled') {
            rk_set_order_status($pdo, $order_id, 'cancelled'); // returns the wallet portion and restocks
            $order['status'] = 'cancelled';
        }
        $sum = rk_refund_summary($pdo, $order);
        if ($amount <= 0) {
            $pdo->commit();
            return $cancel ? 'Order cancelled.' . ($sum['wallet_paid'] ? ' The wallet portion is back in the customer\'s wallet.' : '') : 'Nothing to refund.';
        }
        if ($amount > $sum['other_refundable']) throw new RuntimeException('Refund amount is more than the refundable Rs ' . rk_wallet_money($sum['other_refundable']) . '.');
        if ($method === 'original' && $sum['other_method'] !== 'cashfree') throw new RuntimeException('This payment was not made through Cashfree. Refund it to the wallet instead.');
        if ($method === 'original') {
            // Keys for the environment the payment was taken in must still be saved
            $cfs = rk_cf_settings($pdo);
            if (empty($cfs[$sum['cashfree_mode'] . '_app_id']) || empty($cfs[$sum['cashfree_mode'] . '_secret'])) {
                throw new RuntimeException('Cashfree ' . ($sum['cashfree_mode'] === 'production' ? 'Live' : 'Test') . ' keys are missing in Payment Gateway settings. Add them, or refund to the wallet instead.');
            }
        }

        $n = $pdo->prepare('SELECT COUNT(*) FROM order_refunds WHERE order_id=?');
        $n->execute([$order_id]);
        $refund_id = 'RF' . $order_id . 'T' . time() . 'N' . ((int)$n->fetchColumn() + 1);

        if ($method === 'wallet') {
            rk_wallet_move($pdo, (int)$order['customer_id'], $amount, 'order_refund', 'gwrefund:' . $refund_id,
                'Refund for ' . $order['order_number'] . ': ' . $note, $order_id, $admin_id);
            $pdo->prepare("INSERT INTO order_refunds (order_id,method,amount_paise,refund_id,status,status_message,note,admin_id) VALUES (?,?,?,?,'SUCCESS','Credited to wallet',?,?)")
                ->execute([$order_id, 'wallet', $amount, $refund_id, $note, $admin_id]);
            rk_refund_finalise($pdo, $order_id);
            $pdo->commit();
            return ($cancel ? 'Order cancelled. ' : '') . 'Rs ' . rk_wallet_money($amount) . ' refunded to the customer\'s wallet.';
        }

        // Cashfree: record the request first so a lost response is never refunded twice
        $pdo->prepare("INSERT INTO order_refunds (order_id,method,amount_paise,refund_id,status,status_message,note,admin_id) VALUES (?,?,?,?,'PENDING','Sending to Cashfree',?,?)")
            ->execute([$order_id, 'cashfree', $amount, $refund_id, $note, $admin_id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    // Outside the transaction: the API call can be slow and must not hold row locks
    $settings = rk_cf_settings($pdo);
    try {
        $remote = rk_cf_api($settings, $sum['cashfree_mode'], 'POST', '/orders/' . rawurlencode($order['order_number']) . '/refunds', [
            'refund_amount' => round($amount / 100, 2),
            'refund_id'     => $refund_id,
            'refund_note'   => mb_substr($note, 0, 100),
            'refund_speed'  => 'STANDARD',
        ]);
        rk_refund_apply($pdo, $refund_id, $remote);
        return ($cancel ? 'Order cancelled. ' : '') . 'Refund of Rs ' . rk_wallet_money($amount) . ' sent to Cashfree; it goes back to the original payment method, usually in 5–7 working days.';
    } catch (RkCashfreeHttpException $e) {
        // Rejected outright: free the amount so the admin can retry or refund to wallet
        $msg = $e->apiMessage !== '' ? $e->apiMessage : 'Cashfree rejected the refund (HTTP ' . $e->status . ').';
        $pdo->prepare("UPDATE order_refunds SET status='FAILED', status_message=? WHERE refund_id=?")->execute([mb_substr($msg, 0, 255), $refund_id]);
        throw new RuntimeException(($cancel ? 'Order cancelled, but the refund failed: ' : 'Refund failed: ') . $msg);
    } catch (Throwable $e) {
        // No answer (timeout): Cashfree may still have it. Stays PENDING; "Check status" settles it.
        $pdo->prepare("UPDATE order_refunds SET status_message=? WHERE refund_id=?")->execute(['No response from Cashfree yet — use Check status', $refund_id]);
        throw new RuntimeException('Cashfree did not respond. The refund is saved as pending; use "Check status" in a minute.');
    }
}

/** Store Cashfree's view of a refund (create/get response or webhook data.refund). */
function rk_refund_apply(PDO $pdo, string $refund_id, array $remote): void {
    $status = strtoupper((string)($remote['refund_status'] ?? 'PENDING'));
    if (!in_array($status, ['PENDING', 'ONHOLD', 'SUCCESS', 'CANCELLED'], true)) $status = 'PENDING';
    $pdo->prepare('UPDATE order_refunds SET status=?, cf_refund_id=COALESCE(?, cf_refund_id), status_message=? WHERE refund_id=? AND status NOT IN (\'SUCCESS\')')
        ->execute([$status, isset($remote['cf_refund_id']) ? (string)$remote['cf_refund_id'] : null,
                   mb_substr((string)($remote['status_description'] ?? ($status === 'SUCCESS' ? 'Refund completed' : 'Processing at Cashfree')), 0, 255), $refund_id]);
    $o = $pdo->prepare('SELECT order_id FROM order_refunds WHERE refund_id=?');
    $o->execute([$refund_id]);
    if ($oid = (int)$o->fetchColumn()) rk_refund_finalise($pdo, $oid);
}

/** Ask Cashfree for the latest status of one refund. */
function rk_refund_sync(PDO $pdo, string $refund_id): string {
    $r = $pdo->prepare("SELECT r.*, o.order_number, c.mode FROM order_refunds r JOIN orders o ON o.id=r.order_id JOIN cashfree_orders c ON c.order_id=r.order_id WHERE r.refund_id=? AND r.method='cashfree'");
    $r->execute([$refund_id]);
    $row = $r->fetch(PDO::FETCH_ASSOC);
    if (!$row) throw new RuntimeException('Refund not found.');
    try {
        $remote = rk_cf_api(rk_cf_settings($pdo), $row['mode'], 'GET', '/orders/' . rawurlencode($row['order_number']) . '/refunds/' . rawurlencode($refund_id));
    } catch (RkCashfreeHttpException $e) {
        if ($e->status === 404) {
            // Cashfree never received it: release the amount so it can be retried
            $pdo->prepare("UPDATE order_refunds SET status='FAILED', status_message='Not received by Cashfree' WHERE refund_id=? AND status IN ('PENDING','ONHOLD')")->execute([$refund_id]);
            return 'Cashfree has no record of this refund; it is marked failed so you can refund again.';
        }
        throw new RuntimeException($e->apiMessage !== '' ? $e->apiMessage : 'Could not reach Cashfree (HTTP ' . $e->status . ').');
    }
    rk_refund_apply($pdo, $refund_id, $remote);
    return 'Refund status: ' . strtoupper((string)($remote['refund_status'] ?? 'PENDING')) . '.';
}
