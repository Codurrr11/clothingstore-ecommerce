<?php
// Keep recovery pages independent of the database and storefront bootstrap.
$rk_errors = [
404 => ['A little lost, still in style.', 'This page seems to have slipped out of the collection. Let’s help you find something beautiful.', 'Page not found'],
500 => ['A small snag in the weave.', 'Something unexpected interrupted your visit. Please try again in a moment, or reach out to our team.', 'Internal server error'],
501 => ['This feature is unavailable.', 'This request is not supported right now. You can return to the store and keep shopping.', 'Not implemented'],
502 => ['A moment between connections.', 'We’re having trouble connecting to our store services. Please try again shortly.', 'Bad gateway'],
503 => ['Beautiful things take a moment.', 'Our store is temporarily unavailable. Please come back shortly—we look forward to welcoming you.', 'Service unavailable'],
];
$rk_error_code = isset($rk_errors[$rk_error_code ?? 0]) ? $rk_error_code : 500;
[$rk_heading, $rk_description, $rk_status] = $rk_errors[$rk_error_code];
http_response_code($rk_error_code);
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
if ($rk_error_code === 503) header('Retry-After: 120');
$rk_error_base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/404.php')), '/') . '/';
$rk_escape = static function ($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); };
$rk_err_logo = 'assets/images/logo/clothingstore-logo.webp';
$rk_err_fav  = 'assets/images/logo/clothingstore-favicon.ico';
try {
    @include_once __DIR__ . '/../admin/includes/db.php';
    if (function_exists('get_site_settings') && function_exists('rk_site_logo_url')) {
        $b = get_site_settings();
        $rk_err_logo = rk_site_logo_url($b['header_logo'] ?? '');
        $rk_err_fav  = rk_site_logo_url($b['favicon'] ?? ($b['header_logo'] ?? 'assets/images/logo/clothingstore-favicon.ico'));
    }
} catch (Throwable $e) {}
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<base href="<?= $rk_escape($rk_error_base) ?>">
<?php require_once __DIR__ . '/seo.php'; rk_seo_head([
    'title' => $rk_error_code . ' · ' . $rk_status . ' | Clothing Store',
    'description' => $rk_description,
    'robots' => 'noindex,nofollow',
]); ?>
<link rel="icon" href="<?= $rk_escape($rk_err_fav) ?>">
<link rel="stylesheet" href="assets/css/error-pages.css?v=<?= filemtime(__DIR__ . '/../assets/css/error-pages.css') ?>">
<link rel="stylesheet" href="assets/css/theme.css?v=<?= filemtime(__DIR__ . '/../assets/css/theme.css') ?>">
</head><body>
<a class="skip-link" href="#main">Skip to content</a>
<div class="announcement">TIMELESS WEAVES. EVERYDAY ELEGANCE.</div>
<header class="error-header">
<a class="brand" href="./" aria-label="Clothing Store home"><img src="<?= $rk_escape($rk_err_logo) ?>" alt="Clothing Store"></a>
<nav aria-label="Main navigation"><a href="./">Home</a><a href="shop">Collections</a><a href="contact">Contact us ↗</a></nav>
</header>
<main id="main" class="error-main">
<section class="error-card" aria-labelledby="error-title">
<div class="error-art" aria-hidden="true"><div class="art-orbit"></div><div class="art-orbit art-orbit--inner"></div><span class="art-label">CLOTHING STORE · THE HERITAGE EDIT</span><span class="error-number"><?= $rk_error_code ?></span><span class="art-thread"></span><span class="art-caption">A pause in the pattern</span></div>
<div class="error-content"><p class="eyebrow"><span></span><?= $rk_escape($rk_status) ?></p>
<h1 id="error-title"><?= $rk_escape($rk_heading) ?></h1><p class="description"><?= $rk_escape($rk_description) ?></p>
<div class="actions">
<?php if ($rk_error_code === 404): ?><a class="button button--primary" href="shop">Explore collections ↗</a>
<?php else: ?><button class="button button--primary" type="button" onclick="window.location.reload()">Try again ↻</button><?php endif; ?>
<a class="button button--secondary" href="./">Back to home →</a></div>
<div class="help"><span class="help-icon" aria-hidden="true">✧</span><p>Need a little guidance?<br><a href="contact">Our team is here to help ↗</a></p></div></div>
</section>
<div class="bottom-note"><span>WOVEN WITH TRADITION</span><span aria-hidden="true">✦</span><span>CHOSEN WITH LOVE</span></div>
</main>
<footer class="error-footer"><span>© <?= date('Y') ?> Clothing Store</span><div><a href="about">Our story</a><a href="contact">Get in touch</a></div><span>Kota, India</span></footer>
</body></html>
