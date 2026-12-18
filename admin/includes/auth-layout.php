<?php
/**
 * RK ADMIN — SIGN-IN LAYOUT (login, register, forgot & reset password)
 *
 * Split screen in the storefront's heritage look: a Banarasi silk photograph
 * with a gold zari border on the left, a cream "atelier register" card on the
 * right. Pages call rk_auth_layout_start([...]), print their form, then
 * rk_auth_layout_end().
 *
 * Options: title (browser tab), eyebrow, headline, headline_em (italic gold
 * word appended to the headline), intro, error, success.
 */

function rk_auth_logo_src($field = 'header_logo') {
    $branding = function_exists('get_site_settings') ? get_site_settings() : [];
    $raw = $branding[$field] ?? ($branding['header_logo'] ?? '');
    $path = function_exists('rk_site_logo_url')
        ? rk_site_logo_url($raw)
        : 'assets/images/logo/clothingstore-logo.webp';
    // Paths come back relative to the site root; admin pages live one level down
    return preg_match('#^(https?:|data:|//)#i', $path) ? $path : '../' . ltrim($path, '/');
}

function rk_auth_layout_start(array $o) {
    $title = $o['title'] ?? 'Sign In';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'login.php'): ?>
    <?php require_once dirname(__DIR__, 2) . '/includes/seo.php'; rk_seo_head([
        'title' => 'Admin Login | Clothing Store',
        'description' => 'Clothing Store admin login. Authorised staff can sign in to manage products, orders and the storefront.',
        'canonical' => 'admin/login',
        'image' => 'assets/images/social/clothingstore-home.jpg',
        'robots' => 'noindex,nofollow',
    ]); ?>
<?php else: ?>
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo htmlspecialchars($title); ?> — Clothing Store Admin</title>
<?php endif; ?>

    <link rel="icon" href="<?php echo htmlspecialchars(rk_auth_logo_src('favicon')); ?>" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300..700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/admin-auth.css?v=<?php echo rk_asset_v('assets/css/admin-auth.css'); ?>">
</head>
<body class="rk-auth">

<div class="rk-auth__page">

    <!-- Left: heritage photograph -->
    <aside class="rk-auth__hero" aria-hidden="true">
        <div class="rk-auth__hero-photo"></div>
        <div class="rk-auth__hero-shade"></div>

        <div class="rk-auth__hero-top">
            <span class="rk-auth__hero-tag">
                <i class="bi bi-bag-check"></i> Store Admin
            </span>
        </div>

        <div class="rk-auth__hero-bottom">
            <span class="rk-auth__hero-ornament">
                <span></span><i class="bi bi-stars"></i><span></span>
            </span>
            <p class="rk-auth__hero-quote">“Clean tailoring, breathable fabrics, and dependable everyday style.”</p>
            <p class="rk-auth__hero-caption">Shirts · T-Shirts · Pants · Jackets · Combos — Clothing Store, Kota.</p>
        </div>
    </aside>

    <!-- Right: sign-in card -->
    <main class="rk-auth__panel">
        <div class="rk-auth__card">

            <a class="rk-auth__brand" href="../" title="Visit the storefront">
                <img src="<?php echo htmlspecialchars(rk_auth_logo_src()); ?>" alt="Clothing Store">
            </a>

            <div class="rk-auth__zari" aria-hidden="true"><span></span><i class="bi bi-flower1"></i><span></span></div>

            <?php if (!empty($o['eyebrow'])): ?>
                <p class="rk-auth__eyebrow"><?php echo htmlspecialchars($o['eyebrow']); ?></p>
            <?php endif; ?>
            <h1 class="rk-auth__headline">
                <?php echo htmlspecialchars($o['headline'] ?? 'Welcome back'); ?>
                <?php if (!empty($o['headline_em'])): ?><em><?php echo htmlspecialchars($o['headline_em']); ?></em><?php endif; ?>
            </h1>
            <?php if (!empty($o['intro'])): ?>
                <p class="rk-auth__intro"><?php echo htmlspecialchars($o['intro']); ?></p>
            <?php endif; ?>

            <?php if (!empty($o['error'])): ?>
                <div class="rk-auth__notice rk-auth__notice--error" role="alert">
                    <i class="bi bi-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($o['error']); ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($o['success'])): ?>
                <div class="rk-auth__notice rk-auth__notice--success" role="status">
                    <i class="bi bi-check-circle"></i>
                    <span><?php echo htmlspecialchars($o['success']); ?></span>
                </div>
            <?php endif; ?>
    <?php
}

function rk_auth_layout_end() {
    ?>
        </div>

        <footer class="rk-auth__footer">
            <a href="../"><i class="bi bi-arrow-left"></i> Return to storefront</a>
            <span><i class="bi bi-shield-lock"></i> Secure staff access</span>
        </footer>
    </main>

</div>

<script src="assets/js/admin-auth.js?v=<?php echo rk_asset_v('assets/js/admin-auth.js'); ?>"></script>
</body>
</html>
    <?php
}
