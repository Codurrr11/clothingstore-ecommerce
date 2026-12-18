<?php
/**
 * RK ADMIN — CONTACT PAGE / ENQUIRIES
 *
 * Everything submitted through the contact.php form lands here. The list is
 * read-only apart from marking an enquiry read and deleting it — the customer
 * wrote the message, so nothing here edits their words.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

// --------------------------------------------------------------------------
// HELPER: RENDER ENQUIRIES TABLE HTML
// --------------------------------------------------------------------------
function render_enquiries_table_content($enquiries) {
    ob_start();
    if (empty($enquiries)): ?>
        <div class="admin-table-empty">
            <div class="admin-table-empty__icon">
                <i class="bi bi-inbox" aria-hidden="true"></i>
            </div>
            <h4 class="admin-table-empty__title">No Enquiries Yet</h4>
            <p class="admin-table-empty__desc">Messages sent through the contact page form will appear here.</p>
        </div>
    <?php else: ?>
        <div class="admin-table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th class="admin-col-id">#ID</th>
                        <th class="admin-col-details">From &amp; Message</th>
                        <th class="admin-col-subject">Category</th>
                        <th class="admin-col-date">Received</th>
                        <th class="admin-col-status">Status</th>
                        <th class="admin-col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody id="enquiryTableBody">
                    <?php foreach ($enquiries as $enq): ?>
                        <?php $is_new = ($enq['status'] === 'new'); ?>
                        <tr id="enquiryRow_<?php echo (int)$enq['id']; ?>"<?php echo $is_new ? ' class="is-unread"' : ''; ?>>
                            <td class="admin-col-id">
                                <span class="admin-cat-id-badge">#<?php echo (int)$enq['id']; ?></span>
                            </td>
                            <td class="admin-col-details">
                                <span class="admin-cat-name"><?php echo htmlspecialchars($enq['name']); ?></span>
                                <span class="admin-enquiry-contact">
                                    <?php echo htmlspecialchars($enq['email']); ?><?php if (!empty($enq['phone'])): ?> &middot; <?php echo htmlspecialchars($enq['phone']); ?><?php endif; ?>
                                </span>
                                <p class="admin-enquiry-preview"><?php echo htmlspecialchars($enq['message']); ?></p>
                            </td>
                            <td class="admin-col-subject">
                                <?php if (!empty($enq['subject'])): ?>
                                    <span class="admin-enquiry-tag"><?php echo htmlspecialchars($enq['subject']); ?></span>
                                <?php else: ?>
                                    <span class="admin-store-muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td class="admin-col-date"><?php echo htmlspecialchars(date('d M Y', strtotime($enq['created_at']))); ?></td>
                            <td class="admin-col-status">
                                <span class="admin-enquiry-status admin-enquiry-status--<?php echo $is_new ? 'new' : 'read'; ?>">
                                    <?php echo $is_new ? 'New' : 'Read'; ?>
                                </span>
                            </td>
                            <td class="admin-col-actions admin-text-right">
                                <div class="admin-table-actions admin-actions-end">
                                    <button type="button"
                                            class="admin-btn admin-btn--secondary admin-btn--sm js-view-enquiry"
                                            data-id="<?php echo (int)$enq['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($enq['name'], ENT_QUOTES); ?>"
                                            data-email="<?php echo htmlspecialchars($enq['email'], ENT_QUOTES); ?>"
                                            data-phone="<?php echo htmlspecialchars($enq['phone'], ENT_QUOTES); ?>"
                                            data-subject="<?php echo htmlspecialchars($enq['subject'], ENT_QUOTES); ?>"
                                            data-message="<?php echo htmlspecialchars($enq['message'], ENT_QUOTES); ?>"
                                            data-date="<?php echo htmlspecialchars(date('d M Y, g:i a', strtotime($enq['created_at']))); ?>"
                                            data-status="<?php echo htmlspecialchars($enq['status']); ?>"
                                            title="View Enquiry">
                                        <i class="bi bi-envelope-open" aria-hidden="true"></i> <span>View</span>
                                    </button>
                                    <button type="button"
                                            class="admin-btn admin-btn--danger admin-btn--sm js-delete-enquiry"
                                            data-id="<?php echo (int)$enq['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($enq['name'], ENT_QUOTES); ?>"
                                            title="Delete Enquiry">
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
    $enquiries = $pdo->query("SELECT * FROM `contact_enquiries` ORDER BY `created_at` DESC, `id` DESC")->fetchAll();
    $unread    = (int)$pdo->query("SELECT COUNT(*) FROM `contact_enquiries` WHERE `status` = 'new'")->fetchColumn();
    echo json_encode([
        'success' => true,
        'html'    => render_enquiries_table_content($enquiries),
        'count'   => count($enquiries),
        'unread'  => $unread
    ]);
    exit;
}

// --------------------------------------------------------------------------
// PROCESS ACTIONS (AJAX & PRG FALLBACK)
// --------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_ajax    = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    $csrf_token = $_POST['csrf_token'] ?? '';
    $action     = $_POST['action'] ?? '';
    $id         = (int)($_POST['enquiry_id'] ?? 0);

    $response = ['success' => false, 'message' => ''];

    if (!verify_csrf_token($csrf_token)) {
        $response['message'] = 'Security validation failed or session expired. Please refresh the page.';
    } elseif ($action === 'mark_read') {
        if ($id <= 0) {
            $response['message'] = 'Invalid enquiry ID.';
        } else {
            $upd = $pdo->prepare("UPDATE `contact_enquiries` SET `status` = 'read' WHERE `id` = :id");
            $upd->execute([':id' => $id]);
            $response['success'] = true;
            $response['unread']  = (int)$pdo->query("SELECT COUNT(*) FROM `contact_enquiries` WHERE `status` = 'new'")->fetchColumn();
            $response['message'] = 'Enquiry marked as read.';
        }
    } elseif ($action === 'delete') {
        if ($id <= 0) {
            $response['message'] = 'Invalid enquiry ID.';
        } else {
            $chk = $pdo->prepare("SELECT * FROM `contact_enquiries` WHERE `id` = :id LIMIT 1");
            $chk->execute([':id' => $id]);
            $existing = $chk->fetch();

            if (!$existing) {
                $response['message'] = 'Enquiry not found or already deleted.';
            } else {
                $del = $pdo->prepare("DELETE FROM `contact_enquiries` WHERE `id` = :id");
                if ($del->execute([':id' => $id])) {
                    $response['success'] = true;
                    $response['message'] = 'Enquiry from "' . $existing['name'] . '" deleted successfully.';
                } else {
                    $response['message'] = 'Database error while deleting the enquiry.';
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

    $_SESSION['flash_msg']  = $response['message'];
    $_SESSION['flash_type'] = $response['success'] ? 'success' : 'error';
    header('Location: enquiries');
    exit;
}

// --------------------------------------------------------------------------
// LOAD ENQUIRIES FOR INITIAL PAGE VIEW — newest first
// --------------------------------------------------------------------------
$enquiries    = $pdo->query("SELECT * FROM `contact_enquiries` ORDER BY `created_at` DESC, `id` DESC")->fetchAll();
$unread_count = (int)$pdo->query("SELECT COUNT(*) FROM `contact_enquiries` WHERE `status` = 'new'")->fetchColumn();

$admin_title    = 'Enquiries';
$admin_subtitle = 'Messages submitted through the contact page form.';
$admin_page     = 'enquiries';

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="assets/css/admin-contact.css?v=<?php echo rk_asset_v('assets/css/admin-contact.css'); ?>">

<!-- Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">Contact Enquiries</h2>
        <p class="admin-page-header__subtitle">Read and clear the messages customers send through the contact form.</p>
    </div>
</div>

<!-- ENQUIRIES TABLE -->
<div class="admin-table-card">
    <div class="admin-table-toolbar">
        <div class="admin-table-toolbar__left">
            <span class="admin-count-badge" id="enquiryCountValue"><?php echo count($enquiries); ?> Enquiries</span>
            <span class="admin-count-badge admin-count-badge--unread<?php echo $unread_count === 0 ? ' admin-is-hidden' : ''; ?>" id="enquiryUnreadBadge">
                <i class="bi bi-dot" aria-hidden="true"></i>
                <span><span id="enquiryUnreadValue"><?php echo $unread_count; ?></span> Unread</span>
            </span>
        </div>
        <div class="admin-table-toolbar__right">
            <div class="admin-search-box">
                <i class="bi bi-search admin-search-box__icon" aria-hidden="true"></i>
                <input type="search"
                       id="enquirySearchInput"
                       class="admin-search-box__input"
                       placeholder="Search name, email, message..."
                       aria-label="Search enquiries">
            </div>
        </div>
    </div>

    <div id="enquiryTableContainer">
        <?php echo render_enquiries_table_content($enquiries); ?>
    </div>
</div>

<!-- Read-only Detail Modal -->
<div class="admin-modal-overlay" id="enquiryModalOverlay" role="dialog" aria-modal="true" aria-labelledby="enquiryModalTitle">
    <div class="admin-modal">

        <div class="admin-modal__header">
            <div class="admin-modal__title-group">
                <h3 class="admin-modal__title" id="enquiryModalTitle">Enquiry</h3>
                <p class="admin-modal__subtitle" id="enquiryModalSubtitle">Received</p>
            </div>
            <button type="button" class="admin-modal__close" data-close-enquiry-modal title="Close modal" aria-label="Close modal">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>

        <div class="admin-modal__body">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
            <input type="hidden" id="enquiryId" value="">

            <dl class="admin-enquiry-detail">
                <div class="admin-enquiry-detail__row">
                    <dt>Email</dt>
                    <dd><a id="enquiryDetailEmail" href="#"></a></dd>
                </div>
                <div class="admin-enquiry-detail__row" id="enquiryPhoneRow">
                    <dt>Phone</dt>
                    <dd><a id="enquiryDetailPhone" href="#"></a></dd>
                </div>
                <div class="admin-enquiry-detail__row" id="enquirySubjectRow">
                    <dt>Category</dt>
                    <dd id="enquiryDetailSubject"></dd>
                </div>
            </dl>

            <div class="admin-form-group">
                <span class="admin-form-label">Message</span>
                <p class="admin-enquiry-message" id="enquiryDetailMessage"></p>
            </div>
        </div>

        <div class="admin-modal__footer">
            <div class="admin-modal__footer-left">
                <button type="button"
                        class="admin-btn admin-btn--danger admin-btn--sm"
                        id="enquiryModalDeleteBtn"
                        title="Delete this enquiry">
                    <i class="bi bi-trash3" aria-hidden="true"></i> Delete Enquiry
                </button>
            </div>
            <div class="admin-modal__footer-right">
                <a class="admin-btn admin-btn--secondary" id="enquiryReplyBtn" href="#">
                    <i class="bi bi-reply" aria-hidden="true"></i>
                    <span>Reply by Email</span>
                </a>
                <button type="button" class="admin-btn admin-btn--primary" data-close-enquiry-modal>
                    Close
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

<script src="assets/js/admin-enquiries.js?v=<?php echo rk_asset_v('assets/js/admin-enquiries.js'); ?>"></script>

<?php
require_once __DIR__ . '/includes/footer.php';
