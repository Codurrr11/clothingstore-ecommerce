<?php
/**
 * CLOTHING STORE — JOURNAL DATA
 * Single source of truth for blog.php and blog-details.php.
 * Sorted newest-first at read time, so the lead story on the listing page and
 * the "Recent" rail on the detail page never drift apart.
 */

/**
 * Dynamic journal articles collection.
 * Master data is managed via Admin > Journal / Blog and stored in the MySQL `blogs` table.
 */
$rk_blog_articles = [];

/* Shared with the catalogue — whichever file loads first defines it. */
if (!function_exists('rk_slugify')) {
    function rk_slugify($text)
    {
        $text = preg_replace('/[^A-Za-z0-9]+/', '-', (string) $text);
        return strtolower(trim($text, '-'));
    }
}

/**
 * URL slug for an article, taken from its headline or slug field.
 */
function rk_article_slug(array $article)
{
    if (!empty($article['slug'])) {
        return $article['slug'];
    }
    return rk_slugify($article['title']);
}

/**
 * The public URL for an article, e.g. /journal-the-sacred-art-of-kadwa-weaving.
 *
 * The "journal-" prefix keeps articles in their own namespace without adding a
 * path segment: a nested /journal/<slug> would change the directory the browser
 * resolves this site's relative asset paths against and break them. The prefix
 * also guarantees an article can never be shadowed by a product slug.
 *
 * Accepts an article row or a bare id.
 */
function rk_article_url($article)
{
    if (!is_array($article)) {
        $article = rk_blog_article($article);
    }
    return $article ? 'journal-' . rk_article_slug($article) : 'blog';
}

function rk_blog_article_by_slug($slug)
{
    $clean_slug = rk_slugify(preg_replace('/^journal-/', '', (string) $slug));
    foreach (rk_blog_articles() as $article) {
        if ((!empty($article['slug']) && $article['slug'] === $clean_slug) || rk_article_slug($article) === $clean_slug) {
            return $article;
        }
    }

    // Direct database query fallback for unpublished/recent
    try {
        if (function_exists('get_db_connection')) {
            $pdo = get_db_connection();
        } else {
            $db_file = dirname(__DIR__) . '/admin/includes/db.php';
            if (file_exists($db_file)) {
                require_once $db_file;
                $pdo = get_db_connection();
            } else {
                $pdo = null;
            }
        }
        if ($pdo) {
            $stmt = $pdo->prepare("SELECT * FROM `blogs` WHERE `slug` = :slug LIMIT 1");
            $stmt->execute([':slug' => $clean_slug]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $tags_arr = [];
                if (!empty($row['tags'])) {
                    $tags_arr = array_map('trim', explode(',', $row['tags']));
                }
                $row['tags'] = $tags_arr;
                $row['id']   = (int)$row['id'];
                return $row;
            }
        }
    } catch (Throwable $e) {}

    return null;
}

/**
 * All articles, newest first. Queries the blogs database table,
 * falling back to static array if unavailable.
 */
function rk_blog_articles()
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    try {
        if (function_exists('get_db_connection')) {
            $pdo = get_db_connection();
        } else {
            $db_file = dirname(__DIR__) . '/admin/includes/db.php';
            if (file_exists($db_file)) {
                require_once $db_file;
                $pdo = get_db_connection();
            } else {
                $pdo = null;
            }
        }

        if ($pdo) {
            $stmt = $pdo->query("SELECT * FROM `blogs` WHERE `is_published` = 1 ORDER BY `date_iso` DESC, `id` DESC");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                $list = [];
                foreach ($rows as $row) {
                    $tags_arr = [];
                    if (!empty($row['tags'])) {
                        $tags_arr = array_map('trim', explode(',', $row['tags']));
                    }
                    $row['tags'] = $tags_arr;
                    $row['id']   = (int)$row['id'];
                    $list[$row['id']] = $row;
                }
                $cached = $list;
                return $cached;
            }
        }
    } catch (Throwable $e) {
        // Fallback to static array
    }

    global $rk_blog_articles;
    $list = $rk_blog_articles;
    uasort($list, function ($a, $b) {
        return strcmp($b['date_iso'], $a['date_iso']);
    });
    $cached = $list;
    return $cached;
}

/**
 * One article by id, falling back to the most recent when the id is unknown.
 */
function rk_blog_article($id)
{
    $list = rk_blog_articles();
    if (isset($list[$id])) {
        return $list[$id];
    }

    // Direct database query fallback
    try {
        if (function_exists('get_db_connection')) {
            $pdo = get_db_connection();
        } else {
            $db_file = dirname(__DIR__) . '/admin/includes/db.php';
            if (file_exists($db_file)) {
                require_once $db_file;
                $pdo = get_db_connection();
            } else {
                $pdo = null;
            }
        }
        if ($pdo) {
            $stmt = $pdo->prepare("SELECT * FROM `blogs` WHERE `id` = :id LIMIT 1");
            $stmt->execute([':id' => (int)$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $tags_arr = [];
                if (!empty($row['tags'])) {
                    $tags_arr = array_map('trim', explode(',', $row['tags']));
                }
                $row['tags'] = $tags_arr;
                $row['id']   = (int)$row['id'];
                return $row;
            }
        }
    } catch (Throwable $e) {}

    return reset($list) ?: null;
}

/**
 * Category filter list with live counts: [slug => ['label' => ..., 'count' => n]].
 */
function rk_blog_categories()
{
    $cats = [];
    foreach (rk_blog_articles() as $a) {
        if (!isset($cats[$a['cat_slug']])) {
            $cats[$a['cat_slug']] = ['label' => $a['category'], 'count' => 0];
        }
        $cats[$a['cat_slug']]['count']++;
    }
    return $cats;
}

/**
 * Up to $limit other articles, preferring the same category.
 */
function rk_blog_related($id, $limit = 3)
{
    $current = rk_blog_article($id);
    $same = [];
    $rest = [];
    foreach (rk_blog_articles() as $a) {
        if ($a['id'] === $current['id']) {
            continue;
        }
        if ($a['cat_slug'] === $current['cat_slug']) {
            $same[] = $a;
        } else {
            $rest[] = $a;
        }
    }
    return array_slice(array_merge($same, $rest), 0, $limit);
}

