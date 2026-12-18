<?php
/**
 * RK ADMIN — HOME PAGE / FAQ
 *
 * Drives the storefront's "Your questions answered" accordion on index.php.
 * The section heading is a single row, so it sits in a plain form at the top
 * of the page; the questions are a list, so they sit in a table below it with
 * the usual add / edit / delete modal.
 *
 * Every write runs over AJAX against this same file, with a Post-Redirect-Get
 * fallback so a refresh never resubmits a form.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

const FAQ_HEAD_ID = 1;

// --------------------------------------------------------------------------
// HELPER: RENDER FAQ TABLE HTML
// --------------------------------------------------------------------------
function render_faq_table_content($faqs) {
    ob_start();
    if (empty($faqs)): ?>
        <div class="admin-table-empty">
            <div class="admin-table-empty__icon">
                <i class="bi bi-patch-question" aria-hidden="true"></i>
            </div>
            <h4 class="admin-table-empty__title">No Questions Yet</h4>
            <p class="admin-table-empty__desc">Add your first question to fill the homepage FAQ accordion.</p>
            <button type="button" class="admin-btn admin-btn--primary" id="emptyAddFaqBtn">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                <span>Add First Question</span>
            </button>
        </div>
    <?php else: ?>
        <div class="admin-table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th class="admin-col-id">#ID</th>
                        <th class="admin-col-order">No.</th>
                        <th class="admin-col-details">Question &amp; Answer</th>
                        <th class="admin-col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody id="faqTableBody">
                    <?php foreach ($faqs as $index => $faq): ?>
                        <tr id="faqRow_<?php echo (int)$faq['id']; ?>">
                            <td class="admin-col-id">
                                <span class="admin-cat-id-badge">#<?php echo (int)$faq['id']; ?></span>
                            </td>
                            <td class="admin-col-order">
                                <span class="admin-faq-index"><?php echo str_pad($index + 1, 2, '0', STR_PAD_LEFT); ?></span>
                            </td>
                            <td class="admin-col-details">
                                <span class="admin-cat-name"><?php echo htmlspecialchars($faq['question']); ?></span>
                                <p class="admin-faq-answer"><?php echo htmlspecialchars($faq['answer']); ?></p>
                            </td>
                            <td class="admin-col-actions admin-text-right">
                                <div class="admin-table-actions admin-actions-end">
                                    <button type="button"
                                            class="admin-btn admin-btn--secondary admin-btn--sm js-edit-faq"
                                            data-id="<?php echo (int)$faq['id']; ?>"
                                            data-question="<?php echo htmlspecialchars($faq['question'], ENT_QUOTES); ?>"
                                            data-answer="<?php echo htmlspecialchars($faq['answer'], ENT_QUOTES); ?>"
                                            title="Edit Question">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i> <span>Edit</span>
                                    </button>
                                    <button type="button"
                                            class="admin-btn admin-btn--danger admin-btn--sm js-delete-faq"
                                            data-id="<?php echo (int)$faq['id']; ?>"
                                            data-question="<?php echo htmlspecialchars($faq['question'], ENT_QUOTES); ?>"
                                            title="Delete Question">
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
    $faqs = $pdo->query("SELECT * FROM `home_faqs` ORDER BY `sort_order` ASC, `id` ASC")->fetchAll();
    echo json_encode([
        'success' => true,
        'html'    => render_faq_table_content($faqs),
        'count'   => count($faqs)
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
    } elseif ($action === 'save_heading') {
        $eyebrow  = trim($_POST['eyebrow'] ?? '');
        $title    = trim($_POST['title'] ?? '');
        $subtitle = trim($_POST['subtitle'] ?? '');

        if ($title === '') {
            $response['message'] = 'Please provide a section title.';
        } elseif (mb_strlen($title) > 150 || mb_strlen($eyebrow) > 150) {
            $response['message'] = 'Eyebrow and title must not exceed 150 characters.';
        } elseif (mb_strlen($subtitle) > 500) {
            $response['message'] = 'Subtitle must not exceed 500 characters.';
        } else {
            // The row is seeded on install; the upsert keeps the form working
            // even if it was cleared out of the database by hand.
            $save = $pdo->prepare("
                INSERT INTO `home_faq_section` (`id`, `eyebrow`, `title`, `subtitle`)
                VALUES (:id, :eyebrow, :title, :subtitle)
                ON DUPLICATE KEY UPDATE
                    `eyebrow` = VALUES(`eyebrow`),
                    `title` = VALUES(`title`),
                    `subtitle` = VALUES(`subtitle`)
            ");
            if ($save->execute([
                ':id'       => FAQ_HEAD_ID,
                ':eyebrow'  => $eyebrow,
                ':title'    => $title,
                ':subtitle' => $subtitle
            ])) {
                $response['success'] = true;
                $response['message'] = 'Section heading updated successfully!';
            } else {
                $response['message'] = 'Database error while saving the section heading.';
            }
        }
    } elseif ($action === 'add' || $action === 'edit') {
        $id       = (int)($_POST['faq_id'] ?? 0);
        $question = trim($_POST['question'] ?? '');
        $answer   = trim($_POST['answer'] ?? '');

        $existing = null;
        if ($action === 'edit') {
            $chk = $pdo->prepare("SELECT * FROM `home_faqs` WHERE `id` = :id LIMIT 1");
            $chk->execute([':id' => $id]);
            $existing = $chk->fetch();
        }

        if ($question === '') {
            $response['message'] = 'Please provide the question.';
        } elseif (mb_strlen($question) > 400) {
            $response['message'] = 'Question must not exceed 400 characters.';
        } elseif ($answer === '') {
            $response['message'] = 'Please provide the answer.';
        } elseif ($action === 'edit' && !$existing) {
            $response['message'] = 'Question not found.';
        } else {
            if ($action === 'add') {
                $next_order = (int)$pdo->query("SELECT COALESCE(MAX(`sort_order`), 0) + 1 FROM `home_faqs`")->fetchColumn();
                $stmt = $pdo->prepare("INSERT INTO `home_faqs` (`question`, `answer`, `sort_order`) VALUES (:q, :a, :sort)");
                $ok   = $stmt->execute([':q' => $question, ':a' => $answer, ':sort' => $next_order]);
                $done = 'Question added successfully!';
            } else {
                $stmt = $pdo->prepare("UPDATE `home_faqs` SET `question` = :q, `answer` = :a WHERE `id` = :id");
                $ok   = $stmt->execute([':q' => $question, ':a' => $answer, ':id' => $id]);
                $done = 'Question updated successfully!';
            }

            if ($ok) {
                $response['success'] = true;
                $response['message'] = $done;
            } else {
                $response['message'] = 'Database error while saving the question.';
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['faq_id'] ?? 0);

        if ($id <= 0) {
            $response['message'] = 'Invalid question ID.';
        } else {
            $chk = $pdo->prepare("SELECT * FROM `home_faqs` WHERE `id` = :id LIMIT 1");
            $chk->execute([':id' => $id]);
            $existing = $chk->fetch();

            if (!$existing) {
                $response['message'] = 'Question not found or already deleted.';
            } else {
                $del = $pdo->prepare("DELETE FROM `home_faqs` WHERE `id` = :id");
                if ($del->execute([':id' => $id])) {
                    $response['success'] = true;
                    $response['message'] = 'Question deleted successfully.';
                } else {
                    $response['message'] = 'Database error while deleting the question.';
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
    header('Location: faq');
    exit;
}

// --------------------------------------------------------------------------
// LOAD CURRENT CONTENT FOR THE PAGE
// --------------------------------------------------------------------------
$head_stmt = $pdo->prepare("SELECT * FROM `home_faq_section` WHERE `id` = :id LIMIT 1");
$head_stmt->execute([':id' => FAQ_HEAD_ID]);
$heading = $head_stmt->fetch() ?: ['eyebrow' => '', 'title' => '', 'subtitle' => ''];

$faqs = $pdo->query("SELECT * FROM `home_faqs` ORDER BY `sort_order` ASC, `id` ASC")->fetchAll();

$admin_title    = 'FAQ';
$admin_subtitle = 'Edit the section heading and manage the homepage questions.';
$admin_page     = 'faq';

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="assets/css/admin-faq.css?v=<?php echo rk_asset_v('assets/css/admin-faq.css'); ?>">

<!-- Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">Home FAQ</h2>
        <p class="admin-page-header__subtitle">Set the section heading, then add, edit or remove the questions in the homepage accordion.</p>
    </div>
    <div class="admin-page-header__actions">
        <button type="button" class="admin-btn admin-btn--primary" id="openAddFaqBtn">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Add Question</span>
        </button>
    </div>
</div>

<!-- SECTION HEADING FORM -->
<form id="faqHeadingForm" method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
    <input type="hidden" name="action" value="save_heading">

    <div class="admin-form-card">
        <div class="admin-form-card__header">
            <div class="admin-form-card__title-group">
                <h3 class="admin-form-card__title">Section Heading</h3>
                <p class="admin-form-card__subtitle">Shown above the accordion on the homepage.</p>
            </div>
        </div>

        <div class="admin-form-card__body">
            <div class="admin-form-grid-2">
                <div class="admin-form-group">
                    <label class="admin-form-label" for="faqEyebrow">Eyebrow Label</label>
                    <input type="text"
                           id="faqEyebrow"
                           name="eyebrow"
                           class="admin-form-input"
                           value="<?php echo htmlspecialchars($heading['eyebrow']); ?>"
                           placeholder="e.g. Frequently Asked Questions"
                           maxlength="150"
                           autocomplete="off">
                </div>

                <div class="admin-form-group">
                    <label class="admin-form-label" for="faqTitle">
                        Section Title <span class="req">*</span>
                    </label>
                    <input type="text"
                           id="faqTitle"
                           name="title"
                           class="admin-form-input"
                           value="<?php echo htmlspecialchars($heading['title']); ?>"
                           placeholder="e.g. Your questions answered"
                           required
                           maxlength="150"
                           autocomplete="off">
                </div>
            </div>

            <div class="admin-form-group">
                <label class="admin-form-label" for="faqSubtitle">Subtitle</label>
                <textarea id="faqSubtitle"
                          name="subtitle"
                          class="admin-form-textarea"
                          rows="2"
                          maxlength="500"
                          placeholder="One supporting paragraph under the title."><?php echo htmlspecialchars($heading['subtitle']); ?></textarea>
            </div>

            <div class="admin-form-actions">
                <button type="submit" class="admin-btn admin-btn--primary" id="faqHeadingSubmitBtn">
                    <i class="bi bi-check2" aria-hidden="true"></i>
                    <span class="btn-text">Save Heading</span>
                </button>
            </div>
        </div>
    </div>
</form>

<!-- QUESTIONS TABLE -->
<div class="admin-table-card">
    <div class="admin-table-toolbar">
        <div class="admin-table-toolbar__left">
            <span class="admin-count-badge" id="faqCountValue"><?php echo count($faqs); ?> Questions</span>
        </div>
        <div class="admin-table-toolbar__right">
            <div class="admin-search-box">
                <i class="bi bi-search admin-search-box__icon" aria-hidden="true"></i>
                <input type="search"
                       id="faqSearchInput"
                       class="admin-search-box__input"
                       placeholder="Filter questions..."
                       aria-label="Filter questions">
            </div>
        </div>
    </div>

    <div id="faqTableContainer">
        <?php echo render_faq_table_content($faqs); ?>
    </div>
</div>

<!-- Unified Popup Modal Form for Add & Edit & Delete -->
<div class="admin-modal-overlay" id="faqModalOverlay" role="dialog" aria-modal="true" aria-labelledby="faqModalTitle">
    <div class="admin-modal">

        <div class="admin-modal__header">
            <div class="admin-modal__title-group">
                <h3 class="admin-modal__title" id="faqModalTitle">Add New Question</h3>
                <p class="admin-modal__subtitle" id="faqModalSubtitle">Enter the question and the answer shown when it expands.</p>
            </div>
            <button type="button" class="admin-modal__close" data-close-faq-modal title="Close modal" aria-label="Close modal">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>

        <div class="admin-modal__body">
            <form id="faqForm" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
                <input type="hidden" name="action" id="faqAction" value="add">
                <input type="hidden" name="faq_id" id="faqId" value="">

                <div class="admin-form-group">
                    <label class="admin-form-label" for="faqQuestion">
                        Question <span class="req">*</span>
                    </label>
                    <textarea id="faqQuestion"
                              name="question"
                              class="admin-form-textarea"
                              rows="2"
                              required
                              maxlength="400"
                              placeholder="e.g. What is your return and exchange policy?"></textarea>
                </div>

                <div class="admin-form-group">
                    <label class="admin-form-label" for="faqAnswer">
                        Answer <span class="req">*</span>
                    </label>
                    <textarea id="faqAnswer"
                              name="answer"
                              class="admin-form-textarea"
                              rows="5"
                              required
                              placeholder="The answer shown when this question is expanded."></textarea>
                </div>
            </form>
        </div>

        <div class="admin-modal__footer">
            <div class="admin-modal__footer-left">
                <button type="button"
                        class="admin-btn admin-btn--danger admin-btn--sm admin-is-hidden"
                        id="faqModalDeleteBtn"
                        title="Delete this question">
                    <i class="bi bi-trash3" aria-hidden="true"></i> Delete Question
                </button>
            </div>
            <div class="admin-modal__footer-right">
                <button type="button" class="admin-btn admin-btn--secondary" data-close-faq-modal>
                    Cancel
                </button>
                <button type="submit" form="faqForm" class="admin-btn admin-btn--primary" id="faqModalSubmitBtn">
                    <i class="bi bi-check2" aria-hidden="true"></i>
                    <span class="btn-text">Save Question</span>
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

<script src="assets/js/admin-faq.js?v=<?php echo rk_asset_v('assets/js/admin-faq.js'); ?>"></script>

<?php
require_once __DIR__ . '/includes/footer.php';
