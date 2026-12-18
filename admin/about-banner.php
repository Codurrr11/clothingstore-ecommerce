<?php
/**
 * RK ADMIN — ABOUT PAGE / HERO BANNER MANAGEMENT
 *
 * Drives the storefront hero banner on about.php. Manages the pill badge text,
 * cursive script accent, two-line heading, descriptive copy, and background
 * banner image.
 *
 * Saves via AJAX with a Post-Redirect-Get fallback so a page refresh never
 * resubmits form data.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

const ABOUT_BANNER_ROW_ID     = 1;
const ABOUT_BANNER_UPLOAD_DIR = __DIR__ . '/../uploads/about/';
const ABOUT_BANNER_UPLOAD_REL = 'uploads/about/';
const DEFAULT_BANNER_IMAGE    = 'assets/images/banners/about-hero.jpg';

// --------------------------------------------------------------------------
// HELPER: VALIDATE AND STORE AN UPLOADED BANNER IMAGE
// Returns the stored relative path, or false with $error filled in.
// --------------------------------------------------------------------------
function about_banner_store_upload(array $file, &$error) {
    return rk_store_upload($file, [
        'dir'  => ABOUT_BANNER_UPLOAD_DIR,
        'rel'  => ABOUT_BANNER_UPLOAD_REL,
        'name' => 'banner_' . bin2hex(random_bytes(8)) . '_' . time(),
    ], $error);
}

// --------------------------------------------------------------------------
// HELPER: LOAD THE SINGLE ABOUT BANNER ROW
// --------------------------------------------------------------------------
function about_banner_load($pdo) {
    $stmt = $pdo->prepare("SELECT * FROM `about_banner_section` WHERE `id` = :id LIMIT 1");
    $stmt->execute([':id' => ABOUT_BANNER_ROW_ID]);
    return $stmt->fetch();
}

// --------------------------------------------------------------------------
// PROCESS FORM SUBMISSION (AJAX & PRG FALLBACK)
// --------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_ajax    = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    $csrf_token = $_POST['csrf_token'] ?? '';

    $response = ['success' => false, 'message' => ''];

    $eyebrow      = trim($_POST['eyebrow'] ?? '');
    $script_title = trim($_POST['script_title'] ?? '');
    $title_line1  = trim($_POST['title_line1'] ?? '');
    $title_line2  = trim($_POST['title_line2'] ?? '');
    $description  = trim($_POST['description'] ?? '');

    if (!verify_csrf_token($csrf_token)) {
        $response['message'] = 'Security validation failed or session expired. Please refresh the page.';
    } elseif ($title_line1 === '') {
        $response['message'] = 'Please provide the primary banner title.';
    } elseif (mb_strlen($title_line1) > 150 || mb_strlen($title_line2) > 150) {
        $response['message'] = 'Banner title lines must not exceed 150 characters each.';
    } elseif (mb_strlen($eyebrow) > 150) {
        $response['message'] = 'Badge text must not exceed 150 characters.';
    } elseif (mb_strlen($script_title) > 150) {
        $response['message'] = 'Accent script text must not exceed 150 characters.';
    } else {
        $existing = about_banner_load($pdo);

        $image_path    = $existing ? $existing['image'] : DEFAULT_BANNER_IMAGE;
        $old_image     = $image_path;
        $has_new_image = (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK);
        $image_valid   = true;

        if ($has_new_image) {
            $upload_error = '';
            $stored       = about_banner_store_upload($_FILES['image'], $upload_error);

            if ($stored === false) {
                $response['message'] = $upload_error;
                $image_valid = false;
            } else {
                $image_path = $stored;
            }
        }

        if ($image_valid) {
            $save = $pdo->prepare("
                INSERT INTO `about_banner_section`
                    (`id`, `eyebrow`, `script_title`, `title_line1`, `title_line2`, `description`, `image`)
                VALUES (:id, :eyebrow, :script, :t1, :t2, :desc, :image)
                ON DUPLICATE KEY UPDATE
                    `eyebrow`      = VALUES(`eyebrow`),
                    `script_title` = VALUES(`script_title`),
                    `title_line1`  = VALUES(`title_line1`),
                    `title_line2`  = VALUES(`title_line2`),
                    `description`  = VALUES(`description`),
                    `image`        = VALUES(`image`)
            ");

            $saved = $save->execute([
                ':id'      => ABOUT_BANNER_ROW_ID,
                ':eyebrow' => $eyebrow,
                ':script'  => $script_title,
                ':t1'      => $title_line1,
                ':t2'      => $title_line2,
                ':desc'    => $description,
                ':image'   => $image_path
            ]);

            if ($saved) {
                // Delete previous upload if replaced and not a core asset
                if ($has_new_image
                    && !empty($old_image)
                    && $old_image !== $image_path
                    && strpos($old_image, ABOUT_BANNER_UPLOAD_REL) === 0) {
                    $old_file = dirname(__DIR__) . '/' . ltrim($old_image, '/');
                    if (file_exists($old_file) && is_file($old_file)) {
                        @unlink($old_file);
                    }
                }

                $response['success'] = true;
                $response['message'] = 'About page banner updated successfully!';
                if ($has_new_image) {
                    $response['image'] = rk_admin_image_url($image_path);
                }
            } else {
                if ($has_new_image && $image_path !== $old_image) {
                    @unlink(dirname(__DIR__) . '/' . ltrim($image_path, '/'));
                }
                $response['message'] = 'Database error while saving the about page banner.';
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
    header('Location: about-banner');
    exit;
}

// --------------------------------------------------------------------------
// LOAD CURRENT CONTENT FOR THE FORM
// --------------------------------------------------------------------------
$banner = about_banner_load($pdo) ?: [
    'eyebrow'      => 'Built on Handloom Heritage',
    'script_title' => 'nine yards of it',
    'title_line1'  => 'Clothing Store',
    'title_line2'  => 'Handloom Weaves',
    'description'  => 'We bring life to pure silk threads, turning simple moments into lasting impressions with our blend of heritage craftsmanship and regal elegance. Join us on a journey where every weave is a testament to our passion for traditional saree artistry.',
    'image'        => DEFAULT_BANNER_IMAGE
];

$banner_image_url = !empty($banner['image']) ? rk_admin_image_url($banner['image']) : rk_admin_image_url(DEFAULT_BANNER_IMAGE);

$admin_title    = 'About Page Hero Banner';
$admin_subtitle = 'Manage the top banner headings, accent script, copy, and background image on the About Us page.';
$admin_page     = 'about-banner';

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="assets/css/admin-about-banner.css?v=<?php echo rk_asset_v('assets/css/admin-about-banner.css'); ?>">

<!-- Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">About Page Hero Banner</h2>
        <p class="admin-page-header__subtitle">Manage the banner title, badge, accent script, description, and background image for the About Us page.</p>
    </div>
    <div class="admin-page-header__actions">
        <button type="submit" form="aboutBannerForm" class="admin-btn admin-btn--primary" id="aboutBannerSubmitBtn">
            <i class="bi bi-check2" aria-hidden="true"></i>
            <span class="btn-text">Save Changes</span>
        </button>
    </div>
</div>

<form id="aboutBannerForm" class="admin-product-form" enctype="multipart/form-data" method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">

    <div class="admin-product-layout">

        <!-- ==============================================================
             LEFT / MAIN COLUMN — headings, accent script and description
             ============================================================== -->
        <div class="admin-product-layout__main">

            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Banner Content</h3>
                        <p class="admin-form-card__subtitle">Configure the pill badge, accent script flourish, main headings, and description.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">

                    <!-- FIELD 1: BADGE / EYEBROW TEXT -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="bannerEyebrow">
                            Pill Badge Text
                            <small class="admin-form-optional">(Displays in the floating pill above the script)</small>
                        </label>
                        <input type="text"
                               id="bannerEyebrow"
                               name="eyebrow"
                               class="admin-form-input"
                               value="<?php echo htmlspecialchars($banner['eyebrow']); ?>"
                               placeholder="e.g. Built on Handloom Heritage"
                               maxlength="150"
                               autocomplete="off">
                    </div>

                    <!-- FIELD 2: ACCENT SCRIPT TEXT -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="bannerScriptTitle">
                            Cursive Accent Script
                            <small class="admin-form-optional">(Gold flourish text in Satisfy script)</small>
                        </label>
                        <input type="text"
                               id="bannerScriptTitle"
                               name="script_title"
                               class="admin-form-input admin-form-input--script"
                               value="<?php echo htmlspecialchars($banner['script_title']); ?>"
                               placeholder="e.g. nine yards of it"
                               maxlength="150"
                               autocomplete="off">
                    </div>

                    <!-- FIELD 3: MAIN HEADING LINES -->
                    <div class="admin-form-grid-2">
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="bannerTitleLine1">
                                Title Line 1 <span class="req">*</span>
                            </label>
                            <input type="text"
                                   id="bannerTitleLine1"
                                   name="title_line1"
                                   class="admin-form-input"
                                   value="<?php echo htmlspecialchars($banner['title_line1']); ?>"
                                   placeholder="e.g. Clothing Store"
                                   required
                                   maxlength="150"
                                   autocomplete="off">
                        </div>

                        <div class="admin-form-group">
                            <label class="admin-form-label" for="bannerTitleLine2">
                                Title Line 2
                                <small class="admin-form-optional">(Optional second line)</small>
                            </label>
                            <input type="text"
                                   id="bannerTitleLine2"
                                   name="title_line2"
                                   class="admin-form-input"
                                   value="<?php echo htmlspecialchars($banner['title_line2']); ?>"
                                   placeholder="e.g. Handloom Weaves"
                                   maxlength="150"
                                   autocomplete="off">
                        </div>
                    </div>

                    <!-- FIELD 4: BANNER DESCRIPTION -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="bannerDescription">
                            Banner Description
                        </label>
                        <textarea id="bannerDescription"
                                  name="description"
                                  class="admin-form-textarea"
                                  rows="4"
                                  placeholder="Paragraph shown below the banner heading."><?php echo htmlspecialchars($banner['description']); ?></textarea>
                        <p class="admin-form-hint">Brief editorial statement celebrating the heritage, weaves, and artistry of Clothing Store.</p>
                    </div>

                </div>
            </div>

            <!-- LIVE PREVIEW CARD (REAL-TIME WYSIWYG) -->
            <div class="admin-form-card admin-banner-preview-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">
                            <i class="bi bi-eye" aria-hidden="true" style="margin-right: 6px; color: var(--admin-accent);"></i>
                            Live Storefront Preview
                        </h3>
                        <p class="admin-form-card__subtitle">Real-time simulation of how this banner appears on the storefront About Us page.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">
                    <div class="admin-banner-preview" id="bannerLivePreview"
                         style="background-image: linear-gradient(180deg, rgba(30, 4, 7, 0.68) 0%, rgba(18, 2, 4, 0.92) 100%), url('<?php echo htmlspecialchars($banner_image_url); ?>');">
                        <div class="admin-banner-preview__inner">
                            <span class="admin-banner-preview__eyebrow" id="previewEyebrow"
                                  style="<?php echo empty($banner['eyebrow']) ? 'display: none;' : ''; ?>">
                                <?php echo htmlspecialchars($banner['eyebrow']); ?>
                            </span>
                            <span class="admin-banner-preview__script" id="previewScript"
                                  style="<?php echo empty($banner['script_title']) ? 'display: none;' : ''; ?>">
                                <?php echo htmlspecialchars($banner['script_title']); ?>
                            </span>
                            <h2 class="admin-banner-preview__title" id="previewTitle">
                                <span id="previewTitle1"><?php echo htmlspecialchars($banner['title_line1']); ?></span>
                                <span id="previewTitle2Break" style="<?php echo empty($banner['title_line2']) ? 'display: none;' : ''; ?>"><br></span>
                                <span id="previewTitle2" style="<?php echo empty($banner['title_line2']) ? 'display: none;' : ''; ?>"><?php echo htmlspecialchars($banner['title_line2']); ?></span>
                            </h2>
                            <p class="admin-banner-preview__desc" id="previewDesc"
                               style="<?php echo empty($banner['description']) ? 'display: none;' : ''; ?>">
                                <?php echo nl2br(htmlspecialchars($banner['description'])); ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- ==============================================================
             RIGHT / SIDE COLUMN — background image upload
             ============================================================== -->
        <div class="admin-product-layout__side">

            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Banner Background Image</h3>
                        <p class="admin-form-card__subtitle">Full-width atmospheric image behind the dark gradient overlay.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">
                    <div class="admin-form-group">
                        <div class="admin-file-dropzone<?php echo $banner_image_url ? ' has-preview' : ''; ?>" id="bannerDropzone">
                            <input type="file"
                                   id="bannerImage"
                                   name="image"
                                   accept="image/jpeg,image/png,image/webp,image/gif"
                                   aria-label="Upload about banner background image">

                            <!-- Idle View -->
                            <div class="admin-file-dropzone__idle">
                                <i class="bi bi-cloud-arrow-up admin-file-dropzone__icon" aria-hidden="true"></i>
                                <span class="admin-file-dropzone__text">Click or drag banner image to upload</span>
                                <span class="admin-file-dropzone__sub">JPG, PNG, WEBP, GIF up to 5MB</span>
                            </div>

                            <!-- Preview View -->
                            <div class="admin-file-dropzone__preview">
                                <img id="bannerDropzoneThumb"
                                     src="<?php echo htmlspecialchars($banner_image_url); ?>"
                                     alt="Banner preview"
                                     class="admin-file-dropzone__thumb admin-file-dropzone__thumb--banner">
                                <div class="admin-file-dropzone__info">
                                    <span class="admin-file-dropzone__filename" id="bannerDropzoneFilename">Current Banner Image</span>
                                    <span class="admin-file-dropzone__status" id="bannerDropzoneStatus">Click or drop new image to replace</span>
                                </div>
                            </div>
                        </div>
                        <p class="admin-form-hint">Recommended dimensions: 1920 &times; 800px or wider landscape. High-resolution imagery of handloom silk weaving creates the best ambiance.</p>
                    </div>
                </div>
            </div>

            <!-- SECTION INFORMATION CARD -->
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Section Details</h3>
                    </div>
                </div>
                <div class="admin-form-card__body">
                    <div class="admin-detail-meta">
                        <div class="admin-detail-meta__item">
                            <span class="admin-detail-meta__label">Frontend Page:</span>
                            <span class="admin-detail-meta__val"><code>about.php</code> (Section 1)</span>
                        </div>
                        <div class="admin-detail-meta__item">
                            <span class="admin-detail-meta__label">CSS Class:</span>
                            <span class="admin-detail-meta__val"><code>.about-hero</code></span>
                        </div>
                        <div class="admin-detail-meta__item">
                            <span class="admin-detail-meta__label">Database Table:</span>
                            <span class="admin-detail-meta__val"><code>about_banner_section</code></span>
                        </div>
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

<script src="assets/js/admin-about-banner.js?v=<?php echo rk_asset_v('assets/js/admin-about-banner.js'); ?>"></script>

<?php
require_once __DIR__ . '/includes/footer.php';
