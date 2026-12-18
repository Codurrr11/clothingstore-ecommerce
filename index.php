<?php
require_once __DIR__ . '/admin/includes/db.php';
require_once __DIR__ . '/includes/seo.php';
$page_title       = 'Clothing Store | Shirts, Pants, T-Shirts & Jackets Online';
$page_description = 'Shop formal shirts, casual shirts, chinos, jeans, cargo pants, t-shirts and jackets from Clothing Store. Secure checkout and fast delivery across India.';
$page_canonical   = '';
$page_image       = 'assets/images/social/clothingstore-home.jpg';
$page_css         = ['assets/css/home-product-sliders.css', 'assets/css/home-about-redesign.css', 'assets/css/home-faq-redesign.css', 'assets/css/home-journal-redesign.css', 'assets/css/home-hero-campaign.css'];
$rk_home_brand    = get_site_settings();
$page_schema      = rk_schema_site(rk_site_logo_url($rk_home_brand['header_logo'] ?? 'assets/images/logo/clothingstore-logo.webp'), $rk_home_brand);
include 'includes/header.php';
?>

<main class="site-main">

    <!-- ==========================================================
         HERO GALLERY
         Showcases seasonal clothing lookbooks and curated menswear.
         ========================================================== -->
    <?php
    /* Hero banners are managed in admin > Home Page > Hero Slider. The bundled
       banners stand in only while that table is still empty, so a fresh install
       never renders an empty carousel. */
    $hero_pdo    = get_db_connection();
    $hero_slides = $hero_pdo
        ? $hero_pdo->query("SELECT `image` FROM `home_hero_slides` ORDER BY `sort_order` ASC, `id` ASC")->fetchAll(PDO::FETCH_COLUMN)
        : [];

    if (empty($hero_slides)) {
        $hero_slides = [
            'assets/images/banners/clothing-banner-1.jpg',
            'assets/images/banners/clothing-banner-2.jpg',
            'assets/images/banners/clothing-banner-3.jpg',
        ];
    }
    $hero_campaigns = require __DIR__ . '/includes/hero-campaigns.php';
    $hero_seen = [];
    $hero_slides = array_values(array_filter($hero_slides, function ($image) use ($hero_campaigns, &$hero_seen) {
        $identity = $hero_campaigns[$image]['sku'] ?? $image;
        if (isset($hero_seen[$identity])) { return false; }
        $hero_seen[$identity] = true;
        return true;
    }));
    ?>
    <section class="hero hero--royal-gallery" id="hero">
        <h1 class="visually-hidden">Clothing Store — Shirts, Pants, T-Shirts &amp; Jackets</h1>
        <div class="hero-slider carousel slide carousel-fade" id="heroSlider"
             data-bs-ride="carousel" data-bs-interval="3000"
             data-bs-pause="hover" data-bs-touch="true">

            <div class="carousel-inner hero-slider__track">
                <?php foreach ($hero_slides as $hero_i => $hero_img): ?>
                    <?php $campaign = $hero_campaigns[$hero_img] ?? null; ?>
                    <div class="carousel-item hero-slider__slide<?php echo $campaign && isset($campaign['title']) ? ' hero-slide--campaign' : ''; ?><?php echo $hero_i === 0 ? ' active' : ''; ?>">
                        <img class="hero__banner"
                             src="<?php echo htmlspecialchars(rk_frontend_image_url($hero_img)); ?>"
                             alt="Clothing Store — seasonal clothing collection, slide <?php echo $hero_i + 1; ?>"
                             loading="<?php echo $hero_i === 0 ? 'eager' : 'lazy'; ?>"
                             decoding="<?php echo $hero_i === 0 ? 'sync' : 'async'; ?>"
                             onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=1600&q=80&auto=format&fit=crop';">
                        <?php if ($campaign && isset($campaign['title'])): ?>
                        <div class="hero-campaign">
                            <span class="hero-campaign__ornament" aria-hidden="true">&#10043;</span>
                            <p class="hero-campaign__eyebrow"><?php echo htmlspecialchars($campaign['eyebrow']); ?></p>
                            <h2><?php echo htmlspecialchars($campaign['title']); ?><em><?php echo htmlspecialchars($campaign['accent']); ?></em></h2>
                            <span class="hero-campaign__rule" aria-hidden="true"></span>
                            <p class="hero-campaign__description"><?php echo htmlspecialchars($campaign['description']); ?></p>
                            <a class="hero-campaign__shop" href="<?php echo htmlspecialchars($campaign['slug']); ?>">Shop now <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <button class="hero-slider__arrow hero-slider__arrow--prev" type="button"
                    data-bs-target="#heroSlider" data-bs-slide="prev" aria-label="Previous slide">
                <?php echo rk_icon('curve-left', 20, 2); ?>
            </button>
            <button class="hero-slider__arrow hero-slider__arrow--next" type="button"
                    data-bs-target="#heroSlider" data-bs-slide="next" aria-label="Next slide">
                <?php echo rk_icon('curve-right', 20, 2); ?>
            </button>

            <div class="hero-slider__dots carousel-indicators">
                <?php foreach ($hero_slides as $hero_i => $hero_img): ?>
                    <button type="button" class="hero-slider__dot<?php echo $hero_i === 0 ? ' active' : ''; ?>"
                            data-bs-target="#heroSlider" data-bs-slide-to="<?php echo $hero_i; ?>"
                            <?php echo $hero_i === 0 ? 'aria-current="true" ' : ''; ?>aria-label="Slide <?php echo $hero_i + 1; ?>"></button>
                <?php endforeach; ?>
            </div>

            <!-- Sleek Minimal Anchor Button -->
            <div class="hero-slider__cta-wrap">
                <a href="#about" class="hero-slider__anchor-btn" aria-label="Explore collection">
                    <span class="hero-slider__anchor-text">EXPLORE COLLECTION</span>
                    <span class="hero-slider__anchor-icon" aria-hidden="true">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="7" y1="17" x2="17" y2="7"></line>
                            <polyline points="7 7 17 7 17 17"></polyline>
                        </svg>
                    </span>
                </a>
            </div>

        </div>
    </section>

<?php
// --------------------------------------------------------------------------
// DYNAMIC FEATURED CATEGORIES (HOMEPAGE SHOWCASE - MAX 5)
// --------------------------------------------------------------------------
$featured_cats_db = [];
try {
    require_once __DIR__ . '/admin/includes/db.php';
    $frontend_pdo = get_db_connection();
    if ($frontend_pdo) {
        $feat_query = $frontend_pdo->query("SELECT * FROM `categories` WHERE `is_featured` = 1 ORDER BY `featured_order` ASC, `id` ASC LIMIT 5");
        $featured_cats_db = $feat_query->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    // Graceful fallback
}

// Fallbacks if fewer than 5 categories are marked as featured
$default_featured_slots = [
    0 => [
        'name'        => 'Shirts',
        'image'       => 'assets/images/products/formal-shirt.jpg',
        'description' => 'Tailored formal, casual, checked and linen shirts for everyday and office wear.',
        'category_key'=> 'shirts'
    ],
    1 => [
        'name'        => 'T-Shirts',
        'image'       => 'assets/images/products/round-neck-tee.jpg',
        'description' => 'Breathable cotton round-neck tees, structured polos, graphic prints and oversized fits.',
        'category_key'=> 't-shirts'
    ],
    2 => [
        'name'        => 'Pants',
        'image'       => 'assets/images/products/pants-collection.jpg',
        'description' => 'Sharp formal trousers, stretch chinos, classic denim jeans and utility cargo pants.',
        'category_key'=> 'pants'
    ],
    3 => [
        'name'        => 'Jackets',
        'image'       => 'assets/images/products/leather-jacket.jpg',
        'description' => 'Layering essentials from denim and bomber jackets to leather and winter coats.',
        'category_key'=> 'jackets'
    ],
    4 => [
        'name'        => 'Combos',
        'image'       => 'assets/images/products/combo-shirt-trousers.jpg',
        'description' => 'Curated two-piece outfit combos pairing shirts, tees, jackets and trousers at value pricing.',
        'category_key'=> 'combos'
    ]
];

$resolve_featured_category = function($index) use ($featured_cats_db, $default_featured_slots) {
    if (isset($featured_cats_db[$index])) {
        $row = $featured_cats_db[$index];
        $img = $row['image'];
        if (!empty($img)) {
            if (preg_match('#^https?://#i', $img)) {
                // External URL: keep as is
            } elseif (file_exists(__DIR__ . '/admin/' . $img)) {
                $img = 'admin/' . $img;
            } elseif (!file_exists(__DIR__ . '/' . $img)) {
                $img = $default_featured_slots[$index]['image'];
            }
        } else {
            $img = $default_featured_slots[$index]['image'];
        }

        return [
            'name'        => $row['name'],
            'image'       => $img,
            'description' => !empty($row['description']) ? $row['description'] : $default_featured_slots[$index]['description'],
            'link'        => !empty($row['slug']) ? rk_category_href($row['slug']) : rk_category_href($default_featured_slots[$index]['category_key'])
        ];
    }
    $def = $default_featured_slots[$index];
    $def['link'] = rk_category_href($def['category_key']);
    return $def;
};

if (!function_exists('rk_split_collection_title')) {
    function rk_split_collection_title($name) {
        $trimmed = trim((string)$name);
        $parts = explode(' ', $trimmed);
        if (count($parts) > 1) {
            $last = array_pop($parts);
            return [implode(' ', $parts), $last];
        }
        return [$trimmed, 'Collection'];
    }
}

$feat_card1 = $resolve_featured_category(0);
$feat_card2 = $resolve_featured_category(1);
$feat_card3 = $resolve_featured_category(2);
$feat_card4 = $resolve_featured_category(3);
$feat_card5 = $resolve_featured_category(4);

list($feat_card3_label, $feat_card3_script) = rk_split_collection_title($feat_card3['name']);
list($feat_card4_label, $feat_card4_script) = rk_split_collection_title($feat_card4['name']);
list($feat_card5_label, $feat_card5_script) = rk_split_collection_title($feat_card5['name']);
?>

    <section class="featured-products" id="featuredProducts" aria-labelledby="featuredCollectionsTitle">
        <div class="featured-products__inner">
            <h2 class="featured-products__heading" id="featuredCollectionsTitle">Featured Collections</h2>
            <div class="featured-products__grid">
                <?php foreach ([$feat_card1, $feat_card2] as $collectionIndex => $collection): ?>
                    <?php $collectionTitleId = 'featuredCollectionTitle' . ($collectionIndex + 1); ?>
                    <article class="featured-products__card">
                        <a class="featured-products__card-link" href="<?= htmlspecialchars($collection['link']) ?>" aria-labelledby="<?= $collectionTitleId ?>">
                            <div class="featured-products__image-container">
                                <div class="framed-image">
                                    <img src="<?= htmlspecialchars($collection['image']) ?>" alt="" loading="lazy" decoding="async">
                                </div>
                            </div>
                            <div class="featured-products__content">
                                <h3 class="featured-products__title" id="<?= $collectionTitleId ?>"><?= htmlspecialchars($collection['name']) ?></h3>
                                <p class="featured-products__desc"><?= htmlspecialchars($collection['description']) ?></p>
                                <span class="featured-products__link">Shop collection <svg class="featured-products__arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg></span>
                            </div>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- SUB-BLOCK 2: Shop By Collection (3 Slots) -->
        <div class="shop-by-collection">
            <div class="shop-by-collection__inner">

                <!-- Section Header -->
                <header class="shop-by-collection__header">
                    <span class="shop-by-collection__eyebrow">SHOP BY</span>
                    <h2 class="shop-by-collection__heading">COLLECTION</h2>
                </header>

                <!-- Grid Layout -->
                <div class="collection-grid">

                    <!-- LEFT COLUMN: Featured Category #3 + Text Block -->
                    <div class="collection-grid__col collection-grid__col--left">
                        <!-- Featured Category #3 Card -->
                        <div class="collection-grid__card collection-grid__card--soft-silk">
                            <div class="collection-grid__image-wrap">
                                <div class="framed-image">
                                    <img src="<?php echo htmlspecialchars($feat_card3['image']); ?>"
                                         alt="<?php echo htmlspecialchars($feat_card3['name']); ?>"
                                         loading="lazy" decoding="async">
                                </div>
                            </div>
                            <div class="collection-grid__overlay">
                                <span class="collection-grid__label"><?php echo htmlspecialchars($feat_card3_label); ?></span>
                                <span class="collection-grid__script"><?php echo htmlspecialchars($feat_card3_script); ?></span>
                            </div>
                            <a href="<?php echo htmlspecialchars($feat_card3['link']); ?>" class="collection-grid__arrow-btn" aria-label="Explore <?php echo htmlspecialchars($feat_card3['name']); ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                    <polyline points="12 5 19 12 12 19"></polyline>
                                </svg>
                            </a>
                        </div>

                        <!-- Text Block below Featured Category #3 -->
                        <div class="collection-grid__info-block">
                            <h3 class="collection-grid__info-heading">
                                THIS SEASON WE EXPLORED THE ESSENTIALS OF MODERN WARDROBE.
                            </h3>
                            <p class="collection-grid__info-text">
                                <?php echo htmlspecialchars($feat_card3['description']); ?>
                            </p>
                            <a href="shop" class="btn-pill">
                                <span>Show More</span>
                                <svg class="btn-pill__icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                    <polyline points="12 5 19 12 12 19"></polyline>
                                </svg>
                            </a>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: Stacked Featured Categories #4 & #5 -->
                    <div class="collection-grid__col collection-grid__col--right">
                        <!-- Featured Category #4 Card -->
                        <div class="collection-grid__card collection-grid__card--kuppadam">
                            <div class="collection-grid__image-wrap">
                                <div class="framed-image">
                                    <img src="<?php echo htmlspecialchars($feat_card4['image']); ?>"
                                         alt="<?php echo htmlspecialchars($feat_card4['name']); ?>"
                                         loading="lazy" decoding="async">
                                </div>
                            </div>
                            <div class="collection-grid__overlay">
                                <span class="collection-grid__label"><?php echo htmlspecialchars($feat_card4_label); ?></span>
                                <span class="collection-grid__script"><?php echo htmlspecialchars($feat_card4_script); ?></span>
                            </div>
                            <a href="<?php echo htmlspecialchars($feat_card4['link']); ?>" class="collection-grid__arrow-btn" aria-label="Explore <?php echo htmlspecialchars($feat_card4['name']); ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                    <polyline points="12 5 19 12 12 19"></polyline>
                                </svg>
                            </a>
                        </div>

                        <!-- Featured Category #5 Card -->
                        <div class="collection-grid__card collection-grid__card--kalanjali">
                            <div class="collection-grid__image-wrap">
                                <div class="framed-image">
                                    <img src="<?php echo htmlspecialchars($feat_card5['image']); ?>"
                                         alt="<?php echo htmlspecialchars($feat_card5['name']); ?>"
                                         loading="lazy" decoding="async">
                                </div>
                            </div>
                            <div class="collection-grid__overlay">
                                <span class="collection-grid__label"><?php echo htmlspecialchars($feat_card5_label); ?></span>
                                <span class="collection-grid__script"><?php echo htmlspecialchars($feat_card5_script); ?></span>
                            </div>
                            <a href="<?php echo htmlspecialchars($feat_card5['link']); ?>" class="collection-grid__arrow-btn" aria-label="Explore <?php echo htmlspecialchars($feat_card5['name']); ?>">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                    <polyline points="12 5 19 12 12 19"></polyline>
                                </svg>
                            </a>
                        </div>
                    </div>

                </div>

            </div>
        </div>

    </section>

    <!-- ==========================================================
         PRODUCT SLIDER SECTIONS (5 REUSABLE INSTANCES)
         ========================================================== -->
    <?php
    if (!function_exists('rk_render_product_slider')) {
        function rk_render_product_slider($section_title, $section_id, $section_bg, $products, $is_instagram = false, $view_all_link = 'shop') {
            $is_instagram  = $is_instagram ?? false;
            $section_bg    = $section_bg ?? '#ffffff';
            $section_id    = $section_id ?? ('product-slider-' . uniqid());
            $is_featured   = ($section_id === 'featured-collection');
            $view_all_link = $view_all_link ?: 'shop';
            $products      = $products ?? [];
            $display_products = $products;
            while (count($products) > 0 && count($display_products) < 12) {
                $display_products = array_merge($display_products, $products);
            }
            ?>
            <?php
            // Short line under each slider heading, keyed by tag slug
            $rk_slider_copy = [
                'new-arrivals'        => ['Just in', 'Fresh shirts, chinos, tees and outerwear added this season.'],
                'featured-collection' => ['Our team\'s picks', 'Standout wardrobe essentials curated for fit and fabric.'],
                'best-sellers'        => ['Customer favourites', 'Our most-loved shirts, trousers, tees and jackets.'],
                'value-combos'        => ['Curated sets', 'Coordinated shirt, tee, jacket and trouser combos at bundled value.'],
            ];
            $rk_badge = ['featured-collection' => 'Featured', 'new-arrivals' => 'New', 'best-sellers' => 'Top pick', 'value-combos' => 'Combo'][$section_id] ?? '';
            [$rk_eyebrow, $rk_sub] = $rk_slider_copy[$section_id] ?? ['Curated for you', ''];
            ?>
            <section class="product-slider-section rk-ps" id="<?php echo htmlspecialchars($section_id); ?>" style="--rk-ps-bg: <?php echo htmlspecialchars($section_bg); ?>;">
                <div class="product-slider-section__inner">
                    <header class="rk-ps__head">
                        <div class="rk-ps__heading">
                            <span class="rk-ps__eyebrow"><?php echo htmlspecialchars($rk_eyebrow); ?></span>
                            <h2 class="rk-ps__title"><?php echo htmlspecialchars($section_title); ?></h2>
                            <?php if ($rk_sub !== ''): ?>
                                <p class="rk-ps__sub"><?php echo htmlspecialchars($rk_sub); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="rk-ps__actions">
                            <button type="button" class="rk-ps__arrow js-swiper-prev" aria-label="Previous products">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>
                            </button>
                            <button type="button" class="rk-ps__arrow js-swiper-next" aria-label="Next products">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
                            </button>
                            <a href="<?php echo htmlspecialchars($view_all_link); ?>" class="rk-ps__all">
                                View all <span class="rk-ps__count"><?php echo count($products); ?></span>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                            </a>
                        </div>
                    </header>
                    <div class="product-slider-wrapper">
                        <div class="swiper product-slider-swiper js-product-swiper">
                            <div class="swiper-wrapper">
                                <?php
                                $user_wishlist_ids = is_customer_logged_in() ? get_customer_wishlist_ids((int)$_SESSION['customer_id']) : [];
                                foreach ($display_products as $item):
                                    $prod_id       = (int)($item['id'] ?? 0);
                                    $title         = $item['title'] ?? '';
                                    $price         = $item['price'] ?? '';
                                    $sale_price    = $item['sale_price'] ?? null;
                                    $image         = $item['image'] ?? 'https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?w=600&q=80&auto=format&fit=crop';
                                    $link          = $item['link'] ?? 'shop';
                                    $cat_name      = $item['category'] ?? '';
                                    $is_wishlisted = in_array($prod_id, $user_wishlist_ids, true);
                                ?>
                                    <div class="swiper-slide">
                                        <article class="product-card rk-pcard">
                                            <div class="rk-pcard__media">
                                                <a href="<?php echo htmlspecialchars($link); ?>" class="rk-pcard__image-link" tabindex="-1" aria-hidden="true">
                                                    <img src="<?php echo htmlspecialchars($image); ?>" alt="<?php echo htmlspecialchars($title); ?>" class="rk-pcard__img" width="600" height="900" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?w=600&q=80&auto=format&fit=crop';">
                                                </a>
                                                <?php if ($rk_badge !== ''): ?>
                                                    <span class="rk-pcard__badge"><?php echo htmlspecialchars($rk_badge); ?></span>
                                                <?php endif; ?>
                                                <button type="button" class="rk-pcard__wish js-wishlist-toggle <?php echo $is_wishlisted ? 'is-active' : ''; ?>" data-product-id="<?php echo $prod_id; ?>" aria-label="<?php echo $is_wishlisted ? 'Remove from wishlist' : 'Add to wishlist'; ?>" aria-pressed="<?php echo $is_wishlisted ? 'true' : 'false'; ?>">
                                                    <svg class="product-card__heart-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"></path>
                                                    </svg>
                                                </button>
                                            </div>
                                            <div class="rk-pcard__body">
                                                <?php if ($cat_name !== ''): ?>
                                                    <span class="rk-pcard__cat"><?php echo htmlspecialchars($cat_name); ?></span>
                                                <?php endif; ?>
                                                <h3 class="rk-pcard__title"><a href="<?php echo htmlspecialchars($link); ?>"><?php echo htmlspecialchars($title); ?></a></h3>
                                                <div class="rk-pcard__foot">
                                                    <div class="rk-pcard__price">
                                                        <?php if ($sale_price): ?>
                                                            <strong><?php echo htmlspecialchars($sale_price); ?></strong>
                                                            <s><?php echo htmlspecialchars($price); ?></s>
                                                        <?php else: ?>
                                                            <strong><?php echo htmlspecialchars($price); ?></strong>
                                                        <?php endif; ?>
                                                    </div>
                                                    <button type="button" class="rk-pcard__cart js-add-cart" data-product-id="<?php echo $prod_id; ?>" aria-label="Add <?php echo htmlspecialchars($title); ?> to cart">
                                                        <svg class="rk-pcard__cart-icon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                                                        <span>Add to Cart</span>
                                                    </button>
                                                </div>
                                            </div>
                                        </article>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="rk-ps__progress js-swiper-progress" aria-hidden="true"></div>
                    </div>
                </div>
            </section>
            <?php
        }
    }

    // ==========================================================
    // DYNAMIC TAG-DRIVEN PRODUCT SLIDERS
    // Only sliders for active database tags with assigned products
    // ==========================================================
    try {
        require_once __DIR__ . '/admin/includes/db.php';
        $slider_pdo = get_db_connection();

        // Preset style & link mappings for known tags
        $slider_style_presets = [
            'new-arrivals'        => ['bg' => '#ffffff', 'is_instagram' => false, 'view_all' => 'shop?sort=newest'],
            'featured-collection' => ['bg' => '#F7F7F9', 'is_instagram' => false, 'view_all' => 'shop'],
            'best-sellers'        => ['bg' => '#F7F7F9', 'is_instagram' => false, 'view_all' => 'shop'],
            'value-combos'        => ['bg' => '#F7F7F9', 'is_instagram' => false, 'view_all' => rk_category_href('combos')],
        ];
        $fallback_bgs = ['#ffffff', '#F7F7F9', '#FDE8EF', '#F7F7F9', '#F7F7F9'];

        // Query all tags that have active products assigned
        $tag_stmt = $slider_pdo->query("
            SELECT t.id, t.name, t.slug, COUNT(pt.product_id) as total_products
            FROM tags t
            INNER JOIN product_tags pt ON t.id = pt.tag_id
            INNER JOIN products p ON pt.product_id = p.id
            WHERE (p.stock_status IS NULL OR p.stock_status != 'archived')
            GROUP BY t.id, t.name, t.slug
            HAVING total_products > 0
            ORDER BY t.id ASC
        ");
        $active_tags = $tag_stmt->fetchAll(PDO::FETCH_ASSOC);

        $prod_stmt = $slider_pdo->prepare("
            SELECT p.id, p.title, p.slug, p.price, p.sale_price, p.primary_image,
                   (SELECT c.name FROM categories c WHERE c.id = p.category_id) AS category_name,
                   (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.id ASC LIMIT 1) as gallery_primary
            FROM products p
            INNER JOIN product_tags pt ON p.id = pt.product_id
            WHERE pt.tag_id = :tag_id
              AND (p.stock_status IS NULL OR p.stock_status != 'archived')
            ORDER BY p.id DESC
            LIMIT 16
        ");

        foreach ($active_tags as $t_index => $tag_row) {
            $tag_slug = $tag_row['slug'];
            $tag_name = $tag_row['name'];

            $prod_stmt->execute([':tag_id' => $tag_row['id']]);
            $assigned_prods = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($assigned_prods)) {
                continue;
            }

            if (isset($slider_style_presets[$tag_slug])) {
                $bg_color      = $slider_style_presets[$tag_slug]['bg'];
                $is_instagram  = $slider_style_presets[$tag_slug]['is_instagram'];
                $view_all_link = $slider_style_presets[$tag_slug]['view_all'];
            } else {
                $bg_color      = $fallback_bgs[$t_index % count($fallback_bgs)];
                $is_instagram  = (stripos($tag_slug, 'instagram') !== false);
                $view_all_link = 'shop';
            }

            $slider_items = [];
            foreach ($assigned_prods as $p) {
                $img = rk_frontend_image_url(!empty($p['gallery_primary']) ? $p['gallery_primary'] : ($p['primary_image'] ?: ''));
                $price_fmt = '₹' . number_format((float)$p['price']);
                $sale_fmt  = (!empty($p['sale_price']) && (float)$p['sale_price'] > 0) ? ('₹' . number_format((float)$p['sale_price'])) : null;
                $link      = !empty($p['slug']) ? $p['slug'] : ('product-details?id=' . $p['id']);

                $slider_items[] = [
                    'id'         => (int)$p['id'],
                    'title'      => $p['title'],
                    'price'      => $price_fmt,
                    'sale_price' => $sale_fmt,
                    'image'      => $img,
                    'link'       => $link,
                    'category'   => (string)($p['category_name'] ?? ''),
                ];
            }

            rk_render_product_slider($tag_name, $tag_slug, $bg_color, $slider_items, $is_instagram, $view_all_link);
        }
    } catch (\Throwable $e) {
        error_log("Dynamic tag sliders error: " . $e->getMessage());
    }
    ?>

    <!-- ==========================================================
         CLIENT TESTIMONIALS SLIDER SECTION
         ========================================================== -->
    <?php
    /* Heading and reviews are managed in admin > Home Page > Testimonials. */
    $testi_pdo  = get_db_connection();
    $testi_head = null;
    $testimonials = [];

    if ($testi_pdo) {
        $testi_head   = $testi_pdo->query("SELECT * FROM `home_testimonials_section` WHERE `id` = 1 LIMIT 1")->fetch();
        $testimonials = $testi_pdo->query("SELECT * FROM `home_testimonials` ORDER BY `sort_order` ASC, `id` ASC")->fetchAll();
    }

    $testi_title    = !empty($testi_head['title']) ? $testi_head['title'] : 'Words of Appreciation';
    $testi_subtitle = !empty($testi_head['subtitle']) ? $testi_head['subtitle'] : '';

    ?>
    <?php if ($testimonials): ?>
    <section class="testimonials" id="testimonials" aria-labelledby="testimonialsTitle">
        <div class="testimonials__inner">
            <header class="testimonials__header">
                <div>
                    <h2 class="testimonials__title" id="testimonialsTitle"><?php echo htmlspecialchars($testi_title); ?></h2>
                    <?php if ($testi_subtitle !== ''): ?>
                        <p class="testimonials__subtitle"><?php echo htmlspecialchars($testi_subtitle); ?></p>
                    <?php endif; ?>
                </div>
                <?php if (count($testimonials) > 1): ?>
                    <div class="testimonials__controls" hidden>
                        <button type="button" class="testimonials__nav-btn testimonials__prev" aria-label="Previous reviews"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></button>
                        <button type="button" class="testimonials__nav-btn testimonials__next" aria-label="Next reviews"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button>
                    </div>
                <?php endif; ?>
            </header>
            <div class="testimonials__slider-wrap">
                <div class="swiper testimonials__swiper js-testimonials-swiper">
                    <div class="swiper-wrapper">
                        <?php foreach ($testimonials as $item): ?>
                            <?php
                                $t_rating = max(1, min(5, (int)$item['rating']));
                                $t_date   = !empty($item['review_date']) ? date('d M Y', strtotime($item['review_date'])) : '';
                            ?>
                            <div class="swiper-slide">
                                <div class="testimonials__card">
                                    <div class="testimonials__user-row">
                                        <div class="testimonials__user-meta">
                                            <h3 class="testimonials__name"><?php echo htmlspecialchars($item['name']); ?></h3>
                                            <span class="testimonials__location"><?php echo htmlspecialchars($item['location']); ?></span>
                                            <div class="testimonials__stars" aria-label="<?php echo $t_rating; ?> out of 5 stars">
                                                <?php for ($s = 0; $s < $t_rating; $s++): ?>
                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="#f59e0b" stroke="none" aria-hidden="true">
                                                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                                                    </svg>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <blockquote class="testimonials__quote">“<?php echo htmlspecialchars($item['quote']); ?>”</blockquote>
                                    <?php if ($t_date !== ''): ?>
                                        <div class="testimonials__card-footer">
                                            <span class="testimonials__date"><?php echo htmlspecialchars($t_date); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- ==========================================================
         HERITAGE & CRAFT JOURNAL — BLOG SLIDER SECTION
         ========================================================== -->
    <?php
    require_once __DIR__ . '/includes/blog-data.php';
    $db_articles   = rk_blog_articles();
    $articles_list = array_slice($db_articles, 0, 8);
    $articles_display = $articles_list;
    ?>
    <?php if (!empty($articles_display)): ?>
    <section class="blog-section" id="blog-journal" aria-labelledby="blogJournalTitle">
        <div class="blog-section__inner">
            <header class="blog-section__header">
                <div class="blog-section__header-left">
                    <span class="blog-section__eyebrow">HERITAGE & CRAFT JOURNAL</span>
                    <h2 class="blog-section__title" id="blogJournalTitle">Style &amp; Wardrobe Journal</h2>
                </div>
                <div class="blog-section__header-right">
                <div class="blog-section__nav-btns">
                        <button type="button" class="blog-section__arrow blog-section__arrow--prev js-blog-prev" aria-label="Previous Articles" aria-controls="blogStories">
                            <?php echo rk_icon('curve-left', 18); ?>
                        </button>
                        <button type="button" class="blog-section__arrow blog-section__arrow--next js-blog-next" aria-label="Next Articles" aria-controls="blogStories">
                            <?php echo rk_icon('curve-right', 18); ?>
                        </button>
                    </div>
                </div>
            </header>
            <div class="swiper blog-section__swiper js-blog-swiper" id="blogStories" role="region" aria-roledescription="carousel" aria-label="Latest journal stories">
                <div class="swiper-wrapper">
                    <?php foreach ($articles_display as $article_index => $article): ?>
                        <?php
                            $art_link    = rk_article_url($article);
                            $art_img     = rk_frontend_image_url($article['image']);
                            $art_summary = !empty($article['content_p1']) ? $article['content_p1'] : ($article['excerpt'] ?? '');
                        ?>
                        <div class="swiper-slide" role="group" aria-roledescription="slide" aria-label="<?php echo ($article_index + 1) . ' of ' . count($articles_display); ?>">
                            <article class="blog-card">
                                <a href="<?php echo htmlspecialchars($art_link); ?>" class="blog-card__image-link">
                                    <div class="blog-card__image-wrapper">
                                        <img src="<?php echo htmlspecialchars($art_img); ?>" alt="<?php echo htmlspecialchars($article['title']); ?>" class="blog-card__img" loading="lazy">
                                    </div>
                                </a>
                                <div class="blog-card__content">
                                    <div class="blog-card__meta">
                                        <span class="blog-card__category"><?php echo htmlspecialchars($article['category']); ?></span>
                                        <span class="blog-card__dot">•</span>
                                        <span class="blog-card__read-time"><?php echo htmlspecialchars($article['read_time']); ?></span>
                                    </div>
                                    <h3 class="blog-card__title">
                                        <a href="<?php echo htmlspecialchars($art_link); ?>">
                                            <?php echo htmlspecialchars($article['title']); ?>
                                        </a>
                                    </h3>
                                    <p class="blog-card__excerpt"><?php echo htmlspecialchars($art_summary); ?></p>
                                    <a href="<?php echo htmlspecialchars($art_link); ?>" class="blog-card__read-more">
                                        <span>Read Story</span>
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <line x1="5" y1="12" x2="19" y2="12"></line>
                                            <polyline points="12 5 19 12 12 19"></polyline>
                                        </svg>
                                    </a>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="blog-section__footer">
                <a href="blog" class="blog-section__view-all-btn">
                    <span>View All Journal Entries</span>
                    <?php echo rk_icon('curve-right', 16); ?>
                </a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- ==========================================================
         TRUST PILLARS — USP STRIP
         ========================================================== -->
    <?php
    $trust_pillars = [
        ['icon' => 'delivery', 'title' => 'Fast Delivery', 'desc' => 'Delivery within 3–5 days'],
        ['icon' => 'payment', 'title' => 'Quick Payment', 'desc' => '100% secure payment'],
        ['icon' => 'support', 'title' => 'Customer Support', 'desc' => 'Support with a quick response'],
        ['icon' => 'quality', 'title' => 'Material Quality', 'desc' => 'Best quality is our motto'],
    ];
    ?>
    <section class="trust-pillars" id="trust-pillars" aria-labelledby="trustPillarsTitle">
        <div class="trust-pillars__inner">
            <div class="trust-pillars__model">
                <img src="<?= htmlspecialchars($feat_card2['image']) ?>" alt="" width="360" height="360" loading="lazy" decoding="async">
            </div>
            <div class="trust-pillars__content">
                <h2 class="trust-pillars__heading" id="trustPillarsTitle">Shop with confidence</h2>
                <ul class="trust-pillars__list">
                    <?php foreach ($trust_pillars as $pillar): ?>
                        <li class="trust-pillars__item">
                            <img class="trust-pillars__icon" src="assets/images/benefits/<?= $pillar['icon'] ?>.png"
                                 data-animated-src="assets/images/benefits/<?= $pillar['icon'] ?>.gif" alt="" width="48" height="48">
                            <div>
                                <h3 class="trust-pillars__title"><?= htmlspecialchars($pillar['title']) ?></h3>
                                <p class="trust-pillars__desc"><?= htmlspecialchars($pillar['desc']) ?></p>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </section>

    <!-- FAQ — kept as the final homepage section, directly above the footer. -->
    <?php
    $faq_pdo  = get_db_connection();
    $faq_head = null;
    $faqs     = [];
    if ($faq_pdo) {
        $faq_head = $faq_pdo->query("SELECT * FROM `home_faq_section` WHERE `id` = 1 LIMIT 1")->fetch();
        $faqs     = $faq_pdo->query("SELECT * FROM `home_faqs` ORDER BY `sort_order` ASC, `id` ASC")->fetchAll();
    }
    $faq_eyebrow  = !empty($faq_head['eyebrow'])  ? $faq_head['eyebrow']  : '';
    $faq_title    = !empty($faq_head['title'])    ? $faq_head['title']    : 'Your questions answered';
    $faq_subtitle = !empty($faq_head['subtitle']) ? $faq_head['subtitle'] : '';
    ?>
    <?php if ($faqs): ?>
    <section class="faq" id="faq">
        <div class="faq__inner">
            <div class="faq__intro">
                <header class="faq__head">
                    <?php if ($faq_eyebrow !== ''): ?>
                        <span class="faq__eyebrow"><?php echo htmlspecialchars($faq_eyebrow); ?></span>
                    <?php endif; ?>
                    <h2 class="faq__title"><?php echo htmlspecialchars($faq_title); ?></h2>
                    <?php if ($faq_subtitle !== ''): ?>
                        <p class="faq__subtitle"><?php echo htmlspecialchars($faq_subtitle); ?></p>
                    <?php endif; ?>
                </header>
                <?php $faq_wa = !empty($site_branding['social_whatsapp']) ? $site_branding['social_whatsapp'] : 'https://wa.me/917737474404'; ?>
                <div class="faq__foot">
                    <p class="faq__foot-title">Still have a question?</p>
                    <p class="faq__foot-text">Message our style team on WhatsApp, or ask for fit &amp; sizing advice before you order.</p>
                    <div class="faq__foot-actions">
                        <a href="<?php echo htmlspecialchars($faq_wa); ?>" target="_blank" rel="noopener noreferrer" class="faq__cta">
                            <span class="faq__cta-icon" aria-hidden="true"><?php echo rk_icon('whatsapp', 17, 1.7); ?></span>
                            <span>Chat with an Expert</span>
                        </a>
                        <a href="policies" class="faq__link">
                            <span>Shipping &amp; returns</span>
                            <span aria-hidden="true"><?php echo rk_icon('arrow-right', 14, 1.7); ?></span>
                        </a>
                    </div>
                </div>
            </div>
            <ul class="faq__accordion">
                <?php foreach ($faqs as $index => $faq): ?>
                    <li class="faq__item<?php echo $index === 0 ? ' is-open' : ''; ?>">
                        <h3 class="faq__question">
                            <button type="button" class="faq__button" id="faq-button-<?php echo $index; ?>" aria-expanded="<?php echo $index === 0 ? 'true' : 'false'; ?>" aria-controls="faq-panel-<?php echo $index; ?>">
                                <span class="faq__index" aria-hidden="true"><?php echo str_pad($index + 1, 2, '0', STR_PAD_LEFT); ?></span>
                                <span class="faq__question-text"><?php echo htmlspecialchars($faq['question']); ?></span>
                                <span class="faq__toggle" aria-hidden="true"></span>
                            </button>
                        </h3>
                        <div class="faq__answer-panel" id="faq-panel-<?php echo $index; ?>" role="region" aria-labelledby="faq-button-<?php echo $index; ?>">
                            <div class="faq__answer-content"><p><?php echo nl2br(htmlspecialchars(trim($faq['answer']))); ?></p></div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>
    <?php endif; ?>

</main>

<?php include 'includes/footer.php'; ?>
