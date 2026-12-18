<?php
/**
 * RK ADMIN — STOREFRONT HEADER OFFERS & TOP BAR ANNOUNCEMENTS
 *
 * Configures the real-time promotional slider in the storefront header top bar:
 * - Offer announcement copy
 * - Promotional coupon codes (shown only: checkout does not apply discounts)
 * - Clickable destination links
 * - Icon / mood indicators
 * - Sorting and instant active toggling
 *
 * Strictly adheres to RK Admin design system, prepared statements, and CSRF protection.
 */

$admin_page = 'header-offers';
require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

// Ensure table and defaults exist
get_header_offers($pdo, false);

// --------------------------------------------------------------------------
// 1. AJAX & POST REQUEST DISPATCHER
// --------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $is_ajax    = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    $csrf_token = $_POST['csrf_token'] ?? '';
    $action     = $_POST['action'] ?? '';

    $response = ['success' => false, 'message' => ''];

    if (!verify_csrf_token($csrf_token)) {
        $response['message'] = 'Security validation failed or session expired. Please refresh the page.';
    } elseif ($action === 'save_offer') {
        $offer_id    = (int)($_POST['id'] ?? 0);
        $icon        = trim($_POST['icon'] ?? '💫');
        $text        = trim($_POST['text'] ?? '');
        $coupon_code = strtoupper(trim($_POST['coupon_code'] ?? ''));
        $link_url    = trim($_POST['link_url'] ?? '');
        $sort_order  = (int)($_POST['sort_order'] ?? 0);
        $is_active   = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;

        if ($text === '') {
            $response['message'] = 'Announcement copy cannot be empty.';
        } else {
            if ($offer_id > 0) {
                $stmt = $pdo->prepare("
                    UPDATE `header_offers` SET
                        `icon`        = :icon,
                        `text`        = :text,
                        `coupon_code` = :coupon_code,
                        `link_url`    = :link_url,
                        `sort_order`  = :sort_order,
                        `is_active`   = :is_active,
                        `updated_at`  = NOW()
                    WHERE `id` = :id
                ");
                $stmt->execute([
                    ':icon'        => $icon,
                    ':text'        => $text,
                    ':coupon_code' => $coupon_code,
                    ':link_url'    => $link_url,
                    ':sort_order'  => $sort_order,
                    ':is_active'   => $is_active,
                    ':id'          => $offer_id
                ]);
                $response['success'] = true;
                $response['message'] = 'Announcement updated successfully.';
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO `header_offers` 
                        (`icon`, `text`, `coupon_code`, `link_url`, `sort_order`, `is_active`)
                    VALUES 
                        (:icon, :text, :coupon_code, :link_url, :sort_order, :is_active)
                ");
                $stmt->execute([
                    ':icon'        => $icon,
                    ':text'        => $text,
                    ':coupon_code' => $coupon_code,
                    ':link_url'    => $link_url,
                    ':sort_order'  => $sort_order,
                    ':is_active'   => $is_active
                ]);
                $response['success'] = true;
                $response['message'] = 'New announcement created successfully.';
            }
        }
    } elseif ($action === 'toggle_status') {
        $offer_id = (int)($_POST['id'] ?? 0);
        if ($offer_id > 0) {
            $stmt = $pdo->prepare("UPDATE `header_offers` SET `is_active` = IF(`is_active` = 1, 0, 1) WHERE `id` = :id");
            $stmt->execute([':id' => $offer_id]);
            
            $new_status = (int)$pdo->query("SELECT `is_active` FROM `header_offers` WHERE `id` = {$offer_id}")->fetchColumn();
            $response['success']   = true;
            $response['is_active'] = $new_status;
            $response['message']   = $new_status ? 'Announcement is now live on storefront.' : 'Announcement hidden from storefront.';
        } else {
            $response['message'] = 'Invalid announcement ID.';
        }
    } elseif ($action === 'delete_offer') {
        $offer_id = (int)($_POST['id'] ?? 0);
        if ($offer_id > 0) {
            $stmt = $pdo->prepare("DELETE FROM `header_offers` WHERE `id` = :id");
            $stmt->execute([':id' => $offer_id]);
            $response['success'] = true;
            $response['message'] = 'Announcement deleted successfully.';
        } else {
            $response['message'] = 'Invalid announcement ID.';
        }
    }

    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response);
        exit;
    }

    $_SESSION['flash_msg']  = $response['message'];
    $_SESSION['flash_type'] = $response['success'] ? 'success' : 'error';
    header('Location: header-offers');
    exit;
}

// --------------------------------------------------------------------------
// 2. AJAX GET SINGLE OFFER DATA
// --------------------------------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] === 'get_offer') {
    $offer_id = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM `header_offers` WHERE `id` = :id LIMIT 1");
    $stmt->execute([':id' => $offer_id]);
    $offer = $stmt->fetch(PDO::FETCH_ASSOC);

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => (bool)$offer, 'data' => $offer]);
    exit;
}

// --------------------------------------------------------------------------
// 3. FETCH ALL OFFERS FOR VIEW
// --------------------------------------------------------------------------
$all_offers = $pdo->query("SELECT * FROM `header_offers` ORDER BY `sort_order` ASC, `id` ASC")->fetchAll(PDO::FETCH_ASSOC);
$active_count = 0;
foreach ($all_offers as $o) {
    if ((int)$o['is_active'] === 1) {
        $active_count++;
    }
}

$admin_title    = 'Header Offers & Announcements';
$admin_subtitle = 'Manage promotional announcements, discount vouchers, and links displayed in the storefront top bar.';
require_once __DIR__ . '/includes/header.php';
?>

<style>
/* Page-specific styling adhering strictly to RK Admin system */
.admin-preview-box {
    background-color: #ffffff;
    border: 1px solid var(--admin-border);
    border-radius: var(--admin-radius-sm);
    box-shadow: var(--admin-shadow-sm);
    overflow: hidden;
    margin-bottom: 18px;
}

.admin-preview-box__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 16px;
    border-bottom: 1px solid var(--admin-border);
    background-color: #ffffff;
}

.admin-preview-box__title {
    margin: 0;
    font-size: 13px;
    font-weight: 600;
    color: var(--admin-text-primary);
    display: flex;
    align-items: center;
    gap: 7px;
}

.admin-preview-box__body {
    padding: 12px 16px;
    background: #fafbfc;
}

.admin-announcement-strip-mock {
    background: linear-gradient(90deg, #3d0c11 0%, #521118 50%, #3d0c11 100%);
    border: 1px solid rgba(212, 175, 55, 0.4);
    border-radius: var(--admin-radius-xs);
    padding: 10px 16px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    position: relative;
    overflow: hidden;
}

.admin-announcement-strip-mock::after {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 40%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.08), transparent);
    transform: skewX(-20deg);
    pointer-events: none;
    animation: barSheen 6s infinite;
}

@keyframes barSheen {
    0% { left: -100%; }
    20% { left: 200%; }
    100% { left: 200%; }
}

.admin-announcement-strip-text {
    font-family: 'Overpass', -apple-system, BlinkMacSystemFont, sans-serif;
    font-size: 11.5px;
    font-weight: 600;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #f5eedb;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.admin-icon-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: var(--admin-radius-xs);
    font-size: 14px;
    background: #ffffff;
    border: 1px solid var(--admin-border);
}

.admin-coupon-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    height: 22px;
    padding: 0 8px;
    border-radius: 9999px;
    font-family: var(--admin-font-mono, monospace);
    font-size: 11px;
    font-weight: 700;
    background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 45%, #fde68a 100%);
    border: 1px solid rgba(245, 158, 11, 0.45);
    color: #854d0e;
    box-shadow: 0 1px 2px rgba(217, 119, 6, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.95);
    white-space: nowrap;
}

.admin-coupon-pill i {
    color: #d97706;
    font-size: 9.5px;
}

/* Green Active state for standard admin-badge-toggle */
.admin-badge-toggle.is-active-green {
    background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 45%, #a7f3d0 100%) !important;
    border-color: rgba(16, 185, 129, 0.45) !important;
    color: #065f46 !important;
    box-shadow: 0 1px 2px rgba(5, 150, 105, 0.1), 0 2px 4px rgba(16, 185, 129, 0.14), inset 0 1px 0 rgba(255, 255, 255, 0.95), inset 0 -1px 0 rgba(5, 150, 105, 0.1) !important;
}

.admin-badge-toggle.is-active-green i {
    color: #059669 !important;
}
</style>

<!-- Standard Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">Header Offers &amp; Announcements</h2>
        <p class="admin-page-header__subtitle">Manage promotional announcements, discount vouchers, and links displayed in the storefront top bar.</p>
    </div>
    <div class="admin-page-header__actions">
        <button type="button" class="admin-btn admin-btn--primary" id="openAddOfferBtn">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span class="btn-text">Add Announcement</span>
        </button>
    </div>
</div>

<!-- Live Storefront Announcement Bar Preview -->
<div class="admin-preview-box">
    <div class="admin-preview-box__header">
        <div class="admin-preview-box__title">
            <i class="bi bi-eye" style="color: var(--admin-accent);"></i>
            <span>Live Storefront Top Bar Preview</span>
        </div>
        <span class="admin-count-badge">Auto-Cycles 2.8s</span>
    </div>
    <div class="admin-preview-box__body">
        <div class="admin-announcement-strip-mock">
            <span class="admin-announcement-strip-text" id="liveMockupText">
                <?php 
                $first_offer = !empty($all_offers[0]) ? ($all_offers[0]['icon'] . ' ' . $all_offers[0]['text']) : '✨ FESTIVE SILK EDIT — COMPLIMENTARY FALL & PIKU ON ALL ORDERS';
                echo htmlspecialchars($first_offer);
                ?>
            </span>
        </div>
    </div>
</div>

<!-- Standard Table Card -->
<div class="admin-table-card">
    <div class="admin-table-toolbar">
        <div class="admin-table-toolbar__left">
            <span class="admin-count-badge" id="offerCountValue">
                <?php echo count($all_offers); ?> Announcements
            </span>
            <span class="admin-count-badge admin-count-badge--featured" id="offerActiveBadge" title="Currently active on storefront">
                <i class="bi bi-broadcast" style="color: #10b981; margin-right: 4px;" aria-hidden="true"></i>
                <span id="activeCountValue"><?php echo $active_count; ?></span> Active Live
            </span>
        </div>
        <div class="admin-table-toolbar__right">
            <div class="admin-search-box">
                <i class="bi bi-search admin-search-box__icon" aria-hidden="true"></i>
                <input type="search" 
                       id="offerSearchInput" 
                       class="admin-search-box__input" 
                       placeholder="Search announcements..." 
                       aria-label="Search announcements">
            </div>
        </div>
    </div>

    <div class="admin-table-responsive">
        <table class="admin-table" id="offersTable">
            <thead>
                <tr>
                    <th class="admin-col-id">#ID</th>
                    <th style="width: 50px;">Icon</th>
                    <th>Announcement Copy</th>
                    <th style="width: 140px;">Coupon Code</th>
                    <th style="width: 130px;">Destination</th>
                    <th style="width: 70px;">Order</th>
                    <th style="width: 130px;">Status</th>
                    <th class="admin-col-actions admin-text-right">Actions</th>
                </tr>
            </thead>
            <tbody id="offersTableBody">
                <?php if (empty($all_offers)): ?>
                    <tr id="emptyRow">
                        <td colspan="8" class="admin-text-center" style="padding: 24px; color: var(--admin-text-muted);">
                            No announcement offers found. Click "Add Announcement" to create your first top bar offer.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($all_offers as $offer): ?>
                        <tr id="offerRow_<?php echo (int)$offer['id']; ?>" class="offer-data-row">
                            <td class="admin-col-id">
                                <span class="admin-cat-id-badge">#<?php echo (int)$offer['id']; ?></span>
                            </td>
                            <td>
                                <span class="admin-icon-pill">
                                    <?php echo htmlspecialchars($offer['icon'] ?: '💫'); ?>
                                </span>
                            </td>
                            <td>
                                <span class="admin-table-title" style="font-weight: 600; color: var(--admin-text-primary);">
                                    <?php echo htmlspecialchars($offer['text']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($offer['coupon_code'])): ?>
                                    <span class="admin-coupon-pill">
                                        <i class="bi bi-tag-fill"></i> <?php echo htmlspecialchars($offer['coupon_code']); ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color: var(--admin-text-light); font-size: 11.5px;">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($offer['link_url'])): ?>
                                    <a href="<?php echo htmlspecialchars(preg_match('~^(https?:)?//|^[/#]~i', $offer['link_url']) ? $offer['link_url'] : '../' . $offer['link_url']); ?>" target="_blank" style="color: #2563eb; font-size: 11.5px; display: inline-flex; align-items: center; gap: 4px; text-decoration: none;">
                                        <span style="text-decoration: underline;"><?php echo htmlspecialchars($offer['link_url']); ?></span>
                                        <i class="bi bi-box-arrow-up-right" style="font-size: 9px;"></i>
                                    </a>
                                <?php else: ?>
                                    <span style="color: var(--admin-text-light); font-size: 11.5px;">None</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="font-weight: 600; color: var(--admin-text-body); font-size: 12px;"><?php echo (int)$offer['sort_order']; ?></span>
                            </td>
                            <td>
                                <?php if ((int)$offer['is_active'] === 1): ?>
                                    <button type="button" 
                                            class="admin-badge-toggle admin-badge-toggle--active is-active-green js-toggle-status" 
                                            data-id="<?php echo (int)$offer['id']; ?>" 
                                            data-active="1"
                                            title="Active on storefront — click to hide">
                                        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                        <span>Active</span>
                                    </button>
                                <?php else: ?>
                                    <button type="button" 
                                            class="admin-badge-toggle admin-badge-toggle--inactive js-toggle-status" 
                                            data-id="<?php echo (int)$offer['id']; ?>" 
                                            data-active="0"
                                            title="Hidden from storefront — click to activate">
                                        <i class="bi bi-circle" aria-hidden="true"></i>
                                        <span>Hidden</span>
                                    </button>
                                <?php endif; ?>
                            </td>
                            <td class="admin-col-actions admin-text-right">
                                <div class="admin-table-actions admin-actions-end">
                                    <button type="button" 
                                            class="admin-btn admin-btn--secondary admin-btn--sm js-edit-offer"
                                            data-id="<?php echo (int)$offer['id']; ?>"
                                            title="Edit Announcement">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        <span>Edit</span>
                                    </button>
                                    <button type="button" 
                                            class="admin-btn admin-btn--danger admin-btn--sm js-delete-offer"
                                            data-id="<?php echo (int)$offer['id']; ?>"
                                            data-text="<?php echo htmlspecialchars($offer['text'], ENT_QUOTES); ?>"
                                            title="Delete Announcement">
                                        <i class="bi bi-trash3" aria-hidden="true"></i>
                                        <span>Delete</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ========================================================================
     STANDARD ADMIN MODAL: ADD / EDIT ANNOUNCEMENT
     ======================================================================== -->
<div class="admin-modal-overlay" id="offerModalOverlay" role="dialog" aria-modal="true" aria-labelledby="offerModalTitle">
    <div class="admin-modal" style="max-width: 520px;">
        <div class="admin-modal__header">
            <div class="admin-modal__title-group">
                <h3 class="admin-modal__title" id="offerModalTitle">Add Announcement Offer</h3>
                <p class="admin-modal__subtitle">Configure storefront top bar copy, voucher coupon code, and destination URL.</p>
            </div>
            <button type="button" class="admin-modal__close" id="offerModalCloseBtn" aria-label="Close modal">&times;</button>
        </div>

        <div class="admin-modal__body">
            <form id="offerForm" method="POST" action="header-offers">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
                <input type="hidden" name="action" value="save_offer">
                <input type="hidden" name="id" id="offerId" value="0">

                <!-- Field 1: Icon / Emoji -->
                <div class="admin-form-group">
                    <label class="admin-form-label" for="offerIcon">
                        Icon / Mood Emoji <span class="req">*</span>
                    </label>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <input type="text" class="admin-form-input" id="offerIcon" name="icon" value="💫" style="width: 60px; text-align: center; font-size: 16px;" required>
                        <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                            <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm js-set-emoji" data-emoji="💫">💫</button>
                            <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm js-set-emoji" data-emoji="✨">✨</button>
                            <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm js-set-emoji" data-emoji="👑">👑</button>
                            <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm js-set-emoji" data-emoji="🛍️">🛍️</button>
                            <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm js-set-emoji" data-emoji="🎁">🎁</button>
                            <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm js-set-emoji" data-emoji="🔥">🔥</button>
                        </div>
                    </div>
                </div>

                <!-- Field 2: Announcement Copy -->
                <div class="admin-form-group">
                    <label class="admin-form-label" for="offerText">
                        Announcement Copy <span class="req">*</span>
                    </label>
                    <input type="text" 
                           class="admin-form-input" 
                           id="offerText" 
                           name="text" 
                           placeholder="e.g. FREE EXPRESS SHIPPING ACROSS INDIA" 
                           required 
                           maxlength="255"
                           autocomplete="off">
                    <p class="admin-form-hint">Shown in the gold carousel slider at the top of every storefront page.</p>
                </div>

                <!-- Field 3: Coupon Code -->
                <div class="admin-form-group">
                    <label class="admin-form-label" for="offerCoupon">
                        Promo / Coupon Code <span style="font-weight: normal; color: var(--admin-text-light);">(Optional)</span>
                    </label>
                    <input type="text" 
                           class="admin-form-input" 
                           id="offerCoupon" 
                           name="coupon_code" 
                           placeholder="Optional" 
                           style="text-transform: uppercase;">
                    <p class="admin-form-hint">Displayed as a prominent voucher chip on the announcement.</p>
                </div>

                <!-- Field 4: Destination Link -->
                <div class="admin-form-group">
                    <label class="admin-form-label" for="offerLink">
                        Destination Link URL <span style="font-weight: normal; color: var(--admin-text-light);">(Optional)</span>
                    </label>
                    <input type="text" 
                           class="admin-form-input" 
                           id="offerLink" 
                           name="link_url" 
                           placeholder="e.g. shop, contact, or https://...">
                    <p class="admin-form-hint">Makes the top bar announcement clickable on the storefront.</p>
                </div>

                <!-- Field 5: Sort Order & Status Toggle -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; align-items: center;">
                    <div class="admin-form-group" style="margin-bottom: 0;">
                        <label class="admin-form-label" for="offerSort">Sort Order</label>
                        <input type="number" class="admin-form-input" id="offerSort" name="sort_order" value="1" min="0" max="999">
                    </div>
                    <div class="admin-form-group" style="margin-bottom: 0; padding-top: 18px;">
                        <label class="admin-featured-toggle-card" for="offerActive" style="margin: 0; cursor: pointer; padding: 6px 10px;">
                            <div class="admin-featured-toggle-left">
                                <input type="checkbox" name="is_active" id="offerActive" value="1" checked class="admin-toggle-input">
                                <span class="admin-toggle-slider"></span>
                            </div>
                            <div class="admin-featured-toggle-info">
                                <span class="admin-featured-toggle-title" style="font-size: 12px;">Active Live</span>
                            </div>
                        </label>
                    </div>
                </div>
            </form>
        </div>

        <div class="admin-modal__footer">
            <div class="admin-modal__footer-left"></div>
            <div class="admin-modal__footer-right">
                <button type="button" class="admin-btn admin-btn--secondary" id="offerModalCancelBtn">
                    Cancel
                </button>
                <button type="submit" form="offerForm" class="admin-btn admin-btn--primary" id="offerModalSubmitBtn">
                    <i class="bi bi-check2" aria-hidden="true"></i>
                    <span class="btn-text">Save Announcement</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================
     STANDARD ADMIN MODAL: CONFIRM DELETION (NO BROWSER ALERT)
     ======================================================================== -->
<div class="admin-modal-overlay" id="deleteModalOverlay" role="dialog" aria-modal="true">
    <div class="admin-modal" style="max-width: 440px;">
        <div class="admin-modal__header">
            <div class="admin-modal__title-group">
                <h3 class="admin-modal__title" style="color: #9f1239;">Confirm Removal</h3>
                <p class="admin-modal__subtitle">Permanently delete announcement offer</p>
            </div>
            <button type="button" class="admin-modal__close" id="deleteModalCloseBtn">&times;</button>
        </div>
        <div class="admin-modal__body" style="text-align: center; padding: 22px 18px;">
            <div style="width: 46px; height: 46px; border-radius: 50%; background: #fee2e2; color: #ef4444; display: inline-flex; align-items: center; justify-content: center; font-size: 20px; margin-bottom: 10px;">
                <i class="bi bi-trash3"></i>
            </div>
            <h4 style="font-size: 14.5px; font-weight: 700; color: #0f172a; margin-bottom: 6px;">Delete This Announcement?</h4>
            <p style="font-size: 12px; color: var(--admin-text-muted); line-height: 1.45; margin: 0;" id="deleteModalText">
                Are you sure you want to remove this announcement from the storefront?
            </p>
        </div>
        <div class="admin-modal__footer" style="justify-content: center; gap: 8px;">
            <button type="button" class="admin-btn admin-btn--secondary" id="deleteCancelBtn">
                Keep Announcement
            </button>
            <button type="button" class="admin-btn admin-btn--danger" id="deleteConfirmBtn">
                <i class="bi bi-trash3" aria-hidden="true"></i>
                <span class="btn-text">Delete Announcement</span>
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var csrfToken        = "<?php echo htmlspecialchars(get_csrf_token()); ?>";
    var modalOverlay     = document.getElementById('offerModalOverlay');
    var deleteOverlay    = document.getElementById('deleteModalOverlay');
    var offerForm        = document.getElementById('offerForm');
    var deleteConfirmBtn = document.getElementById('deleteConfirmBtn');
    var pendingDeleteId  = 0;

    // Search filter in table
    var searchInput = document.getElementById('offerSearchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            var q = this.value.toLowerCase().trim();
            document.querySelectorAll('#offersTableBody .offer-data-row').forEach(function(row) {
                var text = row.textContent.toLowerCase();
                row.style.display = (text.indexOf(q) !== -1) ? '' : 'none';
            });
        });
    }

    // Open Add Modal
    document.getElementById('openAddOfferBtn').addEventListener('click', function() {
        document.getElementById('offerModalTitle').textContent = 'Add Announcement Offer';
        document.getElementById('offerId').value = '0';
        document.getElementById('offerIcon').value = '💫';
        document.getElementById('offerText').value = '';
        document.getElementById('offerCoupon').value = '';
        document.getElementById('offerLink').value = '';
        document.getElementById('offerSort').value = '<?php echo count($all_offers) + 1; ?>';
        document.getElementById('offerActive').checked = true;
        modalOverlay.classList.add('is-active');
    });

    // Close Modals
    function closeModal() {
        modalOverlay.classList.remove('is-active');
    }
    function closeDeleteModal() {
        deleteOverlay.classList.remove('is-active');
        pendingDeleteId = 0;
    }
    document.getElementById('offerModalCloseBtn').addEventListener('click', closeModal);
    document.getElementById('offerModalCancelBtn').addEventListener('click', closeModal);
    document.getElementById('deleteModalCloseBtn').addEventListener('click', closeDeleteModal);
    document.getElementById('deleteCancelBtn').addEventListener('click', closeDeleteModal);

    // Emoji chip clicks
    document.querySelectorAll('.js-set-emoji').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.getElementById('offerIcon').value = this.getAttribute('data-emoji');
        });
    });

    // Form submission via AJAX
    offerForm.addEventListener('submit', function(e) {
        e.preventDefault();
        var submitBtn = document.getElementById('offerModalSubmitBtn');
        var originalBtnHtml = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...';

        var formData = new FormData(offerForm);

        fetch('header-offers', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnHtml;
            if (data.success) {
                closeModal();
                if (typeof window.showAdminToast === 'function') {
                    window.showAdminToast('success', data.message);
                }
                setTimeout(function() { window.location.reload(); }, 600);
            } else {
                if (typeof window.showAdminToast === 'function') {
                    window.showAdminToast('error', data.message || 'Failed to save announcement.');
                }
            }
        })
        .catch(function() {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnHtml;
            if (typeof window.showAdminToast === 'function') {
                window.showAdminToast('error', 'Network error. Please try again.');
            }
        });
    });

    // Edit Offer via AJAX fetch
    document.querySelectorAll('.js-edit-offer').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var id = this.getAttribute('data-id');
            fetch('header-offers?action=get_offer&id=' + id)
            .then(function(res) { return res.json(); })
            .then(function(res) {
                if (res.success && res.data) {
                    var d = res.data;
                    document.getElementById('offerModalTitle').textContent = 'Edit Announcement #' + d.id;
                    document.getElementById('offerId').value = d.id;
                    document.getElementById('offerIcon').value = d.icon || '💫';
                    document.getElementById('offerText').value = d.text || '';
                    document.getElementById('offerCoupon').value = d.coupon_code || '';
                    document.getElementById('offerLink').value = d.link_url || '';
                    document.getElementById('offerSort').value = d.sort_order || 0;
                    document.getElementById('offerActive').checked = (parseInt(d.is_active, 10) === 1);
                    modalOverlay.classList.add('is-active');
                }
            });
        });
    });

    // Toggle Active Status
    document.querySelectorAll('.js-toggle-status').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var toggleBtn = this;
            var id = toggleBtn.getAttribute('data-id');

            var formData = new FormData();
            formData.append('csrf_token', csrfToken);
            formData.append('action', 'toggle_status');
            formData.append('id', id);

            fetch('header-offers', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (data.success) {
                    if (typeof window.showAdminToast === 'function') {
                        window.showAdminToast('success', data.message);
                    }
                    if (data.is_active === 1) {
                        toggleBtn.className = 'admin-badge-toggle admin-badge-toggle--active is-active-green js-toggle-status';
                        toggleBtn.setAttribute('data-active', '1');
                        toggleBtn.innerHTML = '<i class="bi bi-check-circle-fill" aria-hidden="true"></i> <span>Active</span>';
                    } else {
                        toggleBtn.className = 'admin-badge-toggle admin-badge-toggle--inactive js-toggle-status';
                        toggleBtn.setAttribute('data-active', '0');
                        toggleBtn.innerHTML = '<i class="bi bi-circle" aria-hidden="true"></i> <span>Hidden</span>';
                    }
                    // Update active counter in toolbar
                    var activeCountEl = document.getElementById('activeCountValue');
                    if (activeCountEl) {
                        var cur = parseInt(activeCountEl.textContent, 10) || 0;
                        activeCountEl.textContent = data.is_active === 1 ? (cur + 1) : Math.max(0, cur - 1);
                    }
                } else {
                    if (typeof window.showAdminToast === 'function') {
                        window.showAdminToast('error', data.message || 'Failed to update status.');
                    }
                }
            })
            .catch(function() {
                if (typeof window.showAdminToast === 'function') {
                    window.showAdminToast('error', 'Network error.');
                }
            });
        });
    });

    // Delete Offer Modal Trigger
    document.querySelectorAll('.js-delete-offer').forEach(function(btn) {
        btn.addEventListener('click', function() {
            pendingDeleteId = this.getAttribute('data-id');
            var text = this.getAttribute('data-text');
            document.getElementById('deleteModalText').textContent = 'Are you sure you want to delete "' + text + '"?';
            deleteOverlay.classList.add('is-active');
        });
    });

    // Confirm Delete
    deleteConfirmBtn.addEventListener('click', function() {
        if (!pendingDeleteId) return;
        deleteConfirmBtn.disabled = true;

        var formData = new FormData();
        formData.append('csrf_token', csrfToken);
        formData.append('action', 'delete_offer');
        formData.append('id', pendingDeleteId);

        fetch('header-offers', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            deleteConfirmBtn.disabled = false;
            closeDeleteModal();
            if (data.success) {
                if (typeof window.showAdminToast === 'function') {
                    window.showAdminToast('success', data.message);
                }
                var row = document.getElementById('offerRow_' + pendingDeleteId);
                if (row) {
                    row.remove();
                }
                var countEl = document.getElementById('offerCountValue');
                if (countEl) {
                    var cur = parseInt(countEl.textContent, 10) || 0;
                    countEl.textContent = Math.max(0, cur - 1) + ' Announcements';
                }
            } else {
                if (typeof window.showAdminToast === 'function') {
                    window.showAdminToast('error', data.message || 'Failed to delete offer.');
                }
            }
        })
        .catch(function() {
            deleteConfirmBtn.disabled = false;
            closeDeleteModal();
            if (typeof window.showAdminToast === 'function') {
                window.showAdminToast('error', 'Network error.');
            }
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
