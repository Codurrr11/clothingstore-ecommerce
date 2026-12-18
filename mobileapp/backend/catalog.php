<?php
if (!function_exists('rk_mobile_reply')) { http_response_code(404); exit; }
require_once dirname(__DIR__, 2) . '/admin/includes/db.php';
$pdo = get_db_connection();

if (!$pdo) {
    rk_mobile_reply(['message' => 'The store database is unavailable.'], 503);
}

function rk_mobile_media($path): string {
    $path = trim((string)$path);
    if ($path === '') return '';
    if (preg_match('~^https?://~i', $path)) return $path;
    $root = dirname(__DIR__, 2);
    $path = preg_replace('~^\./~', '', $path);
    if (!str_starts_with($path, 'admin/assets/')) $path = rk_frontend_image_url($path);
    if (!is_file($root . '/' . $path)) return '';
    return '/api/store/media?path=' . rawurlencode($path);
}

function rk_mobile_photo($path): array {
    return ['src' => rk_mobile_media($path) ?: '/icons/icon-512.png'];
}

function rk_mobile_text($value): string {
    $text = preg_replace('~<br\s*/?>|</(?:p|li|div|h[1-6])>~i', "\n", (string)$value);
    return trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

if ($action === 'content') {
    $settings = get_site_settings($pdo);
    $about = $pdo->query('SELECT * FROM home_about_section WHERE id = 1')->fetch(PDO::FETCH_ASSOC) ?: [];
    $faq = $pdo->query('SELECT id, question, answer FROM home_faqs ORDER BY sort_order, id')->fetchAll(PDO::FETCH_ASSOC);
    $policies = $pdo->query('SELECT slug, label, `lead`, body FROM policy_sections WHERE is_active = 1 ORDER BY sort_order, id')->fetchAll(PDO::FETCH_ASSOC);
    $hero = $pdo->query('SELECT image FROM home_hero_slides ORDER BY sort_order, id')->fetchAll(PDO::FETCH_COLUMN);
    rk_mobile_reply([
        'logo' => rk_mobile_media(rk_site_logo_url($settings['header_logo'])),
        'favicon' => rk_mobile_media(rk_site_logo_url($settings['favicon'])),
        'banners' => array_values(array_filter(array_map('rk_mobile_media', $hero))),
        'about' => [
            'title' => rk_mobile_text($about['title'] ?? ''),
            'body' => rk_mobile_text(implode("\n\n", array_filter([$about['left_label'] ?? '', $about['left_text'] ?? '', $about['right_label'] ?? '', $about['right_text'] ?? '']))),
        ],
        'faqs' => array_map(static fn($row) => ['id' => (int)$row['id'], 'question' => rk_mobile_text($row['question']), 'answer' => rk_mobile_text($row['answer'])], $faq),
        'policies' => array_map(static fn($row) => ['slug' => $row['slug'], 'title' => $row['label'], 'body' => rk_mobile_text($row['lead'] . "\n\n" . $row['body'])], $policies),
        'contact' => [
            'phone' => $settings['contact_phone'], 'email' => $settings['contact_email'],
            'hours' => $settings['store_hours'], 'address' => $settings['primary_address'],
            'callText' => $settings['call_support_text'], 'emailText' => $settings['email_support_text'],
            'instagram' => $settings['social_instagram'], 'whatsapp' => $settings['social_whatsapp'],
        ],
    ]);
}

require_once dirname(__DIR__, 2) . '/includes/products-data.php';
require_once __DIR__ . '/colour-palette.php';
$categoryRows = $pdo->query('SELECT id, slug, name, image, description, is_featured FROM categories')->fetchAll(PDO::FETCH_ASSOC);
$categoryBySlug = [];
foreach ($categoryRows as $row) {
    $categoryBySlug[$row['slug'] ?: rk_slugify($row['name'])] = $row;
}
$reviewRows = $pdo->query("SELECT product_id, AVG(rating) AS rating, COUNT(*) AS total FROM product_reviews WHERE status = 'approved' GROUP BY product_id")->fetchAll(PDO::FETCH_ASSOC);
$reviews = array_column($reviewRows, null, 'product_id');
$inventory = array_column($db_prods, null, 'id');
$products = [];
$collectionProducts = [];
foreach ($shop_products as $product) {
    $id = (int)$product['id'];
    $row = $inventory[$id];
    $category = $row['category_slug'] ?: rk_slugify($row['category_name'] ?: '');
    $main = ($shop_category_parent[$category] ?? '') ?: $category;
    $categorySlugs = array_values(array_unique(array_filter(array_merge([$category], $product['extra_categories']))));
    $memberships = [];
    foreach ($categorySlugs as $slug) {
        $parent = ($shop_category_parent[$slug] ?? '') ?: $slug;
        $memberships[] = ['main' => $parent, 'category' => $slug];
    }
    $gallery = array_values(array_unique(array_filter(array_merge([$product['image']], $product['gallery']), static fn($path) => $path && !rk_is_video_path($path))));
    $mrp = (float)$row['price'];
    $price = (float)$row['sale_price'] > 0 ? (float)$row['sale_price'] : $mrp;
    $stock = $row['stock_status'] === 'out_of_stock' ? 0 : (empty($row['track_inventory']) || $row['stock_quantity'] === null ? 10 : max(0, (int)$row['stock_quantity']));
    $occasion = null;
    foreach (['wedding', 'festive', 'party', 'casual'] as $option) {
        if (preg_match('/\b' . $option . '\b/i', $product['tags'] . ' ' . $category)) {
            $occasion = $option;
            break;
        }
    }
    $record = [
        'id' => (string)$id, 'slug' => rk_product_slug($product), 'sku' => $row['sku'],
        'title' => $row['title'], 'images' => array_map(static fn($src) => ['src' => $src], array_values(array_filter(array_map('rk_mobile_media', $gallery))) ?: ['/icons/icon-512.png']),
        'price' => $price, 'mrp' => $mrp, 'gstRate' => (float)($row['gst_percent'] ?? 5),
        'discount' => $mrp > $price && $mrp > 0 ? (int)round(100 * ($mrp - $price) / $mrp) : 0,
        'fabric' => $product['fabric_label'], 'colors' => $product['color_label'] !== '' ? [$product['color_label']] : [],
        'palette' => rk_mobile_colour_palette($product['color_label']), 'occasion' => $occasion, 'stock' => $price > 0 ? $stock : 0,
        'allowsPreorder' => $price > 0 && !empty($row['allow_preorder']),
        'rating' => (float)($reviews[$id]['rating'] ?? 0), 'reviewCount' => (int)($reviews[$id]['total'] ?? 0),
        'mainCategory' => $main, 'category' => $category, 'categoryMemberships' => $memberships,
        'description' => rk_mobile_text($product['description'] ?: $product['short_description']),
        'specifications' => [
            'blouse' => $row['blouse_piece'], 'length' => $row['saree_length'], 'care' => $row['washing'],
            'border' => $row['border_detail'], 'weave' => $row['weave'],
            'careInstructions' => rk_mobile_text($row['wash_care']), 'heritage' => rk_mobile_text($row['craft_heritage']),
        ],
    ];
    $products[] = $record;
    foreach ($categorySlugs as $slug) $collectionProducts[$slug][] = $record;
}

$categories = [];
$collections = [];
foreach ($shop_categories as $slug => $name) {
    $row = $categoryBySlug[$slug];
    $parent = $shop_category_parent[$slug] ?? '';
    if ($parent === '') {
        $subCategories = [];
        foreach ($shop_category_children[$slug] ?? [] as $child) {
            $subCategories[] = ['id' => (string)$categoryBySlug[$child]['id'], 'slug' => $child, 'name' => $shop_categories[$child]];
        }
        $categories[] = ['id' => (string)$row['id'], 'slug' => $slug, 'name' => $name, 'subCategoryTitle' => 'Collections', 'subCategories' => $subCategories];
    }
    $matching = $collectionProducts[$slug] ?? [];
    if ($parent === '') {
        foreach ($shop_category_children[$slug] ?? [] as $child) {
            foreach ($collectionProducts[$child] ?? [] as $product) $matching[] = $product;
        }
        $matching = array_values(array_column($matching, null, 'id'));
    }
    $reviewCount = array_sum(array_column($matching, 'reviewCount'));
    $weightedRating = array_sum(array_map(static fn($product) => $product['rating'] * $product['reviewCount'], $matching));
    $collections[] = [
        'id' => (string)$row['id'], 'slug' => $slug, 'name' => $name,
        'mainSlug' => $parent ?: $slug, 'mainName' => $shop_categories[$parent ?: $slug],
        'image' => $row['image'] ? rk_mobile_photo($row['image']) : ($matching[0]['images'][0] ?? rk_mobile_photo('')),
        'description' => rk_mobile_text($row['description']), 'featured' => (bool)$row['is_featured'],
        'productCount' => count($matching), 'rating' => $reviewCount ? $weightedRating / $reviewCount : 0, 'reviewCount' => $reviewCount,
    ];
}
rk_mobile_reply(['categories' => $categories, 'collections' => $collections, 'products' => $products]);
