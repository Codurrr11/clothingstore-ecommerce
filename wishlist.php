<?php
/**
 * CLOTHING STORE — LUXURY WISHLIST
 * Real-time customer wishlist view, empty state, and recommended sarees.
 */

$page_title = 'My Wishlist | Clothing Store Luxury Handwoven Silks';
$page_robots = 'noindex,follow';
$page_css   = ['assets/css/shop.css'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/products-data.php';

$is_logged = is_customer_logged_in();
$wishlist_products = [];

if ($is_logged) {
    $cid = (int)$_SESSION['customer_id'];
    $pdo = get_db_connection();
    if ($pdo) {
        $stmt = $pdo->prepare("SELECT `product_id`, `created_at` FROM `customer_wishlist` WHERE `customer_id` = :cid ORDER BY `id` DESC");
        $stmt->execute([':cid' => $cid]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $r) {
            $pid = (int)$r['product_id'];
            $prod = rk_find_product($shop_products, $pid);
            if ($prod) {
                $discount_label = null;
                $sale_val = !empty($prod['sale_price_value']) ? (float)$prod['sale_price_value'] : (float)preg_replace('/[^\d.]/', '', (string)($prod['sale_price'] ?? ''));
                $orig_val = !empty($prod['original_price']) ? (float)$prod['original_price'] : (float)preg_replace('/[^\d.]/', '', (string)($prod['price'] ?? ''));
                if ($sale_val > 0 && $orig_val > $sale_val) {
                    $pct = round((($orig_val - $sale_val) / $orig_val) * 100);
                    $discount_label = '-' . $pct . '%';
                }
                $wishlist_products[] = [
                    'id'       => $pid,
                    'product'  => $prod,
                    'discount' => $discount_label,
                ];
            }
        }
    }
}

// Recommended Items ("Just For You" - Curated 4 items)
$just_for_you_products = [];
if (!empty($shop_products)) {
    $picks = array_slice($shop_products, 0, 4);
    foreach ($picks as $p) {
        $just_for_you_products[] = [
            'product' => $p,
            'badge'   => $p['badge'] ?? null,
            'rating'  => '4.9',
            'reviews' => 45 + ($p['id'] * 7) % 50,
        ];
    }
}
?>

<main class="wishlist-page">

    <!-- BREADCRUMBS -->
    <div class="wishlist-header-bar">
        <nav class="wishlist-crumbs" aria-label="Breadcrumb navigation">
            <a href="index">HOME</a>
            <span>/</span>
            <span>WISHLIST</span>
        </nav>
    </div>

    <div class="wishlist-container">

        <!-- SECTION 1: MY WISHLIST -->
        <section class="wishlist-section">
            <div class="wishlist-sec-head">
                <h1 class="wishlist-sec-title">
                    Wishlist <span class="wishlist-count" id="wishlistTotalCount">(<?php echo count($wishlist_products); ?>)</span>
                </h1>
                <?php if (!empty($wishlist_products)): ?>
                    <button type="button" class="wishlist-btn-outline" id="moveAllToBagBtn">
                        Move All To Bag
                    </button>
                <?php endif; ?>
            </div>

            <!-- GUEST NOT LOGGED IN STATE -->
            <?php if (!$is_logged): ?>
                <div class="wishlist-empty-state" style="padding: 60px 20px; text-align: center; background: #fff; border: 1px solid #ebe5dc; border-radius: 8px;">
                    <div style="width: 56px; height: 56px; margin: 0 auto 18px; border-radius: 50%; background: #fbf8f3; display: flex; align-items: center; justify-content: center; color: var(--color-maroon, #E91E63);">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
                    </div>
                    <h2 style="font-family: var(--font-heading); font-size: 22px; color: #1c1d22; margin-bottom: 8px; font-weight: 500;">Sign in to view your wishlist</h2>
                    <p style="color: #6e707d; font-size: 14px; max-width: 440px; margin: 0 auto 24px;">Your saved sarees and royal favorites will be stored permanently in your account across all your devices.</p>
                    <div style="display: flex; gap: 14px; justify-content: center; flex-wrap: wrap;">
                        <a href="login?redirect=wishlist" class="wishlist-btn-outline" style="background: var(--color-maroon, #E91E63); color: #fff; border-color: var(--color-maroon, #E91E63);">SIGN IN / REGISTER</a>
                        <a href="shop" class="wishlist-btn-outline">EXPLORE COLLECTION</a>
                    </div>
                </div>

            <!-- LOGGED IN BUT EMPTY STATE -->
            <?php elseif (empty($wishlist_products)): ?>
                <div class="wishlist-empty-state" id="wishlistEmptyState" style="padding: 60px 20px; text-align: center; background: #fff; border: 1px solid #ebe5dc; border-radius: 8px;">
                    <div style="width: 56px; height: 56px; margin: 0 auto 18px; border-radius: 50%; background: #fbf8f3; display: flex; align-items: center; justify-content: center; color: #bba27e;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
                    </div>
                    <h2 style="font-family: var(--font-heading); font-size: 22px; color: #1c1d22; margin-bottom: 8px; font-weight: 500;">Your Wishlist is Empty</h2>
                    <p style="color: #6e707d; font-size: 14px; max-width: 440px; margin: 0 auto 24px;">Explore our silk, pattu, chanderi and cotton sarees and tap the heart icon on any card to save your favorites.</p>
                    <a href="shop" class="wishlist-btn-outline" style="display: inline-flex; background: var(--color-maroon, #E91E63); color: #fff; border-color: var(--color-maroon, #E91E63);">EXPLORE SAREES</a>
                </div>

            <!-- HAS WISHLIST ITEMS -->
            <?php else: ?>
                <!-- WISHLIST CARDS GRID -->
                <div class="wishlist-grid" id="wishlistGrid">
                    <?php foreach ($wishlist_products as $item): 
                        $p = $item['product'];
                        $display_price = $p['sale_price'] ? $p['sale_price'] : $p['price'];
                    ?>
                    <div class="wishlist-card" data-id="<?php echo $p['id']; ?>">
                        <div class="wishlist-card__img-box">
                            <?php if ($item['discount']): ?>
                                <span class="wishlist-card__badge"><?php echo htmlspecialchars($item['discount']); ?></span>
                            <?php endif; ?>

                            <button type="button" class="wishlist-card__icon-btn wishlist-remove-item" title="Remove from Wishlist" aria-label="Remove item">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="3 6 5 6 21 6"></polyline>
                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                </svg>
                            </button>

                            <a href="<?php echo htmlspecialchars($p['link']); ?>" class="wishlist-card__img-link">
                                <img src="<?php echo htmlspecialchars($p['image']); ?>" alt="<?php echo htmlspecialchars($p['title']); ?>" class="wishlist-card__img" loading="lazy">
                            </a>

                            <button type="button" class="wishlist-card__add-bar wishlist-add-to-cart" data-title="<?php echo htmlspecialchars($p['title']); ?>">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="9" cy="21" r="1"></circle>
                                    <circle cx="20" cy="21" r="1"></circle>
                                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                </svg>
                                Add To Cart
                            </button>
                        </div>

                        <div class="wishlist-card__info">
                            <a href="<?php echo htmlspecialchars($p['link']); ?>" class="wishlist-card__title"><?php echo htmlspecialchars($p['title']); ?></a>
                            <div class="wishlist-card__price-row">
                                <span class="wishlist-card__price"><?php echo htmlspecialchars($display_price); ?></span>
                                <?php if ($p['sale_price']): ?>
                                    <span class="wishlist-card__price--mrp"><?php echo htmlspecialchars($p['price']); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- EMPTY STATE CONTAINER (TOGGLED VIA JS WHEN ALL CARDS REMOVED) -->
                <div class="wishlist-empty-state" id="wishlistEmptyState" style="display: none; padding: 60px 20px; text-align: center; background: #fff; border: 1px solid #ebe5dc; border-radius: 8px;">
                    <div style="width: 56px; height: 56px; margin: 0 auto 18px; border-radius: 50%; background: #fbf8f3; display: flex; align-items: center; justify-content: center; color: #bba27e;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
                    </div>
                    <h2 style="font-family: var(--font-heading); font-size: 22px; color: #1c1d22; margin-bottom: 8px; font-weight: 500;">Your Wishlist is Empty</h2>
                    <p style="color: #6e707d; font-size: 14px; max-width: 440px; margin: 0 auto 24px;">Explore our silk, pattu, chanderi and cotton sarees and tap the heart icon on any card to save your favorites.</p>
                    <a href="shop" class="wishlist-btn-outline" style="display: inline-flex; background: var(--color-maroon, #E91E63); color: #fff; border-color: var(--color-maroon, #E91E63);">EXPLORE SAREES</a>
                </div>
            <?php endif; ?>
        </section>

        <!-- SECTION 2: JUST FOR YOU (RECOMMENDED SAREES) -->
        <?php if (!empty($just_for_you_products)): ?>
        <section class="wishlist-section" style="margin-top: 50px;">
            <div class="wishlist-sec-head">
                <div class="d-flex align-items-center gap-3">
                    <span class="wishlist-sec-title__accent"></span>
                    <h2 class="wishlist-sec-title">Just For You</h2>
                </div>
                <a href="shop" class="wishlist-btn-outline">
                    See All
                </a>
            </div>

            <!-- RECOMMENDED CARDS GRID -->
            <div class="wishlist-grid">
                <?php foreach ($just_for_you_products as $rec): 
                    $p = $rec['product'];
                    $display_price = $p['sale_price'] ? $p['sale_price'] : $p['price'];
                ?>
                <div class="wishlist-card" data-id="<?php echo $p['id']; ?>">
                    <div class="wishlist-card__img-box">
                        <?php if ($rec['badge']): ?>
                            <span class="wishlist-card__badge <?php echo $rec['badge'] === 'NEW' ? 'wishlist-card__badge--new' : ''; ?>">
                                <?php echo htmlspecialchars($rec['badge']); ?>
                            </span>
                        <?php endif; ?>

                        <button type="button" class="wishlist-card__icon-btn js-wishlist-toggle" data-product-id="<?php echo (int)$p['id']; ?>" title="Add to Wishlist" aria-label="Add to Wishlist">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"></path>
                            </svg>
                        </button>

                        <a href="<?php echo htmlspecialchars($p['link']); ?>" class="wishlist-card__img-link">
                            <img src="<?php echo htmlspecialchars($p['image']); ?>" alt="<?php echo htmlspecialchars($p['title']); ?>" class="wishlist-card__img" loading="lazy">
                        </a>

                        <button type="button" class="wishlist-card__add-bar wishlist-add-to-cart" data-title="<?php echo htmlspecialchars($p['title']); ?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="9" cy="21" r="1"></circle>
                                <circle cx="20" cy="21" r="1"></circle>
                                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                            </svg>
                            Add To Cart
                        </button>
                    </div>

                    <div class="wishlist-card__info">
                        <a href="<?php echo htmlspecialchars($p['link']); ?>" class="wishlist-card__title"><?php echo htmlspecialchars($p['title']); ?></a>
                        <div class="wishlist-card__price-row">
                            <span class="wishlist-card__price"><?php echo htmlspecialchars($display_price); ?></span>
                            <?php if ($p['sale_price']): ?>
                                <span class="wishlist-card__price--mrp"><?php echo htmlspecialchars($p['price']); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="wishlist-card__rating">
                            ★★★★★
                            <span class="wishlist-card__rating-count">(<?php echo $rec['reviews']; ?>)</span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

    </div>

</main>

<!-- TOAST NOTIFICATION -->
<div class="wishlist-toast" id="wishlistToast"></div>

<script src="assets/js/wishlist.js?v=<?php echo rk_asset_v('assets/js/wishlist.js'); ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
