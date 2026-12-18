<?php
/**
 * RK ADMIN — JOURNAL & BLOG POSTS MANAGEMENT
 *
 * Lists all journal articles with category badges, author attribution, publication status,
 * tags, and action buttons (Edit & Delete).
 * Supports AJAX & PRG deletion, live search, and category/status filtering.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

// --------------------------------------------------------------------------
// 1. PROCESS DELETE ACTIONS (AJAX & PRG FALLBACK)
// --------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $is_ajax    = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    $csrf_token = $_POST['csrf_token'] ?? '';
    $action     = $_POST['action'] ?? '';

    $response = ['success' => false, 'message' => ''];

    if (!verify_csrf_token($csrf_token)) {
        $response['message'] = 'Security validation failed or session expired. Please refresh.';
    } elseif ($action === 'delete') {
        $blog_id = (int)($_POST['blog_id'] ?? 0);

        if ($blog_id <= 0) {
            $response['message'] = 'Invalid article ID.';
        } else {
            // Find article
            $find_stmt = $pdo->prepare("SELECT `id`, `title`, `image` FROM `blogs` WHERE `id` = :id LIMIT 1");
            $find_stmt->execute([':id' => $blog_id]);
            $blog_to_delete = $find_stmt->fetch();

            if (!$blog_to_delete) {
                $response['message'] = 'Article not found or already deleted.';
            } else {
                // Remove physical cover image file if uploaded into uploads/blog/
                $img_path = $blog_to_delete['image'] ?? '';
                if (!empty($img_path) && strpos($img_path, 'uploads/blog/') !== false) {
                    $physical_file = dirname(__DIR__) . '/' . ltrim($img_path, '/');
                    if (file_exists($physical_file) && is_file($physical_file)) {
                        @unlink($physical_file);
                    }
                }

                // Delete article
                $del_stmt = $pdo->prepare("DELETE FROM `blogs` WHERE `id` = :id");
                $deleted = $del_stmt->execute([':id' => $blog_id]);

                if ($deleted) {
                    $response['success'] = true;
                    $response['message'] = 'Article "' . $blog_to_delete['title'] . '" was deleted successfully.';
                } else {
                    $response['message'] = 'Database error while deleting article.';
                }
            }
        }
    } else {
        $response['message'] = 'Unknown request action.';
    }

    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response);
        exit;
    }

    // Fallback Post-Redirect-Get pattern
    $_SESSION['flash_msg']  = $response['message'];
    $_SESSION['flash_type'] = $response['success'] ? 'success' : 'error';
    header('Location: blogs');
    exit;
}

// --------------------------------------------------------------------------
// 2. FETCH CATEGORIES FOR TOOLBAR FILTER
// --------------------------------------------------------------------------
$categories_stmt = $pdo->query("SELECT DISTINCT `category`, `cat_slug` FROM `blogs` WHERE `category` != '' ORDER BY `category` ASC");
$categories = $categories_stmt->fetchAll();

// --------------------------------------------------------------------------
// 3. FETCH ALL BLOG ARTICLES
// --------------------------------------------------------------------------
$blogs_stmt = $pdo->query("SELECT * FROM `blogs` ORDER BY `date_iso` DESC, `id` DESC");
$blogs = $blogs_stmt->fetchAll();

$admin_title     = 'Journal Articles';
$admin_subtitle  = 'Manage editorial stories, authenticity guides, craft archives, and publishing.';
$admin_page      = 'blogs';
$admin_extra_css = ['assets/css/admin-blogs.css'];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">Journal Articles</h2>
        <p class="admin-page-header__subtitle">Manage editorial stories, craft guides, saree care rituals, and publication status.</p>
    </div>
    <div class="admin-page-header__actions">
        <a href="blog-form" class="admin-btn admin-btn--primary" id="openAddBlogBtn">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Add Article</span>
        </a>
    </div>
</div>

<!-- Main Table Card -->
<div class="admin-table-card">

    <!-- Table Toolbar -->
    <div class="admin-table-toolbar">
        <div class="admin-table-toolbar__left">
            <span class="admin-count-badge" id="blogCountBadge"><?php echo count($blogs); ?> Articles</span>

            <!-- Filter by Category -->
            <div class="admin-toolbar-filter">
                <select id="blogCategoryFilter" class="admin-toolbar-select" aria-label="Filter by category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars(strtolower($cat['category'])); ?>">
                            <?php echo htmlspecialchars($cat['category']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Filter by Status -->
            <div class="admin-toolbar-filter">
                <select id="blogStatusFilter" class="admin-toolbar-select" aria-label="Filter by status">
                    <option value="">All Status</option>
                    <option value="published">Published</option>
                    <option value="draft">Draft</option>
                </select>
            </div>
        </div>

        <div class="admin-table-toolbar__right">
            <div class="admin-search-box">
                <i class="bi bi-search admin-search-box__icon" aria-hidden="true"></i>
                <input type="search"
                       id="blogSearchInput"
                       class="admin-search-box__input"
                       placeholder="Search by title, author, tag, summary..."
                       aria-label="Search articles">
            </div>
        </div>
    </div>

    <!-- Table Content Container -->
    <div id="blogTableContainer">
        <?php if (empty($blogs)): ?>
            <div class="admin-table-empty">
                <div class="admin-table-empty__icon">
                    <i class="bi bi-journal-richtext" aria-hidden="true"></i>
                </div>
                <h4 class="admin-table-empty__title">No Articles Found</h4>
                <p class="admin-table-empty__desc">Start publishing stories, handloom care guides, and weaving traditions for your journal.</p>
                <a href="blog-form" class="admin-btn admin-btn--primary">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Add First Article</span>
                </a>
            </div>
        <?php else: ?>
            <div class="admin-table-responsive">
                <table class="admin-table" id="blogsTable">
                    <thead>
                        <tr>
                            <th class="admin-col-id">#ID</th>
                            <th class="admin-col-thumb">Cover</th>
                            <th class="admin-col-details">Article Details</th>
                            <th class="admin-col-category">Category</th>
                            <th style="min-width: 130px;">Tags</th>
                            <th style="min-width: 100px;">Status</th>
                            <th class="admin-col-actions admin-text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="blogTableBody">
                        <?php foreach ($blogs as $article): ?>
                            <?php
                                $img_src = htmlspecialchars(rk_admin_image_url($article['image']));
                                $is_pub  = (int)($article['is_published'] ?? 1) === 1;
                                $tag_items = !empty($article['tags']) ? array_map('trim', explode(',', $article['tags'])) : [];
                            ?>
                            <tr id="blogRow_<?php echo (int)$article['id']; ?>"
                                data-category="<?php echo htmlspecialchars(strtolower($article['category'])); ?>"
                                data-status="<?php echo $is_pub ? 'published' : 'draft'; ?>">

                                <!-- Column 1: ID -->
                                <td class="admin-col-id">
                                    <span class="admin-cat-id-badge">#<?php echo (int)$article['id']; ?></span>
                                </td>

                                <!-- Column 2: Cover Thumbnail -->
                                <td class="admin-col-thumb">
                                    <div class="admin-blog-thumb-wrap">
                                        <img src="<?php echo $img_src; ?>"
                                             alt="<?php echo htmlspecialchars($article['title']); ?>"
                                             class="admin-blog-thumb"
                                             loading="lazy"
                                             onerror="this.src='../assets/images/logo/clothingstore-logo.webp';">
                                    </div>
                                </td>

                                <!-- Column 3: Title, Excerpt & Author Meta -->
                                <td class="admin-col-details">
                                    <div class="admin-blog-info">
                                        <div class="admin-blog-title-row">
                                            <a href="blog-form?id=<?php echo (int)$article['id']; ?>" class="admin-blog-title" title="Edit Article">
                                                <?php echo htmlspecialchars($article['title']); ?>
                                            </a>
                                        </div>

                                        <?php 
                                            $opening_summary = !empty($article['content_p1']) ? $article['content_p1'] : ($article['excerpt'] ?? '');
                                        ?>
                                        <?php if (!empty($opening_summary)): ?>
                                            <div class="admin-blog-excerpt-snippet" title="<?php echo htmlspecialchars($opening_summary); ?>">
                                                <?php echo htmlspecialchars($opening_summary); ?>
                                            </div>
                                        <?php endif; ?>

                                        <div class="admin-blog-meta-row">
                                            <span class="admin-blog-meta-author"><?php echo htmlspecialchars($article['author']); ?></span>
                                            <?php if (!empty($article['author_role'])): ?>
                                                <span class="admin-blog-meta-sep">•</span>
                                                <span><?php echo htmlspecialchars($article['author_role']); ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($article['date'])): ?>
                                                <span class="admin-blog-meta-sep">•</span>
                                                <span><?php echo htmlspecialchars($article['date']); ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($article['read_time'])): ?>
                                                <span class="admin-blog-meta-sep">•</span>
                                                <span class="admin-blog-readtime-pill"><?php echo htmlspecialchars($article['read_time']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>

                                <!-- Column 4: Category -->
                                <td class="admin-col-category">
                                    <span class="admin-blog-category-pill">
                                        <?php echo htmlspecialchars($article['category']); ?>
                                    </span>
                                </td>

                                <!-- Column 5: Tags -->
                                <td>
                                    <?php if (!empty($tag_items)): ?>
                                        <div class="admin-blog-tags-list">
                                            <?php foreach (array_slice($tag_items, 0, 3) as $t): ?>
                                                <span class="admin-blog-tag-pill"><?php echo htmlspecialchars($t); ?></span>
                                            <?php endforeach; ?>
                                            <?php if (count($tag_items) > 3): ?>
                                                <span class="admin-blog-tag-pill" title="<?php echo htmlspecialchars(implode(', ', array_slice($tag_items, 3))); ?>">
                                                    +<?php echo count($tag_items) - 3; ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: var(--admin-text-light); font-size: 11px;">—</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Column 6: Status -->
                                <td>
                                    <?php if ($is_pub): ?>
                                        <span class="admin-blog-status-badge admin-blog-status-badge--pub">
                                            <i class="bi bi-check2-circle" aria-hidden="true"></i> Published
                                        </span>
                                    <?php else: ?>
                                        <span class="admin-blog-status-badge admin-blog-status-badge--draft">
                                            <i class="bi bi-clock" aria-hidden="true"></i> Draft
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Column 7: Actions -->
                                <td class="admin-col-actions admin-text-right">
                                    <div class="admin-table-actions admin-actions-end">
                                        <a href="blog-form?id=<?php echo (int)$article['id']; ?>"
                                           class="admin-btn admin-btn--secondary admin-btn--sm"
                                           title="Edit Article">
                                            <i class="bi bi-pencil-square" aria-hidden="true"></i> <span>Edit</span>
                                        </a>
                                        <button type="button"
                                                class="admin-btn admin-btn--danger admin-btn--sm js-delete-blog"
                                                data-id="<?php echo (int)$article['id']; ?>"
                                                data-title="<?php echo htmlspecialchars($article['title'], ENT_QUOTES); ?>"
                                                title="Delete Article">
                                            <i class="bi bi-trash3" aria-hidden="true"></i> <span>Delete</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- Delete Confirmation Modal -->
<div class="admin-modal-backdrop" id="blogDeleteModal" aria-hidden="true" role="dialog">
    <div class="admin-modal-dialog" role="document">
        <div class="admin-modal-header">
            <h4 class="admin-modal-title">Confirm Deletion</h4>
            <button type="button" class="admin-modal-close" data-dismiss="modal" aria-label="Close">&times;</button>
        </div>
        <div class="admin-modal-body">
            <p>Are you sure you want to delete <strong id="modalArticleTitle">this article</strong>?</p>
            <p style="margin-top: 6px; font-size: 12px; color: var(--admin-text-muted);">
                This will permanently remove the article from your database and frontend journal listing.
            </p>
        </div>
        <div class="admin-modal-footer">
            <button type="button" class="admin-btn admin-btn--secondary" data-dismiss="modal">Cancel</button>
            <button type="button" class="admin-btn admin-btn--danger" id="confirmDeleteBlogBtn">
                <i class="bi bi-trash3" aria-hidden="true"></i>
                <span>Delete Article</span>
            </button>
        </div>
    </div>
</div>

<!-- Hidden CSRF token for AJAX requests -->
<input type="hidden" id="globalBlogCsrfToken" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">

<!-- Non-AJAX Flash Message Data Element (Auto picked up by admin.js) -->
<?php if (!empty($_SESSION['flash_msg'])): ?>
    <div id="adminFlashMessage"
         data-message="<?php echo htmlspecialchars($_SESSION['flash_msg']); ?>"
         data-type="<?php echo htmlspecialchars($_SESSION['flash_type'] ?? 'success'); ?>"
         hidden></div>
    <?php unset($_SESSION['flash_msg'], $_SESSION['flash_type']); ?>
<?php endif; ?>

<script src="assets/js/admin-blogs.js?v=<?php echo rk_asset_v('assets/js/admin-blogs.js'); ?>"></script>

<?php
require_once __DIR__ . '/includes/footer.php';
