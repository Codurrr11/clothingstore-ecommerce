<?php
/**
 * CLOTHING STORE — FRONTEND CUSTOMER AUTHENTICATION & SESSION MANAGEMENT
 * 
 * Provides secure customer authentication, registration, session management,
 * CSRF protection, and route gating.
 * Isolated from admin sessions to prevent cross-contamination.
 */

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_samesite', 'Lax'); // Lax, not Strict: the Cashfree return must keep the login
    ini_set('session.cookie_secure', !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 1 : 0);
    session_start();
}

require_once __DIR__ . '/../admin/includes/db.php';
require_once __DIR__ . '/guest-cart.php';

/**
 * Generate or return customer CSRF token
 */
function get_customer_csrf_token() {
    if (empty($_SESSION['customer_csrf_token'])) {
        $_SESSION['customer_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['customer_csrf_token'];
}

/**
 * Verify customer CSRF token
 */
function verify_customer_csrf_token($token) {
    if (empty($_SESSION['customer_csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['customer_csrf_token'], (string)$token);
}

/**
 * Return $target only if it is a same-site relative path, otherwise $fallback.
 * Rejects absolute URLs, scheme-relative "//host" and the "/\host" and
 * "\\host" forms that browsers also treat as another site.
 */
function rk_safe_redirect($target, $fallback = 'profile') {
    $target = trim((string)$target);
    if ($target === '' || preg_match('/[\x00-\x1F\x7F\\\\]/', $target)) {
        return $fallback;
    }
    if (preg_match('#^/[/\\\\]#', $target) || preg_match('#^[a-z][a-z0-9+.\-]*:#i', $target)) {
        return $fallback;
    }
    $parts = parse_url($target);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) {
        return $fallback;
    }
    return $target;
}

/**
 * Comparable form of an Indian mobile number: its last 10 digits, so
 * "+91 98765 43210", "098765-43210" and "9876543210" all match.
 */
function rk_phone_key($phone) {
    $digits = preg_replace('/\D/', '', (string)$phone);
    return strlen($digits) > 10 ? substr($digits, -10) : $digits;
}

/**
 * Find a customer whose stored phone matches $phone in any format.
 * Narrows by the last 4 digits in SQL, then compares the full key in PHP
 * (works on every MySQL/MariaDB version, no REGEXP_REPLACE needed).
 */
function rk_find_customer_by_phone($pdo, $phone) {
    $key = rk_phone_key($phone);
    if (strlen($key) < 10) {
        return null;
    }
    $stmt = $pdo->prepare("SELECT * FROM `customers` WHERE `phone` LIKE :tail");
    $stmt->execute([':tail' => '%' . substr($key, -4)]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (rk_phone_key($row['phone']) === $key) {
            return $row;
        }
    }
    return null;
}

/**
 * Check if a customer is currently logged in
 */
function is_customer_logged_in() {
    if (!empty($_SESSION['customer_logged_in']) && !empty($_SESSION['customer_id'])) {
        return true;
    }

    // Auto-login via remember me cookie
    if (!empty($_COOKIE['rk_customer_remember'])) {
        $parts = explode(':', $_COOKIE['rk_customer_remember']);
        if (count($parts) === 2) {
            $user_id = (int)$parts[0];
            $raw_token = $parts[1];
            $pdo = get_db_connection();
            if ($pdo && $user_id > 0) {
                $stmt = $pdo->prepare("SELECT * FROM `customers` WHERE `id` = :id AND `status` = 'active' LIMIT 1");
                $stmt->execute([':id' => $user_id]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($user && !empty($user['remember_token']) && hash_equals($user['remember_token'], hash('sha256', $raw_token))) {
                    customer_login_session($user, false);
                    return true;
                }
            }
        }
    }

    return false;
}

/**
 * Helper to populate session variables on customer login
 */
function customer_login_session($customer, $remember = false) {
    // New session ID on every sign-in (prevents session fixation)
    if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
        session_regenerate_id(true);
    }

    $_SESSION['customer_logged_in'] = true;
    $_SESSION['customer_id']        = (int)$customer['id'];
    $_SESSION['customer_name']      = $customer['full_name'];
    $_SESSION['customer_email']     = $customer['email'];
    $_SESSION['customer_phone']     = $customer['phone'];
    unset($_SESSION['guest_checkout']);

    // Whatever was in the bag before signing in moves into the account
    rk_guest_cart_merge((int)$customer['id']);

    $pdo = get_db_connection();
    if ($pdo) {
        $up = $pdo->prepare("UPDATE `customers` SET `last_login` = NOW() WHERE `id` = :id");
        $up->execute([':id' => $customer['id']]);
    }

    if ($remember && !headers_sent()) {
        $raw_token = bin2hex(random_bytes(32));
        setcookie('rk_customer_remember', $customer['id'] . ':' . $raw_token, ['expires' => time() + (86400 * 30), 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'httponly' => true, 'samesite' => 'Lax']);
        if ($pdo) {
            $stmt = $pdo->prepare("UPDATE `customers` SET `remember_token` = :token WHERE `id` = :id");
            $stmt->execute([':token' => hash('sha256', $raw_token), ':id' => $customer['id']]);
        }
    }
}

/**
 * Get active customer details from DB (cached statically)
 */
function get_logged_customer($force_refresh = false) {
    static $customer = null;
    if ($customer !== null && !$force_refresh) {
        return $customer;
    }

    if (!is_customer_logged_in()) {
        return null;
    }

    $pdo = get_db_connection();
    if (!$pdo) {
        return null;
    }

    $stmt = $pdo->prepare("SELECT * FROM `customers` WHERE `id` = :id AND `status` = 'active' LIMIT 1");
    $stmt->execute([':id' => (int)$_SESSION['customer_id']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        // Customer was deleted or blocked
        customer_logout();
        return null;
    }

    $customer = $row;
    return $customer;
}

/**
 * Gate route: redirect to login if customer is not logged in
 */
function require_customer_login($redirect_target = null) {
    if (!is_customer_logged_in()) {
        if ($redirect_target === null) {
            $raw_uri = $_SERVER['REQUEST_URI'] ?? 'profile';
            $redirect_target = str_replace('.php', '', $raw_uri);
        } else {
            $redirect_target = str_replace('.php', '', $redirect_target);
        }
        $target_url = 'login?redirect=' . urlencode($redirect_target) . '&notice=login_required';
        header("Location: $target_url");
        exit;
    }
}

/**
 * Authenticate customer by email or phone and password
 */
function customer_login($identity, $password, $remember = false) {
    $identity = trim((string)$identity);
    $password = (string)$password;

    if ($identity === '' || $password === '') {
        return ['success' => false, 'error' => 'Please enter your email or mobile number and password.'];
    }

    $pdo = get_db_connection();
    if (!$pdo) {
        return ['success' => false, 'error' => 'Unable to connect to service. Please try again.'];
    }

    if (rk_login_is_throttled('customer', $identity)) {
        return ['success' => false, 'error' => 'Too many failed sign-in attempts. Please wait 15 minutes and try again.'];
    }

    if (strpos($identity, '@') !== false) {
        $stmt = $pdo->prepare("SELECT * FROM `customers` WHERE `email` = :email LIMIT 1");
        $stmt->execute([':email' => strtolower($identity)]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        // Mobile number, typed in any format
        $user = rk_find_customer_by_phone($pdo, $identity);
    }

    // One message for unknown account and wrong password, so the form
    // cannot be used to discover which emails / numbers are registered
    if (!$user || !password_verify($password, $user['password'])) {
        rk_login_record_failure('customer', $identity);
        return ['success' => false, 'error' => 'Incorrect email / mobile number or password. Please try again.'];
    }

    if ($user['status'] === 'blocked') {
        return ['success' => false, 'error' => 'Your account has been temporarily restricted. Please contact boutique support.'];
    }

    if ($user['status'] === 'inactive') {
        return ['success' => false, 'error' => 'Your account is inactive. Please reach out to customer service.'];
    }

    rk_login_clear_failures('customer', $identity);
    customer_login_session($user, $remember);
    return ['success' => true, 'customer' => $user];
}

/**
 * Register a new customer
 */
function customer_register($full_name, $email, $phone, $password) {
    $full_name = trim((string)$full_name);
    $email     = strtolower(trim((string)$email));
    $phone     = trim((string)$phone);
    $password  = (string)$password;

    if ($full_name === '' || strlen($full_name) < 2) {
        return ['success' => false, 'error' => 'Please enter your full name.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'Please enter a valid email address.'];
    }

    // Clean phone (keep digits and +)
    $clean_phone = preg_replace('/[^\d+]/', '', $phone);
    if (strlen(preg_replace('/\D/', '', $clean_phone)) < 10) {
        return ['success' => false, 'error' => 'Please enter a valid 10-digit mobile number.'];
    }

    if (strlen($password) < 6) {
        return ['success' => false, 'error' => 'Password must be at least 6 characters long.'];
    }

    $pdo = get_db_connection();
    if (!$pdo) {
        return ['success' => false, 'error' => 'Database connection failed. Please try again.'];
    }

    // Check existing email
    $chk_email = $pdo->prepare("SELECT `id` FROM `customers` WHERE `email` = :email LIMIT 1");
    $chk_email->execute([':email' => $email]);
    if ($chk_email->fetch()) {
        return ['success' => false, 'error' => 'An account is already registered with this email. Please sign in.'];
    }

    // Check existing phone (any format: +91, spaces, dashes)
    if (rk_find_customer_by_phone($pdo, $clean_phone)) {
        return ['success' => false, 'error' => 'An account is already registered with this mobile number. Please sign in.'];
    }

    $hashed_pass = password_hash($password, PASSWORD_BCRYPT);
    $membership  = 'ROYAL HERITAGE MEMBER';
    $points      = 250; // Welcome reward points

    $stmt = $pdo->prepare("
        INSERT INTO `customers` 
            (`full_name`, `email`, `phone`, `password`, `membership`, `points`, `status`)
        VALUES 
            (:name, :email, :phone, :password, :membership, :points, 'active')
    ");

    try {
        $stmt->execute([
            ':name'       => $full_name,
            ':email'      => $email,
            ':phone'      => $clean_phone,
            ':password'   => $hashed_pass,
            ':membership' => $membership,
            ':points'     => $points,
        ]);
        $new_id = (int)$pdo->lastInsertId();

        // Fetch new customer record & log in immediately
        $cust_stmt = $pdo->prepare("SELECT * FROM `customers` WHERE `id` = :id LIMIT 1");
        $cust_stmt->execute([':id' => $new_id]);
        $new_customer = $cust_stmt->fetch(PDO::FETCH_ASSOC);

        if ($new_customer) {
            customer_login_session($new_customer, true);

            // Welcome email; a mail failure is logged and never blocks sign-up
            require_once __DIR__ . '/mailer.php';
            rk_email_welcome($new_customer);
        }

        return ['success' => true, 'customer_id' => $new_id, 'customer' => $new_customer];
    } catch (PDOException $e) {
        error_log("Customer registration failed: " . $e->getMessage());
        return ['success' => false, 'error' => 'Registration failed due to a system error. Please try again.'];
    }
}

/**
 * Logout customer safely without affecting admin session
 */
function customer_logout() {
    unset(
        $_SESSION['customer_logged_in'],
        $_SESSION['customer_id'],
        $_SESSION['customer_name'],
        $_SESSION['customer_email'],
        $_SESSION['customer_phone'],
        $_SESSION['customer_csrf_token']
    );

    if (isset($_COOKIE['rk_customer_remember'])) {
        $parts = explode(':', $_COOKIE['rk_customer_remember']);
        if (!empty($parts[0])) {
            $pdo = get_db_connection();
            if ($pdo) {
                $stmt = $pdo->prepare("UPDATE `customers` SET `remember_token` = NULL WHERE `id` = :id");
                $stmt->execute([':id' => (int)$parts[0]]);
            }
        }
        if (!headers_sent()) {
            setcookie('rk_customer_remember', '', time() - 3600, '/');
        }
    }
}

/**
 * Return array of product IDs currently in customer's wishlist
 */
function get_customer_wishlist_ids($customer_id) {
    $cid = (int)$customer_id;
    if ($cid <= 0) return [];
    $pdo = get_db_connection();
    if (!$pdo) return [];
    try {
        $stmt = $pdo->prepare("SELECT `product_id` FROM `customer_wishlist` WHERE `customer_id` = :cid ORDER BY `id` DESC");
        $stmt->execute([':cid' => $cid]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Return total number of items in customer's wishlist
 */
function get_customer_wishlist_count($customer_id) {
    $cid = (int)$customer_id;
    if ($cid <= 0) return 0;
    $pdo = get_db_connection();
    if (!$pdo) return 0;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `customer_wishlist` WHERE `customer_id` = :cid");
        $stmt->execute([':cid' => $cid]);
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

/**
 * Toggle product in customer wishlist (insert if not present, delete if present)
 */
function toggle_customer_wishlist($customer_id, $product_id) {
    $cid = (int)$customer_id;
    $pid = (int)$product_id;
    if ($cid <= 0 || $pid <= 0) {
        return ['success' => false, 'error' => 'Invalid customer or product.'];
    }
    $pdo = get_db_connection();
    if (!$pdo) {
        return ['success' => false, 'error' => 'Database connection failed.'];
    }

    try {
        $check = $pdo->prepare("SELECT `id` FROM `customer_wishlist` WHERE `customer_id` = :cid AND `product_id` = :pid LIMIT 1");
        $check->execute([':cid' => $cid, ':pid' => $pid]);
        $existing = $check->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $del = $pdo->prepare("DELETE FROM `customer_wishlist` WHERE `id` = :id");
            $del->execute([':id' => (int)$existing['id']]);
            $added = false;
        } else {
            $ins = $pdo->prepare("INSERT INTO `customer_wishlist` (`customer_id`, `product_id`) VALUES (:cid, :pid)");
            $ins->execute([':cid' => $cid, ':pid' => $pid]);
            $added = true;
        }

        $count = get_customer_wishlist_count($cid);
        return [
            'success'        => true,
            'added'          => $added,
            'wishlist_count' => $count,
            'message'        => $added ? '✓ Saree added to your royal wishlist.' : '✓ Saree removed from your wishlist.'
        ];
    } catch (PDOException $e) {
        return ['success' => false, 'error' => 'Unable to update wishlist.'];
    }
}

/**
 * Return total quantity of items in customer's cart
 */
function get_customer_cart_count($customer_id) {
    $cid = (int)$customer_id;
    if ($cid <= 0) return 0;
    $pdo = get_db_connection();
    if (!$pdo) return 0;
    try {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(`quantity`), 0) FROM `customer_cart` WHERE `customer_id` = :cid");
        $stmt->execute([':cid' => $cid]);
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

/**
 * Add or update item in customer cart
 */
// Most pieces of one saree a single bag line may hold (matches the
// quantity picker on the product page)
const RK_MAX_CART_QTY = 10;

/** Only real, priced, purchasable sarees can go in a bag: the refusal, or null if fine. */
function rk_cart_product_problem(PDO $pdo, $pid) {
    try {
        $stock = $pdo->prepare("SELECT * FROM `products` WHERE `id` = :pid LIMIT 1");
        $stock->execute([':pid' => (int)$pid]);
        $product = $stock->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Bag product lookup failed: ' . $e->getMessage());
        return ['success' => false, 'error' => 'Unable to add to cart. Please try again.'];
    }
    $unit_price = 0;
    if ($product) {
        $unit_price = (float)$product['sale_price'] > 0 ? (float)$product['sale_price'] : (float)$product['price'];
    }
    if (!$product || ($product['stock_status'] ?? '') === 'archived' || $unit_price <= 0) {
        return ['success' => false, 'error' => 'This saree is no longer available.', 'message' => 'This saree is no longer available.'];
    }
    if (($product['stock_status'] ?? '') === 'out_of_stock' && empty($product['allow_preorder'])) {
        return ['success' => false, 'error' => 'Sorry, this saree is currently out of stock.', 'message' => 'Sorry, this saree is currently out of stock.'];
    }
    return null;
}

function add_customer_cart($customer_id, $product_id, $quantity = 1, $color = null, $blouse = null) {
    $cid = (int)$customer_id;
    $pid = (int)$product_id;
    $qty = min(max(1, (int)$quantity), RK_MAX_CART_QTY);
    if ($cid <= 0 || $pid <= 0) {
        return ['success' => false, 'error' => 'Invalid customer or product.'];
    }
    $pdo = get_db_connection();
    if (!$pdo) {
        return ['success' => false, 'error' => 'Database connection failed.'];
    }

    $color = !empty($color) ? trim((string)$color) : null;
    $blouse = !empty($blouse) ? trim((string)$blouse) : 'Unstitched Included';

    if ($problem = rk_cart_product_problem($pdo, $pid)) {
        return $problem;
    }

    try {
        // Check if matching item already in cart
        $check = $pdo->prepare("
            SELECT `id`, `quantity` 
            FROM `customer_cart` 
            WHERE `customer_id` = :cid 
              AND `product_id` = :pid 
              AND ((:color IS NULL AND `color` IS NULL) OR `color` = :color2)
              AND `blouse` = :blouse
            LIMIT 1
        ");
        $check->execute([
            ':cid'    => $cid,
            ':pid'    => $pid,
            ':color'  => $color,
            ':color2' => $color,
            ':blouse' => $blouse
        ]);
        $row = $check->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $new_qty = min((int)$row['quantity'] + $qty, RK_MAX_CART_QTY);
            $up = $pdo->prepare("UPDATE `customer_cart` SET `quantity` = :qty WHERE `id` = :id");
            $up->execute([':qty' => $new_qty, ':id' => (int)$row['id']]);
        } else {
            $ins = $pdo->prepare("
                INSERT INTO `customer_cart` 
                    (`customer_id`, `product_id`, `color`, `blouse`, `quantity`) 
                VALUES 
                    (:cid, :pid, :color, :blouse, :qty)
            ");
            $ins->execute([
                ':cid'    => $cid,
                ':pid'    => $pid,
                ':color'  => $color,
                ':blouse' => $blouse,
                ':qty'    => $qty
            ]);
        }

        $count = get_customer_cart_count($cid);
        return [
            'success'    => true,
            'cart_count' => $count,
            'message'    => '✓ Saree added to your shopping bag!'
        ];
    } catch (PDOException $e) {
        error_log('add_customer_cart failed: ' . $e->getMessage());
        return ['success' => false, 'error' => 'Unable to add to cart. Please try again.'];
    }
}

/**
 * Update cart item quantity
 */
function update_customer_cart_qty($customer_id, $cart_id, $quantity) {
    $cid = (int)$customer_id;
    $cart_id = (int)$cart_id;
    $qty = min((int)$quantity, RK_MAX_CART_QTY);
    if ($cid <= 0 || $cart_id <= 0) return ['success' => false];
    $pdo = get_db_connection();
    if (!$pdo) return ['success' => false];

    try {
        if ($qty <= 0) {
            $stmt = $pdo->prepare("DELETE FROM `customer_cart` WHERE `id` = :id AND `customer_id` = :cid");
            $stmt->execute([':id' => $cart_id, ':cid' => $cid]);
        } else {
            $stmt = $pdo->prepare("UPDATE `customer_cart` SET `quantity` = :qty WHERE `id` = :id AND `customer_id` = :cid");
            $stmt->execute([':qty' => $qty, ':id' => $cart_id, ':cid' => $cid]);
        }
        return ['success' => true, 'cart_count' => get_customer_cart_count($cid)];
    } catch (PDOException $e) {
        return ['success' => false];
    }
}

/**
 * Remove single item from customer cart
 */
function remove_customer_cart_item($customer_id, $cart_id) {
    $cid = (int)$customer_id;
    $cart_id = (int)$cart_id;
    if ($cid <= 0 || $cart_id <= 0) return ['success' => false];
    $pdo = get_db_connection();
    if (!$pdo) return ['success' => false];

    try {
        $stmt = $pdo->prepare("DELETE FROM `customer_cart` WHERE `id` = :id AND `customer_id` = :cid");
        $stmt->execute([':id' => $cart_id, ':cid' => $cid]);
        return ['success' => true, 'cart_count' => get_customer_cart_count($cid)];
    } catch (PDOException $e) {
        return ['success' => false];
    }
}

/**
 * Clear all items in customer cart
 */
function clear_customer_cart($customer_id) {
    $cid = (int)$customer_id;
    if ($cid <= 0) return ['success' => false];
    $pdo = get_db_connection();
    if (!$pdo) return ['success' => false];

    try {
        $stmt = $pdo->prepare("DELETE FROM `customer_cart` WHERE `customer_id` = :cid");
        $stmt->execute([':cid' => $cid]);
        return ['success' => true, 'cart_count' => 0];
    } catch (PDOException $e) {
        return ['success' => false];
    }
}

/**
 * Move single or all wishlist items to cart
 */
function move_wishlist_to_cart($customer_id, $product_id = 0) {
    $cid = (int)$customer_id;
    if ($cid <= 0) return ['success' => false];
    $pdo = get_db_connection();
    if (!$pdo) return ['success' => false];

    try {
        if ($product_id > 0) {
            $p_stmt = $pdo->prepare("SELECT `product_id` FROM `customer_wishlist` WHERE `customer_id` = :cid AND `product_id` = :pid LIMIT 1");
            $p_stmt->execute([':cid' => $cid, ':pid' => (int)$product_id]);
            $rows = $p_stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $p_stmt = $pdo->prepare("SELECT `product_id` FROM `customer_wishlist` WHERE `customer_id` = :cid");
            $p_stmt->execute([':cid' => $cid]);
            $rows = $p_stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        foreach ($rows as $r) {
            $pid = (int)$r['product_id'];
            add_customer_cart($cid, $pid, 1);
            $del = $pdo->prepare("DELETE FROM `customer_wishlist` WHERE `customer_id` = :cid AND `product_id` = :pid");
            $del->execute([':cid' => $cid, ':pid' => $pid]);
        }

        return [
            'success'        => true,
            'wishlist_count' => get_customer_wishlist_count($cid),
            'cart_count'     => get_customer_cart_count($cid),
            'message'        => '✓ Items moved to your shopping bag!'
        ];
    } catch (PDOException $e) {
        return ['success' => false];
    }
}
