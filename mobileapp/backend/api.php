<?php
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');

function rk_mobile_reply($body, int $status = 200): void {
    http_response_code($status);
    echo json_encode($body, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    exit;
}

set_exception_handler(static function (Throwable $error): void {
    error_log('Mobile API: ' . get_class($error) . ' at ' . basename($error->getFile()) . ':' . $error->getLine() . ' ' . $error->getMessage());
    rk_mobile_reply(['message' => 'The store could not complete the request. Please try again.'], 500);
});

$root = dirname(__DIR__, 2);
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (in_array($action, ['catalog', 'content'], true) && $method === 'GET') {
    require __DIR__ . '/catalog.php';
}
if ($action === 'reviews' && $method === 'GET') {
    require __DIR__ . '/reviews.php';
}

$readActions = ['session', 'orders', 'notifications', 'addresses', 'checkout-addresses', 'wallet', 'gallery', 'try-on-image', 'review-eligibility', 'refund-details'];
$writeActions = ['login', 'signup', 'google', 'firebase-session', 'logout', 'profile', 'profile-photo', 'refund-details', 'wallet', 'address', 'quote', 'checkout', 'try-on', 'review'];
$readActions[] = 'whatsapp-wishlist';
$writeActions[] = 'whatsapp-wishlist';
if (!(($method === 'GET' && in_array($action, $readActions, true)) || ($method === 'POST' && in_array($action, $writeActions, true)))) {
    rk_mobile_reply(['message' => 'Unknown endpoint.'], 404);
}
if ($method === 'POST' && ($_SERVER['HTTP_X_RK_MOBILE'] ?? '') !== '1') {
    rk_mobile_reply(['message' => 'Invalid app request.'], 403);
}

session_name('rk_mobile_session');
ini_set('session.use_strict_mode', '1');
require_once $root . '/includes/auth.php';
$pdo = get_db_connection();
if (!$pdo) rk_mobile_reply(['message' => 'The store database is unavailable.'], 503);
$customer = get_logged_customer();
if ($customer && $customer['status'] !== 'active') {
    customer_logout();
    $customer = null;
}

$existingHandlers = ['google' => 'firebase-auth.php', 'try-on' => 'saree-try-on.php', 'try-on-image' => 'try-on-image.php'];
if (isset($existingHandlers[$action])) {
    require $root . '/' . $existingHandlers[$action];
    exit;
}

if ($action === 'profile-photo') {
    if (!$customer) rk_mobile_reply(['message' => 'Sign in to your Clothing Store account first.'], 401);
    require __DIR__ . '/profile-photo.php';
}

$input = $method === 'POST' ? json_decode((string)file_get_contents('php://input'), true) : [];
if (!is_array($input)) rk_mobile_reply(['message' => 'Invalid request data.'], 400);

function rk_mobile_string(array $input, string $field, int $limit): string {
    return is_string($input[$field] ?? null) ? mb_substr(trim($input[$field]), 0, $limit) : '';
}

if ($action === 'review-eligibility' || $action === 'review') {
    $productId = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$productId) rk_mobile_reply(['message' => 'Invalid product identifier.'], 400);

    $_REQUEST['action'] = $action === 'review' ? 'submit_review' : 'check_eligibility';
    $_REQUEST['product_id'] = $productId;
    if ($action === 'review') {
        $rating = filter_var($input['rating'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        if (!$rating) rk_mobile_reply(['message' => 'Choose a rating from 1 to 5 stars.'], 422);
        $_POST = [
            'product_id' => $productId,
            'rating' => $rating,
            'review_text' => is_string($input['text'] ?? null) ? $input['text'] : '',
            'csrf_token' => rk_mobile_string($input, 'csrf', 128),
        ];
    }
    require $root . '/ajax-review.php';
    exit;
}

if ($action === 'firebase-session') require __DIR__ . '/firebase-session.php';

if ($action === 'login' || $action === 'signup') {
    $password = is_string($input['password'] ?? null) ? $input['password'] : '';
    if (strlen($password) > 72) rk_mobile_reply(['message' => 'Password must be at most 72 bytes.'], 422);
    $result = $action === 'login'
        ? customer_login(rk_mobile_string($input, 'identifier', 254), $password, !empty($input['remember']))
        : customer_register(rk_mobile_string($input, 'name', 150), rk_mobile_string($input, 'email', 254), rk_mobile_string($input, 'phone', 35), $password);
    if (!$result['success']) rk_mobile_reply(['message' => $result['error']], 422);
    rk_mobile_reply(['success' => true]);
}
if ($action === 'logout') {
    customer_logout();
    unset($_SESSION['firebase_guest']);
    session_regenerate_id(true);
    rk_mobile_reply(['success' => true]);
}
if ($action === 'session') {
    $user = null;
    if ($customer) {
        $stmt = $pdo->prepare("SELECT COUNT(*) AS total, SUM(status IN ('placed','pending','confirmed','processing','ready_to_ship','shipped')) AS active FROM orders WHERE customer_id = ?");
        $stmt->execute([(int)$customer['id']]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        $user = [
            'id' => (string)$customer['id'], 'name' => $customer['full_name'], 'email' => $customer['email'],
            'phone' => $customer['phone'] ?? '', 'gender' => $customer['gender'] ?? 'other',
            'avatar' => ['src' => '/icons/icon-512.png'], 'isVerified' => false,
            'stats' => ['totalOrders' => (int)$stats['total'], 'inProgress' => (int)$stats['active']],
        ];
        if (!empty($customer['avatar'])) $user['avatar']['src'] = rk_mobile_image_path($customer['avatar']);
    }
    rk_mobile_reply(['user' => $user, 'guest' => !$user && !empty($_SESSION['firebase_guest']), 'csrf' => get_customer_csrf_token(), 'firebase' => require $root . '/includes/firebase-config.php']);
}
if (!$customer) rk_mobile_reply(['message' => 'Sign in to your Clothing Store account first.'], 401);
$customerId = (int)$customer['id'];
if ($action === 'notifications') require __DIR__ . '/notifications.php';
if ($action === 'whatsapp-wishlist') require __DIR__ . '/whatsapp-wishlist.php';

if ($action === 'refund-details') require __DIR__ . '/refund-details.php';
if ($action === 'wallet') require __DIR__ . '/wallet.php';
if ($action === 'checkout-addresses') require __DIR__ . '/delivery-addresses.php';

if ($action === 'profile') {
    $name = rk_mobile_string($input, 'name', 150);
    $phone = rk_mobile_string($input, 'phone', 25);
    $gender = rk_mobile_string($input, 'gender', 10);
    if (mb_strlen($name) < 2 || ($phone !== '' && !rk_normalise_mobile($phone)) || !in_array($gender, ['female', 'male', 'other'], true)) {
        rk_mobile_reply(['message' => 'Check the profile details and try again.'], 422);
    }
    $owner = $phone !== '' ? rk_find_customer_by_phone($pdo, $phone) : null;
    if ($owner && (int)$owner['id'] !== $customerId) {
        rk_mobile_reply(['code' => 'profile_phone_in_use', 'message' => 'This mobile number is already used by another account.'], 409);
    }
    $stmt = $pdo->prepare('UPDATE customers SET full_name = ?, phone = ?, gender = ? WHERE id = ?');
    $stmt->execute([$name, $phone, $gender, $customerId]);
    $_SESSION['customer_name'] = $name;
    $_SESSION['customer_phone'] = $phone;
    rk_mobile_reply(['name' => $name, 'phone' => $phone, 'email' => $customer['email'], 'gender' => $gender]);
}

function rk_mobile_image_path($path): string {
    if (!$path) return '/icons/icon-512.png';
    return preg_match('~^https?://~i', $path) ? $path : '/api/store/media?path=' . rawurlencode(rk_frontend_image_url($path));
}

if ($action === 'addresses') {
    $stmt = $pdo->prepare('SELECT id, tag, name, phone, street, city, state, pincode, is_default FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, id DESC');
    $stmt->execute([$customerId]);
    rk_mobile_reply(array_map(static fn($row) => [
        'id' => (string)$row['id'], 'label' => in_array(strtolower((string)$row['tag']), ['home', 'work'], true) ? strtolower($row['tag']) : 'other',
        'fullName' => $row['name'], 'phone' => $row['phone'], 'line1' => $row['street'],
        'city' => $row['city'], 'state' => $row['state'], 'pincode' => $row['pincode'], 'isDefault' => (bool)$row['is_default'],
    ], $stmt->fetchAll(PDO::FETCH_ASSOC)));
}
if ($action === 'address') {
    require __DIR__ . '/address.php';
}
if ($action === 'gallery') {
    $page = max(0, min(10000, (int)($_GET['page'] ?? 0)));
    $offset = $page * 24;
    $stmt = $pdo->prepare("SELECT id, product_id, product_title, created_at FROM customer_try_on_gallery WHERE customer_id = ? ORDER BY id DESC LIMIT 25 OFFSET $offset");
    $stmt->execute([$customerId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    rk_mobile_reply(['items' => array_slice($rows, 0, 24), 'hasMore' => count($rows) > 24]);
}
if ($action === 'orders') {
    require __DIR__ . '/orders.php';
    $orderNumber = $_GET['id'] ?? null;
    if ($orderNumber !== null && (!is_string($orderNumber) || $orderNumber === '' || strlen($orderNumber) > 50)) {
        rk_mobile_reply([]);
    }
    rk_mobile_reply(rk_mobile_orders($pdo, $customerId, $orderNumber));
}
require __DIR__ . '/checkout.php';
