<?php
/**
 * CLOTHING STORE — SINGLE-SEGMENT URL ROUTER
 *
 * .htaccess sends every one-word path that is not a real file here
 * (/fancy-sarees, /banarasi-kora-zari-silk-saree). A category slug opens the
 * shop filtered to that category; anything else is treated as a product slug
 * (product-details.php answers 404 when no saree matches).
 */

require_once __DIR__ . '/includes/products-data.php';

$rk_slug = strtolower(trim((string)($_GET['slug'] ?? '')));

if ($rk_slug !== '' && isset($shop_categories[$rk_slug])) {
    $rk_category_page = $rk_slug;
    $_GET['category'] = $rk_slug;
    require __DIR__ . '/shop.php';
    exit;
}

require __DIR__ . '/product-details.php';
