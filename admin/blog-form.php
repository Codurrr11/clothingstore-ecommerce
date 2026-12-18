<?php
/**
 * RK ADMIN — DEDICATED JOURNAL ARTICLE ADD & EDIT FORM
 *
 * Manage editorial content, author attribution, pull quotes, category grouping,
 * and high-resolution cover photography for blog.php and blog-details.php.
 * Uses PRG pattern to prevent form resubmission.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

// --------------------------------------------------------------------------
// 1. DETERMINE MODE: ADD VS EDIT
// --------------------------------------------------------------------------
$blog_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$is_edit = ($blog_id > 0);
$article = null;

if ($is_edit) {
    $stmt = $pdo->prepare("SELECT * FROM `blogs` WHERE `id` = :id LIMIT 1");
    $stmt->execute([':id' => $blog_id]);
    $article = $stmt->fetch();

    if (!$article) {
        $_SESSION['flash_msg']  = 'The requested article does not exist or has been removed.';
        $_SESSION['flash_type'] = 'error';
        header('Location: blogs');
        exit;
    }
}

// --------------------------------------------------------------------------
// 2. PROCESS FORM SUBMISSION (POST)
// --------------------------------------------------------------------------
$form_errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $form_errors[] = 'Security validation failed or session expired. Please try again.';
    } else {
        // Collect and sanitize inputs
        $title        = trim($_POST['title'] ?? '');
        $raw_slug     = trim($_POST['slug'] ?? '');
        $category     = trim($_POST['category'] ?? 'AUTHENTICITY GUIDE');
        $cat_slug     = trim($_POST['cat_slug'] ?? 'authenticity');
        $date_iso     = trim($_POST['date_iso'] ?? date('Y-m-d'));
        $date_display = trim($_POST['date'] ?? '');
        $read_time    = trim($_POST['read_time'] ?? '6 MIN READ');
        $tags         = trim($_POST['tags'] ?? '');
        $content_p1   = trim($_POST['content_p1'] ?? '');
        $excerpt      = $content_p1; // Opening context serves as the card summary
        $quote        = trim($_POST['quote'] ?? '');
        $content_p2   = trim($_POST['content_p2'] ?? '');
        $content_p3   = trim($_POST['content_p3'] ?? '');
        $author       = trim($_POST['author'] ?? 'RADHIKA SHARMA');
        $author_role  = trim($_POST['author_role'] ?? 'Senior Handloom Archivist');
        $author_bio   = trim($_POST['author_bio'] ?? '');
        $is_published = isset($_POST['is_published']) ? (int)$_POST['is_published'] : 1;

        // Auto-generate slug if empty
        if ($raw_slug === '') {
            $raw_slug = $title;
        }
        $slug = function_exists('rk_slugify')
            ? rk_slugify($raw_slug)
            : strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $raw_slug), '-'));

        // Auto-generate display date if empty (e.g. 2026-09-08 -> SEPTEMBER 08, 2026)
        if ($date_display === '' && !empty($date_iso)) {
            $ts = strtotime($date_iso);
            if ($ts !== false) {
                $date_display = strtoupper(date('F d, Y', $ts));
            }
        }

        // Auto-generate cat_slug if empty
        if ($cat_slug === '') {
            $cat_slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $category), '-'));
        }

        // Validation
        if ($title === '') {
            $form_errors[] = 'Article headline / title is required.';
        } elseif (mb_strlen($title) < 3 || mb_strlen($title) > 255) {
            $form_errors[] = 'Title must be between 3 and 255 characters.';
        }

        if ($slug === '') {
            $form_errors[] = 'A valid URL slug is required.';
        } else {
            // Check unique slug (excluding current article in edit mode)
            $slug_chk = $pdo->prepare("SELECT `id` FROM `blogs` WHERE `slug` = :slug " . ($is_edit ? "AND `id` != :id" : "") . " LIMIT 1");
            $params = [':slug' => $slug];
            if ($is_edit) {
                $params[':id'] = $blog_id;
            }
            $slug_chk->execute($params);
            if ($slug_chk->fetch()) {
                $form_errors[] = 'The URL slug "' . htmlspecialchars($slug) . '" is already in use by another article. Please use a unique title or slug.';
            }
        }

        if ($content_p1 === '') {
            $form_errors[] = 'Opening context (Paragraph 1) is required.';
        }

        // Handle Image Upload
        $final_image_path = $is_edit ? ($article['image'] ?? '') : 'assets/images/banners/about-hero.jpg';
        $has_new_image    = false;

        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['image'];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $form_errors[] = 'File upload failed with error code: ' . $file['error'];
            } else {
                $stored = rk_store_upload($file, [
                    'dir'      => dirname(__DIR__) . '/uploads/blog/',
                    'rel'      => 'uploads/blog/',
                    'name'     => 'blog-' . time() . '-' . substr(bin2hex(random_bytes(4)), 0, 8),
                    'mimes'    => array_merge(RK_IMAGE_MIMES, ['image/pjpeg']),
                    'max_mb'   => 8,
                    'msg_size' => 'Image file size exceeds the 8MB limit.',
                    'msg_ext'  => 'Invalid image format. Allowed formats: JPG, PNG, WEBP, GIF.',
                    'msg_mime' => 'Invalid image format. Allowed formats: JPG, PNG, WEBP, GIF.',
                    'msg_save' => 'Could not move uploaded image file to server destination.',
                ], $upload_error);

                if ($stored === false) {
                    $form_errors[] = $upload_error;
                } else {
                    $final_image_path = $stored;
                    $has_new_image = true;
                }
            }
        }

        // Save to Database
        if (empty($form_errors)) {
            if ($is_edit) {
                // Update article
                $update_stmt = $pdo->prepare("
                    UPDATE `blogs` SET
                        `title`        = :title,
                        `slug`         = :slug,
                        `category`     = :category,
                        `cat_slug`     = :cat_slug,
                        `date`         = :date,
                        `date_iso`     = :date_iso,
                        `author`       = :author,
                        `author_role`  = :author_role,
                        `author_bio`   = :author_bio,
                        `image`        = :image,
                        `read_time`    = :read_time,
                        `tags`         = :tags,
                        `excerpt`      = :excerpt,
                        `quote`        = :quote,
                        `content_p1`   = :content_p1,
                        `content_p2`   = :content_p2,
                        `content_p3`   = :content_p3,
                        `is_published` = :is_published
                    WHERE `id` = :id
                ");

                $saved = $update_stmt->execute([
                    ':title'        => $title,
                    ':slug'         => $slug,
                    ':category'     => $category,
                    ':cat_slug'     => $cat_slug,
                    ':date'         => $date_display,
                    ':date_iso'     => $date_iso,
                    ':author'       => $author,
                    ':author_role'  => $author_role,
                    ':author_bio'   => $author_bio,
                    ':image'        => $final_image_path,
                    ':read_time'    => $read_time,
                    ':tags'         => $tags,
                    ':excerpt'      => $excerpt,
                    ':quote'        => $quote,
                    ':content_p1'   => $content_p1,
                    ':content_p2'   => $content_p2,
                    ':content_p3'   => $content_p3,
                    ':is_published' => $is_published,
                    ':id'           => $blog_id
                ]);

                if ($saved) {
                    // Unlink previous upload if replaced
                    if ($has_new_image && !empty($article['image']) && strpos($article['image'], 'uploads/blog/') !== false && $article['image'] !== $final_image_path) {
                        $old_file = dirname(__DIR__) . '/' . ltrim($article['image'], '/');
                        if (file_exists($old_file) && is_file($old_file)) {
                            @unlink($old_file);
                        }
                    }

                    $_SESSION['flash_msg']  = 'Article "' . $title . '" was updated successfully!';
                    $_SESSION['flash_type'] = 'success';
                    header('Location: blogs');
                    exit;
                } else {
                    $form_errors[] = 'Database error while updating the article.';
                }
            } else {
                // Add new article
                $insert_stmt = $pdo->prepare("
                    INSERT INTO `blogs` (
                        `title`, `slug`, `category`, `cat_slug`, `date`, `date_iso`,
                        `author`, `author_role`, `author_bio`, `image`, `read_time`,
                        `tags`, `excerpt`, `quote`, `content_p1`, `content_p2`, `content_p3`,
                        `is_published`
                    ) VALUES (
                        :title, :slug, :category, :cat_slug, :date, :date_iso,
                        :author, :author_role, :author_bio, :image, :read_time,
                        :tags, :excerpt, :quote, :content_p1, :content_p2, :content_p3,
                        :is_published
                    )
                ");

                $saved = $insert_stmt->execute([
                    ':title'        => $title,
                    ':slug'         => $slug,
                    ':category'     => $category,
                    ':cat_slug'     => $cat_slug,
                    ':date'         => $date_display,
                    ':date_iso'     => $date_iso,
                    ':author'       => $author,
                    ':author_role'  => $author_role,
                    ':author_bio'   => $author_bio,
                    ':image'        => $final_image_path,
                    ':read_time'    => $read_time,
                    ':tags'         => $tags,
                    ':excerpt'      => $excerpt,
                    ':quote'        => $quote,
                    ':content_p1'   => $content_p1,
                    ':content_p2'   => $content_p2,
                    ':content_p3'   => $content_p3,
                    ':is_published' => $is_published
                ]);

                if ($saved) {
                    $_SESSION['flash_msg']  = 'New article "' . $title . '" was published successfully!';
                    $_SESSION['flash_type'] = 'success';
                    header('Location: blogs');
                    exit;
                } else {
                    $form_errors[] = 'Database error while creating the article.';
                }
            }
        }
    }
}

// --------------------------------------------------------------------------
// 3. PREPARE VIEW VALUES
// --------------------------------------------------------------------------
$val_title        = $_POST['title']        ?? ($article['title']        ?? '');
$val_slug         = $_POST['slug']         ?? ($article['slug']         ?? '');
$val_category     = $_POST['category']     ?? ($article['category']     ?? 'AUTHENTICITY GUIDE');
$val_cat_slug     = $_POST['cat_slug']     ?? ($article['cat_slug']     ?? 'authenticity');
$val_date_iso     = $_POST['date_iso']     ?? ($article['date_iso']     ?? date('Y-m-d'));
$val_date         = $_POST['date']         ?? ($article['date']         ?? strtoupper(date('F d, Y')));
$val_read_time    = $_POST['read_time']    ?? ($article['read_time']    ?? '6 MIN READ');
$val_tags         = $_POST['tags']         ?? ($article['tags']         ?? 'Silk Mark, Zari, Heritage');
$val_quote        = $_POST['quote']        ?? ($article['quote']        ?? '');
$val_content_p1   = $_POST['content_p1']   ?? ($article['content_p1']   ?? '');
$val_content_p2   = $_POST['content_p2']   ?? ($article['content_p2']   ?? '');
$val_content_p3   = $_POST['content_p3']   ?? ($article['content_p3']   ?? '');
$val_author       = $_POST['author']       ?? ($article['author']       ?? 'RADHIKA SHARMA');
$val_author_role  = $_POST['author_role']  ?? ($article['author_role']  ?? 'Senior Handloom Archivist');
$val_author_bio   = $_POST['author_bio']   ?? ($article['author_bio']   ?? 'Radhika Sharma is a senior saree archivist and heritage curator at Clothing Store. She specializes in handloom Banarasi silk authentication, silver zari inspection, and royal bridal trousseau styling.');
$val_is_pub       = isset($_POST['is_published']) ? (int)$_POST['is_published'] : (isset($article['is_published']) ? (int)$article['is_published'] : 1);

$current_cover    = $article['image'] ?? 'assets/images/banners/about-hero.jpg';
$cover_preview_url= rk_admin_image_url($current_cover);
$cover_filename   = basename($current_cover);

$admin_title      = $is_edit ? 'Edit Article' : 'New Article';
$admin_subtitle   = $is_edit ? 'Update article copy, pull quotes, and photography.' : 'Publish a new editorial story or craft guide.';
$admin_page       = 'blog-form';
$admin_back_url   = 'blogs';
$admin_extra_css  = ['assets/css/admin-blogs.css'];

$admin_breadcrumbs = [
    ['label' => 'Journal Articles', 'url' => 'blogs'],
    ['label' => ($is_edit ? 'Edit Article' : 'New Article'), 'url' => null]
];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">
            <?php echo $is_edit ? 'Edit Article: ' . htmlspecialchars($val_title) : 'Add New Article'; ?>
        </h2>
        <p class="admin-page-header__subtitle">
            <?php echo $is_edit ? 'Update editorial copy, pull quote, curator profile, and featured image.' : 'Publish a new story, care guide, or heritage craft inspection.'; ?>
        </p>
    </div>
    <div class="admin-page-header__actions">
        <a href="blogs" class="admin-btn admin-btn--secondary">
            Cancel
        </a>
        <button type="submit" form="blogForm" class="admin-btn admin-btn--primary" id="saveBlogBtn">
            <i class="bi bi-check2" aria-hidden="true"></i>
            <span class="btn-text"><?php echo $is_edit ? 'Update Article' : 'Publish Article'; ?></span>
        </button>
    </div>
</div>

<!-- Validation Errors Banner -->
<?php if (!empty($form_errors)): ?>
    <div class="admin-form-alert admin-form-alert--error" role="alert">
        <div class="admin-form-alert__icon">
            <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
        </div>
        <div class="admin-form-alert__content">
            <h4 class="admin-form-alert__title">Please correct the following errors:</h4>
            <ul class="admin-form-alert__list">
                <?php foreach ($form_errors as $err): ?>
                    <li><?php echo htmlspecialchars($err); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<!-- Main Form Container -->
<form action="blog-form<?php echo $is_edit ? '?id=' . $blog_id : ''; ?>"
      method="POST"
      enctype="multipart/form-data"
      id="blogForm"
      class="admin-product-form"
      novalidate>

    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
    <?php if ($is_edit): ?>
        <input type="hidden" name="blog_id" value="<?php echo (int)$blog_id; ?>">
    <?php endif; ?>

    <div class="admin-product-layout">

        <!-- ==============================================================
             LEFT / MAIN COLUMN (Headline, Editorial Story & Curator Bio)
             ============================================================== -->
        <div class="admin-product-layout__main">

            <!-- CARD 1: ARTICLE HEADLINE & PERMALINK -->
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Article Headline &amp; Permalink</h3>
                        <p class="admin-form-card__subtitle">Define the article headline and public URL routing slug.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">

                    <!-- Title -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="blogTitleInput">
                            Article Headline / Title <span class="req">*</span>
                        </label>
                        <input type="text"
                               id="blogTitleInput"
                               name="title"
                               class="admin-form-input"
                               value="<?php echo htmlspecialchars($val_title); ?>"
                               placeholder="e.g. The Sacred Art of Kadwa Weaving in Pure Gold Zari"
                               required
                               maxlength="255"
                               autocomplete="off">
                    </div>

                    <!-- URL Slug -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="blogSlugInput">
                            URL Slug <span class="req">*</span>
                            <small class="admin-form-optional">(Auto-generated from title, used for public link)</small>
                        </label>
                        <div class="admin-input-group">
                            <span class="admin-input-group__prefix">journal-</span>
                            <input type="text"
                                   id="blogSlugInput"
                                   name="slug"
                                   class="admin-form-input"
                                   value="<?php echo htmlspecialchars($val_slug); ?>"
                                   placeholder="the-sacred-art-of-kadwa-weaving"
                                   required
                                   maxlength="255">
                        </div>
                    </div>

                </div>
            </div>

            <!-- CARD 2: EDITORIAL STORY & BODY -->
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Editorial Story &amp; Paragraphs</h3>
                        <p class="admin-form-card__subtitle">Full editorial body content structured exactly as displayed on the details page.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">

                    <!-- Paragraph 1 -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="blogContentP1">
                            Paragraph 1: Opening Context &amp; Card Summary <span class="req">*</span>
                        </label>
                        <textarea id="blogContentP1"
                                  name="content_p1"
                                  class="admin-form-textarea"
                                  rows="4"
                                  placeholder="Introduce the handloom tradition, historical context, or core inspection topic (this appears on the card overview)..."
                                  required><?php echo htmlspecialchars($val_content_p1); ?></textarea>
                    </div>

                    <!-- Paragraph 2 -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="blogContentP2">
                            Paragraph 2: Craftsmanship Deep Dive
                        </label>
                        <textarea id="blogContentP2"
                                  name="content_p2"
                                  class="admin-form-textarea"
                                  rows="4"
                                  placeholder="Detail the pit loom techniques, silver zari twisting, burn tests, or weaver narratives..."><?php echo htmlspecialchars($val_content_p2); ?></textarea>
                    </div>

                    <!-- Center Pull Quote -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="blogQuote">
                            Center Pull Quote
                            <small class="admin-form-optional">(Featured in stylized serif blockquote in article center)</small>
                        </label>
                        <div class="admin-form-quote-wrap">
                            <textarea id="blogQuote"
                                      name="quote"
                                      class="admin-form-textarea admin-form-textarea--quote"
                                      rows="2"
                                      placeholder='e.g. "Handloom silk weaving is not merely a textile craft; it is the sacred breath of generations preserved in gold zari."'><?php echo htmlspecialchars($val_quote); ?></textarea>
                        </div>
                    </div>

                    <!-- Paragraph 3 -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="blogContentP3">
                            Paragraph 3: Care, Styling &amp; Advice
                        </label>
                        <textarea id="blogContentP3"
                                  name="content_p3"
                                  class="admin-form-textarea"
                                  rows="4"
                                  placeholder="Conclude with Silk Mark verification tips, drape recommendations, or muslin storage advice..."><?php echo htmlspecialchars($val_content_p3); ?></textarea>
                    </div>

                </div>
            </div>

            <!-- CARD 3: CURATOR & AUTHOR PROFILE -->
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Curator &amp; Author Attribution</h3>
                        <p class="admin-form-card__subtitle">Author identity rendered in the left curator sidebar and article footer box.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">

                    <div class="admin-form-grid-2">
                        <!-- Author Name -->
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="blogAuthorInput">
                                Author / Curator Name <span class="req">*</span>
                            </label>
                            <input type="text"
                                   id="blogAuthorInput"
                                   name="author"
                                   class="admin-form-input"
                                   value="<?php echo htmlspecialchars($val_author); ?>"
                                   placeholder="e.g. RADHIKA SHARMA"
                                   list="authorPresets"
                                   required>
                            <datalist id="authorPresets">
                                <option value="RADHIKA SHARMA">
                                <option value="MEERA IYER">
                                <option value="ANANYA RAO">
                            </datalist>
                        </div>

                        <!-- Author Role -->
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="blogAuthorRoleInput">
                                Author Role / Title
                            </label>
                            <input type="text"
                                   id="blogAuthorRoleInput"
                                   name="author_role"
                                   class="admin-form-input"
                                   value="<?php echo htmlspecialchars($val_author_role); ?>"
                                   placeholder="e.g. Senior Handloom Archivist">
                        </div>
                    </div>

                    <!-- Author Bio -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="blogAuthorBioInput">
                            Author Biography
                            <small class="admin-form-optional">(Displayed in article author card and curator widget)</small>
                        </label>
                        <textarea id="blogAuthorBioInput"
                                  name="author_bio"
                                  class="admin-form-textarea"
                                  rows="3"
                                  placeholder="Curator background, specialization in Varanasi weaves, and bridal styling expertise..."><?php echo htmlspecialchars($val_author_bio); ?></textarea>
                    </div>

                </div>
            </div>

        </div>

        <!-- ==============================================================
             RIGHT / SIDE COLUMN (Publishing Settings, Categories & Cover)
             ============================================================== -->
        <div class="admin-product-layout__side">

            <!-- CARD 1: PUBLISHING SETTINGS -->
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Publishing Settings</h3>
                        <p class="admin-form-card__subtitle">Status, categorization, and scheduling.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">

                    <!-- Status Toggle -->
                    <div class="admin-form-group">
                        <label class="admin-form-label">Article Status</label>
                        <div class="admin-status-toggle-group">
                            <label class="admin-status-radio-card<?php echo $val_is_pub === 1 ? ' is-selected' : ''; ?>">
                                <input type="radio" name="is_published" value="1" <?php echo $val_is_pub === 1 ? 'checked' : ''; ?>>
                                <div class="admin-status-radio-content">
                                    <div class="admin-status-radio-title">
                                        <span class="admin-status-dot admin-status-dot--published"></span>
                                        Published
                                    </div>
                                    <div class="admin-status-radio-desc">Live on frontend</div>
                                </div>
                            </label>

                            <label class="admin-status-radio-card<?php echo $val_is_pub === 0 ? ' is-selected' : ''; ?>">
                                <input type="radio" name="is_published" value="0" <?php echo $val_is_pub === 0 ? 'checked' : ''; ?>>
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

                    <!-- Category -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="blogCategorySelect">
                            Category <span class="req">*</span>
                        </label>
                        <select id="blogCategorySelect" name="category" class="admin-form-select" required>
                            <?php
                            $cat_options = [
                                'AUTHENTICITY GUIDE' => 'authenticity',
                                'HERITAGE WEAVING'   => 'heritage',
                                'FASHION TRENDS'     => 'trends',
                                'DRAPE & STYLING'    => 'styling',
                                'SILK CARE'          => 'care',
                                'BRIDAL EDIT'        => 'bridal',
                                'ARTISAN STORIES'    => 'artisans'
                            ];
                            ?>
                            <?php foreach ($cat_options as $cat_label => $c_slug): ?>
                                <option value="<?php echo htmlspecialchars($cat_label); ?>" <?php echo (strtoupper($val_category) === $cat_label) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat_label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" id="blogCatSlugInput" name="cat_slug" value="<?php echo htmlspecialchars($val_cat_slug); ?>">
                    </div>

                    <!-- Publish Date ISO -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="blogDateIsoInput">
                            Publication Date <span class="req">*</span>
                        </label>
                        <input type="date"
                               id="blogDateIsoInput"
                               name="date_iso"
                               class="admin-form-input"
                               value="<?php echo htmlspecialchars($val_date_iso); ?>"
                               required>
                    </div>

                    <!-- Formatted Display Date -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="blogDisplayDateInput">
                            Display Date
                            <small class="admin-form-optional">(Auto-formatted uppercase date)</small>
                        </label>
                        <input type="text"
                               id="blogDisplayDateInput"
                               name="date"
                               class="admin-form-input"
                               value="<?php echo htmlspecialchars($val_date); ?>"
                               placeholder="e.g. SEPTEMBER 08, 2026">
                    </div>

                    <!-- Read Time -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="blogReadTimeInput">
                            Read Time
                        </label>
                        <input type="text"
                               id="blogReadTimeInput"
                               name="read_time"
                               class="admin-form-input"
                               value="<?php echo htmlspecialchars($val_read_time); ?>"
                               placeholder="e.g. 7 MIN READ">
                    </div>

                    <!-- Tags -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="blogTagsInput">
                            Tags
                            <small class="admin-form-optional">(Comma-separated keywords)</small>
                        </label>
                        <input type="text"
                               id="blogTagsInput"
                               name="tags"
                               class="admin-form-input"
                               value="<?php echo htmlspecialchars($val_tags); ?>"
                               placeholder="Silk Mark, Zari, Banarasi, Heritage">

                        <!-- Quick suggestion chips -->
                        <div class="admin-quick-tags">
                            <?php
                            $quick_suggestions = ['Silk Mark', 'Zari', 'Banarasi', 'Kadwa', 'Kanjivaram', 'Heritage', 'Buying Guide', 'Tissue Silk', 'Drape', 'Styling', 'Silk Care'];
                            $active_tags_arr = array_map('trim', explode(',', $val_tags));
                            foreach ($quick_suggestions as $qs):
                                $is_active_tag = in_array($qs, $active_tags_arr, true);
                            ?>
                                <span class="admin-quick-tag-chip<?php echo $is_active_tag ? ' is-active' : ''; ?>" data-tag="<?php echo htmlspecialchars($qs); ?>">
                                    + <?php echo htmlspecialchars($qs); ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                </div>
            </div>

            <!-- CARD 2: FEATURED COVER IMAGE -->
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Featured Cover Image</h3>
                        <p class="admin-form-card__subtitle">High-resolution banner displayed at the top of the article.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">

                    <div class="admin-form-group">
                        <div class="admin-file-dropzone<?php echo !empty($current_cover) ? ' has-preview' : ''; ?>" id="blogCoverDropzone">
                            <input type="file"
                                   id="blogCoverInput"
                                   name="image"
                                   accept="image/jpeg,image/png,image/webp,image/gif"
                                   aria-label="Upload featured cover image">

                            <div class="admin-file-dropzone__idle">
                                <i class="bi bi-cloud-arrow-up admin-file-dropzone__icon"></i>
                                <span class="admin-file-dropzone__text">Click or drag cover photo to upload</span>
                                <span class="admin-file-dropzone__sub">Recommended 1200×800px (JPG, PNG, WEBP max 8MB)</span>
                            </div>

                            <div class="admin-file-dropzone__preview">
                                <img src="<?php echo htmlspecialchars($cover_preview_url); ?>"
                                     alt="Cover Preview"
                                     class="admin-file-dropzone__thumb"
                                     id="blogCoverPreviewImg"
                                     onerror="this.src='../assets/images/logo/clothingstore-logo.webp';">
                                <div class="admin-file-dropzone__info">
                                    <div class="admin-file-dropzone__filename" id="blogCoverFilename">
                                        <?php echo htmlspecialchars($cover_filename); ?>
                                    </div>
                                    <div class="admin-file-dropzone__status">Click or drag a new photo to replace</div>
                                </div>
                            </div>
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

<script src="assets/js/admin-blogs.js?v=<?php echo rk_asset_v('assets/js/admin-blogs.js'); ?>"></script>

<?php
require_once __DIR__ . '/includes/footer.php';
