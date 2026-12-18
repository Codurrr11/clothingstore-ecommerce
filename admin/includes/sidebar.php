<?php
/**
 * RK ADMIN — DUAL-TIER MODULAR SIDEBAR
 * 
 * 1. Slim Left Icon Rail (58px):
 *    - Brand emblem squircle tile at top
 *    - Module Tab 1: Store & Content (Dashboard, Catalog, Pages)
 *    - Module Tab 2: Settings & Preferences (Profile, Security, Alerts)
 *    - Extensible architecture ready for Tab 3
 *    - Bottom utilities: Theme Toggle & Sign Out
 * 
 * 2. Main Expanded Menu Panel (240px):
 *    - Header: Active Module Title & Collapse button |<-
 *    - Dynamic Pane 1: Store Catalog & Site Page Managers
 *    - Dynamic Pane 2: Settings & Profile Management Hub
 *    - User profile footer at bottom
 */

require_once __DIR__ . '/auth.php';

$admin_page = isset($admin_page) ? $admin_page : 'dashboard';

$sidebar_admin    = get_current_admin();
$sidebar_branding = function_exists('get_site_settings') ? get_site_settings() : [];
$sidebar_logo_url = rk_admin_image_url($sidebar_branding['header_logo'] ?? ($sidebar_branding['footer_logo'] ?? 'assets/images/logo/clothingstore-logo.webp'));
$sidebar_name     = $sidebar_admin ? $sidebar_admin['name'] : 'Captain India';
$sidebar_role     = $sidebar_admin ? $sidebar_admin['role'] : 'Store Manager';
$default_pfp      = 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=100&auto=format&fit=crop&q=80';
$sidebar_avatar   = (!empty($sidebar_admin['avatar']) && file_exists(dirname(__DIR__, 2) . '/' . $sidebar_admin['avatar']))
                    ? rk_admin_image_url($sidebar_admin['avatar'])
                    : $default_pfp;
$sidebar_initials = strtoupper(substr($sidebar_name, 0, 1) . (strpos($sidebar_name, ' ') !== false ? substr($sidebar_name, strpos($sidebar_name, ' ') + 1, 1) : ''));

$is_reports_module  = in_array($admin_page, ['reports', 'transactions', 'wallet'], true);
$is_settings_module = in_array($admin_page, ['orders', 'order-details', 'returns'], true);
$is_products_module = in_array($admin_page, ['products', 'product-form', 'coupons', 'categories', 'tags', 'blogs', 'blog-form', 'header-offers'], true);
$is_catalog_module  = !$is_settings_module && !$is_reports_module && !$is_products_module;

// Report links keep the date range being viewed
$report_type  = $admin_page === 'reports' ? ($_GET['type'] ?? 'overview') : '';
$report_range = $is_reports_module ? array_filter(['from' => $_GET['from'] ?? '', 'to' => $_GET['to'] ?? '']) : [];
$report_link  = function ($type) use ($report_range) {
    return 'reports?' . http_build_query(array_merge(['type' => $type], $report_range));
};
?>
<aside class="admin-sidebar" id="adminSidebar" aria-label="Admin navigation">

    <!-- ==============================================================
         1. SLIM LEFT ICON RAIL (MODULE SELECTOR)
         ============================================================== -->
    <div class="admin-sidebar__rail">

        <!-- Top Brand Emblem Tile -->
        <a class="admin-sidebar__rail-brand" href="./" title="RK Admin Dashboard">
            <div class="admin-sidebar__rail-logo-tile">
                <img class="admin-sidebar__rail-logo" src="<?php echo htmlspecialchars($sidebar_logo_url); ?>" alt="Clothing Store">
            </div>
        </a>

        <!-- Expand Button in Rail (visible when collapsed) -->
        <button type="button" class="admin-sidebar__rail-btn admin-sidebar__rail-expand" id="adminRailExpandBtn" aria-label="Open sidebar panel">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="4" y1="4" x2="4" y2="20"/>
                <polyline points="14 8 18 12 14 16"/>
                <line x1="18" y1="12" x2="8" y2="12"/>
            </svg>
            <span class="admin-rail-tooltip" role="tooltip">Expand Sidebar</span>
        </button>

        <!-- Top-Level Module Rail Tabs -->
        <div class="admin-sidebar__rail-group" role="tablist" aria-label="Sidebar Modules">

            <!-- MODULE TAB 1: Store & Content -->
            <button type="button" 
                    class="admin-sidebar__rail-btn js-rail-tab<?php echo $is_catalog_module ? ' is-active' : ''; ?>" 
                    id="railTabCatalog" 
                    data-rail-target="railPaneCatalog" 
                    data-module-title="CLOTHING STORE"
                    data-module-tag="Store Admin"
                    role="tab" 
                    aria-selected="<?php echo $is_catalog_module ? 'true' : 'false'; ?>" 
                    aria-label="Store &amp; Content">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="7" height="7" x="3" y="3" rx="1"/>
                    <rect width="7" height="7" x="14" y="3" rx="1"/>
                    <rect width="7" height="7" x="14" y="14" rx="1"/>
                    <rect width="7" height="7" x="3" y="14" rx="1"/>
                </svg>
                <span class="admin-rail-tooltip" role="tooltip">Store &amp; Content</span>
            </button>

            <!-- MODULE TAB: Products, masters, blog and offers -->
            <?php if (rk_admin_can_any_page(['products', 'coupons', 'categories', 'tags', 'blogs', 'header-offers'])): ?>
            <button type="button"
                    class="admin-sidebar__rail-btn js-rail-tab<?php echo $is_products_module ? ' is-active' : ''; ?>"
                    id="railTabProducts"
                    data-rail-target="railPaneProducts"
                    data-module-title="PRODUCTS"
                    data-module-tag="Catalogue &amp; Content"
                    role="tab"
                    aria-selected="<?php echo $is_products_module ? 'true' : 'false'; ?>"
                    aria-label="Products">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                    <line x1="7" y1="7" x2="7.01" y2="7"/>
                </svg>
                <span class="admin-rail-tooltip" role="tooltip">Products</span>
            </button>
            <?php endif; ?>
            <!-- MODULE TAB 2: Orders & Management Hub -->
            <button type="button" 
                    class="admin-sidebar__rail-btn js-rail-tab<?php echo $is_settings_module ? ' is-active' : ''; ?>" 
                    id="railTabSettings" 
                    data-rail-target="railPaneSettings" 
                    data-module-title="ORDERS &amp; SETTINGS"
                    data-module-tag="Store Management"
                    role="tab" 
                    aria-selected="<?php echo $is_settings_module ? 'true' : 'false'; ?>" 
                    aria-label="Orders &amp; Management">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/>
                    <path d="m3.3 7 8.7 5 8.7-5"/>
                    <path d="M12 22V12"/>
                </svg>
                <span class="admin-rail-tooltip" role="tooltip">Orders &amp; Management</span>
            </button>

            <!-- MODULE TAB 3: Reports & Bills -->
            <?php if (rk_admin_can_any_page(['reports', 'transactions', 'wallet'])): ?>
            <button type="button"
                    class="admin-sidebar__rail-btn js-rail-tab<?php echo $is_reports_module ? ' is-active' : ''; ?>"
                    id="railTabReports"
                    data-rail-target="railPaneReports"
                    data-module-title="REPORTS &amp; BILLS"
                    data-module-tag="Business Insights"
                    role="tab"
                    aria-selected="<?php echo $is_reports_module ? 'true' : 'false'; ?>"
                    aria-label="Reports &amp; Bills">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 3v18h18"/>
                    <rect x="7" y="12" width="3" height="6" rx="0.5"/>
                    <rect x="12" y="8" width="3" height="10" rx="0.5"/>
                    <rect x="17" y="5" width="3" height="13" rx="0.5"/>
                </svg>
                <span class="admin-rail-tooltip" role="tooltip">Reports &amp; Bills</span>
            </button>
            <?php endif; ?>

        </div>

        <!-- Vertical Spacer -->
        <div class="admin-sidebar__rail-spacer"></div>

        <!-- Lower System Group -->
        <div class="admin-sidebar__rail-group">
            <a class="admin-sidebar__rail-btn admin-sidebar__rail-btn--danger" href="logout" aria-label="Sign Out" data-admin-logout>
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                <span class="admin-rail-tooltip admin-rail-tooltip--danger" role="tooltip">Sign Out</span>
            </a>
        </div>

    </div>

    <!-- ==============================================================
         2. MAIN EXPANDED NAVIGATION PANEL
         ============================================================== -->
    <div class="admin-sidebar__panel" id="adminSidebarPanel">

        <!-- Panel Header -->
        <div class="admin-sidebar__panel-header">
            <a class="admin-sidebar__brand-logo" href="./" aria-label="Clothing Store dashboard"><img src="<?php echo htmlspecialchars($sidebar_logo_url); ?>" alt="Clothing Store"></a>
            <div class="admin-sidebar__panel-brand-meta">
                <span class="admin-sidebar__panel-brand-name" id="adminPanelTitle">
                    <?php echo $is_reports_module ? 'REPORTS &amp; BILLS' : ($is_settings_module ? 'ORDERS &amp; SETTINGS' : ($is_products_module ? 'PRODUCTS' : 'CLOTHING STORE')); ?>
                </span>
                <span class="admin-sidebar__panel-brand-tag" id="adminPanelTag">
                    <?php echo $is_reports_module ? 'Business Insights' : ($is_settings_module ? 'Store Management' : ($is_products_module ? 'Catalogue &amp; Content' : 'Store Admin')); ?>
                </span>
            </div>
            <button type="button" class="admin-sidebar__panel-toggle" id="adminPanelCollapseBtn" title="Collapse sidebar panel" aria-label="Collapse panel">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="20" y1="4" x2="20" y2="20"/>
                    <polyline points="10 8 6 12 10 16"/>
                    <line x1="6" y1="12" x2="16" y2="12"/>
                </svg>
            </button>
        </div>

        <!-- Scrollable Navigation Container -->
        <div class="admin-sidebar__panel-body">

            <!-- ----------------------------------------------------------
                 PANE 1: STORE & CATALOG NAVIGATION
                 ---------------------------------------------------------- -->
            <div class="admin-sidebar__pane<?php echo $is_catalog_module ? ' is-active' : ''; ?>" id="railPaneCatalog" role="tabpanel" aria-labelledby="railTabCatalog">

                <!-- Primary Store Links -->
                <ul class="admin-sidebar__nav-list">
                    <?php if (rk_admin_can_page('index')): ?>
                    <li>
                        <a class="admin-sidebar__item<?php echo $admin_page === 'dashboard' ? ' is-active' : ''; ?>" href="./">
                            <span class="admin-sidebar__item-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 10.5 12 3l8 7.5v9a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2z"/>
                                </svg>
                            </span>
                            <span class="admin-sidebar__item-label">Dashboard</span>
                        </a>
                    </li>
                    <?php endif; ?>

                </ul>

                <!-- SECTION: CUSTOMERS -->
                <?php if (rk_admin_can_any_page(['customers', 'product-reviews', 'enquiries'])): ?>
                <div class="admin-sidebar__section">
                    <button type="button" class="admin-sidebar__section-header" data-toggle-section="customers">
                        <span class="admin-sidebar__section-title">Customers</span><span class="admin-sidebar__section-chevron"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg></span>
                    </button>
                    <ul class="admin-sidebar__section-list">
                    <?php if (rk_admin_can_page('customers')): ?>
                    <li>
                        <a class="admin-sidebar__item<?php echo in_array($admin_page, ['customers', 'customer-profile'], true) ? ' is-active' : ''; ?>" href="customers" title="Manage Customer Accounts">
                            <span class="admin-sidebar__item-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                            </span>
                            <span class="admin-sidebar__item-label">Customer Accounts</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if (rk_admin_can_page('product-reviews')): ?>
                    <li>
                        <a class="admin-sidebar__item<?php echo $admin_page === 'product-reviews' ? ' is-active' : ''; ?>" href="product-reviews" title="Manage Product Reviews">
                            <span class="admin-sidebar__item-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                </svg>
                            </span>
                            <span class="admin-sidebar__item-label">Product Reviews</span>
                            <?php 
                            $pending_rev_count = function_exists('get_pending_reviews_count') ? get_pending_reviews_count() : 0;
                            if ($pending_rev_count > 0): ?>
                                <span class="admin-order-status-badge admin-order-status-badge--placed" style="margin-left: auto; font-size: 10px; padding: 1px 6px; border-radius: 10px;">
                                    <?php echo $pending_rev_count; ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php endif; ?>
                        <?php if (rk_admin_can_page('enquiries')): ?>
                        <li>
                            <a class="admin-sidebar__item<?php echo $admin_page === 'enquiries' ? ' is-active' : ''; ?>" href="enquiries">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect width="18" height="14" x="3" y="5" rx="2.5"/>
                                        <path d="m3.5 7 7.4 5.3a2 2 0 0 0 2.2 0L20.5 7"/>
                                    </svg>
                                </span>
                                <span class="admin-sidebar__item-label">Enquiries</span>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <!-- SECTION: HOME PAGE -->
                <?php if (rk_admin_can_any_page(['about-section', 'faq', 'hero-slider', 'testimonials'])): ?>
                <div class="admin-sidebar__section">
                    <button type="button" class="admin-sidebar__section-header" data-toggle-section="homepage">
                        <span class="admin-sidebar__section-title">Home Page</span>
                        <span class="admin-sidebar__section-chevron">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="18 15 12 9 6 15"/>
                            </svg>
                        </span>
                    </button>
                    <ul class="admin-sidebar__section-list">
                        <?php if (rk_admin_can_page('hero-slider')): ?>
                        <li>
                            <a class="admin-sidebar__item<?php echo $admin_page === 'hero-slider' ? ' is-active' : ''; ?>" href="hero-slider">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect width="12" height="14" x="6" y="5" rx="2"/>
                                        <path d="M3 7.5v9"/><path d="M21 7.5v9"/>
                                    </svg>
                                </span>
                                <span class="admin-sidebar__item-label">Hero Slider</span>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if (rk_admin_can_page('about-section')): ?>
                        <li>
                            <a class="admin-sidebar__item<?php echo $admin_page === 'about-section' ? ' is-active' : ''; ?>" href="about-section">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect width="18" height="16" x="3" y="4" rx="2"/>
                                        <path d="M3 9h18"/><path d="M12 9v11"/>
                                    </svg>
                                </span>
                                <span class="admin-sidebar__item-label">About Section</span>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if (rk_admin_can_page('testimonials')): ?>
                        <li>
                            <a class="admin-sidebar__item<?php echo $admin_page === 'testimonials' ? ' is-active' : ''; ?>" href="testimonials">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 15.5a2.5 2.5 0 0 1-2.5 2.5H8l-4 3V6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5Z"/>
                                        <path d="M9.5 8.5v3H8"/><path d="M15 8.5v3h-1.5"/>
                                    </svg>
                                </span>
                                <span class="admin-sidebar__item-label">Testimonials</span>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if (rk_admin_can_page('faq')): ?>
                        <li>
                            <a class="admin-sidebar__item<?php echo $admin_page === 'faq' ? ' is-active' : ''; ?>" href="faq">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="9"/>
                                        <path d="M9.6 9.4a2.5 2.5 0 0 1 4.9.6c0 1.7-2.5 2-2.5 3.5"/>
                                        <path d="M12 17h.01"/>
                                    </svg>
                                </span>
                                <span class="admin-sidebar__item-label">FAQ</span>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <!-- SECTION: ABOUT PAGE -->
                <?php if (rk_admin_can_any_page(['about-approach', 'about-banner', 'about-intro', 'about-pillars'])): ?>
                <div class="admin-sidebar__section">
                    <button type="button" class="admin-sidebar__section-header" data-toggle-section="aboutpage">
                        <span class="admin-sidebar__section-title">About Page</span>
                        <span class="admin-sidebar__section-chevron">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="18 15 12 9 6 15"/>
                            </svg>
                        </span>
                    </button>
                    <ul class="admin-sidebar__section-list">
                        <?php if (rk_admin_can_page('about-banner')): ?>
                        <li>
                            <a class="admin-sidebar__item<?php echo $admin_page === 'about-banner' ? ' is-active' : ''; ?>" href="about-banner">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect width="18" height="14" x="3" y="5" rx="2"/>
                                        <path d="M3 10h18"/><path d="m7 15 3-3 2 2 4-4"/>
                                    </svg>
                                </span>
                                <span class="admin-sidebar__item-label">Hero Banner</span>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if (rk_admin_can_page('about-pillars')): ?>
                        <li>
                            <a class="admin-sidebar__item<?php echo $admin_page === 'about-pillars' ? ' is-active' : ''; ?>" href="about-pillars">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect width="18" height="18" x="3" y="3" rx="2"/>
                                        <line x1="9" x2="9" y1="3" y2="21"/><line x1="15" x2="15" y1="3" y2="21"/>
                                    </svg>
                                </span>
                                <span class="admin-sidebar__item-label">Pillars &amp; Services</span>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if (rk_admin_can_page('about-intro')): ?>
                        <li>
                            <a class="admin-sidebar__item<?php echo $admin_page === 'about-intro' ? ' is-active' : ''; ?>" href="about-intro">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/>
                                        <path d="M6 6h10"/><path d="M6 10h10"/>
                                    </svg>
                                </span>
                                <span class="admin-sidebar__item-label">About Intro</span>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if (rk_admin_can_page('about-approach')): ?>
                        <li>
                            <a class="admin-sidebar__item<?php echo $admin_page === 'about-approach' ? ' is-active' : ''; ?>" href="about-approach">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"/>
                                        <path d="m4.93 4.93 4.24 4.24"/><path d="m14.83 9.17 4.24-4.24"/><path d="m14.83 14.83 4.24 4.24"/><path d="m9.17 14.83-4.24 4.24"/>
                                    </svg>
                                </span>
                                <span class="admin-sidebar__item-label">Our Approach</span>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <!-- SECTION: CONTACT PAGE -->
                <?php if (rk_admin_can_any_page(['store-locations'])): ?>
                <div class="admin-sidebar__section">
                    <button type="button" class="admin-sidebar__section-header" data-toggle-section="contactpage">
                        <span class="admin-sidebar__section-title">Contact Page</span><span class="admin-sidebar__section-chevron"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg></span>
                    </button>
                    <ul class="admin-sidebar__section-list">
                        <?php if (rk_admin_can_page('store-locations')): ?>
                        <li>
                            <a class="admin-sidebar__item<?php echo $admin_page === 'store-locations' ? ' is-active' : ''; ?>" href="store-locations">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M19 10c0 5.2-7 11-7 11s-7-5.8-7-11a7 7 0 1 1 14 0Z"/>
                                        <circle cx="12" cy="10" r="2.5"/>
                                    </svg>
                                </span>
                                <span class="admin-sidebar__item-label">Store Locations</span>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <!-- SECTION: POLICIES PAGE -->
                <?php if (rk_admin_can_any_page(['policies'])): ?>
                <div class="admin-sidebar__section">
                    <button type="button" class="admin-sidebar__section-header" data-toggle-section="policiespage">
                        <span class="admin-sidebar__section-title">Policies Page</span>
                        <span class="admin-sidebar__section-chevron">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="18 15 12 9 6 15"/>
                            </svg>
                        </span>
                    </button>
                    <ul class="admin-sidebar__section-list">
                        <?php if (rk_admin_can_page('policies')): ?>
                        <li>
                            <a class="admin-sidebar__item<?php echo in_array($admin_page, ['policies', 'policy-form']) ? ' is-active' : ''; ?>" href="policies">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                        <path d="m9 12 2 2 4-4"/>
                                    </svg>
                                </span>
                                <span class="admin-sidebar__item-label">Store Policies</span>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <!-- SECTION: SETTINGS -->
                <?php if (rk_admin_can_any_page(['site-branding', 'invoice-settings', 'smtp-settings', 'staff-users', 'settings'])): ?>
                <div class="admin-sidebar__section">
                    <button type="button" class="admin-sidebar__section-header" data-toggle-section="storesettings">
                        <span class="admin-sidebar__section-title">Settings</span><span class="admin-sidebar__section-chevron"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg></span>
                    </button>
                    <ul class="admin-sidebar__section-list">
                        <?php if (rk_admin_can_page('site-branding')): ?>
                        <li>
                            <a class="admin-sidebar__item<?php echo $admin_page === 'site-branding' ? ' is-active' : ''; ?>" href="site-branding">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/>
                                        <circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/>
                                        <circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/>
                                        <circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/>
                                        <path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.563-2.512 5.563-5.563C22 6.5 17.5 2 12 2Z"/>
                                    </svg>
                                </span>
                                <span class="admin-sidebar__item-label">Website Settings</span>
                            </a>
                        </li>
                        <?php endif; ?>
                    <?php if (rk_admin_can_page('site-branding')): ?>
                    <li>
                        <?php // Shortcut to the Cashfree card on Website Settings
                        require_once dirname(__DIR__, 2) . '/includes/cashfree.php';
                        $is_cf_on = false;
                        try { $is_cf_on = rk_cf_available(rk_cf_settings(get_db_connection())); } catch (Throwable $e) {} ?>
                        <a class="admin-sidebar__item" href="site-branding#cashfree-settings" title="Cashfree Payment Gateway keys">
                            <span class="admin-sidebar__item-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="20" height="14" x="2" y="5" rx="2"/>
                                    <line x1="2" y1="10" x2="22" y2="10"/>
                                </svg>
                            </span>
                            <span class="admin-sidebar__item-label">Payment Gateway</span>
                            <span style="width: 7px; height: 7px; border-radius: 50%; background: <?php echo $is_cf_on ? '#10b981' : '#cbd5e1'; ?>; margin-left: auto; flex-shrink: 0;" title="Cashfree <?php echo $is_cf_on ? 'On' : 'Off'; ?>"></span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if (rk_admin_can_page('invoice-settings')): ?>
                    <li>
                        <a class="admin-sidebar__item<?php echo $admin_page === 'invoice-settings' ? ' is-active' : ''; ?>" href="invoice-settings" title="GSTIN, address and invoice numbering">
                            <span class="admin-sidebar__item-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                    <polyline points="14 2 14 8 20 8"/>
                                    <line x1="8" y1="13" x2="16" y2="13"/>
                                    <line x1="8" y1="17" x2="13" y2="17"/>
                                </svg>
                            </span>
                            <span class="admin-sidebar__item-label">Invoice &amp; GST</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if (rk_admin_can_page('smtp-settings')): ?>
                    <li>
                        <a class="admin-sidebar__item<?php echo $admin_page === 'smtp-settings' ? ' is-active' : ''; ?>" href="smtp-settings" title="Configure Outgoing SMTP Mailer">
                            <span class="admin-sidebar__item-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="20" height="16" x="2" y="4" rx="2"/>
                                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                                </svg>
                            </span>
                            <span class="admin-sidebar__item-label">SMTP Settings</span>
                            <?php 
                            $smtp_cfg_check = function_exists('get_smtp_settings') ? get_smtp_settings() : null;
                            $is_smtp_on = $smtp_cfg_check && ($smtp_cfg_check['status'] ?? '') === 'active';
                            ?>
                            <span style="width: 7px; height: 7px; border-radius: 50%; background: <?php echo $is_smtp_on ? '#10b981' : '#cbd5e1'; ?>; margin-left: auto; flex-shrink: 0;" title="SMTP <?php echo $is_smtp_on ? 'Active' : 'Inactive'; ?>"></span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if (rk_admin_can_page('staff-users')): ?>
                    <li>
                        <a class="admin-sidebar__item<?php echo $admin_page === 'staff-users' ? ' is-active' : ''; ?>" href="staff-users" title="Team sign-ins and the pages each person can open">
                            <span class="admin-sidebar__item-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <line x1="19" y1="8" x2="19" y2="14"/>
                                    <line x1="22" y1="11" x2="16" y2="11"/>
                                </svg>
                            </span>
                            <span class="admin-sidebar__item-label">Staff &amp; Access</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if (rk_admin_can_page('settings')): ?>
                    <li>
                        <a class="admin-sidebar__item<?php echo $admin_page === 'settings' ? ' is-active' : ''; ?>" href="settings" title="Admin Settings">
                            <span class="admin-sidebar__item-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="3"/>
                                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                                </svg>
                            </span>
                            <span class="admin-sidebar__item-label">Admin Settings</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    </ul>
                </div>
                <?php endif; ?>


            </div>

            <!-- ----------------------------------------------------------
                 PANE: PRODUCTS — product list, its masters, blog and offers
                 ---------------------------------------------------------- -->
            <div class="admin-sidebar__pane<?php echo $is_products_module ? ' is-active' : ''; ?>" id="railPaneProducts" role="tabpanel" aria-labelledby="railTabProducts">
                <div class="admin-sidebar__section">
                    <button type="button" class="admin-sidebar__section-header" data-toggle-section="products">
                        <span class="admin-sidebar__section-title">Products</span><span class="admin-sidebar__section-chevron"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg></span>
                    </button>
                    <ul class="admin-sidebar__section-list">
                    <?php if (rk_admin_can_page('products')): ?>
                    <li>
                        <a class="admin-sidebar__item<?php echo in_array($admin_page, ['products', 'product-form']) ? ' is-active' : ''; ?>" href="products">
                            <span class="admin-sidebar__item-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
                                    <line x1="3" y1="6" x2="21" y2="6"/>
                                    <path d="M16 10a4 4 0 0 1-8 0"/>
                                </svg>
                            </span>
                            <span class="admin-sidebar__item-label">Products</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if (rk_admin_can_page('coupons')): ?>
                    <li>
                        <a class="admin-sidebar__item<?php echo $admin_page === 'coupons' ? ' is-active' : ''; ?>" href="coupons">
                            <span class="admin-sidebar__item-icon"><i class="bi bi-ticket-perforated"></i></span>
                            <span class="admin-sidebar__item-label">Coupons</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    </ul>
                </div>
                <div class="admin-sidebar__section">
                    <button type="button" class="admin-sidebar__section-header" data-toggle-section="masters">
                        <span class="admin-sidebar__section-title">Masters</span><span class="admin-sidebar__section-chevron"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg></span>
                    </button>
                    <ul class="admin-sidebar__section-list">
                    <?php if (rk_admin_can_page('categories')): ?>
                    <li>
                        <a class="admin-sidebar__item<?php echo $admin_page === 'categories' ? ' is-active' : ''; ?>" href="categories">
                            <span class="admin-sidebar__item-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                                    <line x1="7" y1="7" x2="7.01" y2="7"/>
                                </svg>
                            </span>
                            <span class="admin-sidebar__item-label">Categories</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if (rk_admin_can_page('tags')): ?>
                    <li>
                        <a class="admin-sidebar__item<?php echo $admin_page === 'tags' ? ' is-active' : ''; ?>" href="tags">
                            <span class="admin-sidebar__item-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/>
                                    <path d="M7 7h.01"/>
                                </svg>
                            </span>
                            <span class="admin-sidebar__item-label">Product Tags</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    </ul>
                </div>
                <div class="admin-sidebar__section">
                    <button type="button" class="admin-sidebar__section-header" data-toggle-section="content">
                        <span class="admin-sidebar__section-title">Content &amp; Offers</span><span class="admin-sidebar__section-chevron"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg></span>
                    </button>
                    <ul class="admin-sidebar__section-list">
                    <?php if (rk_admin_can_page('blogs')): ?>
                    <li>
                        <a class="admin-sidebar__item<?php echo in_array($admin_page, ['blogs', 'blog-form']) ? ' is-active' : ''; ?>" href="blogs">
                            <span class="admin-sidebar__item-icon">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1-2.5-2.5Z"/>
                                    <path d="M6 6h10"/><path d="M6 10h10"/><path d="M6 14h6"/>
                                </svg>
                            </span>
                            <span class="admin-sidebar__item-label">Journal / Blog</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if (rk_admin_can_page('header-offers')): ?>
                        <li>
                            <a class="admin-sidebar__item<?php echo $admin_page === 'header-offers' ? ' is-active' : ''; ?>" href="header-offers">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                                    </svg>
                                </span>
                                <span class="admin-sidebar__item-label">Top Bar Offers</span>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            <!-- ----------------------------------------------------------
                 PANE 2: SETTINGS & PREFERENCES HUB (SHIFTED SETTINGS TAB)
                 ---------------------------------------------------------- -->
            <div class="admin-sidebar__pane<?php echo $is_settings_module ? ' is-active' : ''; ?>" id="railPaneSettings" role="tabpanel" aria-labelledby="railTabSettings">

                <?php
                // Order, Return Shipment and Transaction groups, with live counts per stage
                $rk_chev = '<span class="admin-sidebar__section-chevron"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg></span>';
                $rk_count = function ($n) { return $n > 0 ? '<span class="rk-side-count">' . ($n > 999 ? '999+' : (int)$n) . '</span>' : ''; };
                if (rk_admin_can_page('orders')):
                    require_once dirname(__DIR__, 2) . '/includes/returns.php';
                    $rk_pdo_side = get_db_connection();
                    $rk_order_counts = $rk_ret_counts = [];
                    try { $rk_order_counts = rk_order_group_counts($rk_pdo_side); $rk_ret_counts = rk_return_counts($rk_pdo_side); } catch (Throwable $e) {}
                    $rk_cur_group = $admin_page === 'orders' ? ($_GET['group'] ?? '') : '';
                    $rk_cur_ret   = $admin_page === 'returns' ? ($_GET['status'] ?? '') : '';
                    $rk_order_icons = ['pending' => 'bi-hourglass-split', 'process' => 'bi-gear', 'ready_to_ship' => 'bi-box-seam', 'shipped' => 'bi-truck', 'delivered' => 'bi-check2-circle', 'cancelled' => 'bi-x-circle', 'rto' => 'bi-arrow-return-left', 'other' => 'bi-three-dots'];
                    $rk_ret_icons   = ['pending' => 'bi-hourglass-split', 'process' => 'bi-truck', 'delivered' => 'bi-box-arrow-in-down', 'acknowledged' => 'bi-patch-check', 'rejected' => 'bi-slash-circle'];
                ?>
                <div class="admin-sidebar__section">
                    <button type="button" class="admin-sidebar__section-header" data-toggle-section="orders">
                        <span class="admin-sidebar__section-title">Order</span><?php echo $rk_chev; ?>
                    </button>
                    <ul class="admin-sidebar__section-list">
                        <li><a class="admin-sidebar__item<?php echo ($admin_page === 'orders' && $rk_cur_group === '') || $admin_page === 'order-details' ? ' is-active' : ''; ?>" href="orders">
                            <span class="admin-sidebar__item-icon"><i class="bi bi-bag"></i></span><span class="admin-sidebar__item-label">All Orders</span></a></li>
                        <?php foreach (RK_ORDER_GROUPS as $g_key => $g_def): ?>
                            <li><a class="admin-sidebar__item<?php echo $rk_cur_group === $g_key ? ' is-active' : ''; ?>" href="orders?group=<?php echo $g_key; ?>">
                                <span class="admin-sidebar__item-icon"><i class="bi <?php echo $rk_order_icons[$g_key]; ?>"></i></span>
                                <span class="admin-sidebar__item-label"><?php echo $g_def[0]; ?></span><?php echo $rk_count($rk_order_counts[$g_key] ?? 0); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="admin-sidebar__section">
                    <button type="button" class="admin-sidebar__section-header" data-toggle-section="returns">
                        <span class="admin-sidebar__section-title">Return Shipment</span><?php echo $rk_chev; ?>
                    </button>
                    <ul class="admin-sidebar__section-list">
                        <?php foreach (RK_RETURN_STATUSES as $r_key => $r_label): ?>
                            <li><a class="admin-sidebar__item<?php echo $rk_cur_ret === $r_key ? ' is-active' : ''; ?>" href="returns?status=<?php echo $r_key; ?>">
                                <span class="admin-sidebar__item-icon"><i class="bi <?php echo $rk_ret_icons[$r_key]; ?>"></i></span>
                                <span class="admin-sidebar__item-label"><?php echo $r_label; ?></span><?php echo in_array($r_key, ['pending', 'process', 'delivered'], true) ? $rk_count($rk_ret_counts[$r_key] ?? 0) : ''; ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>




            </div>

            <!-- ----------------------------------------------------------
                 PANE 3: REPORTS & BILLS
                 ---------------------------------------------------------- -->
            <?php if (rk_admin_can_any_page(['reports', 'transactions', 'wallet'])): ?>
            <div class="admin-sidebar__pane<?php echo $is_reports_module ? ' is-active' : ''; ?>" id="railPaneReports" role="tabpanel" aria-labelledby="railTabReports">
                <?php if (rk_admin_can_any_page(['transactions', 'wallet'])): ?>
                <div class="admin-sidebar__section">
                    <button type="button" class="admin-sidebar__section-header" data-toggle-section="transactions">
                        <span class="admin-sidebar__section-title">Transaction</span><?php echo $rk_chev; ?>
                    </button>
                    <ul class="admin-sidebar__section-list">
                        <?php if (rk_admin_can_page('transactions')): $rk_tx = $admin_page === 'transactions' ? ((($_GET['type'] ?? 'online') === 'refund') ? 'refund' : 'online') : ''; ?>
                            <li><a class="admin-sidebar__item<?php echo $rk_tx === 'online' ? ' is-active' : ''; ?>" href="transactions?type=online"><span class="admin-sidebar__item-icon"><i class="bi bi-credit-card"></i></span><span class="admin-sidebar__item-label">Online Transaction</span></a></li>
                            <li><a class="admin-sidebar__item<?php echo $rk_tx === 'refund' ? ' is-active' : ''; ?>" href="transactions?type=refund"><span class="admin-sidebar__item-icon"><i class="bi bi-arrow-counterclockwise"></i></span><span class="admin-sidebar__item-label">Refund Transaction</span></a></li>
                        <?php endif; ?>
                        <?php if (rk_admin_can_page('wallet')): ?>
                            <li><a class="admin-sidebar__item<?php echo $admin_page === 'wallet' ? ' is-active' : ''; ?>" href="wallet"><span class="admin-sidebar__item-icon"><i class="bi bi-wallet2"></i></span><span class="admin-sidebar__item-label">Wallet</span></a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <?php endif; ?>
                <?php if (rk_admin_can_page('reports')): ?>

                <div class="admin-sidebar__section">
                    <button type="button" class="admin-sidebar__section-header" data-toggle-section="rep-sales">
                        <span class="admin-sidebar__section-title">Sales</span>
                        <span class="admin-sidebar__section-chevron">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="18 15 12 9 6 15"/>
                            </svg>
                        </span>
                    </button>
                    <ul class="admin-sidebar__section-list">
                        <li>
                            <a class="admin-sidebar__item<?php echo $report_type === 'overview' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars($report_link('overview')); ?>">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m7 14 4-4 3 3 5-6"/></svg>
                                </span>
                                <span class="admin-sidebar__item-label">Overview</span>
                            </a>
                        </li>
                        <li>
                            <a class="admin-sidebar__item<?php echo $report_type === 'orders' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars($report_link('orders')); ?>">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6h11"/><path d="M9 12h11"/><path d="M9 18h11"/><path d="m3 6 1 1 2-2"/><path d="m3 12 1 1 2-2"/><path d="m3 18 1 1 2-2"/></svg>
                                </span>
                                <span class="admin-sidebar__item-label">Order List</span>
                            </a>
                        </li>
                        <li>
                            <a class="admin-sidebar__item<?php echo $report_type === 'payments' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars($report_link('payments')); ?>">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M6 15h4"/></svg>
                                </span>
                                <span class="admin-sidebar__item-label">Payments</span>
                            </a>
                        </li>
                        <li>
                            <a class="admin-sidebar__item<?php echo $report_type === 'locations' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars($report_link('locations')); ?>">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                </span>
                                <span class="admin-sidebar__item-label">State Wise Sales / Locations</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="admin-sidebar__section">
                    <button type="button" class="admin-sidebar__section-header" data-toggle-section="rep-tax">
                        <span class="admin-sidebar__section-title">Bills &amp; Tax</span>
                        <span class="admin-sidebar__section-chevron">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="18 15 12 9 6 15"/>
                            </svg>
                        </span>
                    </button>
                    <ul class="admin-sidebar__section-list">
                        <li>
                            <a class="admin-sidebar__item<?php echo $report_type === 'bills' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars($report_link('bills')); ?>">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l3-2 3 2 3-2 3 2 3-2 1 1V2l-1 1-3-2-3 2-3-2-3 2-3-2Z"/><path d="M8 8h8"/><path d="M8 12h8"/><path d="M8 16h5"/></svg>
                                </span>
                                <span class="admin-sidebar__item-label">Bills</span>
                            </a>
                        </li>
                        <li>
                            <a class="admin-sidebar__item<?php echo $report_type === 'gst' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars($report_link('gst')); ?>">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="5" x2="5" y2="19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg>
                                </span>
                                <span class="admin-sidebar__item-label">GST Report</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="admin-sidebar__section">
                    <button type="button" class="admin-sidebar__section-header" data-toggle-section="rep-people">
                        <span class="admin-sidebar__section-title">Customers &amp; Products</span>
                        <span class="admin-sidebar__section-chevron">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="18 15 12 9 6 15"/>
                            </svg>
                        </span>
                    </button>
                    <ul class="admin-sidebar__section-list">
                        <li>
                            <a class="admin-sidebar__item<?php echo $report_type === 'customers' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars($report_link('customers')); ?>">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                </span>
                                <span class="admin-sidebar__item-label">Customer Wise Sales</span>
                            </a>
                        </li>
                        <li>
                            <a class="admin-sidebar__item<?php echo $report_type === 'products' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars($report_link('products')); ?>">
                                <span class="admin-sidebar__item-icon">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                                </span>
                                <span class="admin-sidebar__item-label">Product Wise Sales</span>
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="admin-sidebar__section">
                    <button type="button" class="admin-sidebar__section-header" data-toggle-section="rep-inventory">
                        <span class="admin-sidebar__section-title">Sales &amp; Inventory Summaries</span>
                        <span class="admin-sidebar__section-chevron"><i class="bi bi-chevron-up"></i></span>
                    </button>
                    <ul class="admin-sidebar__section-list">
                        <?php foreach (['categories'=>['Category Wise Sales','grid'], 'stock'=>['Stock Summary','boxes'], 'low-stock'=>['Low Stock Summary','exclamation-triangle'], 'shipping'=>['Shipping Charge','truck'], 'wallet'=>['Wallet Summary','wallet2'], 'preorders'=>['Pre Order Summary','calendar-check']] as $summary_key=>$summary): ?>
                        <li><a class="admin-sidebar__item<?php echo $report_type === $summary_key ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars($report_link($summary_key)); ?>">
                            <span class="admin-sidebar__item-icon"><i class="bi bi-<?php echo $summary[1]; ?>"></i></span>
                            <span class="admin-sidebar__item-label"><?php echo $summary[0]; ?></span>
                        </a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        </div>

        <!-- Panel Footer: User Profile Card -->
        <div class="admin-sidebar__panel-footer">
            <div class="admin-sidebar__panel-user">
                <img class="admin-sidebar__panel-avatar" id="globalSidebarAvatar"
                     src="<?php echo htmlspecialchars($sidebar_avatar); ?>"
                     alt="<?php echo htmlspecialchars($sidebar_name); ?>"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='grid';">
                <span class="admin-sidebar__panel-avatar-fallback" style="display:none;"><?php echo htmlspecialchars($sidebar_initials); ?></span>
                <div class="admin-sidebar__panel-user-info">
                    <span class="admin-sidebar__panel-user-name" id="globalSidebarName"><?php echo htmlspecialchars($sidebar_name); ?></span>
                    <span class="admin-sidebar__panel-user-role" id="globalSidebarRole"><?php echo htmlspecialchars($sidebar_role); ?></span>
                </div>
            </div>
            <div class="admin-sidebar__panel-footer-actions">

            </div>
        </div>

    </div>

</aside>
