<?php
/**
 * RK ADMIN — ABOUT PAGE / OUR APPROACH (SECTION 5)
 *
 * Manages "Our Approach" (Master Artisan & Weaving Approach) on about.php.
 * Saves via AJAX with a Post-Redirect-Get fallback.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

const SECTION_KEY = 'approach';
const UPLOAD_DIR  = __DIR__ . '/../uploads/about/';
const UPLOAD_REL  = 'uploads/about/';

// --------------------------------------------------------------------------
// PROCESS FORM SUBMISSION (AJAX & PRG FALLBACK)
// --------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_ajax    = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    $csrf_token = $_POST['csrf_token'] ?? '';

    $response = ['success' => false, 'message' => ''];

    $eyebrow = trim($_POST['eyebrow'] ?? '');
    $title   = trim($_POST['title'] ?? '');
    $desc    = trim($_POST['description'] ?? '');

    if (!verify_csrf_token($csrf_token)) {
        $response['message'] = 'Security validation failed or session expired. Please refresh the page.';
    } elseif ($title === '') {
        $response['message'] = 'Please provide the headline title.';
    } elseif ($desc === '') {
        $response['message'] = 'Please provide the description.';
    } else {
        // Fetch current row for image fallback and cleanup
        $stmt_existing = $pdo->prepare("SELECT `image` FROM `about_story_sections` WHERE `section_key` = :key LIMIT 1");
        $stmt_existing->execute([':key' => SECTION_KEY]);
        $old_image = $stmt_existing->fetchColumn() ?: '';

        $image_path    = $old_image;
        $has_new_image = (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK);
        $image_valid   = true;

        if ($has_new_image) {
            $stored = rk_store_upload($_FILES['image'], [
                'dir'      => UPLOAD_DIR,
                'rel'      => UPLOAD_REL,
                'name'     => 'about_approach_' . bin2hex(random_bytes(6)) . '_' . time(),
                'msg_ext'  => 'Allowed formats: JPG, PNG, WEBP, GIF.',
                'msg_save' => 'Failed to save uploaded image.',
            ], $upload_error);

            if ($stored === false) {
                $response['message'] = $upload_error;
                $image_valid = false;
            } else {
                $image_path = $stored;

                // Delete replaced custom upload if needed
                if (!empty($old_image) && $old_image !== $image_path && strpos($old_image, UPLOAD_REL) === 0) {
                    $old_file = dirname(__DIR__) . '/' . ltrim($old_image, '/');
                    if (file_exists($old_file) && is_file($old_file)) {
                        @unlink($old_file);
                    }
                }
            }
        }

        if ($image_valid) {
            $stmt_save = $pdo->prepare("
                INSERT INTO `about_story_sections` (`section_key`, `eyebrow`, `title`, `description`, `image`)
                VALUES (:key, :eyebrow, :title, :desc, :image)
                ON DUPLICATE KEY UPDATE
                    `eyebrow`     = VALUES(`eyebrow`),
                    `title`       = VALUES(`title`),
                    `description` = VALUES(`description`),
                    `image`       = VALUES(`image`)
            ");

            $saved = $stmt_save->execute([
                ':key'     => SECTION_KEY,
                ':eyebrow' => $eyebrow,
                ':title'   => $title,
                ':desc'    => $desc,
                ':image'   => $image_path
            ]);

            if ($saved) {
                $response['success'] = true;
                $response['message'] = 'Our approach section updated successfully!';
                if ($has_new_image) {
                    $response['image'] = rk_admin_image_url($image_path);
                }
            } else {
                $response['message'] = 'Database error while saving section.';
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
    header('Location: about-approach');
    exit;
}

// --------------------------------------------------------------------------
// LOAD SECTION DATA
// --------------------------------------------------------------------------
$stmt = $pdo->prepare("SELECT * FROM `about_story_sections` WHERE `section_key` = :key LIMIT 1");
$stmt->execute([':key' => SECTION_KEY]);
$approach = $stmt->fetch() ?: [
    'eyebrow'     => 'Our Approach',
    'title'       => 'Our unique approach is what sets us apart.',
    'description' => 'Our approach marries traditional craftsmanship with contemporary flair, making every creation distinctly unique. Personalization and silk mark purity are at the heart of what we do, ensuring each saree captivates and resonates.',
    'image'       => 'assets/images/banners/about-artisan.jpg'
];

$image_url = !empty($approach['image']) ? rk_admin_image_url($approach['image']) : '';

$admin_title    = 'About Page Our Approach';
$admin_subtitle = 'Manage the approach philosophy and artisan portrait image for Section 5 of about.php.';
$admin_page     = 'about-approach';

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="assets/css/admin-about-intro.css?v=<?php echo rk_asset_v('assets/css/admin-about-intro.css'); ?>">

<!-- Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">About Page &mdash; Our Approach</h2>
        <p class="admin-page-header__subtitle">Manage the eyebrow badge, headline, approach copy, and artisan portrait for Section 5 on about.php.</p>
    </div>
    <div class="admin-page-header__actions">
        <button type="submit" form="aboutApproachForm" class="admin-btn admin-btn--primary" id="aboutApproachSubmitBtn">
            <i class="bi bi-check2" aria-hidden="true"></i>
            <span class="btn-text">Save Changes</span>
        </button>
    </div>
</div>

<form id="aboutApproachForm" class="admin-product-form" enctype="multipart/form-data" method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">

    <div class="admin-product-layout">

        <!-- ==============================================================
             LEFT / MAIN COLUMN: CONTENT
             ============================================================== -->
        <div class="admin-product-layout__main">

            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Section Content</h3>
                        <p class="admin-form-card__subtitle">Configure the eyebrow label, headline title, and approach philosophy.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">

                    <!-- Eyebrow Badge -->
                    <div class="admin-form-group">
                        <div class="admin-form-label-row">
                            <label class="admin-form-label" for="approachEyebrow">
                                Eyebrow Badge
                                <small class="admin-form-optional">(Optional)</small>
                            </label>
                            <span class="admin-badge-shiny admin-badge-shiny--gold">Header Tag</span>
                        </div>
                        <div class="admin-input-icon-wrap">
                            <i class="bi bi-bookmark-star admin-input-icon" aria-hidden="true"></i>
                            <input type="text"
                                   id="approachEyebrow"
                                   name="eyebrow"
                                   class="admin-form-input admin-form-input--with-icon"
                                   value="<?php echo htmlspecialchars($approach['eyebrow']); ?>"
                                   placeholder="e.g. Our Approach"
                                   maxlength="100"
                                   autocomplete="off">
                        </div>
                        <p class="admin-form-hint">Subtle uppercase badge displayed above the main headline.</p>
                    </div>

                    <!-- Headline Title -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="approachTitle">
                            Headline Title <span class="req">*</span>
                        </label>
                        <div class="admin-input-icon-wrap">
                            <i class="bi bi-type-h1 admin-input-icon" aria-hidden="true"></i>
                            <input type="text"
                                   id="approachTitle"
                                   name="title"
                                   class="admin-form-input admin-form-input--with-icon"
                                   value="<?php echo htmlspecialchars($approach['title']); ?>"
                                   placeholder="e.g. Our unique approach is what sets us apart."
                                   required
                                   maxlength="255"
                                   autocomplete="off">
                        </div>
                    </div>

                    <!-- Description Textarea -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="approachDesc">
                            Approach Description <span class="req">*</span>
                        </label>
                        <textarea id="approachDesc"
                                  name="description"
                                  class="admin-form-textarea"
                                  rows="5"
                                  required
                                  placeholder="Describe the contemporary flair, bespoke personalization, and handloom purity..."><?php echo htmlspecialchars($approach['description']); ?></textarea>
                        <p class="admin-form-hint">Detailed statement explaining traditional craftsmanship married with contemporary flair and Silk Mark certification.</p>
                    </div>

                </div>
            </div>

        </div>

        <!-- ==============================================================
             RIGHT / SIDE COLUMN: SECTION IMAGE
             ============================================================== -->
        <div class="admin-product-layout__side">

            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Section Image</h3>
                        <p class="admin-form-card__subtitle">Curved portrait image with Top-Left Arch.</p>
                    </div>
                    <span class="admin-badge-shiny admin-badge-shiny--arch">
                        <i class="bi bi-bezier2"></i> Arch Left
                    </span>
                </div>

                <div class="admin-form-card__body">
                    <div class="admin-form-group">
                        <div class="admin-file-dropzone<?php echo $image_url ? ' has-preview' : ''; ?>" id="approachDropzone">
                            <input type="file"
                                   id="approachImage"
                                   name="image"
                                   accept="image/jpeg,image/png,image/webp,image/gif"
                                   aria-label="Upload our approach image">

                            <!-- Idle View -->
                            <div class="admin-file-dropzone__idle">
                                <i class="bi bi-cloud-arrow-up admin-file-dropzone__icon" aria-hidden="true"></i>
                                <span class="admin-file-dropzone__text">Click or drag image to upload</span>
                                <span class="admin-file-dropzone__sub">JPG, PNG, WEBP up to 5MB</span>
                            </div>

                            <!-- Preview View -->
                            <div class="admin-file-dropzone__preview">
                                <img id="approachDropzoneThumb"
                                     src="<?php echo htmlspecialchars($image_url); ?>"
                                     alt="Approach Image preview"
                                     class="admin-file-dropzone__thumb admin-file-dropzone__thumb--arch-left">
                                <div class="admin-file-dropzone__info">
                                    <span class="admin-file-dropzone__filename" id="approachDropzoneFilename">Current Image</span>
                                    <span class="admin-file-dropzone__status" id="approachDropzoneStatus">Click or drop new file to replace</span>
                                </div>
                            </div>
                        </div>
                        <p class="admin-form-hint">Recommended: 900 &times; 700px. The top-left corner automatically displays with an architectural arch contour on the storefront.</p>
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

<script src="assets/js/admin-about-approach.js?v=<?php echo rk_asset_v('assets/js/admin-about-approach.js'); ?>"></script>

<?php
require_once __DIR__ . '/includes/footer.php';
