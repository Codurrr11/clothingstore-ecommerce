<?php
if (!function_exists('rk_mobile_reply')) { http_response_code(404); exit; }

$csrf = $input['csrf_token'] ?? null;
$token = $input['id_token'] ?? null;
$mode = $input['mode'] ?? null;
if (!is_string($csrf) || !verify_customer_csrf_token($csrf)) {
    rk_mobile_reply(['message' => 'Your sign-in session expired. Please retry.'], 403);
}
if (!in_array($mode, ['guest', 'phone', 'register', 'link'], true)
    || !is_string($token) || strlen($token) > 8192
    || !preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/D', $token)) {
    rk_mobile_reply(['message' => 'Firebase sign-in could not be verified.'], 401);
}
$firebase = require $root . '/includes/firebase-config.php';
if (empty($firebase['apiKey']) || empty($firebase['projectId'])) {
    rk_mobile_reply(['message' => 'Firebase sign-in is unavailable.'], 503);
}

// Firebase validates the signature and project before token claims are used.
$url = 'https://identitytoolkit.googleapis.com/v1/accounts:lookup?key=' . rawurlencode($firebase['apiKey']);
$request = json_encode(['idToken' => $token], JSON_THROW_ON_ERROR);
if (function_exists('curl_init')) {
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POSTFIELDS => $request,
    ]);
    $response = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
} else {
    $context = stream_context_create(['http' => [
        'method' => 'POST', 'header' => "Content-Type: application/json\r\n", 'content' => $request,
        'timeout' => 12, 'ignore_errors' => true, 'follow_location' => 0,
    ]]);
    $response = @file_get_contents($url, false, $context);
    $status = preg_match('~^HTTP/\S+ (\d{3})\b~', $http_response_header[0] ?? '', $match) ? (int)$match[1] : 0;
}
if ($response === false || !$status || $status >= 500) {
    rk_mobile_reply(['message' => 'Could not reach Firebase. Please try again.'], 502);
}
$verified = json_decode($response, true)['users'][0] ?? null;
$claims = json_decode(base64_decode(strtr(explode('.', $token)[1], '-_', '+/'), true) ?: '', true);
$provider = $mode === 'guest' ? 'anonymous' : 'phone';
$uid = $verified['localId'] ?? '';
if ($status !== 200 || !is_string($uid) || $uid === '' || !empty($verified['disabled'])
    || ($claims['sub'] ?? null) !== $uid || ($claims['aud'] ?? null) !== $firebase['projectId']
    || ($claims['iss'] ?? null) !== 'https://securetoken.google.com/' . $firebase['projectId']
    || ($claims['firebase']['sign_in_provider'] ?? null) !== $provider
    || (int)($claims['exp'] ?? 0) <= time() || (int)($claims['auth_time'] ?? 0) < time() - 900
    || (int)($verified['validSince'] ?? 0) > (int)$claims['auth_time']) {
    rk_mobile_reply(['message' => 'Firebase sign-in could not be verified. Start again.'], 401);
}

if ($mode === 'guest') {
    if (!$customer) {
        session_regenerate_id(true);
        $_SESSION['firebase_guest'] = $uid;
    }
    rk_mobile_reply(['success' => true]);
}

$phone = $verified['phoneNumber'] ?? '';
if (!is_string($phone) || !preg_match('/^\+91[6-9][0-9]{9}$/D', $phone) || ($claims['phone_number'] ?? null) !== $phone) {
    rk_mobile_reply(['message' => 'Use a verified Indian mobile number.'], 422);
}
if ($mode === 'link' && !$customer) rk_mobile_reply(['message' => 'Sign in to your existing account before linking a number.'], 401);

// Existing customer contact numbers were not necessarily verified at registration.
// Only a previously linked identity or an authenticated linking request can open that account.
$pdo->exec('CREATE TABLE IF NOT EXISTS mobile_firebase_phones (
    firebase_uid VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    phone CHAR(13) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    customer_id INT UNSIGNED NOT NULL UNIQUE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB');

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('SELECT c.*, p.phone AS verified_phone FROM mobile_firebase_phones p JOIN customers c ON c.id = p.customer_id WHERE p.firebase_uid = ? FOR UPDATE');
    $stmt->execute([$uid]);
    $linked = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($linked && ($linked['verified_phone'] !== $phone || ($mode === 'link' && (int)$linked['id'] !== (int)$customer['id']))) {
        $pdo->rollBack();
        rk_mobile_reply(['message' => 'This mobile number is already linked to a different account.'], 409);
    }
    if (!$linked) {
        $contact = rk_find_customer_by_phone($pdo, $phone);
        if ($mode === 'link') {
            if ($contact && (int)$contact['id'] !== (int)$customer['id']) {
                $pdo->rollBack();
                rk_mobile_reply(['message' => 'This mobile number is already used by another account.'], 409);
            }
            $linked = $customer;
        } elseif ($contact || $mode !== 'register') {
            $pdo->rollBack();
            rk_mobile_reply(['message' => $contact
                ? 'Sign in with your existing method, then link mobile OTP in Personal Information.'
                : 'No account is linked to this number. Choose Create an account to register.'], $contact ? 409 : 404);
        } else {
            $name = rk_mobile_string($input, 'name', 150);
            if (mb_strlen($name) < 2 || ($input['accepted_terms'] ?? false) !== true) {
                $pdo->rollBack();
                rk_mobile_reply(['message' => 'Enter your name and accept the store terms.'], 422);
            }
            $email = 'mobile-' . hash('sha256', $uid) . '@otp.invalid';
            $stmt = $pdo->prepare("INSERT INTO customers (full_name,email,phone,password,points,status) VALUES (?,?,?,?,250,'active')");
            $stmt->execute([$name, $email, $phone, password_hash(bin2hex(random_bytes(32)), PASSWORD_BCRYPT)]);
            $linked = ['id' => (int)$pdo->lastInsertId(), 'full_name' => $name, 'email' => $email, 'phone' => $phone, 'status' => 'active'];
        }
        $stmt = $pdo->prepare('INSERT INTO mobile_firebase_phones (firebase_uid,phone,customer_id) VALUES (?,?,?)');
        $stmt->execute([$uid, $phone, $linked['id']]);
    }
    if ($linked['status'] !== 'active') {
        $pdo->rollBack();
        rk_mobile_reply(['message' => 'This account is unavailable. Please contact support.'], 403);
    }
    $pdo->commit();
} catch (PDOException $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($error->getCode() === '23000') rk_mobile_reply(['message' => 'This mobile number or account is already linked. Please sign in again.'], 409);
    throw $error;
}

unset($_SESSION['firebase_guest']);
customer_login_session($linked, true);
rk_mobile_reply(['success' => true]);
