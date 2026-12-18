<?php
/**
 * CLOTHING STORE — SHOPPING BAG (CART)
 * Dynamic customer cart persisted via MySQL database.
 */

$page_title = 'Shopping Bag | Clothing Store Luxury Handwoven Silks';
$page_robots = 'noindex,follow';
$page_css   = ['assets/css/shop.css'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/products-data.php';

$is_logged = is_customer_logged_in();
$cart_items = [];
$cart_subtotal = 0;
$cart_tax_exact = 0.0;
require_once __DIR__ . '/includes/inventory.php';

$pdo = get_db_connection();
if ($pdo) {
    if ($is_logged) {
        $cid = (int)$_SESSION['customer_id'];
        $stmt = $pdo->prepare("
            SELECT 
                cc.*,
                p.title,
                p.sku,
                p.price AS db_price,
                p.sale_price AS db_sale_price,
                p.primary_image AS db_image,
                p.gst_percent,
                p.category_id,
                c.name AS category_name,
                c.slug AS category_slug,
                p.slug AS db_slug
            FROM `customer_cart` cc
            LEFT JOIN `products` p ON p.id = cc.product_id
            LEFT JOIN `categories` c ON c.id = p.category_id
            WHERE cc.customer_id = :cid
            ORDER BY cc.id DESC
        ");
        $stmt->execute([':cid' => $cid]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $rows = rk_guest_cart_rows($pdo);
    }

        foreach ($rows as $r) {
            $pid = (int)$r['product_id'];
            $prod = rk_find_product($shop_products, $pid);

            $unit_price = 0.0;
            $mrp_price  = null;

            // Determine price: database fields first, then static products array
            if (!empty($r['db_sale_price']) && (float)$r['db_sale_price'] > 0) {
                $unit_price = (float)$r['db_sale_price'];
                $mrp_price  = (!empty($r['db_price']) && (float)$r['db_price'] > $unit_price) ? (float)$r['db_price'] : null;
            } elseif (!empty($r['db_price']) && (float)$r['db_price'] > 0) {
                $unit_price = (float)$r['db_price'];
            } elseif ($prod) {
                if (!empty($prod['sale_price_value']) && (float)$prod['sale_price_value'] > 0) {
                    $unit_price = (float)$prod['sale_price_value'];
                    $mrp_price  = (!empty($prod['original_price']) && (float)$prod['original_price'] > $unit_price) ? (float)$prod['original_price'] : null;
                } elseif (!empty($prod['price_value']) && (float)$prod['price_value'] > 0) {
                    $unit_price = (float)$prod['price_value'];
                    $mrp_price  = (!empty($prod['original_price']) && (float)$prod['original_price'] > $unit_price) ? (float)$prod['original_price'] : null;
                } else {
                    $unit_price = (float)preg_replace('/[^\d.]/', '', (string)($prod['sale_price'] ?: $prod['price']));
                    $raw_mrp    = !empty($prod['sale_price']) ? (float)preg_replace('/[^\d.]/', '', (string)$prod['price']) : null;
                    $mrp_price  = ($raw_mrp && $raw_mrp > $unit_price) ? $raw_mrp : null;
                }
            }

            $p_title = $r['title'] ?? ($prod['title'] ?? 'Clothing Store Product');
            $p_slug  = !empty($r['db_slug']) ? $r['db_slug'] : ($prod['slug'] ?? ('product-details?id=' . $pid));
            $p_image = !empty($r['db_image']) ? rk_frontend_image_url($r['db_image']) : ($prod['image'] ?? 'assets/images/placeholder.jpg');
            $p_cat   = !empty($r['category_name']) ? $r['category_name'] : ($prod['category_label'] ?? 'Handwoven Silk');
            $p_link  = !empty($p_slug) ? $p_slug : ('product-details?id=' . $pid);

            $qty = max(1, (int)$r['quantity']);
            $cart_subtotal += ($unit_price * $qty);
            $gst_rate = rk_product_gst_rate($r);
            $cart_tax_exact += rk_gst_amount($unit_price * $qty, $gst_rate);

            $cart_items[] = [
                'cart_id'    => (int)$r['id'],
                'product_id' => $pid,
                'product'    => [
                    'id'    => $pid,
                    'title' => $p_title,
                    'link'  => $p_link,
                    'image' => $p_image,
                    'slug'  => $p_slug,
                ],
                'tag'        => strtoupper($p_cat),
                'color'      => $r['color'] ?: (($prod['color_label'] ?? '') ?: 'Royal Gold'),
                'blouse'     => $r['blouse'] ?: 'Unstitched Included',
                'qty'        => $qty,
                'unit_price' => $unit_price,
                'mrp_price'  => $mrp_price,
                'gst_rate'   => $gst_rate,
            ];
        }
}

// GST per product at its own rate, as charged at checkout
$cart_tax = round($cart_tax_exact);
$cart_final = $cart_subtotal + $cart_tax;
$total_qty = array_sum(array_column($cart_items, 'qty'));
?>

<main class="cart-page">

    <!-- BREADCRUMBS -->
    <div class="cart-header-bar">
        <nav class="cart-crumbs" aria-label="Breadcrumb navigation">
            <a href="index">HOME</a>
            <span>/</span>
            <span>BAG</span>
        </nav>
    </div>

    <!-- MAIN CART SECTION -->
    <section class="cart-layout">
        <div class="cart-grid">

            <!-- LEFT COLUMN: CART ITEMS LIST -->
            <div class="cart-items-column">
                <div class="cart-items-head">
                    <h1 class="cart-items-title">
                        SHOPPING BAG 
                        <span class="cart-items-count" id="cartItemBadge"><?php echo sprintf('%02d', $total_qty); ?></span>
                    </h1>
                    <?php if (!empty($cart_items)): ?>
                        <button type="button" class="cart-clear-btn" id="cartClearAll">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="3 6 5 6 21 6"></polyline>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                <line x1="10" y1="11" x2="10" y2="17"></line>
                                <line x1="14" y1="11" x2="14" y2="17"></line>
                            </svg>
                            DELETE ALL
                        </button>
                    <?php endif; ?>
                </div>

                <!-- GUEST NOT LOGGED IN STATE -->
                <?php if (!$is_logged && empty($cart_items)): ?>
                    <div class="cart-empty-state" style="padding: 60px 20px; text-align: center; background: #fff; border: 1px solid #ebe5dc; border-radius: 8px;">
                        <div style="width: 56px; height: 56px; margin: 0 auto 18px; border-radius: 50%; background: #fbf8f3; display: flex; align-items: center; justify-content: center; color: var(--color-maroon, #E91E63);">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                        </div>
                        <h2 style="font-family: var(--font-heading); font-size: 22px; color: #1c1d22; margin-bottom: 8px; font-weight: 500;">Your bag is empty</h2>
                        <p style="color: #6e707d; font-size: 14px; max-width: 440px; margin: 0 auto 24px;">Add a saree to get started, or sign in to see the bag saved on your account.</p>
                        <div style="display: flex; gap: 14px; justify-content: center; flex-wrap: wrap;">
                            <a href="login?redirect=cart" class="cart-btn-primary" style="max-width: 220px;">SIGN IN / REGISTER</a>
                            <a href="shop" class="cart-btn-primary" style="max-width: 220px; background: transparent; color: #1c1d22; border: 1px solid #c5a059;">EXPLORE SAREES</a>
                        </div>
                    </div>

                <!-- LOGGED IN BUT EMPTY STATE -->
                <?php elseif (empty($cart_items)): ?>
                    <div class="cart-empty-state" id="cartEmptyState" style="padding: 60px 20px; text-align: center; background: #fff; border: 1px solid #ebe5dc; border-radius: 8px;">
                        <div style="width: 56px; height: 56px; margin: 0 auto 18px; border-radius: 50%; background: #fbf8f3; display: flex; align-items: center; justify-content: center; color: #bba27e;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                        </div>
                        <h2 style="font-family: var(--font-heading); font-size: 22px; color: #1c1d22; margin-bottom: 8px; font-weight: 500;">Your Shopping Bag is Empty</h2>
                        <p style="color: #6e707d; font-size: 14px; max-width: 440px; margin: 0 auto 24px;">Discover our handwoven silk collections crafted by master artisans across India.</p>
                        <a href="shop" class="cart-btn-primary" style="max-width: 280px; margin: 0 auto;">EXPLORE SAREE CATALOGUE</a>
                    </div>

                <!-- HAS ITEMS -->
                <?php else: ?>
                    <!-- CART ITEMS CONTAINER -->
                    <div class="cart-items-list" id="cartItemsList">
                        <?php foreach ($cart_items as $item): 
                            $p = $item['product'];
                            $item_total = $item['unit_price'] * $item['qty'];
                        ?>
                        <div class="cart-item-row" data-cart-id="<?php echo $item['cart_id']; ?>" data-product-id="<?php echo $item['product_id']; ?>" data-unit-price="<?php echo $item['unit_price']; ?>" data-gst-rate="<?php echo $item['gst_rate']; ?>"<?php if ($item['mrp_price']): ?> data-mrp-price="<?php echo $item['mrp_price']; ?>"<?php endif; ?>>
                            <input type="checkbox" class="cart-item-checkbox" checked aria-label="Select <?php echo htmlspecialchars($p['title']); ?>">
                            
                            <a href="<?php echo htmlspecialchars($p['link']); ?>" class="cart-item-thumb">
                                <img src="<?php echo htmlspecialchars($p['image']); ?>" alt="<?php echo htmlspecialchars($p['title']); ?>" class="cart-item-img" loading="lazy">
                            </a>

                            <div class="cart-item-details">
                                <span class="cart-item-tag"><?php echo htmlspecialchars($item['tag']); ?></span>
                                <a href="<?php echo htmlspecialchars($p['link']); ?>" class="cart-item-name"><?php echo htmlspecialchars($p['title']); ?></a>
                                <div class="cart-item-specs">
                                    <span>Color: <strong><?php echo htmlspecialchars($item['color']); ?></strong></span>
                                    <span>•</span>
                                    <span>Option: <strong><?php echo htmlspecialchars($item['blouse']); ?></strong></span>
                                </div>
                            </div>

                            <div class="cart-item-right">
                                <div class="cart-item-price">
                                    <?php if ($item['mrp_price']): ?>
                                        <span class="cart-item-price--original">₹<?php echo number_format($item['mrp_price'] * $item['qty']); ?></span>
                                    <?php endif; ?>
                                    <span class="cart-item-price-current">₹<?php echo number_format($item_total); ?></span>
                                </div>

                                <div class="cart-item-controls">
                                    <button type="button" class="cart-icon-btn cart-remove-item" title="Remove Item" aria-label="Remove Item">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="3 6 5 6 21 6"></polyline>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                        </svg>
                                    </button>
                                    <button type="button" class="cart-icon-btn cart-wishlist-item" title="Save for Later" aria-label="Save for Later">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                        </svg>
                                    </button>
                                    <div class="cart-qty-selector">
                                        <button type="button" class="cart-qty-btn cart-qty-minus" aria-label="Decrease Quantity">−</button>
                                        <span class="cart-qty-num"><?php echo sprintf('%02d', $item['qty']); ?></span>
                                        <button type="button" class="cart-qty-btn cart-qty-plus" aria-label="Increase Quantity">+</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- EMPTY STATE CONTAINER (TOGGLED VIA JS WHEN ALL CARDS REMOVED) -->
                    <div class="cart-empty-state" id="cartEmptyState" style="display: none; padding: 60px 20px; text-align: center; background: #fff; border: 1px solid #ebe5dc; border-radius: 8px;">
                        <div style="width: 56px; height: 56px; margin: 0 auto 18px; border-radius: 50%; background: #fbf8f3; display: flex; align-items: center; justify-content: center; color: #bba27e;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                        </div>
                        <h2 style="font-family: var(--font-heading); font-size: 22px; color: #1c1d22; margin-bottom: 8px; font-weight: 500;">Your Shopping Bag is Empty</h2>
                        <p style="color: #6e707d; font-size: 14px; max-width: 440px; margin: 0 auto 24px;">Discover our handwoven silk collections crafted by master artisans across India.</p>
                        <a href="shop" class="cart-btn-primary" style="max-width: 280px; margin: 0 auto;">EXPLORE SAREE CATALOGUE</a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- RIGHT COLUMN: ORDER SUMMARY CARD -->
            <div class="cart-summary-column">
                <h2 class="cart-summary-title">SUMMARY</h2>

                <div class="cart-summary-card">
                    <div class="cart-summary-rows">
                        <div class="cart-summary-row">
                            <span>Total items</span>
                            <span class="cart-summary-val" id="summaryTotalItems"><?php echo sprintf('%02d Items', $total_qty); ?></span>
                        </div>
                        <div class="cart-summary-row">
                            <span>Sub total</span>
                            <span class="cart-summary-val" id="summarySubtotal">₹<?php echo number_format($cart_subtotal); ?></span>
                        </div>
                        <div class="cart-summary-row">
                            <span>Est. Delivery</span>
                            <span class="cart-summary-val cart-summary-val--free">FREE</span>
                        </div>
                        <div class="cart-summary-row">
                            <span>Taxes (GST)</span>
                            <span class="cart-summary-val cart-summary-val--tax" id="summaryTaxes">+₹<?php echo number_format($cart_tax); ?></span>
                        </div>
                        <div class="cart-summary-row cart-summary-row--total">
                            <span>Final payment</span>
                            <span class="cart-summary-val" id="summaryFinalTotal">₹<?php echo number_format($cart_final); ?></span>
                        </div>
                    </div>

                    <!-- CHECKOUT BUTTON -->
                    <div class="cart-checkout-btns" style="<?php echo empty($cart_items) ? 'opacity: 0.5; pointer-events: none;' : ''; ?>">
                        <a href="checkout" class="cart-btn-primary">
                            PROCEED TO CHECKOUT
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </section>

</main>

<script src="assets/js/cart.js?v=<?php echo rk_asset_v('assets/js/cart.js'); ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
