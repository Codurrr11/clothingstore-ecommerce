<?php
/**
 * RK ADMIN — HOME PAGE / TESTIMONIALS
 *
 * Drives the storefront's "Words of Appreciation" slider on index.php. The
 * section heading is a single row, so it sits in a plain form at the top of
 * the page; the reviews are a list, so they sit in a table below it with the
 * usual add / edit / delete modal.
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

const TESTI_HEAD_ID    = 1;
const TESTI_UPLOAD_DIR = __DIR__ . '/../uploads/testimonials/';
const TESTI_UPLOAD_REL = 'uploads/testimonials/';

// --------------------------------------------------------------------------
// HELPER: VALIDATE AND STORE AN UPLOADED AVATAR
// Returns the stored relative path, or false with $error filled in.
// --------------------------------------------------------------------------
function testi_store_upload(array $file, &$error) {
    return rk_store_upload($file, [
        'dir'  => TESTI_UPLOAD_DIR,
        'rel'  => TESTI_UPLOAD_REL,
        'name' => 'review_' . bin2hex(random_bytes(8)) . '_' . time(),
    ], $error);
}

// --------------------------------------------------------------------------
// HELPER: REMOVE AN AVATAR FILE, BUT ONLY IF WE UPLOADED IT
// Reviews seeded from the theme point at bundled artwork that other pages
// still use, so those paths are left alone.
// --------------------------------------------------------------------------
function testi_delete_file($rel_path) {
    if (empty($rel_path) || strpos($rel_path, TESTI_UPLOAD_REL) !== 0) {
        return;
    }
    $full = dirname(__DIR__) . '/' . ltrim($rel_path, '/');
    if (file_exists($full) && is_file($full)) {
        @unlink($full);
    }
}

// --------------------------------------------------------------------------
// HELPER: RENDER REVIEWS TABLE HTML
// --------------------------------------------------------------------------
function render_testimonials_table_content($reviews) {
    ob_start();
    if (empty($reviews)): ?>
        <div class="admin-table-empty">
            <div class="admin-table-empty__icon">
                <i class="bi bi-chat-quote" aria-hidden="true"></i>
            </div>
            <h4 class="admin-table-empty__title">No Reviews Yet</h4>
            <p class="admin-table-empty__desc">Add your first customer review to fill the homepage testimonials slider.</p>
            <button type="button" class="admin-btn admin-btn--primary" id="emptyAddReviewBtn">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                <span>Add First Review</span>
            </button>
        </div>
    <?php else: ?>
        <div class="admin-table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th class="admin-col-id">#ID</th>
                        <th class="admin-col-thumb">Photo</th>
                        <th class="admin-col-details">Reviewer &amp; Quote</th>
                        <th class="admin-col-rating">Rating</th>
                        <th class="admin-col-date">Date</th>
                        <th class="admin-col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody id="testimonialTableBody">
                    <?php foreach ($reviews as $rev): ?>
                        <?php
                            $img_src = htmlspecialchars(rk_admin_image_url($rev['avatar']));
                            $rating  = max(1, min(5, (int)$rev['rating']));
                            $r_date  = !empty($rev['review_date']) ? date('d M Y', strtotime($rev['review_date'])) : '—';
                        ?>
                        <tr id="reviewRow_<?php echo (int)$rev['id']; ?>">
                            <td class="admin-col-id">
                                <span class="admin-cat-id-badge">#<?php echo (int)$rev['id']; ?></span>
                            </td>
                            <td class="admin-col-thumb">
                                <img src="<?php echo $img_src; ?>"
                                     alt="<?php echo htmlspecialchars($rev['name']); ?>"
                                     class="admin-cat-thumb admin-review-avatar"
                                     loading="lazy">
                            </td>
                            <td class="admin-col-details">
                                <span class="admin-cat-name"><?php echo htmlspecialchars($rev['name']); ?></span>
                                <?php if (!empty($rev['location'])): ?>
                                    <span class="admin-review-location"><?php echo htmlspecialchars($rev['location']); ?></span>
                                <?php endif; ?>
                                <p class="admin-review-quote"><?php echo htmlspecialchars($rev['quote']); ?></p>
                            </td>
                            <td class="admin-col-rating">
                                <span class="admin-review-stars" title="<?php echo $rating; ?> out of 5">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="bi <?php echo $i <= $rating ? 'bi-star-fill' : 'bi-star'; ?>" aria-hidden="true"></i>
                                    <?php endfor; ?>
                                </span>
                            </td>
                            <td class="admin-col-date"><?php echo htmlspecialchars($r_date); ?></td>
                            <td class="admin-col-actions admin-text-right">
                                <div class="admin-table-actions admin-actions-end">
                                    <button type="button"
                                            class="admin-btn admin-btn--secondary admin-btn--sm js-edit-review"
                                            data-id="<?php echo (int)$rev['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($rev['name'], ENT_QUOTES); ?>"
                                            data-location="<?php echo htmlspecialchars($rev['location'], ENT_QUOTES); ?>"
                                            data-quote="<?php echo htmlspecialchars($rev['quote'], ENT_QUOTES); ?>"
                                            data-rating="<?php echo $rating; ?>"
                                            data-date="<?php echo htmlspecialchars($rev['review_date'] ?? ''); ?>"
                                            data-image="<?php echo $img_src; ?>"
                                            title="Edit Review">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i> <span>Edit</span>
                                    </button>
                                    <button type="button"
                                            class="admin-btn admin-btn--danger admin-btn--sm js-delete-review"
                                            data-id="<?php echo (int)$rev['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($rev['name'], ENT_QUOTES); ?>"
                                            title="Delete Review">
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
    $reviews = $pdo->query("SELECT * FROM `home_testimonials` ORDER BY `sort_order` ASC, `id` ASC")->fetchAll();
    echo json_encode([
        'success' => true,
        'html'    => render_testimonials_table_content($reviews),
        'count'   => count($reviews)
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
        $title    = trim($_POST['title'] ?? '');
        $subtitle = trim($_POST['subtitle'] ?? '');

        if ($title === '') {
            $response['message'] = 'Please provide a section title.';
        } elseif (mb_strlen($title) > 150) {
            $response['message'] = 'Section title must not exceed 150 characters.';
        } elseif (mb_strlen($subtitle) > 400) {
            $response['message'] = 'Subtitle must not exceed 400 characters.';
        } else {
            // The row is seeded on install; the upsert keeps the form working
            // even if it was cleared out of the database by hand.
            $save = $pdo->prepare("
                INSERT INTO `home_testimonials_section` (`id`, `title`, `subtitle`)
                VALUES (:id, :title, :subtitle)
                ON DUPLICATE KEY UPDATE
                    `title` = VALUES(`title`),
                    `subtitle` = VALUES(`subtitle`)
            ");
            if ($save->execute([':id' => TESTI_HEAD_ID, ':title' => $title, ':subtitle' => $subtitle])) {
                $response['success'] = true;
                $response['message'] = 'Section heading updated successfully!';
            } else {
                $response['message'] = 'Database error while saving the section heading.';
            }
        }
    } elseif ($action === 'add' || $action === 'edit') {
        $id       = (int)($_POST['review_id'] ?? 0);
        $name     = trim($_POST['name'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $quote    = trim($_POST['quote'] ?? '');
        $rating   = (int)($_POST['rating'] ?? 5);
        $r_date   = trim($_POST['review_date'] ?? '');

        $rating = max(1, min(5, $rating));
        if ($r_date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $r_date)) {
            $r_date = '';
        }

        $existing = null;
        if ($action === 'edit') {
            $chk = $pdo->prepare("SELECT * FROM `home_testimonials` WHERE `id` = :id LIMIT 1");
            $chk->execute([':id' => $id]);
            $existing = $chk->fetch();
        }

        if ($name === '') {
            $response['message'] = 'Please provide the reviewer name.';
        } elseif (mb_strlen($name) > 150) {
            $response['message'] = 'Reviewer name must not exceed 150 characters.';
        } elseif (mb_strlen($location) > 150) {
            $response['message'] = 'Location must not exceed 150 characters.';
        } elseif ($quote === '') {
            $response['message'] = 'Please provide the review text.';
        } elseif ($action === 'edit' && !$existing) {
            $response['message'] = 'Review not found.';
        } elseif ($action === 'add' && (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK)) {
            $response['message'] = 'A reviewer photo is required.';
        } else {
            $avatar_path   = $existing ? $existing['avatar'] : null;
            $old_avatar    = $avatar_path;
            $has_new_image = (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK);
            $image_valid   = true;

            if ($has_new_image) {
                $upload_error = '';
                $stored       = testi_store_upload($_FILES['image'], $upload_error);

                if ($stored === false) {
                    $response['message'] = $upload_error;
                    $image_valid = false;
                } else {
                    $avatar_path = $stored;
                }
            }

            if ($image_valid) {
                if ($action === 'add') {
                    $next_order = (int)$pdo->query("SELECT COALESCE(MAX(`sort_order`), 0) + 1 FROM `home_testimonials`")->fetchColumn();
                    $stmt = $pdo->prepare("
                        INSERT INTO `home_testimonials`
                            (`name`, `location`, `avatar`, `quote`, `rating`, `review_date`, `sort_order`)
                        VALUES (:name, :loc, :avatar, :quote, :rating, :rdate, :sort)
                    ");
                    $ok = $stmt->execute([
                        ':name'   => $name,
                        ':loc'    => $location,
                        ':avatar' => $avatar_path,
                        ':quote'  => $quote,
                        ':rating' => $rating,
                        ':rdate'  => $r_date !== '' ? $r_date : null,
                        ':sort'   => $next_order
                    ]);
                    $done_msg = 'Review by "' . $name . '" added successfully!';
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE `home_testimonials`
                        SET `name` = :name, `location` = :loc, `avatar` = :avatar,
                            `quote` = :quote, `rating` = :rating, `review_date` = :rdate
                        WHERE `id` = :id
                    ");
                    $ok = $stmt->execute([
                        ':name'   => $name,
                        ':loc'    => $location,
                        ':avatar' => $avatar_path,
                        ':quote'  => $quote,
                        ':rating' => $rating,
                        ':rdate'  => $r_date !== '' ? $r_date : null,
                        ':id'     => $id
                    ]);
                    $done_msg = 'Review by "' . $name . '" updated successfully!';
                }

                if ($ok) {
                    // Only drop the previous upload once the new path is committed.
                    if ($has_new_image && $old_avatar !== $avatar_path) {
                        testi_delete_file($old_avatar);
                    }
                    $response['success'] = true;
                    $response['message'] = $done_msg;
                } else {
                    if ($has_new_image && $avatar_path !== $old_avatar) {
                        testi_delete_file($avatar_path);
                    }
                    $response['message'] = 'Database error while saving the review.';
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['review_id'] ?? 0);

        if ($id <= 0) {
            $response['message'] = 'Invalid review ID.';
        } else {
            $chk = $pdo->prepare("SELECT * FROM `home_testimonials` WHERE `id` = :id LIMIT 1");
            $chk->execute([':id' => $id]);
            $existing = $chk->fetch();

            if (!$existing) {
                $response['message'] = 'Review not found or already deleted.';
            } else {
                $del = $pdo->prepare("DELETE FROM `home_testimonials` WHERE `id` = :id");
                if ($del->execute([':id' => $id])) {
                    testi_delete_file($existing['avatar']);
                    $response['success'] = true;
                    $response['message'] = 'Review by "' . $existing['name'] . '" deleted successfully.';
                } else {
                    $response['message'] = 'Database error while deleting the review.';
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
    header('Location: testimonials');
    exit;
}

// --------------------------------------------------------------------------
// LOAD CURRENT CONTENT FOR THE PAGE
// --------------------------------------------------------------------------
$head_stmt = $pdo->prepare("SELECT * FROM `home_testimonials_section` WHERE `id` = :id LIMIT 1");
$head_stmt->execute([':id' => TESTI_HEAD_ID]);
$heading = $head_stmt->fetch() ?: ['title' => '', 'subtitle' => ''];

$reviews = $pdo->query("SELECT * FROM `home_testimonials` ORDER BY `sort_order` ASC, `id` ASC")->fetchAll();

$admin_title    = 'Testimonials';
$admin_subtitle = 'Edit the section heading and manage the customer reviews slider.';
$admin_page     = 'testimonials';

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="assets/css/admin-testimonials.css?v=<?php echo rk_asset_v('assets/css/admin-testimonials.css'); ?>">

<!-- Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">Home Testimonials</h2>
        <p class="admin-page-header__subtitle">Set the section heading, then add, edit or remove the reviews shown in the homepage slider.</p>
    </div>
    <div class="admin-page-header__actions">
        <button type="button" class="admin-btn admin-btn--primary" id="openAddReviewBtn">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Add Review</span>
        </button>
    </div>
</div>

<!-- SECTION HEADING FORM -->
<form id="testimonialHeadingForm" method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
    <input type="hidden" name="action" value="save_heading">

    <div class="admin-form-card">
        <div class="admin-form-card__header">
            <div class="admin-form-card__title-group">
                <h3 class="admin-form-card__title">Section Heading</h3>
                <p class="admin-form-card__subtitle">Shown above the review slider on the homepage.</p>
            </div>
        </div>

        <div class="admin-form-card__body">
            <div class="admin-form-grid-2">
                <div class="admin-form-group">
                    <label class="admin-form-label" for="testiTitle">
                        Section Title <span class="req">*</span>
                    </label>
                    <input type="text"
                           id="testiTitle"
                           name="title"
                           class="admin-form-input"
                           value="<?php echo htmlspecialchars($heading['title']); ?>"
                           placeholder="e.g. Words of Appreciation"
                           required
                           maxlength="150"
                           autocomplete="off">
                </div>

                <div class="admin-form-group">
                    <label class="admin-form-label" for="testiSubtitle">Subtitle</label>
                    <input type="text"
                           id="testiSubtitle"
                           name="subtitle"
                           class="admin-form-input"
                           value="<?php echo htmlspecialchars($heading['subtitle']); ?>"
                           placeholder="One supporting line under the title"
                           maxlength="400"
                           autocomplete="off">
                </div>
            </div>

            <div class="admin-form-actions">
                <button type="submit" class="admin-btn admin-btn--primary" id="testiHeadingSubmitBtn">
                    <i class="bi bi-check2" aria-hidden="true"></i>
                    <span class="btn-text">Save Heading</span>
                </button>
            </div>
        </div>
    </div>
</form>

<!-- REVIEWS TABLE -->
<div class="admin-table-card">
    <div class="admin-table-toolbar">
        <div class="admin-table-toolbar__left">
            <span class="admin-count-badge" id="reviewCountValue"><?php echo count($reviews); ?> Reviews</span>
        </div>
        <div class="admin-table-toolbar__right">
            <div class="admin-search-box">
                <i class="bi bi-search admin-search-box__icon" aria-hidden="true"></i>
                <input type="search"
                       id="reviewSearchInput"
                       class="admin-search-box__input"
                       placeholder="Filter reviews..."
                       aria-label="Filter reviews">
            </div>
        </div>
    </div>

    <div id="testimonialTableContainer">
        <?php echo render_testimonials_table_content($reviews); ?>
    </div>
</div>

<!-- Unified Popup Modal Form for Add & Edit & Delete -->
<div class="admin-modal-overlay" id="reviewModalOverlay" role="dialog" aria-modal="true" aria-labelledby="reviewModalTitle">
    <div class="admin-modal">

        <div class="admin-modal__header">
            <div class="admin-modal__title-group">
                <h3 class="admin-modal__title" id="reviewModalTitle">Add New Review</h3>
                <p class="admin-modal__subtitle" id="reviewModalSubtitle">Enter the reviewer details and their words.</p>
            </div>
            <button type="button" class="admin-modal__close" data-close-review-modal title="Close modal" aria-label="Close modal">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>

        <div class="admin-modal__body">
            <form id="reviewForm" enctype="multipart/form-data" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
                <input type="hidden" name="action" id="reviewAction" value="add">
                <input type="hidden" name="review_id" id="reviewId" value="">

                <div class="admin-form-grid-2">
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="reviewName">
                            Reviewer Name <span class="req">*</span>
                        </label>
                        <input type="text"
                               id="reviewName"
                               name="name"
                               class="admin-form-input"
                               placeholder="e.g. Priya Sharma"
                               required
                               maxlength="150"
                               autocomplete="off">
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-form-label" for="reviewLocation">City</label>
                        <input type="text"
                               id="reviewLocation"
                               name="location"
                               class="admin-form-input"
                               placeholder="e.g. Mumbai"
                               maxlength="150"
                               autocomplete="off">
                    </div>
                </div>

                <div class="admin-form-grid-2">
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="reviewRating">Rating</label>
                        <select id="reviewRating" name="rating" class="admin-form-select">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <option value="<?php echo $i; ?>"<?php echo $i === 5 ? ' selected' : ''; ?>>
                                    <?php echo $i; ?> Star<?php echo $i > 1 ? 's' : ''; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-form-label" for="reviewDate">Review Date</label>
                        <input type="date"
                               id="reviewDate"
                               name="review_date"
                               class="admin-form-input">
                    </div>
                </div>

                <div class="admin-form-group">
                    <label class="admin-form-label" for="reviewQuote">
                        Review <span class="req">*</span>
                    </label>
                    <textarea id="reviewQuote"
                              name="quote"
                              class="admin-form-textarea"
                              rows="4"
                              required
                              placeholder="What the customer said about their purchase."></textarea>
                </div>

                <div class="admin-form-group">
                    <label class="admin-form-label" for="reviewImage">
                        Reviewer Photo <span class="req" id="reviewImageReq">*</span>
                    </label>

                    <div class="admin-file-dropzone" id="reviewDropzone">
                        <input type="file"
                               id="reviewImage"
                               name="image"
                               accept="image/jpeg,image/png,image/webp,image/gif"
                               aria-label="Upload reviewer photo">

                        <!-- Idle View -->
                        <div class="admin-file-dropzone__idle">
                            <i class="bi bi-cloud-arrow-up admin-file-dropzone__icon" aria-hidden="true"></i>
                            <span class="admin-file-dropzone__text">Click or drag photo to upload</span>
                            <span class="admin-file-dropzone__sub">JPG, PNG, WEBP, GIF up to 5MB</span>
                        </div>

                        <!-- Preview View -->
                        <div class="admin-file-dropzone__preview">
                            <img id="reviewDropzoneThumb" src="" alt="Photo preview" class="admin-file-dropzone__thumb">
                            <div class="admin-file-dropzone__info">
                                <span class="admin-file-dropzone__filename" id="reviewDropzoneFilename">Selected Photo</span>
                                <span class="admin-file-dropzone__status" id="reviewDropzoneStatus">Click or drop new file to replace</span>
                            </div>
                        </div>
                    </div>
                    <p class="admin-form-hint">Square crop recommended — the card shows it inside an arch frame.</p>
                </div>
            </form>
        </div>

        <div class="admin-modal__footer">
            <div class="admin-modal__footer-left">
                <button type="button"
                        class="admin-btn admin-btn--danger admin-btn--sm admin-is-hidden"
                        id="reviewModalDeleteBtn"
                        title="Delete this review">
                    <i class="bi bi-trash3" aria-hidden="true"></i> Delete Review
                </button>
            </div>
            <div class="admin-modal__footer-right">
                <button type="button" class="admin-btn admin-btn--secondary" data-close-review-modal>
                    Cancel
                </button>
                <button type="submit" form="reviewForm" class="admin-btn admin-btn--primary" id="reviewModalSubmitBtn">
                    <i class="bi bi-check2" aria-hidden="true"></i>
                    <span class="btn-text">Save Review</span>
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

<script src="assets/js/admin-testimonials.js?v=<?php echo rk_asset_v('assets/js/admin-testimonials.js'); ?>"></script>

<?php
require_once __DIR__ . '/includes/footer.php';
