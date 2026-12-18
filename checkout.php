<?php

/**

 * CLOTHING STORE — CHECKOUT

 * Delivery details + payment selection against the bag summary carried over

 * from cart.php. Order placement is confirmed client side in checkout.js.

 */



require_once __DIR__ . '/includes/auth.php';

require_once __DIR__ . '/includes/indian-states.php';

require_once __DIR__ . '/includes/cashfree.php';


// Signed-out shoppers choose Login or Guest once their bag is ready (see below)
$rk_guest = !is_customer_logged_in();
if ($rk_guest && isset($_GET['guest'])) {
    $_SESSION['guest_checkout'] = true;
    header('Location: checkout');
    exit;
}

$customer = $rk_guest ? null : get_logged_customer();
$pdo = get_db_connection();
$cf_available = $pdo && rk_cf_available(rk_cf_settings($pdo));

require_once __DIR__.'/includes/wallet.php';

$wallet_balance=$rk_guest ? 0 : rk_wallet_balance($pdo,(int)$customer['id']);

$checkout_nonce = bin2hex(random_bytes(16));

$_SESSION['checkout_nonces'][] = $checkout_nonce;

$_SESSION['checkout_nonces'] = array_slice($_SESSION['checkout_nonces'], -20);



$saved_addresses = [];

if ($pdo && $customer) {

    $stmt = $pdo->prepare("SELECT * FROM `customer_addresses` WHERE `customer_id` = :cid ORDER BY `is_default` DESC, `id` ASC");

    $stmt->execute([':cid' => (int)$customer['id']]);

    $saved_addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);

}

$default_addr = !empty($saved_addresses) ? $saved_addresses[0] : null;



require_once __DIR__ . '/includes/products-data.php';

require_once __DIR__ . '/includes/inventory.php';



// Fetch real customer cart items from database

$order_items = [];
if ($pdo) {
    if ($customer) {
    $cart_stmt = $pdo->prepare("

        SELECT 

            cc.*,

            p.title,

            p.sku,

            p.price,

            p.sale_price,

            p.gst_percent,

            p.primary_image,

            (SELECT pi.image_path FROM `product_images` pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.id ASC LIMIT 1) AS alt_image

        FROM `customer_cart` cc

        LEFT JOIN `products` p ON p.id = cc.product_id

        WHERE cc.customer_id = :cid

        ORDER BY cc.id DESC

    ");

    $cart_stmt->execute([':cid' => (int)$customer['id']]);

    $db_cart = $cart_stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $db_cart = rk_guest_cart_rows($pdo);
    }


    foreach ($db_cart as $cr) {

        $pid = (int)$cr['product_id'];

        $title = $cr['title'] ?? '';

        $sku   = $cr['sku'] ?? ('RK-SKU-' . $pid);

        $unit_price = !empty($cr['sale_price']) ? (float)$cr['sale_price'] : (float)($cr['price'] ?? 0);

        $image = $cr['primary_image'] ?: ($cr['alt_image'] ?? '');



        // Fallback to static catalog if DB has missing fields

        if (empty($title) || $unit_price <= 0) {

            $p = rk_find_product($shop_products, $pid);

            if ($p) {

                $title = $p['title'];

                $sku   = $p['sku'] ?? ('RK-SKU-' . $pid);

                if (!empty($p['sale_price_value'])) {

                    $unit_price = (float)$p['sale_price_value'];

                } elseif (!empty($p['price_value'])) {

                    $unit_price = (float)$p['price_value'];

                } else {

                    $unit_price = (float)preg_replace('/[^\d.]/', '', (string)($p['sale_price'] ?: $p['price']));

                }

                $image = $p['image'];

            }

        }



        if (!empty($title)) {

            $order_items[] = [

                'id'         => $pid,

                'title'      => $title,

                'sku'        => $sku,

                'image'      => $image ?: 'assets/images/placeholder.jpg',

                'color'      => $cr['color'] ?: 'Royal Silk',

                'blouse'     => $cr['blouse'] ?: 'Unstitched included',

                'qty'        => max(1, (int)$cr['quantity']),

                'unit_price' => $unit_price,

                'gst_rate'   => rk_product_gst_rate($cr)

            ];

        }

    }

}



// If shopping bag is empty, redirect back to cart

if (empty($order_items)) {

    header('Location: cart');

    exit;

}



$page_title = 'Checkout | Clothing Store — Handwoven Heritage Silks';

$page_robots = 'noindex,follow';

$page_css   = ['assets/css/shop.css', 'assets/css/checkout.css'];

$page_js    = ['assets/js/checkout.js', 'assets/js/checkout-coupon.js'];



require_once __DIR__ . '/includes/header.php';

if ($rk_guest && empty($_SESSION['guest_checkout'])): ?>
<main class="site-main checkout-page" id="checkoutChoice">
    <section class="shop-hero">
        <p class="shop-hero__eyebrow">Almost yours</p>
        <h1 class="shop-hero__title">Your bag. Your way.</h1>
        <p class="checkout-intro">Sign in for a familiar checkout, or continue as a guest.</p>
        <div class="shop-hero__rule" aria-hidden="true"></div>
    </section>
    <section class="checkout-choice" aria-label="Choose how to check out">
        <div class="checkout-choice__card">
            <span class="checkout-choice__number" aria-hidden="true">01 / YOUR ACCOUNT</span>
            <h2>Welcome back</h2>
            <p>Use your saved addresses, wallet and coupons. Your shopping bag stays with you.</p>
            <a href="login?redirect=checkout" class="cart-btn-primary" id="checkoutChooseLogin">Login / Register</a>
        </div>
        <div class="checkout-choice__card checkout-choice__card--guest">
            <span class="checkout-choice__number" aria-hidden="true">02 / NO ACCOUNT NEEDED</span>
            <h2>Continue as a guest</h2>
            <p>Just your contact details and delivery address. A simple way to complete your order.</p>
            <a href="checkout?guest=1" class="cart-btn-primary" id="checkoutChooseGuest">Continue as Guest</a>
        </div>
    </section>
</main>
<?php
    include 'includes/footer.php';
    exit;
endif;

// GST per product at its own rate, as charged when the order is placed

$subtotal = 0;

$tax_exact = 0.0;

foreach ($order_items as $item) {

    $subtotal += $item['unit_price'] * $item['qty'];

    $tax_exact += rk_gst_amount($item['unit_price'] * $item['qty'], $item['gst_rate']);

}

$tax   = round($tax_exact, 2);

$total = $subtotal + $tax;



$payment_methods = [

    'upi'  => ['label' => 'UPI',                  'note' => 'GPay, PhonePe, Paytm or any UPI app'],

    'card' => ['label' => 'Credit / Debit Card',  'note' => 'Visa, Mastercard, RuPay & Amex'],

    'net'  => ['label' => 'Net Banking',          'note' => 'All major Indian banks'],

    'cod'  => ['label' => 'Cash on Delivery',     'note' => 'Available on orders up to ₹15,000'],

];

if (!$cf_available) $payment_methods = ['cod' => $payment_methods['cod']];

?>



<main class="site-main checkout-page" id="checkoutPage">



    <section class="shop-hero">

        <p class="shop-hero__eyebrow">Almost yours</p>

        <h1 class="shop-hero__title">Checkout</h1>

        <div class="shop-hero__rule" aria-hidden="true"></div>

        <nav class="shop-hero__crumbs" aria-label="Breadcrumb">

            <a class="shop-hero__crumb-link" href="index">Home</a>

            <span class="shop-hero__crumb-sep" aria-hidden="true">/</span>

            <a class="shop-hero__crumb-link" href="cart">Bag</a>

            <span class="shop-hero__crumb-sep" aria-hidden="true">/</span>

            <span class="shop-hero__crumb shop-hero__crumb--current" aria-current="page">Checkout</span>

        </nav>

    </section>



    <section class="checkout">

        <div class="checkout__inner">



            <!-- LEFT: DELIVERY + PAYMENT -->

            <form class="checkout__main" id="checkoutForm" novalidate>

                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_customer_csrf_token()); ?>">

                <input type="hidden" name="checkout_nonce" value="<?= htmlspecialchars($checkout_nonce) ?>">



                <?php if ($rk_guest): ?>
                <div class="checkout-logged-banner checkout-guest-banner">
                    <span>Checking out as a <strong style="color: #1a1a1a;">guest</strong></span>
                    <a href="login?redirect=checkout" style="color: #E91E63; font-weight: 600; text-decoration: none; font-size: 12px; letter-spacing: 0.04em;">LOGIN INSTEAD</a>
                </div>
                <?php else: ?>
                <div class="checkout-logged-banner" style="background: #faf7f2; border: 1px solid #ede8de; border-radius: 8px; padding: 12px 18px; margin-bottom: 24px; font-size: 13px; color: #4b4f5e; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">

                    <span style="display: flex; align-items: center; gap: 8px;">

                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#E91E63" stroke-width="2"><circle cx="12" cy="7" r="4"></circle><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path></svg>

                        <span>Ordering as: <strong style="color: #1a1a1a;"><?php echo htmlspecialchars($customer['full_name'] ?? ''); ?></strong> (<?php echo htmlspecialchars($customer['email'] ?? ''); ?>)</span>

                    </span>

                    <a href="logout?redirect=checkout" style="color: #E91E63; font-weight: 600; text-decoration: none; font-size: 12px; letter-spacing: 0.04em;">SIGN OUT / SWITCH</a>
                </div>
                <?php endif; ?>


                <div class="checkout-block" id="checkoutAddressSection">

                    <header class="checkout-block__head">

                        <span class="checkout-block__step">01</span>

                        <h2 class="checkout-block__title">Delivery Destination</h2>

                    </header>



                    <!-- SAVED ADDRESSES SELECTOR CARDS -->

                    <?php if (!empty($saved_addresses)): ?>

                        <div class="checkout-saved-addresses" id="checkoutSavedAddresses">

                            <div class="checkout-saved-header">

                                <div>

                                    <span class="checkout-saved-title">Choose from your saved addresses</span>

                                    <p class="checkout-saved-desc">Your royal order will be delivered to the selected address below.</p>

                                </div>

                                <button type="button" class="checkout-new-address-toggle" id="toggleNewAddressBtn">

                                    <span class="btn-icon">+</span>

                                    <span class="btn-text">Deliver to a new address</span>

                                </button>

                            </div>

                            <div class="checkout-saved-grid" id="checkoutSavedGrid">

                                <?php foreach ($saved_addresses as $idx => $sa): 

                                    $is_sel = ($idx === 0);

                                ?>

                                    <div class="checkout-address-card <?php echo $is_sel ? 'is-selected' : ''; ?>"

                                         tabindex="0"

                                         role="radio"

                                         aria-checked="<?php echo $is_sel ? 'true' : 'false'; ?>"

                                         data-id="<?php echo (int)$sa['id']; ?>"

                                         data-name="<?php echo htmlspecialchars($sa['name']); ?>"

                                         data-phone="<?php echo htmlspecialchars($sa['phone']); ?>"

                                         data-street="<?php echo htmlspecialchars($sa['street']); ?>"

                                         data-city="<?php echo htmlspecialchars($sa['city']); ?>"

                                         data-state="<?php echo htmlspecialchars($sa['state']); ?>"

                                         data-pin="<?php echo htmlspecialchars($sa['pincode']); ?>">

                                        <div class="checkout-address-card__radio-indicator">

                                            <span class="checkout-address-card__circle"></span>

                                        </div>

                                        <div class="checkout-address-card__content">

                                            <div class="checkout-address-card__head">

                                                <span class="checkout-address-card__tag"><?php echo htmlspecialchars($sa['tag'] ?: 'RESIDENCE'); ?></span>

                                                <div class="checkout-address-card__badges">

                                                    <?php if (!empty($sa['is_default'])): ?>

                                                        <span class="checkout-address-card__def">DEFAULT</span>

                                                    <?php endif; ?>

                                                    <span class="checkout-address-card__selected-pill">SELECTED</span>

                                                </div>

                                            </div>

                                            <div class="checkout-address-card__name"><?php echo htmlspecialchars($sa['name']); ?></div>

                                            <div class="checkout-address-card__text">

                                                <?php echo htmlspecialchars($sa['street']); ?><br>

                                                <?php echo htmlspecialchars($sa['city']); ?>, <?php echo htmlspecialchars($sa['state']); ?> - <?php echo htmlspecialchars($sa['pincode']); ?>

                                            </div>

                                            <div class="checkout-address-card__phone">📞 <?php echo htmlspecialchars($sa['phone']); ?></div>

                                        </div>

                                    </div>

                                <?php endforeach; ?>

                            </div>

                        </div>

                    <?php endif; ?>



                    <!-- ADDRESS INPUT FORM (Hidden when saved addresses exist, directly visible when none exist) -->

                    <div class="checkout-address-form-wrap <?php echo !empty($saved_addresses) ? 'is-collapsed' : ''; ?>" id="checkoutAddressFormWrap" <?php echo !empty($saved_addresses) ? 'style="display: none;"' : ''; ?>>

                        <?php if (!empty($saved_addresses)): ?>

                            <div class="checkout-new-addr-banner">

                                <div class="checkout-new-addr-banner__title">

                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>

                                    <span>Enter New Delivery Address</span>

                                </div>

                                <button type="button" class="checkout-cancel-new-btn" id="cancelNewAddressBtn">Cancel &amp; use saved address</button>

                            </div>

                        <?php else: ?>

                            <p class="checkout-first-addr-notice">Please enter your delivery destination below for order tracking and dispatch.</p>

                        <?php endif; ?>



                        <div class="checkout-grid" id="checkoutAddressFields">

                            <div class="checkout-field">

                                <label class="checkout-label" for="coName">Full name <span class="checkout-required" aria-hidden="true">*</span></label>

                                <input class="checkout-input" type="text" id="coName" name="name" placeholder="Name of the person receiving the order" autocomplete="name" required value="<?php echo htmlspecialchars($default_addr['name'] ?? $customer['full_name'] ?? ''); ?>">

                            </div>

                            <div class="checkout-field">

                                <label class="checkout-label" for="coPhone">Mobile number <span class="checkout-required" aria-hidden="true">*</span></label>
                                <input class="checkout-input" type="tel" id="coPhone" name="phone" inputmode="tel" maxlength="16" placeholder="10-digit mobile number" autocomplete="tel" required value="<?php echo htmlspecialchars($default_addr['phone'] ?? $customer['phone'] ?? ''); ?>">

                            </div>

                            <div class="checkout-field checkout-field--full">

                                <label class="checkout-label" for="coEmail">Email address <span class="checkout-required" aria-hidden="true">*</span></label>

                                <input class="checkout-input" type="email" id="coEmail" name="email" placeholder="you@example.com" aria-describedby="coEmailHelp" autocomplete="email" required value="<?php echo htmlspecialchars($customer['email'] ?? ''); ?>">
                                <small class="checkout-field-help" id="coEmailHelp">Your order updates and GST invoice will be sent here.</small>

                            </div>

                            <div class="checkout-field checkout-field--full">

                                <label class="checkout-label" for="coAddress">Delivery address <span class="checkout-required" aria-hidden="true">*</span></label>

                                <textarea class="checkout-input checkout-input--area" id="coAddress" name="address" rows="3" placeholder="House / flat number, building, street and nearby landmark" autocomplete="street-address" required><?php echo htmlspecialchars($default_addr['street'] ?? ''); ?></textarea>

                            </div>

                        </div>



                        <!-- CITY, STATE, PIN SEPARATION -->

                        <div class="checkout-grid checkout-grid--3" style="margin-top: 16px;">
                            <div class="checkout-field">
                                <label class="checkout-label" for="coPin">PIN code <span class="checkout-required" aria-hidden="true">*</span></label>
                                <input class="checkout-input" type="text" id="coPin" name="pin" placeholder="6-digit PIN" aria-describedby="coPinStatus" inputmode="numeric" maxlength="6" autocomplete="postal-code" required value="<?php echo htmlspecialchars($default_addr['pincode'] ?? ''); ?>">
                                <small id="coPinStatus" role="status" style="display: block; margin-top: 6px; font-size: 12px; color: #6e707d;"></small>
                            </div>
                            <div class="checkout-field">

                                <label class="checkout-label" for="coCity">City</label>

                                <input class="checkout-input" type="text" id="coCity" name="city" autocomplete="address-level2" required value="<?php echo htmlspecialchars($default_addr['city'] ?? $customer['city'] ?? ''); ?>">

                            </div>

                            <div class="checkout-field">

                                <label class="checkout-label" for="coState">State</label>

                                <select class="checkout-input checkout-state-select" id="coState" name="state" autocomplete="address-level1" required>

                                    <?php echo rk_indian_state_options($default_addr['state'] ?? $customer['state'] ?? 'Rajasthan'); ?>

                                </select>

                            </div>

                        </div>



                        <!-- SAVE TO ADDRESS BOOK OPTION -->
                        <?php if (!$rk_guest): ?>
                        <div class="checkout-save-book-check">

                            <label class="checkout-checkbox-label">

                                <input type="checkbox" name="save_to_book" id="saveToBookCheck" value="1" <?php echo empty($saved_addresses) ? 'checked' : ''; ?>>

                                <span>Save this delivery address to my account address book for future orders</span>
                            </label>
                        </div>
                        <?php endif; ?>
                    </div>

                </div>



                <div class="checkout-block">

                    <header class="checkout-block__head">

                        <span class="checkout-block__step">02</span>

                        <h2 class="checkout-block__title">Finishing &amp; special requests</h2>

                    </header>

                    <p class="checkout-block__note">

                        Complimentary Fall &amp; Piku is applied to every saree before dispatch.

                        Tell us anything else your drape needs.

                    </p>

                    <div class="checkout-field checkout-field--full">

                        <label class="checkout-label" for="coNotes">Notes for the atelier <span class="checkout-optional">optional</span></label>

                        <textarea class="checkout-input checkout-input--area" id="coNotes" name="notes" rows="2" placeholder="Blouse measurements, gift wrapping, delivery timing&hellip;"></textarea>

                    </div>

                </div>



                <div class="checkout-block">

                    <header class="checkout-block__head">

                        <span class="checkout-block__step">03</span>

                        <h2 class="checkout-block__title">Payment Method</h2>

                    </header>



                    <?php if (!$rk_guest): ?>
                    <div style="padding:18px;background:#faf2e5;border:1px solid #ddc5a1;border-radius:10px;margin-bottom:18px">

                        <label><input type="checkbox" name="use_wallet" value="1" id="useWallet" data-balance="<?= $wallet_balance ?>" data-total="<?= (int)round($total*100) ?>" data-online="<?= $cf_available ? '1':'0' ?>" <?= $wallet_balance<=0?'disabled':'' ?>> Use wallet  -  available &#8377; <?= rk_wallet_money($wallet_balance) ?></label>

                        <p id="walletPaymentPreview" aria-live="polite" style="margin:10px 0 0">Apply store credit to this order. <a href="wallet">Wallet history</a></p>
                    </div>
                    <?php endif; ?>
                    <div class="checkout-pay" id="remainingPaymentMethods">

                        <?php $first = true; foreach ($payment_methods as $key => $pm): ?>

                            <label class="checkout-pay__option<?php echo $first ? ' is-selected' : ''; ?>">

                                <input type="radio" name="payment" value="<?php echo htmlspecialchars($key); ?>"

                                       class="checkout-pay__radio"<?php echo $first ? ' checked' : ''; ?>>

                                <span class="checkout-pay__text">

                                    <span class="checkout-pay__label"><?php echo htmlspecialchars($pm['label']); ?></span>

                                    <span class="checkout-pay__note"><?php echo htmlspecialchars($pm['note']); ?></span>

                                </span>

                            </label>

                        <?php $first = false; endforeach; ?>

                    </div>



                    <p class="checkout-secure">

                        Payments are processed securely via our PCI-DSS compliant gateway. We never store credit card or banking credentials.

                        <a href="policies#payments">Payment policy</a>

                    </p>

                </div>



                <p class="checkout-alert" id="checkoutAlert" role="status" hidden></p>



            </form>



            <!-- RIGHT: ORDER SUMMARY -->

            <aside class="checkout__summary" aria-label="Order summary">

                <div class="checkout-summary-card">

                    <h2 class="checkout-summary__title">Your Bag (<?php echo count($order_items); ?>)</h2>



                    <ul class="checkout-summary__items">

                        <?php foreach ($order_items as $item): ?>

                            <li class="checkout-line">

                                <img class="checkout-line__img"

                                     src="<?php echo htmlspecialchars($item['image']); ?>"

                                     alt="<?php echo htmlspecialchars($item['title']); ?>" loading="lazy">

                                <span class="checkout-line__text">

                                    <span class="checkout-line__title">

                                        <?php echo htmlspecialchars($item['title']); ?>

                                    </span>

                                    <span class="checkout-line__meta">

                                        SKU: <?php echo htmlspecialchars($item['sku']); ?> &middot; <?php echo htmlspecialchars($item['color']); ?> &middot; <?php echo htmlspecialchars($item['blouse']); ?>

                                    </span>

                                    <span class="checkout-line__qty">Qty: <?php echo (int) $item['qty']; ?> &bull; <strong style="color: #059669; font-weight: 500;">Fall &amp; Piku Included</strong></span>

                                </span>

                                <span class="checkout-line__price">₹<?php echo number_format($item['unit_price'] * $item['qty']); ?></span>

                            </li>

                        <?php endforeach; ?>

                    </ul>





                    <!-- Coupon: priced by coupon-check, re-checked when the order is placed -->
                    <?php if ($rk_guest): ?>
                    <p style="font-size: 13px; color: #6e707d; margin: 14px 0;">Have a coupon? <a href="login?redirect=checkout">Login</a> to use it.</p>
                    <?php else: ?>
                    <div class="checkout-coupon" id="checkoutCoupon">

                        <input type="hidden" name="coupon_code" id="couponCodeField" form="checkoutForm" value="">

                        <div class="checkout-coupon__entry" id="couponEntry">

                            <label class="checkout-coupon__label" for="couponInput">Have a coupon code?</label>

                            <div class="checkout-coupon__row">

                                <input type="text" id="couponInput" class="checkout-coupon__input" maxlength="30" placeholder="Enter code" autocomplete="off" autocapitalize="characters">

                                <button type="button" class="checkout-coupon__apply" id="couponApply">Apply</button>

                            </div>

                        </div>

                        <div class="checkout-coupon__applied" id="couponApplied" hidden>

                            <span class="checkout-coupon__tag"><span id="couponAppliedCode"></span> applied</span>

                            <button type="button" class="checkout-coupon__remove" id="couponRemove">Remove</button>

                        </div>

                        <p class="checkout-coupon__msg" id="couponMsg" role="status" hidden></p>
                    </div>
                    <?php endif; ?>


                    <div class="checkout-totals">

                        <div class="checkout-total-row">

                            <span>Subtotal</span>

                            <span class="checkout-total-val" id="sumSubtotal">₹<?php echo number_format($subtotal); ?></span>

                        </div>

                        <div class="checkout-total-row checkout-total-row--discount" id="sumDiscountRow" hidden>

                            <span>Coupon discount</span>

                            <span class="checkout-total-val" id="sumDiscount"></span>

                        </div>

                        <div class="checkout-total-row">

                            <span>Complimentary Express Shipping</span>

                            <span class="checkout-total-val checkout-total-val--free">Free</span>

                        </div>

                        <div class="checkout-total-row">

                            <span>Taxes (GST)</span>

                            <span class="checkout-total-val" id="sumTax">₹<?php echo number_format($tax); ?></span>

                        </div>

                        <div class="checkout-total-row checkout-total-row--grand">

                            <span>Total Payable</span>

                            <span class="checkout-total-val" id="sumTotal">₹<?php echo number_format($total); ?></span>

                        </div>

                    </div>



                    <button type="submit" form="checkoutForm" class="checkout-place-btn">Place Order</button>



                    <a class="checkout-back" href="cart">&larr; Back to shopping bag</a>



                    <ul class="checkout-assure">

                        <li>100% quality-checked garments</li>

                        <li>Neatly folded &amp; packed before dispatch</li>

                        <li><a href="policies#shipping">7-day easy exchange &amp; returns</a></li>

                    </ul>

                </div>

            </aside>



        </div>

    </section>



</main>



<script src="https://sdk.cashfree.com/js/v3/cashfree.js"></script>

<script src="assets/js/cashfree-payment.js?v=<?= filemtime(__DIR__ . '/assets/js/cashfree-payment.js') ?>"></script>

<?php include 'includes/footer.php'; ?>

