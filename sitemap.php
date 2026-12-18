<?php
/**
 * CLOTHING STORE — XML SITEMAP (served as /sitemap.xml)
 *
 * Lists every page that should be in search results: the main pages, each
 * category page, every saree (with its photos) and every published journal
 * article, with last-modified dates from the database. Filter URLs, cart,
 * account and admin pages are deliberately left out.
 */

require_once __DIR__ . '/admin/includes/db.php';
require_once __DIR__ . '/includes/seo.php';
require_once __DIR__ . '/includes/blog-data.php';

header('Content-Type: application/xml; charset=utf-8');
header('X-Robots-Tag: noindex');

$pdo = get_db_connection();
$urls = [];
$add = function ($path, $lastmod = null, $priority = '0.5', array $images = []) use (&$urls) {
    $urls[] = [rk_abs_url($path), $lastmod ? date('Y-m-d', strtotime($lastmod)) : null, $priority, $images];
};

$add('', null, '1.0');
$add('shop', null, '0.9');
$add('about', null, '0.5');
$add('contact', null, '0.5');
$add('blog', null, '0.6');
$add('policies', null, '0.3');

if ($pdo) {
    foreach ($pdo->query("SELECT `slug`, `updated_at` FROM `categories` WHERE `slug` <> '' ORDER BY `id`") as $c) {
        $add(rk_category_url($c['slug']), $c['updated_at'], '0.8');
    }
    $products = $pdo->query("SELECT `id`, `slug`, `title`, `primary_image`, `updated_at` FROM `products` WHERE `slug` <> '' ORDER BY `id`")->fetchAll(PDO::FETCH_ASSOC);
    $img_stmt = $pdo->prepare("SELECT `image_path` FROM `product_images` WHERE `product_id` = :id ORDER BY `is_primary` DESC, `sort_order` ASC LIMIT 5");
    foreach ($products as $p) {
        $img_stmt->execute([':id' => $p['id']]);
        $images = array_values(array_filter($img_stmt->fetchAll(PDO::FETCH_COLUMN), function ($g) { return !rk_is_video_path($g); }))
            ?: array_filter([$p['primary_image']]);
        $add(rawurlencode($p['slug']), $p['updated_at'], '0.7', array_map('rk_frontend_image_url', $images));
    }
}

foreach (rk_blog_articles() as $a) {
    if (isset($a['is_published']) && !$a['is_published']) {
        continue;
    }
    $add(rk_article_url($a), $a['updated_at'] ?? ($a['date_iso'] ?? null), '0.6', [rk_frontend_image_url($a['image'])]);
}

$x = function ($s) { return htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); };
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
foreach ($urls as [$loc, $lastmod, $priority, $images]) {
    echo "  <url>\n    <loc>" . $x($loc) . "</loc>\n";
    if ($lastmod) {
        echo "    <lastmod>$lastmod</lastmod>\n";
    }
    echo "    <priority>$priority</priority>\n";
    foreach ($images as $img) {
        echo "    <image:image><image:loc>" . $x(rk_abs_url($img)) . "</image:loc></image:image>\n";
    }
    echo "  </url>\n";
}
echo "</urlset>\n";
