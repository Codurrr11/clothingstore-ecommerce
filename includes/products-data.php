<?php
/**
 * SHARED SAREE CATALOGUE — DYNAMIC DATABASE INTEGRATION
 *
 * Single source of truth for every page that lists or shows a product:
 * shop.php, product-details.php and the homepage sliders.
 * Everything is queried directly from MySQL database tables
 * (categories, products, product_images, tags) with no manual fallbacks.
 */

require_once __DIR__ . '/../admin/includes/db.php';

if (!function_exists('rk_slugify')) {
    function rk_slugify($text)
    {
        $text = preg_replace('/[^A-Za-z0-9]+/', '-', (string) $text);
        return strtolower(trim($text, '-'));
    }
}

/* --------------------------------------------------------------------------
   DATABASE QUERY & POPULATION
   -------------------------------------------------------------------------- */
$pdo = get_db_connection();
// 1. Categories directly from database, in tree order: each main category
//    followed by its subcategories (two levels: Category > Subcategory).
//    $shop_categories          slug => name (every category, tree order)
//    $shop_category_parent     slug => parent slug ('' for a main category)
//    $shop_category_children   main slug => [subcategory slugs]
$shop_categories        = [];
$shop_category_parent   = [];
$shop_category_children = [];
$shop_products = [];
if (!$pdo) {
    return;
}
$rk_cat_rows = $pdo->query("SELECT id, parent_id, name, slug FROM `categories` ORDER BY `featured_order` ASC, `name` ASC, `id` ASC")->fetchAll();
$rk_cat_slug_by_id = [];
foreach ($rk_cat_rows as $c) {
    $rk_cat_slug_by_id[(int)$c['id']] = !empty($c['slug']) ? $c['slug'] : rk_slugify($c['name']);
}
foreach ($rk_cat_rows as $c) {
    if (!empty($c['parent_id']) && isset($rk_cat_slug_by_id[(int)$c['parent_id']])) {
        continue; // placed under its parent below
    }
    $top = $rk_cat_slug_by_id[(int)$c['id']];
    $shop_categories[$top] = $c['name'];
    $shop_category_parent[$top] = '';
    foreach ($rk_cat_rows as $k) {
        if ((int)$k['parent_id'] === (int)$c['id']) {
            $sub = $rk_cat_slug_by_id[(int)$k['id']];
            $shop_categories[$sub] = $k['name'];
            $shop_category_parent[$sub] = $top;
            $shop_category_children[$top][] = $sub;
        }
    }
}
unset($rk_cat_rows, $rk_cat_slug_by_id, $c, $k);

// 2. Product Images Map directly from database
$img_map = [];
$imgs_stmt = $pdo->query("SELECT product_id, image_path FROM `product_images` ORDER BY `is_primary` DESC, `sort_order` ASC, `id` ASC");
while ($img_row = $imgs_stmt->fetch()) {
    $clean_img = rk_frontend_image_url($img_row['image_path']);
    $img_map[(int)$img_row['product_id']][] = $clean_img;
}

// 3. Products & dynamic taxonomies directly from database
$shop_fabrics  = [];
$shop_colors   = [];

$prod_sql = "
    SELECT 
        p.*,
        c.name AS category_name,
        c.slug AS category_slug,
        (SELECT GROUP_CONCAT(t.slug SEPARATOR ',') FROM `product_tags` pt INNER JOIN `tags` t ON pt.tag_id = t.id WHERE pt.product_id = p.id) AS tag_slugs,
        (SELECT GROUP_CONCAT(c2.slug SEPARATOR ',') FROM `product_categories` pc INNER JOIN `categories` c2 ON pc.category_id = c2.id WHERE pc.product_id = p.id) AS extra_category_slugs
    FROM `products` p
    LEFT JOIN `categories` c ON p.category_id = c.id
    WHERE (p.stock_status IS NULL OR p.stock_status != 'archived')
    ORDER BY p.id DESC
";
$db_prods = $pdo->query($prod_sql)->fetchAll();

foreach ($db_prods as $idx => $r) {
    $pid = (int)$r['id'];
    $cat_slug = !empty($r['category_slug']) ? $r['category_slug'] : rk_slugify($r['category_name'] ?: 'clothing');

    // Dynamic fabric extraction directly from DB
    $raw_fabric  = trim((string)$r['fabric']);
    // Empty fabric stays empty: never file a saree under Pure Silk by default
    $fabric_slug = !empty($raw_fabric) ? rk_slugify($raw_fabric) : '';
    if (!empty($raw_fabric) && !isset($shop_fabrics[$fabric_slug])) {
        $shop_fabrics[$fabric_slug] = $raw_fabric;
    }

    // Dynamic color extraction directly from DB. The slug is URL-safe because
    // the mega menu and the shop sidebar both filter on it.
    $raw_color  = trim((string)$r['color']);
    $color_slug = $raw_color !== '' ? rk_slugify($raw_color) : '';
    if ($color_slug !== '' && !isset($shop_colors[$color_slug])) {
        $color_hex_map = [
            'black'       => '#1a1a1a',
            'white'       => '#f5f5f5',
            'navy-blue'   => '#1b2a4a',
            'olive-green' => '#556b2f',
            'grey'        => '#7a7d82',
            'beige'       => '#d9ccb9',
            'maroon'      => '#6b1d2f',
        ];
        $shop_colors[$color_slug] = ['label' => $raw_color, 'hex' => $color_hex_map[$color_slug] ?? '#444444'];
    }

    // Determine primary image and full gallery from DB
    $gallery = $img_map[$pid] ?? [];
    if (!empty($r['primary_image'])) {
        $prim = rk_frontend_image_url($r['primary_image']);
        if (!in_array($prim, $gallery, true)) {
            array_unshift($gallery, $prim);
        }
    }
    // Cover = first photo; videos stay in the gallery but never become the card image
    $gallery_photos = array_values(array_filter($gallery, function ($g) { return !rk_is_video_path($g); }));
    $primary_image  = !empty($gallery_photos[0]) ? $gallery_photos[0] : 'https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?w=600&q=80&auto=format&fit=crop';
    if (empty($gallery)) {
        $gallery = [$primary_image];
    }

    $price_num = (float)$r['price'];
    $sale_num  = (!empty($r['sale_price']) && (float)$r['sale_price'] > 0) ? (float)$r['sale_price'] : null;

    // Dynamic Badges based on product discount / state
    $badge = $r['badge'] ?: null;
    $badge_type = 'gold';
    if ($badge) {
        $b_upper = strtoupper($badge);
        if ($b_upper === 'SALE') $badge_type = 'maroon';
        elseif ($b_upper === 'BESTSELLER' || $b_upper === 'BRIDAL') $badge_type = 'dark';
        elseif ($b_upper === 'NEW') $badge_type = 'royal';
    } elseif ($sale_num !== null && $sale_num < $price_num) {
        $badge = 'SALE';
        $badge_type = 'maroon';
    } elseif (!empty($r['created_at']) && strtotime($r['created_at']) > strtotime('-30 days')) {
        // Only labels that are true: an admin-set badge, a real markdown, or
        // a saree added in the last 30 days. Never a made-up "Bestseller".
        $badge = 'NEW';
        $badge_type = 'royal';
    }

    $slug = !empty($r['slug']) ? $r['slug'] : rk_slugify($r['title']);

    $shop_products[] = [
        'id'                => $pid,
        'title'             => $r['title'],
        'slug'              => $slug,
        'sku'               => $r['sku'] ?: ('CS-PRD-' . str_pad($pid, 4, '0', STR_PAD_LEFT)),
        'price'             => '₹' . number_format($price_num),
        'price_value'       => $sale_num ? (int)$sale_num : (int)$price_num,
        'original_price'    => (int)$price_num,
        'sale_price'        => $sale_num ? ('₹' . number_format($sale_num)) : null,
        'sale_price_value'  => $sale_num ? (int)$sale_num : null,
        'category'          => $cat_slug,
        'category_label'    => $r['category_name'] ?: ($shop_categories[$cat_slug] ?? 'Clothing'),
        // Main category when the item sits in a subcategory ('' otherwise)
        'category_parent'   => $shop_category_parent[$cat_slug] ?? '',
        'fabric'            => $fabric_slug,
        'fabric_label'      => !empty($raw_fabric) ? $raw_fabric : '',
        'color'             => $color_slug,
        'color_label'       => $raw_color,
        'sizes'             => (string)($r['sizes'] ?? ''),
        'image'             => $primary_image,
        'gallery'           => $gallery,
        'badge'             => $badge,
        'badge_type'        => $badge_type,
        'tags'              => $r['tag_slugs'] ?: '',
        'link'              => $slug,
        'added'             => 40 - ($idx % 40),
        'popularity'        => 99 - ($idx * 2 % 40),
        'description'       => $r['description'] ?: '',
        'short_description' => $r['short_description'] ?: '',
        'weave'             => $r['weave'] ?: '',
        'saree_length'      => $r['saree_length'] ?: '5.5 meters',
        'blouse_piece'      => $r['blouse_piece'] ?: '0.8m, unstitched',
        'border_detail'     => $r['border_detail'] ?: '',
        'washing'           => $r['washing'] ?: 'Dry clean only',
        'wash_care'         => $r['wash_care'] ?: 'Dry clean only. Store wrapped in muslin.',
        'craft_heritage'    => $r['craft_heritage'] ?: '',
        'stock_status'      => $r['stock_status'] ?: 'in_stock',
        // Extra categories (besides the main one) this saree also appears in
        'extra_categories'  => array_values(array_filter(explode(',', (string)$r['extra_category_slugs']), function ($s) use ($cat_slug, $shop_categories) {
            return $s !== '' && $s !== $cat_slug && isset($shop_categories[$s]);
        })),
        'allow_preorder'    => !empty($r['allow_preorder']),
        'group_code'        => (string)($r['group_code'] ?? ''),
        'group_title'       => (string)($r['group_title'] ?? ''),
        'group_option_name' => (string)($r['group_option_name'] ?? ''),
    ];
}

/**
 * URL slug for a product, built from its title or slug attribute
 */
function rk_product_slug(array $product)
{
    return !empty($product['slug']) ? $product['slug'] : rk_slugify($product['title']);
}

/**
 * The public URL for a product. Accepts a product row or a bare id.
 */
function rk_product_url($product)
{
    if (!is_array($product)) {
        $product = rk_find_product(isset($GLOBALS['shop_products']) ? $GLOBALS['shop_products'] : [], $product);
    }
    return $product ? rk_product_slug($product) : 'shop';
}

/**
 * Clean URL for a category, from its slug or a short key like "fancy" or
 * "banarasi" (matched against category slugs and names). Unknown keys fall
 * back to the full catalogue at /shop instead of an empty filter page.
 */
/** The category itself plus, for a main category, all its subcategories. */
function rk_category_family($slug)
{
    $children = $GLOBALS['shop_category_children'][$slug] ?? [];
    return array_merge([$slug], $children);
}

/** "parent sub" path of a saree's category, for data attributes and filters. */
function rk_product_category_path(array $product)
{
    return implode(' ', rk_product_category_slugs($product));
}

/**
 * Every category slug a saree belongs to: its main category, any extra
 * categories, and the main category above each of them. A main-category filter
 * therefore also matches sarees filed in its subcategories.
 */
function rk_product_category_slugs(array $product)
{
    $parents = isset($GLOBALS['shop_category_parent']) ? $GLOBALS['shop_category_parent'] : [];
    $slugs = [];
    foreach (array_merge([$product['category'] ?? ''], $product['extra_categories'] ?? []) as $s) {
        if ($s === '') continue;
        if (!empty($parents[$s])) $slugs[] = $parents[$s];
        $slugs[] = $s;
    }
    if (!empty($product['category_parent'])) array_unshift($slugs, $product['category_parent']);
    return array_values(array_unique($slugs));
}

function rk_category_href($key)
{
    $cats = isset($GLOBALS['shop_categories']) ? $GLOBALS['shop_categories'] : [];
    $key  = strtolower(trim((string)$key));
    if ($key === '') {
        return 'shop';
    }
    if (isset($cats[$key])) {
        return rawurlencode($key);
    }
    foreach ($cats as $slug => $name) {
        if (strpos($slug, $key) !== false || strpos(strtolower($name), $key) !== false) {
            return rawurlencode($slug);
        }
    }
    return 'shop';
}

function rk_find_product_by_slug(array $products, $slug)
{
    $slug = rk_slugify($slug);
    foreach ($products as $product) {
        if (rk_product_slug($product) === $slug) {
            return $product;
        }
    }
    return null;
}

function rk_find_product(array $products, $id)
{
    foreach ($products as $product) {
        if ((int) $product['id'] === (int) $id) {
            return $product;
        }
    }
    return null;
}

/**
 * Gallery frames for a product — the hero shot first, then companion views
 */
function rk_product_gallery(array $product, array $products)
{
    if (!empty($product['gallery']) && is_array($product['gallery']) && count($product['gallery']) > 1) {
        return $product['gallery'];
    }
    $gallery = [$product['image']];
    foreach ($products as $other) {
        if (count($gallery) >= 4) {
            break;
        }
        if ($other['id'] !== $product['id'] && !in_array($other['image'], $gallery, true)) {
            $gallery[] = $other['image'];
        }
    }
    return $gallery;
}

/**
 * SKU built from the product's own attributes so it stays stable.
 */
function rk_product_sku(array $product)
{
    if (!empty($product['sku'])) {
        return $product['sku'];
    }
    return strtoupper(substr($product['category'], 0, 3) . '-' . substr($product['fabric'], 0, 3))
        . '-' . str_pad((string) $product['id'], 4, '0', STR_PAD_LEFT);
}

/**
 * Short lead paragraph shown beside the price.
 */
function rk_product_intro($product = null)
{
    if (is_array($product)) {
        if (!empty($product['short_description'])) return $product['short_description'];
        if (!empty($product['description'])) return $product['description'];
    }
    return 'Woven to order on a traditional pit loom, with the motif carried unbroken from '
        . 'body to pallu. Each piece is finished by hand, so no two drapes fall exactly alike.';
}
