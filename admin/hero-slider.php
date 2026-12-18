<?php
/**
 * RK ADMIN — HOME PAGE / HERO SLIDER MANAGEMENT
 *
 * Drives the storefront hero carousel on index.php. A slide is nothing but an
 * image, so the form carries a single upload field; ordering is assigned
 * automatically on insert and preserved on edit.
 *
 * Add, edit and delete all run over AJAX against this same file, with a
 * Post-Redirect-Get fallback so a refresh never resubmits the form.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

const HERO_UPLOAD_DIR = __DIR__ . '/../uploads/hero/';
const HERO_UPLOAD_REL = 'uploads/hero/';

// --------------------------------------------------------------------------
// HELPER: VALIDATE AND STORE AN UPLOADED SLIDE IMAGE
// Returns the stored relative path, or false with $error filled in.
// --------------------------------------------------------------------------
function hero_store_upload(array $file, &$error) {
    return rk_store_upload($file, [
        'dir'  => HERO_UPLOAD_DIR,
        'rel'  => HERO_UPLOAD_REL,
        'name' => 'hero_' . bin2hex(random_bytes(8)) . '_' . time(),
    ], $error);
}

// --------------------------------------------------------------------------
// HELPER: REMOVE A SLIDE'S IMAGE FILE FROM DISK
// --------------------------------------------------------------------------
function hero_delete_file($rel_path) {
    if (empty($rel_path)) {
        return;
    }
    $full = dirname(__DIR__) . '/' . ltrim($rel_path, '/');
    if (file_exists($full) && is_file($full)) {
        @unlink($full);
    }
}

// --------------------------------------------------------------------------
// HELPER: RENDER SLIDES TABLE HTML
// --------------------------------------------------------------------------
function render_hero_table_content($slides) {
    ob_start();
    if (empty($slides)): ?>
        <div class="admin-table-empty">
            <div class="admin-table-empty__icon">
                <i class="bi bi-images" aria-hidden="true"></i>
            </div>
            <h4 class="admin-table-empty__title">No Slides Yet</h4>
            <p class="admin-table-empty__desc">Upload your first banner to start the homepage hero carousel.</p>
            <button type="button" class="admin-btn admin-btn--primary" id="emptyAddSlideBtn">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                <span>Add First Slide</span>
            </button>
        </div>
    <?php else: ?>
        <div class="admin-table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th class="admin-col-id">#ID</th>
                        <th class="admin-col-banner">Banner</th>
                        <th>Position</th>
                        <th class="admin-col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody id="heroTableBody">
                    <?php foreach ($slides as $index => $slide): ?>
                        <?php $img_src = htmlspecialchars(rk_admin_image_url($slide['image'])); ?>
                        <tr id="slideRow_<?php echo (int)$slide['id']; ?>">
                            <td class="admin-col-id">
                                <span class="admin-cat-id-badge">#<?php echo (int)$slide['id']; ?></span>
                            </td>
                            <td class="admin-col-banner">
                                <img src="<?php echo $img_src; ?>"
                                     alt="Hero slide <?php echo $index + 1; ?>"
                                     class="admin-slide-thumb"
                                     loading="lazy">
                            </td>
                            <td>
                                <span class="admin-cat-name">Slide <?php echo $index + 1; ?></span>
                            </td>
                            <td class="admin-col-actions admin-text-right">
                                <div class="admin-table-actions admin-actions-end">
                                    <button type="button"
                                            class="admin-btn admin-btn--secondary admin-btn--sm js-edit-slide"
                                            data-id="<?php echo (int)$slide['id']; ?>"
                                            data-image="<?php echo $img_src; ?>"
                                            title="Replace this slide image">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i> <span>Edit</span>
                                    </button>
                                    <button type="button"
                                            class="admin-btn admin-btn--danger admin-btn--sm js-delete-slide"
                                            data-id="<?php echo (int)$slide['id']; ?>"
                                            data-label="Slide <?php echo $index + 1; ?>"
                                            title="Delete this slide">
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
    $slides = $pdo->query("SELECT * FROM `home_hero_slides` ORDER BY `sort_order` ASC, `id` ASC")->fetchAll();
    echo json_encode([
        'success' => true,
        'html'    => render_hero_table_content($slides),
        'count'   => count($slides)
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
        if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $response['message'] = 'A slide image is required.';
        } else {
            $upload_error = '';
            $rel_path     = hero_store_upload($_FILES['image'], $upload_error);

            if ($rel_path === false) {
                $response['message'] = $upload_error;
            } else {
                $next_order = (int)$pdo->query("SELECT COALESCE(MAX(`sort_order`), 0) + 1 FROM `home_hero_slides`")->fetchColumn();

                $insert_stmt = $pdo->prepare("INSERT INTO `home_hero_slides` (`image`, `sort_order`) VALUES (:image, :sort_order)");
                if ($insert_stmt->execute([':image' => $rel_path, ':sort_order' => $next_order])) {
                    $response['success'] = true;
                    $response['message'] = 'Hero slide added successfully!';
                } else {
                    hero_delete_file($rel_path);
                    $response['message'] = 'Database error while saving the slide.';
                }
            }
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['slide_id'] ?? 0);

        if ($id <= 0) {
            $response['message'] = 'Invalid slide ID.';
        } else {
            $chk_stmt = $pdo->prepare("SELECT * FROM `home_hero_slides` WHERE `id` = :id LIMIT 1");
            $chk_stmt->execute([':id' => $id]);
            $existing = $chk_stmt->fetch();

            if (!$existing) {
                $response['message'] = 'Slide not found.';
            } elseif (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                // The image is the whole record, so an edit without one is a no-op.
                $response['message'] = 'Choose a replacement image to update this slide.';
            } else {
                $upload_error = '';
                $rel_path     = hero_store_upload($_FILES['image'], $upload_error);

                if ($rel_path === false) {
                    $response['message'] = $upload_error;
                } else {
                    $update_stmt = $pdo->prepare("UPDATE `home_hero_slides` SET `image` = :image WHERE `id` = :id");
                    if ($update_stmt->execute([':image' => $rel_path, ':id' => $id])) {
                        hero_delete_file($existing['image']);
                        $response['success'] = true;
                        $response['message'] = 'Hero slide updated successfully!';
                    } else {
                        hero_delete_file($rel_path);
                        $response['message'] = 'Database error while updating the slide.';
                    }
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['slide_id'] ?? 0);

        if ($id <= 0) {
            $response['message'] = 'Invalid slide ID.';
        } else {
            $chk_stmt = $pdo->prepare("SELECT * FROM `home_hero_slides` WHERE `id` = :id LIMIT 1");
            $chk_stmt->execute([':id' => $id]);
            $existing = $chk_stmt->fetch();

            if (!$existing) {
                $response['message'] = 'Slide not found or already deleted.';
            } else {
                $del_stmt = $pdo->prepare("DELETE FROM `home_hero_slides` WHERE `id` = :id");
                if ($del_stmt->execute([':id' => $id])) {
                    hero_delete_file($existing['image']);
                    $response['success'] = true;
                    $response['message'] = 'Hero slide deleted successfully.';
                } else {
                    $response['message'] = 'Database error while deleting the slide.';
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

    // Fallback for non-AJAX POST: Post-Redirect-Get (prevents resubmission on refresh)
    $_SESSION['flash_msg']  = $response['message'];
    $_SESSION['flash_type'] = $response['success'] ? 'success' : 'error';
    header('Location: hero-slider');
    exit;
}

// --------------------------------------------------------------------------
// FETCH SLIDES FOR INITIAL PAGE VIEW
// --------------------------------------------------------------------------
$slides = $pdo->query("SELECT * FROM `home_hero_slides` ORDER BY `sort_order` ASC, `id` ASC")->fetchAll();

$admin_title    = 'Hero Slider';
$admin_subtitle = 'Manage the banner images shown in the homepage hero carousel.';
$admin_page     = 'hero-slider';

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="assets/css/admin-hero-slider.css?v=<?php echo rk_asset_v('assets/css/admin-hero-slider.css'); ?>">

<!-- Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">Home Hero Slider</h2>
        <p class="admin-page-header__subtitle">Upload, replace and remove the banners in the homepage hero carousel.</p>
    </div>
    <div class="admin-page-header__actions">
        <button type="button" class="admin-btn admin-btn--primary" id="openAddSlideBtn">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Add Slide</span>
        </button>
    </div>
</div>

<!-- Main Table Card -->
<div class="admin-table-card">
    <div class="admin-table-toolbar">
        <div class="admin-table-toolbar__left">
            <span class="admin-count-badge" id="slideCountValue"><?php echo count($slides); ?> Slides</span>
        </div>
        <div class="admin-table-toolbar__right">
            <p class="admin-toolbar-note">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                Slides play in the order listed. Landscape banners near 16:9 fit best.
            </p>
        </div>
    </div>

    <div id="heroTableContainer">
        <?php echo render_hero_table_content($slides); ?>
    </div>
</div>

<!-- Unified Popup Modal Form for Add & Edit & Delete -->
<div class="admin-modal-overlay" id="heroModalOverlay" role="dialog" aria-modal="true" aria-labelledby="heroModalTitle">
    <div class="admin-modal">

        <div class="admin-modal__header">
            <div class="admin-modal__title-group">
                <h3 class="admin-modal__title" id="heroModalTitle">Add New Slide</h3>
                <p class="admin-modal__subtitle" id="heroModalSubtitle">Upload the banner image for this slide.</p>
            </div>
            <button type="button" class="admin-modal__close" data-close-hero-modal title="Close modal" aria-label="Close modal">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>

        <div class="admin-modal__body">
            <form id="heroForm" enctype="multipart/form-data" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
                <input type="hidden" name="action" id="heroAction" value="add">
                <input type="hidden" name="slide_id" id="heroId" value="">

                <div class="admin-form-group">
                    <label class="admin-form-label" for="heroImage">
                        Slide Image <span class="req">*</span>
                    </label>

                    <div class="admin-file-dropzone admin-file-dropzone--wide" id="heroDropzone">
                        <input type="file"
                               id="heroImage"
                               name="image"
                               accept="image/jpeg,image/png,image/webp,image/gif"
                               aria-label="Upload hero slide image">

                        <!-- Idle View -->
                        <div class="admin-file-dropzone__idle">
                            <i class="bi bi-cloud-arrow-up admin-file-dropzone__icon" aria-hidden="true"></i>
                            <span class="admin-file-dropzone__text">Click or drag banner to upload</span>
                            <span class="admin-file-dropzone__sub">JPG, PNG, WEBP, GIF up to 5MB. Use a wide banner, e.g. 1800 × 800, to fill the desktop slider.</span>
                        </div>

                        <!-- Preview View -->
                        <div class="admin-file-dropzone__preview">
                            <img id="heroDropzoneThumb" src="" alt="Banner preview" class="admin-file-dropzone__thumb admin-file-dropzone__thumb--wide">
                            <div class="admin-file-dropzone__info">
                                <span class="admin-file-dropzone__filename" id="heroDropzoneFilename">Selected Banner</span>
                                <span class="admin-file-dropzone__status" id="heroDropzoneStatus">Click or drop new file to replace</span>
                            </div>
                        </div>
                    </div>
                    <p class="admin-form-hint">Wide landscape banner, roughly 1600&times;900px, for a full-bleed hero.</p>
                </div>
            </form>
        </div>

        <div class="admin-modal__footer">
            <div class="admin-modal__footer-left">
                <button type="button"
                        class="admin-btn admin-btn--danger admin-btn--sm admin-is-hidden"
                        id="heroModalDeleteBtn"
                        title="Delete this slide">
                    <i class="bi bi-trash3" aria-hidden="true"></i> Delete Slide
                </button>
            </div>
            <div class="admin-modal__footer-right">
                <button type="button" class="admin-btn admin-btn--secondary" data-close-hero-modal>
                    Cancel
                </button>
                <button type="submit" form="heroForm" class="admin-btn admin-btn--primary" id="heroModalSubmitBtn">
                    <i class="bi bi-check2" aria-hidden="true"></i>
                    <span class="btn-text">Save Slide</span>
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

<script src="assets/js/admin-hero-slider.js?v=<?php echo rk_asset_v('assets/js/admin-hero-slider.js'); ?>"></script>

<?php
require_once __DIR__ . '/includes/footer.php';
