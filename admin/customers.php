<?php
/**
 * RK ADMIN — CUSTOMER MANAGEMENT
 * 
 * View and manage registered customers, their contact details,
 * quick statuses, and direct links to dedicated customer profile pages.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

$flash_msg = $_SESSION['flash_msg'] ?? '';
$flash_type = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);

// Handle POST Actions
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $flash_msg  = 'Security token expired. Please reload and try again.';
        $flash_type = 'error';
    } else {
        $action      = $_POST['action'] ?? '';
        $customer_id = (int)($_POST['customer_id'] ?? 0);

        if ($action === 'delete' && $customer_id > 0) {
            $stmt = $pdo->prepare("DELETE FROM `customers` WHERE `id` = :id");
            $stmt->execute([':id' => $customer_id]);
            $flash_msg  = 'Customer and all associated records were deleted successfully.';
            $flash_type = 'success';
        }
    }
}

// Search & Filter parameters
$search        = trim($_GET['search'] ?? '');
$filter_status = trim($_GET['status'] ?? '');

// Base Query
$sql = "
    SELECT 
        c.*,
        (SELECT COUNT(*) FROM `customer_addresses` ca WHERE ca.customer_id = c.id) AS address_count
    FROM `customers` c
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (c.full_name LIKE :s1 OR c.email LIKE :s2 OR c.phone LIKE :s3)";
    $params[':s1'] = "%$search%";
    $params[':s2'] = "%$search%";
    $params[':s3'] = "%$search%";
}

if ($filter_status !== '' && in_array($filter_status, ['active', 'inactive', 'blocked'], true)) {
    $sql .= " AND c.status = :status";
    $params[':status'] = $filter_status;
}

$sql .= " ORDER BY c.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Metrics
$total_customers  = (int)$pdo->query("SELECT COUNT(*) FROM `customers`")->fetchColumn();
$active_customers = (int)$pdo->query("SELECT COUNT(*) FROM `customers` WHERE `status` = 'active'")->fetchColumn();
$total_addresses  = (int)$pdo->query("SELECT COUNT(*) FROM `customer_addresses`")->fetchColumn();
$total_orders     = (int)$pdo->query("SELECT COUNT(*) FROM `orders`")->fetchColumn();

$admin_page  = 'customers';
$admin_title = 'Customers & Member Accounts';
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
                    <span class="admin-breadcrumb-current">Customers</span>
                </div>
                <h2 class="admin-page-header__title">Customer Accounts</h2>
                <p class="admin-page-header__subtitle">Manage registered customers, view member profiles, and delivery records.</p>
            </div>
        </div>

        <!-- FLASH NOTIFICATIONS -->
        <?php if (!empty($flash_msg)): ?>
            <div class="admin-form-alert admin-form-alert--<?php echo ($flash_type === 'error') ? 'error' : 'success'; ?>" role="alert">
                <div class="admin-form-alert__icon">
                    <i class="bi bi-<?php echo ($flash_type === 'error') ? 'exclamation-circle-fill' : 'check-circle-fill'; ?>"></i>
                </div>
                <div class="admin-form-alert__content">
                    <h4 class="admin-form-alert__title"><?php echo htmlspecialchars($flash_msg); ?></h4>
                </div>
            </div>
        <?php endif; ?>

        <!-- METRICS CARDS -->
        <div class="admin-metrics-grid">
            <div class="admin-metric-card">
                <span class="admin-metric-card__label">Total Customers</span>
                <div class="admin-metric-card__value"><?php echo number_format($total_customers); ?></div>
                <span class="admin-metric-card__sub admin-metric-card__sub--green">All registered shoppers</span>
            </div>
            <div class="admin-metric-card">
                <span class="admin-metric-card__label">Active Members</span>
                <div class="admin-metric-card__value"><?php echo number_format($active_customers); ?></div>
                <span class="admin-metric-card__sub">Permitted to order</span>
            </div>
            <div class="admin-metric-card">
                <span class="admin-metric-card__label">Saved Addresses</span>
                <div class="admin-metric-card__value"><?php echo number_format($total_addresses); ?></div>
                <span class="admin-metric-card__sub">Active delivery locations</span>
            </div>
            <div class="admin-metric-card">
                <span class="admin-metric-card__label">Total Orders</span>
                <div class="admin-metric-card__value"><?php echo number_format($total_orders); ?></div>
                <span class="admin-metric-card__sub admin-metric-card__sub--gold">Customer purchases</span>
            </div>
        </div>

        <!-- MAIN DATA TABLE CARD -->
        <div class="admin-table-card">

            <!-- FILTER & SEARCH TOOLBAR -->
            <form method="GET" action="customers" class="admin-table-toolbar">
                <div class="admin-table-toolbar__left">
                    <span class="admin-count-badge"><?php echo count($customers); ?> Customers</span>

                    <div class="admin-toolbar-filter">
                        <select name="status" class="admin-toolbar-select" onchange="this.form.submit()" aria-label="Filter by status">
                            <option value="">All Statuses</option>
                            <option value="active" <?php echo ($filter_status === 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($filter_status === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            <option value="blocked" <?php echo ($filter_status === 'blocked') ? 'selected' : ''; ?>>Blocked</option>
                        </select>
                    </div>

                    <?php if ($search !== '' || $filter_status !== ''): ?>
                        <a href="customers" class="admin-btn admin-btn--secondary admin-btn--sm">Reset</a>
                    <?php endif; ?>
                </div>

                <div class="admin-table-toolbar__right">
                    <div class="admin-search-box">
                        <i class="bi bi-search admin-search-box__icon" aria-hidden="true"></i>
                        <input type="search" 
                               name="search" 
                               class="admin-search-box__input" 
                               placeholder="Search name, email, phone..." 
                               value="<?php echo htmlspecialchars($search); ?>"
                               aria-label="Search customers">
                    </div>
                </div>
            </form>

            <!-- TABLE CONTENT -->
            <?php if (empty($customers)): ?>
                <div class="admin-table-empty">
                    <div class="admin-table-empty__icon">
                        <i class="bi bi-people"></i>
                    </div>
                    <h4 class="admin-table-empty__title">No Customers Found</h4>
                    <p class="admin-table-empty__desc">No customer accounts matched your search criteria.</p>
                    <a href="customers" class="admin-btn admin-btn--secondary">Clear Filters</a>
                </div>
            <?php else: ?>
                <div class="admin-table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th class="admin-col-id">#ID</th>
                                <th>Customer</th>
                                <th>Phone</th>
                                <th>Registered</th>
                                <th>Status</th>
                                <th class="admin-col-actions admin-text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($customers as $c): 
                                $initials = strtoupper(substr($c['full_name'], 0, 1));
                            ?>
                            <tr>
                                <!-- ID -->
                                <td class="admin-col-id">
                                    <span class="admin-cat-id-badge">#<?php echo (int)$c['id']; ?></span>
                                </td>

                                <!-- Customer Details -->
                                <td>
                                    <div class="admin-user-cell">
                                        <?php if (!empty($c['avatar'])): ?>
                                            <img src="<?php echo htmlspecialchars(rk_admin_image_url($c['avatar'])); ?>" alt="" class="admin-user-avatar">
                                        <?php else: ?>
                                            <div class="admin-user-initials">
                                                <?php echo htmlspecialchars($initials); ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="admin-user-info">
                                            <a href="customer-profile?id=<?php echo (int)$c['id']; ?>" class="admin-user-name" title="Open customer profile">
                                                <?php echo htmlspecialchars($c['full_name']); ?>
                                            </a>
                                            <span class="admin-user-email"><?php echo htmlspecialchars($c['email']); ?></span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Phone & Location -->
                                <td>
                                    <div><?php echo htmlspecialchars($c['phone']); ?></div>
                                    <?php 
                                        $loc_parts = array_filter([$c['city'], $c['state']]);
                                        if (!empty($loc_parts)):
                                    ?>
                                        <div class="admin-user-email"><?php echo htmlspecialchars(implode(', ', $loc_parts)); ?></div>
                                    <?php endif; ?>
                                </td>

                                <!-- Registered Date -->
                                <td>
                                    <?php echo date('d M Y', strtotime($c['created_at'])); ?>
                                </td>

                                <!-- Status -->
                                <td>
                                    <?php if ($c['status'] === 'active'): ?>
                                        <span class="admin-pill admin-pill--done"><i class="bi bi-check2"></i> Active</span>
                                    <?php elseif ($c['status'] === 'blocked'): ?>
                                        <span class="admin-pill admin-pill--urgent"><i class="bi bi-slash-circle"></i> Blocked</span>
                                    <?php else: ?>
                                        <span class="admin-pill admin-pill--todo"><i class="bi bi-clock"></i> Inactive</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Actions -->
                                <td class="admin-col-actions admin-text-right">
                                    <div class="admin-table-actions admin-actions-end">
                                        <a href="customer-profile?id=<?php echo (int)$c['id']; ?>" 
                                           class="admin-btn admin-btn--secondary admin-btn--sm" 
                                           title="View &amp; Manage Customer Profile">
                                            <i class="bi bi-person-lines-fill" aria-hidden="true"></i>
                                            <span>View Profile</span>
                                        </a>

                                        <form method="POST" action="customers" style="display: inline;" data-confirm-message="Permanently delete customer <?php echo htmlspecialchars($c['full_name'], ENT_QUOTES); ?> and all associated records?">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="customer_id" value="<?php echo (int)$c['id']; ?>">
                                            <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm" title="Delete customer">
                                                <i class="bi bi-trash3" aria-hidden="true"></i>
                                                <span>Delete</span>
                                            </button>
                                        </form>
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
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
