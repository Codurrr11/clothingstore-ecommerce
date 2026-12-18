<?php
// Pure metadata regression checks; no database connection or changes.
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SCRIPT_NAME'] = '/clothingstore/index.php';
$_SERVER['REQUEST_URI'] = '/clothingstore/index.php?utm_source=test';
require_once __DIR__ . '/../includes/seo.php';
$checks = 0;
function check_seo($condition, $message) {
    global $checks;
    if (!$condition) { throw new RuntimeException($message); }
    $checks++;
}
check_seo(rk_current_path() === '', 'Home aliases must canonicalize to the root');
foreach (['', 'missing.jpg', 'uploads/video.mp4', '../outside.jpg'] as $path) {
    check_seo(rk_share_image($path) === 'assets/images/social/clothingstore-share.jpg', 'Invalid share image needs branded fallback');
}
check_seo(rk_image_size(rk_share_image('')) === [1200, 630], 'Default card must have social landscape dimensions');
ob_start();
rk_seo_head(['title' => 'Saree <test> & style', 'description' => '<p>Actual saree description</p>', 'image' => 'assets/images/social/clothingstore-share.jpg']);
$html = ob_get_clean();
$doc = new DOMDocument();
@$doc->loadHTML($html);
$xp = new DOMXPath($doc);
foreach (['og:title', 'og:description', 'og:url', 'og:image', 'og:image:alt', 'og:image:width', 'og:image:height', 'og:image:type'] as $tag) {
    check_seo($xp->query('//meta[@property="' . $tag . '"]')->length === 1, 'Missing or duplicated ' . $tag);
}
foreach (['twitter:card', 'twitter:title', 'twitter:description', 'twitter:image', 'twitter:image:alt'] as $tag) {
    check_seo($xp->query('//meta[@name="' . $tag . '"]')->length === 1, 'Missing or duplicated ' . $tag);
}
check_seo($xp->evaluate('string(//meta[@property="og:description"]/@content)') === 'Actual saree description', 'Descriptions must be plain text');
check_seo(strpos($html, '<test>') === false, 'Metadata must escape HTML');
$_SERVER['SCRIPT_NAME'] = '/clothingstore/profile.php';
check_seo(strpos(rk_seo_page_defaults()['robots'], 'noindex') === 0, 'Private pages must remain noindex');
echo "Passed $checks social SEO checks.\n";
