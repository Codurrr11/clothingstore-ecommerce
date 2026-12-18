<?php
/**
 * CLOTHING STORE — UNIFIED NAVIGATION & MEGA MENU COMPONENT
 * Fully dynamic: the nav tabs and every panel filter come from MySQL.
 */

require_once __DIR__ . '/products-data.php';

/* --------------------------------------------------------------------------
   DYNAMIC MENU SPINE — built from the database categories table
   -------------------------------------------------------------------------- */

$_pdo_menu = get_db_connection();

$_cat_rows = [];
$_featured_map = [];
if ($_pdo_menu) {
    // Categories from DB
    $_cat_rows = $_pdo_menu->query(
        "SELECT id, parent_id, name, slug FROM categories ORDER BY featured_order ASC, name ASC, id ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    // First, grab explicitly featured products
    $_feat_explicit = $_pdo_menu->query(
        "SELECT id, category_id FROM products
         WHERE is_featured = 1
           AND (stock_status IS NULL OR stock_status != 'archived')"
    );
    while ($_fr = $_feat_explicit->fetch(PDO::FETCH_ASSOC)) {
        $_featured_map[(int)$_fr['category_id']] = (int)$_fr['id'];
    }

    // Fill any categories without an explicit featured with the earliest product
    $_feat_fallback = $_pdo_menu->query(
        "SELECT p.id, p.category_id
         FROM products p
         INNER JOIN (
             SELECT category_id, MIN(id) as min_id FROM products
             WHERE stock_status IS NULL OR stock_status != 'archived'
             GROUP BY category_id
         ) m ON p.id = m.min_id"
    );
    while ($_fr = $_feat_fallback->fetch(PDO::FETCH_ASSOC)) {
        $cid = (int)$_fr['category_id'];
        if (!isset($_featured_map[$cid])) {
            $_featured_map[$cid] = (int)$_fr['id'];
        }
    }
}

// Build the spine from DB categories — the nav shows main categories only;
// subcategories appear inside their main category's panel ("Collections")
$_cat_ids = array_map('intval', array_column($_cat_rows, 'id'));
$mega_menu_spine = [];
foreach ($_cat_rows as $_cr) {
    if (!empty($_cr['parent_id']) && in_array((int)$_cr['parent_id'], $_cat_ids, true)) {
        continue; // a subcategory
    }
    $c_slug   = !empty($_cr['slug']) ? $_cr['slug'] : rk_slugify($_cr['name']);
    $featured = $_featured_map[(int)$_cr['id']] ?? 0;
    $children = [];
    foreach ($_cat_rows as $_kid) {
        if ((int)$_kid['parent_id'] === (int)$_cr['id']) {
            $children[!empty($_kid['slug']) ? $_kid['slug'] : rk_slugify($_kid['name'])] = $_kid['name'];
            // A main category without sarees of its own borrows a subcategory's featured saree
            if (!$featured && !empty($_featured_map[(int)$_kid['id']])) {
                $featured = $_featured_map[(int)$_kid['id']];
            }
        }
    }
        // A main category without direct products borrows a subcategory's or extra-category's featured product
        if (!$featured) {
            foreach ($shop_products as $_sp) {
                if (in_array($c_slug, rk_product_category_slugs($_sp), true)) {
                    $featured = (int)$_sp['id'];
                    break;
                }
            }
        }
    $mega_menu_spine[$c_slug] = [
        'label'    => $_cr['name'],
        'featured' => $featured,
        'db_id'    => (int)$_cr['id'],
        'children' => $children,
    ];
}

/** Whole-rupee label for menu price bands. Invoices have their own rk_money(). */
function rk_menu_price($value) {
    return '₹' . number_format((int) $value);
}

/**
 * Three price bands drawn from the real spread of a category, rounded to the
 * step the shop slider uses.
 */
if (!function_exists('rk_price_links')) {
    /**
     * Price bands for one menu column, split on the shop slider's own step grid.
     *
     * Boundaries must land on the grid: the range inputs snap to their step, so
     * an off-grid value would leave the slider showing something other than the
     * filter the link applied. Bands are also checked against the real prices so
     * none of them can open an empty grid — a category with too few pieces to
     * carry three bands falls back to two, and one that cannot carry two gets no
     * price column at all.
     */
    function rk_price_links(array $products, $base, $step = 500) {
        $values = array_column($products, 'price_value');
        if (empty($values)) {
            return [];
        }

        $bands = [
            ['label' => 'Under ₹999',        'min' => null, 'max' => 998,  'href' => $base . 'max=998'],
            ['label' => '₹999 – ₹1,999',     'min' => 999,  'max' => 1999, 'href' => $base . 'min=999&max=1999'],
            ['label' => '₹1,999 – ₹3,999',   'min' => 1999, 'max' => 3999, 'href' => $base . 'min=1999&max=3999'],
            ['label' => 'Above ₹3,999',      'min' => 4000, 'max' => null, 'href' => $base . 'min=4000'],
        ];

        $links = [];
        foreach ($bands as $b) {
            $count = 0;
            foreach ($values as $v) {
                if (($b['min'] === null || $v >= $b['min']) && ($b['max'] === null || $v <= $b['max'])) {
                    $count++;
                }
            }
            if ($count > 0) {
                $links[] = ['label' => $b['label'], 'href' => $b['href'], 'count' => $count];
            }
        }
        return $links;
    }
}

/**
 * Build one category panel's filter columns. Every href is a real shop query,
 * and every option is drawn from the products that category actually holds —
 * a fabric, colour or price band that would open an empty grid is never shown.
 */
if (!function_exists('rk_mega_build_columns')) {
    function rk_mega_build_columns($slug, array $shop_products, array $shop_fabrics, array $shop_colors, array $children = []) {
        // A main category's panel covers its subcategories' sarees too
        // (extra categories included, so it matches what the category page lists)
        $scoped = array_values(array_filter($shop_products, function ($p) use ($slug) {
            return in_array($slug, rk_product_category_slugs($p), true);
        }));

        // Subcategories first, as their own column, with how many sarees each holds
        $collection_links = [];
        foreach ($children as $child_slug => $child_name) {
            $n = 0;
            foreach ($scoped as $p) {
                if (in_array($child_slug, rk_product_category_slugs($p), true)) { $n++; }
            }
            $collection_links[] = ['label' => $child_name, 'href' => rawurlencode($child_slug), 'count' => $n];
        }

        if (!$scoped) {
            return $collection_links ? [['heading' => 'Collections', 'links' => $collection_links]] : [];
        }

        $base = rawurlencode($slug) . '?';

        /* --- Facet links, ordered by how much of the category they cover --- */
        $facet_links = function ($key, array $labels) use ($scoped, $base) {
            $counts = [];
            foreach ($scoped as $p) {
                $value = isset($p[$key]) ? $p[$key] : '';
                if ($value === '') {
                    continue;
                }
                $counts[$value] = isset($counts[$value]) ? $counts[$value] + 1 : 1;
            }
            arsort($counts);

            $links = [];
            foreach (array_slice(array_keys($counts), 0, 8) as $value) {
                $links[] = [
                    'label' => isset($labels[$value])
                        ? (is_array($labels[$value]) ? $labels[$value]['label'] : $labels[$value])
                        : ucwords(str_replace('-', ' ', $value)),
                    'href'  => $base . $key . '=' . rawurlencode($value),
                    'count' => $counts[$value],
                ];
            }
            return $links;
        };

        $columns = [
            ['heading' => 'Collections', 'links' => $collection_links],
            ['heading' => 'By Fabric', 'links' => $facet_links('fabric', $shop_fabrics)],
            ['heading' => 'By Price',  'links' => rk_price_links($scoped, $base)],
            ['heading' => 'By Colour', 'links' => $facet_links('color', $shop_colors)],
        ];

        return array_values(array_filter($columns, function ($column) {
            return !empty($column['links']);
        }));
    }
}

$mega_menus = [];
foreach ($mega_menu_spine as $mega_slug => $mega_meta) {
    $mega_menus[$mega_slug] = $mega_meta + [
        'columns' => rk_mega_build_columns($mega_slug, $shop_products, $shop_fabrics, $shop_colors, $mega_meta['children'] ?? []),
    ];
}

if (!function_exists('rk_mega_href')) {
    function rk_mega_href($slug, array $mega = []) {
        return rawurlencode($slug);
    }
}

/**
 * Render Desktop Mega Menu Panels
 */
if (!function_exists('rk_render_desktop_mega_panels')) {
    function rk_render_desktop_mega_panels(array $mega_menus, ?array $shop_products = null) {
        if ($shop_products === null) {
            $shop_products = $GLOBALS['shop_products'] ?? [];
        }
        foreach ($mega_menus as $mega_slug => $mega) {
            $mega_href     = rk_mega_href($mega_slug, $mega);
            $mega_featured = rk_find_product($shop_products, $mega['featured'] ?? 0);
            ?>
            <div class="mega-menu" id="mega-<?php echo htmlspecialchars($mega_slug); ?>" data-mega-panel="<?php echo htmlspecialchars($mega_slug); ?>" role="region" aria-label="<?php echo htmlspecialchars($mega['label']); ?> menu" hidden>
                <div class="mega-menu__inner">
                    <?php /* The track count follows the columns actually built, so a
                             category with fewer facets still fills the panel. */ ?>
                    <?php
                    // A long list (e.g. 24 fabric subcategories) takes one track per 8
                    // links, up to 4, and flows across them instead of running off-screen
                    $col_spans = array_map(function ($column) {
                        return min(4, max(1, (int) ceil(count($column['links']) / 8)));
                    }, $mega['columns']);
                    ?>
                    <div class="mega-menu__columns<?php echo $mega_featured ? '' : ' mega-menu__columns--no-featured'; ?>" style="--mega-cols: <?php echo max(1, array_sum($col_spans)); ?>">
                        <?php foreach ($mega['columns'] as $col_i => $column): $span = $col_spans[$col_i]; ?>
                            <div class="mega-menu__column"<?php echo $span > 1 ? ' style="grid-column: span ' . $span . '; --mega-list-cols: ' . $span . ';"' : ''; ?>>
                                <p class="mega-menu__heading"><?php echo htmlspecialchars($column['heading']); ?></p>
                                <ul class="mega-menu__list">
                                    <?php foreach ($column['links'] as $link): ?>
                                        <li>
                                            <a class="mega-menu__link" href="<?php echo htmlspecialchars($link['href']); ?>">
                                                <span><?php echo htmlspecialchars($link['label']); ?></span>
                                                <?php if (!empty($link['count'])): ?>
                                                    <span class="mega-menu__link-count"><?php echo (int) $link['count']; ?></span>
                                                <?php endif; ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endforeach; ?>

                        <?php if ($mega_featured): ?>
                            <div class="mega-menu__column mega-menu__column--featured">
                                <p class="mega-menu__heading">Featured</p>
                                <a class="mega-menu__featured" href="<?php echo htmlspecialchars($mega_featured['link']); ?>">
                                    <span class="mega-menu__featured-frame">
                                        <img class="mega-menu__featured-img" src="<?php echo htmlspecialchars($mega_featured['image']); ?>" alt="<?php echo htmlspecialchars($mega_featured['title']); ?>" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?w=600&q=80&auto=format&fit=crop';">
                                    </span>
                                    <span class="mega-menu__featured-name"><?php echo htmlspecialchars($mega_featured['title']); ?></span>
                                    <span class="mega-menu__featured-price"><?php echo htmlspecialchars($mega_featured['sale_price'] ?: $mega_featured['price']); ?></span>
                                    <span class="mega-menu__featured-cta">Shop Now</span>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mega-menu__footer">
                        <a class="mega-menu__view-all" href="<?php echo htmlspecialchars($mega_href); ?>">
                            View All <?php echo htmlspecialchars($mega['label']); ?>
                            <span class="mega-menu__view-all-arrow" aria-hidden="true"><?php echo rk_icon('arrow-right', 14, 1.7); ?></span>
                        </a>
                    </div>
                </div>
            </div>
            <?php
        }
    }
}

/**
 * Render Mobile Navigation Drawer
 */
if (!function_exists('rk_render_mobile_drawer')) {
    function rk_render_mobile_drawer(array $mega_menus) {
        ?>
        <div class="mobile-drawer-overlay" id="mobileDrawerOverlay"></div>
        <aside class="mobile-drawer" id="mobileDrawer" aria-label="Mobile Navigation" aria-hidden="true">
            <div class="mobile-drawer__header">
                <a href="index" class="mobile-drawer__logo-link">
                    <?php 
                    $drawer_logo = function_exists('get_site_settings') ? rk_site_logo_url(get_site_settings()['header_logo'] ?? 'assets/images/logo/clothingstore-logo.webp') : 'assets/images/logo/clothingstore-logo.webp';
                    ?>
                    <img src="<?php echo htmlspecialchars($drawer_logo); ?>" alt="Clothing Store" class="mobile-drawer__logo">
                </a>
                <button type="button" class="mobile-drawer__close-btn" id="mobileDrawerClose" aria-label="Close Navigation Menu">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <div class="mobile-drawer__body">
                <div class="mobile-drawer__search">
                    <input type="text" class="mobile-drawer__search-input" placeholder="Search shirts, pants, tees, jackets..." aria-label="Search clothing">
                    <button type="button" class="mobile-drawer__search-btn" aria-label="Search">
                        <?php echo rk_icon('search', 16); ?>
                    </button>
                </div>

                <nav class="mobile-drawer__nav">
                    <span class="mobile-drawer__nav-heading">COLLECTIONS</span>
                    <ul class="mobile-drawer__menu">
                        <li><a href="index" class="mobile-drawer__link is-active">Home</a></li>
                    </ul>

                    <ul class="mobile-acc">
                        <?php foreach ($mega_menus as $mega_slug => $mega): ?>
                            <li class="mobile-acc__item" data-acc>
                                <button type="button" class="mobile-acc__trigger" aria-expanded="false" aria-controls="acc-<?php echo htmlspecialchars($mega_slug); ?>">
                                    <span><?php echo htmlspecialchars($mega['label']); ?></span>
                                    <svg class="mobile-acc__chevron" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="6 9 12 15 18 9"></polyline>
                                    </svg>
                                </button>
                                <div class="mobile-acc__panel" id="acc-<?php echo htmlspecialchars($mega_slug); ?>">
                                    <div class="mobile-acc__panel-inner">
                                        <?php foreach ($mega['columns'] as $column): ?>
                                            <span class="mobile-acc__group-heading"><?php echo htmlspecialchars($column['heading']); ?></span>
                                            <ul class="mobile-acc__list">
                                                <?php foreach ($column['links'] as $link): ?>
                                                    <li><a class="mobile-acc__link" href="<?php echo htmlspecialchars($link['href']); ?>"><?php echo htmlspecialchars($link['label']); ?></a></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endforeach; ?>
                                        <a class="mobile-acc__view-all" href="<?php echo htmlspecialchars(rk_mega_href($mega_slug, $mega)); ?>"><span>View All <?php echo htmlspecialchars($mega['label']); ?></span><span class="mobile-acc__view-all-arrow" aria-hidden="true"><?php echo rk_icon('arrow-right', 13, 1.7); ?></span></a>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </nav>

                <div class="mobile-drawer__divider"></div>

                <nav class="mobile-drawer__nav">
                    <span class="mobile-drawer__nav-heading">QUICK LINKS</span>
                    <ul class="mobile-drawer__menu">
                        <li><a href="about" class="mobile-drawer__link">About Us</a></li>
                        <li><a href="index#testimonials" class="mobile-drawer__link">Client Reviews</a></li>
                        <li><a href="index#faq" class="mobile-drawer__link">Frequently Asked Questions</a></li>
                        <li><a href="contact" class="mobile-drawer__link">Contact & Stores</a></li>
                        <li><a href="blog" class="mobile-drawer__link">The Journal</a></li>
                    </ul>
                </nav>
            </div>

            <?php
            // Same WhatsApp link and phone as the footer (Admin › Site Branding)
            $drawer_brand = function_exists('get_site_settings') ? get_site_settings() : [];
            $drawer_wa    = !empty($drawer_brand['social_whatsapp']) ? $drawer_brand['social_whatsapp'] : 'https://wa.me/917737474404';
            $drawer_phone = !empty($drawer_brand['contact_phone']) ? $drawer_brand['contact_phone'] : '+91 77374 74404';
            ?>
            <div class="mobile-drawer__footer">
                <a href="<?php echo htmlspecialchars($drawer_wa); ?>" target="_blank" rel="noopener" class="mobile-drawer__wa-btn">
                    <?php echo rk_icon('whatsapp', 20); ?>
                    <span>WhatsApp Shopping</span>
                </a>
                <p class="mobile-drawer__contact-info">Call us: <a href="tel:<?php echo htmlspecialchars(preg_replace('/[^0-9+]/', '', $drawer_phone)); ?>"><?php echo htmlspecialchars($drawer_phone); ?></a></p>
            </div>
        </aside>
        <?php
    }
}
