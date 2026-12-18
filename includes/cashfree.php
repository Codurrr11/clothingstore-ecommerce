<?php
require_once __DIR__ . "/wallet.php";
/** Cashfree hosted checkout. Secrets and payment verification stay server-side. */

/** A non-2xx answer from Cashfree; the message stays safe to show shoppers. */
class RkCashfreeHttpException extends RuntimeException {
    public $status;
    /** Cashfree's own error message, for admin screens only (never shown to shoppers) */
    public $apiMessage = '';
    public function __construct(int $status, string $body = '') {
        $this->status = $status;
        $decoded = json_decode($body, true);
        if (is_array($decoded) && !empty($decoded['message'])) $this->apiMessage = (string)$decoded['message'];
        parent::__construct('Cashfree is unavailable or the credentials were rejected. Please retry from your payment page.');
    }
}
/**
 * Create the encryption key file on first save, so hosting without a shell
 * (no tools/setup-cashfree.php) still works. Never replaces an existing key:
 * secrets saved under it would become unreadable.
 */
function rk_cf_ensure_key(): void {
    $path = __DIR__ . '/cashfree-key.php';
    if (is_file($path)) return;
    $file = @fopen($path, 'x');
    if (!$file) {
        if (is_file($path)) return; // created by a parallel request
        throw new RuntimeException('Cannot create the payment encryption key. Make the includes folder writable or run tools/setup-cashfree.php.');
    }
    fwrite($file, "<?php\nreturn '" . bin2hex(random_bytes(32)) . "';\n");
    fclose($file);
    @chmod($path, 0600);
}
function rk_cf_key(): string {
    $path = __DIR__ . '/cashfree-key.php';
    if (!is_file($path)) throw new RuntimeException('Payment encryption key is missing. Contact the store administrator.');
    $key = hex2bin(require $path);
    if ($key === false || strlen($key) !== 32) throw new RuntimeException('Payment encryption key is invalid.');
    return $key;
}
function rk_cf_encrypt(string $plain): string {
    $iv = random_bytes(12);
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', rk_cf_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false) throw new RuntimeException('Unable to protect payment credentials.');
    return base64_encode($iv . $tag . $cipher);
}
function rk_cf_decrypt(string $encoded): string {
    if ($encoded === '') return '';
    $raw = base64_decode($encoded, true);
    if ($raw === false || strlen($raw) < 29) throw new RuntimeException('Stored payment credentials are invalid.');
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', rk_cf_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    if ($plain === false) throw new RuntimeException('Unable to read payment credentials.');
    return $plain;
}
function rk_cf_settings(PDO $pdo): array {
    return $pdo->query('SELECT * FROM cashfree_settings WHERE id=1')->fetch(PDO::FETCH_ASSOC);
}
function rk_cf_available(array $settings): bool {
    $mode = $settings['mode'];
    return !empty($settings['enabled']) && !empty($settings[$mode . '_app_id']) && !empty($settings[$mode . '_secret']);
}
function rk_cf_api(array $settings, string $mode, string $method, string $path, ?array $body = null): array {
    if (!in_array($mode, ['sandbox', 'production'], true)) throw new RuntimeException('Invalid payment environment.');
    if (!function_exists('curl_init')) throw new RuntimeException('PHP cURL is required for online payments.');
    $secret = rk_cf_decrypt($settings[$mode . '_secret'] ?? '');
    $app = $settings[$mode . '_app_id'] ?? '';
    if (!$app || !$secret) throw new RuntimeException('Online payments are not configured for this environment.');
    $host = $mode === 'production' ? 'https://api.cashfree.com/pg' : 'https://sandbox.cashfree.com/pg';
    $ch = curl_init($host . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 30, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-api-version: 2026-01-01', 'x-client-id: ' . $app, 'x-client-secret: ' . $secret]]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR));
    $raw = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false) throw new RuntimeException('Cashfree could not be reached. Please retry from your payment page.');
    if ($status < 200 || $status >= 300) throw new RkCashfreeHttpException($status, (string)$raw);
    $result = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($result)) throw new RuntimeException('Invalid response from payment gateway.');
    return $result;
}
/**
 * Check saved credentials by fetching an order that cannot exist: Cashfree
 * answers 404 when the keys are accepted and 401/403 when they are not.
 * Returns [ok, message].
 */
function rk_cf_test_connection(array $settings, string $mode): array {
    try {
        rk_cf_api($settings, $mode, 'GET', '/orders/rk-connection-test-' . bin2hex(random_bytes(6)));
        return [true, 'Connected to Cashfree.'];
    } catch (RkCashfreeHttpException $e) {
        if ($e->status === 404) return [true, 'Connected: Cashfree accepted the ' . ($mode === 'production' ? 'Live' : 'Test') . ' keys.'];
        if ($e->status === 401 || $e->status === 403) return [false, 'Cashfree rejected the ' . ($mode === 'production' ? 'Live' : 'Test') . ' App ID or Secret Key.'];
        return [false, 'Cashfree answered with an unexpected error (HTTP ' . $e->status . '). Try again shortly.'];
    } catch (Throwable $e) {
        return [false, $e->getMessage()];
    }
}
function rk_cf_order(PDO $pdo, int $id): array {
    $q = $pdo->prepare('SELECT o.*, c.mode AS cashfree_mode, c.payment_session_id, c.cart_snapshot FROM orders o JOIN cashfree_orders c ON c.order_id=o.id WHERE o.id=?');
    $q->execute([$id]);
    $order = $q->fetch(PDO::FETCH_ASSOC);
    if (!$order) throw new RuntimeException('Payment order was not found.');
    return $order;
}
function rk_cf_start(PDO $pdo, int $id): array {
    $settings = rk_cf_settings($pdo);
    if (!rk_cf_available($settings)) throw new RuntimeException('Online payments are currently unavailable.');
    if ($settings['mode'] === 'production' && (!defined('RK_SITE_URL') || strpos(RK_SITE_URL, 'https://') !== 0)) throw new RuntimeException('Set the public HTTPS RK_SITE_URL before accepting live payments.');
    $order = rk_cf_order($pdo, $id);
    if ($order['payment_status'] === 'paid') throw new RuntimeException('This order has already been paid.');
    if ($order['status'] === 'cancelled') throw new RuntimeException('This order was cancelled.');
    // The immutable local order number is also the Cashfree idempotency identity.
    // A lost create response is recovered by Get Order, never by a new order ID.
    if (!$order['payment_session_id']) {
        require_once __DIR__ . '/seo.php';
        $meta = ['return_url' => rk_abs_url('payment-return?order_id=' . $id)];
        if (strpos(rk_site_base(), 'https://') === 0) $meta['notify_url'] = rk_abs_url('cashfree-webhook');
        $payload = ['order_id' => $order['order_number'], 'order_amount' => rk_wallet_due($order), 'order_currency' => 'INR', 'customer_details' => ['customer_id' => $order['customer_id'] ? 'customer_' . $order['customer_id'] : 'guest_' . $order['id'], 'customer_name' => $order['customer_name'], 'customer_email' => $order['customer_email'], 'customer_phone' => substr(preg_replace('/\D/', '', $order['customer_phone']), -10)], 'order_meta' => $meta];
        try { $remote = rk_cf_api($settings, $order['cashfree_mode'], 'POST', '/orders', $payload); }
        catch (Throwable $e) { $remote = rk_cf_api($settings, $order['cashfree_mode'], 'GET', '/orders/' . rawurlencode($order['order_number'])); }
        if (!rk_cf_matches($order, $remote) || empty($remote['payment_session_id'])) throw new RuntimeException('Payment order details did not match. Please contact the store.');
        $pdo->prepare('UPDATE cashfree_orders SET payment_session_id=? WHERE order_id=?')->execute([$remote['payment_session_id'], $id]);
        $order['payment_session_id'] = $remote['payment_session_id'];
    }
    return ['payment_session_id' => $order['payment_session_id'], 'mode' => $order['cashfree_mode'], 'order_id' => $id];
}
function rk_cf_matches(array $local, array $remote): bool {
    return ($remote['order_id'] ?? '') === $local['order_number'] && ($remote['order_currency'] ?? '') === 'INR' && (int)round((float)($remote['order_amount'] ?? -1) * 100) === (int)round(rk_wallet_due($local) * 100);
}
function rk_cf_verify(PDO $pdo, int $id, ?callable $fetch = null): bool {
    $settings = $fetch ? [] : rk_cf_settings($pdo);
    $order = rk_cf_order($pdo, $id);
    $remote = $fetch ? $fetch($order) : rk_cf_api($settings, $order['cashfree_mode'], 'GET', '/orders/' . rawurlencode($order['order_number']));
    if (!rk_cf_matches($order, $remote)) throw new RuntimeException('Payment verification did not match the order.');
    if (($remote['order_status'] ?? '') !== 'PAID') return false;
    if($order['status']==='cancelled')throw new RuntimeException('Payment received for a cancelled order. Contact the store for a gateway refund.');
    $pdo->beginTransaction();
    try {
        // Monotonic and idempotent: late failed attempts cannot undo a paid order.
        $q = $pdo->prepare("UPDATE orders SET payment_status='paid', status=CASE WHEN status='pending' THEN 'confirmed' ELSE status END WHERE id=? AND status<>'cancelled' AND payment_status IN ('pending','failed')");
        $q->execute([$id]);
        if ($q->rowCount()) {
            $delete = $pdo->prepare('DELETE FROM customer_cart WHERE id=? AND customer_id=? AND product_id=? AND quantity=? AND (color=? OR (color IS NULL AND ? IS NULL)) AND (blouse=? OR (blouse IS NULL AND ? IS NULL)) AND updated_at=?');
            foreach (json_decode($order['cart_snapshot'], true) ?: [] as $line) $delete->execute([$line['id'], $order['customer_id'], $line['product_id'], $line['quantity'], $line['color'], $line['color'], $line['blouse'], $line['blouse'], $line['updated_at']]);
        }
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    return true;
}
function rk_cf_valid_signature(string $secret, string $timestamp, string $raw, string $signature): bool {
    return $secret !== '' && $timestamp !== '' && $signature !== '' && hash_equals(base64_encode(hash_hmac('sha256', $timestamp . $raw, $secret, true)), $signature);
}
