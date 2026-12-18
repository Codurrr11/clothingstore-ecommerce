<?php
/**
 * RK ADMIN — DOCUMENT HEAD, SHELL AND MINIMAL TOPBAR
 *
 * Pages set $admin_title, $admin_subtitle and $admin_page before including
 * this file. Admin never loads the storefront stylesheets — its tokens live in
 * assets/css/admin.css and cannot reach the main site.
 */

require_once __DIR__ . '/auth.php';

$admin_title    = isset($admin_title) ? $admin_title : 'Dashboard';
$admin_subtitle = isset($admin_subtitle) ? $admin_subtitle : '';
$admin_page     = isset($admin_page) ? $admin_page : 'dashboard';

$logged_admin   = get_current_admin();
$admin_branding = function_exists('get_site_settings') ? get_site_settings() : [];
$admin_favicon  = rk_admin_image_url($admin_branding['favicon'] ?? ($admin_branding['header_logo'] ?? 'assets/images/logo/clothingstore-favicon.ico'));
$header_name    = $logged_admin ? $logged_admin['name'] : 'Store Admin';
$header_role    = $logged_admin ? $logged_admin['role'] : 'Store Manager';
$header_initials= strtoupper(substr($header_name, 0, 1) . (strpos($header_name, ' ') !== false ? substr($header_name, strpos($header_name, ' ') + 1, 1) : ''));
$default_pfp    = 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=100&auto=format&fit=crop&q=80';
$header_avatar  = !empty($logged_admin['avatar']) ? rk_admin_image_url($logged_admin['avatar']) : $default_pfp;

// Breadcrumb & Back Navigation Setup
$show_back = isset($admin_show_back) ? (bool)$admin_show_back : ($admin_page !== 'dashboard');
$back_url  = isset($admin_back_url) ? $admin_back_url : './';

if (!isset($admin_breadcrumbs) || !is_array($admin_breadcrumbs)) {
    $admin_breadcrumbs = [];
    switch ($admin_page) {
        case 'dashboard':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'Dashboard', 'url' => null];
            $show_back = false;
            break;
        case 'products':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'Products', 'url' => null];
            $back_url = './';
            break;
        case 'product-form':
            $admin_breadcrumbs[] = ['label' => 'Products', 'url' => 'products'];
            $admin_breadcrumbs[] = ['label' => ($is_edit ?? false ? 'Edit Product' : 'Add New Product'), 'url' => null];
            $back_url = 'products';
            break;
        case 'categories':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'Categories', 'url' => null];
            $back_url = './';
            break;
        case 'tags':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'Product Tags', 'url' => null];
            $back_url = 'products';
            break;
        case 'blogs':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'Journal Articles', 'url' => null];
            $back_url = './';
            break;
        case 'blog-form':
            $admin_breadcrumbs[] = ['label' => 'Journal Articles', 'url' => 'blogs'];
            $admin_breadcrumbs[] = ['label' => ($is_edit ?? false ? 'Edit Article' : 'New Article'), 'url' => null];
            $back_url = 'blogs';
            break;
        case 'hero-slider':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'Home Page', 'url' => null];
            $admin_breadcrumbs[] = ['label' => 'Hero Slider', 'url' => null];
            $back_url = './';
            break;
        case 'about-section':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'Home Page', 'url' => null];
            $admin_breadcrumbs[] = ['label' => 'About Section', 'url' => null];
            $back_url = './';
            break;
        case 'testimonials':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'Home Page', 'url' => null];
            $admin_breadcrumbs[] = ['label' => 'Testimonials', 'url' => null];
            $back_url = './';
            break;
        case 'faq':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'Home Page', 'url' => null];
            $admin_breadcrumbs[] = ['label' => 'FAQ', 'url' => null];
            $back_url = './';
            break;
        case 'about-banner':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'About Page', 'url' => null];
            $admin_breadcrumbs[] = ['label' => 'Hero Banner', 'url' => null];
            $back_url = './';
            break;
        case 'about-pillars':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'About Page', 'url' => null];
            $admin_breadcrumbs[] = ['label' => 'Pillars & Services', 'url' => null];
            $back_url = './';
            break;
        case 'about-intro':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'About Page', 'url' => null];
            $admin_breadcrumbs[] = ['label' => 'About Intro', 'url' => null];
            $back_url = './';
            break;
        case 'about-approach':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'About Page', 'url' => null];
            $admin_breadcrumbs[] = ['label' => 'Our Approach', 'url' => null];
            $back_url = './';
            break;
        case 'store-locations':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'Contact Page', 'url' => null];
            $admin_breadcrumbs[] = ['label' => 'Store Locations', 'url' => null];
            $back_url = './';
            break;
        case 'enquiries':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'Contact Page', 'url' => null];
            $admin_breadcrumbs[] = ['label' => 'Enquiries', 'url' => null];
            $back_url = './';
            break;
        case 'policies':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'Policies Page', 'url' => null];
            $admin_breadcrumbs[] = ['label' => 'Store Policies', 'url' => null];
            $back_url = './';
            break;
        case 'policy-form':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'Store Policies', 'url' => 'policies'];
            $admin_breadcrumbs[] = ['label' => ($is_edit ?? false ? 'Edit Policy Section' : 'Add Policy Section'), 'url' => null];
            $back_url = 'policies';
            break;
        case 'settings':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'Store Settings', 'url' => null];
            $back_url = './';
            break;
        case 'smtp-settings':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'Orders & Management', 'url' => 'orders'];
            $admin_breadcrumbs[] = ['label' => 'SMTP Settings', 'url' => null];
            $back_url = 'orders';
            break;
        case 'site-branding':
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => 'Branding & Social Links', 'url' => null];
            $back_url = './';
            break;
        default:
            $admin_breadcrumbs[] = ['label' => 'Clothing Store', 'url' => './'];
            $admin_breadcrumbs[] = ['label' => $admin_title, 'url' => null];
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo htmlspecialchars($admin_title); ?> | RK Admin</title>

    <link rel="icon" href="<?php echo htmlspecialchars($admin_favicon); ?>" type="image/x-icon">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300..700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/admin.css?v=<?php echo rk_asset_v('assets/css/admin.css'); ?>">
    <?php if (!empty($admin_extra_css) && is_array($admin_extra_css)): ?>
        <?php foreach ($admin_extra_css as $extra_css_file): ?>
            <link rel="stylesheet" href="<?php echo htmlspecialchars($extra_css_file); ?>?v=<?php echo rk_asset_v($extra_css_file); ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body class="admin-body">

<div class="admin-layout" id="adminLayout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <div class="admin-overlay" id="adminOverlay" hidden></div>

    <div class="admin-main">

        <header class="admin-topbar">

            <div class="admin-topbar__left">
                <div class="admin-header-nav">
                    <?php if ($show_back): ?>
                        <a href="<?php echo htmlspecialchars($back_url); ?>" 
                           class="admin-header-back-btn" 
                           title="Go back"
                           aria-label="Back">
                            <i class="bi bi-arrow-left" aria-hidden="true"></i>
                        </a>
                        <span class="admin-header-divider" aria-hidden="true"></span>
                    <?php endif; ?>

                    <nav class="admin-header-breadcrumb" aria-label="Breadcrumb">
                        <ol class="admin-header-breadcrumb__list">
                            <?php 
                            $crumb_count = count($admin_breadcrumbs);
                            foreach ($admin_breadcrumbs as $idx => $crumb): 
                                $is_last = ($idx === $crumb_count - 1);
                            ?>
                                <li class="admin-header-breadcrumb__item <?php echo $is_last ? 'is-active' : ''; ?>">
                                    <?php if (!$is_last && !empty($crumb['url'])): ?>
                                        <a href="<?php echo htmlspecialchars($crumb['url']); ?>" class="admin-header-breadcrumb__link">
                                            <?php echo htmlspecialchars($crumb['label']); ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="admin-header-breadcrumb__current" <?php echo $is_last ? 'aria-current="page"' : ''; ?>>
                                            <?php echo htmlspecialchars($crumb['label']); ?>
                                        </span>
                                    <?php endif; ?>
                                </li>
                                <?php if (!$is_last): ?>
                                    <li class="admin-header-breadcrumb__sep" aria-hidden="true">
                                        <i class="bi bi-chevron-right"></i>
                                    </li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="admin-topbar__right">

                <form class="admin-search" role="search" onsubmit="return false;">
                    <i class="bi bi-search admin-search__icon" aria-hidden="true"></i>
                    <label class="admin-visually-hidden" for="adminSearch">Search the admin</label>
                    <input type="search" id="adminSearch" class="admin-search__input"
                           placeholder="Search products, fabrics, orders, customers...">
                    <kbd class="admin-search__kbd">/</kbd>
                </form>

                <div class="admin-account" id="adminAccount">
                    <button type="button" class="admin-account__trigger" id="adminAccountTrigger"
                            aria-haspopup="true" aria-expanded="false" aria-controls="adminAccountMenu">
                        <span class="admin-account__avatar" aria-hidden="true">
                            <?php if ($header_avatar !== ''): ?>
                                <img src="<?php echo htmlspecialchars($header_avatar); ?>" alt="<?php echo htmlspecialchars($header_name); ?>" class="admin-account__avatar-img">
                            <?php else: ?>
                                <?php echo htmlspecialchars($header_initials); ?>
                            <?php endif; ?>
                        </span>
                        <span class="admin-account__text">
                            <span class="admin-account__name"><?php echo htmlspecialchars($header_name); ?></span>
                            <span class="admin-account__role"><?php echo htmlspecialchars($header_role); ?></span>
                        </span>
                        <i class="bi bi-chevron-down admin-account__caret" aria-hidden="true"></i>
                    </button>

                    <div class="admin-account__menu" id="adminAccountMenu" hidden>
                        <a class="admin-account__item" href="settings"><i class="bi bi-person" aria-hidden="true"></i> Profile &amp; Settings</a>
                        <a class="admin-account__item" href="settings#security"><i class="bi bi-shield-lock" aria-hidden="true"></i> Security &amp; Password</a>
                        <a class="admin-account__item" href="../"><i class="bi bi-shop" aria-hidden="true"></i> View storefront</a>
                        <span class="admin-account__divider" aria-hidden="true"></span>
                        <a class="admin-account__item admin-account__item--danger" href="logout" data-admin-logout><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Log out</a>
                    </div>
                </div>

            </div>
        </header>

        <main class="admin-content">
