<?php
/**
 * RK ADMIN — STORE POLICIES & TERMS MANAGEMENT
 *
 * Drives the storefront policies page (policies.php) and footer policy anchor links:
 * - policies#terms
 * - policies#privacy
 * - policies#cookies
 * - policies#payments
 * - policies#shipping
 *
 * Features:
 * 1. Policy Clauses Table: View all sections, ordering, clause counts, and statuses.
 * 2. Meta Settings Card: Manage hero eyebrow, page title, last updated date, and help widget.
 * 3. Quick Actions: Toggle status, delete section, or navigate to policy-form.php.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

// --------------------------------------------------------------------------
// 1. HANDLE POST REQUESTS (META UPDATE, STATUS TOGGLE, DELETE)
// --------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_ajax    = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    $csrf_token = $_POST['csrf_token'] ?? '';
    $action     = $_POST['action'] ?? '';

    $response = ['success' => false, 'message' => ''];

    if (!verify_csrf_token($csrf_token)) {
        $response['message'] = 'Security validation failed or session expired. Please refresh the page.';
    } elseif ($action === 'update_meta') {
        $eyebrow        = trim($_POST['eyebrow'] ?? 'Good to know');
        $title          = trim($_POST['title'] ?? 'Policies');
        $last_updated   = trim($_POST['last_updated'] ?? date('d F Y'));
        $help_text      = trim($_POST['help_text'] ?? 'Still unsure about something?');
        $help_link_text = trim($_POST['help_link_text'] ?? 'Talk to us →');
        $help_link_url  = trim($_POST['help_link_url'] ?? 'contact');

        if ($title === '') {
            $response['message'] = 'Page title cannot be empty.';
        } else {
            $meta_stmt = $pdo->prepare("
                UPDATE `policies_meta` SET
                    `eyebrow`        = :eyebrow,
                    `title`          = :title,
                    `last_updated`   = :last_updated,
                    `help_text`      = :help_text,
                    `help_link_text` = :help_link_text,
                    `help_link_url`  = :help_link_url,
                    `updated_at`     = NOW()
                WHERE `id` = 1
            ");
            $meta_stmt->execute([
                ':eyebrow'        => $eyebrow,
                ':title'          => $title,
                ':last_updated'   => $last_updated,
                ':help_text'      => $help_text,
                ':help_link_text' => $help_link_text,
                ':help_link_url'  => $help_link_url
            ]);

            $response['success'] = true;
            $response['message'] = 'Page header and settings updated successfully!';
        }
    } elseif ($action === 'toggle_status') {
        $sec_id = (int)($_POST['section_id'] ?? 0);
        $status = (int)($_POST['is_active'] ?? 0);

        if ($sec_id > 0) {
            $tog_stmt = $pdo->prepare("UPDATE `policy_sections` SET `is_active` = :status, `updated_at` = NOW() WHERE `id` = :id");
            $tog_stmt->execute([':status' => $status, ':id' => $sec_id]);
            $response['success'] = true;
            $response['message'] = 'Section status updated.';
        } else {
            $response['message'] = 'Invalid policy section ID.';
        }
    } elseif ($action === 'delete_section') {
        $sec_id = (int)($_POST['section_id'] ?? 0);
        if ($sec_id > 0) {
            // Fetch title for message
            $chk = $pdo->prepare("SELECT `label` FROM `policy_sections` WHERE `id` = :id LIMIT 1");
            $chk->execute([':id' => $sec_id]);
            $row = $chk->fetch();

            if ($row) {
                $del_stmt = $pdo->prepare("DELETE FROM `policy_sections` WHERE `id` = :id");
                $del_stmt->execute([':id' => $sec_id]);
                $response['success'] = true;
                $response['message'] = 'Policy section "' . $row['label'] . '" deleted successfully.';
            } else {
                $response['message'] = 'Section not found.';
            }
        } else {
            $response['message'] = 'Invalid policy section ID.';
        }
    }

    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response);
        exit;
    }

    if ($response['success']) {
        $_SESSION['flash_msg']  = $response['message'];
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_msg']  = $response['message'] ?: 'An error occurred.';
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: policies');
    exit;
}

// --------------------------------------------------------------------------
// 2. FETCH DATA FOR VIEW
// --------------------------------------------------------------------------
$meta = $pdo->query("SELECT * FROM `policies_meta` WHERE `id` = 1 LIMIT 1")->fetch() ?: [
    'eyebrow'        => 'Good to know',
    'title'          => 'Policies',
    'last_updated'   => '05 September 2026',
    'help_text'      => 'Still unsure about something?',
    'help_link_text' => 'Talk to us →',
    'help_link_url'  => 'contact'
];

$sections = $pdo->query("SELECT * FROM `policy_sections` ORDER BY `sort_order` ASC, `id` ASC")->fetchAll();

$total_policies  = count($sections);
$active_policies = count(array_filter($sections, function($s) { return (int)$s['is_active'] === 1; }));

$admin_title    = 'Store Policies';
$admin_subtitle = 'Manage terms & conditions, privacy, shipping, payments, and cookies clauses.';
$admin_page     = 'policies';

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">Store Policies &amp; Terms</h2>
        <p class="admin-page-header__subtitle">Configure storefront legal policies, clauses, return windows, and customer help notes.</p>
    </div>
    <div class="admin-page-header__actions">
        <a href="policy-form" class="admin-btn admin-btn--primary">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Add Policy Section</span>
        </a>
    </div>
</div>

<!-- Flash Alerts -->
<?php if (!empty($_SESSION['flash_msg'])): 
    $is_err = ($_SESSION['flash_type'] ?? 'success') === 'error';
?>
    <div class="admin-alert admin-alert--<?php echo $is_err ? 'error' : 'success'; ?>" role="alert">
        <div class="admin-alert__body">
            <i class="bi bi-<?php echo $is_err ? 'exclamation-circle-fill' : 'check-circle-fill'; ?> admin-alert__icon" aria-hidden="true"></i>
            <span><?php echo htmlspecialchars($_SESSION['flash_msg']); ?></span>
        </div>
        <button type="button" class="admin-alert__close" onclick="this.closest('.admin-alert').remove();" aria-label="Dismiss alert">&times;</button>
    </div>
    <?php unset($_SESSION['flash_msg'], $_SESSION['flash_type']); ?>
<?php endif; ?>

<!-- Two-Column Layout -->
<div class="admin-product-layout">

    <!-- ==============================================================
         LEFT / MAIN COLUMN: POLICIES TABLE
         ============================================================== -->
    <div class="admin-product-layout__main">

        <div class="admin-form-card">
            <div class="admin-form-card__header">
                <div class="admin-form-card__title-group">
                    <h3 class="admin-form-card__title">Policy Sections &amp; Clauses</h3>
                    <p class="admin-form-card__subtitle">Showing <?php echo $total_policies; ?> policy clauses (<?php echo $active_policies; ?> published on storefront).</p>
                </div>
            </div>

            <div class="admin-form-card__body admin-form-card__body--flush">
                <?php if (empty($sections)): ?>
                    <div class="admin-table-empty">
                        <div class="admin-table-empty__icon">
                            <i class="bi bi-shield-check" aria-hidden="true"></i>
                        </div>
                        <h4 class="admin-table-empty__title">No Policy Sections Defined</h4>
                        <p class="admin-table-empty__desc">Add your first policy section to display terms, shipping, or returns clauses on the website.</p>
                        <a href="policy-form" class="admin-btn admin-btn--primary">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i>
                            <span>Add Policy Section</span>
                        </a>
                    </div>
                <?php else: ?>
                    <div class="admin-table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th class="admin-col-id">#ID</th>
                                    <th style="width: 50px;">Order</th>
                                    <th class="admin-col-details">Section Title &amp; Anchor</th>
                                    <th style="width: 110px;">Clauses</th>
                                    <th style="width: 100px;">Status</th>
                                    <th class="admin-col-actions">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sections as $index => $sec): 
                                    $num = $index + 1;
                                    $paragraphs = array_values(array_filter(array_map('trim', preg_split('/\r\n\r\n|\n\n|\r\r/', $sec['body'])), 'strlen'));
                                    $clause_count = count($paragraphs);
                                    $is_act = (int)$sec['is_active'] === 1;
                                ?>
                                    <tr id="policyRow_<?php echo (int)$sec['id']; ?>">
                                        <td class="admin-col-id">
                                            <span class="admin-cat-id-badge">#<?php echo (int)$sec['id']; ?></span>
                                        </td>
                                        <td>
                                            <span class="admin-badge admin-badge--neutral" style="font-weight: 600;">
                                                <?php echo str_pad((string)$num, 2, '0', STR_PAD_LEFT); ?>
                                            </span>
                                        </td>
                                        <td class="admin-col-details">
                                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 3px;">
                                                <a href="policy-form?id=<?php echo (int)$sec['id']; ?>" class="admin-cat-name" style="text-decoration: none; color: inherit; font-weight: 600;">
                                                    <?php echo htmlspecialchars($sec['label']); ?>
                                                </a>
                                                <span class="admin-badge admin-badge--blue" title="Direct URL anchor: policies#<?php echo htmlspecialchars($sec['slug']); ?>">
                                                    #<?php echo htmlspecialchars($sec['slug']); ?>
                                                </span>
                                            </div>
                                            <p style="margin: 0; font-size: 12px; color: var(--admin-text-muted); line-height: 1.4; max-width: 480px;">
                                                <?php echo htmlspecialchars(mb_substr($sec['lead'], 0, 110)) . (mb_strlen($sec['lead']) > 110 ? '...' : ''); ?>
                                            </p>
                                        </td>
                                        <td>
                                            <span class="admin-badge admin-badge--neutral">
                                                <i class="bi bi-card-text" style="margin-right: 4px;"></i>
                                                <?php echo $clause_count; ?> <?php echo $clause_count === 1 ? 'Clause' : 'Clauses'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" style="display: inline;" class="js-toggle-status-form">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="section_id" value="<?php echo (int)$sec['id']; ?>">
                                                <input type="hidden" name="is_active" value="<?php echo $is_act ? 0 : 1; ?>">
                                                <button type="submit" 
                                                        class="admin-badge <?php echo $is_act ? 'admin-badge--green' : 'admin-badge--neutral'; ?>" 
                                                        style="border: none; cursor: pointer; text-decoration: none; font-size: 11px; padding: 4px 8px;"
                                                        title="Click to toggle status">
                                                    <i class="bi bi-<?php echo $is_act ? 'check-circle-fill' : 'dash-circle'; ?>" style="margin-right: 4px;"></i>
                                                    <?php echo $is_act ? 'Active' : 'Draft'; ?>
                                                </button>
                                            </form>
                                        </td>
                                        <td class="admin-col-actions admin-text-right">
                                            <div class="admin-table-actions admin-actions-end">
                                                <a href="policy-form?id=<?php echo (int)$sec['id']; ?>" 
                                                   class="admin-btn admin-btn--secondary admin-btn--sm"
                                                   title="Edit Policy Section">
                                                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                    <span>Edit</span>
                                                </a>
                                                <button type="button" 
                                                        class="admin-btn admin-btn--danger admin-btn--sm js-delete-policy"
                                                        data-id="<?php echo (int)$sec['id']; ?>"
                                                        data-label="<?php echo htmlspecialchars($sec['label'], ENT_QUOTES); ?>"
                                                        title="Delete Policy Section">
                                                    <i class="bi bi-trash3" aria-hidden="true"></i>
                                                    <span>Delete</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- ==============================================================
         RIGHT / SIDE COLUMN: PAGE HEADER & HELP WIDGET SETTINGS
         ============================================================== -->
    <div class="admin-product-layout__side">

        <!-- Page Header & Help Widget Settings -->
        <div class="admin-form-card">
            <div class="admin-form-card__header">
                <div class="admin-form-card__title-group">
                    <h3 class="admin-form-card__title">Page Header &amp; Meta</h3>
                    <p class="admin-form-card__subtitle">Hero banner headings, last updated stamp, and customer help note.</p>
                </div>
            </div>

            <div class="admin-form-card__body">
                <form id="policiesMetaForm" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
                    <input type="hidden" name="action" value="update_meta">

                    <!-- Eyebrow -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="metaEyebrow">Hero Eyebrow</label>
                        <input type="text"
                               id="metaEyebrow"
                               name="eyebrow"
                               class="admin-form-input"
                               value="<?php echo htmlspecialchars($meta['eyebrow']); ?>"
                               placeholder="e.g. Good to know"
                               maxlength="100"
                               autocomplete="off">
                    </div>

                    <!-- Title -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="metaTitle">
                            Hero Page Title <span class="req">*</span>
                        </label>
                        <input type="text"
                               id="metaTitle"
                               name="title"
                               class="admin-form-input"
                               value="<?php echo htmlspecialchars($meta['title']); ?>"
                               placeholder="e.g. Policies"
                               required
                               maxlength="150"
                               autocomplete="off">
                    </div>

                    <!-- Last Updated Note -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="metaLastUpdated">
                            Last Updated Date Note
                        </label>
                        <input type="text"
                               id="metaLastUpdated"
                               name="last_updated"
                               class="admin-form-input"
                               value="<?php echo htmlspecialchars($meta['last_updated']); ?>"
                               placeholder="e.g. 05 September 2026"
                               maxlength="100"
                               autocomplete="off">
                        <small class="admin-form-optional">Appears at the foot of all clauses.</small>
                    </div>

                    <hr style="border: none; border-top: 1px solid var(--admin-border); margin: 16px 0;">

                    <!-- Help Box Text -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="metaHelpText">
                            Help Widget Text
                        </label>
                        <input type="text"
                               id="metaHelpText"
                               name="help_text"
                               class="admin-form-input"
                               value="<?php echo htmlspecialchars($meta['help_text']); ?>"
                               placeholder="e.g. Still unsure about something?"
                               maxlength="200"
                               autocomplete="off">
                    </div>

                    <!-- Help Link Text & URL -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="metaHelpLinkText">
                            Help Link Label
                        </label>
                        <input type="text"
                               id="metaHelpLinkText"
                               name="help_link_text"
                               class="admin-form-input"
                               value="<?php echo htmlspecialchars($meta['help_link_text']); ?>"
                               placeholder="e.g. Talk to us →"
                               maxlength="100"
                               autocomplete="off">
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-form-label" for="metaHelpLinkUrl">
                            Help Link Destination URL
                        </label>
                        <input type="text"
                               id="metaHelpLinkUrl"
                               name="help_link_url"
                               class="admin-form-input"
                               value="<?php echo htmlspecialchars($meta['help_link_url']); ?>"
                               placeholder="e.g. contact"
                               maxlength="255"
                               autocomplete="off">
                    </div>

                    <div style="margin-top: 18px;">
                        <button type="submit" class="admin-btn admin-btn--primary" style="width: 100%; justify-content: center;" id="saveMetaBtn">
                            <i class="bi bi-check2" aria-hidden="true"></i>
                            <span>Save Header &amp; Help Settings</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

</div>

<!-- Delete Confirmation Modal -->
<div class="admin-modal-overlay" id="deletePolicyModal" aria-hidden="true">
    <div class="admin-modal" style="max-width: 440px;">
        <div class="admin-modal__header">
            <div class="admin-modal__title-group">
                <h4 class="admin-modal__title">Delete Policy Section</h4>
                <p class="admin-modal__subtitle">Confirm permanent removal from the storefront.</p>
            </div>
            <button type="button" class="admin-modal__close" id="closeDeleteModalBtn" aria-label="Close dialog">&times;</button>
        </div>
        <div class="admin-modal__body">
            <p style="margin: 0; font-size: 13.5px; line-height: 1.5; color: var(--admin-text-body);">
                Are you sure you want to delete policy section <strong id="deletePolicyLabel"></strong>?
            </p>
            <p style="margin: 8px 0 0; font-size: 12px; color: var(--admin-text-muted);">
                If this anchor is linked in the footer or customer emails, visitors will land on the top of the policies page instead.
            </p>
        </div>
        <div class="admin-modal__footer">
            <div class="admin-modal__footer-left"></div>
            <div class="admin-modal__footer-right">
                <button type="button" class="admin-btn admin-btn--secondary" id="cancelDeleteBtn">Cancel</button>
                <form method="POST" id="deletePolicyForm" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
                    <input type="hidden" name="action" value="delete_section">
                    <input type="hidden" name="section_id" id="deletePolicyId" value="0">
                    <button type="submit" class="admin-btn admin-btn--danger">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                        <span>Delete Section</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Delete Modal
    const deleteModal = document.getElementById('deletePolicyModal');
    const deleteForm  = document.getElementById('deletePolicyForm');
    const deleteId    = document.getElementById('deletePolicyId');
    const deleteLabel = document.getElementById('deletePolicyLabel');
    const closeBtn    = document.getElementById('closeDeleteModalBtn');
    const cancelBtn   = document.getElementById('cancelDeleteBtn');

    document.querySelectorAll('.js-delete-policy').forEach(btn => {
        btn.addEventListener('click', function() {
            const id    = this.getAttribute('data-id');
            const label = this.getAttribute('data-label');
            deleteId.value = id;
            deleteLabel.textContent = `"${label}"`;
            deleteModal.classList.add('is-active');
            deleteModal.setAttribute('aria-hidden', 'false');
        });
    });

    function closeDeleteModal() {
        deleteModal.classList.remove('is-active');
        deleteModal.setAttribute('aria-hidden', 'true');
    }

    if (closeBtn)  closeBtn.addEventListener('click', closeDeleteModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeDeleteModal);
    deleteModal.addEventListener('click', function(e) {
        if (e.target === deleteModal) closeDeleteModal();
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
