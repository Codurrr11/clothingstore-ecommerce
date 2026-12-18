<?php
/**
 * RK ADMIN — SITE BRANDING & SOCIAL LINKS MANAGEMENT
 *
 * Configures the storefront visual identity:
 * 1. Primary Header Logo
 * 2. Site Favicon / Browser Tab Icon
 * 3. Deep Footer Logo
 * 4. Social Media URLs (Instagram, Facebook, WhatsApp, Pinterest, YouTube)
 *
 * Saves seamlessly via AJAX with Post-Redirect-Get fallback.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

const BRANDING_UPLOAD_DIR = __DIR__ . '/../uploads/branding/';
const BRANDING_UPLOAD_REL = 'uploads/branding/';

require_once __DIR__ . '/includes/cashfree-settings-handler.php';

/**
 * Validates and stores an uploaded branding asset.
 */
function branding_store_upload(array $file, string $type, ?string &$error): ?string {
    $stored = rk_store_upload($file, [
        'dir'          => BRANDING_UPLOAD_DIR,
        'rel'          => BRANDING_UPLOAD_REL,
        'name'         => 'brand_' . preg_replace('/[^a-z0-9_-]/i', '', $type) . '_' . bin2hex(random_bytes(6)) . '_' . time(),
        'exts'         => ['png', 'jpg', 'jpeg', 'webp', 'svg', 'ico'],
        'mimes'        => ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml', 'image/x-icon', 'image/vnd.microsoft.icon'],
        'max_mb'       => 4,
        // Some systems report SVG and ICO files under these types
        'mime_aliases' => [
            'svg' => ['text/plain' => 'image/svg+xml', 'text/xml' => 'image/svg+xml', 'image/svg+xml' => 'image/svg+xml'],
            'ico' => ['image/x-icon' => 'image/x-icon', 'image/vnd.microsoft.icon' => 'image/x-icon', 'application/octet-stream' => 'image/x-icon'],
        ],
        'msg_size'     => 'File size must not exceed 4MB.',
        'msg_ext'      => 'Allowed formats: PNG, JPG, WEBP, SVG, ICO.',
        'msg_mime'     => 'Invalid image file content type (%mime).',
        'msg_save'     => 'Failed to save uploaded file. Check folder permissions.',
    ], $error);
    return $stored === false ? null : $stored;
}

// --------------------------------------------------------------------------
// HANDLE FORM SUBMISSION (POST)
// --------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_ajax    = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    $csrf_token = $_POST['csrf_token'] ?? '';

    $response = ['success' => false, 'message' => ''];

    if (!verify_csrf_token($csrf_token)) {
        $response['message'] = 'Security validation failed or session expired. Please refresh the page.';
    } else {
        $current = get_site_settings($pdo);

        $header_logo = $current['header_logo'];
        $favicon     = $current['favicon'];
        $footer_logo = $current['footer_logo'];

        $social_instagram = trim($_POST['social_instagram'] ?? '');
        $social_facebook  = trim($_POST['social_facebook'] ?? '');
        $social_whatsapp  = trim($_POST['social_whatsapp'] ?? '');
        $social_pinterest = trim($_POST['social_pinterest'] ?? '');
        $social_youtube   = trim($_POST['social_youtube'] ?? '');
        $contact_phone     = trim($_POST['contact_phone'] ?? '');
        $contact_email     = trim($_POST['contact_email'] ?? '');
        $store_hours       = trim($_POST['store_hours'] ?? '');
        $response_time     = trim($_POST['response_time'] ?? '');
        $call_support_text = trim($_POST['call_support_text'] ?? '');
        $email_support_text= trim($_POST['email_support_text'] ?? '');
        $primary_address   = trim($_POST['primary_address'] ?? '');

        $has_error = false;

        // Process Header Logo Upload
        if (!empty($_FILES['header_logo']['name']) && $_FILES['header_logo']['error'] === UPLOAD_ERR_OK) {
            $err = null;
            $new_path = branding_store_upload($_FILES['header_logo'], 'header', $err);
            if ($new_path) {
                if (!empty($header_logo) && strpos($header_logo, BRANDING_UPLOAD_REL) === 0 && file_exists(dirname(__DIR__) . '/' . $header_logo)) {
                    @unlink(dirname(__DIR__) . '/' . $header_logo);
                }
                $header_logo = $new_path;
            } else {
                $response['message'] = 'Header Logo: ' . $err;
                $has_error = true;
            }
        }

        // Process Favicon Upload
        if (!$has_error && !empty($_FILES['favicon']['name']) && $_FILES['favicon']['error'] === UPLOAD_ERR_OK) {
            $err = null;
            $new_path = branding_store_upload($_FILES['favicon'], 'favicon', $err);
            if ($new_path) {
                if (!empty($favicon) && strpos($favicon, BRANDING_UPLOAD_REL) === 0 && file_exists(dirname(__DIR__) . '/' . $favicon)) {
                    @unlink(dirname(__DIR__) . '/' . $favicon);
                }
                $favicon = $new_path;
            } else {
                $response['message'] = 'Favicon: ' . $err;
                $has_error = true;
            }
        }

        // Process Footer Logo Upload
        if (!$has_error && !empty($_FILES['footer_logo']['name']) && $_FILES['footer_logo']['error'] === UPLOAD_ERR_OK) {
            $err = null;
            $new_path = branding_store_upload($_FILES['footer_logo'], 'footer', $err);
            if ($new_path) {
                if (!empty($footer_logo) && strpos($footer_logo, BRANDING_UPLOAD_REL) === 0 && file_exists(dirname(__DIR__) . '/' . $footer_logo)) {
                    @unlink(dirname(__DIR__) . '/' . $footer_logo);
                }
                $footer_logo = $new_path;
            } else {
                $response['message'] = 'Footer Logo: ' . $err;
                $has_error = true;
            }
        }

        if (!$has_error) {
            $stmt = $pdo->prepare("
                UPDATE `site_settings` SET
                    `header_logo`      = :header_logo,
                    `favicon`          = :favicon,
                    `footer_logo`      = :footer_logo,
                    `social_instagram` = :social_instagram,
                    `social_facebook`  = :social_facebook,
                    `social_whatsapp`  = :social_whatsapp,
                    `social_pinterest` = :social_pinterest,
                    `social_youtube`   = :social_youtube,
                    `contact_phone`    = :contact_phone,
                    `contact_email`    = :contact_email,
                    `store_hours`      = :store_hours,
                    `response_time`    = :response_time,
                    `call_support_text`= :call_support_text,
                    `email_support_text`= :email_support_text,
                    `primary_address`  = :primary_address,
                    `updated_at`       = NOW()
                WHERE `id` = 1
            ");

            $saved = $stmt->execute([
                ':header_logo'      => $header_logo,
                ':favicon'          => $favicon,
                ':footer_logo'      => $footer_logo,
                ':social_instagram' => $social_instagram,
                ':social_facebook'  => $social_facebook,
                ':social_whatsapp'  => $social_whatsapp,
                ':social_pinterest' => $social_pinterest,
                ':social_youtube'   => $social_youtube,
                ':contact_phone'    => $contact_phone,
                ':contact_email'    => $contact_email,
                ':store_hours'      => $store_hours,
                ':response_time'    => $response_time,
                ':call_support_text'=> $call_support_text,
                ':email_support_text'=> $email_support_text,
                ':primary_address'  => $primary_address
            ]);

            if ($saved) {
                $response['success'] = true;
                $response['message'] = 'Site branding and social media URLs updated successfully!';
                $response['header_logo_url'] = rk_admin_image_url($header_logo);
                $response['favicon_url']     = rk_admin_image_url($favicon);
                $response['footer_logo_url'] = rk_admin_image_url($footer_logo);
            } else {
                $response['message'] = 'Database update failed. Please try again.';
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
    header('Location: site-branding');
    exit;
}

// --------------------------------------------------------------------------
// LOAD CURRENT SETTINGS FOR FORM DISPLAY
// --------------------------------------------------------------------------
$branding = get_site_settings($pdo);

$header_logo_url = rk_admin_image_url($branding['header_logo'] ?? 'assets/images/logo/clothingstore-logo.webp');
$favicon_url     = rk_admin_image_url($branding['favicon'] ?? 'assets/images/logo/clothingstore-favicon.ico');
$footer_logo_url = rk_admin_image_url($branding['footer_logo'] ?? 'assets/images/logo/clothingstore-logo.webp');

$admin_title    = 'Website Settings';
$admin_subtitle = 'Configure the storefront header logo, browser favicon, footer logo, and social media URLs.';
$admin_page     = 'site-branding';

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="assets/css/admin-branding.css?v=<?php echo rk_asset_v('assets/css/admin-branding.css'); ?>">

<!-- Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">Website Settings</h2>
        <p class="admin-page-header__subtitle">Manage logos, contact details, social links and <a href="#cashfree-settings">Cashfree payments ↗</a>.</p>
    </div>
    <div class="admin-page-header__actions">
        <button type="submit" form="brandingForm" class="admin-btn admin-btn--primary" id="brandingSubmitBtn">
            <i class="bi bi-check2" aria-hidden="true"></i>
            <span class="btn-text">Save Branding</span>
        </button>
    </div>
</div>

<!-- Live Feedback Notification Banner Container -->
<div id="brandingAlertContainer" style="margin-bottom: 20px;">
<?php if (!empty($_SESSION['flash_msg'])): ?>
    <?php 
    $flash_type = $_SESSION['flash_type'] ?? 'success';
    $flash_msg  = $_SESSION['flash_msg'];
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
    $alert_icon = ($flash_type === 'success') ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill';
    ?>
    <div class="admin-alert admin-alert--<?php echo htmlspecialchars($flash_type); ?>" role="alert">
        <div class="admin-alert__body">
            <i class="bi <?php echo $alert_icon; ?> admin-alert__icon" aria-hidden="true"></i>
            <div><?php echo htmlspecialchars($flash_msg); ?></div>
        </div>
        <button type="button" class="admin-alert__close" onclick="this.closest('.admin-alert').remove();" aria-label="Dismiss alert">&times;</button>
    </div>
<?php endif; ?>
</div>

<form id="brandingForm" class="admin-product-form" enctype="multipart/form-data" method="POST" action="site-branding">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">

    <div class="admin-product-layout">

        <!-- ==============================================================
             LEFT / MAIN COLUMN: Logo Uploads & Social URLs
             ============================================================== -->
        <div class="admin-product-layout__main">

            <!-- SECTION 1: LOGOS & FAVICON -->
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">
                            <i class="bi bi-images" style="margin-right: 6px; color: var(--admin-accent);"></i>
                            Brand Logos &amp; Favicon
                        </h3>
                        <p class="admin-form-card__subtitle">Upload transparent PNG, SVG, or WEBP files for crisp rendering across all screen resolutions.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">
                    <div class="admin-branding-grid">

                        <!-- 1. HEADER LOGO -->
                        <div class="admin-branding-upload-card">
                            <div class="admin-branding-upload-card__header">
                                <h4 class="admin-branding-upload-card__title">
                                    <i class="bi bi-layout-text-window-reverse"></i>
                                    Header Logo
                                </h4>
                                <span class="admin-branding-upload-card__badge">Storefront Nav</span>
                            </div>

                            <div class="admin-branding-preview-box" id="headerLogoBox">
                                <img src="<?php echo htmlspecialchars($header_logo_url); ?>" id="previewHeaderLogo" alt="Header Logo">
                            </div>

                            <div class="admin-branding-upload-meta">
                                <strong>Recommended:</strong> Transparent PNG or SVG.<br>
                                Dimensions: ~360×80px (Max 4MB).
                            </div>

                            <input type="file"
                                   id="inputHeaderLogo"
                                   name="header_logo"
                                   class="admin-branding-file-input"
                                   accept=".png,.jpg,.jpeg,.webp,.svg">

                            <div class="admin-branding-actions">
                                <label for="inputHeaderLogo" class="admin-branding-btn-upload">
                                    <i class="bi bi-upload"></i>
                                    <span>Upload New Logo</span>
                                </label>
                            </div>
                        </div>

                        <!-- 2. FAVICON -->
                        <div class="admin-branding-upload-card" id="branding-favicon">
                            <div class="admin-branding-upload-card__header">
                                <h4 class="admin-branding-upload-card__title">
                                    <i class="bi bi-browser-chrome"></i>
                                    Browser Favicon
                                </h4>
                                <span class="admin-branding-upload-card__badge">Tab Emblem</span>
                            </div>

                            <div class="admin-branding-preview-box admin-branding-preview-box--favicon" id="faviconBox">
                                <img src="<?php echo htmlspecialchars($favicon_url); ?>" id="previewFavicon" alt="Favicon">
                            </div>

                            <div class="admin-branding-upload-meta">
                                <strong>Recommended:</strong> Square PNG, SVG, or ICO.<br>
                                Dimensions: 64×64 or 128×128px.
                            </div>

                            <input type="file"
                                   id="inputFavicon"
                                   name="favicon"
                                   class="admin-branding-file-input"
                                   accept=".png,.ico,.svg,.webp,.jpg">

                            <div class="admin-branding-actions">
                                <label for="inputFavicon" class="admin-branding-btn-upload">
                                    <i class="bi bi-upload"></i>
                                    <span>Upload Favicon</span>
                                </label>
                            </div>
                        </div>

                        <!-- 3. FOOTER LOGO -->
                        <div class="admin-branding-upload-card">
                            <div class="admin-branding-upload-card__header">
                                <h4 class="admin-branding-upload-card__title">
                                    <i class="bi bi-layout-wtf"></i>
                                    Footer Logo
                                </h4>
                                <span class="admin-branding-upload-card__badge">Dark Ground</span>
                            </div>

                            <div class="admin-branding-preview-box admin-branding-preview-box--dark" id="footerLogoBox">
                                <img src="<?php echo htmlspecialchars($footer_logo_url); ?>" id="previewFooterLogo" alt="Footer Logo">
                            </div>

                            <div class="admin-branding-upload-meta">
                                <strong>Recommended:</strong> Transparent PNG or SVG.<br>
                                Displays over deep luxury burgundy background.
                            </div>

                            <input type="file"
                                   id="inputFooterLogo"
                                   name="footer_logo"
                                   class="admin-branding-file-input"
                                   accept=".png,.jpg,.jpeg,.webp,.svg">

                            <div class="admin-branding-actions">
                                <label for="inputFooterLogo" class="admin-branding-btn-upload">
                                    <i class="bi bi-upload"></i>
                                    <span>Upload Footer Logo</span>
                                </label>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <!-- SECTION 2: SOCIAL MEDIA URLS -->
            <div class="admin-form-card" id="branding-socials">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">
                            <i class="bi bi-share" style="margin-right: 6px; color: var(--admin-accent);"></i>
                            Footer Social Media Links
                        </h3>
                        <p class="admin-form-card__subtitle">Enter complete profile URLs or direct messaging links. Leave blank to hide individual icons if needed.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">

                    <!-- Instagram -->
                    <div class="admin-social-input-row">
                        <div class="admin-social-icon-badge admin-social-icon-badge--instagram" title="Instagram">
                            <i class="bi bi-instagram"></i>
                        </div>
                        <div class="admin-form-group" style="flex: 1; margin-bottom: 0;">
                            <label class="admin-form-label" for="socialInstagram">Instagram Profile URL</label>
                            <input type="url"
                                   id="socialInstagram"
                                   name="social_instagram"
                                   class="admin-form-input"
                                   value="<?php echo htmlspecialchars($branding['social_instagram'] ?? ''); ?>"
                                   placeholder="https://www.instagram.com/clothingstore"
                                   autocomplete="off">
                        </div>
                    </div>

                    <!-- Facebook -->
                    <div class="admin-social-input-row">
                        <div class="admin-social-icon-badge admin-social-icon-badge--facebook" title="Facebook">
                            <i class="bi bi-facebook"></i>
                        </div>
                        <div class="admin-form-group" style="flex: 1; margin-bottom: 0;">
                            <label class="admin-form-label" for="socialFacebook">Facebook Page URL</label>
                            <input type="url"
                                   id="socialFacebook"
                                   name="social_facebook"
                                   class="admin-form-input"
                                   value="<?php echo htmlspecialchars($branding['social_facebook'] ?? ''); ?>"
                                   placeholder="https://www.facebook.com/clothingstore"
                                   autocomplete="off">
                        </div>
                    </div>

                    <!-- WhatsApp -->
                    <div class="admin-social-input-row">
                        <div class="admin-social-icon-badge admin-social-icon-badge--whatsapp" title="WhatsApp">
                            <i class="bi bi-whatsapp"></i>
                        </div>
                        <div class="admin-form-group" style="flex: 1; margin-bottom: 0;">
                            <label class="admin-form-label" for="socialWhatsapp">WhatsApp Direct Link / Number</label>
                            <input type="text"
                                   id="socialWhatsapp"
                                   name="social_whatsapp"
                                   class="admin-form-input"
                                   value="<?php echo htmlspecialchars($branding['social_whatsapp'] ?? ''); ?>"
                                   placeholder="https://wa.me/919876543210"
                                   autocomplete="off">
                        </div>
                    </div>

                    <!-- Pinterest -->
                    <div class="admin-social-input-row">
                        <div class="admin-social-icon-badge admin-social-icon-badge--pinterest" title="Pinterest">
                            <i class="bi bi-pinterest"></i>
                        </div>
                        <div class="admin-form-group" style="flex: 1; margin-bottom: 0;">
                            <label class="admin-form-label" for="socialPinterest">Pinterest Profile URL</label>
                            <input type="url"
                                   id="socialPinterest"
                                   name="social_pinterest"
                                   class="admin-form-input"
                                   value="<?php echo htmlspecialchars($branding['social_pinterest'] ?? ''); ?>"
                                   placeholder="https://www.pinterest.com/clothingstore"
                                   autocomplete="off">
                        </div>
                    </div>

                    <!-- YouTube -->
                    <div class="admin-social-input-row">
                        <div class="admin-social-icon-badge admin-social-icon-badge--youtube" title="YouTube">
                            <i class="bi bi-youtube"></i>
                        </div>
                        <div class="admin-form-group" style="flex: 1; margin-bottom: 0;">
                            <label class="admin-form-label" for="socialYoutube">YouTube Channel URL</label>
                            <input type="url"
                                   id="socialYoutube"
                                   name="social_youtube"
                                   class="admin-form-input"
                                   value="<?php echo htmlspecialchars($branding['social_youtube'] ?? ''); ?>"
                                   placeholder="https://www.youtube.com/@clothingstore"
                                   autocomplete="off">
                        </div>
                    </div>

                </div>
            </div>

            <!-- SECTION 3: CUSTOMER CONTACT DETAILS -->
            <div class="admin-form-card" id="branding-contact">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title"><i class="bi bi-headset" style="margin-right:6px;color:var(--admin-accent);"></i>Customer Contact Details</h3>
                        <p class="admin-form-card__subtitle">Used by the storefront footer and Contact page support cards.</p>
                    </div>
                </div>
                <div class="admin-form-card__body">
                    <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;">
                        <div class="admin-form-group"><label class="admin-form-label" for="contactPhone">Support Phone</label><input class="admin-form-input" id="contactPhone" name="contact_phone" value="<?php echo htmlspecialchars($branding['contact_phone'] ?? ''); ?>"></div>
                        <div class="admin-form-group"><label class="admin-form-label" for="contactEmail">Support Email</label><input type="email" class="admin-form-input" id="contactEmail" name="contact_email" value="<?php echo htmlspecialchars($branding['contact_email'] ?? ''); ?>"></div>
                        <div class="admin-form-group"><label class="admin-form-label" for="storeHours">Store Hours</label><input class="admin-form-input" id="storeHours" name="store_hours" value="<?php echo htmlspecialchars($branding['store_hours'] ?? ''); ?>"></div>
                        <div class="admin-form-group"><label class="admin-form-label" for="responseTime">Average Response Time</label><input class="admin-form-input" id="responseTime" name="response_time" value="<?php echo htmlspecialchars($branding['response_time'] ?? ''); ?>"></div>
                    </div>
                    <div class="admin-form-group"><label class="admin-form-label" for="callSupportText">Call Support Description</label><textarea class="admin-form-input" id="callSupportText" name="call_support_text" rows="3"><?php echo htmlspecialchars($branding['call_support_text'] ?? ''); ?></textarea></div>
                    <div class="admin-form-group"><label class="admin-form-label" for="emailSupportText">Email Support Description</label><textarea class="admin-form-input" id="emailSupportText" name="email_support_text" rows="3"><?php echo htmlspecialchars($branding['email_support_text'] ?? ''); ?></textarea></div>
                    <div class="admin-form-group" style="margin-bottom:0;"><label class="admin-form-label" for="primaryAddress">Primary Store Address</label><textarea class="admin-form-input" id="primaryAddress" name="primary_address" rows="3"><?php echo htmlspecialchars($branding['primary_address'] ?? ''); ?></textarea></div>
                </div>
            </div>

        </div>

        <!-- ==============================================================
             RIGHT / SIDEBAR COLUMN: Live Storefront Simulators
             ============================================================== -->
        <div class="admin-product-layout__side">

            <!-- 1. BROWSER TAB SIMULATOR -->
            <div class="admin-simulator-card">
                <div class="admin-simulator-card__header">
                    <h4 class="admin-simulator-card__title">
                        <i class="bi bi-browser-chrome" style="color: var(--admin-accent);"></i>
                        Browser Tab Preview
                    </h4>
                </div>
                <div class="admin-simulator-stage" style="padding-bottom: 12px;">
                    <div class="admin-tab-mock">
                        <div class="admin-tab-mock__pill">
                            <img src="<?php echo htmlspecialchars($favicon_url); ?>" id="simTabFavicon" class="admin-tab-mock__favicon" alt="Tab Icon">
                            <span class="text-truncate">Clothing Store | Pure Silks</span>
                        </div>
                    </div>
                    <div style="height: 14px; background: #ffffff; border: 1px solid #dcdfe4; border-top: none; border-radius: 0 0 6px 6px;"></div>
                </div>
            </div>

            <!-- 2. STOREFRONT HEADER SIMULATOR -->
            <div class="admin-simulator-card">
                <div class="admin-simulator-card__header">
                    <h4 class="admin-simulator-card__title">
                        <i class="bi bi-window" style="color: var(--admin-accent);"></i>
                        Header Simulation
                    </h4>
                    <span style="font-size: 11px; color: var(--admin-text-subtle);">Desktop View</span>
                </div>
                <div class="admin-simulator-stage">
                    <div class="admin-header-mock">
                        <div class="admin-header-mock__nav">
                            <span>ABOUT</span>
                            <span>CONTACT</span>
                            <span>BLOG</span>
                        </div>
                        <img src="<?php echo htmlspecialchars($header_logo_url); ?>" id="simHeaderLogo" class="admin-header-mock__logo" alt="Header Simulation">
                        <div style="display: flex; gap: 10px; color: #78716c; font-size: 14px;">
                            <i class="bi bi-search"></i>
                            <i class="bi bi-heart"></i>
                            <i class="bi bi-bag"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. FOOTER SIMULATOR -->
            <div class="admin-simulator-card">
                <div class="admin-simulator-card__header">
                    <h4 class="admin-simulator-card__title">
                        <i class="bi bi-moon-stars" style="color: var(--admin-accent);"></i>
                        Footer Simulation
                    </h4>
                    <span style="font-size: 11px; color: var(--admin-text-subtle);">Burgundy Ground</span>
                </div>
                <div class="admin-simulator-stage">
                    <div class="admin-footer-mock">
                        <img src="<?php echo htmlspecialchars($footer_logo_url); ?>" id="simFooterLogo" class="admin-footer-mock__logo" alt="Footer Simulation">
                        <p style="font-size: 12px; color: #a89f91; line-height: 1.5; margin-bottom: 12px;">
                            Modern menswear &amp; everyday essentials from Kota.
                        </p>
                        <div class="admin-footer-mock__socials">
                            <a href="<?php echo htmlspecialchars($branding['social_instagram'] ?? '#'); ?>" target="_blank" class="admin-footer-mock__social-btn" id="simLinkInstagram" title="Instagram">
                                <i class="bi bi-instagram"></i>
                            </a>
                            <a href="<?php echo htmlspecialchars($branding['social_facebook'] ?? '#'); ?>" target="_blank" class="admin-footer-mock__social-btn" id="simLinkFacebook" title="Facebook">
                                <i class="bi bi-facebook"></i>
                            </a>
                            <a href="<?php echo htmlspecialchars($branding['social_whatsapp'] ?? '#'); ?>" target="_blank" class="admin-footer-mock__social-btn" id="simLinkWhatsapp" title="WhatsApp">
                                <i class="bi bi-whatsapp"></i>
                            </a>
                            <a href="<?php echo htmlspecialchars($branding['social_pinterest'] ?? '#'); ?>" target="_blank" class="admin-footer-mock__social-btn" id="simLinkPinterest" title="Pinterest">
                                <i class="bi bi-pinterest"></i>
                            </a>
                            <a href="<?php echo htmlspecialchars($branding['social_youtube'] ?? '#'); ?>" target="_blank" class="admin-footer-mock__social-btn" id="simLinkYoutube" title="YouTube">
                                <i class="bi bi-youtube"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>
</form>

<?php require __DIR__ . '/includes/cashfree-settings-form.php'; ?>

<!-- Non-AJAX Flash Message Data Element (Picked up automatically by admin.js and admin-site-branding.js) -->
<?php if (!empty($_SESSION['flash_msg'])): ?>
    <div id="adminFlashMessage"
         data-message="<?php echo htmlspecialchars($_SESSION['flash_msg']); ?>"
         data-type="<?php echo htmlspecialchars($_SESSION['flash_type'] ?? 'success'); ?>"
         hidden></div>
    <?php unset($_SESSION['flash_msg'], $_SESSION['flash_type']); ?>
<?php endif; ?>

<script src="assets/js/admin-site-branding.js?v=<?php echo rk_asset_v('assets/js/admin-site-branding.js'); ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
