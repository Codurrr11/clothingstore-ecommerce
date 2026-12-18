<?php
/**
 * RK ADMIN — AUTHENTICATION & SESSION MANAGEMENT
 * 
 * Provides session handling, CSRF generation/validation, password verification,
 * cookie-based remember me, and route protection.
 */

if (session_status() === PHP_SESSION_NONE) {
    // Secure session settings
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_samesite', 'Lax'); // Lax, not Strict: the Cashfree return must keep the login
    ini_set('session.cookie_secure', !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 1 : 0);
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/upload.php';

function get_csrf_token() {
    if (empty($_SESSION['admin_csrf_token'])) {
        $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['admin_csrf_token'];
}

function verify_csrf_token($token) {
    if (empty($_SESSION['admin_csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['admin_csrf_token'], (string)$token);
}

function login_admin($admin, $remember = false) {
    session_regenerate_id(true);
    $_SESSION['admin_logged_in']  = true;
    $_SESSION['admin_user_id']    = (int)$admin['id'];
    $_SESSION['admin_user_name']  = $admin['name'];
    $_SESSION['admin_user_email'] = $admin['email'];
    $_SESSION['admin_user_role']  = $admin['role'];
    $_SESSION['admin_user_phone'] = $admin['phone'];

    $pdo = get_db_connection();
    if ($pdo) {
        $stmt = $pdo->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = :id");
        $stmt->execute([':id' => $admin['id']]);
    }

    if ($remember) {
        $raw_token = bin2hex(random_bytes(32));
        setcookie('rk_admin_remember', $admin['id'] . ':' . $raw_token, ['expires' => time() + (86400 * 30), 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'httponly' => true, 'samesite' => 'Lax']);
        if ($pdo) {
            $stmt = $pdo->prepare("UPDATE admin_users SET remember_token = :token WHERE id = :id");
            $stmt->execute([':token' => hash('sha256', $raw_token), ':id' => $admin['id']]);
        }
    }
}

function is_admin_logged_in() {
    // Checked against the database once per request
    static $verified = null;
    if ($verified !== null) {
        return $verified;
    }

    if (!empty($_SESSION['admin_logged_in']) && !empty($_SESSION['admin_user_id'])) {
        // A session alone is not enough: an admin who was deleted or set
        // inactive/suspended since signing in loses access on the next request
        $pdo = get_db_connection();
        if ($pdo) {
            $stmt = $pdo->prepare("SELECT `status` FROM `admin_users` WHERE `id` = :id LIMIT 1");
            $stmt->execute([':id' => (int)$_SESSION['admin_user_id']]);
            if ($stmt->fetchColumn() !== 'active') {
                foreach (array_keys($_SESSION) as $key) {
                    if (strpos($key, 'admin_') === 0) {
                        unset($_SESSION[$key]);
                    }
                }
                return $verified = false;
            }
        }
        return $verified = true;
    }

    // Auto-login via remember me cookie
    if (!empty($_COOKIE['rk_admin_remember'])) {
        $parts = explode(':', $_COOKIE['rk_admin_remember']);
        if (count($parts) === 2) {
            $user_id = (int)$parts[0];
            $raw_token = $parts[1];
            $pdo = get_db_connection();
            if ($pdo) {
                $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE id = :id AND status = 'active' LIMIT 1");
                $stmt->execute([':id' => $user_id]);
                $user = $stmt->fetch();
                if ($user && !empty($user['remember_token']) && hash_equals($user['remember_token'], hash('sha256', $raw_token))) {
                    login_admin($user, false);
                    return $verified = true;
                }
            }
        }
    }

    return $verified = false;
}

function get_current_admin() {
    if (!is_admin_logged_in()) {
        return null;
    }

    $user_id = $_SESSION['admin_user_id'] ?? null;
    if ($user_id) {
        $pdo = get_db_connection();
        if ($pdo) {
            $stmt = $pdo->prepare("SELECT `id`, `name`, `email`, `phone`, `role`, `avatar`, `status`, `created_at`, `updated_at` FROM `admin_users` WHERE `id` = :id LIMIT 1");
            $stmt->execute([':id' => $user_id]);
            $user = $stmt->fetch();
            if ($user) {
                // Keep session variables in sync with database
                $_SESSION['admin_user_name']   = $user['name'];
                $_SESSION['admin_user_email']  = $user['email'];
                $_SESSION['admin_user_role']   = $user['role'];
                $_SESSION['admin_user_phone']  = $user['phone'];
                $_SESSION['admin_user_avatar'] = $user['avatar'];
                return $user;
            }
        }
    }

    return [
        'id'         => (int)($_SESSION['admin_user_id'] ?? 1),
        'name'       => $_SESSION['admin_user_name'] ?? 'Radhika Sharma',
        'email'      => $_SESSION['admin_user_email'] ?? 'admin@clothingstore.com',
        'role'       => $_SESSION['admin_user_role'] ?? 'Store Manager',
        'phone'      => $_SESSION['admin_user_phone'] ?? '+91 98765 43210',
        'avatar'     => $_SESSION['admin_user_avatar'] ?? null,
        'status'     => 'active',
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s')
    ];
}

function logout_admin() {
    if (isset($_COOKIE['rk_admin_remember'])) {
        setcookie('rk_admin_remember', '', time() - 3600, '/', '', false, true);
    }
    if (!empty($_SESSION['admin_user_id'])) {
        $pdo = get_db_connection();
        if ($pdo) {
            $stmt = $pdo->prepare("UPDATE admin_users SET remember_token = NULL WHERE id = :id");
            $stmt->execute([':id' => $_SESSION['admin_user_id']]);
        }
    }
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function require_admin_login() {
    if (!is_admin_logged_in()) {
        header('Location: login');
        exit;
    }
    rk_admin_enforce_page_access();
}

/* --------------------------------------------------------------------------
   STAFF ROLES & PAGE PERMISSIONS
   A "Super Admin" can open every page and manage staff. Anyone else is staff
   and opens only the page groups ticked for them in Admin › Staff & Access
   (stored as a JSON list in admin_users.permissions). Access is read from
   the database on every request, so a change applies on the user's next click.
   -------------------------------------------------------------------------- */

const RK_SUPER_ADMIN_ROLE = 'Super Admin';

/** Permission groups: key => [label, description, admin pages (file names without .php)]. */
function rk_admin_permission_groups() {
    return [
        'dashboard' => ['Dashboard', 'Sales overview and charts', ['index']],
        'orders'    => ['Orders & Bills', 'View orders, change status, generate and print bills', ['orders', 'order-details', 'invoice', 'delivery-slip', 'returns', 'transactions']],
        'reports'   => ['Reports', 'Sales, GST, customer and product reports with Excel/PDF download', ['reports']],
        'catalog'   => ['Products & Catalogue', 'Products, categories and tags', ['products', 'product-form', 'product-search', 'coupons', 'categories', 'tags']],
        'wallet' => ['Wallet', 'Credit customer wallets and view the ledger', ['wallet']],
        'customers' => ['Customers', 'Customer accounts and profiles', ['customers', 'customer-profile']],
        'reviews'   => ['Product Reviews', 'Approve or reject reviews', ['product-reviews']],
        'enquiries' => ['Enquiries', 'Contact form messages', ['enquiries']],
        'content'   => ['Website Content', 'Hero slider, About, FAQ, testimonials, blog, stores, offers and policies',
                        ['hero-slider', 'about-section', 'about-banner', 'about-intro', 'about-pillars', 'about-approach',
                         'testimonials', 'faq', 'blogs', 'blog-form', 'store-locations', 'header-offers', 'policies', 'policy-form']],
        'settings'  => ['Store Settings', 'Logos & social links, invoice & GST details, email (SMTP)', ['site-branding', 'invoice-settings', 'smtp-settings']],
    ];
}

/** Pages every signed-in user may open, and pages only a Super Admin may open. */
function rk_admin_open_pages()  { return ['settings', 'logout', 'login', 'forgot-password', 'reset-password']; }
function rk_admin_super_pages() { return ['staff-users', 'register']; }

/** The signed-in admin's role and permission list (cached for the request). */
function rk_admin_access() {
    static $access = null;
    if ($access !== null) {
        return $access;
    }
    $access = ['role' => '', 'super' => false, 'groups' => []];
    $pdo = get_db_connection();
    if (!$pdo || empty($_SESSION['admin_user_id'])) {
        return $access;
    }
    try {
        $stmt = $pdo->prepare("SELECT `role`, `permissions` FROM `admin_users` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => (int)$_SESSION['admin_user_id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $row = null; // column not migrated yet
    }
    if ($row) {
        $groups = json_decode((string)($row['permissions'] ?? ''), true);
        $access = [
            'role'   => (string)$row['role'],
            'super'  => $row['role'] === RK_SUPER_ADMIN_ROLE,
            'groups' => is_array($groups) ? array_values(array_intersect($groups, array_keys(rk_admin_permission_groups()))) : [],
        ];
    }
    return $access;
}

function rk_admin_is_super() {
    return rk_admin_access()['super'];
}

/** Can the signed-in admin use this permission group? */
function rk_admin_can($group) {
    $a = rk_admin_access();
    return $a['super'] || in_array($group, $a['groups'], true);
}

/** Can the signed-in admin open this admin page (file name without .php)? */
function rk_admin_can_page($page) {
    if (in_array($page, rk_admin_open_pages(), true)) {
        return true;
    }
    if (in_array($page, rk_admin_super_pages(), true)) {
        return rk_admin_is_super();
    }
    foreach (rk_admin_permission_groups() as $key => $g) {
        if (in_array($page, $g[2], true)) {
            return rk_admin_can($key);
        }
    }
    // A page not listed in any group is Super Admin only, so a new page is
    // never opened to staff by accident
    return rk_admin_is_super();
}

/** True when at least one of these pages is allowed (hides empty sidebar groups). */
function rk_admin_can_any_page(array $pages) {
    foreach ($pages as $page) {
        if (rk_admin_can_page($page)) {
            return true;
        }
    }
    return false;
}

/** First page this admin may open (where a staff user without Dashboard lands). */
function rk_admin_home_page() {
    foreach (rk_admin_permission_groups() as $key => $g) {
        if (rk_admin_can($key)) {
            return $g[2][0] === 'index' ? './' : $g[2][0];
        }
    }
    return 'settings';
}

/** Stop here with "access denied" if the current page is not allowed. */
function rk_admin_enforce_page_access() {
    $page = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php', '.php');
    if (rk_admin_can_page($page)) {
        return;
    }
    if ($page === 'index') {
        header('Location: ' . rk_admin_home_page());
        exit;
    }
    http_response_code(403);
    $wants_json = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
        || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
    if ($wants_json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'You do not have permission for this action. Ask a Super Admin for access.']);
        exit;
    }
    $home = htmlspecialchars(rk_admin_home_page());
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow"><title>Access restricted | RK Admin</title></head>'
        . '<body style="margin:0;min-height:100vh;display:grid;place-items:center;background:#f6f3ee;font-family:Inter,Segoe UI,Arial,sans-serif;color:#1c1917;">'
        . '<div style="max-width:420px;margin:24px;padding:36px 32px;background:#fff;border:1px solid #e7e0d6;border-radius:16px;text-align:center;box-shadow:0 18px 40px rgba(40,20,10,.06);">'
        . '<div style="width:52px;height:52px;margin:0 auto 18px;border-radius:50%;background:#fbeaec;color:#7a1523;display:grid;place-items:center;font-size:24px;">&#128274;</div>'
        . '<h1 style="margin:0 0 10px;font-size:20px;">This page is not part of your access</h1>'
        . '<p style="margin:0 0 22px;font-size:14px;line-height:1.6;color:#6b6259;">Your account can use only the sections a Super Admin has allowed. Ask them to update your access in <strong>Staff &amp; Access</strong>.</p>'
        . '<a href="' . $home . '" style="display:inline-block;padding:11px 22px;border-radius:999px;background:#540b14;color:#fff;text-decoration:none;font-size:14px;font-weight:600;">Go to my workspace</a>'
        . '</div></body></html>';
    exit;
}
