<?php
require_once dirname(__DIR__, 2) . '/includes/cashfree.php';

function rk_mobile_refund_key(): string {
    return hash_hkdf('sha256', rk_cf_key(), 32, 'rk-customer-refund-details-v1');
}

function rk_mobile_decrypt_destination(string $encrypted, int $customerId, string $method): array {
    $plain = strlen($encrypted) > 28 ? openssl_decrypt(substr($encrypted, 28), 'aes-256-gcm', rk_mobile_refund_key(),
        OPENSSL_RAW_DATA, substr($encrypted, 0, 12), substr($encrypted, 12, 16), "$customerId:$method") : false;
    if ($plain === false) throw new RuntimeException('Unable to read saved refund details.');
    return json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
}
