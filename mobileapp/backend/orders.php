<?php
if (!function_exists('rk_mobile_reply')) { http_response_code(404); exit; }
require_once dirname(__DIR__, 2) . '/includes/order-status.php';

function rk_mobile_orders(PDO $pdo, int $customerId, ?string $orderNumber = null): array {
    $params = $orderNumber === null ? [$customerId] : [$customerId, $orderNumber];
    $filter = $orderNumber === null ? '' : ' AND o.order_number = ?';
    $stmt = $pdo->prepare('SELECT o.* FROM orders o WHERE o.customer_id = ?' . $filter . ' ORDER BY o.created_at DESC, o.id DESC');
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt = $pdo->prepare('SELECT i.*, p.slug, p.fabric FROM order_items i JOIN orders o ON o.id = i.order_id LEFT JOIN products p ON p.id = i.product_id WHERE o.customer_id = ?' . $filter . ' ORDER BY i.id');
    $stmt->execute($params);
    $items = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
        $items[$item['order_id']][] = [
            'id' => (string)$item['id'], 'productId' => (string)$item['product_id'], 'slug' => $item['slug'] ?? '',
            'title' => $item['product_title'], 'fabric' => $item['fabric'] ?? '',
            'image' => ['src' => rk_mobile_image_path($item['product_image'])],
            'price' => (float)$item['unit_price'], 'quantity' => (int)$item['quantity'],
        ];
    }
    $stages = ['processing' => 'processing', 'ready_to_ship' => 'processing', 'shipped' => 'shipped', 'delivered' => 'delivered'];
    return array_map(static function ($order) use ($items, $stages) {
        $placedAt = date(DATE_ATOM, strtotime($order['created_at']));
        return [
            'id' => $order['order_number'], 'items' => $items[$order['id']] ?? [],
            'total' => (float)$order['total_amount'], 'placedAt' => $placedAt,
            'walletPaidInPaise' => (int)$order['wallet_paid_paise'],
            'codDueInPaise' => strcasecmp((string)$order['payment_method'], 'Cash on Delivery') === 0 && $order['payment_status'] === 'pending' && !in_array($order['status'], RK_ORDER_CLOSED, true)
                ? max(0, (int)round((float)$order['total_amount'] * 100) - (int)$order['wallet_paid_paise']) : 0,
            'subtotal' => (float)$order['subtotal'], 'tax' => (float)$order['tax_amount'], 'delivery' => (float)$order['shipping_charge'],
            'updatedAt' => date(DATE_ATOM, strtotime($order['updated_at'] ?? $order['created_at'])),
            'status' => $stages[$order['status']] ?? 'confirmed',
            'statusLabel' => rk_order_status_label($order['status']),
            'closed' => in_array($order['status'], RK_ORDER_CLOSED, true),
            'coupon' => $order['coupon_code'] ? ['code' => $order['coupon_code'], 'discount' => (float)$order['discount_amount']] : null,
            'address' => [
                'fullName' => $order['customer_name'], 'phone' => $order['customer_phone'],
                'line1' => $order['shipping_street'], 'city' => $order['shipping_city'],
                'state' => $order['shipping_state'], 'pincode' => $order['shipping_pincode'],
            ],
        ];
    }, $orders);
}
