<?php
/**
 * CLOTHING STORE — robots.txt (served as /robots.txt)
 *
 * Generated so the paths and the sitemap address always match the folder and
 * domain the site runs on. Search engines only read robots.txt at the domain
 * root, so if the shop lives in a sub-folder, copy these lines into the root
 * robots.txt of that domain.
 */

require_once __DIR__ . '/includes/seo.php';

header('Content-Type: text/plain; charset=utf-8');

$folder = rtrim(parse_url(rk_site_base(), PHP_URL_PATH) ?: '/', '/');
$private = ['admin/', 'includes/', 'tools/', 'database/', 'cart', 'wishlist', 'checkout', 'profile',
            'login', 'register', 'logout', 'ajax-cart-wishlist', 'ajax-order', 'ajax-review'];

echo "User-agent: *\n";
foreach ($private as $path) {
    echo 'Disallow: ' . $folder . '/' . $path . "\n";
}
echo "Allow: " . $folder . "/\n\n";
echo 'Sitemap: ' . rk_abs_url('sitemap.xml') . "\n";
