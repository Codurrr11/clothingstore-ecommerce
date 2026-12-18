<?php
/**
 * CLOTHING STORE — ASYNC CUSTOMER WISHLIST & CART AJAX ENDPOINT
 * Handles real-time wishlist toggling, cart item manipulation, and persistence.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/includes/auth.php';

$action = trim($_REQUEST['action'] ?? '');
$is_logged = is_customer_logged_in();
$customer_id = $is_logged ? (int)$_SESSION['customer_id'] : 0;
$ref = !empty($_REQUEST['current_url']) ? trim($_REQUEST['current_url']) : ($_SERVER['HTTP_REFERER'] ?? 'shop');
$clean_ref = str_replace('.php', '', $ref);

// Handle Counts Query (Permitted for guests as well)
if ($action === 'get_counts') {
    if (!$is_logged) {
        echo json_encode([
            'success'        => true,
            'is_logged_in'   => false,
            'wishlist_count' => 0,
            'cart_count'     => rk_guest_cart_count(),
            'wishlist_ids'   => []
        ]);
        exit;
    }

    echo json_encode([
        'success'        => true,
        'is_logged_in'   => true,
        'wishlist_count' => get_customer_wishlist_count($customer_id),
        'cart_count'     => get_customer_cart_count($customer_id),
        'wishlist_ids'   => get_customer_wishlist_ids($customer_id)
    ]);
    exit;
}

// The bag works without an account; everything else needs a customer login
if (!$is_logged && !in_array($action, ['add_to_cart', 'update_qty', 'remove_cart_item', 'clear_cart'], true)) {
    $redirect_url = 'login?redirect=' . urlencode($clean_ref) . '&notice=login_required';
    echo json_encode([
        'success'       => false,
        'require_login' => true,
        'redirect'      => $redirect_url,
        'message'       => 'Please sign in to save items and manage your shopping bag.'
    ]);
    exit;
}

// State-changing actions must be POST with a valid CSRF token, so another
// site cannot empty the bag or edit the wishlist via a link or hidden form
$csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_customer_csrf_token($csrf)) {
    echo json_encode([
        'success' => false,
        'error'   => 'Security token expired. Please refresh the page and try again.',
        'message' => 'Security token expired. Please refresh the page and try again.'
    ]);
    exit;
}

// 1. TOGGLE WISHLIST
if ($action === 'toggle_wishlist') {
    $product_id = (int)($_POST['product_id'] ?? 0);
    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid product identifier.']);
        exit;
    }

    $res = toggle_customer_wishlist($customer_id, $product_id);
    echo json_encode($res);
    exit;
}

// 2. ADD TO CART
if ($action === 'add_to_cart') {
    $product_id = (int)($_POST['product_id'] ?? 0);
    $quantity   = (int)($_POST['quantity'] ?? 1);
    $color      = $_POST['color'] ?? null;
    $blouse     = $_POST['blouse'] ?? 'Unstitched Included';

    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid product identifier.']);
        exit;
    }

    $res = $is_logged
        ? add_customer_cart($customer_id, $product_id, $quantity, $color, $blouse)
        : rk_guest_cart_add($product_id, $quantity, $color, $blouse);
    echo json_encode($res);
    exit;
}

// 3. UPDATE CART QUANTITY
if ($action === 'update_qty') {
    $cart_id  = (int)($_POST['cart_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 1);

    $res = $is_logged ? update_customer_cart_qty($customer_id, $cart_id, $quantity) : rk_guest_cart_update_qty($cart_id, $quantity);
    echo json_encode($res);
    exit;
}

// 4. REMOVE ITEM FROM CART
if ($action === 'remove_cart_item') {
    $cart_id = (int)($_POST['cart_id'] ?? 0);

    $res = $is_logged ? remove_customer_cart_item($customer_id, $cart_id) : rk_guest_cart_remove($cart_id);
    echo json_encode($res);
    exit;
}

// 5. CLEAR ALL ITEMS IN CART
if ($action === 'clear_cart') {
    $res = $is_logged ? clear_customer_cart($customer_id) : rk_guest_cart_clear();
    echo json_encode($res);
    exit;
}

// 6. MOVE ALL WISHLIST TO BAG
if ($action === 'move_all_wishlist_to_bag') {
    $product_id = (int)($_POST['product_id'] ?? 0);
    $res = move_wishlist_to_cart($customer_id, $product_id);
    echo json_encode($res);
    exit;
}

echo json_encode(['success' => false, 'error' => 'Unsupported action.']);
exit;
