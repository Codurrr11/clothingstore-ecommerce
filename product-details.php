<?php
/**
 * PRODUCT DETAILS PAGE
 *
 * Reached as /<product-slug>, which .htaccess rewrites to
 * product-details.php?slug=<slug>. The legacy ?id=<id> form still resolves and
 * is redirected to the slug URL so old links and bookmarks keep working.
 *
 * Reads the shared catalogue in includes/products-data.php — the same array
 * shop.php and the homepage sliders consume. Gallery, options and tabs are
 * driven by assets/js/product-details.js; nothing here needs a page reload.
 */

require_once __DIR__ . '/includes/products-data.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/seo.php';

if (!get_db_connection()) {
    require __DIR__ . '/503.php';
    exit;
}

$user_wishlist_ids = is_customer_logged_in() ? get_customer_wishlist_ids((int)$_SESSION['customer_id']) : [];

$product = null;

if (isset($_GET['slug']) && $_GET['slug'] !== '') {
    $product = rk_find_product_by_slug($shop_products, $_GET['slug']);
}

/* Legacy ?id= link: resolve it, then send the browser to the slug URL */
if ($product === null && isset($_GET['id'])) {
    $product = rk_find_product($shop_products, (int) $_GET['id']);
    if ($product !== null && !headers_sent()) {
        $review_suffix = (($_GET['write-review'] ?? '') === '1') ? '?write-review=1#productReviewsSection' : '';
        header('Location: ' . rk_product_url($product) . $review_suffix, true, 301);
        exit;
    }
}

if ($product === null && (isset($_GET['slug']) || isset($_GET['id']))) {
    try {
        require_once __DIR__ . '/admin/includes/db.php';
        $pdo = get_db_connection();
        $db_row = null;
        if (isset($_GET['slug']) && $_GET['slug'] !== '') {
            $stmt = $pdo->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug FROM `products` p LEFT JOIN `categories` c ON p.category_id = c.id WHERE p.slug = :slug LIMIT 1");
            $stmt->execute([':slug' => $_GET['slug']]);
            $db_row = $stmt->fetch();
        } elseif (isset($_GET['id'])) {
            $stmt = $pdo->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug FROM `products` p LEFT JOIN `categories` c ON p.category_id = c.id WHERE p.id = :id LIMIT 1");
            $stmt->execute([':id' => (int)$_GET['id']]);
            $db_row = $stmt->fetch();
        }
        if ($db_row) {
            $img_stmt = $pdo->prepare("SELECT `image_path` FROM `product_images` WHERE `product_id` = :pid ORDER BY `is_primary` DESC, `sort_order` ASC, `id` ASC");
            $img_stmt->execute([':pid' => $db_row['id']]);
            $gallery_imgs = $img_stmt->fetchAll(PDO::FETCH_COLUMN);

            $gallery_photo_list = array_values(array_filter($gallery_imgs, function ($g) { return !rk_is_video_path($g); }));
            $primary_img = !empty($gallery_photo_list) ? $gallery_photo_list[0] : ($db_row['primary_image'] ?: 'assets/images/products/formal-shirt.jpg');

            $product = [
                'id'                => (int)$db_row['id'],
                'title'             => $db_row['title'],
                'slug'              => $db_row['slug'],
                'category'          => $db_row['category_slug'] ?? 'shirts',
                'category_label'    => $db_row['category_name'] ?? 'Clothing',
                'price'             => '₹' . number_format((float)$db_row['price']),
                'price_value'       => (int)$db_row['price'],
                'sale_price'        => !empty($db_row['sale_price']) ? '₹' . number_format((float)$db_row['sale_price']) : null,
                'image'             => $primary_img,
                'gallery'           => !empty($gallery_imgs) ? $gallery_imgs : [$primary_img],
                'badge'             => $db_row['badge'] ?: '',
                'fabric'            => strtolower(str_replace(' ', '-', (string)$db_row['fabric'])),
                'color'             => strtolower(trim((string)$db_row['color'])),
                'sizes'             => (string)($db_row['sizes'] ?? ''),
                'weave'             => $db_row['weave'] ?: '',
                'washing'           => $db_row['washing'] ?? 'Machine wash cold',
                'wash_care'         => $db_row['wash_care'] ?: 'Machine wash cold on gentle cycle. Do not bleach. Warm iron if needed.',
                'craft_heritage'    => $db_row['craft_heritage'] ?: '',
                'occasion'          => $db_row['occasion'] ?: '',
                'description'       => $db_row['description'] ?: '',
                'short_description' => $db_row['short_description'] ?: '',
                'sku'               => $db_row['sku'] ?: 'CS-PRD-001',
                'stock_status'      => $db_row['stock_status'] ?? 'in_stock'
            ];
        }
    } catch (Exception $e) {
        error_log('Database product fetch error: ' . $e->getMessage());
    }
}

/* An unknown slug still renders a useful page rather than a dead end, but it
   answers 404 — the slug namespace is public and guessable now, so a typo must
   not return a crawlable 200. */
if ($product === null) {
    require __DIR__ . '/404.php';
    exit;
}

/* One URL per saree: product-details?slug=… or ?id=… typed directly 301s to /<slug> */
if (rk_current_path() === 'product-details' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !headers_sent()) {
    $review_suffix = (($_GET['write-review'] ?? '') === '1') ? '?write-review=1#productReviewsSection' : '';
    header('Location: ' . rk_product_url($product) . $review_suffix, true, 301);
    exit;
}

$category_slug  = $product['category'];
$category_label = $product['category_label'] ?? ($shop_categories[$category_slug] ?? 'Sarees');
$category_slug  = $product['category'] ?? '';
$category_label = $product['category_label'] ?? ($shop_categories[$category_slug] ?? 'Sarees');
// The Silk Mark claim is printed only for sarees entered as pure silk
$rk_is_pure_silk = (bool)preg_match('/pure[\s-]*silk/i', ($product['fabric_label'] ?? '') . ' ' . ($product['fabric'] ?? ''));
// Only facts the admin entered: no invented "Silk" or "Maroon" when a field is empty
$fabric_label   = !empty($product['fabric_label']) ? $product['fabric_label'] : (!empty($product['fabric']) ? ucwords(str_replace('-', ' ', $product['fabric'])) : '');
$weave          = !empty($product['weave']) ? $product['weave'] : 'Regular Fit';
$occasion       = !empty($product['occasion']) ? $product['occasion'] : 'Everyday & Smart Casual';
$wash_care      = !empty($product['wash_care']) ? $product['wash_care'] : 'Machine wash cold on gentle cycle. Do not bleach. Line dry in shade.';

$gallery  = !empty($product['gallery']) ? $product['gallery'] : rk_product_gallery($product, $shop_products);
$sku      = !empty($product['sku']) ? $product['sku'] : rk_product_sku($product);
$intro    = !empty($product['short_description']) ? $product['short_description'] : (!empty($product['description']) ? $product['description'] : rk_product_intro($product));

/* The product's own colour, used in the details copy */
$active_color  = !empty($product['color_label'])
    ? $product['color_label']
    : (!empty($product['color']) ? ucwords(str_replace('-', ' ', $product['color'])) : '');

/* CSS background for the colour swatch: "Pink With Maroon" -> two-tone split */
function rk_color_swatch_css($name) {
    $map = [
        'half white' => '#f4efe4', 'off white' => '#f4efe4', 'white' => '#ffffff', 'cream' => '#f1e6cc', 'beige' => '#e4d3b4',
        'greyish blue' => '#7d93a8', 'ash' => '#b9b6b0', 'grey' => '#9a9a9a', 'gray' => '#9a9a9a', 'snuff' => '#a58a6a', 'black' => '#1d1d1d',
        'lemon yellow' => '#f3e35a', 'lime yellow' => '#d9e04a', 'mustard' => '#d1a225', 'golden yellow' => '#e5b437', 'yellow' => '#f2c94c',
        'orange' => '#ec7a2c', 'tomato red' => '#e2523b', 'red' => '#c62a2f', 'maroon' => '#6d1a24', 'wine' => '#6b1f33', 'grape' => '#5d2a4f',
        'magenta' => '#c2177b', 'rami pink' => '#d94f8a', 'baby pink' => '#f4c0cf', 'pastel pink' => '#f2c6cf', 'light pink' => '#f5c2cc',
        'peach' => '#f6b99a', 'mauve' => '#b5799b', 'pink' => '#e86a97', 'lavender' => '#b9a6d8', 'purple' => '#6b3a8c',
        'navy blue' => '#1f2f5a', 'royal blue' => '#2848a0', 'peacock blue' => '#0f6f86', 'rama blue' => '#1b8a9a', 'sky blue' => '#68b4e5',
        'ice blue' => '#cfe7f2', 'sea blue' => '#4a9fc0', 'teal' => '#14716f', 'copper sulphate' => '#1a73a8', 'blue' => '#2f6fc0',
        'mehandi' => '#7a7d2b', 'parrot green' => '#7cc242', 'pista' => '#b7d48c', 'sea green' => '#2e9e83', 'rama green' => '#16867a',
        'peacock green' => '#0f7a5f', 'bottle green' => '#0f4d33', 'army green' => '#55603a', 'neon green' => '#7cf04a', 'dark green' => '#1c5a35',
        'pachi' => '#2f8a4a', 'green' => '#2f8a4a', 'brown' => '#6b4228',
    ];
    $tones = [];
    foreach (preg_split('/\s+(?:with|and)\s+/i', strtolower((string)$name)) as $part) {
        foreach ($map as $word => $hex) {
            if (strpos($part, $word) !== false) {
                $tones[] = $hex;
                break;
            }
        }
    }
    $tones = array_slice(array_values(array_unique($tones)), 0, 2);
    if (!$tones) {
        return 'conic-gradient(#e86a97, #f2c94c, #2f8a4a, #2f6fc0, #6b3a8c, #e86a97)';
    }
    return count($tones) === 1 ? $tones[0] : 'linear-gradient(135deg, ' . $tones[0] . ' 50%, ' . $tones[1] . ' 50%)';
}


/* Specification rows — Sizes, Fabric, Color, Wash Care */
$specifications = [
    ['key' => 'Sizes',     'value' => !empty($product['sizes']) ? $product['sizes'] : 'S, M, L, XL, XXL'],
    ['key' => 'Fabric',    'value' => $fabric_label],
    ['key' => 'Colour',    'value' => $active_color],
    ['key' => 'Wash Care', 'value' => !empty($product['washing']) ? $product['washing'] : 'Machine wash cold'],
];
// Drop rows with no value
$specifications = array_values(array_filter($specifications, function ($row) { return trim((string)$row['value']) !== ''; }));
if (!empty($product['occasion'])) {
    $specifications[] = ['key' => 'Occasion', 'value' => $product['occasion']];
}

/* Shipping & Returns policy shown beside the product details. */
$shipping_policy = [
    'label' => 'Shipping & Returns',
    'lead'  => 'Every garment is quality-checked, neatly packed and dispatched within 24–48 hours.',
    'body'  => 'Domestic orders are delivered by express courier. Unworn items with original tags intact may be exchanged or returned within 7 days of delivery.'
];
try {
    $policy_pdo = get_db_connection();
    if ($policy_pdo) {
        $policy_stmt = $policy_pdo->prepare("SELECT `label`, `lead`, `body` FROM `policy_sections` WHERE `slug` = 'shipping' AND `is_active` = 1 LIMIT 1");
        $policy_stmt->execute();
        $policy_row = $policy_stmt->fetch(PDO::FETCH_ASSOC);
        if ($policy_row) {
            $shipping_policy = array_merge($shipping_policy, $policy_row);
        }
    }
} catch (Exception $e) {
    // Keep the concise fallback if policies are unavailable.
}
$shipping_paragraphs = array_values(array_filter(array_map('trim', preg_split('/\r\n\r\n|\n\n|\r\r/', (string)$shipping_policy['body'])), 'strlen'));

/* Discount badge, only when the piece is actually marked down */
$discount_pct = 0;
if (!empty($product['sale_price'])) {
    $original = (int) preg_replace('/[^0-9]/', '', $product['price']);
    $sale_val = (int) preg_replace('/[^0-9]/', '', $product['sale_price']);
    if ($original > 0 && $sale_val < $original) {
        $discount_pct = (int) round((($original - $sale_val) / $original) * 100);
    }
}

/* Dynamic live product reviews & customer eligibility state */
require_once __DIR__ . '/admin/includes/db.php';
$prod_id_int = (int)($product['id'] ?? 0);
$review_stats = get_product_review_stats($prod_id_int);
$product_reviews = $review_stats['reviews'];
$review_avg_score = $review_stats['average'];
$review_total_count = $review_stats['total'];
$review_percent = $review_stats['percent'];
$review_breakdown = $review_stats['breakdown'];

// Customer review eligibility verification
$is_patron_logged = is_customer_logged_in();
$logged_patron    = $is_patron_logged ? get_logged_customer() : null;
$patron_id        = $logged_patron ? (int)$logged_patron['id'] : 0;
$patron_order     = ($patron_id > 0) ? customer_has_purchased_product($patron_id, $prod_id_int) : null;
$existing_review  = ($patron_id > 0) ? get_customer_product_review($patron_id, $prod_id_int) : null;
$customer_csrf    = get_customer_csrf_token();


/* Related products — same category first, topped up from the wider catalogue */
// Main category of a saree that sits in a subcategory ('' otherwise)
$rk_parent_slug = $shop_category_parent[$category_slug] ?? '';
$rk_parent_name = $rk_parent_slug !== '' ? ($shop_categories[$rk_parent_slug] ?? '') : '';

// Related: the admin's hand-picked sarees first, in their chosen order
$related = [];
$rk_by_id = array_column($shop_products, null, 'id');
try {
    $rk_rel = get_db_connection()->prepare("SELECT `related_id` FROM `product_related` WHERE `product_id` = :pid ORDER BY `sort_order` ASC");
    $rk_rel->execute([':pid' => (int)$product['id']]);
    foreach ($rk_rel->fetchAll(PDO::FETCH_COLUMN) as $rk_rid) {
        if (isset($rk_by_id[(int)$rk_rid])) $related[] = $rk_by_id[(int)$rk_rid];
    }
} catch (PDOException $e) {
    error_log('Related products lookup failed: ' . $e->getMessage());
}
// Then the same category, including sister subcategories of the same main category
$rk_related_family = rk_category_family($rk_parent_slug !== '' ? $rk_parent_slug : $category_slug);
foreach ($shop_products as $candidate) {
    if ($candidate['id'] !== $product['id'] && in_array($candidate['category'], $rk_related_family, true) && !in_array($candidate, $related, true)) {
        $related[] = $candidate;
    }
}

// Other sarees in this one's product group (same design, other colours)
$rk_group_options = [];
if (($product['group_code'] ?? '') !== '') {
    foreach ($shop_products as $candidate) {
        if (($candidate['group_code'] ?? '') === $product['group_code']) {
            $rk_group_options[] = $candidate;
        }
    }
    if (count($rk_group_options) < 2) $rk_group_options = [];
}
// Top up with the sarees closest in price, so suggestions stay in the shopper's budget
$rk_ref_price = (int)($product['price_value'] ?? 0);
$rk_others = array_filter($shop_products, function ($c) use ($product, $related) {
    return $c['id'] !== $product['id'] && !in_array($c, $related, true);
});
usort($rk_others, function ($a, $b) use ($rk_ref_price) {
    return abs((int)$a['price_value'] - $rk_ref_price) <=> abs((int)$b['price_value'] - $rk_ref_price);
});
$related = array_slice(array_merge($related, $rk_others), 0, 8);

/* Page-scoped assets — hooks consumed by includes/header.php + includes/footer.php */
/* SEO: title, description, Product + breadcrumb structured data */
$rk_price  = (float)(!empty($product['sale_price_value']) ? $product['sale_price_value'] : ($product['price_value'] ?? 0));
$rk_in_stock = ($product['stock_status'] ?? 'in_stock') !== 'out_of_stock';
$rk_preorder = !$rk_in_stock && !empty($product['allow_preorder']);
$rk_cat_title = (string)$category_label;
$rk_parent_title = $rk_parent_name;
$rk_trail = [['Home', ''], ['Shop', 'shop']];
if ($rk_parent_slug !== '') {
    $rk_trail[] = [$rk_parent_title, rk_category_href($rk_parent_slug)];
}
$rk_trail[] = [$rk_cat_title, rk_category_href($category_slug)];
// Google shows about 60 characters; long saree names drop the brand suffix
$page_title       = mb_strlen($product['title']) > 48 ? $product['title'] : $product['title'] . ' | Clothing Store';
// Lead with the saree's own name so sarees sharing template copy still get
// unique descriptions, and end on price + free shipping (a complete sentence,
// never cut off mid-word). Falls back to shorter forms to stay under 160.
$rk_intro_plain = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode((string)$intro, ENT_QUOTES, 'UTF-8'))));
$rk_first_line  = preg_match('/^.{20,}?[.!?](?=\s|$)/u', $rk_intro_plain, $m) ? $m[0] : '';
$rk_desc_tail   = $rk_price > 0
    ? ' Shop at ₹' . number_format($rk_price) . ' with free shipping across India.'
    : ' Free shipping across India.';
$page_description = $product['title'] . ': ' . $rk_first_line . $rk_desc_tail;
if ($rk_first_line === '' || mb_strlen($page_description) > 160) {
    $page_description = $product['title'] . ' from the Clothing Store ' . $rk_cat_title . ' edit.' . $rk_desc_tail;
}
if (mb_strlen($page_description) > 160) {
    $page_description = rk_seo_excerpt($page_description, 155);
}
// Full plain-text description for structured data (Google reads up to 5,000 characters)
// Shared previews should describe this saree even when the admin copy has no sentence punctuation.
$page_description = rk_seo_excerpt($product['title'] . ': ' . ($rk_intro_plain ?: $rk_cat_title) . $rk_desc_tail, 160);
$rk_schema_desc = rk_seo_excerpt(!empty($product['description']) ? $product['description'] : ($rk_intro_plain ?: $page_description), 5000);
$page_canonical   = rk_product_slug($product);
$rk_gallery_photos = array_values(array_filter($gallery, function ($g) { return !rk_is_video_path($g); }));
$page_image       = $rk_gallery_photos[0] ?? ($product['image'] ?? '');
$page_og_type     = 'product';
$page_schema = [
    [
        '@context'    => 'https://schema.org',
        '@type'       => 'Product',
        'name'        => $product['title'],
        'sku'         => $sku,
        'description' => $rk_schema_desc,
        'image'       => array_map('rk_abs_url', array_slice($rk_gallery_photos ?: [$page_image], 0, 5)),
        'brand'       => ['@type' => 'Brand', 'name' => 'Clothing Store'],
        'category'    => $rk_cat_title,
        'color'       => $product['color_label'] ?? '',
        'material'    => $product['fabric_label'] ?? '',
        'offers'      => [
            '@type'                   => 'Offer',
            'url'                     => rk_abs_url($page_canonical),
            'priceCurrency'           => 'INR',
            'price'                   => number_format($rk_price, 2, '.', ''),
            'availability'            => $rk_in_stock ? 'https://schema.org/InStock' : ($rk_preorder ? 'https://schema.org/PreOrder' : 'https://schema.org/OutOfStock'),
            'itemCondition'           => 'https://schema.org/NewCondition',
            'seller'                  => ['@type' => 'Organization', 'name' => 'Clothing Store'],
            'shippingDetails'         => rk_schema_shipping(),
            'hasMerchantReturnPolicy' => rk_schema_return_policy(),
        ],
    ],
    rk_schema_breadcrumbs(array_merge($rk_trail, [[$product['title'], $page_canonical]])),
];
if (empty($product['id']) || $rk_price <= 0) {
    unset($page_schema[0]['offers']);
}
if ($review_total_count > 0) {
    $page_schema[0]['aggregateRating'] = [
        '@type'       => 'AggregateRating',
        'ratingValue' => $review_avg_score,
        'reviewCount' => $review_total_count,
        'bestRating'  => 5,
    ];
    // The same approved, verified-buyer reviews shown on the page
    foreach (array_slice($product_reviews, 0, 5) as $rv) {
        $page_schema[0]['review'][] = [
            '@type'         => 'Review',
            'author'        => ['@type' => 'Person', 'name' => $rv['customer_name']],
            'datePublished' => date('Y-m-d', strtotime($rv['created_at'])),
            'reviewBody'    => $rv['review_text'],
            'reviewRating'  => ['@type' => 'Rating', 'ratingValue' => (int)$rv['rating'], 'bestRating' => 5],
        ];
    }
}
// Drop attributes this saree has no value for
$page_schema[0] = array_filter($page_schema[0], function ($v) { return $v !== '' && $v !== null; });
$page_css   = ['assets/css/shop.css', 'assets/css/product-guide.css'];
$page_js    = ['assets/js/product-details.js'];
require_once __DIR__ . '/includes/meta-try-on.php';
$tryOnEnabled = $page_image !== '' && ($tryOnDb = get_db_connection()) && rk_meta_try_on_key($tryOnDb) !== '';
if ($tryOnEnabled) {
    $page_js[] = 'assets/js/saree-try-on.js';
}

include 'includes/header.php';

/**
 * Star row — filled stars up to the rating, hairline/empty stars for the remainder.
 */
if (!function_exists('rk_stars')) {
    function rk_stars($rating, $size = 14)
    {
        $full = (int) round($rating);
        $out  = '';
        for ($i = 1; $i <= 5; $i++) {
            $class = $i <= $full ? ' product-details__star--full' : ' product-details__star--empty';
            $out .= '<svg class="product-details__star' . $class . '" width="' . $size . '" height="' . $size . '"'
                 . ' viewBox="0 0 24 24" aria-hidden="true">'
                 . '<path d="M12 1.7L15.3 8.4L22.7 9.5L17.3 14.7L18.6 22.1L12 18.6L5.4 22.1L6.7 14.7L1.3 9.5L8.7 8.4L12 1.7Z"/>'
                 . '</svg>';
        }
        return $out;
    }
}
?>

<main class="site-main product-details-page">

    <!-- Breadcrumb trail (matches the BreadcrumbList structured data) -->
    <div class="product-crumbs">
        <nav class="shop-hero__crumbs" aria-label="Breadcrumb">
            <a class="shop-hero__crumb-link" href="./">Home</a>
            <span class="shop-hero__crumb-sep" aria-hidden="true">/</span>
            <a class="shop-hero__crumb-link" href="shop">Shop</a>
            <span class="shop-hero__crumb-sep" aria-hidden="true">/</span>
            <?php if ($rk_parent_slug !== ''): ?>
                <a class="shop-hero__crumb-link" href="<?php echo htmlspecialchars(rk_category_href($rk_parent_slug)); ?>"><?php echo htmlspecialchars($rk_parent_title); ?></a>
                <span class="shop-hero__crumb-sep" aria-hidden="true">/</span>
            <?php endif; ?>
            <a class="shop-hero__crumb-link" href="<?php echo htmlspecialchars(rk_category_href($category_slug)); ?>"><?php echo htmlspecialchars($rk_cat_title); ?></a>
            <span class="shop-hero__crumb-sep" aria-hidden="true">/</span>
            <span class="shop-hero__crumb--current" aria-current="page"><?php echo htmlspecialchars($product['title']); ?></span>
        </nav>
    </div>

    <!-- ==========================================================
         MAIN PRODUCT BLOCK
         ========================================================== -->
    <section class="product-details" id="productDetails">
        <div class="product-details__inner">

            <!-- GALLERY -->
            <div class="product-details__gallery">

                <div class="product-details__stage<?= rk_is_video_path($gallery[0] ?? '') ? ' is-video' : '' ?>" tabindex="0" role="group" aria-label="Product gallery">
                    <div class="framed-image">
                        <?php foreach ($gallery as $i => $frame): ?>
                            <?php if (rk_is_video_path($frame)): ?>
                                <video src="<?php echo htmlspecialchars($frame); ?>"
                                       class="product-details__stage-img product-details__stage-video<?php echo $i === 0 ? ' is-active' : ''; ?>"
                                       muted loop playsinline controls preload="metadata"
                                       aria-label="<?php echo htmlspecialchars($product['title']); ?> — video"></video>
                            <?php else: ?>
                                <?php $rk_dims = rk_image_size($frame); ?>
                                <img src="<?php echo htmlspecialchars($frame); ?>"
                                     alt="<?php echo htmlspecialchars($product['title'] . (!empty($product['color_label']) ? ' in ' . $product['color_label'] : '')); ?> — view <?php echo $i + 1; ?>"
                                     class="product-details__stage-img<?php echo $i === 0 ? ' is-active' : ''; ?>"
                                     <?php if ($rk_dims): ?>width="<?php echo $rk_dims[0]; ?>" height="<?php echo $rk_dims[1]; ?>" <?php endif; ?>
                                     <?php echo $i === 0 ? 'fetchpriority="high" ' : 'loading="lazy" '; ?>decoding="async"
                                     onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?w=600&q=80&auto=format&fit=crop';">
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>

                    <?php if (!empty($product['badge'])): ?>
                        <span class="product-details__badge"><?php echo htmlspecialchars($product['badge']); ?></span>
                    <?php endif; ?>

                    <button type="button" class="product-details__open-photo" aria-label="Open full-size product photo" aria-haspopup="dialog" aria-controls="productPhotoDialog"></button>
                    <button type="button" class="product-details__zoom" id="productZoom" aria-pressed="false" aria-label="Zoom in">
                        <svg class="product-details__zoom-icon product-details__zoom-icon--in" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle>
                            <line x1="21" y1="21" x2="16.2" y2="16.2"></line>
                            <line x1="11" y1="8" x2="11" y2="14"></line>
                            <line x1="8" y1="11" x2="14" y2="11"></line>
                        </svg>
                        <svg class="product-details__zoom-icon product-details__zoom-icon--out" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle>
                            <line x1="21" y1="21" x2="16.2" y2="16.2"></line>
                            <line x1="8" y1="11" x2="14" y2="11"></line>
                        </svg>
                    </button>
                    <?php if ($tryOnEnabled): ?>
                        <button type="button" class="saree-try-on__photo-trigger" aria-haspopup="dialog" aria-controls="sareeTryOn" aria-describedby="tryOnHint">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path class="saree-try-on__spark" d="m10 4 2.1 5.9L18 12l-5.9 2.1L10 20l-2.1-5.9L2 12l5.9-2.1Z"/>
                                <path class="saree-try-on__spark saree-try-on__spark--small" d="m19 1 1.1 3L23 5l-2.9 1.1L19 9l-1.1-2.9L15 5l2.9-1Z"/>
                            </svg>
                            AI Try-On
                        </button>
                    <?php endif; ?>
                </div>

                <dialog class="product-details__photo-dialog" id="productPhotoDialog" aria-label="Full-size product photo">
                    <form method="dialog">
                        <button type="submit" class="product-details__close-photo" aria-label="Close photo" autofocus>×</button>
                    </form>
                    <img alt="">
                </dialog>

                <!-- THUMBNAILS: every uploaded photo and video, under the main view -->
                <?php if (count($gallery) > 1): ?>
                <ul class="product-details__thumbs product-details__thumbs--under" role="tablist" aria-label="Photos and videos">
                    <?php foreach ($gallery as $i => $frame): $rk_is_vid = rk_is_video_path($frame); ?>
                        <li>
                            <button type="button"
                                    class="product-details__thumb<?php echo $i === 0 ? ' is-active' : ''; ?><?php echo $rk_is_vid ? ' product-details__thumb--video' : ''; ?>"
                                    role="tab"
                                    aria-selected="<?php echo $i === 0 ? 'true' : 'false'; ?>"
                                    aria-label="<?php echo $rk_is_vid ? 'Play video' : 'View photo ' . ($i + 1); ?>">
                                <?php if ($rk_is_vid): ?>
                                    <video src="<?php echo htmlspecialchars($frame); ?>#t=0.5" class="product-details__thumb-img" muted playsinline preload="metadata" tabindex="-1" aria-hidden="true"></video>
                                    <span class="product-details__thumb-play" aria-hidden="true">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                                    </span>
                                <?php else: ?>
                                    <img src="<?php echo htmlspecialchars($frame); ?>" alt="" class="product-details__thumb-img" loading="lazy" decoding="async">
                                <?php endif; ?>
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>

            </div>

            <!-- INFO -->
            <div class="product-details__info">

                <!-- TOP META ROW: CATEGORY & SKU -->
                <div class="product-details__meta-top">
                    <span class="product-details__category-tag"><?php echo htmlspecialchars($fabric_label !== '' && stripos($category_label, $fabric_label) === false ? $category_label . ' · ' . $fabric_label : $category_label); ?></span>
                    <button type="button" class="product-details__sku-pill js-copy-sku" data-sku="<?php echo htmlspecialchars($sku); ?>" title="Copy SKU" aria-label="Copy SKU <?php echo htmlspecialchars($sku); ?>">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"></path><circle cx="7.5" cy="7.5" r="1.5"></circle></svg>
                        <span class="product-details__sku-label">SKU</span>
                        <span class="product-details__sku-value"><?php echo htmlspecialchars($sku); ?></span>
                        <span class="product-details__sku-copied" aria-live="polite"></span>
                    </button>
                </div>

                <!-- TITLE -->
                <h1 class="product-details__title"><?php echo htmlspecialchars($product['title']); ?></h1>

                <!-- RATING & STOCK SUMMARY ROW -->
                <div class="product-details__rating-summary">
                    <?php if ($review_total_count > 0): ?>
                        <a href="#productReviewsSection" class="pd-chip pd-chip--reviews">
                            <span class="product-details__stars-group"><?php echo rk_stars($review_avg_score, 14); ?></span>
                            <strong class="product-details__rating-score"><?php echo number_format($review_avg_score, 1); ?></strong>
                            <span class="pd-chip__muted"><?php echo $review_total_count; ?> review<?php echo $review_total_count === 1 ? '' : 's'; ?></span>
                        </a>
                    <?php else: ?>
                        <a href="#productReviewsSection" class="pd-chip pd-chip--reviews">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.8l2.85 5.78 6.38.93-4.62 4.5 1.09 6.35L12 17.36 6.3 20.36l1.09-6.35-4.62-4.5 6.38-.93z"></path></svg>
                            <span class="pd-chip__muted">No reviews yet</span>
                            <span class="pd-chip__action">Write one</span>
                        </a>
                    <?php endif; ?>
                    <?php if ($rk_preorder): ?>
                        <span class="pd-chip pd-chip--stock is-preorder"><span class="pd-chip__dot" aria-hidden="true"></span><strong>Pre Order</strong><span class="pd-chip__muted pd-chip__sep">Ships when back in stock</span></span>
                    <?php elseif (($product['stock_status'] ?? 'in_stock') === 'out_of_stock'): ?>
                        <span class="pd-chip pd-chip--stock is-out"><span class="pd-chip__dot" aria-hidden="true"></span>Out of Stock</span>
                    <?php else: ?>
                        <span class="pd-chip pd-chip--stock">
                            <span class="pd-chip__dot" aria-hidden="true"></span>
                            <strong>In Stock</strong>
                            <?php if (defined('RK_SHIP_HANDLING_DAYS')): ?>
                                <span class="pd-chip__muted pd-chip__sep">Ships within <?php echo (int)RK_SHIP_HANDLING_DAYS[1] * 24; ?> hrs</span>
                            <?php endif; ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($active_color !== ''): ?>
                        <span class="pd-chip pd-chip--color">
                            <span class="pd-chip__swatch" style="background: <?php echo htmlspecialchars(rk_color_swatch_css($active_color)); ?>;" aria-hidden="true"></span>
                            <span class="pd-chip__muted">Colour</span>
                            <strong><?php echo htmlspecialchars($active_color); ?></strong>
                        </span>
                    <?php endif; ?>
                </div>

                <!-- PRICE ROW -->
                <div class="product-details__price-row">
                    <div class="product-details__price-content">
                        <div class="product-details__price-values">
                            <?php if (!empty($product['sale_price'])): ?>
                                <span class="product-details__price"><?php echo htmlspecialchars($product['sale_price']); ?></span>
                                <span class="product-details__price product-details__price--original"><?php echo htmlspecialchars($product['price']); ?></span>
                                <?php if ($discount_pct > 0): ?>
                                    <span class="product-details__save"><?php echo $discount_pct; ?>% OFF</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="product-details__price"><?php echo htmlspecialchars($product['price']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="product-details__trust-strip">
                        <div class="product-details__trust-item">
                            <svg class="product-details__trust-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="1" y="3" width="15" height="13"></rect>
                                <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                                <circle cx="5.5" cy="18.5" r="2.5"></circle>
                                <circle cx="18.5" cy="18.5" r="2.5"></circle>
                            </svg>
                            <span>Free Shipping</span>
                        </div>
                        <div class="product-details__trust-item">
                            <svg class="product-details__trust-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            </svg>
                            <span><?php echo $rk_is_pure_silk ? 'Silk Mark' : 'Secure Payment'; ?></span>
                        </div>
                        <div class="product-details__trust-item">
                            <svg class="product-details__trust-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="23 4 23 10 17 10"></polyline>
                                <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                            </svg>
                            <span>7-Day Returns</span>
                        </div>
                    </div>
                </div>

                <?php if ($rk_group_options): ?>
                    <!-- PRODUCT GROUP: same design in other colours -->
                    <div class="pd-group">
                        <p class="pd-group__title">
                            <?php echo htmlspecialchars(($product['group_title'] ?? '') !== '' ? $product['group_title'] : 'Also available in'); ?>:
                            <strong><?php echo htmlspecialchars(($product['group_option_name'] ?? '') !== '' ? $product['group_option_name'] : ''); ?></strong>
                        </p>
                        <div class="pd-group__options">
                            <?php foreach ($rk_group_options as $opt):
                                $opt_current = (int)$opt['id'] === (int)$product['id'];
                                $opt_out = ($opt['stock_status'] ?? '') === 'out_of_stock' && empty($opt['allow_preorder']);
                                $opt_label = ($opt['group_option_name'] ?? '') !== '' ? $opt['group_option_name'] : ($opt['color_label'] ?: $opt['title']); ?>
                                <a class="pd-group__option<?php echo $opt_current ? ' is-current' : ''; ?><?php echo $opt_out ? ' is-out' : ''; ?>"
                                   href="<?php echo htmlspecialchars(rk_product_url($opt)); ?>"
                                   <?php echo $opt_current ? 'aria-current="page"' : ''; ?>
                                   title="<?php echo htmlspecialchars($opt_label . ($opt_out ? ' (out of stock)' : '')); ?>">
                                    <img src="<?php echo htmlspecialchars($opt['image']); ?>" alt="" loading="lazy" width="48" height="60">
                                    <span><?php echo htmlspecialchars($opt_label); ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- SPECIFICATIONS TABLE -->
                <div class="product-details__spec-card">
                    <div class="product-details__spec-card-header">
                        <p class="product-details__spec-card-title">Specifications</p>
                        <span class="product-details__spec-card-count"><?php echo count($specifications); ?> details</span>
                    </div>
                    <dl class="product-details__specs product-details__specs--table" id="productSpecs">
                        <?php foreach ($specifications as $spec): ?>
                            <div class="product-details__spec<?php echo !empty($spec['extra']) ? ' product-details__spec--extra' : ''; ?>">
                                <dt class="product-details__spec-key"><?php echo htmlspecialchars($spec['key']); ?></dt>
                                <dd class="product-details__spec-value"><?php echo htmlspecialchars($spec['value']); ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                </div>

                <!-- INTERACTIVE SIZE SELECTOR -->
                <?php
                $pd_sizes_raw = trim((string)($product['sizes'] ?? ''));
                $pd_sizes_list = $pd_sizes_raw !== '' ? array_values(array_filter(array_map('trim', explode(',', $pd_sizes_raw)))) : ['S', 'M', 'L', 'XL', 'XXL'];
                ?>
                <div class="pd-sizes" id="productSizeSelector">
                    <div class="pd-sizes__head">
                        <span class="pd-sizes__label">Select Size</span>
                        <span class="pd-sizes__selected" id="selectedSizeLabel"><?php echo htmlspecialchars($pd_sizes_list[0]); ?></span>
                    </div>
                    <div class="pd-sizes__list" role="radiogroup" aria-label="Select Size">
                        <?php foreach ($pd_sizes_list as $s_i => $sz): ?>
                            <button type="button"
                                    class="pd-size-btn<?php echo $s_i === 0 ? ' is-selected' : ''; ?>"
                                    data-size="<?php echo htmlspecialchars($sz); ?>"
                                    role="radio"
                                    aria-checked="<?php echo $s_i === 0 ? 'true' : 'false'; ?>">
                                <?php echo htmlspecialchars($sz); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" id="selectedProductSize" value="<?php echo htmlspecialchars($pd_sizes_list[0]); ?>">
                </div>

                <!-- QUANTITY + CTAS -->
                <div class="product-details__buy-row">
                    <div class="product-details__qty">
                        <button type="button" class="product-details__qty-btn product-details__qty-btn--minus" aria-label="Decrease quantity">−</button>
                        <input type="number" class="product-details__qty-input" id="productQty" value="1" min="1" max="10" aria-label="Quantity">
                        <button type="button" class="product-details__qty-btn product-details__qty-btn--plus" aria-label="Increase quantity">+</button>
                    </div>

                    <button type="button" class="product-details__btn product-details__btn--cart" data-product-id="<?php echo (int)$product['id']; ?>" data-label="<?php echo $rk_preorder ? 'Pre Order' : 'Add to Bag'; ?>"><?php echo $rk_preorder ? 'Pre Order' : 'Add to Bag'; ?></button>
                    <button type="button" class="product-details__btn product-details__btn--buy" data-product-id="<?php echo (int)$product['id']; ?>">Buy Now</button>
                    <button type="button" class="product-card__wishlist-btn product-details__wish-btn js-wishlist-toggle <?php echo in_array((int)$product['id'], $user_wishlist_ids, true) ? 'is-active' : ''; ?>" data-product-id="<?php echo (int)$product['id']; ?>" aria-label="Add to Wishlist" title="Save to Wishlist">
                        <svg class="product-card__heart-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"></path>
                        </svg>
                    </button>
                </div>
                <script>
                (function () {
                    var wrap = document.getElementById('productSizeSelector');
                    if (!wrap) return;
                    var btns = wrap.querySelectorAll('.pd-size-btn');
                    var lbl = document.getElementById('selectedSizeLabel');
                    var inp = document.getElementById('selectedProductSize');
                    btns.forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            btns.forEach(function (b) {
                                b.classList.remove('is-selected');
                                b.setAttribute('aria-checked', 'false');
                            });
                            btn.classList.add('is-selected');
                            btn.setAttribute('aria-checked', 'true');
                            var val = btn.getAttribute('data-size') || '';
                            if (lbl) lbl.textContent = val;
                            if (inp) inp.value = val;
                        });
                    });
                })();
                </script>

                <?php if ($tryOnEnabled): ?>
                    <button type="button" class="saree-try-on__trigger" aria-haspopup="dialog" aria-controls="sareeTryOn" aria-labelledby="tryOnAction" aria-describedby="tryOnHint">
                        <span class="saree-try-on__mirror" aria-hidden="true">
                            <svg width="31" height="36" viewBox="0 0 32 36" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 12a9 9 0 0 0-18 0v17h18V16M3 32h20"/>
                                <circle cx="13" cy="14" r="3"/>
                                <path d="M7 26v-1a6 6 0 0 1 12 0v1"/>
                                <path class="saree-try-on__drape" pathLength="1" d="M17 20c-1.7 2.7-4.3 4.8-8 6m9-4c-1.3 1.9-3 3.4-5.3 4.7"/>
                                <path class="saree-try-on__spark" fill="currentColor" stroke="none" d="m26 3 1.3 3.7L31 8l-3.7 1.3L26 13l-1.3-3.7L21 8l3.7-1.3Z"/>
                            </svg>
                        </span>
                        <span class="saree-try-on__trigger-copy">
                            <span id="tryOnAction">Virtual Try-On</span>
                            <span id="tryOnHint">Upload your photo to see how it could look on you.</span>
                        </span>
                        <?= rk_icon('arrow-right', 18) ?>
                    </button>
                    <?php $tryOnSignedIn = is_customer_logged_in(); ?>
                    <dialog class="saree-try-on" id="sareeTryOn" aria-labelledby="sareeTryOnTitle">
                        <header class="saree-try-on__header">
                            <div class="saree-try-on__heading-copy">
                                <h2 id="sareeTryOnTitle" tabindex="-1">Virtual Try-On Preview</h2>
                                <p class="saree-try-on__intro"><?= $tryOnSignedIn ? 'Meta uses your photo to create a preview for your private Try-On gallery.' : 'Your try-on previews are saved in your private gallery.' ?></p>
                            </div>
                            <form method="dialog">
                                <button type="submit" aria-label="Close try-on">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                                </button>
                            </form>
                        </header>
                        <?php if ($tryOnSignedIn): ?>
                            <form class="saree-try-on__form" action="saree-try-on" method="post" enctype="multipart/form-data">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_customer_csrf_token()) ?>">
                                <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                                <div class="saree-try-on__pair">
                                    <figure class="saree-try-on__reference">
                                        <figcaption>Selected item</figcaption>
                                        <img src="<?= htmlspecialchars($page_image) ?>" alt="<?= htmlspecialchars($product['title']) ?>" width="160" height="240" loading="lazy">
                                    </figure>
                                    <div class="saree-try-on__picker">
                                        <span id="tryOnPhotoField">Your photo</span>
                                        <label class="saree-try-on__upload" for="sareeTryOnFile">
                                            <span class="saree-try-on__portrait-icon" aria-hidden="true"><?= rk_icon('user', 32, 1.4) ?></span>
                                            <img class="saree-try-on__local-photo" alt="Your selected photo" hidden>
                                            <span class="saree-try-on__pick-action">
                                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m-4 4 4-4 4 4M4 16v4h16v-4"/></svg>
                                                <span>Choose photo</span>
                                            </span>
                                            <small id="sareeTryOnFormats">JPG, PNG or WebP · up to <?= RK_TRY_ON_UPLOAD_MB ?>&nbsp;MB</small>
                                            <input id="sareeTryOnFile" name="photo" type="file" accept="image/jpeg,image/png,image/webp" data-max-mb="<?= RK_TRY_ON_UPLOAD_MB ?>" aria-labelledby="tryOnPhotoField" aria-describedby="sareeTryOnFormats tryOnPhotoTip" required>
                                        </label>
                                    </div>
                                </div>
                                <aside class="saree-try-on__guide" aria-label="Photo tips">
                                    <p id="tryOnPhotoTip">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m12 3 2.3 6.7L21 12l-6.7 2.3L12 21l-2.3-6.7L3 12l6.7-2.3Z"/></svg>
                                        <span>For best results, use a clear, front-facing photo.</span>
                                    </p>
                                    <ul class="saree-try-on__examples" aria-label="Photo examples">
                                        <?php foreach (['Use a clear, front-facing photo', 'Avoid side profiles', 'Avoid sunglasses', 'Avoid low light'] as $exampleIndex => $exampleLabel): ?>
                                            <li title="<?= $exampleLabel ?>">
                                                <span class="visually-hidden"><?= $exampleLabel ?></span>
                                                <svg width="15" height="15" viewBox="0 0 16 16" aria-hidden="true"><path d="<?= $exampleIndex === 0 ? 'm4 8 2.5 2.5L12 5' : 'm5 5 6 6m0-6-6 6' ?>"/></svg>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </aside>
                                <button type="submit" class="saree-try-on__download">Generate preview <?= rk_icon('arrow-right', 18) ?></button>
                            </form>
                            <div class="saree-try-on__loading" hidden aria-hidden="true">
                                <svg class="saree-try-on__threads" viewBox="0 0 500 180" preserveAspectRatio="none" fill="none" aria-hidden="true">
                                    <defs><path id="tryOnThread" d="M-10 142C83 142 112 42 198 76S328 184 400 96 472 41 510 48" pathLength="100"/></defs>
                                    <g stroke="currentColor" stroke-width=".8">
                                        <use href="#tryOnThread" y="-14"/><use href="#tryOnThread" y="-7"/>
                                        <use href="#tryOnThread"/><use href="#tryOnThread" y="7"/><use href="#tryOnThread" y="14"/>
                                    </g>
                                    <use class="saree-try-on__thread-glint" href="#tryOnThread" stroke="#f5cd83" stroke-width="2"/>
                                </svg>
                                <div class="saree-try-on__loading-portrait">
                                    <img src="<?= htmlspecialchars($page_image) ?>" alt="" width="120" height="180" loading="lazy">
                                    <span class="saree-try-on__scan"></span>
                                </div>
                            </div>
                            <p role="status" class="saree-try-on__status"></p>
                            <div class="saree-try-on__editor" hidden>
                                <div class="saree-try-on__frame">
                                    <button type="button" class="saree-try-on__zoom" aria-label="Zoom preview" title="Zoom in" aria-pressed="false" aria-controls="sareeTryOnPhoto">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5M7.5 10.5h6"/><path class="saree-try-on__zoom-plus" d="M10.5 7.5v6"/></svg>
                                    </button>
                                    <div class="saree-try-on__photo-view" id="sareeTryOnPhoto" role="region" aria-label="Try-on preview" tabindex="-1">
                                        <img alt="AI-generated preview of you wearing the selected item" draggable="false">
                                    </div>
                                </div>
                                <div class="saree-try-on__result-actions">
                                    <a class="saree-try-on__download" download="clothingstore-ai-try-on.png">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/></svg>
                                        Download
                                    </a>
                                    <a class="saree-try-on__gallery-link" href="profile#tab-try-saree" hidden>
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="4.5" width="17" height="15" rx="2"/><circle cx="9" cy="10" r="1.4"/><path d="m8 19 7-7 5 5"/></svg>
                                        My gallery
                                    </a>
                                    <button type="button" class="saree-try-on__restart">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5v5h5M4.5 10a8 8 0 1 1 .6 6"/></svg>
                                        New photo
                                    </button>
                                </div>
                            </div>
                        <?php else: ?>
                            <a class="saree-try-on__download saree-try-on__sign-in" href="login?redirect=<?= rawurlencode(rk_product_url($product) . '#sareeTryOn') ?>">
                                Sign in to try on <?= rk_icon('arrow-right', 18) ?>
                            </a>
                        <?php endif; ?>
                    </dialog>
                <?php endif; ?>

            </div>

        </div>
    </section>

    <section class="product-guide" id="productFullDetails" aria-labelledby="productDetailsTitle">
        <div class="product-guide__sheet">
            <div class="product-guide__story" id="guideOverview">
                <h2 id="productDetailsTitle">Product details</h2>
                <div class="product-guide__description">
                    <?php
                    // Blank lines start a new paragraph; lines starting with "•" become a list
                    $rk_desc_text = !empty($product['description']) ? $product['description'] : (!empty($product['short_description']) ? $product['short_description'] : $intro);
                    foreach (preg_split('/\R\s*\R/', trim((string)$rk_desc_text)) as $rk_block) {
                        $rk_lines = preg_split('/\R/', trim($rk_block));
                        $rk_items = array_values(array_filter($rk_lines, function ($l) { return preg_match('/^\s*[•\-]\s+/u', $l); }));
                        if ($rk_items) {
                            $rk_head = array_values(array_filter($rk_lines, function ($l) { return !preg_match('/^\s*[•\-]\s+/u', $l); }));
                            if ($rk_head) echo '<p class="product-guide__fact-title">' . htmlspecialchars(implode(' ', $rk_head)) . '</p>';
                            echo '<ul class="product-guide__facts">';
                            foreach ($rk_items as $rk_item) {
                                $rk_item = preg_replace('/^\s*[•\-]\s+/u', '', $rk_item);
                                $rk_parts = explode(':', $rk_item, 2);
                                echo count($rk_parts) === 2
                                    ? '<li><strong>' . htmlspecialchars(trim($rk_parts[0])) . '</strong> <span>' . htmlspecialchars(trim($rk_parts[1])) . '</span></li>'
                                    : '<li>' . htmlspecialchars($rk_item) . '</li>';
                            }
                            echo '</ul>';
                        } else {
                            echo '<p>' . nl2br(htmlspecialchars($rk_block)) . '</p>';
                        }
                    }
                    ?>
                </div>
            </div>
            <div class="product-guide__aside">
                <section class="product-guide__shipping" id="guideShipping" aria-labelledby="guideShippingTitle">
                    <div class="product-guide__shipping-head">
                        <span class="product-guide__truck" aria-hidden="true">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M2 4h13v12H2zM15 8h4l3 4v4h-7"/><circle cx="5.5" cy="18" r="2.3"/><circle cx="18.5" cy="18" r="2.3"/></svg>
                        </span>
                        <h3 id="guideShippingTitle"><?= htmlspecialchars($shipping_policy['label']) ?></h3>
                        <?php if ($shipping_policy['lead'] !== ''): ?>
                            <p><?= htmlspecialchars($shipping_policy['lead']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="product-guide__shipping-body">
                        <?php foreach (array_slice($shipping_paragraphs, 0, 3) as $index => $paragraph): ?>
                            <?php if (preg_match('/^([^:\r\n]{1,60}):\s+(\S.*)$/su', $paragraph, $parts)): ?>
                                <details<?= $index === 0 ? ' open' : '' ?>>
                                    <summary><?= htmlspecialchars($parts[1]) ?></summary>
                                    <p><?= htmlspecialchars($parts[2]) ?></p>
                                </details>
                            <?php else: ?>
                                <p><?= htmlspecialchars($paragraph) ?></p>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <a class="product-guide__policy" href="policies#shipping">Read full policy <?= rk_icon('arrow-right', 16) ?></a>
                    </div>
                </section>
                <div class="product-guide__notes" id="guideCare">
                    <details>
                        <summary>
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="m2 6 3 13h14l3-13M4 9q2-2 4 0t4 0 4 0 4 0"/></svg>
                            Care instructions
                        </summary>
                        <p><?= htmlspecialchars(!empty($product['wash_care']) ? $product['wash_care'] : $wash_care . ' Iron on low heat through a cotton cloth. Keep away from direct sunlight and perfume.') ?></p>
                    </details>
                    <details>
                        <summary>
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M3 12h18M3 18h18M7 3v18M17 3v18M7 6l10 6-10 6"/></svg>
                            Craft &amp; heritage
                        </summary>
                        <p><?= htmlspecialchars(!empty($product['craft_heritage']) ? $product['craft_heritage'] : 'Each garment is quality-checked before dispatch, so it reaches you exactly as pictured.') ?></p>
                    </details>
                </div>
            </div>
        </div>
    </section>

    <!-- ==========================================================
         CUSTOMER RATINGS & REVIEWS SECTION (MODERN LUXURY UI)
         ========================================================== -->
    <section class="product-reviews-section" id="productReviewsSection">
        <div class="product-reviews__inner">
            
            <p class="product-reviews__eyebrow">RATINGS & REVIEWS</p>

            <!-- TOP RATING BREAKDOWN SUMMARY CARD -->
            <div class="product-reviews__summary-card">
                <div class="product-reviews__score-box">
                    <div class="product-reviews__big-score"><?php echo $review_total_count > 0 ? number_format($review_avg_score, 1) : '–'; ?></div>
                    <div class="product-reviews__stars-row">
                        <?php echo rk_stars($review_avg_score, 16); ?>
                    </div>
                    <p class="product-reviews__total-count">Based on <?php echo $review_total_count; ?> Verified Review<?php echo $review_total_count === 1 ? '' : 's'; ?></p>
                    <span class="product-reviews__verified-badge">✦ 100% VERIFIED PURCHASES</span>
                </div>

                <div class="product-reviews__divider-v"></div>

                <div class="product-reviews__bars-box">
                    <?php for ($star = 5; $star >= 1; $star--): 
                        $count = $review_breakdown[$star] ?? 0;
                        $percent = $review_percent[$star] ?? 0;
                    ?>
                    <div class="product-reviews__bar-row">
                        <span class="product-reviews__bar-lbl"><?php echo $star; ?> Star</span>
                        <div class="product-reviews__bar-track">
                            <div class="product-reviews__bar-fill" style="width: <?php echo $percent; ?>%;"></div>
                        </div>
                        <span class="product-reviews__bar-count"><?php echo $count; ?></span>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- BOTTOM 2-COLUMN GRID: REVIEWS LIST + ADD REVIEW FORM -->
            <div class="product-reviews__grid">
                
                <!-- LEFT COLUMN: RECENT REVIEWS -->
                <div class="product-reviews__list-column">
                    <div class="product-reviews__list-header">
                        <h2 class="product-reviews__column-title">Client Feedback</h2>
                        <span class="product-reviews__filter-badge"><?php echo ($review_total_count > 0) ? 'Showing ' . count($product_reviews) . ' of ' . $review_total_count . ' Review' . ($review_total_count === 1 ? '' : 's') : 'No Reviews Yet'; ?></span>
                    </div>

                    <?php if (!empty($product_reviews)): ?>
                        <ul class="product-reviews__list" id="productReviewsList">
                            <?php foreach ($product_reviews as $rev): 
                                $rev_name = !empty($rev['customer_name']) ? $rev['customer_name'] : ($rev['name'] ?? 'Patron');
                                $rev_city = !empty($rev['customer_city']) ? $rev['customer_city'] : ($rev['city'] ?? '');
                                $rev_date = !empty($rev['created_at']) ? date('d F Y', strtotime($rev['created_at'])) : ($rev['date'] ?? 'Recent');
                                $rev_meta = $rev_city ? ($rev_city . ' · ' . $rev_date) : $rev_date;
                                $rev_text = !empty($rev['review_text']) ? $rev['review_text'] : ($rev['text'] ?? '');
                                $rev_rating = (int)($rev['rating'] ?? 5);
                                $rev_initial = mb_substr(trim($rev_name), 0, 1);
                            ?>
                                <li class="product-review-item">
                                    <div class="product-review-item__head">
                                        <div class="product-review-item__author">
                                            <span class="product-review-item__avatar"><?php echo htmlspecialchars($rev_initial); ?></span>
                                            <div class="product-review-item__author-info">
                                                <h4 class="product-review-item__name"><?php echo htmlspecialchars($rev_name); ?></h4>
                                                <span class="product-review-item__meta"><?php echo htmlspecialchars($rev_meta); ?></span>
                                            </div>
                                        </div>
                                        <div class="product-review-item__rating">
                                            <span class="product-review-item__stars"><?php echo rk_stars($rev_rating, 13); ?></span>
                                            <span class="product-review-item__verified">✓ Verified Buyer</span>
                                        </div>
                                    </div>
                                    <p class="product-review-item__text"><?php echo nl2br(htmlspecialchars($rev_text)); ?></p>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="product-reviews__empty-state">
                            <p style="margin:0 0 8px; font-weight:600; color:#1e293b; font-size:15px;">No Reviews Yet for this Product</p>
                            <p style="margin:0; font-size:13px; color:#64748b; line-height: 1.6;">Have you purchased this piece? Be the first verified patron to share your experience with the drape, zari luster, and craftsmanship.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- RIGHT COLUMN: ADD A REVIEW FORM & WORKFLOW -->
                <div class="product-reviews__form-column" id="reviewWidgetContainer"
                     data-logged="<?php echo $is_patron_logged ? '1' : '0'; ?>"
                     data-purchased="<?php echo $patron_order ? '1' : '0'; ?>"
                     data-existing="<?php echo $existing_review ? htmlspecialchars($existing_review['status']) : 'none'; ?>"
                     data-product-id="<?php echo $prod_id_int; ?>">

                    <!-- 1. INITIAL CTA CARD (ALWAYS VISIBLE FIRST) -->
                    <div class="product-reviews__cta-card" id="reviewCtaCard">
                        <span class="product-reviews__cta-eyebrow">✦ VERIFIED PATRON FEEDBACK</span>
                        <h3 class="product-reviews__column-title" style="margin-top:4px;">Own this Masterpiece?</h3>
                        <p class="product-reviews__form-sub" style="margin-bottom:20px;">Share your experience with the fit, fabric quality, and finish with fellow shoppers.</p>
                        
                        <button type="button" class="review-cta-btn" id="openReviewBtn">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px; vertical-align:text-bottom;">
                                <path d="M12 20h9"></path>
                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                            </svg>
                            POST A REVIEW
                        </button>

                        <div style="margin-top:16px; display:flex; align-items:center; justify-content:center; gap:8px; font-size:12px; color:#64748b;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><path d="m9 12 2 2 4-4"></path></svg>
                            <span>Order and delivery required before reviewing</span>
                        </div>
                    </div>

                    <!-- 2. STATUS NOTICE CARD (REPLACES CTA CARD IF CONDITIONS FAIL) -->
                    <div class="product-reviews__status-card" id="reviewStatusNotice" style="display: none;">
                        <div class="product-reviews__status-icon" id="reviewStatusIcon"></div>
                        <h3 class="product-reviews__column-title" id="reviewStatusTitle" style="font-size:18px;"></h3>
                        <p class="product-reviews__form-sub" id="reviewStatusMsg" style="margin-top:8px; margin-bottom:20px;"></p>
                        <div id="reviewStatusActions"></div>
                    </div>

                    <!-- 3. ADD REVIEW FORM CARD (REVEALED ONLY AFTER ALL CHECKS PASS) -->
                    <div class="product-reviews__form-card" id="addReviewFormCard" style="display: none;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:10px;">
                            <div>
                                <h2 class="product-reviews__column-title">Write a Review</h2>
                                <p class="product-reviews__form-sub" style="margin: 4px 0 0;">Share your thoughts on this handwoven weave.</p>
                            </div>
                            <button type="button" id="closeReviewFormBtn" title="Close Form" style="background:none; border:none; color:#64748b; font-size:22px; cursor:pointer; line-height:1; padding:0 4px;">&times;</button>
                        </div>

                        <?php if ($patron_order): ?>
                            <div class="review-order-badge">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"></path></svg>
                                <span>Verified Order #<?php echo htmlspecialchars($patron_order['order_number']); ?></span>
                            </div>
                        <?php endif; ?>

                        <form class="product-review-form" id="addReviewForm" novalidate>
                            <input type="hidden" name="action" value="submit_review">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($customer_csrf); ?>">
                            <input type="hidden" name="product_id" value="<?php echo $prod_id_int; ?>">
                            <input type="hidden" name="order_id" value="<?php echo $patron_order ? (int)$patron_order['order_id'] : 0; ?>">
                            <input type="hidden" name="rating" id="reviewRatingInput" value="5">

                            <div class="review-form-group">
                                <div style="display:flex; justify-content:space-between; align-items:center;">
                                    <label class="review-form-label" style="margin:0;">Your Rating <span class="required">*</span></label>
                                    <span class="review-star-hint" id="reviewStarHint">5 Stars — Exceptional</span>
                                </div>
                                <div class="review-star-picker" id="reviewStarPicker" data-rating="5">
                                    <?php for ($s = 1; $s <= 5; $s++): ?>
                                        <button type="button" class="star-pick-btn active" data-value="<?php echo $s; ?>" title="<?php echo $s; ?> Star<?php echo $s > 1 ? 's' : ''; ?>" aria-label="<?php echo $s; ?> Star">
                                            <svg class="star-pick-icon" width="22" height="22" viewBox="0 0 24 24" aria-hidden="true">
                                                <path d="M12 1.7L15.3 8.4L22.7 9.5L17.3 14.7L18.6 22.1L12 18.6L5.4 22.1L6.7 14.7L1.3 9.5L8.7 8.4L12 1.7Z"/>
                                            </svg>
                                        </button>
                                    <?php endfor; ?>
                                </div>
                            </div>

                            <div class="review-form-row">
                                <div class="review-form-group">
                                    <label for="reviewName" class="review-form-label">Your Name <span class="required">*</span></label>
                                    <input type="text" id="reviewName" name="name" class="review-form-input" 
                                           value="<?php echo $logged_patron ? htmlspecialchars($logged_patron['full_name'] ?? '') : ''; ?>"
                                           placeholder="e.g. Priya Sharma" required>
                                </div>
                                <div class="review-form-group">
                                    <label for="reviewEmail" class="review-form-label">Email Address <span class="required">*</span></label>
                                    <input type="email" id="reviewEmail" name="email" class="review-form-input" 
                                           value="<?php echo $logged_patron ? htmlspecialchars($logged_patron['email']) : ''; ?>" 
                                           placeholder="e.g. priya@example.com" required readonly style="background:#f1f5f9; cursor:not-allowed;">
                                </div>
                            </div>

                            <div class="review-form-group">
                                <label for="reviewText" class="review-form-label">Your Review <span class="required">*</span></label>
                                <textarea id="reviewText" name="review_text" class="review-form-textarea" rows="4" 
                                          placeholder="Tell us about the fit, fabric comfort, stitching quality, and colour..." required minlength="10"></textarea>
                                <span style="font-size:11px; color:#94a3b8;">Minimum 10 characters</span>
                            </div>

                            <div id="reviewFormAlert" style="display:none; margin-bottom:4px; font-size:13px; padding:8px 12px; border-radius:6px;"></div>

                            <div class="review-form-actions">
                                <button type="submit" class="review-submit-btn" id="reviewSubmitBtn" style="flex:1;">SUBMIT REVIEW</button>
                                <button type="button" class="review-cancel-btn" id="cancelReviewBtn">CANCEL</button>
                            </div>
                        </form>
                    </div>

                    <!-- 4. SUBMISSION SUCCESS CARD -->
                    <div class="product-reviews__status-card" id="reviewSuccessCard" style="display: none;">
                        <div class="product-reviews__status-icon product-reviews__status-icon--success">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 6L9 17l-5-5"></path>
                            </svg>
                        </div>
                        <h3 class="product-reviews__column-title" style="font-size:18px;">Review Submitted!</h3>
                        <p class="product-reviews__form-sub" style="margin-top:8px; line-height:1.5;">
                            Thank you for your feedback! To maintain authentic reviews from genuine buyers, your review is now pending curatorial approval. It will appear on this page once verified.
                        </p>
                        <span class="review-order-badge" style="margin: 0 auto; display: inline-flex;">Status: Under Moderation</span>
                    </div>

                </div>

            </div>

        </div>
    </section>

    <!-- ==========================================================
         RELATED PRODUCTS SLIDER
         ========================================================== -->
    <?php
    // Repeat only as much as the looping slider needs (8 slides), not a fixed 3x
    $display_related = $related;
    while ($related && count($display_related) < 8) {
        $display_related = array_merge($display_related, $related);
    }
    ?>
    <section class="product-slider-section" id="related-products" style="background-color: #F7F7F9;">
        <div class="product-slider-section__inner">
            <header class="product-slider-section__header">
                <h2 class="product-slider-section__title">More Styles to Explore</h2>
                <a href="<?php echo htmlspecialchars(rk_category_href($category_slug)); ?>" class="product-slider-section__view-all">
                    <span>VIEW ALL</span>
                    <svg class="product-slider-section__view-all-arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </a>
            </header>
            <div class="product-slider-section__divider"></div>
            <div class="product-slider-wrapper">
                <div class="swiper product-slider-swiper js-product-swiper">
                    <div class="swiper-wrapper">
                        <?php foreach ($display_related as $item): 
                            $r_title      = $item['title'] ?? 'Clothing Item';
                            $r_price      = $item['price'] ?? '₹1,499';
                            $r_sale_price = $item['sale_price'] ?? null;
                            $r_image      = $item['image'] ?? 'https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?w=600&q=80&auto=format&fit=crop';
                            $r_link       = $item['link'] ?? '#product-detail';
                        ?>
                            <div class="swiper-slide">
                                <div class="product-card">
                                    <a href="<?php echo htmlspecialchars($r_link); ?>" class="product-card__link" aria-label="<?php echo htmlspecialchars($r_title); ?>">
                                        <div class="product-card__image-wrap">
                                            <img src="<?php echo htmlspecialchars($r_image); ?>" alt="<?php echo htmlspecialchars($r_title); ?>" class="product-card__image" width="600" height="900" loading="lazy" decoding="async">
                                            <button type="button" class="product-card__wishlist-btn js-wishlist-toggle <?php echo in_array((int)($item['id'] ?? 0), $user_wishlist_ids, true) ? 'is-active' : ''; ?>" data-product-id="<?php echo (int)($item['id'] ?? 0); ?>" aria-label="Add to Wishlist">
                                                <svg class="product-card__heart-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"></path>
                                                </svg>
                                            </button>
                                            <button type="button" class="product-card__cart-btn js-add-cart" data-product-id="<?php echo (int)($item['id'] ?? 0); ?>" aria-label="Add to Cart">
                                                <svg class="product-card__cart-plus" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                                    <line x1="12" y1="5" x2="12" y2="19"></line>
                                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                                </svg>
                                                <span>Add to Cart</span>
                                            </button>
                                        </div>
                                        <div class="product-card__info">
                                            <h3 class="product-card__title"><?php echo htmlspecialchars($r_title); ?></h3>
                                            <div class="product-card__price-row">
                                                <?php if ($r_sale_price): ?>
                                                    <span class="product-card__price product-card__price--sale"><?php echo htmlspecialchars($r_sale_price); ?></span>
                                                    <span class="product-card__price product-card__price--original"><?php echo htmlspecialchars($r_price); ?></span>
                                                <?php else: ?>
                                                    <span class="product-card__price"><?php echo htmlspecialchars($r_price); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <button type="button" class="product-slider__arrow product-slider__arrow--prev js-swiper-prev" aria-label="Previous Products">
                    <?php echo rk_icon('curve-left', 18); ?>
                </button>
                <button type="button" class="product-slider__arrow product-slider__arrow--next js-swiper-next" aria-label="Next Products">
                    <?php echo rk_icon('curve-right', 18); ?>
                </button>
            </div>
        </div>
    </section>

</main>

<?php include 'includes/footer.php'; ?>
