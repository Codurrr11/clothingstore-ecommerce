<?php
/**
 * RK ADMIN — HOME PAGE / ABOUT SECTION
 *
 * Drives the storefront's "Clothing Store" editorial block on index.php. There
 * is exactly one of these on the homepage, so this page is a single edit form
 * rather than a list: it loads the current row and saves over it.
 *
 * Saving runs over AJAX against this same file, with a Post-Redirect-Get
 * fallback so a refresh never resubmits the form.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

const ABOUT_ROW_ID     = 1;
const ABOUT_UPLOAD_DIR = __DIR__ . '/../uploads/about/';
const ABOUT_UPLOAD_REL = 'uploads/about/';

// --------------------------------------------------------------------------
// HELPER: VALIDATE AND STORE AN UPLOADED PORTRAIT
// Returns the stored relative path, or false with $error filled in.
// --------------------------------------------------------------------------
function about_store_upload(array $file, &$error) {
    return rk_store_upload($file, [
        'dir'  => ABOUT_UPLOAD_DIR,
        'rel'  => ABOUT_UPLOAD_REL,
        'name' => 'about_' . bin2hex(random_bytes(8)) . '_' . time(),
    ], $error);
}

// --------------------------------------------------------------------------
// HELPER: LOAD THE SINGLE ABOUT ROW
// --------------------------------------------------------------------------
function about_load($pdo) {
    $stmt = $pdo->prepare("SELECT * FROM `home_about_section` WHERE `id` = :id LIMIT 1");
    $stmt->execute([':id' => ABOUT_ROW_ID]);
    return $stmt->fetch();
}

// --------------------------------------------------------------------------
// PROCESS FORM SUBMISSION (AJAX & PRG FALLBACK)
// --------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_ajax    = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    $csrf_token = $_POST['csrf_token'] ?? '';

    $response = ['success' => false, 'message' => ''];

    $title       = trim($_POST['title'] ?? '');
    $left_label  = trim($_POST['left_label'] ?? '');
    $left_text   = trim($_POST['left_text'] ?? '');
    $right_label = trim($_POST['right_label'] ?? '');
    $right_text  = trim($_POST['right_text'] ?? '');

    if (!verify_csrf_token($csrf_token)) {
        $response['message'] = 'Security validation failed or session expired. Please refresh the page.';
    } elseif ($title === '') {
        $response['message'] = 'Please provide a section title.';
    } elseif (mb_strlen($title) > 150) {
        $response['message'] = 'Section title must not exceed 150 characters.';
    } elseif ($left_label === '' || $right_label === '') {
        $response['message'] = 'Both column headings are required.';
    } elseif (mb_strlen($left_label) > 100 || mb_strlen($right_label) > 100) {
        $response['message'] = 'Column headings must not exceed 100 characters.';
    } elseif ($left_text === '' || $right_text === '') {
        $response['message'] = 'Both column paragraphs are required.';
    } else {
        $existing = about_load($pdo);

        $image_path    = $existing ? $existing['image'] : null;
        $old_image     = $image_path;
        $has_new_image = (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK);
        $image_valid   = true;

        if ($has_new_image) {
            $upload_error = '';
            $stored       = about_store_upload($_FILES['image'], $upload_error);

            if ($stored === false) {
                $response['message'] = $upload_error;
                $image_valid = false;
            } else {
                $image_path = $stored;
            }
        }

        if ($image_valid) {
            // The row is seeded on install, but an upsert keeps this page working
            // even if it was cleared out of the database by hand.
            $save = $pdo->prepare("
                INSERT INTO `home_about_section`
                    (`id`, `title`, `left_label`, `left_text`, `right_label`, `right_text`, `image`)
                VALUES (:id, :title, :ll, :lt, :rl, :rt, :image)
                ON DUPLICATE KEY UPDATE
                    `title` = VALUES(`title`),
                    `left_label` = VALUES(`left_label`),
                    `left_text` = VALUES(`left_text`),
                    `right_label` = VALUES(`right_label`),
                    `right_text` = VALUES(`right_text`),
                    `image` = VALUES(`image`)
            ");

            $saved = $save->execute([
                ':id'    => ABOUT_ROW_ID,
                ':title' => $title,
                ':ll'    => $left_label,
                ':lt'    => $left_text,
                ':rl'    => $right_label,
                ':rt'    => $right_text,
                ':image' => $image_path
            ]);

            if ($saved) {
                // Only drop the previous upload once the new path is committed.
                // Files that ship with the theme are left alone.
                if ($has_new_image
                    && !empty($old_image)
                    && $old_image !== $image_path
                    && strpos($old_image, ABOUT_UPLOAD_REL) === 0) {
                    $old_file = dirname(__DIR__) . '/' . ltrim($old_image, '/');
                    if (file_exists($old_file) && is_file($old_file)) {
                        @unlink($old_file);
                    }
                }

                $response['success'] = true;
                $response['message'] = 'About section updated successfully!';
                if ($has_new_image) {
                    $response['image'] = rk_admin_image_url($image_path);
                }
            } else {
                if ($has_new_image && $image_path !== $old_image) {
                    @unlink(dirname(__DIR__) . '/' . ltrim($image_path, '/'));
                }
                $response['message'] = 'Database error while saving the about section.';
            }
        }
    }

    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response);
        exit;
    }

    $_SESSION['flash_msg']  = $response['message'];
    $_SESSION['flash_type'] = $response['success'] ? 'success' : 'error';
    header('Location: about-section');
    exit;
}

// --------------------------------------------------------------------------
// LOAD CURRENT CONTENT FOR THE FORM
// --------------------------------------------------------------------------
$about = about_load($pdo) ?: [
    'title'       => '',
    'left_label'  => '',
    'left_text'   => '',
    'right_label' => '',
    'right_text'  => '',
    'image'       => ''
];

$about_image_url = !empty($about['image']) ? rk_admin_image_url($about['image']) : '';

$admin_title    = 'About Section';
$admin_subtitle = 'Edit the homepage editorial block — headings, copy and portrait.';
$admin_page     = 'about-section';

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="assets/css/admin-about-section.css?v=<?php echo rk_asset_v('assets/css/admin-about-section.css'); ?>">

<!-- Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">Home About Section</h2>
        <p class="admin-page-header__subtitle">Update the headings, paragraphs and portrait shown in the homepage editorial block.</p>
    </div>
    <div class="admin-page-header__actions">
        <button type="submit" form="aboutForm" class="admin-btn admin-btn--primary" id="aboutSubmitBtn">
            <i class="bi bi-check2" aria-hidden="true"></i>
            <span class="btn-text">Save Changes</span>
        </button>
    </div>
</div>

<form id="aboutForm" class="admin-product-form" enctype="multipart/form-data" method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">

    <div class="admin-product-layout">

        <!-- ==============================================================
             LEFT / MAIN COLUMN — headings and copy
             ============================================================== -->
        <div class="admin-product-layout__main">

            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Section Content</h3>
                        <p class="admin-form-card__subtitle">The title sits above the portrait; each column flanks it on the storefront.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">

                    <!-- FIELD 1: SECTION TITLE -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="aboutTitle">
                            Section Title <span class="req">*</span>
                        </label>
                        <input type="text"
                               id="aboutTitle"
                               name="title"
                               class="admin-form-input"
                               value="<?php echo htmlspecialchars($about['title']); ?>"
                               placeholder="e.g. Clothing Store"
                               required
                               maxlength="150"
                               autocomplete="off">
                    </div>

                    <!-- FIELD 2: COLUMN HEADINGS -->
                    <div class="admin-form-grid-2">
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="aboutLeftLabel">
                                Left Heading <span class="req">*</span>
                            </label>
                            <input type="text"
                                   id="aboutLeftLabel"
                                   name="left_label"
                                   class="admin-form-input"
                                   value="<?php echo htmlspecialchars($about['left_label']); ?>"
                                   placeholder="e.g. Heritage"
                                   required
                                   maxlength="100"
                                   autocomplete="off">
                        </div>

                        <div class="admin-form-group">
                            <label class="admin-form-label" for="aboutRightLabel">
                                Right Heading <span class="req">*</span>
                            </label>
                            <input type="text"
                                   id="aboutRightLabel"
                                   name="right_label"
                                   class="admin-form-input"
                                   value="<?php echo htmlspecialchars($about['right_label']); ?>"
                                   placeholder="e.g. Elegance"
                                   required
                                   maxlength="100"
                                   autocomplete="off">
                        </div>
                    </div>

                    <!-- FIELD 3: COLUMN PARAGRAPHS -->
                    <div class="admin-form-grid-2">
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="aboutLeftText">
                                Left Paragraph <span class="req">*</span>
                            </label>
                            <textarea id="aboutLeftText"
                                      name="left_text"
                                      class="admin-form-textarea"
                                      rows="4"
                                      required
                                      placeholder="Copy shown under the left heading."><?php echo htmlspecialchars($about['left_text']); ?></textarea>
                        </div>

                        <div class="admin-form-group">
                            <label class="admin-form-label" for="aboutRightText">
                                Right Paragraph <span class="req">*</span>
                            </label>
                            <textarea id="aboutRightText"
                                      name="right_text"
                                      class="admin-form-textarea"
                                      rows="4"
                                      required
                                      placeholder="Copy shown under the right heading."><?php echo htmlspecialchars($about['right_text']); ?></textarea>
                        </div>
                    </div>

                </div>
            </div>

        </div>

        <!-- ==============================================================
             RIGHT / SIDE COLUMN — portrait
             ============================================================== -->
        <div class="admin-product-layout__side">

            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Portrait</h3>
                        <p class="admin-form-card__subtitle">Sits on the blush disc between the two columns.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">
                    <div class="admin-form-group">
                        <div class="admin-file-dropzone<?php echo $about_image_url ? ' has-preview' : ''; ?>" id="aboutDropzone">
                            <input type="file"
                                   id="aboutImage"
                                   name="image"
                                   accept="image/jpeg,image/png,image/webp,image/gif"
                                   aria-label="Upload about section image">

                            <!-- Idle View -->
                            <div class="admin-file-dropzone__idle">
                                <i class="bi bi-cloud-arrow-up admin-file-dropzone__icon" aria-hidden="true"></i>
                                <span class="admin-file-dropzone__text">Click or drag portrait to upload</span>
                                <span class="admin-file-dropzone__sub">JPG, PNG, WEBP, GIF up to 5MB</span>
                            </div>

                            <!-- Preview View -->
                            <div class="admin-file-dropzone__preview">
                                <img id="aboutDropzoneThumb"
                                     src="<?php echo htmlspecialchars($about_image_url); ?>"
                                     alt="Portrait preview"
                                     class="admin-file-dropzone__thumb admin-file-dropzone__thumb--tall">
                                <div class="admin-file-dropzone__info">
                                    <span class="admin-file-dropzone__filename" id="aboutDropzoneFilename">Current Portrait</span>
                                    <span class="admin-file-dropzone__status" id="aboutDropzoneStatus">Click or drop new file to replace</span>
                                </div>
                            </div>
                        </div>
                        <p class="admin-form-hint">Portrait crop, roughly 2:3. A cut-out subject on a transparent PNG sits best on the disc.</p>
                    </div>
                </div>
            </div>

        </div>

    </div>
</form>

<!-- Non-AJAX Flash Message Data Element -->
<?php if (!empty($_SESSION['flash_msg'])): ?>
    <div id="adminFlashMessage"
         data-message="<?php echo htmlspecialchars($_SESSION['flash_msg']); ?>"
         data-type="<?php echo htmlspecialchars($_SESSION['flash_type'] ?? 'success'); ?>"
         hidden></div>
    <?php unset($_SESSION['flash_msg'], $_SESSION['flash_type']); ?>
<?php endif; ?>

<script src="assets/js/admin-about-section.js?v=<?php echo rk_asset_v('assets/js/admin-about-section.js'); ?>"></script>

<?php
require_once __DIR__ . '/includes/footer.php';
