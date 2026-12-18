<?php
/**
 * CLOTHING STORE — POLICIES
 * One page holding every legal / service policy, anchored per section so the
 * footer links land directly on the clause they name.
 *
 * Fully dynamic — loaded from the MySQL database and managed via the Admin Panel.
 */

require_once __DIR__ . '/admin/includes/db.php';

$pdo = get_db_connection();

// 1. Fetch Page Header & Meta Settings
$policies_meta = [
    'eyebrow'        => 'Good to know',
    'title'          => 'Policies',
    'last_updated'   => '05 September 2026',
    'help_text'      => 'Still unsure about something?',
    'help_link_text' => 'Talk to us →',
    'help_link_url'  => 'contact'
];

if ($pdo) {
    try {
        $meta_row = $pdo->query("SELECT * FROM `policies_meta` WHERE `id` = 1 LIMIT 1")->fetch();
        if ($meta_row) {
            $policies_meta = array_merge($policies_meta, $meta_row);
        }
    } catch (Exception $e) {
        // Fallback to defaults
    }
}

// 2. Fetch Active Policy Sections
$sections = [];
if ($pdo) {
    try {
        $sec_rows = $pdo->query("SELECT * FROM `policy_sections` WHERE `is_active` = 1 ORDER BY `sort_order` ASC, `id` ASC")->fetchAll();
        foreach ($sec_rows as $row) {
            $paragraphs = array_values(array_filter(array_map('trim', preg_split('/\r\n\r\n|\n\n|\r\r/', $row['body'])), 'strlen'));
            $sections[$row['slug']] = [
                'label' => $row['label'],
                'lead'  => $row['lead'],
                'body'  => $paragraphs
            ];
        }
    } catch (Exception $e) {
        // Fallback
    }
}

// 3. Fallback if no sections exist yet
if (empty($sections)) {
    $sections = [
        'shipping' => [
            'label' => 'Shipping & Returns',
            'lead'  => 'Every garment is quality-checked and dispatched from S-30 II Floor Paliwal Complex Gumanpura.',
            'body'  => [
                'Domestic orders are dispatched within 24 working hours and delivered in 3–5 business days by express courier. International orders ship via DHL or FedEx Express and arrive within 5–7 business days, with duties payable by the recipient.'
            ]
        ]
    ];
}

$active = isset($_GET['s']) && isset($sections[$_GET['s']]) ? $_GET['s'] : (array_key_first($sections) ?: 'shipping');

$page_title       = (mb_strlen($policies_meta['title']) < 20 ? 'Shipping, Returns & Privacy ' . $policies_meta['title'] : $policies_meta['title']) . ' | Clothing Store';
$page_description = 'Clothing Store shipping, returns, exchange and privacy policies: delivery timelines across India, how to return an item, and how we protect your data.';
$page_canonical   = 'policies';
if (!empty($_GET['s'])) {
    $page_robots = 'noindex,follow';
}
$page_css   = ['assets/css/pages.css'];
require_once __DIR__ . '/admin/includes/db.php';
require_once __DIR__ . '/includes/seo.php';
$rk_brand    = get_site_settings();
$rk_org      = rk_schema_site(rk_site_logo_url($rk_brand['header_logo'] ?? 'assets/images/logo/clothingstore-logo.webp'), $rk_brand)[0];
$page_schema = [$rk_org, rk_schema_breadcrumbs([['Home', ''], ['Policies', 'policies']])];

include 'includes/header.php';
?>

<main class="site-main policies-page" id="policiesPage">

    <section class="shop-hero">
        <p class="shop-hero__eyebrow"><?php echo htmlspecialchars($policies_meta['eyebrow']); ?></p>
        <h1 class="shop-hero__title"><?php echo htmlspecialchars($policies_meta['title']); ?></h1>
        <div class="shop-hero__rule" aria-hidden="true"></div>
        <nav class="shop-hero__crumbs" aria-label="Breadcrumb">
            <a class="shop-hero__crumb-link" href="index">Home</a>
            <span class="shop-hero__crumb-sep" aria-hidden="true">/</span>
            <span class="shop-hero__crumb shop-hero__crumb--current" aria-current="page"><?php echo htmlspecialchars($policies_meta['title']); ?></span>
        </nav>
    </section>

    <section class="policies">
        <div class="policies__inner">

            <!-- Side index -->
            <aside class="policies__nav" aria-label="Policy sections">
                <p class="policies__nav-title">Contents</p>
                <ul class="policies__nav-list">
                    <?php foreach ($sections as $slug => $sec): ?>
                        <li>
                            <a class="policies__nav-link<?php echo $slug === $active ? ' is-active' : ''; ?>"
                               href="#<?php echo htmlspecialchars($slug); ?>">
                                <?php echo htmlspecialchars($sec['label']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="policies__help">
                    <p class="policies__help-text"><?php echo htmlspecialchars($policies_meta['help_text']); ?></p>
                    <a class="policies__help-link" href="<?php echo htmlspecialchars($policies_meta['help_link_url']); ?>">
                        <?php echo htmlspecialchars($policies_meta['help_link_text']); ?>
                    </a>
                </div>
            </aside>

            <!-- Clauses -->
            <div class="policies__body">
                <?php $n = 1; foreach ($sections as $slug => $sec): ?>
                    <article class="policy" id="<?php echo htmlspecialchars($slug); ?>">
                        <header class="policy__head">
                            <span class="policy__index"><?php echo str_pad((string) $n, 2, '0', STR_PAD_LEFT); ?></span>
                            <h2 class="policy__title"><?php echo htmlspecialchars($sec['label']); ?></h2>
                        </header>
                        <p class="policy__lead"><?php echo htmlspecialchars($sec['lead']); ?></p>
                        <?php foreach ($sec['body'] as $para):
                            // A short "Heading: text" opening is shown as a bold run-in heading
                            if (preg_match('/^([^:.]{2,40}):\s+(.+)$/su', $para, $pm)): ?>
                            <p class="policy__para"><strong><?php echo htmlspecialchars($pm[1]); ?>:</strong> <?php echo htmlspecialchars($pm[2]); ?></p>
                            <?php else: ?>
                            <p class="policy__para"><?php echo htmlspecialchars($para); ?></p>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </article>
                <?php $n++; endforeach; ?>

                <?php if (!empty($policies_meta['last_updated'])): ?>
                    <p class="policies__updated">Last updated <?php echo htmlspecialchars($policies_meta['last_updated']); ?></p>
                <?php endif; ?>
            </div>

        </div>
    </section>

</main>

<?php include 'includes/footer.php'; ?>
