<?php
/**
 * RK ADMIN — DATABASE CONNECTION & SHARED HELPERS
 * 
 * Connects via PDO to MySQL, creating the database if it does not exist yet.
 * Tables, columns and seeds live in the migrations/ folder.
 *
 * Live server settings go in config.php at the project root (copy
 * config.sample.php). Environment variables and the XAMPP defaults below
 * are used only for whatever config.php does not define.
 */

if (is_file(dirname(__DIR__, 2) . '/config.php')) {
    require_once dirname(__DIR__, 2) . '/config.php';
}

// Store time zone for dates in order numbers, emails and the admin
// (XAMPP defaults to Europe/Berlin). Override with RK_TIMEZONE in config.php.
date_default_timezone_set(defined('RK_TIMEZONE') ? RK_TIMEZONE : 'Asia/Kolkata');

if (!defined('DB_HOST')) define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
if (!defined('DB_PORT')) define('DB_PORT', getenv('DB_PORT') ?: '3306');
if (!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: 'clothingstore');
if (!defined('DB_USER')) define('DB_USER', getenv('DB_USER') ?: 'clothingstore');
if (!defined('DB_PASS')) define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '##KKKota@152##');

/**
 * True only on a local development machine (XAMPP / CLI). Demo accounts with
 * known passwords are seeded only here, never on a public host.
 */
function rk_is_local_env() {
    if (PHP_SAPI === 'cli') {
        // CLI on a live server (SSH) has a config.php; only plain XAMPP counts as local
        return !is_file(dirname(__DIR__, 2) . '/config.php');
    }
    $host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['SERVER_NAME'] ?? ''));
    $addr = $_SERVER['REMOTE_ADDR'] ?? '';
    return in_array($host, ['localhost', '127.0.0.1', '::1'], true)
        && in_array($addr, ['127.0.0.1', '::1'], true);
}

/**
 * LOGIN THROTTLING
 * Failed sign-ins are recorded per IP + identity. After 5 failures for one
 * account from one IP, or 20 from one IP overall, within 15 minutes, further
 * attempts are refused until the window passes. $scope is 'admin' or 'customer'.
 */
define('RK_LOGIN_WINDOW_MIN', 15);
define('RK_LOGIN_MAX_PER_ID', 5);
define('RK_LOGIN_MAX_PER_IP', 20);

function rk_login_is_throttled($scope, $identity) {
    $pdo = get_db_connection();
    if (!$pdo) return false;
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $stmt = $pdo->prepare("
            SELECT COUNT(*) AS per_ip, COALESCE(SUM(`identity` = :identity), 0) AS per_id
            FROM `login_attempts`
            WHERE `scope` = :scope AND `ip` = :ip
              AND `attempted_at` > (NOW() - INTERVAL " . (int)RK_LOGIN_WINDOW_MIN . " MINUTE)
        ");
        $stmt->execute([':identity' => strtolower(trim((string)$identity)), ':scope' => $scope, ':ip' => $ip]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$row['per_id'] >= RK_LOGIN_MAX_PER_ID || (int)$row['per_ip'] >= RK_LOGIN_MAX_PER_IP;
    } catch (PDOException $e) {
        return false;
    }
}

function rk_login_record_failure($scope, $identity) {
    $pdo = get_db_connection();
    if (!$pdo) return;
    try {
        $pdo->prepare("INSERT INTO `login_attempts` (`scope`, `ip`, `identity`) VALUES (:scope, :ip, :identity)")
            ->execute([
                ':scope'    => $scope,
                ':ip'       => $_SERVER['REMOTE_ADDR'] ?? '',
                ':identity' => mb_substr(strtolower(trim((string)$identity)), 0, 190),
            ]);
        // Housekeeping: drop rows well outside the window
        $pdo->exec("DELETE FROM `login_attempts` WHERE `attempted_at` < (NOW() - INTERVAL 1 DAY)");
    } catch (PDOException $e) {
        // Throttling is best-effort; never block a login on a logging failure
    }
}

function rk_login_clear_failures($scope, $identity) {
    $pdo = get_db_connection();
    if (!$pdo) return;
    try {
        $pdo->prepare("DELETE FROM `login_attempts` WHERE `scope` = :scope AND `ip` = :ip AND `identity` = :identity")
            ->execute([
                ':scope'    => $scope,
                ':ip'       => $_SERVER['REMOTE_ADDR'] ?? '',
                ':identity' => strtolower(trim((string)$identity)),
            ]);
    } catch (PDOException $e) {
    }
}

/**
 * Cache-busting version for a CSS/JS file: its last-modified time.
 * $rel is relative to the page being served (as written in the HTML), so the
 * browser re-downloads a file only when it actually changed, instead of on
 * every page view as ?v=time() did.
 */
function rk_asset_v($rel) {
    $file = dirname($_SERVER['SCRIPT_FILENAME'] ?? __FILE__) . '/' . ltrim((string)strtok($rel, '?'), '/');
    $mtime = @filemtime($file);
    return $mtime ? (string)$mtime : '1';
}

/**
 * True for product gallery files that are videos (stored alongside photos in
 * product_images). Videos play on the product page but are never used as the
 * cover image, shop-card image, share image or in structured data.
 */
function rk_is_video_path($path) {
    return (bool)preg_match('/\.(mp4|webm|mov|m4v)$/i', (string)strtok((string)$path, '?'));
}

/**
 * SCHEMA VERSION
 * The number of the newest file in migrations/. Raise it with each new
 * migration, so every install runs it on its next request.
 */
define('RK_SCHEMA_VERSION', '0020');

function rk_schema_is_current($pdo) {
    try {
        $stmt = $pdo->query("SELECT `meta_value` FROM `rk_meta` WHERE `meta_key` = 'schema_version' LIMIT 1");
        return $stmt && $stmt->fetchColumn() === RK_SCHEMA_VERSION;
    } catch (PDOException $e) {
        return false; // rk_meta does not exist yet: fresh install
    }
}

function rk_mark_schema_current($pdo) {
    $pdo->prepare("REPLACE INTO `rk_meta` (`meta_key`, `meta_value`) VALUES ('schema_version', :v)")
        ->execute([':v' => RK_SCHEMA_VERSION]);
}

function get_db_connection() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    try {
        // 1. Connect to the application database
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $conn_err) {
            // 1049 = unknown database: create it where the account is allowed to
            // (local XAMPP). On cPanel the database is pre-created, so this never runs.
            if ((int)($conn_err->errorInfo[1] ?? 0) !== 1049) {
                throw $conn_err;
            }
            $init_pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS, $options);
            $init_pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        }

        // 2. Migrations only need checking once per schema version. When the
        //    database is current, this one query is all a page view costs.
        if (rk_schema_is_current($pdo)) {
            return $pdo;
        }

        // 3. Run whatever migrations this database has not had yet
        require_once dirname(__DIR__, 2) . '/migrations/runner.php';
        rk_run_migrations($pdo);
        return $pdo;
    } catch (PDOException $e) {
        error_log("Database connection error: " . $e->getMessage());
        return null;
    }
}

/**
 * Generate a guaranteed unique URL slug for products
 */
function rk_generate_unique_slug($pdo, $title, $exclude_id = 0) {
    $base_slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower(trim($title)));
    $base_slug = trim($base_slug, '-');
    if ($base_slug === '') {
        $base_slug = 'saree-' . time();
    }
    $slug = $base_slug;
    $counter = 1;
    while (true) {
        $stmt = $pdo->prepare("SELECT `id` FROM `products` WHERE `slug` = :slug AND `id` != :id LIMIT 1");
        $stmt->execute([':slug' => $slug, ':id' => (int)$exclude_id]);
        if (!$stmt->fetch()) {
            break;
        }
        $counter++;
        $slug = $base_slug . '-' . $counter;
    }
    return $slug;
}

/**
 * Generate a guaranteed unique URL slug for tags
 */
function rk_generate_unique_tag_slug($pdo, $name, $exclude_id = 0) {
    $base_slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower(trim($name)));
    $base_slug = trim($base_slug, '-');
    if ($base_slug === '') {
        $base_slug = 'tag-' . time();
    }
    $slug = $base_slug;
    $counter = 1;
    while (true) {
        $stmt = $pdo->prepare("SELECT `id` FROM `tags` WHERE `slug` = :slug AND `id` != :id LIMIT 1");
        $stmt->execute([':slug' => $slug, ':id' => (int)$exclude_id]);
        if (!$stmt->fetch()) {
            break;
        }
        $counter++;
        $slug = $base_slug . '-' . $counter;
    }
    return $slug;
}

/**
 * Generate a guaranteed unique URL slug for policy sections
 */
function rk_generate_unique_policy_slug($pdo, $label, $exclude_id = 0) {
    $base_slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower(trim($label)));
    $base_slug = trim($base_slug, '-');
    if ($base_slug === '') {
        $base_slug = 'policy-' . time();
    }
    $slug = $base_slug;
    $counter = 1;
    while (true) {
        $stmt = $pdo->prepare("SELECT `id` FROM `policy_sections` WHERE `slug` = :slug AND `id` != :id LIMIT 1");
        $stmt->execute([':slug' => $slug, ':id' => (int)$exclude_id]);
        if (!$stmt->fetch()) {
            break;
        }
        $counter++;
        $slug = $base_slug . '-' . $counter;
    }
    return $slug;
}

/**
 * Resolves an image path so it always displays properly inside the admin panel
 */
function rk_admin_image_url($path) {
    if (empty($path)) {
        return '../assets/images/products/banarasi-kora-saree.jpg';
    }
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0 || strpos($path, 'data:') === 0) {
        return $path;
    }
    $clean = str_replace('\\', '/', ltrim((string)$path, '/\\'));
    if (strpos($clean, '../') === 0) {
        return $clean;
    }
    if (strpos($clean, 'admin/') === 0) {
        $clean = substr($clean, 6);
    }
    $root_dir = dirname(__DIR__, 2);
    if (file_exists($root_dir . '/' . $clean)) {
        return '../' . $clean;
    }
    $admin_dir = dirname(__DIR__);
    if (file_exists($admin_dir . '/' . $clean)) {
        return $clean;
    }
    return '../' . $clean;
}

/**
 * Resolves an image path so it always displays properly on the frontend
 */
function rk_frontend_image_url($path) {
    if (empty($path)) {
        return 'https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?w=600&q=80&auto=format&fit=crop';
    }
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0 || strpos($path, 'data:') === 0) {
        return $path;
    }
    $clean = str_replace('\\', '/', ltrim((string)$path, '/\\'));
    if (strpos($clean, '../') === 0) {
        $clean = substr($clean, 3);
    }
    if (strpos($clean, 'admin/') === 0) {
        $clean = substr($clean, 6);
    }
    return $clean;
}

/**
 * Returns SVG markup for about pillar icons
 */
function rk_get_pillar_svg($icon) {
    switch (strtolower(trim((string)$icon))) {
        case 'heritage':
        case 'academic':
        case 'course':
            return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path></svg>';
        case 'shop':
        case 'bag':
        case 'saree':
            return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>';
        case 'sparkles':
        case 'star':
            return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>';
        case 'gem':
        case 'diamond':
            return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="6 3 18 3 22 9 12 22 2 9 6 3"></polygon></svg>';
        case 'heart':
            return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path></svg>';
        case 'services':
        case 'leaf':
        case 'sprout':
        default:
            return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22v-8"></path><path d="M12 14C8 14 5 11 5 7c4 0 7 3 7 7z"></path><path d="M12 14c4 0 7-3 7-7-4 0-7 3-7 7z"></path></svg>';
    }
}

/**
 * Returns site branding settings (header logo, favicon, footer logo, social URLs)
 * Seeds the default record on first read.
 */
function get_site_settings($pdo = null) {
    if (!$pdo) {
        $pdo = get_db_connection();
    }

    $defaults = [
        'id'               => 1,
        'header_logo'      => 'assets/images/logo/clothingstore-logo.webp',
        'favicon'          => 'assets/images/logo/clothingstore-favicon.ico',
        'footer_logo'      => 'assets/images/logo/clothingstore-logo.webp',
        'social_instagram' => 'https://www.instagram.com/clothingstore',
        'social_facebook'  => 'https://www.facebook.com/clothingstore',
        'social_whatsapp'  => 'https://wa.me/917737474404',
        'social_pinterest' => 'https://www.pinterest.com/clothingstore',
        'social_youtube'   => 'https://www.youtube.com/@clothingstore',
        'contact_phone'    => '+91 77374 74404',
        'contact_email'    => 'info@clothingstore.in',
        'store_hours'      => '10:30 AM - 9:30 PM',
        'response_time'    => '30 Min',
        'call_support_text'=> 'Call us for any kind of support. We will provide you effective resolution for any query you have.',
        'email_support_text'=> 'Email us for any kind of support. We will provide you direct support for all service.',
        'primary_address'  => 'S-30 II Floor Paliwal Complex Gumanpura'
    ];

    if (!$pdo) {
        return $defaults;
    }

    try {
        $stmt = $pdo->query("SELECT * FROM `site_settings` WHERE `id` = 1 LIMIT 1");
        $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
        if ($row) {
            return array_merge($defaults, array_filter($row, function($v) { return $v !== null && $v !== ''; }));
        }

        // Seed initial row
        $ins = $pdo->prepare("
            INSERT INTO `site_settings` 
                (`id`, `header_logo`, `favicon`, `footer_logo`, `social_instagram`, `social_facebook`, `social_whatsapp`, `social_pinterest`, `social_youtube`)
            VALUES 
                (1, :hl, :fav, :fl, :ig, :fb, :wa, :pin, :yt)
        ");
        $ins->execute([
            ':hl'  => $defaults['header_logo'],
            ':fav' => $defaults['favicon'],
            ':fl'  => $defaults['footer_logo'],
            ':ig'  => $defaults['social_instagram'],
            ':fb'  => $defaults['social_facebook'],
            ':wa'  => $defaults['social_whatsapp'],
            ':pin' => $defaults['social_pinterest'],
            ':yt'  => $defaults['social_youtube']
        ]);
        return $defaults;
    } catch (PDOException $e) {
        return $defaults;
    }
}

/**
 * Resolves site branding image path for frontend views
 */
function rk_site_logo_url($path) {
    if (empty($path)) {
        return 'assets/images/logo/clothingstore-logo.webp';
    }
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0 || strpos($path, 'data:') === 0 || strpos($path, '//') === 0) {
        return $path;
    }
    $clean = str_replace('\\', '/', ltrim((string)$path, '/\\'));
    if (strpos($clean, '../') === 0) {
        $clean = substr($clean, 3);
    }
    if (strpos($clean, 'admin/') === 0) {
        $clean = substr($clean, 6);
    }
    $root_dir = dirname(__DIR__, 2);
    if (file_exists($root_dir . '/' . $clean)) {
        return $clean;
    }
    if (file_exists(dirname(__DIR__) . '/' . $clean)) {
        return 'admin/' . $clean;
    }
    return $clean;
}

/**
 * Returns header announcement offers for the storefront top bar.
 */
function get_header_offers($pdo = null, $only_active = true) {
    if (!$pdo) {
        $pdo = get_db_connection();
    }
    if (!$pdo) {
        return [];
    }

    try {
        $sql = "SELECT * FROM `header_offers` " . ($only_active ? "WHERE `is_active` = 1 " : "") . "ORDER BY `sort_order` ASC, `id` ASC";
        $stmt = $pdo->query($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * Returns the count of pending product reviews for admin notifications
 */
function get_pending_reviews_count($pdo = null) {
    if (!$pdo) {
        $pdo = get_db_connection();
    }
    if (!$pdo) {
        return 0;
    }
    try {
        return (int)$pdo->query("SELECT COUNT(*) FROM `product_reviews` WHERE `status` = 'pending'")->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Checks if a customer has a delivered order for a specific product
 * Returns the delivered order row, null otherwise.
 */
function customer_has_purchased_product($customer_id, $product_id, $pdo = null) {
    if (!$pdo) {
        $pdo = get_db_connection();
    }
    if (!$pdo || empty($customer_id) || empty($product_id)) {
        return null;
    }
    try {
        $stmt = $pdo->prepare("
            SELECT o.id AS order_id, o.order_number, o.status, o.created_at
            FROM `order_items` oi
            INNER JOIN `orders` o ON oi.order_id = o.id
            WHERE o.customer_id = :cid
              AND oi.product_id = :pid
              AND o.status = 'delivered'
            ORDER BY o.id DESC
            LIMIT 1
        ");
        $stmt->execute([':cid' => (int)$customer_id, ':pid' => (int)$product_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Exception $e) {
        error_log("Error checking product purchase: " . $e->getMessage());
        return null;
    }
}

/**
 * Returns any review submitted by a customer for a given product
 */
function get_customer_product_review($customer_id, $product_id, $pdo = null) {
    if (!$pdo) {
        $pdo = get_db_connection();
    }
    if (!$pdo || empty($customer_id) || empty($product_id)) {
        return null;
    }
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM `product_reviews`
            WHERE `customer_id` = :cid AND `product_id` = :pid
            ORDER BY `id` DESC
            LIMIT 1
        ");
        $stmt->execute([':cid' => (int)$customer_id, ':pid' => (int)$product_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Returns all approved reviews for a given product
 */
function get_product_approved_reviews($product_id, $pdo = null) {
    if (!$pdo) {
        $pdo = get_db_connection();
    }
    if (!$pdo || empty($product_id)) {
        return [];
    }
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM `product_reviews`
            WHERE `product_id` = :pid AND `status` = 'approved'
            ORDER BY `id` DESC
        ");
        $stmt->execute([':pid' => (int)$product_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Computes statistical ratings breakdown for a product
 */
function get_product_review_stats($product_id, $pdo = null) {
    $reviews = get_product_approved_reviews($product_id, $pdo);
    $total = count($reviews);

    $breakdown = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
    $sum_rating = 0;

    foreach ($reviews as $r) {
        $stars = max(1, min(5, (int)$r['rating']));
        $breakdown[$stars]++;
        $sum_rating += $stars;
    }

    // No reviews means no score, never a made-up 5.0
    $avg = $total > 0 ? round($sum_rating / $total, 1) : 0.0;

    $pct = [];
    foreach ($breakdown as $star => $count) {
        $pct[$star] = $total > 0 ? round(($count / $total) * 100) : 0;
    }

    return [
        'total'     => $total,
        'average'   => $avg,
        'breakdown' => $breakdown,
        'percent'   => $pct,
        'reviews'   => $reviews
    ];
}

/**
 * Fetches SMTP settings record (row id=1)
 */
function get_smtp_settings($pdo = null) {
    if (!$pdo) {
        $pdo = get_db_connection();
    }
    if (!$pdo) {
        return null;
    }
    try {
        $stmt = $pdo->query("SELECT * FROM `smtp_settings` WHERE `id` = 1 LIMIT 1");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $pdo->exec("INSERT IGNORE INTO `smtp_settings` (`id`, `mail_driver`, `smtp_host`, `smtp_port`, `smtp_encryption`, `smtp_auth`, `from_email`, `from_name`, `status`) VALUES (1, 'smtp', 'smtp.gmail.com', 587, 'tls', 1, 'orders@clothingstore.com', 'Clothing Store', 'inactive')");
            $stmt = $pdo->query("SELECT * FROM `smtp_settings` WHERE `id` = 1 LIMIT 1");
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return $row ?: null;
    } catch (Exception $e) {
        return null;
    }
}

/**
 * Saves SMTP configuration to database
 */
function save_smtp_settings($data, $pdo = null) {
    if (!$pdo) {
        $pdo = get_db_connection();
    }
    if (!$pdo) {
        return false;
    }

    try {
        $current = get_smtp_settings($pdo);
        $password = trim($data['smtp_password'] ?? '');
        // If password field was left blank on update, retain existing password
        if ($password === '' && !empty($current['smtp_password'])) {
            $password = $current['smtp_password'];
        }

        $stmt = $pdo->prepare("
            UPDATE `smtp_settings` SET
                `mail_driver`       = :mail_driver,
                `smtp_host`         = :smtp_host,
                `smtp_port`         = :smtp_port,
                `smtp_encryption`   = :smtp_encryption,
                `smtp_auth`         = :smtp_auth,
                `smtp_username`     = :smtp_username,
                `smtp_password`     = :smtp_password,
                `from_email`        = :from_email,
                `from_name`         = :from_name,
                `reply_to_email`    = :reply_to_email,
                `status`            = :status
            WHERE `id` = 1
        ");

        return $stmt->execute([
            ':mail_driver'     => in_array($data['mail_driver'] ?? '', ['smtp', 'mail'], true) ? $data['mail_driver'] : 'smtp',
            ':smtp_host'       => trim($data['smtp_host'] ?? ''),
            ':smtp_port'       => max(1, min(65535, (int)($data['smtp_port'] ?? 587))),
            ':smtp_encryption' => in_array($data['smtp_encryption'] ?? '', ['tls', 'ssl', 'none'], true) ? $data['smtp_encryption'] : 'tls',
            ':smtp_auth'       => !empty($data['smtp_auth']) ? 1 : 0,
            ':smtp_username'   => trim($data['smtp_username'] ?? ''),
            ':smtp_password'   => $password,
            ':from_email'      => trim($data['from_email'] ?? ''),
            ':from_name'       => trim($data['from_name'] ?? 'Clothing Store'),
            ':reply_to_email'  => trim($data['reply_to_email'] ?? ''),
            ':status'          => ($data['status'] ?? '') === 'active' ? 'active' : 'inactive',
        ]);
    } catch (Exception $e) {
        error_log("Failed to save SMTP settings: " . $e->getMessage());
        return false;
    }
}

/**
 * Updates last test result in smtp_settings
 */
function update_smtp_test_result($status, $message, $pdo = null) {
    if (!$pdo) {
        $pdo = get_db_connection();
    }
    if (!$pdo) {
        return false;
    }
    try {
        $stmt = $pdo->prepare("
            UPDATE `smtp_settings` SET
                `last_tested_at`    = NOW(),
                `last_test_status`  = :status,
                `last_test_message` = :msg
            WHERE `id` = 1
        ");
        return $stmt->execute([
            ':status' => in_array($status, ['success', 'failed'], true) ? $status : 'failed',
            ':msg'    => mb_substr($message, 0, 5000),
        ]);
    } catch (Exception $e) {
        return false;
    }
}

