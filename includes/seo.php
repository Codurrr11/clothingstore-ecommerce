<?php
if (is_file(dirname(__DIR__) . '/config.php')) {
    require_once dirname(__DIR__) . '/config.php';
}
/**
 * CLOTHING STORE — SEO HELPERS
 *
 * One place for absolute URLs, the <head> SEO tags (canonical, description,
 * robots, Open Graph, Twitter) and JSON-LD structured data.
 *
 * Pages set any of these before including includes/header.php:
 *   $page_title        <title>, ideally under 60 characters
 *   $page_description  meta description, ~150 characters
 *   $page_canonical    canonical path relative to the site root ('' = home,
 *                      'shop', 'shirts', ...). Default: the current
 *                      path without its query string.
 *   $page_robots       e.g. 'noindex,follow' for filters and private pages
 *   $page_image        share image path or URL (Open Graph / Twitter)
 *   $page_og_type      'website' (default), 'product' or 'article'
 *   $page_schema       array of JSON-LD objects to print
 */

/**
 * Absolute base URL of the storefront, with a trailing slash. Uses
 * RK_SITE_URL from config.php on a live site; otherwise the current host and
 * folder, so it works at a domain root or in any sub-folder.
 */
function rk_site_base() {
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    if (defined('RK_SITE_URL') && RK_SITE_URL !== '') {
        return $base = rtrim(RK_SITE_URL, '/') . '/';
    }
    $https  = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host   = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    $folder = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    $folder = preg_replace('#/admin$#', '', $folder);
    return $base = ($https ? 'https' : 'http') . '://' . $host . $folder . '/';
}

/** Absolute URL for a site-relative path ('' = home) or a full URL as-is. */
function rk_abs_url($path) {
    $path = (string)$path;
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return rk_site_base() . ltrim($path, '/');
}

/** The current request's path relative to the site root, without query string. */
function rk_current_path() {
    $path   = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $folder = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if ($folder !== '' && strpos($path, $folder . '/') === 0) {
        $path = substr($path, strlen($folder) + 1);
    }
    $path = ltrim($path, '/');
    $path = preg_replace('/\.php$/i', '', $path);
    return $path === 'index' ? '' : $path;
}

/** Shorten plain text to about $max characters on a word boundary. */
function rk_seo_excerpt($text, $max = 155) {
    $text = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode((string)$text, ENT_QUOTES, 'UTF-8'))));
    if (mb_strlen($text) <= $max) {
        return $text;
    }
    $cut = mb_substr($text, 0, $max - 1);
    $space = mb_strrpos($cut, ' ');
    return rtrim($space > 60 ? mb_substr($cut, 0, $space) : $cut, ' ,.;:–-') . '…';
}

/** The public URL path of a shop category page. */
function rk_category_url($slug) {
    return rawurlencode((string)$slug);
}

/** Organization + WebSite JSON-LD, printed on the homepage. */
function rk_schema_site($logo_url, array $branding = []) {
    $same_as = array_values(array_filter([
        $branding['social_instagram'] ?? '',
        $branding['social_facebook'] ?? '',
        $branding['social_pinterest'] ?? '',
        $branding['social_youtube'] ?? '',
    ]));
    $org = [
        '@context' => 'https://schema.org',
        '@type'    => 'Organization',
        '@id'      => rk_abs_url('') . '#organization',
        'name'     => 'Clothing Store',
        'url'      => rk_abs_url(''),
        'logo'     => rk_abs_url($logo_url),
        'sameAs'   => $same_as,
    ];
    // Contact details from admin > Site Settings
    $phone = trim((string)($branding['contact_phone'] ?? ''));
    $email = trim((string)($branding['contact_email'] ?? ''));
    $addr  = rk_schema_address($branding['primary_address'] ?? '');
    if ($phone !== '') { $org['telephone'] = $phone; }
    if ($email !== '') { $org['email'] = $email; }
    if ($addr) { $org['address'] = $addr; }
    if ($phone !== '' || $email !== '') {
        $org['contactPoint'] = array_filter([
            '@type'             => 'ContactPoint',
            'contactType'       => 'customer service',
            'telephone'         => $phone,
            'email'             => $email,
            'areaServed'        => 'IN',
            'availableLanguage' => ['English', 'Hindi', 'Telugu'],
        ]);
    }
    return [
        $org,
        [
            '@context'  => 'https://schema.org',
            '@type'     => 'WebSite',
            '@id'       => rk_abs_url('') . '#website',
            'name'      => 'Clothing Store',
            'url'       => rk_abs_url(''),
            'publisher' => ['@id' => rk_abs_url('') . '#organization'],
        ],
    ];
}

/** PostalAddress from a one-line Indian address ("…, Kota, Rajasthan - 324007"). */
function rk_schema_address($line) {
    $line = trim((string)$line);
    if ($line === '') {
        return null;
    }
    $addr = ['@type' => 'PostalAddress', 'streetAddress' => $line, 'addressCountry' => 'IN'];
    if (preg_match('/\b(\d{6})\b/', $line, $m)) { $addr['postalCode'] = $m[1]; }
    if (stripos($line, 'gumanpura') !== false || stripos($line, 'kota') !== false) { $addr['addressLocality'] = 'Kota'; $addr['addressRegion'] = 'Rajasthan'; }
    elseif (stripos($line, 'hyderabad') !== false) { $addr['addressLocality'] = 'Kota'; $addr['addressRegion'] = 'Rajasthan'; }
    return $addr;
}

/** One ClothingStore per showroom (admin > Contact > Store locations). */
function rk_schema_stores(array $stores, $logo_url, array $branding = []) {
    $out = [];
    foreach ($stores as $i => $s) {
        $addr = rk_schema_address($s['address'] ?? '');
        if (!$addr) {
            continue;
        }
        $out[] = array_filter([
            '@context'           => 'https://schema.org',
            '@type'              => 'ClothingStore',
            '@id'                => rk_abs_url('contact') . '#store-' . ((int)($s['id'] ?? $i + 1)),
            'name'               => 'Clothing Store, ' . ($s['name'] ?? ''),
            'image'              => rk_abs_url($logo_url),
            'url'                => rk_abs_url('contact'),
            'telephone'          => $s['phone'] ?? '',
            'address'            => $addr,
            'hasMap'             => $s['map_url'] ?? '',
            'parentOrganization' => ['@id' => rk_abs_url('') . '#organization'],
        ]);
    }
    return $out;
}

/** BreadcrumbList from [[name, path], ...]; the last item is the current page. */
function rk_schema_breadcrumbs(array $trail) {
    $items = [];
    foreach (array_values($trail) as $i => $crumb) {
        $items[] = [
            '@type'    => 'ListItem',
            'position' => $i + 1,
            'name'     => $crumb[0],
            'item'     => rk_abs_url($crumb[1]),
        ];
    }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
}

/*
 * Store terms used in Product structured data. They mirror the Shipping &
 * Returns policy (Admin › Policies) and checkout, which charges no shipping:
 * keep them in step if that policy changes, or Google may flag a mismatch.
 */
const RK_SHIP_HANDLING_DAYS = [0, 1];   // dispatched within 24 working hours
const RK_SHIP_TRANSIT_DAYS  = [3, 5];   // 3–5 business days by express courier
const RK_RETURN_DAYS        = 7;        // unworn items with tags: 7-day exchange

/** Free domestic shipping, as an OfferShippingDetails block. */
function rk_schema_shipping() {
    return [
        '@type'               => 'OfferShippingDetails',
        'shippingRate'        => ['@type' => 'MonetaryAmount', 'value' => 0, 'currency' => 'INR'],
        'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'IN'],
        'deliveryTime'        => [
            '@type'        => 'ShippingDeliveryTime',
            'handlingTime' => ['@type' => 'QuantitativeValue', 'minValue' => RK_SHIP_HANDLING_DAYS[0], 'maxValue' => RK_SHIP_HANDLING_DAYS[1], 'unitCode' => 'DAY'],
            'transitTime'  => ['@type' => 'QuantitativeValue', 'minValue' => RK_SHIP_TRANSIT_DAYS[0], 'maxValue' => RK_SHIP_TRANSIT_DAYS[1], 'unitCode' => 'DAY'],
        ],
    ];
}

/** The 7-day exchange policy, as a MerchantReturnPolicy block. */
function rk_schema_return_policy() {
    return [
        '@type'                => 'MerchantReturnPolicy',
        'applicableCountry'    => 'IN',
        'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
        'merchantReturnDays'   => RK_RETURN_DAYS,
        'returnMethod'         => 'https://schema.org/ReturnByMail',
        'refundType'           => 'https://schema.org/ExchangeRefund',
    ];
}

/**
 * Pixel size of a local image ([width, height]) for width/height attributes,
 * so the browser reserves its space before it loads. Null when unknown.
 */
function rk_image_size($path) {
    static $cache = [];
    $path = (string)$path;
    if (isset($cache[$path])) {
        return $cache[$path];
    }
    $file = dirname(__DIR__) . '/' . ltrim(parse_url($path, PHP_URL_PATH) ?: '', '/');
    $size = (!preg_match('#^https?://#i', $path) && is_file($file)) ? @getimagesize($file) : false;
    return $cache[$path] = $size ? [(int)$size[0], (int)$size[1]] : null;
}

/** Print the SEO <head> tags. Called by includes/header.php. */
function rk_seo_head(array $o) {
    $title       = $o['title'];
    $description = rk_seo_excerpt($o['description'] ?? '', 160);
    $canonical   = rk_abs_url($o['canonical'] ?? rk_current_path());
    $robots      = $o['robots'] ?? 'index,follow,max-image-preview:large';
    $image_path  = rk_share_image($o['image'] ?? '');
    $image       = rk_abs_url($image_path);
    $image_size  = rk_image_size($image_path);
    $type        = $o['og_type'] ?? 'website';
    $h = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };

    echo '    <title>' . $h($title) . "</title>\n";
    if ($description !== '') {
        echo '    <meta name="description" content="' . $h($description) . "\">\n";
    }
    echo '    <meta name="robots" content="' . $h($robots) . "\">\n";
    echo '    <link rel="canonical" href="' . $h($canonical) . "\">\n";
    echo '    <meta property="og:site_name" content="Clothing Store">' . "\n";
    echo '    <meta property="og:locale" content="en_IN">' . "\n";
    echo '    <meta property="og:type" content="' . $h($type) . "\">\n";
    echo '    <meta property="og:title" content="' . $h($title) . "\">\n";
    if ($description !== '') {
        echo '    <meta property="og:description" content="' . $h($description) . "\">\n";
    }
    echo '    <meta property="og:url" content="' . $h($canonical) . "\">\n";
    if ($image !== '') {
        echo '    <meta property="og:image" content="' . $h($image) . "\">\n";
        if (strpos($image, 'https://') === 0) {
            echo '    <meta property="og:image:secure_url" content="' . $h($image) . "\">\n";
        }
        echo '    <meta property="og:image:alt" content="' . $h($o['image_alt'] ?? $title) . "\">\n";
        if ($image_size) {
            echo '    <meta property="og:image:width" content="' . $image_size[0] . "\">\n";
            echo '    <meta property="og:image:height" content="' . $image_size[1] . "\">\n";
        }
        $mime = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $ext = strtolower(pathinfo(parse_url($image_path, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));
        if (isset($mime[$ext])) {
            echo '    <meta property="og:image:type" content="' . $mime[$ext] . "\">\n";
        }
    }
    echo '    <meta name="twitter:card" content="' . ($image !== '' ? 'summary_large_image' : 'summary') . "\">\n";
    foreach (['title' => $title, 'description' => $description, 'image' => $image, 'image:alt' => $o['image_alt'] ?? $title] as $key => $value) {
        echo '    <meta name="twitter:' . $key . '" content="' . $h($value) . "\">\n";
    }
    foreach ((array)($o['schema'] ?? []) as $block) {
        if ($block) {
            echo '    <script type="application/ld+json">'
                . json_encode($block, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)
                . "</script>\n";
        }
    }
}

/** Use a real raster photo when available; never send a missing file or video to crawlers. */
function rk_share_image($path) {
    $path = trim((string)$path);
    if (strpos($path, '//') === 0) {
        $path = (parse_url(rk_site_base(), PHP_URL_SCHEME) ?: 'https') . ':' . $path;
    }
    $url_path = parse_url($path, PHP_URL_PATH) ?: '';
    if (preg_match('/\.(jpe?g|png|webp)$/i', $url_path)) {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        $root = realpath(dirname(__DIR__));
        $file = realpath($root . '/' . ltrim($url_path, '/'));
        if ($file && strpos(str_replace('\\', '/', $file), str_replace('\\', '/', $root) . '/') === 0 && is_file($file)) {
            return $path;
        }
    }
    return 'assets/images/social/clothingstore-share.jpg';
}

/** Useful defaults for pages without catalog/article metadata. Private pages stay out of search. */
function rk_seo_page_defaults() {
    $page = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php', '.php');
    $descriptions = [
        'cart' => 'Review the items in your Clothing Store shopping bag before checkout.',
        'wishlist' => 'Save your favourite pieces and revisit your Clothing Store wishlist.',
        'checkout' => 'Complete your Clothing Store order securely and enter your delivery details.',
        'profile' => 'Manage your Clothing Store account, delivery addresses and orders.',
        'wallet' => 'View your Clothing Store wallet and account details.',
        'payment-return' => 'Check your Clothing Store order payment status.',
        'login' => 'Sign in or create your Clothing Store account to manage orders and save favourites.',
    ];
    return [
        'description' => $descriptions[$page] ?? 'Explore shirts, pants, t-shirts, jackets and curated collections from Clothing Store.',
        'robots' => isset($descriptions[$page]) ? 'noindex,follow' : 'index,follow,max-image-preview:large',
    ];
}
