<?php
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function rk_firebase_json($ok, $message, $extra = [], $status = null) {
    http_response_code($status ?? ($ok ? 200 : 400));
    echo json_encode(array_merge(['success' => $ok, 'message' => $message], $extra));
    exit;
}

set_exception_handler(static function (Throwable $error): void {
    error_log(sprintf('Google sign-in failed (%s in %s line %d)', get_class($error), basename($error->getFile()), $error->getLine()));
    rk_firebase_json(false, 'Google sign-in could not be completed. Please try again.', [], 500);
});
require_once __DIR__ . '/includes/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    rk_firebase_json(false, 'Invalid request.');
}

$payload = json_decode((string)file_get_contents('php://input'), true);
$csrf = (string)($payload['csrf_token'] ?? '');
$id_token = trim((string)($payload['id_token'] ?? ''));
$redirect = rk_safe_redirect($payload['redirect'] ?? 'profile', 'profile');
if (!verify_customer_csrf_token($csrf) || $id_token === '') {
    rk_firebase_json(false, 'Your sign-in session expired. Refresh and try again.');
}

$firebase = require __DIR__ . '/includes/firebase-config.php';
if (!$firebase) {
    rk_firebase_json(false, 'Google sign-in is not set up yet. Please sign in with your email.');
}
$verify_url = 'https://identitytoolkit.googleapis.com/v1/accounts:lookup?key=' . rawurlencode($firebase['apiKey']);
$body = json_encode(['idToken' => $id_token], JSON_THROW_ON_ERROR);
if (function_exists('curl_init')) {
    $ch = curl_init($verify_url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => $body,
    ]);
    $raw = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
} else {
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\n",
        'content' => $body,
        'timeout' => 15,
        'ignore_errors' => true,
        'follow_location' => 0,
    ]]);
    $raw = @file_get_contents($verify_url, false, $context);
    $headers = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : ($http_response_header ?? []);
    $status = preg_match('~^HTTP/\S+ (\d{3})\b~', $headers[0] ?? '', $match) ? (int)$match[1] : 0;
}
if ($raw === false || !$status || $status >= 500) {
    rk_firebase_json(false, 'Could not reach Firebase to verify your sign-in. Please try again.', [], 502);
}
$verified = json_decode((string)$raw, true);
$firebase_user = $verified['users'][0] ?? null;
if ($status !== 200 || !$firebase_user || empty($firebase_user['email']) || empty($firebase_user['emailVerified'])) {
    rk_firebase_json(false, 'Firebase could not verify your Google account.');
}

$provider = $firebase_user['providerUserInfo'][0] ?? [];
$email = strtolower(trim((string)$firebase_user['email']));
$name = trim((string)($firebase_user['displayName'] ?? $provider['displayName'] ?? 'Google Customer'));
$avatar = trim((string)($firebase_user['photoUrl'] ?? $provider['photoUrl'] ?? ''));
$pdo = get_db_connection();
if (!$pdo) {
    rk_firebase_json(false, 'Unable to connect to customer service.');
}

$stmt = $pdo->prepare('SELECT * FROM `customers` WHERE `email` = :email LIMIT 1');
$stmt->execute([':email' => $email]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);
if ($customer) {
    if (($customer['status'] ?? '') !== 'active') {
        rk_firebase_json(false, 'This customer account is not active. Please contact support.');
    }
    if ($avatar !== '' && empty($customer['avatar'])) {
        $up = $pdo->prepare('UPDATE `customers` SET `avatar` = :avatar WHERE `id` = :id');
        $up->execute([':avatar' => $avatar, ':id' => $customer['id']]);
        $customer['avatar'] = $avatar;
    }
} else {
    $insert = $pdo->prepare("INSERT INTO `customers` (`full_name`,`email`,`phone`,`password`,`membership`,`points`,`avatar`,`status`) VALUES (:name,:email,'',:password,'ROYAL HERITAGE MEMBER',250,:avatar,'active')");
    $insert->execute([
        ':name' => $name !== '' ? $name : strstr($email, '@', true),
        ':email' => $email,
        ':password' => password_hash(bin2hex(random_bytes(32)), PASSWORD_BCRYPT),
        ':avatar' => $avatar !== '' ? $avatar : null,
    ]);
    $stmt = $pdo->prepare('SELECT * FROM `customers` WHERE `id` = :id LIMIT 1');
    $stmt->execute([':id' => (int)$pdo->lastInsertId()]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    // First Google sign-in creates the account: send the same welcome email
    if ($customer) {
        require_once __DIR__ . '/includes/mailer.php';
        rk_email_welcome($customer);
    }
}

customer_login_session($customer, true);
rk_firebase_json(true, 'Signed in successfully.', ['redirect' => $redirect]);
