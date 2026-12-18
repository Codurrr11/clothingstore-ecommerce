<?php require_once __DIR__ . '/auth.php'; require_once __DIR__ . '/html-output.php'; rk_html_output_start(); ?>
<?php require_once __DIR__ . '/icons.php'; ?>
<?php /* Journal data: the footer and the homepage cards build article URLs from it */ ?>
<?php require_once __DIR__ . '/blog-data.php'; ?>
<?php require_once __DIR__ . '/mega-menu.php'; ?>
<?php require_once __DIR__ . '/seo.php'; ?>
<?php 
$site_branding = get_site_settings();
$header_logo_src = rk_site_logo_url($site_branding['header_logo'] ?? 'assets/images/logo/clothingstore-logo.webp');
$favicon_src     = rk_site_logo_url($site_branding['favicon'] ?? 'assets/images/logo/clothingstore-favicon.ico');
$rk_seo_defaults = rk_seo_page_defaults();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="rk-csrf" content="<?php echo htmlspecialchars(get_customer_csrf_token()); ?>">
<?php if (!empty($rk_base_href)): ?>
    <base href="<?php echo htmlspecialchars($rk_base_href); ?>">
<?php endif; ?>
<?php rk_seo_head([
    'title'       => $page_title ?? 'Clothing Store | Shirts, Pants, T-Shirts & Jackets',
    'description' => $page_description ?? $rk_seo_defaults['description'],
    'canonical'   => $page_canonical ?? null,
    'robots'      => $page_robots ?? $rk_seo_defaults['robots'],
    'image'       => $page_image ?? '',
    'og_type'     => $page_og_type ?? 'website',
    'schema'      => $page_schema ?? [],
]); ?>
    <link rel="icon" href="<?php echo htmlspecialchars($favicon_src); ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300..700&family=Satisfy&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <link rel="stylesheet" href="assets/css/core.css?v=<?php echo rk_asset_v('assets/css/core.css'); ?>">
    <link rel="stylesheet" href="assets/css/footer.css?v=<?= rk_asset_v('assets/css/footer.css') ?>">
<?php if (!empty($page_css)): foreach ((array) $page_css as $rk_css): ?>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($rk_css); ?>?v=<?php echo rk_asset_v($rk_css); ?>">
<?php endforeach; endif; ?>
    <link rel="stylesheet" href="assets/css/theme.css?v=<?php echo rk_asset_v('assets/css/theme.css'); ?>">
</head>
<body>
<?php rk_render_mobile_drawer($mega_menus); ?>

<header class="site-header" id="siteHeader">

    <!-- ROW 1 — Announcement Bar (Dynamic Storefront Offer Slider) -->
    <?php
    $announcement_offers = function_exists('get_header_offers') ? get_header_offers() : [];
    if (empty($announcement_offers)) {
        $announcement_offers = [
            ['icon' => '✨', 'text' => 'NEW SEASON ARRIVALS — SHARP SHIRTS, CHINOS & OUTERWEAR', 'link_url' => 'shop'],
            ['icon' => '🚚', 'text' => 'FREE EXPRESS SHIPPING ACROSS INDIA ON ORDERS ABOVE ₹1,499', 'link_url' => 'shop'],
            ['icon' => '🏷️', 'text' => 'FLAT 15% OFF ON FORMAL SHIRTS & TROUSERS COMBO', 'link_url' => 'shirts']
        ];
    }
    ?>
    <div class="header-announcement" id="headerAnnouncement">
        <div class="header-announcement__inner">
            <div class="header-announcement__slider carousel slide carousel-fade" id="announcementSlider" data-bs-ride="carousel" data-bs-interval="2800">
                <div class="carousel-inner">
                    <?php foreach ($announcement_offers as $idx => $offer): ?>
                        <div class="carousel-item <?php echo $idx === 0 ? 'active' : ''; ?>">
                            <span class="header-announcement__offer-text">
                                <?php if (!empty($offer['link_url'])): ?>
                                    <a href="<?php echo htmlspecialchars($offer['link_url']); ?>" style="color: inherit; text-decoration: none;">
                                        <?php if (!empty($offer['icon'])): echo htmlspecialchars($offer['icon']) . ' '; endif; ?>
                                        <?php echo htmlspecialchars($offer['text']); ?>
                                    </a>
                                <?php else: ?>
                                    <?php if (!empty($offer['icon'])): echo htmlspecialchars($offer['icon']) . ' '; endif; ?>
                                    <?php echo htmlspecialchars($offer['text']); ?>
                                <?php endif; ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ROW 2 — Logo Strip (Sober Minimal Ivory Ground) -->
    <div class="header-logo-strip">
        <div class="header-logo-strip__inner">

            <div class="header-logo-strip__side header-logo-strip__side--left">
                <button type="button" class="header-hamburger-btn" id="mobileDrawerOpen" aria-label="Open Navigation Menu">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>
                <a class="header-text-btn" href="about" aria-label="About Us">ABOUT</a>
                <a class="header-text-btn" href="contact" aria-label="Contact Us">CONTACT</a>
                <a class="header-text-btn" href="blog" aria-label="The Journal">BLOG</a>
            </div>

            <a class="header-logo-strip__brand" href="index" aria-label="Clothing Store Home">
                <img class="header-logo-strip__logo" src="<?php echo htmlspecialchars($header_logo_src); ?>" alt="Clothing Store">
            </a>

<?php $current_page = basename($_SERVER['SCRIPT_NAME']); ?>
            <div class="header-logo-strip__side header-logo-strip__side--right header-logo-strip__side--icons">
                <a class="header-icon-btn header-icon-btn--search <?php echo ($current_page === 'shop.php') ? 'is-active' : ''; ?>" href="shop" aria-label="Search" title="Search">
                    <?php echo rk_icon('search', 21, 2); ?>
                </a>
                <?php 
                $cust_logged = is_customer_logged_in();
                $clean_cur = str_replace('.php', '', $current_page);
                $account_url = $cust_logged ? 'profile' : 'login?redirect=' . urlencode($clean_cur === 'login' ? 'profile' : $clean_cur);
                $account_label = $cust_logged ? ('My Account (' . htmlspecialchars($_SESSION['customer_name'] ?? 'Member') . ')') : 'Sign In / Register';
                $header_wishlist_count = $cust_logged ? get_customer_wishlist_count((int)$_SESSION['customer_id']) : 0;
                $header_cart_count     = $cust_logged ? get_customer_cart_count((int)$_SESSION['customer_id']) : rk_guest_cart_count();
                ?>
                <a class="header-icon-btn header-icon-btn--account <?php echo in_array($current_page, ['profile.php', 'login.php']) ? 'is-active' : ''; ?>" href="<?php echo htmlspecialchars($account_url); ?>" aria-label="<?php echo htmlspecialchars($account_label); ?>" title="<?php echo htmlspecialchars($account_label); ?>">
                    <?php echo rk_icon('user', 22, 1.8); ?>
                </a>
                <a class="header-icon-btn header-icon-btn--wishlist <?php echo ($current_page === 'wishlist.php') ? 'is-active' : ''; ?>" href="wishlist" aria-label="My Wishlist" title="Wishlist">
                    <?php echo rk_icon('heart', 22, 1.8); ?>
                    <span class="header-icon-btn__badge js-header-wishlist-count" <?php echo ($header_wishlist_count > 0) ? '' : 'style="display:none;"'; ?>><?php echo $header_wishlist_count; ?></span>
                </a>
                <a class="header-icon-btn header-icon-btn--bag <?php echo ($current_page === 'cart.php') ? 'is-active' : ''; ?>" href="cart" aria-label="Shopping Bag" title="Shopping Bag">
                    <?php echo rk_icon('bag', 22, 1.8); ?>
                    <span class="header-icon-btn__badge js-header-cart-count" <?php echo ($header_cart_count > 0) ? '' : 'style="display:none;"'; ?>><?php echo $header_cart_count; ?></span>
                </a>
                <a class="header-icon-btn header-icon-btn--wa" href="<?php echo htmlspecialchars(!empty($site_branding['social_whatsapp']) ? $site_branding['social_whatsapp'] : 'https://wa.me/917737474404'); ?>" target="_blank" rel="noopener" aria-label="WhatsApp" title="Chat on WhatsApp">
                    <?php echo rk_icon('whatsapp', 25); ?>
                </a>
            </div>

        </div>
    </div>

    <!-- ROW 3 — Segmented Panel Navigation Bar (Architectural Grid) -->
    <nav class="header-nav" id="headerNav" aria-label="Main Categories">
        <div class="header-nav__inner">
            <ul class="header-nav-grid" id="mainNav">
                <?php foreach ($mega_menus as $mega_slug => $mega): ?>
                    <li class="header-nav-grid__item header-nav-grid__item--mega" data-mega="<?php echo htmlspecialchars($mega_slug); ?>">
                        <a class="header-nav-grid__link"
                           href="<?php echo htmlspecialchars(rk_mega_href($mega_slug, $mega)); ?>"
                           aria-haspopup="true"
                           aria-expanded="false"
                           aria-controls="mega-<?php echo htmlspecialchars($mega_slug); ?>">
                            <span class="header-nav-grid__text"><?php echo htmlspecialchars(strtoupper($mega['label'])); ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- MEGA MENU PANELS — one per category, spanning the nav container -->
        <div class="mega-menu-host" id="megaMenuHost">
            <?php 
            $shop_products = $shop_products ?? $GLOBALS['shop_products'] ?? [];
            rk_render_desktop_mega_panels($mega_menus, $shop_products); 
            ?>
        </div>
    </nav>

</header>
