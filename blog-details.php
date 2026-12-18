<?php
/**
 * CLOTHING STORE — LUXURY BLOG DETAILS PAGE
 * Single source for full editorial articles matching the reference layout.
 */

require_once __DIR__ . '/includes/blog-data.php';
require_once __DIR__ . '/includes/seo.php';
require_once __DIR__ . '/admin/includes/db.php';

/* Reached as /journal-<slug>, rewritten by .htaccess to ?slug=<slug>.
   The legacy ?id=<id> form still resolves and redirects to the slug URL. */
$article = null;

if (isset($_GET['slug']) && $_GET['slug'] !== '') {
    $article = rk_blog_article_by_slug($_GET['slug']);
}

if ($article === null && isset($_GET['id'])) {
    $found = rk_blog_article((int) $_GET['id']);
    if ($found !== null && !headers_sent()) {
        header('Location: ' . rk_article_url($found), true, 301);
        exit;
    }
    $article = $found;
}

/* An unknown slug still renders the latest piece, but answers 404 so a typo in
   the public slug namespace is not a crawlable 200. */
if ($article === null) {
    require __DIR__ . '/404.php';
    exit;
}

/* One URL per article: blog-details?slug=… typed directly 301s to /journal-<slug> */
if (rk_current_path() === 'blog-details' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !headers_sent()) {
    header('Location: ' . rk_article_url($article), true, 301);
    exit;
}
$related    = rk_blog_related($article['id'], 2);
$recent     = array_slice(rk_blog_articles(), 0, 4, true);

$author_bio = !empty($article['author_bio'])
    ? $article['author_bio']
    : 'Style specialist at Clothing Store, S-30 II Floor Paliwal Complex Gumanpura.';

$share_url   = rawurlencode((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
    . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
$share_title = rawurlencode($article['title']);
$share_image = rawurlencode((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
    . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/' . rk_frontend_image_url($article['image']));

/* SEO: header.php escapes the title itself, so pass it raw (no &amp; in tabs) */
// Keep under ~60 characters: long headlines drop the brand suffix
$page_title       = mb_strlen($article['title']) > 44 ? $article['title'] : $article['title'] . ' | Clothing Store';
$page_description = rk_seo_excerpt($article['excerpt'] ?: $article['content_p1'], 155);
$page_canonical   = rk_article_url($article);
$page_image       = rk_frontend_image_url($article['image']);
$page_og_type     = 'article';
$page_schema = [
    [
        '@context'         => 'https://schema.org',
        '@type'            => 'BlogPosting',
        'headline'         => mb_substr($article['title'], 0, 110),
        'description'      => $page_description,
        'image'            => [rk_abs_url($page_image)],
        'datePublished'    => $article['date_iso'] ?: date('c', strtotime($article['created_at'] ?? 'now')),
        'dateModified'     => !empty($article['updated_at']) ? date('c', strtotime($article['updated_at'])) : ($article['date_iso'] ?: null),
        'author'           => ['@type' => 'Person', 'name' => $article['author'] ?: 'Clothing Store'],
        'publisher'        => ['@type' => 'Organization', 'name' => 'Clothing Store', 'logo' => ['@type' => 'ImageObject', 'url' => rk_abs_url(function_exists('get_site_settings') ? rk_site_logo_url(get_site_settings()['header_logo'] ?? '') : 'assets/images/logo/clothingstore-logo.webp')]],
        'mainEntityOfPage' => rk_abs_url($page_canonical),
    ],
    rk_schema_breadcrumbs([['Home', ''], ['The Journal', 'blog'], [$article['title'], $page_canonical]]),
];
$page_css   = ['assets/css/pages.css', 'assets/css/blog-details-redesign.css'];

include 'includes/header.php';
?>

<main class="site-main blog-details-page" id="blogDetailsPage">

    <!-- ==========================================================
         01. HEADER TITLE & META BLOCK
         ========================================================== -->
    <header class="blog-header">
        <p class="blog-header__back">
            <a href="blog">&larr; Back to The Journal</a>
        </p>
        <h1 class="blog-header__title"><?php echo htmlspecialchars($article['title']); ?></h1>
        
        <div class="blog-header__meta">
            <span class="blog-header__meta-category"><?php echo htmlspecialchars($article['category']); ?></span>
            <span class="blog-header__meta-dot">•</span>
            <span>ON <?php echo htmlspecialchars($article['date']); ?></span>
            <span class="blog-header__meta-dot">•</span>
            <span>POSTED BY <?php echo htmlspecialchars($article['author']); ?></span>
        </div>
    </header>

    <!-- ==========================================================
         02. EDITORIAL ARTICLE LAYOUT
         ========================================================== -->
    <section class="blog-layout">
        <div class="blog-grid">
            
            <!-- CENTER ARTICLE COLUMN -->
            <article class="blog-article-center">
                <div class="blog-article-card">
                    
                    <img src="<?php echo htmlspecialchars(rk_frontend_image_url($article['image'])); ?>" 
                         alt="<?php echo htmlspecialchars($article['title']); ?>" 
                         class="blog-featured-img">

                    <div class="blog-article-body">
                        <p><?php echo htmlspecialchars($article['content_p1']); ?></p>
                        <p><?php echo htmlspecialchars($article['content_p2']); ?></p>

                        <blockquote class="blog-pull-quote">
                            "<?php echo htmlspecialchars($article['quote']); ?>"
                        </blockquote>

                        <p><?php echo htmlspecialchars($article['content_p3']); ?></p>
                    </div>

                    <!-- Share Bar -->
                    <div class="blog-share-bar">
                        <span>SHARE THIS:</span>
                        <div class="blog-share-btns">
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $share_url; ?>" class="blog-share-btn" target="_blank" rel="noopener">FACEBOOK</a>
                            <a href="https://twitter.com/intent/tweet?url=<?php echo $share_url; ?>&amp;text=<?php echo $share_title; ?>" class="blog-share-btn" target="_blank" rel="noopener">TWITTER</a>
                            <a href="https://wa.me/?text=<?php echo $share_title; ?>%20<?php echo $share_url; ?>" class="blog-share-btn" target="_blank" rel="noopener">WHATSAPP</a>
                            <a href="https://pinterest.com/pin/create/button/?url=<?php echo $share_url; ?>&amp;media=<?php echo $share_image; ?>&amp;description=<?php echo $share_title; ?>" class="blog-share-btn" target="_blank" rel="noopener">PINTEREST</a>
                        </div>
                    </div>

                    <!-- Author Box -->
                    <div class="blog-author-box">
                        <img src="assets/images/products/combo-casual-set.jpg" alt="<?php echo htmlspecialchars($article['author']); ?>" class="blog-author-avatar">
                        <div>
                            <h4 class="blog-author-name"><?php echo htmlspecialchars(ucwords(strtolower($article['author']))); ?></h4>
                            <p class="blog-author-bio">
                                <?php echo htmlspecialchars($author_bio); ?>
                            </p>
                        </div>
                    </div>

                    <!-- Related Posts Grid -->
                    <div class="blog-related-section">
                        <h3 class="blog-related-title">Related Posts</h3>
                        
                        <div class="blog-related-grid">
<?php foreach ($related as $rel): ?>
                            <a href="<?php echo htmlspecialchars(rk_article_url($rel)); ?>" class="blog-related-card">
                                <img src="<?php echo htmlspecialchars(rk_frontend_image_url($rel['image'])); ?>" alt="<?php echo htmlspecialchars($rel['title']); ?>" class="blog-related-img">
                                <div class="blog-related-overlay">
                                    <span class="blog-related-card-title"><?php echo htmlspecialchars($rel['title']); ?></span>
                                </div>
                            </a>
<?php endforeach; ?>
                        </div>
                    </div>

                </div>
            </article>

            <!-- RIGHT SIDEBAR: RECENT POSTS & ARCHIVES -->
            <aside class="blog-sidebar blog-sidebar-right">
                
                <div class="blog-widget">
                    <h3 class="blog-widget__title">Recent Posts</h3>
                    
                    <div class="blog-recent-list">
<?php foreach ($recent as $rec): ?>
                        <div class="blog-recent-item">
                            <span class="blog-recent-category"><?php echo htmlspecialchars($rec['category']); ?></span>
                            <a href="<?php echo htmlspecialchars(rk_article_url($rec)); ?>" class="blog-recent-title"><?php echo htmlspecialchars($rec['title']); ?></a>
                        </div>
<?php endforeach; ?>
                    </div>
                </div>

                <div class="blog-widget">
                    <h3 class="blog-widget__title">Archive & Categories</h3>
                    
                    <ul class="blog-archive-list">
<?php foreach (rk_blog_categories() as $cat_slug => $cat): ?>
                        <li><a href="blog?cat=<?php echo htmlspecialchars($cat_slug); ?>" class="blog-archive-link"><span><?php echo htmlspecialchars(ucwords(strtolower($cat['label']))); ?></span> <span>(<?php echo (int) $cat['count']; ?>)</span></a></li>
<?php endforeach; ?>
                    </ul>
                </div>

            </aside>

        </div>
    </section>

</main>

<?php include 'includes/footer.php'; ?>
