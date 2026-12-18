<?php
require_once __DIR__ . "/wallet.php";
/**
 * Stock and GST helpers shared by checkout, the cart and the admin.
 *
 * Stock is only deducted for products with track_inventory = 1 and a recorded
 * stock_quantity. Each order line remembers how many pieces it took
 * (order_items.stock_deducted), so cancelling puts back exactly that.
 */

/** Thrown when a tracked product has fewer pieces than the order asks for. */
class RkStockException extends RuntimeException {}

/** Units a product can be sold in. */
const RK_PRODUCT_UNITS = ['Piece', 'Set', 'Pair', 'Meter'];

/** GST slabs offered in the product form. */
const RK_GST_RATES = [0, 5, 12, 18, 28];

/** GST on an amount at a percentage rate, in rupees and paise. */
function rk_gst_amount($amount, $rate) {
    return round((float)$amount * (float)$rate / 100, 2);
}

/** GST rate for a product row; rows from before per-product GST charge 5%. */
function rk_product_gst_rate(array $row) {
    return isset($row['gst_percent']) && $row['gst_percent'] !== null ? (float)$row['gst_percent'] : 5.0;
}

/** True when the product cannot ship now but customers may still order it. */
function rk_is_preorder_product(array $row, $qty = 1) {
    if (empty($row['allow_preorder'])) return false;
    if (($row['stock_status'] ?? '') === 'out_of_stock') return true;
    return !empty($row['track_inventory']) && $row['stock_quantity'] !== null && (int)$row['stock_quantity'] < (int)$qty;
}

/**
 * Take the order's pieces out of stock. Call inside the order transaction.
 * Throws RkStockException when a tracked product without pre-order is short.
 * Returns true when any line went through as a pre-order.
 */
function rk_stock_deduct_order(PDO $pdo, $order_id) {
    $items = $pdo->prepare("
        SELECT oi.id, oi.product_id, oi.product_title, oi.quantity
        FROM `order_items` oi
        WHERE oi.order_id = :oid AND oi.stock_deducted = 0 AND oi.product_id IS NOT NULL
    ");
    $items->execute([':oid' => (int)$order_id]);
    $lock = $pdo->prepare("SELECT `stock_quantity`, `stock_status`, `track_inventory`, `allow_preorder` FROM `products` WHERE `id` = :pid FOR UPDATE");
    $upd_prod = $pdo->prepare("
        UPDATE `products`
        SET `stock_quantity` = :qty,
            `stock_status` = IF(:qty2 = 0 AND `stock_status` = 'in_stock', 'out_of_stock', `stock_status`)
        WHERE `id` = :pid
    ");
    $upd_item = $pdo->prepare("UPDATE `order_items` SET `stock_deducted` = :n WHERE `id` = :id");

    $preorder = false;
    foreach ($items->fetchAll(PDO::FETCH_ASSOC) as $it) {
        $lock->execute([':pid' => (int)$it['product_id']]);
        $p = $lock->fetch(PDO::FETCH_ASSOC);
        if (!$p) continue;
        $want = (int)$it['quantity'];
        if (rk_is_preorder_product($p, $want)) $preorder = true;
        if (empty($p['track_inventory']) || $p['stock_quantity'] === null) continue;

        $have = (int)$p['stock_quantity'];
        if ($have < $want && empty($p['allow_preorder'])) {
            throw new RkStockException($have > 0
                ? 'Sorry, only ' . $have . ' piece' . ($have === 1 ? '' : 's') . ' of "' . $it['product_title'] . '" ' . ($have === 1 ? 'is' : 'are') . ' left. Please reduce the quantity in your bag.'
                : 'Sorry, "' . $it['product_title'] . '" is now out of stock. Please remove it from your bag to continue.');
        }
        $take = min($have, $want);
        if ($take > 0) {
            $upd_prod->execute([':qty' => $have - $take, ':qty2' => $have - $take, ':pid' => (int)$it['product_id']]);
            $upd_item->execute([':n' => $take, ':id' => (int)$it['id']]);
        }
    }
    return $preorder;
}

/** Put a cancelled order's pieces back into stock. Safe to call twice. */
function rk_stock_restore_order(PDO $pdo, $order_id) {
    $items = $pdo->prepare("SELECT `id`, `product_id`, `stock_deducted` FROM `order_items` WHERE `order_id` = :oid AND `stock_deducted` > 0");
    $items->execute([':oid' => (int)$order_id]);
    $upd_prod = $pdo->prepare("
        UPDATE `products`
        SET `stock_quantity` = COALESCE(`stock_quantity`, 0) + :n,
            `stock_status` = IF(`stock_status` = 'out_of_stock', 'in_stock', `stock_status`)
        WHERE `id` = :pid
    ");
    $upd_item = $pdo->prepare("UPDATE `order_items` SET `stock_deducted` = 0 WHERE `id` = :id");
    foreach ($items->fetchAll(PDO::FETCH_ASSOC) as $it) {
        $upd_prod->execute([':n' => (int)$it['stock_deducted'], ':pid' => (int)$it['product_id']]);
        $upd_item->execute([':id' => (int)$it['id']]);
    }
}

/**
 * Change an order's status, moving stock with it: cancelling puts the pieces
 * back, reopening a cancelled order takes them out again. Returns the old
 * status. Throws RkStockException when reopening finds too little stock.
 */
function rk_set_order_status(PDO $pdo, $order_id, $new_status) {
    $own_tx = !$pdo->inTransaction();
    if ($own_tx) $pdo->beginTransaction();
    try {
        $cur = $pdo->prepare("SELECT `status` FROM `orders` WHERE `id` = :id FOR UPDATE");
        $cur->execute([':id' => (int)$order_id]);
        $old_status = (string)$cur->fetchColumn();
        // Cancelled and RTO (courier returned it) both close the order
        $closed = ['cancelled', 'rto'];
        $was_closed = in_array($old_status, $closed, true);
        $now_closed = in_array($new_status, $closed, true);
        if ($now_closed && !$was_closed) {
            rk_wallet_refund_order($pdo, (int)$order_id);
            rk_stock_restore_order($pdo, $order_id);
        } elseif ($was_closed && !$now_closed) {
            $w=$pdo->prepare('SELECT wallet_refunded_paise FROM orders WHERE id=?');$w->execute([$order_id]);
            if((int)$w->fetchColumn()>0)throw new RkStockException('A wallet-refunded order cannot be reopened. Create a new order.');
            rk_stock_deduct_order($pdo, $order_id);
        }
        $pdo->prepare("UPDATE `orders` SET `status` = :st, `updated_at` = NOW() WHERE `id` = :id")
            ->execute([':st' => $new_status, ':id' => (int)$order_id]);
        if ($new_status === 'delivered') {
            // First delivery starts the return window
            $pdo->prepare("UPDATE `orders` SET `delivered_at` = NOW() WHERE `id` = ? AND `delivered_at` IS NULL")->execute([(int)$order_id]);
        }
        if ($own_tx) $pdo->commit();
        return $old_status;
    } catch (Throwable $e) {
        if ($own_tx && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
