<?php
/**
 * CLOTHING STORE — GUEST SHOPPING BAG
 *
 * Shoppers who are not signed in keep their bag in a 30-day cookie, so it
 * survives closing the browser and moves into their account when they sign in.
 * The cookie only holds which sarees and how many: prices, stock and titles
 * always come from the database, so editing it cannot change what is charged.
 */

const RK_GUEST_CART_COOKIE    = 'rk_guest_bag';
const RK_GUEST_CART_DAYS      = 30;
const RK_GUEST_CART_MAX_LINES = 20;   // keeps the cookie under the browser's 4 KB limit

/** The bag as a list of lines: id, product_id, quantity, color, blouse. */
function rk_guest_cart_lines() {
    $raw = json_decode((string)($_COOKIE[RK_GUEST_CART_COOKIE] ?? ''), true);
    if (!is_array($raw)) {
        return [];
    }
    $lines = [];
    foreach (array_slice($raw, 0, RK_GUEST_CART_MAX_LINES) as $l) {
        if (!is_array($l) || (int)($l[0] ?? 0) <= 0 || (int)($l[1] ?? 0) <= 0) {
            continue;
        }
        $lines[] = [
            'id'         => (int)$l[0],
            'product_id' => (int)$l[1],
            'quantity'   => min(max(1, (int)($l[2] ?? 1)), RK_MAX_CART_QTY),
            'color'      => isset($l[3]) && $l[3] !== '' ? mb_substr((string)$l[3], 0, 100) : null,
            'blouse'     => isset($l[4]) && $l[4] !== '' ? mb_substr((string)$l[4], 0, 100) : 'Unstitched Included',
        ];
    }
    return $lines;
}

function rk_guest_cart_save(array $lines) {
    if (headers_sent()) {
        return false;
    }
    $packed = array_map(function ($l) {
        return [$l['id'], $l['product_id'], $l['quantity'], $l['color'], $l['blouse']];
    }, array_values($lines));
    $value = $packed ? json_encode($packed, JSON_UNESCAPED_UNICODE) : '';
    setcookie(RK_GUEST_CART_COOKIE, $value, [
        'expires'  => $packed ? time() + 86400 * RK_GUEST_CART_DAYS : time() - 3600,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if ($packed) {
        $_COOKIE[RK_GUEST_CART_COOKIE] = $value;
    } else {
        unset($_COOKIE[RK_GUEST_CART_COOKIE]);
    }
    return true;
}

function rk_guest_cart_count() {
    return (int)array_sum(array_column(rk_guest_cart_lines(), 'quantity'));
}

function rk_guest_cart_add($product_id, $quantity = 1, $color = null, $blouse = null) {
    $pid = (int)$product_id;
    $qty = min(max(1, (int)$quantity), RK_MAX_CART_QTY);
    $pdo = get_db_connection();
    if (!$pdo || $pid <= 0) {
        return ['success' => false, 'error' => 'Unable to add to cart. Please try again.'];
    }
    if ($problem = rk_cart_product_problem($pdo, $pid)) {
        return $problem;
    }

    $color  = !empty($color) ? mb_substr(trim((string)$color), 0, 100) : null;
    $blouse = !empty($blouse) ? mb_substr(trim((string)$blouse), 0, 100) : 'Unstitched Included';
    $lines  = rk_guest_cart_lines();

    $found = false;
    foreach ($lines as $i => $l) {
        if ($l['product_id'] === $pid && $l['color'] === $color && $l['blouse'] === $blouse) {
            $lines[$i]['quantity'] = min($l['quantity'] + $qty, RK_MAX_CART_QTY);
            $found = true;
            break;
        }
    }
    if (!$found) {
        if (count($lines) >= RK_GUEST_CART_MAX_LINES) {
            return ['success' => false, 'error' => 'Your bag is full. Please sign in to add more sarees.'];
        }
        $next_id = $lines ? max(array_column($lines, 'id')) + 1 : 1;
        $lines[] = ['id' => $next_id, 'product_id' => $pid, 'quantity' => $qty, 'color' => $color, 'blouse' => $blouse];
    }

    rk_guest_cart_save($lines);
    return ['success' => true, 'cart_count' => rk_guest_cart_count(), 'message' => '✓ Saree added to your shopping bag!'];
}

function rk_guest_cart_update_qty($line_id, $quantity) {
    $qty   = min((int)$quantity, RK_MAX_CART_QTY);
    $lines = [];
    foreach (rk_guest_cart_lines() as $l) {
        if ($l['id'] === (int)$line_id) {
            if ($qty <= 0) {
                continue;
            }
            $l['quantity'] = $qty;
        }
        $lines[] = $l;
    }
    rk_guest_cart_save($lines);
    return ['success' => true, 'cart_count' => rk_guest_cart_count()];
}

function rk_guest_cart_remove($line_id) {
    return rk_guest_cart_update_qty($line_id, 0);
}

function rk_guest_cart_clear() {
    rk_guest_cart_save([]);
    return ['success' => true, 'cart_count' => 0];
}

/**
 * Bag lines joined to their products, with the same columns the cart, checkout
 * and order queries read from customer_cart. Sarees since deleted are left out.
 */
function rk_guest_cart_rows(PDO $pdo) {
    $stmt = $pdo->prepare("
        SELECT
            p.title, p.sku, p.price, p.sale_price, p.gst_percent, p.hsn_code,
            p.allow_preorder, p.stock_status, p.primary_image, p.category_id,
            p.price AS db_price, p.sale_price AS db_sale_price,
            p.primary_image AS db_image, p.slug AS db_slug,
            c.name AS category_name, c.slug AS category_slug,
            (SELECT pi.image_path FROM `product_images` pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.id ASC LIMIT 1) AS alt_image
        FROM `products` p
        LEFT JOIN `categories` c ON c.id = p.category_id
        WHERE p.id = :pid
        LIMIT 1
    ");
    $rows = [];
    foreach (array_reverse(rk_guest_cart_lines()) as $line) {
        $stmt->execute([':pid' => $line['product_id']]);
        if ($product = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $rows[] = $line + $product + ['updated_at' => ''];
        }
    }
    return $rows;
}

/** Move the guest bag into a customer's saved bag, adding to what is already there. */
function rk_guest_cart_merge($customer_id) {
    $lines = rk_guest_cart_lines();
    if (!$lines || headers_sent()) {
        return;
    }
    foreach ($lines as $l) {
        add_customer_cart($customer_id, $l['product_id'], $l['quantity'], $l['color'], $l['blouse']);
    }
    rk_guest_cart_clear();
}

/** May this visitor see this order: their account's, or a guest order from this session. */
function rk_order_belongs_to_visitor(array $order) {
    if (is_customer_logged_in() && (int)$order['customer_id'] === (int)$_SESSION['customer_id']) {
        return true;
    }
    return empty($order['customer_id']) && in_array((int)$order['id'], $_SESSION['guest_orders'] ?? [], true);
}

/** A 10-digit Indian mobile number from what was typed (+91 or 0 allowed), or ''. */
function rk_normalise_mobile($phone) {
    $digits = preg_replace('/\D/', '', (string)$phone);
    if (strlen($digits) === 12 && strpos($digits, '91') === 0) {
        $digits = substr($digits, 2);
    } elseif (strlen($digits) === 11 && $digits[0] === '0') {
        $digits = substr($digits, 1);
    }
    return preg_match('/^[6-9]\d{9}$/', $digits) ? $digits : '';
}
