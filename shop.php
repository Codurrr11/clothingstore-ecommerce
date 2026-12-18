<?php
/**
 * SHOP / SAREE LISTING PAGE
 *
 * Filter sidebar + product grid. /shop renders the full catalogue; a category
 * page (/<slug>) renders only that category's sarees, so each one is a distinct
 * page for search engines. Fabric, colour, price, sorting and pagination run
 * client side in assets/js/shop.js over whatever was rendered; changing the
 * category on a category page navigates to the matching listing.
 */

/* Shared catalogue + taxonomy — single source of truth for every product page */
require_once __DIR__ . '/includes/products-data.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/seo.php';

$user_wishlist_ids = is_customer_logged_in() ? get_customer_wishlist_ids((int)$_SESSION['customer_id']) : [];

/* --------------------------------------------------------------------------
   Incoming filters from the mega menu and footer, e.g.
   shop.php?category=banarasi&fabric=pure-silk&color=maroon&min=6000&max=12000&sort=newest
   Each one is validated against the catalogue and pre-applied below, so the
   sidebar, the slider and the sort select all open in the requested state.
   -------------------------------------------------------------------------- */
$rk_pick = function ($key, array $allowed) {
    $raw = isset($_GET[$key]) ? strtolower(trim($_GET[$key])) : '';
    if ($raw === '') {
        return [];
    }
    $out = [];
    foreach (explode(',', $raw) as $value) {
        $value = trim($value);
        if ($value === '') continue;
        if (array_key_exists($value, $allowed) && !in_array($value, $out, true)) {
            $out[] = $value;
        } else {
            // Check alias/partial match against slugs or labels
            foreach ($allowed as $k => $lbl) {
                if ((strpos($k, $value) !== false || strpos(strtolower($lbl), $value) !== false) && !in_array($k, $out, true)) {
                    $out[] = $k;
                    break;
                }
            }
        }
    }
    return $out;
};

$color_labels = array_map(function ($c) { return $c['label']; }, $shop_colors);

$active_categories = $rk_pick('category', $shop_categories);
$active_fabrics    = $rk_pick('fabric', $shop_fabrics);
$active_colors     = $rk_pick('color', $color_labels);
$active_tag        = isset($_GET['tag']) ? strtolower(trim($_GET['tag'])) : '';

/* Kept for the single-select markup already in the sidebar */
$active_category = $active_categories ? $active_categories[0] : '';

$allowed_sorts = ['default', 'price-asc', 'price-desc', 'newest', 'popularity'];
$active_sort   = isset($_GET['sort']) ? strtolower(trim($_GET['sort'])) : 'default';
if (!in_array($active_sort, $allowed_sorts, true)) {
    $active_sort = 'default';
}

/* The sarees this page lists: one category's on a category page, else all */
$rk_category_page = $rk_category_page ?? null;
$rk_listing = $rk_category_page === null ? $shop_products : array_values(array_filter($shop_products, function ($p) use ($rk_category_page) {
    return in_array($rk_category_page, rk_product_category_slugs($p), true);
}));

/* Facet counts for the sidebar. Categories always count the whole catalogue;
   fabric and colour count only what this page lists. */
$category_counts = array_fill_keys(array_keys($shop_categories), 0);
$fabric_counts   = array_fill_keys(array_keys($shop_fabrics), 0);
$color_counts    = array_fill_keys(array_keys($shop_colors), 0);
foreach ($shop_products as $p) {
    // Main, extra and parent categories, each counted once per saree
    foreach (rk_product_category_slugs($p) as $cs) {
        if (isset($category_counts[$cs])) { $category_counts[$cs]++; }
    }
}
foreach ($rk_listing as $p) {
    if (isset($fabric_counts[$p['fabric']]))     { $fabric_counts[$p['fabric']]++; }
    if (isset($color_counts[$p['color']]))       { $color_counts[$p['color']]++; }
}

/* A category page offers only the fabrics and colours it stocks, plus any
   already selected in the URL so that filter can still be removed. */
$rk_show_facet = function ($count, $slug, array $active) use ($rk_category_page) {
    return $rk_category_page === null || $count > 0 || in_array($slug, $active, true);
};

/* Price range bounds, rounded out to the slider step */
$price_step  = 500;
$price_floor = 0;
$max_price   = !empty($rk_listing) ? max(array_column($rk_listing, 'price_value')) : 30000;
$price_ceil  = (int) (ceil($max_price / $price_step) * $price_step);

/* Incoming price window, clamped to the slider's own bounds */
$active_min = isset($_GET['min']) && is_numeric($_GET['min']) ? (int) $_GET['min'] : $price_floor;
$active_max = isset($_GET['max']) && is_numeric($_GET['max']) ? (int) $_GET['max'] : $price_ceil;
$active_min = max($price_floor, min($active_min, $price_ceil));
$active_max = max($price_floor, min($active_max, $price_ceil));
if ($active_min > $active_max) {
    list($active_min, $active_max) = [$active_max, $active_min];
}

/* --------------------------------------------------------------------------
   SEO: one URL per listing.
   - shop?category=<x> (one category) 301s to the category's own page /<slug>,
     keeping any other filters in the query string.
   - A category page is canonical at /<slug>; the full catalogue at /shop.
   - Extra filters (fabric, colour, price, sort, tag) only re-order or narrow
     the same listing, so those URLs point their canonical at the base page
     and are kept out of the index.
   -------------------------------------------------------------------------- */
if ($rk_category_page === null && count($active_categories) === 1 && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $rk_rest = $_GET;
    unset($rk_rest['category']);
    header('Location: ' . rk_category_url($active_categories[0]) . ($rk_rest ? '?' . http_build_query($rk_rest) : ''), true, 301);
    exit;
}

$rk_filter_keys = ['fabric', 'color', 'min', 'max', 'sort', 'tag', 'category'];
$rk_is_filtered = (bool)array_intersect($rk_filter_keys, array_keys(array_filter($_GET, function ($v) { return $v !== ''; })));
if ($rk_category_page !== null) {
    // The router sets ?category itself; that alone is not a filter
    $rk_is_filtered = (bool)array_intersect(array_diff($rk_filter_keys, ['category']), array_keys(array_filter($_GET, function ($v) { return $v !== ''; })));
}

$rk_cat_count = $rk_category_page !== null ? ($category_counts[$rk_category_page] ?? 0) : count($shop_products);
$rk_cat_image = '';
if ($rk_category_page !== null) {
    $rk_cat_name = $shop_categories[$rk_category_page];
    $rk_cat_desc = '';
    if (function_exists('get_db_connection') && ($rk_pdo = get_db_connection())) {
        $rk_stmt = $rk_pdo->prepare("SELECT `description`, `image` FROM `categories` WHERE `slug` = :s LIMIT 1");
        $rk_stmt->execute([':s' => $rk_category_page]);
        $rk_cat_data = $rk_stmt->fetch() ?: [];
        $rk_cat_desc = (string)($rk_cat_data['description'] ?? '');
        if (!empty($rk_cat_data['image'])) {
            $rk_cat_image = rk_frontend_image_url($rk_cat_data['image']);
            if (!preg_match('~^https?://~i', $rk_cat_image) && !is_file(__DIR__ . '/' . $rk_cat_image)) {
                $rk_cat_image = '';
            }
        }
    }
    $rk_cat_title = $rk_cat_name;
    // Subcategory pages show their main category in the trail; main category
    // pages list their subcategories as quick links
    $rk_parent_slug  = $shop_category_parent[$rk_category_page] ?? '';
    $rk_parent_name  = $rk_parent_slug !== '' ? ($shop_categories[$rk_parent_slug] ?? '') : '';
    $rk_parent_title = $rk_parent_name;
    $rk_subcats      = $shop_category_children[$rk_category_page] ?? [];
    if ($rk_parent_name !== '' && array_search($rk_cat_name, $shop_categories, true) !== $rk_category_page) {
        $rk_cat_title = $rk_parent_name . ' ' . $rk_cat_title;
    }
    $page_title       = $rk_cat_title . ' Online | Clothing Store';
    $page_description = $rk_cat_desc !== ''
        ? $rk_cat_desc
        : 'Shop ' . $rk_cat_count . ' ' . $rk_cat_title . ' at Clothing Store. Real product photos, secure checkout and delivery across India.';
    $page_canonical   = rk_category_url($rk_category_page);
    $rk_trail = [['Home', ''], ['Shop', 'shop']];
    if ($rk_parent_slug !== '') {
        $rk_trail[] = [$rk_parent_title, rk_category_url($rk_parent_slug)];
    }
    $rk_trail[]  = [$rk_cat_title, $page_canonical];
    $page_schema = [rk_schema_breadcrumbs($rk_trail)];
} else {
    $page_title       = 'Shop Clothing Online: Shirts, Pants, T-Shirts & Jackets | Clothing Store';
    $page_description = 'Browse ' . $rk_cat_count . ' shirts, pants, t-shirts and jackets. Filter by fabric, colour and price; delivered across India.';
    $page_canonical   = 'shop';
    $page_schema      = [rk_schema_breadcrumbs([['Home', ''], ['Shop', 'shop']])];
}
if ($rk_is_filtered) {
    $page_robots = 'noindex,follow';
}

// Category shares use a photo from that collection, never a product from another category.
foreach ($shop_products as $rk_share_product) {
    if ($rk_category_page === null || in_array($rk_category_page, rk_product_category_slugs($rk_share_product), true)) {
        $page_image = $rk_share_product['image'] ?? '';
        break;
    }
}

/* Page-scoped assets — hooks consumed by includes/header.php + includes/footer.php */
$page_css   = ['assets/css/shop.css'];
$page_js    = ['assets/js/shop.js'];

include 'includes/header.php';
?>

<main class="site-main shop-page" id="shopPage"<?php echo $rk_category_page !== null ? ' data-category-page="' . htmlspecialchars($rk_category_page) . '"' : ''; ?>>

    <!-- Page header: the visible H1, breadcrumb trail and category copy -->
    <header class="shop-hero shop-collection-hero">
        <div class="shop-collection-hero__inner<?= $rk_cat_image !== '' ? ' shop-collection-hero__inner--with-image' : '' ?>">
          <div class="shop-collection-hero__content">
        <nav class="shop-hero__crumbs" aria-label="Breadcrumb">
            <a class="shop-hero__crumb-link" href="./">Home</a>
            <span class="shop-hero__crumb-sep" aria-hidden="true">/</span>
            <?php if ($rk_category_page !== null): ?>
                <a class="shop-hero__crumb-link" href="shop">Shop</a>
                <span class="shop-hero__crumb-sep" aria-hidden="true">/</span>
                <?php if ($rk_parent_slug !== ''): ?>
                    <a class="shop-hero__crumb-link" href="<?php echo htmlspecialchars(rk_category_url($rk_parent_slug)); ?>"><?php echo htmlspecialchars($rk_parent_title); ?></a>
                    <span class="shop-hero__crumb-sep" aria-hidden="true">/</span>
                <?php endif; ?>
                <span class="shop-hero__crumb--current" aria-current="page"><?php echo htmlspecialchars($rk_cat_title); ?></span>
            <?php else: ?>
                <span class="shop-hero__crumb--current" aria-current="page">Shop</span>
            <?php endif; ?>
        </nav>
        <h1 class="shop-hero__title"><?php echo htmlspecialchars($rk_category_page !== null ? $rk_cat_title : 'All Clothing'); ?></h1>
        <?php if ($rk_category_page !== null && trim($rk_cat_desc) !== ''): ?>
            <p class="shop-hero__lead"><?php echo nl2br(htmlspecialchars(trim($rk_cat_desc))); ?></p>
        <?php endif; ?>
          </div>
          <?php if ($rk_cat_image !== ''): ?>
            <img class="shop-collection-hero__image" src="<?= htmlspecialchars($rk_cat_image) ?>" alt="" width="440" height="320" fetchpriority="high">
          <?php endif; ?>
        </div>
    </header>

    <!-- ==========================================================
         FILTERS + GRID
         ========================================================== -->
    <div class="shop-layout">
        <div class="shop-layout__inner">

            <!-- SIDEBAR FILTERS -->
            <aside class="shop-filters" id="shopFilters" aria-label="Product Filters">

                <div class="shop-filters__head">
                    <h2 class="shop-filters__heading">Filter</h2>
                    <button type="button" class="shop-filters__clear" id="shopFiltersClear" hidden>Clear All</button>
                    <button type="button" class="shop-filters__close" id="shopFiltersClose" aria-label="Close Filters">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                </div>

                <!-- CATEGORY -->
                <div class="shop-filters__group">
                    <h3 class="shop-filters__group-title">Category</h3>
                    <ul class="shop-filters__list">
                        <?php foreach ($shop_categories as $slug => $label): ?>
                            <li class="<?php echo !empty($shop_category_parent[$slug]) ? 'shop-filters__item--sub' : ''; ?>">
                                <label class="shop-filters__check">
                                    <input type="checkbox"
                                           class="shop-filters__check-input"
                                           data-group="category"
                                           value="<?php echo htmlspecialchars($slug); ?>"
                                           <?php echo in_array($slug, $active_categories, true) ? 'checked' : ''; ?>>
                                    <span class="shop-filters__box" aria-hidden="true"></span>
                                    <span class="shop-filters__check-text"><?php echo htmlspecialchars($label); ?></span>
                                    <span class="shop-filters__count"><?php echo (int) $category_counts[$slug]; ?></span>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- PRICE -->
                <div class="shop-filters__group">
                    <h3 class="shop-filters__group-title">Price</h3>

                    <div class="shop-filters__price-values">
                        <span id="shopPriceOutMin">₹<?php echo number_format($active_min); ?></span>
                        <span class="shop-filters__price-dash" aria-hidden="true"></span>
                        <span id="shopPriceOutMax">₹<?php echo number_format($active_max); ?></span>
                    </div>

                    <div class="shop-range">
                        <div class="shop-range__track" aria-hidden="true">
                            <div class="shop-range__fill" id="shopPriceFill"></div>
                        </div>
                        <input type="range"
                               class="shop-range__input"
                               id="shopPriceMin"
                               min="<?php echo (int) $price_floor; ?>"
                               max="<?php echo (int) $price_ceil; ?>"
                               step="<?php echo (int) $price_step; ?>"
                               value="<?php echo (int) $active_min; ?>"
                               aria-label="Minimum price">
                        <input type="range"
                               class="shop-range__input"
                               id="shopPriceMax"
                               min="<?php echo (int) $price_floor; ?>"
                               max="<?php echo (int) $price_ceil; ?>"
                               step="<?php echo (int) $price_step; ?>"
                               value="<?php echo (int) $active_max; ?>"
                               aria-label="Maximum price">
                    </div>

                    <p class="shop-filters__price-caption">Drag to set your range</p>
                </div>

                <!-- FABRIC -->
                <div class="shop-filters__group">
                    <h3 class="shop-filters__group-title">Fabric</h3>
                    <ul class="shop-filters__list">
                        <?php foreach ($shop_fabrics as $slug => $label): ?>
                            <?php if (!$rk_show_facet($fabric_counts[$slug], $slug, $active_fabrics)) { continue; } ?>
                            <li>
                                <label class="shop-filters__check">
                                    <input type="checkbox"
                                           class="shop-filters__check-input"
                                           data-group="fabric"
                                           value="<?php echo htmlspecialchars($slug); ?>"
                                           <?php echo in_array($slug, $active_fabrics, true) ? 'checked' : ''; ?>>
                                    <span class="shop-filters__box" aria-hidden="true"></span>
                                    <span class="shop-filters__check-text"><?php echo htmlspecialchars($label); ?></span>
                                    <span class="shop-filters__count"><?php echo (int) $fabric_counts[$slug]; ?></span>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- COLOUR -->
                <?php if ($shop_colors): ?>
                <div class="shop-filters__group">
                    <h3 class="shop-filters__group-title">Colour</h3>
                    <ul class="shop-filters__list">
                        <?php foreach ($shop_colors as $slug => $color): ?>
                            <?php if (!$rk_show_facet($color_counts[$slug], $slug, $active_colors)) { continue; } ?>
                            <li>
                                <label class="shop-filters__check">
                                    <input type="checkbox"
                                           class="shop-filters__check-input"
                                           data-group="color"
                                           value="<?php echo htmlspecialchars($slug); ?>"
                                           <?php echo in_array($slug, $active_colors, true) ? 'checked' : ''; ?>>
                                    <span class="shop-filters__box" aria-hidden="true"></span>
                                    <span class="shop-filters__check-text"><?php echo htmlspecialchars($color['label']); ?></span>
                                    <span class="shop-filters__count"><?php echo (int) $color_counts[$slug]; ?></span>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

            </aside>

            <div class="shop-filters__overlay" id="shopFiltersOverlay"></div>

            <!-- PRODUCT COLUMN -->
            <div class="shop-main">

                <!-- TOOLBAR -->
                <div class="shop-toolbar">
                    <div class="shop-toolbar__left">
                        <button type="button" class="shop-filter-toggle" id="shopFilterToggle" aria-expanded="false" aria-controls="shopFilters">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                <line x1="4" y1="7" x2="20" y2="7"></line>
                                <line x1="7" y1="12" x2="17" y2="12"></line>
                                <line x1="10" y1="17" x2="14" y2="17"></line>
                            </svg>
                            <span>Filter</span>
                            <span class="shop-filter-toggle__count" id="shopFilterToggleCount" hidden>0</span>
                        </button>
                    <?php $rk_total = count($rk_listing); ?>
                    <p class="shop-toolbar__count" id="shopResultCount"><?php echo $rk_total ? 'Showing 1–' . min(12, $rk_total) . ' of ' . $rk_total . ($rk_total === 1 ? ' item' : ' items') : 'No products match your selection'; ?></p>
                    </div>

                    <div class="shop-sort">
                        <label class="shop-sort__label" for="shopSort">Sort by</label>
                        <select class="shop-sort__select" id="shopSort">
                            <option value="default"<?php echo $active_sort === 'default' ? ' selected' : ''; ?>>Default Sorting</option>
                            <option value="price-asc"<?php echo $active_sort === 'price-asc' ? ' selected' : ''; ?>>Price — Low to High</option>
                            <option value="price-desc"<?php echo $active_sort === 'price-desc' ? ' selected' : ''; ?>>Price — High to Low</option>
                            <option value="newest"<?php echo $active_sort === 'newest' ? ' selected' : ''; ?>>Newest Arrivals</option>
                            <option value="popularity"<?php echo $active_sort === 'popularity' ? ' selected' : ''; ?>>Popularity</option>
                        </select>
                    </div>
                </div>

                <!-- ACTIVE FILTER PILLS (rendered by shop.js) -->
                <div class="shop-active" id="shopActiveFilters" hidden></div>

                <!-- GRID -->
                <div class="shop-grid" id="shopGrid">
                    <?php foreach ($rk_listing as $item): ?>
                        <?php
                        $title      = $item['title'];
                        $price      = $item['price'];
                        $sale_price = $item['sale_price'] ?? null;
                        $image      = $item['image'];
                        $badge      = $item['badge'] ?? null;
                        $badge_type = $item['badge_type'] ?? 'gold';
                        $cat_label  = $shop_categories[$item['category']] ?? '';
                        $link       = $item['link'];
                        ?>
                        <div class="shop-grid__item"
                             data-category="<?php echo htmlspecialchars(rk_product_category_path($item)); ?>"
                             data-fabric="<?php echo htmlspecialchars($item['fabric']); ?>"
                             data-color="<?php echo htmlspecialchars($item['color']); ?>"
                             data-tags="<?php echo htmlspecialchars($item['tags'] ?? ''); ?>"
                             data-price="<?php echo (int) $item['price_value']; ?>"
                             data-added="<?php echo (int) $item['added']; ?>"
                             data-popularity="<?php echo (int) $item['popularity']; ?>">

                            <div class="product-card">
                                <a href="<?php echo htmlspecialchars($link); ?>" class="product-card__link" aria-label="<?php echo htmlspecialchars($title); ?>">

                                    <div class="product-card__image-wrap">
                                        <img src="<?php echo htmlspecialchars($image); ?>"
                                             alt="<?php echo htmlspecialchars($title); ?>"
                                             class="product-card__image"
                                             width="600" height="900"
                                             loading="lazy"
                                             decoding="async"
                                             onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?w=600&q=80&auto=format&fit=crop';">

                                        <?php if ($badge): ?>
                                            <span class="product-card__badge product-card__badge--<?php echo htmlspecialchars($badge_type); ?>"><?php echo htmlspecialchars($badge); ?></span>
                                        <?php endif; ?>

                                        <button type="button" class="product-card__wishlist-btn js-wishlist-toggle <?php echo in_array((int)$item['id'], $user_wishlist_ids, true) ? 'is-active' : ''; ?>" data-product-id="<?php echo (int)$item['id']; ?>" aria-label="Add to Wishlist">
                                            <svg class="product-card__heart-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"></path>
                                            </svg>
                                        </button>

                                        <button type="button" class="product-card__cart-btn js-add-cart" data-product-id="<?php echo (int)$item['id']; ?>" aria-label="Add to Cart">
                                            <svg class="product-card__cart-plus" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
                                                <path d="M3 6h18"></path>
                                                <path d="M16 10a4 4 0 0 1-8 0"></path>
                                            </svg>
                                            <span>Add to Cart</span>
                                        </button>
                                    </div>

                                    <div class="product-card__info">
                                        <p class="product-card__meta"><?php echo htmlspecialchars($cat_label); ?></p>
                                        <h3 class="product-card__title"><?php echo htmlspecialchars($title); ?></h3>
                                        <div class="product-card__price-row">
                                            <?php if ($sale_price): ?>
                                                <span class="product-card__price product-card__price--sale"><?php echo htmlspecialchars($sale_price); ?></span>
                                                <span class="product-card__price product-card__price--original"><?php echo htmlspecialchars($price); ?></span>
                                            <?php else: ?>
                                                <span class="product-card__price"><?php echo htmlspecialchars($price); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                </a>
                            </div>

                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- EMPTY STATE -->
                <div class="shop-empty" id="shopEmpty" hidden>
                    <h2 class="shop-empty__title">No products found</h2>
                    <p class="shop-empty__text">Try widening your price range or removing a filter.</p>
                    <button type="button" class="shop-empty__btn" id="shopEmptyClear">Clear All Filters</button>
                </div>

                <!-- PAGINATION (rendered by shop.js) -->
                <nav class="shop-pagination" id="shopPagination" aria-label="Pagination"></nav>

            </div>

        </div>
    </div>

</main>

<?php include 'includes/footer.php'; ?>
