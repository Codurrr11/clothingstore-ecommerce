<?php
/**
 * RK ADMIN — CREATE / EDIT POLICY SECTION
 *
 * Provides a minimal, executive form to add or edit policy sections,
 * URL anchor slugs, lead sentences, and clauses/paragraphs.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

// --------------------------------------------------------------------------
// 1. DETERMINE EDIT VS CREATE MODE
// --------------------------------------------------------------------------
$policy_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$is_edit   = false;
$policy    = null;

if ($policy_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM `policy_sections` WHERE `id` = :id LIMIT 1");
    $stmt->execute([':id' => $policy_id]);
    $policy = $stmt->fetch();

    if ($policy) {
        $is_edit = true;
    } else {
        $_SESSION['flash_msg']  = 'The requested policy section does not exist.';
        $_SESSION['flash_type'] = 'error';
        header('Location: policies');
        exit;
    }
}

// --------------------------------------------------------------------------
// 2. HANDLE FORM SUBMISSION (POST)
// --------------------------------------------------------------------------
$form_errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_ajax    = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $form_errors[] = 'Security validation failed or session expired. Please refresh the page.';
    } else {
        $label      = trim($_POST['label'] ?? '');
        $raw_slug   = trim($_POST['slug'] ?? '');
        $lead       = trim($_POST['lead'] ?? '');
        $body       = trim($_POST['body'] ?? '');
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        $is_active  = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;

        // Validation
        if ($label === '') {
            $form_errors[] = 'Policy section title / label is required.';
        } elseif (mb_strlen($label) > 150) {
            $form_errors[] = 'Policy title must not exceed 150 characters.';
        }

        if ($raw_slug === '') {
            $slug = rk_generate_unique_policy_slug($pdo, $label, $is_edit ? $policy_id : 0);
        } else {
            $slug = strtolower(trim(preg_replace('/[^a-z0-9_-]+/i', '-', $raw_slug), '-'));
            // Check uniqueness
            $chk_sql = "SELECT `id` FROM `policy_sections` WHERE `slug` = :slug" . ($is_edit ? " AND `id` != :id" : "") . " LIMIT 1";
            $chk = $pdo->prepare($chk_sql);
            $chk_params = [':slug' => $slug];
            if ($is_edit) {
                $chk_params[':id'] = $policy_id;
            }
            $chk->execute($chk_params);
            if ($chk->fetch()) {
                $form_errors[] = 'The URL anchor slug "' . htmlspecialchars($slug) . '" is already in use by another policy.';
            }
        }

        if ($lead === '') {
            $form_errors[] = 'Opening lead / summary sentence is required.';
        }

        if ($body === '') {
            $form_errors[] = 'Policy clauses / paragraphs are required.';
        }

        // Default sort order if new and 0
        if (!$is_edit && $sort_order === 0) {
            $max_order = (int)$pdo->query("SELECT MAX(`sort_order`) FROM `policy_sections`")->fetchColumn();
            $sort_order = $max_order + 1;
        }

        // Save if no errors
        if (empty($form_errors)) {
            if ($is_edit) {
                $upd = $pdo->prepare("
                    UPDATE `policy_sections` SET
                        `label`      = :label,
                        `slug`       = :slug,
                        `lead`       = :lead,
                        `body`       = :body,
                        `sort_order` = :sort_order,
                        `is_active`  = :is_active,
                        `updated_at` = NOW()
                    WHERE `id` = :id
                ");
                $saved = $upd->execute([
                    ':label'      => $label,
                    ':slug'       => $slug,
                    ':lead'       => $lead,
                    ':body'       => $body,
                    ':sort_order' => $sort_order,
                    ':is_active'  => $is_active,
                    ':id'         => $policy_id
                ]);

                if ($saved) {
                    if ($is_ajax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'message' => 'Policy section updated successfully!']);
                        exit;
                    }
                    $_SESSION['flash_msg']  = 'Policy section "' . $label . '" was updated successfully!';
                    $_SESSION['flash_type'] = 'success';
                    header('Location: policies');
                    exit;
                } else {
                    $form_errors[] = 'Database error while updating policy section.';
                }
            } else {
                $ins = $pdo->prepare("
                    INSERT INTO `policy_sections` (
                        `label`, `slug`, `lead`, `body`, `sort_order`, `is_active`
                    ) VALUES (
                        :label, :slug, :lead, :body, :sort_order, :is_active
                    )
                ");
                $saved = $ins->execute([
                    ':label'      => $label,
                    ':slug'       => $slug,
                    ':lead'       => $lead,
                    ':body'       => $body,
                    ':sort_order' => $sort_order,
                    ':is_active'  => $is_active
                ]);

                if ($saved) {
                    if ($is_ajax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'message' => 'New policy section added successfully!']);
                        exit;
                    }
                    $_SESSION['flash_msg']  = 'New policy section "' . $label . '" was added successfully!';
                    $_SESSION['flash_type'] = 'success';
                    header('Location: policies');
                    exit;
                } else {
                    $form_errors[] = 'Database error while creating policy section.';
                }
            }
        }

        if ($is_ajax && !empty($form_errors)) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => implode(' ', $form_errors)]);
            exit;
        }
    }
}

// --------------------------------------------------------------------------
// 3. PREPARE VIEW VALUES
// --------------------------------------------------------------------------
$val_label      = $_POST['label']      ?? ($policy['label']      ?? '');
$val_slug       = $_POST['slug']       ?? ($policy['slug']       ?? '');
$val_lead       = $_POST['lead']       ?? ($policy['lead']       ?? '');
$val_body       = $_POST['body']       ?? ($policy['body']       ?? '');
$val_sort_order = isset($_POST['sort_order']) ? (int)$_POST['sort_order'] : (isset($policy['sort_order']) ? (int)$policy['sort_order'] : 0);
$val_is_active  = isset($_POST['is_active'])  ? (int)$_POST['is_active']  : (isset($policy['is_active'])  ? (int)$policy['is_active']  : 1);

// Auto-calculate initial clause count
$initial_paras = array_values(array_filter(array_map('trim', preg_split('/\r\n\r\n|\n\n|\r\r/', $val_body)), 'strlen'));
$clause_count  = count($initial_paras);

$admin_title    = $is_edit ? 'Edit Policy Section' : 'Add Policy Section';
$admin_subtitle = $is_edit ? 'Update clauses, wording, and anchor for ' . htmlspecialchars($val_label) : 'Add a new terms, shipping, returns, or privacy clause.';
$admin_page     = 'policy-form';

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">
            <?php echo $is_edit ? 'Edit Policy: ' . htmlspecialchars($val_label) : 'Add New Policy Section'; ?>
        </h2>
        <p class="admin-page-header__subtitle">
            <?php echo $is_edit ? 'Modify policy clauses, lead summary, and storefront anchor.' : 'Create a new policy section with numbered clauses on the storefront.'; ?>
        </p>
    </div>
    <div class="admin-page-header__actions">
        <a href="policies" class="admin-btn admin-btn--secondary">Cancel</a>
        <button type="submit" form="policyForm" class="admin-btn admin-btn--primary" id="savePolicyBtn">
            <i class="bi bi-check2" aria-hidden="true"></i>
            <span><?php echo $is_edit ? 'Update Policy Section' : 'Save Policy Section'; ?></span>
        </button>
    </div>
</div>

<!-- Validation Errors Banner -->
<?php if (!empty($form_errors)): ?>
    <div class="admin-alert admin-alert--error" role="alert">
        <div class="admin-alert__body">
            <i class="bi bi-exclamation-circle-fill admin-alert__icon" aria-hidden="true"></i>
            <div>
                <strong style="display: block; margin-bottom: 2px;">Please correct the following:</strong>
                <ul style="margin: 0; padding-left: 18px; font-size: 12.5px;">
                    <?php foreach ($form_errors as $err): ?>
                        <li><?php echo htmlspecialchars($err); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <button type="button" class="admin-alert__close" onclick="this.closest('.admin-alert').remove();" aria-label="Dismiss alert">&times;</button>
    </div>
<?php endif; ?>

<!-- Main Form Container -->
<form action="policy-form<?php echo $is_edit ? '?id=' . $policy_id : ''; ?>"
      method="POST"
      id="policyForm"
      class="admin-product-form"
      novalidate>

    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
    <?php if ($is_edit): ?>
        <input type="hidden" name="policy_id" value="<?php echo (int)$policy_id; ?>">
    <?php endif; ?>

    <div class="admin-product-layout">

        <!-- ==============================================================
             LEFT / MAIN COLUMN (Title, Slug, Lead & Clauses)
             ============================================================== -->
        <div class="admin-product-layout__main">

            <!-- Card 1: Section Identity & Routing -->
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Policy Identity &amp; Routing</h3>
                        <p class="admin-form-card__subtitle">Define the policy headline and storefront URL anchor.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">

                    <!-- Title / Label -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="policyLabelInput">
                            Policy Section Title <span class="req">*</span>
                        </label>
                        <input type="text"
                               id="policyLabelInput"
                               name="label"
                               class="admin-form-input"
                               value="<?php echo htmlspecialchars($val_label); ?>"
                               placeholder="e.g. Shipping & Returns, Terms & Conditions, Cancellation Policy"
                               required
                               maxlength="150"
                               autocomplete="off">
                    </div>

                    <!-- URL Anchor Slug -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="policySlugInput">
                            URL Anchor Slug <span class="req">*</span>
                        </label>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-family: monospace; font-size: 13px; color: var(--admin-text-muted); background: var(--admin-subtle-bg); padding: 8px 10px; border: 1px solid var(--admin-border); border-radius: var(--admin-radius-sm);">
                                policies#
                            </span>
                            <input type="text"
                                   id="policySlugInput"
                                   name="slug"
                                   class="admin-form-input"
                                   value="<?php echo htmlspecialchars($val_slug); ?>"
                                   placeholder="e.g. shipping, terms, cancellation"
                                   maxlength="60"
                                   autocomplete="off"
                                   style="flex: 1;">
                        </div>
                        <small class="admin-form-optional" style="margin-top: 4px; display: block;">
                            Direct browser anchor for footer links. Allowed: lowercase letters, numbers, and dashes.
                        </small>
                    </div>

                    <!-- Lead Sentence -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="policyLeadInput">
                            Opening Lead Sentence <span class="req">*</span>
                        </label>
                        <textarea id="policyLeadInput"
                                  name="lead"
                                  class="admin-form-textarea"
                                  rows="2"
                                  placeholder="e.g. Every garment is quality-checked, folded and dispatched from our Kota store."
                                  required><?php echo htmlspecialchars($val_lead); ?></textarea>
                        <small class="admin-form-optional">
                            Appears as the prominent italicized/styled intro paragraph right under the policy heading.
                        </small>
                    </div>

                </div>
            </div>

            <!-- Card 2: Clauses & Paragraphs -->
            <div class="admin-form-card" style="margin-top: 20px;">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Policy Clauses &amp; Terms Body</h3>
                        <p class="admin-form-card__subtitle">Enter each legal term or service paragraph separated by a blank line.</p>
                    </div>
                    <span class="admin-badge admin-badge--neutral" id="clauseCounterBadge" style="font-size: 11.5px;">
                        <i class="bi bi-card-text" style="margin-right: 4px;"></i>
                        <span id="clauseCountNum"><?php echo $clause_count; ?></span> <?php echo $clause_count === 1 ? 'Clause' : 'Clauses'; ?> detected
                    </span>
                </div>

                <div class="admin-form-card__body">

                    <div class="admin-form-group">
                        <label class="admin-form-label" for="policyBodyInput">
                            Clauses &amp; Policy Paragraphs <span class="req">*</span>
                        </label>
                        <textarea id="policyBodyInput"
                                  name="body"
                                  class="admin-form-textarea"
                                  rows="12"
                                  style="line-height: 1.6; font-size: 13.5px;"
                                  placeholder="Enter the first paragraph or clause here...&#10;&#10;Leave an empty line (press Enter twice) to start the next clause or sub-paragraph.&#10;&#10;Each paragraph block will automatically be rendered inside a separate clause paragraph on the storefront."
                                  required><?php echo htmlspecialchars($val_body); ?></textarea>
                        <small class="admin-form-optional" style="margin-top: 6px; display: block;">
                            <i class="bi bi-info-circle" style="margin-right: 4px;"></i>
                            Tip: Separate each clause or rule with an empty line (double Enter). The storefront wraps each block into a clean <code>&lt;p class="policy__para"&gt;</code> element.
                        </small>
                    </div>

                </div>
            </div>

        </div>

        <!-- ==============================================================
             RIGHT / SIDE COLUMN (Status, Sort Order & Info)
             ============================================================== -->
        <div class="admin-product-layout__side">

            <!-- Card 1: Publishing Settings -->
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">
                            <i class="bi bi-sliders2" style="margin-right: 6px; color: var(--admin-accent);"></i>
                            Publishing &amp; Order
                        </h3>
                        <p class="admin-form-card__subtitle">Visibility and sequence on the storefront policies page.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">

                    <!-- Status Toggle -->
                    <div class="admin-form-group">
                        <div class="admin-form-label-row">
                            <label class="admin-form-label">Section Status</label>
                            <span class="admin-status-badge <?php echo $val_is_active === 1 ? 'admin-status-badge--published' : 'admin-status-badge--draft'; ?>" id="statusLiveBadge">
                                <span class="admin-status-dot <?php echo $val_is_active === 1 ? 'admin-status-dot--published' : 'admin-status-dot--draft'; ?>"></span>
                                <span id="statusLiveBadgeText"><?php echo $val_is_active === 1 ? 'Live on Store' : 'Draft / Hidden'; ?></span>
                            </span>
                        </div>
                        <div class="admin-status-toggle-group">
                            <label class="admin-status-radio-card<?php echo $val_is_active === 1 ? ' is-selected' : ''; ?>" for="statusPublishedRadio">
                                <input type="radio" id="statusPublishedRadio" name="is_active" value="1" <?php echo $val_is_active === 1 ? 'checked' : ''; ?>>
                                <div class="admin-status-radio-content">
                                    <div class="admin-status-radio-title">
                                        <span class="admin-status-dot admin-status-dot--published"></span>
                                        Published
                                    </div>
                                    <div class="admin-status-radio-desc">Live on storefront</div>
                                </div>
                            </label>

                            <label class="admin-status-radio-card<?php echo $val_is_active === 0 ? ' is-selected' : ''; ?>" for="statusDraftRadio">
                                <input type="radio" id="statusDraftRadio" name="is_active" value="0" <?php echo $val_is_active === 0 ? 'checked' : ''; ?>>
                                <div class="admin-status-radio-content">
                                    <div class="admin-status-radio-title">
                                        <span class="admin-status-dot admin-status-dot--draft"></span>
                                        Draft
                                    </div>
                                    <div class="admin-status-radio-desc">Hidden from site</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Sort Order -->
                    <div class="admin-form-group" style="margin-bottom: 16px;">
                        <div class="admin-form-label-row">
                            <label class="admin-form-label" for="policySortOrderInput">
                                Display Sort Order
                            </label>
                            <span class="admin-form-badge-subtle">Lower = Higher Up</span>
                        </div>
                        <div class="admin-stepper-input-wrap">
                            <div class="admin-input-icon-prefix">
                                <i class="bi bi-sort-numeric-down"></i>
                            </div>
                            <input type="number"
                                   id="policySortOrderInput"
                                   name="sort_order"
                                   class="admin-form-input admin-form-input--stepper"
                                   value="<?php echo (int)$val_sort_order; ?>"
                                   min="0"
                                   step="1">
                        </div>
                        <p class="admin-form-hint">
                            <i class="bi bi-info-circle me-1"></i>
                            Determines sequence in side index (Contents) and main clauses list (1, 2, 3...).
                        </p>
                    </div>

                    <!-- Live Summary Meta Bar -->
                    <div class="admin-policy-meta-summary">
                        <div class="admin-policy-meta-item">
                            <i class="bi bi-list-ol"></i>
                            <span>Clauses:</span>
                            <strong id="sideClauseCount"><?php echo $clause_count; ?></strong>
                        </div>
                        <div class="admin-policy-meta-divider"></div>
                        <div class="admin-policy-meta-item">
                            <i class="bi bi-link-45deg"></i>
                            <span>Anchor:</span>
                            <code id="sideSlugPreview">#<?php echo htmlspecialchars($val_slug ?: 'slug'); ?></code>
                        </div>
                    </div>

                </div>
            </div>

        </div>

    </div>

</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const labelInput       = document.getElementById('policyLabelInput');
    const slugInput        = document.getElementById('policySlugInput');
    const bodyInput        = document.getElementById('policyBodyInput');
    const countNum         = document.getElementById('clauseCountNum');
    const sideClauseCount  = document.getElementById('sideClauseCount');
    const sideSlugPreview  = document.getElementById('sideSlugPreview');
    const statusLiveBadge  = document.getElementById('statusLiveBadge');
    const statusBadgeText  = document.getElementById('statusLiveBadgeText');

    // Auto-generate slug on typing label if slug is untouched
    let slugManual = <?php echo ($is_edit || $val_slug !== '') ? 'true' : 'false'; ?>;

    function syncSlugPreview(slugVal) {
        if (sideSlugPreview) {
            sideSlugPreview.textContent = '#' + (slugVal || 'slug');
        }
    }

    if (slugInput) {
        slugInput.addEventListener('input', function() {
            slugManual = true;
            this.value = this.value.toLowerCase().replace(/[^a-z0-9_-]/g, '-');
            syncSlugPreview(this.value);
        });
    }

    if (labelInput && slugInput) {
        labelInput.addEventListener('input', function() {
            if (!slugManual) {
                slugInput.value = this.value
                    .toLowerCase()
                    .trim()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '');
                syncSlugPreview(slugInput.value);
            }
        });
    }

    // Real-time clause counter
    function updateClauseCount() {
        if (!bodyInput) return;
        const text = bodyInput.value.trim();
        let count = 0;
        if (text) {
            const paras = text.split(/\r\n\r\n|\n\n|\r\r/).filter(p => p.trim().length > 0);
            count = paras.length;
        }
        if (countNum) countNum.textContent = count;
        if (sideClauseCount) sideClauseCount.textContent = count;
    }

    if (bodyInput) {
        bodyInput.addEventListener('input', updateClauseCount);
    }

    // Status toggle radio cards visual state & badge sync
    document.querySelectorAll('.admin-status-radio-card input[type="radio"]').forEach(radio => {
        radio.addEventListener('change', function() {
            document.querySelectorAll('.admin-status-radio-card').forEach(c => c.classList.remove('is-selected'));
            if (this.checked) {
                const card = this.closest('.admin-status-radio-card');
                if (card) card.classList.add('is-selected');

                const isPublished = (this.value === '1');
                if (statusLiveBadge && statusBadgeText) {
                    if (isPublished) {
                        statusLiveBadge.className = 'admin-status-badge admin-status-badge--published';
                        statusLiveBadge.innerHTML = '<span class="admin-status-dot admin-status-dot--published"></span><span id="statusLiveBadgeText">Live on Store</span>';
                    } else {
                        statusLiveBadge.className = 'admin-status-badge admin-status-badge--draft';
                        statusLiveBadge.innerHTML = '<span class="admin-status-dot admin-status-dot--draft"></span><span id="statusLiveBadgeText">Draft / Hidden</span>';
                    }
                }
            }
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
