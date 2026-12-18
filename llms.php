<?php
/**
 * CLOTHING STORE — llms.txt (served as /llms.txt)
 *
 * A short Markdown guide to the shop for AI assistants and answer engines:
 * who we are, where the stores are and which pages to read. Categories and
 * contact details come from the database, so it stays current.
 */

require_once __DIR__ . '/admin/includes/db.php';
require_once __DIR__ . '/includes/seo.php';
require_once __DIR__ . '/includes/products-data.php';

header('Content-Type: text/plain; charset=utf-8');

$settings = get_site_settings();
$stores   = [];
try {
    if ($pdo = get_db_connection()) {
        $stores = $pdo->query("SELECT `name`, `address`, `phone` FROM `store_locations` ORDER BY `sort_order` ASC, `id` ASC")->fetchAll();
    }
} catch (Exception $e) {
    $stores = [];
}

echo "# Clothing Store\n\n";
echo "> Clothing store at S-30 II Floor Paliwal Complex Gumanpura, selling shirts, t-shirts, pants, jackets and combos online with delivery across India. "
   . count($shop_products) . " products across " . count($shop_categories) . " categories, each with real product photos, price, fabric, colour and care details.\n\n";

echo "## Shop\n\n";
echo '- [All products](' . rk_abs_url('shop') . "): every item, with filters for fabric, colour and price\n";
foreach ($shop_categories as $slug => $name) {
    if (!empty($shop_category_parent[$slug])) {
        continue;
    }
    echo '- [' . $name . '](' . rk_abs_url(rk_category_url($slug)) . ')';
    $kids = array_map(function ($c) use ($shop_categories) { return $shop_categories[$c]; }, $shop_category_children[$slug] ?? []);
    echo $kids ? ': ' . implode(', ', $kids) : '';
    echo "\n";
}

echo "\n## About and help\n\n";
echo '- [About us](' . rk_abs_url('about') . "): the store's story and what we sell\n";
echo '- [Contact and stores](' . rk_abs_url('contact') . "): showroom addresses, phone, WhatsApp and email\n";
echo '- [Shipping, returns and privacy](' . rk_abs_url('policies') . ")\n";
echo '- [The Journal](' . rk_abs_url('blog') . "): saree care, fabrics and buying guides\n";

if ($stores) {
    echo "\n## Showrooms\n\n";
    foreach ($stores as $s) {
        echo '- ' . $s['name'] . ': ' . $s['address'] . (!empty($s['phone']) ? ' (' . $s['phone'] . ')' : '') . "\n";
    }
}

$phone = trim((string)($settings['contact_phone'] ?? ''));
$email = trim((string)($settings['contact_email'] ?? ''));
if ($phone !== '' || $email !== '') {
    echo "\n## Contact\n\n";
    if ($phone !== '') { echo "- Phone and WhatsApp: $phone\n"; }
    if ($email !== '') { echo "- Email: $email\n"; }
    if (!empty($settings['store_hours'])) { echo '- Store hours: ' . $settings['store_hours'] . "\n"; }
}
