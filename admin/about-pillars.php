<?php
/**
 * RK ADMIN — ABOUT PAGE / PILLARS & SERVICES MANAGEMENT
 *
 * Drives the storefront floating overlap card on about.php (Section 2).
 * Manages the card headline and each of the three pillar columns
 * (Services, Heritage, Shop) with icons, labels, copy, and links.
 *
 * Saves via AJAX with a Post-Redirect-Get fallback.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

// --------------------------------------------------------------------------
// PROCESS FORM SUBMISSION (AJAX & PRG FALLBACK)
// --------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_ajax    = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    $csrf_token = $_POST['csrf_token'] ?? '';

    $response = ['success' => false, 'message' => ''];

    $heading_line1 = trim($_POST['heading_line1'] ?? '');
    $heading_line2 = trim($_POST['heading_line2'] ?? '');
    $pillars_data  = $_POST['pillars'] ?? [];

    if (!verify_csrf_token($csrf_token)) {
        $response['message'] = 'Security validation failed or session expired. Please refresh the page.';
    } elseif ($heading_line1 === '') {
        $response['message'] = 'Please provide the primary card heading.';
    } elseif (mb_strlen($heading_line1) > 200 || mb_strlen($heading_line2) > 200) {
        $response['message'] = 'Heading lines must not exceed 200 characters each.';
    } elseif (!is_array($pillars_data) || count($pillars_data) === 0) {
        $response['message'] = 'Pillar details are required.';
    } else {
        $valid = true;
        foreach ($pillars_data as $pid => $p) {
            $label = trim($p['label'] ?? '');
            $desc  = trim($p['description'] ?? '');
            if ($label === '') {
                $response['message'] = 'Each pillar must have a label.';
                $valid = false;
                break;
            }
            if ($desc === '') {
                $response['message'] = 'Each pillar must have a description.';
                $valid = false;
                break;
            }
        }

        if ($valid) {
            // 1. Save heading
            $stmt_heading = $pdo->prepare("
                INSERT INTO `about_pillars_section` (`id`, `heading_line1`, `heading_line2`)
                VALUES (1, :h1, :h2)
                ON DUPLICATE KEY UPDATE
                    `heading_line1` = VALUES(`heading_line1`),
                    `heading_line2` = VALUES(`heading_line2`)
            ");
            $stmt_heading->execute([
                ':h1' => $heading_line1,
                ':h2' => $heading_line2
            ]);

            // 2. Save each pillar (icon, label, description — links are manual)
            $stmt_pillar = $pdo->prepare("
                UPDATE `about_pillars`
                SET `icon` = :icon,
                    `label` = :label,
                    `description` = :desc
                WHERE `id` = :id
            ");

            foreach ($pillars_data as $pid => $p) {
                $stmt_pillar->execute([
                    ':icon'  => trim($p['icon'] ?? 'services'),
                    ':label' => trim($p['label'] ?? ''),
                    ':desc'  => trim($p['description'] ?? ''),
                    ':id'    => (int)$pid
                ]);
            }

            $response['success'] = true;
            $response['message'] = 'Pillars and services section updated successfully!';
        }
    }

    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response);
        exit;
    }

    $_SESSION['flash_msg']  = $response['message'];
    $_SESSION['flash_type'] = $response['success'] ? 'success' : 'error';
    header('Location: about-pillars');
    exit;
}

// --------------------------------------------------------------------------
// LOAD CURRENT CONTENT FOR THE FORM
// --------------------------------------------------------------------------
$heading_row = $pdo->query("SELECT * FROM `about_pillars_section` WHERE `id` = 1 LIMIT 1")->fetch() ?: [
    'heading_line1' => 'Sourcing & styling beautiful',
    'heading_line2' => 'sarees for any occasion.'
];

$pillars = $pdo->query("SELECT * FROM `about_pillars` ORDER BY `sort_order` ASC, `id` ASC")->fetchAll() ?: [];

$admin_title    = 'About Page Pillars & Services';
$admin_subtitle = 'Manage the floating overlap card headline and the three pillar columns on the About Us page.';
$admin_page     = 'about-pillars';

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="assets/css/admin-about-pillars.css?v=<?php echo rk_asset_v('assets/css/admin-about-pillars.css'); ?>">

<!-- Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">About Page Pillars &amp; Services</h2>
        <p class="admin-page-header__subtitle">Manage the floating overlap card heading, service icons, and copy shown on about.php.</p>
    </div>
    <div class="admin-page-header__actions">
        <button type="submit" form="aboutPillarsForm" class="admin-btn admin-btn--primary" id="aboutPillarsSubmitBtn">
            <i class="bi bi-check2" aria-hidden="true"></i>
            <span class="btn-text">Save Changes</span>
        </button>
    </div>
</div>

<form id="aboutPillarsForm" class="admin-pillars-form" method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">

    <!-- ==============================================================
         CARD 1: SECTION HEADLINE
         ============================================================== -->
    <div class="admin-form-card">
        <div class="admin-form-card__header">
            <div class="admin-form-card__title-group">
                <h3 class="admin-form-card__title">Card Headline</h3>
                <p class="admin-form-card__subtitle">Burgundy headline shown across the floating overlap card.</p>
            </div>
        </div>

        <div class="admin-form-card__body">
            <div class="admin-form-grid-2">
                <div class="admin-form-group">
                    <label class="admin-form-label" for="headingLine1">
                        Heading Line 1 <span class="req">*</span>
                    </label>
                    <input type="text"
                           id="headingLine1"
                           name="heading_line1"
                           class="admin-form-input"
                           value="<?php echo htmlspecialchars($heading_row['heading_line1']); ?>"
                           placeholder="e.g. Sourcing & styling beautiful"
                           required
                           maxlength="200"
                           autocomplete="off">
                </div>

                <div class="admin-form-group">
                    <label class="admin-form-label" for="headingLine2">
                        Heading Line 2
                        <small class="admin-form-optional">(Optional)</small>
                    </label>
                    <input type="text"
                           id="headingLine2"
                           name="heading_line2"
                           class="admin-form-input"
                           value="<?php echo htmlspecialchars($heading_row['heading_line2']); ?>"
                           placeholder="e.g. sarees for any occasion."
                           maxlength="200"
                           autocomplete="off">
                </div>
            </div>
        </div>
    </div>

    <!-- ==============================================================
         CARD 2: THE 3 PILLAR COLUMNS (SERVICES, HERITAGE, SHOP)
         ============================================================== -->
    <div class="admin-pillars-cards-grid">
        <?php 
        $icon_options = [
            'services' => 'Leaf Sprout (Bespoke Services)',
            'heritage' => 'Academic Cap (Heritage & Craft)',
            'shop'     => 'Shopping Bag (Curated Shop)',
            'sparkles' => 'Sparkles (Artistry & Sheen)',
            'gem'      => 'Diamond Gem (Pure Luxury)',
            'heart'    => 'Heart (Handcrafted with Love)'
        ];

        foreach ($pillars as $index => $pillar): 
            $num = $index + 1;
            $pid = (int)$pillar['id'];
        ?>
            <div class="admin-form-card admin-pillar-item-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">
                            Pillar <?php echo $num; ?> &mdash; <span id="pillarCardTitle_<?php echo $pid; ?>"><?php echo htmlspecialchars($pillar['label'] ?: 'Pillar ' . $num); ?></span>
                        </h3>
                    </div>
                    <span class="admin-pillar-header-icon" id="pillarIconIndicator_<?php echo $pid; ?>">
                        <?php echo rk_get_pillar_svg($pillar['icon']); ?>
                    </span>
                </div>

                <div class="admin-form-card__body">
                    <!-- ROW 1: ICON & LABEL -->
                    <div class="admin-form-grid-2">
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="pillarIcon_<?php echo $pid; ?>">Icon</label>
                            <select id="pillarIcon_<?php echo $pid; ?>"
                                    name="pillars[<?php echo $pid; ?>][icon]"
                                    class="admin-form-select admin-pillar-icon-select"
                                    data-pillar-id="<?php echo $pid; ?>">
                                <?php foreach ($icon_options as $val => $text): ?>
                                    <option value="<?php echo htmlspecialchars($val); ?>" <?php echo ($pillar['icon'] === $val) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($text); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="admin-form-group">
                            <label class="admin-form-label" for="pillarLabel_<?php echo $pid; ?>">
                                Label <span class="req">*</span>
                            </label>
                            <input type="text"
                                   id="pillarLabel_<?php echo $pid; ?>"
                                   name="pillars[<?php echo $pid; ?>][label]"
                                   class="admin-form-input admin-pillar-input-label"
                                   data-pillar-id="<?php echo $pid; ?>"
                                   value="<?php echo htmlspecialchars($pillar['label']); ?>"
                                   placeholder="e.g. Services"
                                   required
                                   maxlength="100"
                                   autocomplete="off">
                        </div>
                    </div>

                    <!-- ROW 2: DESCRIPTION -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="pillarDesc_<?php echo $pid; ?>">
                            Description <span class="req">*</span>
                        </label>
                        <textarea id="pillarDesc_<?php echo $pid; ?>"
                                  name="pillars[<?php echo $pid; ?>][description]"
                                  class="admin-form-textarea admin-pillar-input-desc"
                                  data-pillar-id="<?php echo $pid; ?>"
                                  rows="3"
                                  required
                                  placeholder="Paragraph explaining this pillar."><?php echo htmlspecialchars($pillar['description']); ?></textarea>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- ==============================================================
         CARD 3: LIVE STOREFRONT PREVIEW (REAL-TIME WYSIWYG)
         ============================================================== -->
    <?php
    $manual_pillar_links = [
        1 => ['text' => 'Explore Services', 'url' => 'shop'],
        2 => ['text' => 'Discover Heritage', 'url' => '#aboutIntro'],
        3 => ['text' => 'Shop Sarees', 'url' => 'shop']
    ];
    ?>
    <div class="admin-form-card admin-pillars-preview-card">
        <div class="admin-form-card__header">
            <div class="admin-form-card__title-group">
                <h3 class="admin-form-card__title">
                    <i class="bi bi-eye" aria-hidden="true" style="margin-right: 6px; color: var(--admin-accent);"></i>
                    Live Storefront Card Preview
                </h3>
                <p class="admin-form-card__subtitle">Real-time simulation of Section 2 as displayed on about.php.</p>
            </div>
        </div>

        <div class="admin-form-card__body">
            <div class="admin-preview-pillars-card">
                <h2 class="admin-preview-pillars-card__heading" id="previewPillarsHeading">
                    <span id="previewHeading1"><?php echo htmlspecialchars($heading_row['heading_line1']); ?></span>
                    <span id="previewHeadingBreak" style="<?php echo empty($heading_row['heading_line2']) ? 'display: none;' : ''; ?>"><br></span>
                    <span id="previewHeading2" style="<?php echo empty($heading_row['heading_line2']) ? 'display: none;' : ''; ?>"><?php echo htmlspecialchars($heading_row['heading_line2']); ?></span>
                </h2>

                <div class="admin-preview-pillars-grid">
                    <?php foreach ($pillars as $idx => $pillar): 
                        $pid = (int)$pillar['id'];
                        $p_num = $idx + 1;
                        $btn_data = $manual_pillar_links[$p_num] ?? ['text' => 'Explore Services', 'url' => 'shop'];
                    ?>
                        <div class="admin-preview-pillar-col" id="previewCol_<?php echo $pid; ?>">
                            <div class="admin-preview-pillar-col__icon" id="previewColIcon_<?php echo $pid; ?>">
                                <?php echo rk_get_pillar_svg($pillar['icon']); ?>
                            </div>
                            <span class="admin-preview-pillar-col__label" id="previewColLabel_<?php echo $pid; ?>">
                                <?php echo htmlspecialchars($pillar['label']); ?>
                            </span>
                            <p class="admin-preview-pillar-col__desc" id="previewColDesc_<?php echo $pid; ?>">
                                <?php echo nl2br(htmlspecialchars($pillar['description'])); ?>
                            </p>
                            <span class="admin-preview-pillar-col__link">
                                <span><?php echo htmlspecialchars($btn_data['text']); ?></span>
                                <svg class="link-arrow" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                            </span>
                        </div>
                    <?php endforeach; ?>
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

<script src="assets/js/admin-about-pillars.js?v=<?php echo rk_asset_v('assets/js/admin-about-pillars.js'); ?>"></script>

<?php
require_once __DIR__ . '/includes/footer.php';
