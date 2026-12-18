<?php
if (!function_exists('rk_mobile_reply')) { http_response_code(404); exit; }
require_once __DIR__ . '/refund-crypto.php';

function rk_mobile_refund_details(PDO $pdo, int $customerId): array {
    $select = $pdo->prepare('SELECT method, details FROM customer_refund_details WHERE customer_id = ?');
    $select->execute([$customerId]);
    $summary = ['bank' => null, 'upi' => null];
    foreach ($select->fetchAll(PDO::FETCH_KEY_PAIR) as $method => $encrypted) {
        $fields = rk_mobile_decrypt_destination($encrypted, $customerId, $method);
        if ($method === 'bank') {
            $summary['bank'] = ['lastFour' => substr($fields['account'], -4), 'ifsc' => $fields['ifsc']];
        } else {
            [$address, $provider] = explode('@', $fields['upi'], 2);
            $summary['upi'] = ['masked' => (strlen($address) > 2 ? substr($address, 0, 2) : '') . '••••@' . $provider];
        }
    }
    return $summary;
}

if ($method === 'GET') rk_mobile_reply(rk_mobile_refund_details($pdo, $customerId));
if (!verify_customer_csrf_token(rk_mobile_string($input, 'csrf', 128))) {
    rk_mobile_reply(['message' => 'Your session expired. Refresh the page and try again.'], 403);
}

$destination = $input['method'] ?? null;
if (!in_array($destination, ['bank', 'upi'], true)) rk_mobile_reply(['message' => 'Select bank account or UPI.'], 422);

if (($input['remove'] ?? false) === true) {
    $pdo->prepare('DELETE FROM customer_refund_details WHERE customer_id = ? AND method = ?')->execute([$customerId, $destination]);
    rk_mobile_reply(rk_mobile_refund_details($pdo, $customerId));
}

if ($destination === 'bank') {
    $name = trim(is_string($input['name'] ?? null) ? $input['name'] : '');
    $account = trim(is_string($input['account'] ?? null) ? $input['account'] : '');
    $ifsc = strtoupper(trim(is_string($input['ifsc'] ?? null) ? $input['ifsc'] : ''));
    if (mb_strlen($name) < 2 || mb_strlen($name) > 150 || !preg_match('/^[0-9]{6,20}$/D', $account) || !preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/D', $ifsc)) {
        rk_mobile_reply(['message' => 'Check the account holder name, account number and IFSC.'], 422);
    }
    $fields = ['name' => $name, 'account' => $account, 'ifsc' => $ifsc];
} else {
    $upi = trim(is_string($input['upi'] ?? null) ? $input['upi'] : '');
    if (strlen($upi) > 150 || !preg_match('/^[A-Za-z0-9._-]+@[A-Za-z0-9]+$/D', $upi)) {
        rk_mobile_reply(['message' => 'Enter a UPI ID in the format name@bank.'], 422);
    }
    $fields = ['upi' => $upi];
}

$key = rk_mobile_refund_key();
$iv = random_bytes(12);
$encrypted = openssl_encrypt(json_encode($fields, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'aes-256-gcm', $key,
    OPENSSL_RAW_DATA, $iv, $tag, "$customerId:$destination");
if ($encrypted === false) throw new RuntimeException('Unable to protect refund details.');
$value = $iv . $tag . $encrypted;
$pdo->prepare('INSERT INTO customer_refund_details (customer_id, method, details) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE details = ?')
    ->execute([$customerId, $destination, $value, $value]);
rk_mobile_reply(rk_mobile_refund_details($pdo, $customerId));
