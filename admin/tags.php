<?php
/**
 * RK ADMIN — PRODUCT TAGS MANAGEMENT
 * 
 * Manage catalog tags and storefront collection labels.
 * Supports AJAX Add, Edit, and Delete in a unified popup modal
 * with instant client search and zero form resubmission on refresh.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

// --------------------------------------------------------------------------
// HELPER FUNCTION: RENDER TAGS TABLE HTML
// --------------------------------------------------------------------------
function render_tags_table_content($tags) {
    ob_start();
    if (empty($tags)): ?>
        <div class="admin-table-empty">
            <div class="admin-table-empty__icon">
                <i class="bi bi-tag" aria-hidden="true"></i>
            </div>
            <h4 class="admin-table-empty__title">No Tags Found</h4>
            <p class="admin-table-empty__desc">Create your first product tag to label and group your products across collections.</p>
            <button type="button" class="admin-btn admin-btn--primary" id="emptyAddTagBtn">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                <span>Add First Tag</span>
            </button>
        </div>
    <?php else: ?>
        <div class="admin-table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th class="admin-col-id">#ID</th>
                        <th>Tag Name</th>
                        <th>Slug</th>
                        <th class="admin-text-center">Tagged Products</th>
                        <th class="admin-col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody id="tagTableBody">
                    <?php foreach ($tags as $tag): ?>
                        <?php
                            $product_count = (int)($tag['product_count'] ?? 0);
                        ?>
                        <tr id="tagRow_<?php echo (int)$tag['id']; ?>">
                            <td class="admin-col-id">
                                <span class="admin-cat-id-badge">#<?php echo (int)$tag['id']; ?></span>
                            </td>
                            <td>
                                <div class="admin-tag-cell">
                                    <span class="admin-tag-cell__icon">
                                        <i class="bi bi-tag-fill" aria-hidden="true"></i>
                                    </span>
                                    <span class="admin-tag-cell__name"><?php echo htmlspecialchars($tag['name']); ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="admin-slug-badge"><?php echo htmlspecialchars($tag['slug']); ?></span>
                            </td>
                            <td class="admin-text-center">
                                <?php if ($product_count > 0): ?>
                                    <span class="admin-count-pill admin-count-pill--active" title="<?php echo $product_count; ?> products assigned this tag">
                                        <i class="bi bi-box-seam" aria-hidden="true"></i>
                                        <span><?php echo $product_count; ?> <?php echo $product_count === 1 ? 'Product' : 'Products'; ?></span>
                                    </span>
                                <?php else: ?>
                                    <span class="admin-count-pill admin-count-pill--zero" title="No products assigned yet">
                                        <span>0 Products</span>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="admin-col-actions admin-text-right">
                                <div class="admin-table-actions admin-actions-end">
                                    <button type="button" 
                                            class="admin-btn admin-btn--secondary admin-btn--sm js-edit-tag"
                                            data-id="<?php echo (int)$tag['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($tag['name'], ENT_QUOTES); ?>"
                                            data-slug="<?php echo htmlspecialchars($tag['slug'], ENT_QUOTES); ?>"
                                            title="Edit Tag">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i> <span>Edit</span>
                                    </button>
                                    <button type="button" 
                                            class="admin-btn admin-btn--danger admin-btn--sm js-delete-tag"
                                            data-id="<?php echo (int)$tag['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($tag['name'], ENT_QUOTES); ?>"
                                            title="Delete Tag">
                                        <i class="bi bi-trash3" aria-hidden="true"></i> <span>Delete</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif;
    return ob_get_clean();
}

// --------------------------------------------------------------------------
// HELPER QUERY: FETCH TAGS WITH PRODUCT COUNTS
// --------------------------------------------------------------------------
function fetch_all_tags_with_counts($pdo) {
    $sql = "
        SELECT t.*, COUNT(pt.product_id) AS product_count 
        FROM `tags` t
        LEFT JOIN `product_tags` pt ON t.id = pt.tag_id
        GROUP BY t.id
        ORDER BY t.id ASC
    ";
    return $pdo->query($sql)->fetchAll();
}

// --------------------------------------------------------------------------
// AJAX TABLE FETCH ENDPOINT
// --------------------------------------------------------------------------
if (isset($_GET['fetch_table']) && $_GET['fetch_table'] === '1') {
    header('Content-Type: application/json; charset=utf-8');
    $tags = fetch_all_tags_with_counts($pdo);
    echo json_encode([
        'success' => true,
        'html'    => render_tags_table_content($tags),
        'count'   => count($tags)
    ]);
    exit;
}

// --------------------------------------------------------------------------
// PROCESS FORM SUBMISSIONS (AJAX & PRG FALLBACK)
// --------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_ajax    = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    $csrf_token = $_POST['csrf_token'] ?? '';
    $action     = $_POST['action'] ?? '';

    $response = ['success' => false, 'message' => ''];

    if (!verify_csrf_token($csrf_token)) {
        $response['message'] = 'Security validation failed or session expired. Please refresh the page.';
    } elseif ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');

        if ($name === '') {
            $response['message'] = 'Please enter a tag name.';
        } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $response['message'] = 'Tag name must be between 2 and 100 characters.';
        } else {
            // Check for duplicate name
            $chk = $pdo->prepare("SELECT `id` FROM `tags` WHERE LOWER(`name`) = LOWER(:name) LIMIT 1");
            $chk->execute([':name' => $name]);
            if ($chk->fetch()) {
                $response['message'] = 'A tag with this name already exists.';
            } else {
                $unique_slug = $slug !== '' ? rk_generate_unique_tag_slug($pdo, $slug) : rk_generate_unique_tag_slug($pdo, $name);
                $ins = $pdo->prepare("INSERT INTO `tags` (`name`, `slug`) VALUES (:name, :slug)");
                $inserted = $ins->execute([
                    ':name' => $name,
                    ':slug' => $unique_slug
                ]);

                if ($inserted) {
                    $response['success'] = true;
                    $response['message'] = 'Tag "' . $name . '" created successfully!';
                } else {
                    $response['message'] = 'Database error while saving tag.';
                }
            }
        }
    } elseif ($action === 'edit') {
        $id   = (int)($_POST['tag_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');

        if ($id <= 0) {
            $response['message'] = 'Invalid tag ID.';
        } elseif ($name === '') {
            $response['message'] = 'Tag name cannot be empty.';
        } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $response['message'] = 'Tag name must be between 2 and 100 characters.';
        } else {
            // Check if name already used by another tag
            $chk = $pdo->prepare("SELECT `id` FROM `tags` WHERE LOWER(`name`) = LOWER(:name) AND `id` != :id LIMIT 1");
            $chk->execute([':name' => $name, ':id' => $id]);
            if ($chk->fetch()) {
                $response['message'] = 'Another tag with this name already exists.';
            } else {
                $unique_slug = $slug !== '' ? rk_generate_unique_tag_slug($pdo, $slug, $id) : rk_generate_unique_tag_slug($pdo, $name, $id);
                $upd = $pdo->prepare("UPDATE `tags` SET `name` = :name, `slug` = :slug WHERE `id` = :id");
                $updated = $upd->execute([
                    ':name' => $name,
                    ':slug' => $unique_slug,
                    ':id'   => $id
                ]);

                if ($updated) {
                    $response['success'] = true;
                    $response['message'] = 'Tag "' . $name . '" updated successfully!';
                } else {
                    $response['message'] = 'Database error while updating tag.';
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['tag_id'] ?? 0);

        if ($id <= 0) {
            $response['message'] = 'Invalid tag ID.';
        } else {
            $chk = $pdo->prepare("SELECT `name` FROM `tags` WHERE `id` = :id LIMIT 1");
            $chk->execute([':id' => $id]);
            $existing = $chk->fetch();

            if (!$existing) {
                $response['message'] = 'Tag not found or already deleted.';
            } else {
                $del = $pdo->prepare("DELETE FROM `tags` WHERE `id` = :id");
                $deleted = $del->execute([':id' => $id]);

                if ($deleted) {
                    $response['success'] = true;
                    $response['message'] = 'Tag "' . $existing['name'] . '" deleted successfully.';
                } else {
                    $response['message'] = 'Database error while deleting tag.';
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

    // Fallback for non-AJAX POST
    $_SESSION['flash_msg']  = $response['message'];
    $_SESSION['flash_type'] = $response['success'] ? 'success' : 'error';
    header('Location: tags');
    exit;
}

// --------------------------------------------------------------------------
// FETCH TAGS FOR INITIAL PAGE VIEW
// --------------------------------------------------------------------------
$tags = fetch_all_tags_with_counts($pdo);

$admin_title    = 'Product Tags';
$admin_subtitle = 'Create and manage storefront tags for product badging and curated collection filtering.';
$admin_page     = 'tags';

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">Product Tags</h2>
        <p class="admin-page-header__subtitle">Manage promotional tags, curated filters, and product collection labels.</p>
    </div>
    <div class="admin-page-header__actions">
        <button type="button" class="admin-btn admin-btn--primary" id="openAddTagBtn">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Add Tag</span>
        </button>
    </div>
</div>

<!-- Main Table Card -->
<div class="admin-table-card">
    <div class="admin-table-toolbar">
        <div class="admin-table-toolbar__left">
            <span class="admin-count-badge" id="tagCountBadge">
                <span id="tagCountValue"><?php echo count($tags); ?> Tags</span>
            </span>
        </div>
        <div class="admin-table-toolbar__right">
            <div class="admin-search-box">
                <i class="bi bi-search admin-search-box__icon" aria-hidden="true"></i>
                <input type="search" 
                       id="tagSearchInput" 
                       class="admin-search-box__input" 
                       placeholder="Filter tags..." 
                       aria-label="Filter tags">
            </div>
        </div>
    </div>

    <div id="tagTableContainer">
        <?php echo render_tags_table_content($tags); ?>
    </div>
</div>

<!-- Unified Popup Modal Form for Add & Edit & Delete -->
<div class="admin-modal-overlay" id="tagModalOverlay" role="dialog" aria-modal="true" aria-labelledby="tagModalTitle">
    <div class="admin-modal admin-modal--sm">
        
        <div class="admin-modal__header">
            <div class="admin-modal__title-group">
                <h3 class="admin-modal__title" id="tagModalTitle">Add New Tag</h3>
                <p class="admin-modal__subtitle" id="tagModalSubtitle">Create a tag to link with clothing products for filtering and badges.</p>
            </div>
            <button type="button" class="admin-modal__close" data-close-tag-modal aria-label="Close modal">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>

        <div class="admin-modal__body">
            <form id="tagForm" method="POST" action="tags" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
                <input type="hidden" name="action" id="tagAction" value="add">
                <input type="hidden" name="tag_id" id="tagId" value="">

                <!-- Field 1: Tag Name -->
                <div class="admin-form-group">
                    <label class="admin-form-label" for="tagName">
                        Tag Name <span class="req">*</span>
                    </label>
                    <input type="text" 
                           id="tagName" 
                           name="name" 
                           class="admin-form-input" 
                           placeholder="e.g. Best Sellers" 
                           required 
                           maxlength="100" 
                           autocomplete="off">
                    <p class="admin-form-hint">E.g. Best Sellers, New Arrivals, Summer Edit.</p>
                </div>

                <!-- Field 2: Tag Slug (Optional) -->
                <div class="admin-form-group">
                    <label class="admin-form-label" for="tagSlug">
                        URL Slug <small class="admin-form-optional">(Optional)</small>
                    </label>
                    <input type="text" 
                           id="tagSlug" 
                           name="slug" 
                           class="admin-form-input" 
                           placeholder="e.g. best-sellers" 
                           maxlength="120" 
                           autocomplete="off">
                    <p class="admin-form-hint">Leave blank to auto-generate a unique URL-friendly slug.</p>
                </div>
            </form>
        </div>

        <div class="admin-modal__footer">
            <div class="admin-modal__footer-left">
                <button type="button" 
                        class="admin-btn admin-btn--danger admin-btn--sm admin-is-hidden" 
                        id="tagModalDeleteBtn" 
                        title="Delete this tag">
                    <i class="bi bi-trash3" aria-hidden="true"></i> Delete Tag
                </button>
            </div>
            <div class="admin-modal__footer-right">
                <button type="button" class="admin-btn admin-btn--secondary" data-close-tag-modal>
                    Cancel
                </button>
                <button type="submit" form="tagForm" class="admin-btn admin-btn--primary" id="tagModalSubmitBtn">
                    <i class="bi bi-check2" aria-hidden="true"></i>
                    <span class="btn-text">Save Tag</span>
                </button>
            </div>
        </div>

    </div>
</div>

<!-- Non-AJAX Flash Message Data Element -->
<?php if (!empty($_SESSION['flash_msg'])): ?>
    <div id="adminFlashMessage" 
         data-message="<?php echo htmlspecialchars($_SESSION['flash_msg']); ?>" 
         data-type="<?php echo htmlspecialchars($_SESSION['flash_type'] ?? 'success'); ?>" 
         hidden></div>
    <?php unset($_SESSION['flash_msg'], $_SESSION['flash_type']); ?>
<?php endif; ?>

<?php
require_once __DIR__ . '/includes/footer.php';
