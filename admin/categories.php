<?php
/**
 * RK ADMIN — CATEGORY MANAGEMENT
 * 
 * Manage catalog categories, thumbnails, and classifications.
 * Supports AJAX Add, Edit, and Delete in a unified popup modal
 * with instant client preview and zero form resubmission on refresh.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();
require_once __DIR__ . '/includes/category-helpers.php';

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

// --------------------------------------------------------------------------
// HELPER FUNCTION: RENDER CATEGORIES TABLE HTML
// --------------------------------------------------------------------------
function render_categories_table_content($categories) {
    ob_start();
    if (empty($categories)): ?>
        <div class="admin-table-empty">
            <div class="admin-table-empty__icon">
                <i class="bi bi-tags" aria-hidden="true"></i>
            </div>
            <h4 class="admin-table-empty__title">No Categories Found</h4>
            <p class="admin-table-empty__desc">Create your first catalog category with a thumbnail image and collection title.</p>
            <button type="button" class="admin-btn admin-btn--primary" id="emptyAddCategoryBtn">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                <span>Add First Category</span>
            </button>
        </div>
    <?php else: ?>
        <div class="admin-table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th class="admin-col-id">#ID</th>
                        <th class="admin-col-thumb">Thumbnail</th>
                        <th>Category Name</th>
                        <th>Type</th>
                        <th class="admin-text-center">Products</th>
                        <th class="admin-col-featured">Featured (Max 5)</th>
                        <th class="admin-col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody id="categoryTableBody">
                    <?php foreach ($categories as $cat): ?>
                        <?php
                            $img_src = htmlspecialchars(rk_admin_image_url($cat['image']));
                            $is_featured = (int)($cat['is_featured'] ?? 0);
                        ?>
                        <tr id="catRow_<?php echo (int)$cat['id']; ?>" class="<?php echo !empty($cat['depth']) ? 'admin-cat-row--child' : ''; ?>">
                            <td class="admin-col-id">
                                <span class="admin-cat-id-badge">#<?php echo (int)$cat['id']; ?></span>
                            </td>
                            <td class="admin-col-thumb">
                                <img src="<?php echo $img_src; ?>" 
                                     alt="<?php echo htmlspecialchars($cat['name']); ?>" 
                                     class="admin-cat-thumb"
                                     loading="lazy">
                            </td>
                            <td>
                                <span class="admin-cat-name<?php echo !empty($cat['depth']) ? ' admin-cat-name--child' : ''; ?>">
                                    <?php if (!empty($cat['depth'])): ?><i class="bi bi-arrow-return-right" aria-hidden="true"></i><?php endif; ?>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </span>
                                <?php if (!empty($cat['slug'])): ?><span class="admin-cat-slug">/<?php echo htmlspecialchars($cat['slug']); ?></span><?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($cat['depth'])): ?>
                                    <span class="admin-cat-type admin-cat-type--sub">Subcategory of <?php echo htmlspecialchars($cat['parent_name']); ?></span>
                                <?php else: ?>
                                    <span class="admin-cat-type">Category<?php echo (int)($cat['child_count'] ?? 0) > 0 ? ' &middot; ' . (int)$cat['child_count'] . ' sub' : ''; ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="admin-text-center"><?php echo (int)($cat['product_count'] ?? 0); ?></td>
                            <td class="admin-col-featured">
                                <?php if ($is_featured === 1): ?>
                                    <button type="button" 
                                            class="admin-badge-toggle admin-badge-toggle--active js-toggle-featured" 
                                            data-id="<?php echo (int)$cat['id']; ?>" 
                                            data-featured="1"
                                            title="Currently featured on homepage — click to unfeature">
                                        <i class="bi bi-star-fill" aria-hidden="true"></i>
                                        <span>Featured</span>
                                    </button>
                                <?php else: ?>
                                    <button type="button" 
                                            class="admin-badge-toggle admin-badge-toggle--inactive js-toggle-featured" 
                                            data-id="<?php echo (int)$cat['id']; ?>" 
                                            data-featured="0"
                                            title="Not featured — click to feature on homepage (max 5)">
                                        <i class="bi bi-star" aria-hidden="true"></i>
                                        <span>Not Featured</span>
                                    </button>
                                <?php endif; ?>
                            </td>
                            <td class="admin-col-actions admin-text-right">
                                <div class="admin-table-actions admin-actions-end">
                                    <button type="button" 
                                            class="admin-btn admin-btn--secondary admin-btn--sm js-edit-category"
                                            data-id="<?php echo (int)$cat['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($cat['name'], ENT_QUOTES); ?>"
                                            data-image="<?php echo $img_src; ?>"
                                            data-featured="<?php echo $is_featured; ?>"
                                            data-parent="<?php echo (int)($cat['parent_id'] ?? 0); ?>"
                                            data-children="<?php echo (int)($cat['child_count'] ?? 0); ?>"
                                            data-description="<?php echo htmlspecialchars((string)($cat['description'] ?? ''), ENT_QUOTES); ?>"
                                            title="Edit Category">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i> <span>Edit</span>
                                    </button>
                                    <button type="button" 
                                            class="admin-btn admin-btn--danger admin-btn--sm js-delete-category"
                                            data-id="<?php echo (int)$cat['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($cat['name'], ENT_QUOTES); ?>"
                                            title="Delete Category">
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
// AJAX TABLE FETCH ENDPOINT
// --------------------------------------------------------------------------
if (isset($_GET['fetch_table']) && $_GET['fetch_table'] === '1') {
    header('Content-Type: application/json; charset=utf-8');
    $categories = rk_categories_tree($pdo);
    $feat_count = (int)$pdo->query("SELECT COUNT(*) FROM `categories` WHERE `is_featured` = 1")->fetchColumn();
    echo json_encode([
        'success'        => true,
        'html'           => render_categories_table_content($categories),
        'count'          => count($categories),
        'featured_count' => $feat_count,
        'parents'        => rk_category_parent_options($pdo)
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
    } elseif ($action === 'toggle_featured') {
        $id = (int)($_POST['category_id'] ?? 0);
        $current_feat = (int)($_POST['current_featured'] ?? 0);
        $new_feat = ($current_feat === 1) ? 0 : 1;

        if ($id <= 0) {
            $response['message'] = 'Invalid category ID.';
        } else {
            if ($new_feat === 1) {
                $chk_cnt = $pdo->prepare("SELECT COUNT(*) FROM `categories` WHERE `is_featured` = 1 AND `id` != :id");
                $chk_cnt->execute([':id' => $id]);
                $feat_count = (int)$chk_cnt->fetchColumn();

                if ($feat_count >= 5) {
                    $response['success'] = false;
                    $response['message'] = 'Only 5 categories can be featured on the homepage. Please unfeature an existing category first.';
                    $response['limit_reached'] = true;
                    if ($is_ajax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode($response);
                        exit;
                    }
                }
            }

            if (empty($response['limit_reached'])) {
                $upd_stmt = $pdo->prepare("UPDATE `categories` SET `is_featured` = :feat WHERE `id` = :id");
                $upd_stmt->execute([':feat' => $new_feat, ':id' => $id]);

                $total_feat = (int)$pdo->query("SELECT COUNT(*) FROM `categories` WHERE `is_featured` = 1")->fetchColumn();

                $response['success']        = true;
                $response['is_featured']    = $new_feat;
                $response['featured_count'] = $total_feat;
                $response['message']        = ($new_feat === 1) ? 'Category marked as featured on homepage.' : 'Category removed from homepage featured list.';
            }
        }
    } elseif ($action === 'add') {
        $name        = trim($_POST['name'] ?? '');
        [$parent_id, $parent_err] = rk_category_check_parent($pdo, $_POST['parent_id'] ?? 0);
        $is_featured = (!empty($_POST['is_featured']) && (string)$_POST['is_featured'] === '1') ? 1 : 0;
        $description = trim($_POST['description'] ?? '');

        if ($is_featured === 1) {
            $feat_count = (int)$pdo->query("SELECT COUNT(*) FROM `categories` WHERE `is_featured` = 1")->fetchColumn();
            if ($feat_count >= 5) {
                $response['message'] = 'Only 5 categories can be featured on the homepage. Please unfeature an existing category first.';
                $response['limit_reached'] = true;
                if ($is_ajax) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode($response);
                    exit;
                }
            }
        }

        if (empty($response['limit_reached'])) {
            if ($name === '') {
                $response['message'] = 'Please provide a category name.';
            } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
                $response['message'] = 'Category name must be between 2 and 150 characters.';
            } elseif ($parent_err !== '') {
                $response['message'] = $parent_err;
            } elseif (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                $response['message'] = 'A category image is required.';
            } else {
                $rel_path = rk_store_upload($_FILES['image'], [
                    'dir'  => dirname(__DIR__) . '/uploads/categories/',
                    'rel'  => 'uploads/categories/',
                    'name' => 'cat_' . bin2hex(random_bytes(8)) . '_' . time(),
                ], $upload_error);

                if ($rel_path === false) {
                    $response['message'] = $upload_error;
                } else {
                    $target_path = dirname(__DIR__) . '/' . $rel_path;
                    $insert_stmt = $pdo->prepare("INSERT INTO `categories` (`parent_id`, `name`, `slug`, `image`, `is_featured`, `description`) VALUES (:parent_id, :name, :slug, :image, :is_featured, :description)");
                    $inserted = $insert_stmt->execute([
                        ':parent_id'   => $parent_id,
                        ':slug'        => rk_category_unique_slug($pdo, $name),
                        ':name'        => $name,
                        ':image'       => $rel_path,
                        ':is_featured' => $is_featured,
                        ':description' => $description
                    ]);

                    if ($inserted) {
                        $response['success'] = true;
                        $response['message'] = ($parent_id ? 'Subcategory "' : 'Category "') . $name . '" created successfully!';
                    } else {
                        @unlink($target_path);
                        $response['message'] = 'Database error while saving category.';
                    }
                }
            }
        }
    } elseif ($action === 'edit') {
        $id          = (int)($_POST['category_id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        [$parent_id, $parent_err] = rk_category_check_parent($pdo, $_POST['parent_id'] ?? 0, $id);
        $is_featured = (!empty($_POST['is_featured']) && (string)$_POST['is_featured'] === '1') ? 1 : 0;
        $description = trim($_POST['description'] ?? '');

        if ($id <= 0) {
            $response['message'] = 'Invalid category ID.';
        } elseif ($name === '') {
            $response['message'] = 'Category name cannot be empty.';
        } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $response['message'] = 'Category name must be between 2 and 150 characters.';
        } elseif ($parent_err !== '') {
            $response['message'] = $parent_err;
        } else {
            if ($is_featured === 1) {
                $cnt_stmt = $pdo->prepare("SELECT COUNT(*) FROM `categories` WHERE `is_featured` = 1 AND `id` != :id");
                $cnt_stmt->execute([':id' => $id]);
                $feat_count = (int)$cnt_stmt->fetchColumn();

                if ($feat_count >= 5) {
                    $response['message'] = 'Only 5 categories can be featured on the homepage. Please unfeature an existing category first.';
                    $response['limit_reached'] = true;
                    if ($is_ajax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode($response);
                        exit;
                    }
                }
            }

            if (empty($response['limit_reached'])) {
                $chk_stmt = $pdo->prepare("SELECT * FROM `categories` WHERE `id` = :id LIMIT 1");
                $chk_stmt->execute([':id' => $id]);
                $existing_cat = $chk_stmt->fetch();

                if (!$existing_cat) {
                    $response['message'] = 'Category not found.';
                } else {
                    $image_path = $existing_cat['image'];
                    $has_new_image = (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK);

                    $image_valid = true;
                    if ($has_new_image) {
                        $stored = rk_store_upload($_FILES['image'], [
                            'dir'      => dirname(__DIR__) . '/uploads/categories/',
                            'rel'      => 'uploads/categories/',
                            'name'     => 'cat_' . bin2hex(random_bytes(8)) . '_' . time(),
                            'msg_save' => 'Failed to upload replacement image.',
                        ], $upload_error);

                        if ($stored === false) {
                            $response['message'] = $upload_error;
                            $image_valid = false;
                        } else {
                            // Delete old image file if it exists
                            if (!empty($existing_cat['image'])) {
                                $old_file = dirname(__DIR__) . '/' . ltrim($existing_cat['image'], '/');
                                if (file_exists($old_file) && is_file($old_file)) {
                                    @unlink($old_file);
                                }
                            }
                            $image_path = $stored;
                        }
                    }

                    if ($image_valid) {
                        // The slug is the page address, so it is kept when the name changes
                        $slug = !empty($existing_cat['slug']) ? $existing_cat['slug'] : rk_category_unique_slug($pdo, $name, $id);
                        $update_stmt = $pdo->prepare("UPDATE `categories` SET `parent_id` = :parent_id, `name` = :name, `slug` = :slug, `image` = :image, `is_featured` = :is_featured, `description` = :description WHERE `id` = :id");
                        $updated = $update_stmt->execute([
                            ':parent_id'   => $parent_id,
                            ':slug'        => $slug,
                            ':name'        => $name,
                            ':image'       => $image_path,
                            ':is_featured' => $is_featured,
                            ':description' => $description,
                            ':id'          => $id
                        ]);

                        if ($updated) {
                            $response['success'] = true;
                            $response['message'] = 'Category "' . $name . '" updated successfully!';
                        } else {
                            $response['message'] = 'Database error while updating category.';
                        }
                    }
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['category_id'] ?? 0);

        if ($id <= 0) {
            $response['message'] = 'Invalid category ID.';
        } else {
            $chk_stmt = $pdo->prepare("SELECT * FROM `categories` WHERE `id` = :id LIMIT 1");
            $chk_stmt->execute([':id' => $id]);
            $existing_cat = $chk_stmt->fetch();

            $kids = $pdo->prepare("SELECT COUNT(*) FROM `categories` WHERE `parent_id` = :id");
            $kids->execute([':id' => $id]);
            $kid_count = (int)$kids->fetchColumn();

            if (!$existing_cat) {
                $response['message'] = 'Category not found or already deleted.';
            } elseif ($kid_count > 0) {
                $response['message'] = '"' . $existing_cat['name'] . '" still has ' . $kid_count . ' subcategor' . ($kid_count === 1 ? 'y' : 'ies')
                    . '. Move them to another category or delete them first.';
            } else {
                // Delete physical image file
                if (!empty($existing_cat['image'])) {
                    $file_path = dirname(__DIR__) . '/' . ltrim($existing_cat['image'], '/');
                    if (file_exists($file_path) && is_file($file_path)) {
                        @unlink($file_path);
                    }
                }

                $del_stmt = $pdo->prepare("DELETE FROM `categories` WHERE `id` = :id");
                $deleted = $del_stmt->execute([':id' => $id]);

                if ($deleted) {
                    $response['success'] = true;
                    $response['message'] = 'Category "' . $existing_cat['name'] . '" deleted successfully.';
                } else {
                    $response['message'] = 'Database error while deleting category.';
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

    // Fallback for non-AJAX POST: Post-Redirect-Get pattern (Prevents form resubmission on refresh)
    $_SESSION['flash_msg']  = $response['message'];
    $_SESSION['flash_type'] = $response['success'] ? 'success' : 'error';
    header('Location: categories');
    exit;
}

// --------------------------------------------------------------------------
// FETCH CATEGORIES FOR INITIAL PAGE VIEW (SERIAL NO / ID ASCENDING)
// --------------------------------------------------------------------------
$categories     = rk_categories_tree($pdo);
$parent_options = rk_category_parent_options($pdo);

$admin_title    = 'Categories';
$admin_subtitle = 'Organize, catalog, and showcase saree and apparel collections.';
$admin_page     = 'categories';

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">Collection Categories</h2>
        <p class="admin-page-header__subtitle">Manage collection classifications, imagery, and catalog groupings.</p>
    </div>
    <div class="admin-page-header__actions">
        <button type="button" class="admin-btn admin-btn--primary" id="openAddCategoryBtn">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Add Category</span>
        </button>
    </div>
</div>

<!-- Main Table Card -->
<div class="admin-table-card">
    <div class="admin-table-toolbar">
        <div class="admin-table-toolbar__left">
            <span class="admin-count-badge" id="categoryCountValue"><?php echo count($categories); ?> Categories</span>
            <span class="admin-count-badge" title="Subcategories sit under a top-level category">
                <i class="bi bi-diagram-3" aria-hidden="true" style="margin-right: 4px;"></i>
                <?php echo count(array_filter($categories, function ($c) { return !empty($c['depth']); })); ?> Subcategories
            </span>
            <span class="admin-count-badge admin-count-badge--featured" id="featuredCountBadge" title="Featured homepage categories (Maximum 5)">
                <i class="bi bi-star-fill" style="color: #f59e0b; margin-right: 4px;" aria-hidden="true"></i> 
                <span id="featuredCountValue"><?php echo (int)$pdo->query("SELECT COUNT(*) FROM `categories` WHERE `is_featured` = 1")->fetchColumn(); ?></span>/5 Featured
            </span>
        </div>
        <div class="admin-table-toolbar__right">
            <div class="admin-search-box">
                <i class="bi bi-search admin-search-box__icon" aria-hidden="true"></i>
                <input type="search" 
                       id="categorySearchInput" 
                       class="admin-search-box__input" 
                       placeholder="Filter categories..." 
                       aria-label="Filter categories">
            </div>
        </div>
    </div>

    <div id="categoryTableContainer">
        <?php echo render_categories_table_content($categories); ?>
    </div>
</div>

<!-- Unified Popup Modal Form for Add & Edit & Delete -->
<div class="admin-modal-overlay" id="categoryModalOverlay" role="dialog" aria-modal="true" aria-labelledby="categoryModalTitle">
    <div class="admin-modal">
        
        <div class="admin-modal__header">
            <div class="admin-modal__title-group">
                <h3 class="admin-modal__title" id="categoryModalTitle">Add New Category</h3>
                <p class="admin-modal__subtitle" id="categoryModalSubtitle">Upload a category image and enter the title.</p>
            </div>
            <button type="button" class="admin-modal__close" data-close-category-modal title="Close modal" aria-label="Close modal">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>

        <div class="admin-modal__body">
            <form id="categoryForm" enctype="multipart/form-data" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
                <input type="hidden" name="action" id="catAction" value="add">
                <input type="hidden" name="category_id" id="catId" value="">

                <!-- Field 1: Category Name -->
                <div class="admin-form-group">
                    <label class="admin-form-label" for="catName">
                        Category Name <span class="req">*</span>
                    </label>
                    <input type="text" 
                           id="catName" 
                           name="name" 
                           class="admin-form-input" 
                           placeholder="e.g. Banarasi Katan, Kanjivaram Silk, Paithani" 
                           required 
                           maxlength="150" 
                           autocomplete="off">
                    <p class="admin-form-hint">A distinct and descriptive name for this saree or textile category.</p>
                </div>

                <!-- Field 1b: Parent (makes this a subcategory) -->
                <div class="admin-form-group">
                    <label class="admin-form-label" for="catParent">Parent category</label>
                    <select id="catParent" name="parent_id" class="admin-form-select">
                        <option value="0">None: this is a main category</option>
                        <?php foreach ($parent_options as $po): ?>
                            <option value="<?php echo (int)$po['id']; ?>"><?php echo htmlspecialchars($po['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="admin-form-hint" id="catParentHint">Choose a parent to make this a subcategory, e.g. "Banarasi" under "Silk Sarees".</p>
                </div>

                <!-- Field 2: Category Image -->
                <div class="admin-form-group">
                    <label class="admin-form-label" for="catImage">
                        Category Image <span class="req">*</span>
                    </label>
                    
                    <div class="admin-file-dropzone" id="catDropzone">
                        <input type="file" 
                               id="catImage" 
                               name="image" 
                               accept="image/jpeg,image/png,image/webp,image/gif"
                               aria-label="Upload category image">
                        
                        <!-- Idle View -->
                        <div class="admin-file-dropzone__idle">
                            <i class="bi bi-cloud-arrow-up admin-file-dropzone__icon" aria-hidden="true"></i>
                            <span class="admin-file-dropzone__text">Click or drag image to upload</span>
                            <span class="admin-file-dropzone__sub">JPG, PNG, WEBP, GIF up to 5MB</span>
                        </div>

                        <!-- Preview View -->
                        <div class="admin-file-dropzone__preview">
                            <img id="catDropzoneThumb" src="" alt="Thumbnail preview" class="admin-file-dropzone__thumb">
                            <div class="admin-file-dropzone__info">
                                <span class="admin-file-dropzone__filename" id="catDropzoneFilename">Selected Image</span>
                                <span class="admin-file-dropzone__status" id="catDropzoneStatus">Click or drop new file to replace</span>
                            </div>
                        </div>
                    </div>
                    <p class="admin-form-hint">Square or 4:5 portrait ratio recommended for catalog display.</p>
                </div>

                <!-- Field 2b: Description (category page intro + Google description) -->
                <div class="admin-form-group">
                    <label class="admin-form-label" for="catDescription">Description</label>
                    <textarea id="catDescription" name="description" class="admin-form-textarea" rows="3" maxlength="600"
                              placeholder="2–3 sentences about this collection: fabric, weave, occasions."></textarea>
                    <p class="admin-form-hint">Shown under the heading on the category page and used as its Google description.</p>
                </div>

                <!-- Field 3: Homepage Featured Toggle -->
                <div class="admin-form-group">
                    <label class="admin-featured-toggle-card" for="catFeatured">
                        <div class="admin-featured-toggle-left">
                            <input type="checkbox" name="is_featured" id="catFeatured" value="1" class="admin-toggle-input">
                            <span class="admin-toggle-slider"></span>
                        </div>
                        <div class="admin-featured-toggle-info">
                            <span class="admin-featured-toggle-title">
                                Feature on Homepage
                            </span>
                            <span class="admin-featured-toggle-desc">
                                Showcase this category in the 5 curated homepage slots.
                            </span>
                        </div>
                    </label>
                </div>
            </form>
        </div>

        <div class="admin-modal__footer">
            <div class="admin-modal__footer-left">
                <button type="button" 
                        class="admin-btn admin-btn--danger admin-btn--sm admin-is-hidden" 
                        id="categoryModalDeleteBtn" 
                        title="Delete this category">
                    <i class="bi bi-trash3" aria-hidden="true"></i> Delete Category
                </button>
            </div>
            <div class="admin-modal__footer-right">
                <button type="button" class="admin-btn admin-btn--secondary" data-close-category-modal>
                    Cancel
                </button>
                <button type="submit" form="categoryForm" class="admin-btn admin-btn--primary" id="categoryModalSubmitBtn">
                    <i class="bi bi-check2" aria-hidden="true"></i>
                    <span class="btn-text">Save Category</span>
                </button>
            </div>
        </div>

    </div>
</div>

<!-- Non-AJAX Flash Message Data Element (Handled cleanly in admin.js with zero inline script) -->
<?php if (!empty($_SESSION['flash_msg'])): ?>
    <div id="adminFlashMessage" 
         data-message="<?php echo htmlspecialchars($_SESSION['flash_msg']); ?>" 
         data-type="<?php echo htmlspecialchars($_SESSION['flash_type'] ?? 'success'); ?>" 
         hidden></div>
    <?php unset($_SESSION['flash_msg'], $_SESSION['flash_type']); ?>
<?php endif; ?>

<?php
require_once __DIR__ . '/includes/footer.php';
