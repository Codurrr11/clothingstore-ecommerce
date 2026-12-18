<?php
/**
 * RK ADMIN — PRODUCT REVIEWS MODERATION & MANAGEMENT
 *
 * Compact, sleek review moderation table matching standard admin UI:
 * - Review and moderate incoming feedback in 'pending' status
 * - Approve authentic verified buyer reviews to reflect on storefront
 * - Reject inappropriate submissions
 * - Filter by status and star rating (1-5)
 * - Search by customer name, email, product title, or review text
 * - Modal inspection with backdrop blur for verified order records and full review text
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

$current_admin = get_current_admin();
$admin_id = $current_admin ? (int)$current_admin['id'] : null;

$flash_msg  = $_SESSION['flash_msg'] ?? '';
$flash_type = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);

// --------------------------------------------------------------------------
// HANDLE POST MODERATION ACTIONS (AJAX & PRG)
// --------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $is_ajax    = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    $csrf_token = $_POST['csrf_token'] ?? '';
    $action     = trim($_POST['action'] ?? '');
    $review_id  = (int)($_POST['review_id'] ?? 0);

    $response = ['success' => false, 'message' => ''];

    if (!verify_csrf_token($csrf_token)) {
        $response['message'] = 'Security validation failed or session expired. Please refresh the page.';
    } elseif ($action === 'approve' && $review_id > 0) {
        $stmt = $pdo->prepare("
            UPDATE `product_reviews` 
            SET `status` = 'approved', `reviewed_by` = :aid, `reviewed_at` = NOW() 
            WHERE `id` = :id
        ");
        if ($stmt->execute([':aid' => $admin_id, ':id' => $review_id])) {
            $response['success'] = true;
            $response['message'] = 'Review #' . $review_id . ' approved successfully. It is now live on the storefront.';
            $response['status']  = 'approved';
            $response['id']      = $review_id;
        } else {
            $response['message'] = 'Database error while approving review.';
        }
    } elseif ($action === 'reject' && $review_id > 0) {
        $stmt = $pdo->prepare("
            UPDATE `product_reviews` 
            SET `status` = 'rejected', `reviewed_by` = :aid, `reviewed_at` = NOW() 
            WHERE `id` = :id
        ");
        if ($stmt->execute([':aid' => $admin_id, ':id' => $review_id])) {
            $response['success'] = true;
            $response['message'] = 'Review #' . $review_id . ' marked as rejected.';
            $response['status']  = 'rejected';
            $response['id']      = $review_id;
        } else {
            $response['message'] = 'Database error while rejecting review.';
        }
    } elseif ($action === 'delete' && $review_id > 0) {
        $stmt = $pdo->prepare("DELETE FROM `product_reviews` WHERE `id` = :id");
        if ($stmt->execute([':id' => $review_id])) {
            $response['success'] = true;
            $response['message'] = 'Review #' . $review_id . ' permanently deleted.';
            $response['status']  = 'deleted';
            $response['id']      = $review_id;
        } else {
            $response['message'] = 'Database error while deleting review.';
        }
    } elseif ($action === 'bulk_approve' && !empty($_POST['selected_ids'])) {
        $ids = array_map('intval', (array)$_POST['selected_ids']);
        $ids = array_filter($ids, fn($v) => $v > 0);
        if (!empty($ids)) {
            $in_placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("UPDATE `product_reviews` SET `status` = 'approved', `reviewed_by` = ?, `reviewed_at` = NOW() WHERE `id` IN ($in_placeholders)");
            $stmt->execute(array_merge([$admin_id], $ids));
            $response['success'] = true;
            $response['message'] = count($ids) . ' reviews approved and published successfully.';
        }
    } elseif ($action === 'bulk_reject' && !empty($_POST['selected_ids'])) {
        $ids = array_map('intval', (array)$_POST['selected_ids']);
        $ids = array_filter($ids, fn($v) => $v > 0);
        if (!empty($ids)) {
            $in_placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("UPDATE `product_reviews` SET `status` = 'rejected', `reviewed_by` = ?, `reviewed_at` = NOW() WHERE `id` IN ($in_placeholders)");
            $stmt->execute(array_merge([$admin_id], $ids));
            $response['success'] = true;
            $response['message'] = count($ids) . ' reviews marked as rejected.';
        }
    } elseif ($action === 'bulk_delete' && !empty($_POST['selected_ids'])) {
        $ids = array_map('intval', (array)$_POST['selected_ids']);
        $ids = array_filter($ids, fn($v) => $v > 0);
        if (!empty($ids)) {
            $in_placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("DELETE FROM `product_reviews` WHERE `id` IN ($in_placeholders)");
            $stmt->execute($ids);
            $response['success'] = true;
            $response['message'] = count($ids) . ' reviews permanently deleted.';
        }
    } else {
        $response['message'] = 'Invalid request parameters.';
    }

    if ($is_ajax) {
        $response['metrics'] = [
            'total'    => (int)$pdo->query("SELECT COUNT(*) FROM `product_reviews`")->fetchColumn(),
            'pending'  => (int)$pdo->query("SELECT COUNT(*) FROM `product_reviews` WHERE `status` = 'pending'")->fetchColumn(),
            'approved' => (int)$pdo->query("SELECT COUNT(*) FROM `product_reviews` WHERE `status` = 'approved'")->fetchColumn(),
            'rejected' => (int)$pdo->query("SELECT COUNT(*) FROM `product_reviews` WHERE `status` = 'rejected'")->fetchColumn(),
        ];
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response);
        exit;
    }

    $_SESSION['flash_msg']  = $response['message'];
    $_SESSION['flash_type'] = $response['success'] ? 'success' : 'error';

    $redirect_url = 'product-reviews';
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    if (!empty($qs)) {
        $redirect_url .= '?' . $qs;
    }
    header('Location: ' . $redirect_url);
    exit;
}

// --------------------------------------------------------------------------
// SEARCH & FILTER PARAMETERS
// --------------------------------------------------------------------------
$search        = trim($_GET['search'] ?? '');
$filter_status = trim($_GET['status'] ?? '');
$filter_rating = (int)($_GET['rating'] ?? 0);

// Base Query with Product & Order joins
$sql = "
    SELECT 
        pr.*,
        p.title AS product_title,
        p.slug AS product_slug,
        p.sku AS product_sku,
        p.price AS product_price,
        p.primary_image AS product_primary_image,
        o.order_number,
        o.status AS order_status,
        o.total_amount AS order_total,
        c.email AS customer_account_email
    FROM `product_reviews` pr
    LEFT JOIN `products` p ON pr.product_id = p.id
    LEFT JOIN `orders` o ON pr.order_id = o.id
    LEFT JOIN `customers` c ON pr.customer_id = c.id
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (
        pr.customer_name LIKE :s1 
        OR pr.customer_email LIKE :s2 
        OR pr.review_text LIKE :s3 
        OR p.title LIKE :s4 
        OR o.order_number LIKE :s5
    )";
    $params[':s1'] = "%$search%";
    $params[':s2'] = "%$search%";
    $params[':s3'] = "%$search%";
    $params[':s4'] = "%$search%";
    $params[':s5'] = "%$search%";
}

if ($filter_status !== '' && in_array($filter_status, ['pending', 'approved', 'rejected'], true)) {
    $sql .= " AND pr.status = :st";
    $params[':st'] = $filter_status;
}

if ($filter_rating >= 1 && $filter_rating <= 5) {
    $sql .= " AND pr.rating = :rt";
    $params[':rt'] = $filter_rating;
}

$sql .= " ORDER BY pr.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Metrics Counts
$total_reviews    = (int)$pdo->query("SELECT COUNT(*) FROM `product_reviews`")->fetchColumn();
$pending_reviews  = (int)$pdo->query("SELECT COUNT(*) FROM `product_reviews` WHERE `status` = 'pending'")->fetchColumn();
$approved_reviews = (int)$pdo->query("SELECT COUNT(*) FROM `product_reviews` WHERE `status` = 'approved'")->fetchColumn();
$rejected_reviews = (int)$pdo->query("SELECT COUNT(*) FROM `product_reviews` WHERE `status` = 'rejected'")->fetchColumn();

$avg_rating_all = (float)$pdo->query("SELECT COALESCE(AVG(rating), 5.0) FROM `product_reviews` WHERE `status` = 'approved'")->fetchColumn();
if ($avg_rating_all <= 0) {
    $avg_rating_all = (float)$pdo->query("SELECT COALESCE(AVG(rating), 5.0) FROM `product_reviews`")->fetchColumn();
}

$admin_page  = 'product-reviews';
$admin_title = 'Product Reviews';
$csrf_token  = get_csrf_token();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
    <div class="admin-content">

        <!-- PAGE HEADER -->
        <div class="admin-page-header">
            <div class="admin-page-header__left">
                <div class="admin-breadcrumb-strip">
                    <a href="./" class="admin-back-link"><i class="bi bi-house"></i> Dashboard</a>
                    <span class="admin-breadcrumb-sep">/</span>
                    <a href="orders" class="admin-back-link">Orders &amp; Management</a>
                    <span class="admin-breadcrumb-sep">/</span>
                    <span class="admin-breadcrumb-current">Product Reviews</span>
                </div>
                <h2 class="admin-page-header__title">Product Reviews Moderation</h2>
                <p class="admin-page-header__subtitle">Review incoming patron ratings, verify completed buyer orders, and approve authentic feedback for the storefront.</p>
            </div>
            <div class="admin-page-header__actions">
                <?php if ($pending_reviews > 0): ?>
                    <span class="admin-order-status-badge admin-order-status-badge--placed" id="headerPendingBadge" style="font-size: 11.5px; padding: 4px 12px; font-weight: 600;">
                        <i class="bi bi-clock-history me-1"></i> <?php echo $pending_reviews; ?> Pending Approval
                    </span>
                <?php else: ?>
                    <span class="admin-order-status-badge admin-order-status-badge--delivered" id="headerPendingBadge" style="font-size: 11.5px; padding: 4px 12px; font-weight: 600;">
                        <i class="bi bi-check-circle-fill me-1"></i> All Caught Up
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- METRICS CARDS -->
        <div class="admin-metrics-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
            <div class="admin-metric-card">
                <span class="admin-metric-card__label">Total Reviews</span>
                <div class="admin-metric-card__value" id="metricTotal"><?php echo number_format($total_reviews); ?></div>
                <span class="admin-metric-card__sub">All patron submissions</span>
            </div>
            <div class="admin-metric-card">
                <span class="admin-metric-card__label">Pending</span>
                <div class="admin-metric-card__value" id="metricPending" style="color: #d97706;"><?php echo number_format($pending_reviews); ?></div>
                <span class="admin-metric-card__sub admin-metric-card__sub--gold">Awaiting moderation</span>
            </div>
            <div class="admin-metric-card">
                <span class="admin-metric-card__label">Approved &amp; Live</span>
                <div class="admin-metric-card__value" id="metricApproved" style="color: #15803d;"><?php echo number_format($approved_reviews); ?></div>
                <span class="admin-metric-card__sub" style="color: #15803d;">Visible on storefront</span>
            </div>
            <div class="admin-metric-card">
                <span class="admin-metric-card__label">Rejected</span>
                <div class="admin-metric-card__value" id="metricRejected" style="color: #b91c1c;"><?php echo number_format($rejected_reviews); ?></div>
                <span class="admin-metric-card__sub" style="color: #b91c1c;">Excluded from site</span>
            </div>
            <div class="admin-metric-card">
                <span class="admin-metric-card__label">Live Avg Rating</span>
                <div class="admin-metric-card__value" style="display: flex; align-items: center; gap: 4px;">
                    <span><?php echo number_format($avg_rating_all, 1); ?></span>
                    <span style="font-size: 16px; color: #f59e0b;">★</span>
                </div>
                <span class="admin-metric-card__sub">Across approved reviews</span>
            </div>
        </div>

        <!-- MAIN TABLE CARD -->
        <div class="admin-table-card">

            <!-- FILTER & SEARCH TOOLBAR -->
            <form method="GET" action="product-reviews" class="admin-table-toolbar" id="reviewsFilterForm">
                <div class="admin-table-toolbar__left">
                    <span class="admin-count-badge"><?php echo count($reviews); ?> Reviews</span>

                    <!-- Quick Status Filter Pills -->
                    <a href="product-reviews" class="admin-btn admin-btn--sm <?php echo ($filter_status === '' && $filter_rating === 0) ? 'admin-btn--primary' : 'admin-btn--secondary'; ?>">
                        All (<?php echo $total_reviews; ?>)
                    </a>
                    <a href="product-reviews?status=pending" class="admin-order-status-badge admin-order-status-badge--placed <?php echo ($filter_status === 'pending') ? 'is-active' : ''; ?>">
                        Pending (<?php echo $pending_reviews; ?>)
                    </a>
                    <a href="product-reviews?status=approved" class="admin-order-status-badge admin-order-status-badge--delivered <?php echo ($filter_status === 'approved') ? 'is-active' : ''; ?>">
                        Approved (<?php echo $approved_reviews; ?>)
                    </a>
                    <a href="product-reviews?status=rejected" class="admin-order-status-badge admin-order-status-badge--cancelled <?php echo ($filter_status === 'rejected') ? 'is-active' : ''; ?>">
                        Rejected (<?php echo $rejected_reviews; ?>)
                    </a>

                    <!-- Rating Filter Dropdown -->
                    <div class="admin-toolbar-filter">
                        <select name="rating" class="admin-toolbar-select" onchange="this.form.submit()" aria-label="Filter by star rating">
                            <option value="0">All Ratings</option>
                            <option value="5" <?php echo ($filter_rating === 5) ? 'selected' : ''; ?>>5 Stars (★★★★★)</option>
                            <option value="4" <?php echo ($filter_rating === 4) ? 'selected' : ''; ?>>4 Stars (★★★★☆)</option>
                            <option value="3" <?php echo ($filter_rating === 3) ? 'selected' : ''; ?>>3 Stars (★★★☆☆)</option>
                            <option value="2" <?php echo ($filter_rating === 2) ? 'selected' : ''; ?>>2 Stars (★★☆☆☆)</option>
                            <option value="1" <?php echo ($filter_rating === 1) ? 'selected' : ''; ?>>1 Star  (★☆☆☆☆)</option>
                        </select>
                    </div>

                    <?php if ($filter_status !== ''): ?>
                        <input type="hidden" name="status" value="<?php echo htmlspecialchars($filter_status); ?>">
                    <?php endif; ?>

                    <?php if ($search !== '' || $filter_status !== '' || $filter_rating > 0): ?>
                        <a href="product-reviews" class="admin-btn admin-btn--secondary admin-btn--sm">Reset Filters</a>
                    <?php endif; ?>
                </div>

                <div class="admin-table-toolbar__right">
                    <div class="admin-search-box">
                        <i class="bi bi-search admin-search-box__icon" aria-hidden="true"></i>
                        <input type="search" 
                               name="search" 
                               class="admin-search-box__input" 
                               placeholder="Search product, reviewer, order..." 
                               value="<?php echo htmlspecialchars($search); ?>"
                               aria-label="Search reviews">
                    </div>
                </div>
            </form>

            <!-- BULK ACTIONS TOOLBAR (Appears when rows are selected) -->
            <form method="POST" action="product-reviews" id="bulkActionsForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                
                <div id="bulkActionsBar" style="display: none; align-items: center; justify-content: space-between; padding: 10px 18px; background: #fffbeb; border-bottom: 1px solid #fef3c7;">
                    <div style="font-size: 12.5px; font-weight: 600; color: #92400e;">
                        <span id="selectedCount">0</span> reviews selected
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <button type="submit" name="action" value="bulk_approve" class="admin-btn admin-btn--primary admin-btn--sm">
                            <i class="bi bi-check2"></i> <span>Approve Selected</span>
                        </button>
                        <button type="submit" name="action" value="bulk_reject" class="admin-btn admin-btn--secondary admin-btn--sm">
                            <i class="bi bi-slash-circle"></i> <span>Reject Selected</span>
                        </button>
                        <button type="submit" name="action" value="bulk_delete" class="admin-btn admin-btn--danger admin-btn--sm" data-confirm-message="Permanently delete all selected reviews?">
                            <i class="bi bi-trash3"></i> <span>Delete Selected</span>
                        </button>
                    </div>
                </div>

                <!-- REVIEWS TABLE (COMPACT SLEEK DESIGN) -->
                <?php if (empty($reviews)): ?>
                    <div class="admin-table-empty">
                        <div class="admin-table-empty__icon">
                            <i class="bi bi-chat-square-quote"></i>
                        </div>
                        <h4 class="admin-table-empty__title">No Product Reviews Found</h4>
                        <p class="admin-table-empty__desc">No customer reviews matched the selected filter or query.</p>
                        <a href="product-reviews" class="admin-btn admin-btn--secondary">Clear Filters</a>
                    </div>
                <?php else: ?>
                    <div class="admin-table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th style="width: 38px; text-align: center;">
                                        <input type="checkbox" id="selectAllReviews" aria-label="Select all reviews" style="cursor: pointer;">
                                    </th>
                                    <th class="admin-col-id" style="width: 50px;">#ID</th>
                                    <th style="min-width: 220px;">Product</th>
                                    <th style="min-width: 200px;">Reviewer &amp; Order</th>
                                    <th style="width: 95px; white-space: nowrap;">Rating</th>
                                    <th style="min-width: 180px; max-width: 240px;">Feedback</th>
                                    <th style="width: 95px; white-space: nowrap;">Status</th>
                                    <th class="admin-col-date" style="width: 105px; white-space: nowrap;">Date</th>
                                    <th class="admin-col-actions admin-text-right" style="width: 145px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reviews as $rev): 
                                    $p_img = !empty($rev['product_primary_image']) ? rk_admin_image_url($rev['product_primary_image']) : 'assets/images/placeholder.jpg';
                                    $rev_status = $rev['status'];
                                    $status_badge_cls = 'admin-order-status-badge--placed';
                                    if ($rev_status === 'approved') {
                                        $status_badge_cls = 'admin-order-status-badge--delivered';
                                    } elseif ($rev_status === 'rejected') {
                                        $status_badge_cls = 'admin-order-status-badge--cancelled';
                                    }
                                    $rating_val = (int)$rev['rating'];
                                ?>
                                <tr id="reviewRow_<?php echo (int)$rev['id']; ?>">
                                    <!-- Checkbox -->
                                    <td style="width: 38px; text-align: center;">
                                        <input type="checkbox" name="selected_ids[]" value="<?php echo (int)$rev['id']; ?>" class="review-checkbox" style="cursor: pointer;">
                                    </td>

                                    <!-- ID -->
                                    <td class="admin-col-id">
                                        <span class="admin-cat-id-badge">#<?php echo (int)$rev['id']; ?></span>
                                    </td>

                                    <!-- Saree / Product (Thumbnail + Title + SKU) -->
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 12px;">
                                            <img src="<?php echo htmlspecialchars($p_img); ?>" 
                                                 alt="<?php echo htmlspecialchars($rev['product_title'] ?? 'Product'); ?>" 
                                                 class="admin-cat-thumb" 
                                                 style="width: 42px; height: 42px; border-radius: 6px; object-fit: cover; flex-shrink: 0;"
                                                 loading="lazy">
                                            <div style="min-width: 0;">
                                                <a href="../product-details?id=<?php echo (int)$rev['product_id']; ?>" 
                                                   target="_blank" 
                                                   class="admin-product-title" 
                                                   style="display: block; font-weight: 600; font-size: 13px; color: #0f172a; text-decoration: none; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 210px;" 
                                                   title="<?php echo htmlspecialchars($rev['product_title'] ?? 'Product'); ?>">
                                                    <?php echo htmlspecialchars($rev['product_title'] ?? 'Product'); ?>
                                                </a>
                                                <span class="admin-product-sku" style="font-size: 11px; color: #94a3b8; display: block; margin-top: 1px;">
                                                    SKU: <?php echo htmlspecialchars($rev['product_sku'] ?: 'RK-SAR'); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Reviewer & Order (Dedicated Customer & Order Cell with No-Wrap) -->
                                    <td style="white-space: nowrap;">
                                        <div class="admin-user-info">
                                            <div style="display: flex; align-items: center; gap: 6px; white-space: nowrap; margin-bottom: 2px;">
                                                <strong class="admin-user-name" style="font-size: 13px; color: #1e293b; white-space: nowrap;">
                                                    <?php echo htmlspecialchars($rev['customer_name']); ?>
                                                </strong>
                                                <?php if (!empty($rev['order_number'])): ?>
                                                    <a href="order-details?id=<?php echo (int)$rev['order_id']; ?>" 
                                                       style="display: inline-flex; align-items: center; gap: 3px; font-size: 10.5px; font-weight: 600; color: #047857; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 1.5px 7px; border-radius: 4px; text-decoration: none; white-space: nowrap; line-height: 1.2;"
                                                       title="Verified Buyer — Order #<?php echo htmlspecialchars($rev['order_number']); ?>">
                                                        <i class="bi bi-shield-check" style="font-size: 11px;"></i> #<?php echo htmlspecialchars($rev['order_number']); ?>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                            <span class="admin-user-email" style="font-size: 11.5px; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 190px;">
                                                <?php echo htmlspecialchars($rev['customer_email']); ?>
                                            </span>
                                        </div>
                                    </td>

                                    <!-- Rating -->
                                    <td style="width: 95px; white-space: nowrap;">
                                        <div style="display: flex; align-items: center; gap: 4px;">
                                            <span style="font-weight: 700; font-size: 13px; color: #1e293b;"><?php echo $rating_val; ?>.0</span>
                                            <span style="color: #f59e0b; font-size: 12px; letter-spacing: -0.5px;">
                                                <?php for ($s = 1; $s <= 5; $s++) echo ($s <= $rating_val) ? '★' : '☆'; ?>
                                            </span>
                                        </div>
                                    </td>

                                    <!-- Feedback Snippet -->
                                    <td style="min-width: 180px; max-width: 240px;">
                                        <p style="font-size: 12px; color: #475569; margin: 0; line-height: 1.4; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($rev['review_text'], ENT_QUOTES); ?>">
                                            &ldquo;<?php echo htmlspecialchars($rev['review_text']); ?>&rdquo;
                                        </p>
                                    </td>

                                    <!-- Status Badge -->
                                    <td style="width: 95px; white-space: nowrap;">
                                        <span class="admin-order-status-badge <?php echo $status_badge_cls; ?>">
                                            <?php echo ucfirst($rev_status); ?>
                                        </span>
                                    </td>

                                    <!-- Date -->
                                    <td class="admin-col-date" style="width: 105px; white-space: nowrap;">
                                        <span class="admin-cat-date" style="display: block; font-weight: 500; color: #334155;"><?php echo date('d M Y', strtotime($rev['created_at'])); ?></span>
                                        <span style="font-size: 10.5px; color: #94a3b8; display: block;"><?php echo date('h:i A', strtotime($rev['created_at'])); ?></span>
                                    </td>

                                    <!-- Actions (Consistent with other admin pages) -->
                                    <td class="admin-col-actions admin-text-right" style="width: 145px; white-space: nowrap;">
                                        <div class="admin-table-actions admin-actions-end">
                                            
                                            <!-- View Details Modal Button -->
                                            <button type="button" 
                                                    class="admin-btn admin-btn--secondary admin-btn--sm js-inspect-review" 
                                                    title="View Full Review &amp; Order"
                                                    data-id="<?php echo (int)$rev['id']; ?>"
                                                    data-product="<?php echo htmlspecialchars($rev['product_title'] ?? 'Product', ENT_QUOTES); ?>"
                                                    data-sku="<?php echo htmlspecialchars($rev['product_sku'] ?? '', ENT_QUOTES); ?>"
                                                    data-image="<?php echo htmlspecialchars($p_img, ENT_QUOTES); ?>"
                                                    data-name="<?php echo htmlspecialchars($rev['customer_name'], ENT_QUOTES); ?>"
                                                    data-email="<?php echo htmlspecialchars($rev['customer_email'], ENT_QUOTES); ?>"
                                                    data-city="<?php echo htmlspecialchars($rev['customer_city'] ?? '', ENT_QUOTES); ?>"
                                                    data-order="<?php echo htmlspecialchars($rev['order_number'] ?? '', ENT_QUOTES); ?>"
                                                    data-order-id="<?php echo (int)($rev['order_id'] ?? 0); ?>"
                                                    data-rating="<?php echo $rating_val; ?>"
                                                    data-date="<?php echo htmlspecialchars(date('d M Y, h:i A', strtotime($rev['created_at'])), ENT_QUOTES); ?>"
                                                    data-status="<?php echo htmlspecialchars($rev['status'], ENT_QUOTES); ?>"
                                                    data-text="<?php echo htmlspecialchars($rev['review_text'], ENT_QUOTES); ?>">
                                                <i class="bi bi-eye" aria-hidden="true"></i> <span>View</span>
                                            </button>

                                            <!-- Quick Approve (For Pending) -->
                                            <?php if ($rev_status === 'pending'): ?>
                                                <button type="button" 
                                                        class="admin-btn admin-btn--primary admin-btn--sm js-quick-action" 
                                                        data-action="approve" 
                                                        data-id="<?php echo (int)$rev['id']; ?>"
                                                        title="Approve Review">
                                                    <i class="bi bi-check2" aria-hidden="true"></i> <span>Approve</span>
                                                </button>
                                            <?php endif; ?>

                                            <!-- Delete Action Button -->
                                            <button type="button" 
                                                    class="admin-btn admin-btn--danger admin-btn--sm js-quick-action" 
                                                    data-action="delete" 
                                                    data-id="<?php echo (int)$rev['id']; ?>"
                                                    title="Delete Review">
                                                <i class="bi bi-trash3" aria-hidden="true"></i>
                                            </button>

                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </form>

        </div>

    </div>
</main>

<!-- Hidden Single Action POST Form -->
<form method="POST" action="product-reviews" id="singleActionForm" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <input type="hidden" name="action" id="singleActionType" value="">
    <input type="hidden" name="review_id" id="singleActionReviewId" value="">
</form>

<!-- ======================================================================
     REVIEW INSPECTION & MODERATION MODAL (STANDARD ADMIN DESIGN)
     ====================================================================== -->
<div class="admin-modal-overlay" id="reviewModalOverlay" role="dialog" aria-modal="true" aria-labelledby="reviewModalTitle">
    <div class="admin-modal" style="max-width: 540px;">

        <div class="admin-modal__header">
            <div class="admin-modal__title-group">
                <h3 class="admin-modal__title" id="reviewModalTitle">Review Details</h3>
                <p class="admin-modal__subtitle" id="modalReviewDate">Submitted on</p>
            </div>
            <button type="button" class="admin-modal__close" data-close-review-modal title="Close modal" aria-label="Close modal">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>

        <div class="admin-modal__body" style="padding: 16px 18px;">

            <!-- Product Card -->
            <div style="display: flex; gap: 12px; align-items: center; padding: 10px 12px; background: #f8fafc; border-radius: 6px; border: 1px solid #e2e8f0; margin-bottom: 14px;">
                <img id="modalProductImage" src="" alt="" class="admin-cat-thumb" style="width: 40px; height: 40px; border-radius: 6px;">
                <div style="min-width: 0; flex: 1;">
                    <h4 id="modalProductTitle" style="margin: 0 0 2px; font-size: 13.5px; font-weight: 600; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"></h4>
                    <span id="modalProductSku" class="admin-product-sku" style="font-size: 11px; color: #64748b;"></span>
                </div>
            </div>

            <!-- Customer & Order details -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                <div style="padding: 10px 12px; background: #ffffff; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <div style="font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 3px;">Patron</div>
                    <div id="modalReviewerName" style="font-weight: 600; font-size: 13px; color: #1e293b;"></div>
                    <div id="modalReviewerEmail" style="font-size: 11.5px; color: #64748b; word-break: break-all;"></div>
                </div>

                <div style="padding: 10px 12px; background: #ffffff; border-radius: 6px; border: 1px solid #e2e8f0;">
                    <div style="font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 3px;">Verified Order</div>
                    <div id="modalOrderBox">
                        <span id="modalOrderNumber" style="font-weight: 600; font-size: 13px; color: #047857;"></span>
                    </div>
                    <div style="font-size: 11px; color: #059669; margin-top: 2px;">
                        <i class="bi bi-shield-check"></i> Authentic Purchase Confirmed
                    </div>
                </div>
            </div>

            <!-- Star Rating & Status -->
            <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 10px; border-bottom: 1px solid #f1f5f9; margin-bottom: 12px;">
                <div style="display: flex; align-items: center; gap: 6px;">
                    <span style="font-size: 12.5px; font-weight: 600; color: #334155;">Customer Rating:</span>
                    <span id="modalStarIcons" style="color: #f59e0b; font-size: 15px; letter-spacing: -1px;"></span>
                    <span id="modalRatingScore" style="font-weight: 700; color: #1e293b; font-size: 13px;"></span>
                </div>
                <div>
                    <span id="modalStatusBadge" class="admin-order-status-badge"></span>
                </div>
            </div>

            <!-- Full Review Content -->
            <div>
                <label style="display: block; font-size: 11px; font-weight: 700; color: #64748b; margin-bottom: 5px; text-transform: uppercase;">Patron Review</label>
                <div id="modalReviewText" style="padding: 14px; background: #faf5ea; border-radius: 6px; font-size: 13px; line-height: 1.55; color: #1e293b; border-left: 3px solid #540b14; white-space: pre-wrap;"></div>
            </div>

        </div>

        <div class="admin-modal__footer">
            <div class="admin-modal__footer-left">
                <button type="button" class="admin-btn admin-btn--danger admin-btn--sm" id="modalDeleteBtn">
                    <i class="bi bi-trash3"></i> <span>Delete</span>
                </button>
            </div>
            <div class="admin-modal__footer-right">
                <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm" id="modalRejectBtn">
                    <i class="bi bi-slash-circle"></i> <span>Reject</span>
                </button>
                <button type="button" class="admin-btn admin-btn--primary admin-btn--sm" id="modalApproveBtn">
                    <i class="bi bi-check2"></i> <span>Approve &amp; Publish</span>
                </button>
                <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm" data-close-review-modal>
                    Close
                </button>
            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var singleForm = document.getElementById('singleActionForm');
    var singleActionType = document.getElementById('singleActionType');
    var singleActionReviewId = document.getElementById('singleActionReviewId');
    var modalOverlay = document.getElementById('reviewModalOverlay');
    var activeModalId = 0;

    function openModal(btn) {
        activeModalId = btn.getAttribute('data-id');

        document.getElementById('reviewModalTitle').textContent = 'Review #' + activeModalId;
        document.getElementById('modalReviewDate').textContent = 'Submitted on ' + btn.getAttribute('data-date');
        document.getElementById('modalProductTitle').textContent = btn.getAttribute('data-product');
        document.getElementById('modalProductSku').textContent = 'SKU: ' + btn.getAttribute('data-sku');
        document.getElementById('modalProductImage').src = btn.getAttribute('data-image');
        document.getElementById('modalReviewerName').textContent = btn.getAttribute('data-name');
        document.getElementById('modalReviewerEmail').textContent = btn.getAttribute('data-email');
        
        var orderNum = btn.getAttribute('data-order');
        var orderId = btn.getAttribute('data-order-id');
        var orderBox = document.getElementById('modalOrderBox');
        if (orderNum && parseInt(orderId, 10) > 0) {
            orderBox.innerHTML = '<a href="order-details?id=' + orderId + '" target="_blank" style="font-weight:600; font-size:12px; color:#047857; text-decoration:none;"><i class="bi bi-box-arrow-up-right me-1"></i> Order #' + orderNum + '</a>';
        } else {
            orderBox.innerHTML = '<span style="font-weight:600; font-size:12px; color:#047857;"><i class="bi bi-shield-check me-1"></i> Verified Purchase</span>';
        }

        var rating = parseInt(btn.getAttribute('data-rating'), 10) || 5;
        document.getElementById('modalRatingScore').textContent = '(' + rating + '/5)';
        var starsHtml = '';
        for (var i = 1; i <= 5; i++) {
            starsHtml += (i <= rating) ? '★' : '☆';
        }
        document.getElementById('modalStarIcons').innerHTML = starsHtml;

        var status = btn.getAttribute('data-status');
        var statusBadge = document.getElementById('modalStatusBadge');
        statusBadge.className = 'admin-order-status-badge';
        if (status === 'approved') {
            statusBadge.classList.add('admin-order-status-badge--delivered');
            statusBadge.textContent = 'Approved';
        } else if (status === 'rejected') {
            statusBadge.classList.add('admin-order-status-badge--cancelled');
            statusBadge.textContent = 'Rejected';
        } else {
            statusBadge.classList.add('admin-order-status-badge--placed');
            statusBadge.textContent = 'Pending';
        }

        document.getElementById('modalReviewText').textContent = btn.getAttribute('data-text');

        if (modalOverlay) {
            modalOverlay.classList.add('is-active');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeModal() {
        if (modalOverlay) {
            modalOverlay.classList.remove('is-active');
        }
        document.body.style.overflow = '';
    }

    // Inspect buttons click
    document.querySelectorAll('.js-inspect-review').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openModal(btn);
        });
    });

    // Close modal triggers
    document.querySelectorAll('[data-close-review-modal]').forEach(function (btn) {
        btn.addEventListener('click', closeModal);
    });

    if (modalOverlay) {
        modalOverlay.addEventListener('click', function (e) {
            if (e.target === modalOverlay) closeModal();
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modalOverlay && modalOverlay.classList.contains('is-active')) {
            closeModal();
        }
    });

    function showToast(message, type) {
        if (typeof window.showAdminToast === 'function') {
            window.showAdminToast(message, type);
            return;
        }
        type = type || 'success';
        var container = document.getElementById('adminToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'adminToastContainer';
            container.className = 'admin-toast-container';
            document.body.appendChild(container);
        }
        var toast = document.createElement('div');
        toast.className = 'admin-toast admin-toast--' + type;
        var iconClass = 'bi-exclamation-circle-fill admin-toast__icon--error';
        if (type === 'success') {
            iconClass = 'bi-check-circle-fill admin-toast__icon--success';
        } else if (type === 'warning') {
            iconClass = 'bi-exclamation-triangle-fill admin-toast__icon--warning';
        }
        toast.innerHTML = '<i class="bi ' + iconClass + '" aria-hidden="true"></i><span>' + message + '</span>';
        container.appendChild(toast);
        setTimeout(function () {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-10px)';
            setTimeout(function () {
                if (toast.parentNode) { toast.parentNode.removeChild(toast); }
            }, 200);
        }, 3500);
    }

    function executeReviewAction(action, id, sourceBtn) {
        if (!id || id <= 0) return;

        var origHtml = sourceBtn ? sourceBtn.innerHTML : '';
        if (sourceBtn) {
            sourceBtn.disabled = true;
            sourceBtn.classList.add('is-loading');
        }

        var formData = new FormData();
        formData.append('csrf_token', '<?php echo htmlspecialchars($csrf_token); ?>');
        formData.append('action', action);
        formData.append('review_id', id);

        fetch('product-reviews', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (resp) {
            if (resp.success) {
                closeModal();
                var toastType = (action === 'delete') ? 'warning' : 'success';
                showToast(resp.message, toastType);

                // Update table row in real-time
                var row = document.getElementById('reviewRow_' + id);
                if (row) {
                    if (action === 'delete') {
                        row.style.transition = 'all 0.3s ease';
                        row.style.opacity = '0';
                        row.style.transform = 'scale(0.95)';
                        setTimeout(function () {
                            if (row.parentNode) row.parentNode.removeChild(row);
                        }, 300);
                    } else if (action === 'approve') {
                        var statusBadge = row.querySelector('.admin-order-status-badge');
                        if (statusBadge) {
                            statusBadge.className = 'admin-order-status-badge admin-order-status-badge--delivered';
                            statusBadge.textContent = 'Approved';
                        }
                        var quickApproveBtn = row.querySelector('.js-quick-action[data-action="approve"]');
                        if (quickApproveBtn) {
                            quickApproveBtn.remove();
                        }
                        var inspectBtn = row.querySelector('.js-inspect-review');
                        if (inspectBtn) {
                            inspectBtn.setAttribute('data-status', 'approved');
                        }
                    } else if (action === 'reject') {
                        var statusBadge = row.querySelector('.admin-order-status-badge');
                        if (statusBadge) {
                            statusBadge.className = 'admin-order-status-badge admin-order-status-badge--cancelled';
                            statusBadge.textContent = 'Rejected';
                        }
                        var inspectBtn = row.querySelector('.js-inspect-review');
                        if (inspectBtn) {
                            inspectBtn.setAttribute('data-status', 'rejected');
                        }
                    }
                }

                // Update metric counters live
                if (resp.metrics) {
                    var mPending = document.getElementById('metricPending');
                    var mApproved = document.getElementById('metricApproved');
                    var mRejected = document.getElementById('metricRejected');
                    var mTotal = document.getElementById('metricTotal');
                    var headerPending = document.getElementById('headerPendingBadge');

                    if (mPending) mPending.textContent = resp.metrics.pending;
                    if (mApproved) mApproved.textContent = resp.metrics.approved;
                    if (mRejected) mRejected.textContent = resp.metrics.rejected;
                    if (mTotal) mTotal.textContent = resp.metrics.total;
                    if (headerPending) {
                        if (resp.metrics.pending > 0) {
                            headerPending.innerHTML = '<i class="bi bi-clock-history me-1"></i> ' + resp.metrics.pending + ' Pending Approval';
                            headerPending.className = 'admin-order-status-badge admin-order-status-badge--placed';
                        } else {
                            headerPending.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> All Caught Up';
                            headerPending.className = 'admin-order-status-badge admin-order-status-badge--delivered';
                        }
                    }
                }
            } else {
                showToast(resp.message || 'Action failed.', 'error');
            }
        })
        .catch(function () {
            showToast('Network error while processing review.', 'error');
        })
        .finally(function () {
            if (sourceBtn) {
                sourceBtn.disabled = false;
                sourceBtn.classList.remove('is-loading');
                sourceBtn.innerHTML = origHtml;
            }
        });
    }

    // Quick row actions
    document.querySelectorAll('.js-quick-action').forEach(function (btn) {
        btn.addEventListener('click', async function (e) {
            e.stopPropagation();
            var action = btn.getAttribute('data-action');
            var id = btn.getAttribute('data-id');

            if (action === 'delete') {
                if (!(await window.rkConfirm('Permanently delete review #' + id + '? This action cannot be undone.'))) {
                    return;
                }
            }
            executeReviewAction(action, id, btn);
        });
    });

    // Modal action buttons
    var modalApprove = document.getElementById('modalApproveBtn');
    var modalReject = document.getElementById('modalRejectBtn');
    var modalDelete = document.getElementById('modalDeleteBtn');

    if (modalApprove) {
        modalApprove.addEventListener('click', function () {
            if (activeModalId > 0) {
                executeReviewAction('approve', activeModalId, modalApprove);
            }
        });
    }

    if (modalReject) {
        modalReject.addEventListener('click', function () {
            if (activeModalId > 0) {
                executeReviewAction('reject', activeModalId, modalReject);
            }
        });
    }

    if (modalDelete) {
        modalDelete.addEventListener('click', async function () {
            if (activeModalId > 0 && (await window.rkConfirm('Permanently delete review #' + activeModalId + '? This action cannot be undone.'))) {
                executeReviewAction('delete', activeModalId, modalDelete);
            }
        });
    }

    // Checkbox bulk actions
    var selectAll = document.getElementById('selectAllReviews');
    var checkboxes = document.querySelectorAll('.review-checkbox');
    var bulkBar = document.getElementById('bulkActionsBar');
    var countEl = document.getElementById('selectedCount');

    function updateBulkBar() {
        var checked = document.querySelectorAll('.review-checkbox:checked');
        if (countEl) countEl.textContent = checked.length;
        if (bulkBar) {
            bulkBar.style.display = checked.length > 0 ? 'flex' : 'none';
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            checkboxes.forEach(function (cb) {
                cb.checked = selectAll.checked;
            });
            updateBulkBar();
        });
    }

    checkboxes.forEach(function (cb) {
        cb.addEventListener('change', function () {
            updateBulkBar();
            if (selectAll && !cb.checked) {
                selectAll.checked = false;
            }
        });
    });
});
</script>

<!-- Non-AJAX Flash Message Data Element (Picked up automatically by admin.js showAdminToast) -->
<?php if (!empty($_SESSION['flash_msg'])): ?>
    <div id="adminFlashMessage" 
         data-message="<?php echo htmlspecialchars($_SESSION['flash_msg']); ?>" 
         data-type="<?php echo htmlspecialchars($_SESSION['flash_type'] ?? 'success'); ?>" 
         hidden></div>
    <?php unset($_SESSION['flash_msg'], $_SESSION['flash_type']); ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
