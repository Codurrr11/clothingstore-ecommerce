<?php
/**
 * CLOTHING STORE — ASYNC ORDER PLACEMENT ENDPOINT
 * 
 * Validates shipping and payment data, generates orders and order_items records,
 * resets customer cart, and returns order confirmation with status 'placed'.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cashfree.php';
require_once __DIR__ . '/includes/wallet.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit; }

$is_guest = !is_customer_logged_in();
if ($is_guest && empty($_SESSION['guest_checkout'])) {
    echo json_encode([
        'success'       => false,
        'require_login' => true,
        'redirect'      => 'checkout',
        'message'       => 'Please sign in to complete your royal order.'
    ]);
    exit;
}

$pdo = get_db_connection();
if (!$pdo) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed. Please try again.']);
    exit;
}

$customer = $is_guest ? null : get_logged_customer();
$customer_id = $is_guest ? 0 : (int)($customer['id'] ?? $_SESSION['customer_id'] ?? 0);

if (!$is_guest && $customer_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Customer session invalid. Please log in again.']);
    exit;
}

$csrf = $_POST['csrf_token'] ?? '';
if (!verify_customer_csrf_token($csrf)) {
    echo json_encode(['success' => false, 'message' => 'Security token expired. Please reload the page.']);
    exit;
}

// 1. Validate Form Fields
$cf_settings = rk_cf_settings($pdo);
$checkout_nonce = (string)($_POST['checkout_nonce'] ?? '');
if (!preg_match('/^[a-f0-9]{32}$/', $checkout_nonce) || !in_array($checkout_nonce, $_SESSION['checkout_nonces'] ?? [], true)) {
    echo json_encode(['success' => false, 'message' => 'Please reload checkout before placing your order.']); exit;
}
$cf_attempt = hash('sha256', $customer_id . ':' . $checkout_nonce);
$existing = $pdo->prepare('SELECT order_id FROM wallet_checkout_attempts WHERE attempt_key=? AND order_id IS NOT NULL UNION SELECT order_id FROM cashfree_orders WHERE attempt_key=?');
$existing->execute([$cf_attempt,$cf_attempt]);
if ($existing_id = $existing->fetchColumn()) {
    $reply = ['success'=>true, 'redirect'=>$is_guest ? 'order-received?order_id='.(int)$existing_id : 'profile?tab=orders', 'message'=>'This order has already been saved.'];
    $chk=$pdo->prepare('SELECT payment_status FROM orders WHERE id=?');$chk->execute([$existing_id]);
    if($chk->fetchColumn()!=='paid')$reply['redirect']='payment-return?order_id='.(int)$existing_id;
    try { $reply['cashfree'] = rk_cf_start($pdo, (int)$existing_id); } catch (Throwable $e) { /* Status page safely recovers a lost gateway response. */ }
    echo json_encode($reply); exit;
}

$name    = trim($_POST['name'] ?? '');
$phone   = rk_normalise_mobile($_POST['phone'] ?? '');
$email   = strtolower(trim($_POST['email'] ?? ''));
$address = trim($_POST['address'] ?? '');
$city    = trim($_POST['city'] ?? '');
$state   = trim($_POST['state'] ?? ($customer['state'] ?? 'Rajasthan'));
$pin     = trim($_POST['pin'] ?? '');
$payment = trim($_POST['payment'] ?? 'upi');
$notes   = trim($_POST['notes'] ?? '');

if (empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Please provide your full name.']);
    exit;
}
if ($phone === '') {
    echo json_encode(['success' => false, 'message' => 'Please provide a valid 10-digit mobile number.']);
    exit;
}
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please provide a valid email address.']);
    exit;
}
if (empty($address)) {
    echo json_encode(['success' => false, 'message' => 'Please provide your delivery street address.']);
    exit;
}
if (empty($city)) {
    echo json_encode(['success' => false, 'message' => 'Please provide your city.']);
    exit;
}
if (empty($state)) {
    echo json_encode(['success' => false, 'message' => 'Please choose your state.']);
    exit;
}
if (empty($pin) || !preg_match('/^\d{6}$/', $pin)) {
    echo json_encode(['success' => false, 'message' => 'Please provide a valid 6-digit PIN code.']);
    exit;
}

require_once __DIR__ . '/includes/inventory.php';
// 2. Fetch Customer's Active Cart
$cart_stmt = $pdo->prepare("
    SELECT 
        cc.*,
        p.title,
        p.sku,
        p.price,
        p.sale_price,
        p.gst_percent,
        p.hsn_code,
        p.allow_preorder,
        p.stock_status,
        p.primary_image,
        (SELECT pi.image_path FROM `product_images` pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.id ASC LIMIT 1) AS alt_image
    FROM `customer_cart` cc
    LEFT JOIN `products` p ON p.id = cc.product_id
    WHERE cc.customer_id = :cid
    ORDER BY cc.id DESC
");
$cart_stmt->execute([':cid' => $customer_id]);
$cart_items = $mobileCheckoutRows ?? ($is_guest ? rk_guest_cart_rows($pdo) : $cart_stmt->fetchAll(PDO::FETCH_ASSOC));

if (empty($cart_items)) {
    echo json_encode(['success' => false, 'message' => 'Your shopping bag is empty. Please add sarees before placing an order.']);
    exit;
}

// Refuse the order if any saree in the bag has gone out of stock since it was
// added, unless it takes pre-orders. Tracked quantities are re-checked under a
// row lock when the order is saved.
$sold_out = [];
foreach ($cart_items as $c_item) {
    if (($c_item['stock_status'] ?? '') === 'out_of_stock' && empty($c_item['allow_preorder'])) {
        $sold_out[] = $c_item['title'] ?: ('Product #' . (int)$c_item['product_id']);
    }
}
if ($sold_out) {
    echo json_encode([
        'success' => false,
        'message' => 'Sorry, ' . implode(', ', $sold_out) . (count($sold_out) > 1 ? ' are' : ' is') . ' now out of stock. Please remove ' . (count($sold_out) > 1 ? 'them' : 'it') . ' from your bag to continue.'
    ]);
    exit;
}

// Refuse the order if a bag line points at a saree that was deleted, archived
// or has no price, so nothing can ever be ordered for ₹0
$unavailable = [];
foreach ($cart_items as $c_item) {
    $c_price = (float)$c_item['sale_price'] > 0 ? (float)$c_item['sale_price'] : (float)$c_item['price'];
    if ($c_item['title'] === null || ($c_item['stock_status'] ?? '') === 'archived' || $c_price <= 0) {
        $unavailable[] = $c_item['title'] ?: ('Product #' . (int)$c_item['product_id']);
    }
}
if ($unavailable) {
    echo json_encode([
        'success' => false,
        'message' => 'Sorry, ' . implode(', ', $unavailable) . (count($unavailable) > 1 ? ' are' : ' is') . ' no longer available. Please remove ' . (count($unavailable) > 1 ? 'them' : 'it') . ' from your bag to continue.'
    ]);
    exit;
}

// Fallback to static products catalog if product not in DB
require_once __DIR__ . '/includes/products-data.php';

$subtotal = 0;
$tax_amount_lines = [];
$items_to_save = [];

foreach ($cart_items as $c_item) {
    $pid = (int)$c_item['product_id'];
    $qty = min(max(1, (int)$c_item['quantity']), RK_MAX_CART_QTY);
    $title = $c_item['title'] ?? '';
    $sku   = $c_item['sku'] ?? ('RK-SKU-' . $pid);
    $unit_price = !empty($c_item['sale_price']) ? (float)$c_item['sale_price'] : (float)($c_item['price'] ?? 0);
    $image = $c_item['primary_image'] ?: ($c_item['alt_image'] ?? '');

    // If product details missing from DB table, look up in products-data
    if (empty($title) || $unit_price <= 0) {
        $sp = rk_find_product($shop_products, $pid);
        if ($sp) {
            $title = $sp['title'];
            $sku   = $sp['sku'] ?? ('RK-SKU-' . $pid);
            if (!empty($sp['sale_price_value'])) {
                $unit_price = (float)$sp['sale_price_value'];
            } elseif (!empty($sp['price_value'])) {
                $unit_price = (float)$sp['price_value'];
            } else {
                $unit_price = (float)preg_replace('/[^\d.]/', '', (string)($sp['sale_price'] ?: $sp['price']));
            }
            $image = $sp['image'];
        }
    }

    $line_total = $unit_price * $qty;
    $subtotal += $line_total;
    $gst_rate = rk_product_gst_rate($c_item);
    $tax_amount_lines[] = rk_gst_amount($line_total, $gst_rate);

    $items_to_save[] = [
        'product_id'    => $pid,
        'product_title' => $title ?: 'Clothing Store Product',
        'product_sku'   => $sku,
        'product_image' => $image,
        'color'         => $c_item['color'] ?: 'Royal Silk',
        'blouse'        => $c_item['blouse'] ?: 'Unstitched Included',
        'quantity'      => $qty,
        'unit_price'    => $unit_price,
        'total_price'   => $line_total,
        'gst_percent'   => $gst_rate,
        'hsn_code'      => ($c_item['hsn_code'] ?? '') !== '' ? $c_item['hsn_code'] : null
    ];
}

// GST is charged per product at its own rate
$tax_amount = round(array_sum($tax_amount_lines), 2);
$total_amount = $subtotal + $tax_amount;

// Coupon: discount off the item subtotal, shared across lines; GST on the
// discounted lines. Re-checked under a lock once the order row exists.
require_once __DIR__ . '/includes/coupons.php';
// Coupons have per-customer limits, so they need an account
$coupon_code = $is_guest ? '' : rk_coupon_normalise((string)($_POST['coupon_code'] ?? ''));
$price_lines = array_map(function ($it) { return ['amount' => $it['total_price'], 'gst' => $it['gst_percent']]; }, $items_to_save);
$priced = rk_coupon_price($pdo, $coupon_code, $customer_id, $price_lines);
if ($coupon_code !== '' && !$priced['ok']) {
    echo json_encode(['success' => false, 'message' => $priced['message'] . ' Remove the coupon or try another code.']);
    exit;
}
$discount_amount = $priced['discount'];
foreach ($items_to_save as $i => $it) $items_to_save[$i]['discount_amount'] = $priced['line_discounts'][$i];
$tax_amount = $priced['tax'];
$total_amount = $priced['total'];
if (isset($mobileExpectedTotal) && (int)round($total_amount * 100) !== $mobileExpectedTotal) {
    echo json_encode(['success' => false, 'message' => 'Your order total changed. Review the updated total and try again.']);
    exit;
}
// Checkout currently offers free shipping; save it separately for reporting.

// 3. Payment Method & Status Mapping
$payment_labels = [
    'upi'  => 'UPI (Google Pay / PhonePe)',
    'card' => 'Credit / Debit Card',
    'net'  => 'Net Banking',
    'cod'  => 'Cash on Delivery'
];
if (!isset($payment_labels[$payment])) {
    echo json_encode(['success' => false, 'message' => 'Please choose a valid payment method.']);
    exit;
}
$use_wallet = !$is_guest && !empty($_POST['use_wallet']);
$wallet_preview = $use_wallet ? min(rk_wallet_balance($pdo,$customer_id),(int)round($total_amount*100)) : 0;
$is_online = $payment !== 'cod';
$mobile_wallet_cod = isset($mobileCheckoutRows, $mobileExpectedWallet) && !$is_online;
if ($mobile_wallet_cod && $wallet_preview !== $mobileExpectedWallet) {
    echo json_encode(['success' => false, 'message' => 'Your wallet balance changed. Review the updated total and try again.']);
    exit;
}
if($wallet_preview>0 && $wallet_preview<(int)round($total_amount*100) && !$is_online && !$mobile_wallet_cod){echo json_encode(['success'=>false,'message'=>'Choose online payment for the amount remaining after wallet.']);exit;}
if ($is_online && $wallet_preview < (int)round($total_amount*100) && !rk_cf_available($cf_settings)) {
    echo json_encode(['success'=>false,'message'=>'Online payments are currently unavailable. Please choose Cash on Delivery.']); exit;
}
if (!$is_online && $wallet_preview < (int)round($total_amount*100) && (($mobile_wallet_cod ? (int)round($total_amount*100) - $wallet_preview : (int)round($total_amount*100)) > 1500000)) {
    echo json_encode(['success'=>false,'message'=>'Cash on Delivery is available up to ₹15,000. Please choose online payment.']); exit;
}
$payment_method_label = $is_online ? 'Cashfree — ' . $payment_labels[$payment] : $payment_labels[$payment];
$payment_status = 'pending';

// 4. Generate Unique Order Number: RK-YYMMDD-XXXXXX with 6 random characters
//    from an alphabet without look-alikes (no 0/O, 1/I/L), ~1 billion per day
function rk_new_order_number() {
    $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return 'RK-' . date('ymd') . '-' . $code;
}
$order_number = rk_new_order_number();
$chk_ord = $pdo->prepare("SELECT `id` FROM `orders` WHERE `order_number` = :onum LIMIT 1");
$chk_ord->execute([':onum' => $order_number]);
while ($chk_ord->fetch()) {
    $order_number = rk_new_order_number();
    $chk_ord->execute([':onum' => $order_number]);
}

// 5. Insert Order
try {
    $pdo->beginTransaction();
    $pdo->prepare('INSERT IGNORE INTO wallet_checkout_attempts(attempt_key,customer_id) VALUES(?,?)')->execute([$cf_attempt,$customer_id]);
    $attempt=$pdo->prepare('SELECT order_id FROM wallet_checkout_attempts WHERE attempt_key=? FOR UPDATE');$attempt->execute([$cf_attempt]);
    if($attempt->fetchColumn()){ $pdo->rollBack();echo json_encode(['success'=>true,'redirect'=>$is_guest?'checkout':'profile?tab=orders','message'=>'Order already saved.']);exit; }
    $wallet_paid = $use_wallet ? min(rk_wallet_balance($pdo,$customer_id,true),(int)round($total_amount*100)) : 0;
    $remaining=(int)round($total_amount*100)-$wallet_paid;
    if ($mobile_wallet_cod && $wallet_paid !== $mobileExpectedWallet) throw new RuntimeException('Your wallet balance changed. Review the updated total and try again.');
    if ($mobile_wallet_cod && $remaining > 1500000) throw new RuntimeException('The amount due on delivery must be ₹15,000 or less.');
    // Cashfree minimum is one rupee: leave at least that much for an online split payment.
    if(!$mobile_wallet_cod && $remaining>0 && $remaining<100){$wallet_paid-=100-$remaining;$remaining=100;}
    if($wallet_paid>0 && $remaining>0 && $payment==='cod' && !$mobile_wallet_cod)throw new RuntimeException('Choose online payment for the remaining amount.');
    $is_online=$remaining>0 && $payment!=='cod';
    if($is_online && !rk_cf_available($cf_settings))throw new RuntimeException('Online payment unavailable. Your wallet has not been charged.');
    if($remaining===0){$payment_method_label='Wallet';$payment_status='paid';}
    elseif($wallet_paid>0 && $is_online){$payment_method_label='Wallet + Cashfree';}


    $ins_ord = $pdo->prepare("
        INSERT INTO `orders` 
            (`order_number`, `customer_id`, `customer_name`, `customer_email`, `customer_phone`, 
             `shipping_street`, `shipping_city`, `shipping_state`, `shipping_pincode`, 
             `payment_method`, `payment_status`, `subtotal`, `tax_amount`, `total_amount`, 
             `status`, `notes`, `created_at`, `shipping_charge`)
        VALUES 
            (:order_number, :customer_id, :customer_name, :customer_email, :customer_phone, 
             :shipping_street, :shipping_city, :shipping_state, :shipping_pincode, 
             :payment_method, :payment_status, :subtotal, :tax_amount, :total_amount, 
             'placed', :notes, NOW(), 0.00)
    ");

    $ins_ord->execute([
        ':order_number'     => $order_number,
        ':customer_id'      => $is_guest ? null : $customer_id,
        ':customer_name'    => $name,
        ':customer_email'   => $email,
        ':customer_phone'   => $phone,
        ':shipping_street'  => $address,
        ':shipping_city'    => $city,
        ':shipping_state'   => $state,
        ':shipping_pincode' => $pin,
        ':payment_method'   => $payment_method_label,
        ':payment_status'   => $payment_status,
        ':subtotal'         => $subtotal,
        ':tax_amount'       => $tax_amount,
        ':total_amount'     => $total_amount,
        ':notes'            => $notes ?: null
    ]);
    $order_id = (int)$pdo->lastInsertId();
    if ($discount_amount > 0) {
        // Lock the coupon and count uses again, so a last use cannot go twice
        $recheck = rk_coupon_price($pdo, $coupon_code, $customer_id, $price_lines, true);
        if (!$recheck['ok'] || abs($recheck['discount'] - $discount_amount) > 0.001) {
            throw new RkCouponException(($recheck['message'] ?: 'This coupon can no longer be used.') . ' Please reload checkout.');
        }
        $pdo->prepare('INSERT INTO coupon_redemptions (coupon_id, order_id, customer_id, discount) VALUES (?,?,?,?)')
            ->execute([(int)$recheck['coupon']['id'], $order_id, $customer_id, $discount_amount]);
        $pdo->prepare('UPDATE orders SET coupon_code = ?, discount_amount = ? WHERE id = ?')->execute([$coupon_code, $discount_amount, $order_id]);
    }
    $pdo->prepare('UPDATE wallet_checkout_attempts SET order_id=? WHERE attempt_key=?')->execute([$order_id,$cf_attempt]);
    if($wallet_paid>0){rk_wallet_move($pdo,$customer_id,-$wallet_paid,'order_payment','order:'.$order_id,'Payment for '.$order_number,$order_id);$pdo->prepare('UPDATE orders SET wallet_paid_paise=? WHERE id=?')->execute([$wallet_paid,$order_id]);}
    if($remaining===0)$pdo->prepare("UPDATE orders SET status='confirmed' WHERE id=?")->execute([$order_id]);

    if ($is_online) {
        $pdo->prepare("UPDATE orders SET status='pending' WHERE id=?")->execute([$order_id]);
        $snapshot = array_map(static function ($line) { return ['id'=>(int)$line['id'], 'product_id'=>(int)$line['product_id'], 'quantity'=>(int)$line['quantity'], 'color'=>$line['color'], 'blouse'=>$line['blouse'], 'updated_at'=>$line['updated_at']]; }, $cart_items);
        $pdo->prepare('INSERT INTO cashfree_orders (order_id,attempt_key,mode,cart_snapshot) VALUES (?,?,?,?)')->execute([$order_id,$cf_attempt,$cf_settings['mode'],json_encode($snapshot, JSON_THROW_ON_ERROR)]);
    }

    // 6. Insert Order Items
    $ins_item = $pdo->prepare("
        INSERT INTO `order_items` 
            (`order_id`, `product_id`, `product_title`, `product_sku`, `product_image`, `color`, `blouse`, `quantity`, `unit_price`, `total_price`, `gst_percent`, `hsn_code`, `discount_amount`)
        VALUES
            (:order_id, :product_id, :product_title, :product_sku, :product_image, :color, :blouse, :quantity, :unit_price, :total_price, :gst_percent, :hsn_code, :discount_amount)
    ");

    foreach ($items_to_save as $item) {
        $ins_item->execute([
            ':order_id'      => $order_id,
            ':product_id'    => $item['product_id'],
            ':product_title' => $item['product_title'],
            ':product_sku'   => $item['product_sku'],
            ':product_image' => $item['product_image'],
            ':color'         => $item['color'],
            ':blouse'        => $item['blouse'],
            ':quantity'      => $item['quantity'],
            ':unit_price'    => $item['unit_price'],
            ':total_price'   => $item['total_price'],
            ':gst_percent'   => $item['gst_percent'],
            ':hsn_code'      => $item['hsn_code'],
            ':discount_amount' => $item['discount_amount']
        ]);
    }

    // Take the pieces out of stock (locks the product rows); a short tracked
    // product without pre-order aborts the whole order
    if (rk_stock_deduct_order($pdo, $order_id)) {
        $pdo->prepare("UPDATE `orders` SET `is_preorder` = 1 WHERE `id` = :id")->execute([':id' => $order_id]);
    }

    // 7. Clear Customer Shopping Bag
    if (!$is_online && !isset($mobileCheckoutRows)) {
        $clear_cart = $pdo->prepare("DELETE FROM `customer_cart` WHERE `customer_id` = :cid");
        $clear_cart->execute([':cid' => $customer_id]);
    }

    // 8. If customer requested save to address book or has no saved address yet
    $save_to_book = !empty($_POST['save_to_book']);
    $chk_addr = $pdo->prepare("SELECT `id` FROM `customer_addresses` WHERE `customer_id` = :cid LIMIT 1");
    $chk_addr->execute([':cid' => $customer_id]);
    $has_existing_addr = (bool)$chk_addr->fetch();

    if (!$is_guest && ($save_to_book || !$has_existing_addr)) {
        $dup_chk = $pdo->prepare("SELECT `id` FROM `customer_addresses` WHERE `customer_id` = :cid AND `street` = :st AND `pincode` = :pin LIMIT 1");
        $dup_chk->execute([':cid' => $customer_id, ':st' => $address, ':pin' => $pin]);
        if (!$dup_chk->fetch()) {
            $tag = $has_existing_addr ? 'DELIVERY DESTINATION' : 'PRIMARY RESIDENCE';
            $is_def = $has_existing_addr ? 0 : 1;
            $ins_addr = $pdo->prepare("
                INSERT INTO `customer_addresses` 
                    (`customer_id`, `tag`, `name`, `phone`, `street`, `city`, `state`, `pincode`, `is_default`)
                VALUES 
                    (:cid, :tag, :name, :phone, :street, :city, :state, :pincode, :is_def)
            ");
            $ins_addr->execute([
                ':cid'     => $customer_id,
                ':tag'     => $tag,
                ':name'    => $name,
                ':phone'   => $phone,
                ':street'  => $address,
                ':city'    => $city,
                ':state'   => $state,
                ':pincode' => $pin,
                ':is_def'  => $is_def
            ]);
        }
    }

    $pdo->commit();

    if ($is_guest) {
        $_SESSION['guest_orders'][] = $order_id;
        if (!$is_online) { rk_guest_cart_clear(); }
    }

    $response_data = [
        'success'      => true,
        'order_number' => $order_number,
        'order_id'     => $order_id,
        'total'        => $total_amount,
        'message'      => 'Thank you! Order #' . $order_number . ' placed successfully.',
        'redirect'     => $is_guest ? 'order-received?order_id=' . $order_id : 'profile?tab=orders&new_order=' . urlencode($order_number)
    ];
    if ($is_online) {
        $response_data['redirect'] = 'payment-return?order_id=' . $order_id;
        $response_data['message'] = 'Your order is saved. Continue to secure payment.';
        try { $response_data['cashfree'] = rk_cf_start($pdo, $order_id); }
        catch (Throwable $e) { $response_data['message'] = 'Your order is saved but payment could not open. Check your payment status to retry.'; }
    }
    $response = json_encode($response_data);

    // Reply to the shopper first, then email the confirmation, so a slow
    // mail server never holds up checkout (or the session for other tabs)
    session_write_close();
    ignore_user_abort(true);
    header('Content-Length: ' . strlen($response));
    header('Connection: close');
    echo $response;
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } else {
        while (ob_get_level() > 0) {
            ob_end_flush();
        }
        flush();
    }

    require_once __DIR__ . '/includes/mailer.php';
    rk_email_order_confirmation($pdo, $order_id);
    exit;

} catch (RkCouponException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (RkStockException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while finalizing your order. Please try again.'
    ]);
    exit;
}
