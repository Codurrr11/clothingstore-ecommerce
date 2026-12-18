<?php
/**
 * RK ADMIN — ORDER MANAGEMENT
 * 
 * View, filter, inspect, and update customer order fulfillment statuses:
 * - Placed (New incoming order)
 * - Pending (Awaiting confirmation or payment verification)
 * - Cancelled (Customer cancelled or out of stock)
 * - Confirmed / Shipped / Delivered
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();
require_once __DIR__ . '/includes/invoice-helpers.php';

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}
require_once dirname(__DIR__) . '/includes/inventory.php';
require_once dirname(__DIR__) . '/includes/order-status.php';
$flash_msg = $_SESSION['flash_msg'] ?? '';
$flash_type = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);

// Handle POST Actions
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $flash_msg  = 'Security validation failed or session expired. Please refresh.';
        $flash_type = 'error';
    } else {
        $action   = $_POST['action'] ?? '';
        $order_id = (int)($_POST['order_id'] ?? 0);

        if ($action === 'update_status' && $order_id > 0) {
            $new_status = trim($_POST['status'] ?? '');
            if (isset(RK_ORDER_STATUSES[$new_status])) {
                $ord_num = $pdo->query("SELECT `order_number` FROM `orders` WHERE `id` = $order_id")->fetchColumn();
                try {
                    rk_set_order_status($pdo, $order_id, $new_status);
                    $flash_msg  = 'Order #' . htmlspecialchars($ord_num) . ' status updated to ' . rk_order_status_label($new_status) . '.';
                    $flash_type = 'success';
                } catch (RkStockException $e) {
                    $flash_msg  = 'Cannot reopen order #' . htmlspecialchars($ord_num) . ': ' . $e->getMessage();
                    $flash_type = 'error';
                }
            }
        } elseif ($action === 'delete_order' && $order_id > 0 && (function_exists('rk_wallet_order_has_ledger') && rk_wallet_order_has_ledger($pdo,$order_id))) {
            $flash_msg='Orders with wallet history cannot be deleted. Cancel the order instead.';$flash_type='error';
        } elseif ($action === 'delete_order' && $order_id > 0 && rk_get_order_invoice($pdo, $order_id)) {
            // GST invoices must be kept; an invoiced order is cancelled, never deleted
            $flash_msg  = 'This order has a GST invoice, so it cannot be deleted. Mark it as Cancelled instead.';
            $flash_type = 'error';
        } elseif ($action === 'delete_order' && $order_id > 0) {
            $ord_num = $pdo->query("SELECT `order_number` FROM `orders` WHERE `id` = $order_id")->fetchColumn();
            rk_stock_restore_order($pdo, $order_id); // a deleted order no longer holds its pieces
            $del = $pdo->prepare("DELETE FROM `orders` WHERE `id` = :id");
            $del->execute([':id' => $order_id]);
            $flash_msg  = 'Order #' . htmlspecialchars($ord_num) . ' and itemized records deleted.';
            $flash_type = 'success';
        }
    }
}

// Search & Filter parameters
$search        = trim($_GET['search'] ?? '');
$filter_status = trim($_GET['status'] ?? '');
$filter_group  = isset(RK_ORDER_GROUPS[$_GET['group'] ?? '']) ? $_GET['group'] : '';

// Base Query
$sql = "
    SELECT 
        o.*,
        (SELECT COUNT(*) FROM `order_items` oi WHERE oi.order_id = o.id) AS item_count,
        (SELECT oi.product_image FROM `order_items` oi WHERE oi.order_id = o.id AND oi.product_image IS NOT NULL LIMIT 1) AS sample_image
    FROM `orders` o
    WHERE 1=1
";
$params = [];

if ($search !== '') {
    $sql .= " AND (o.order_number LIKE :s1 OR o.customer_name LIKE :s2 OR o.customer_email LIKE :s3 OR o.customer_phone LIKE :s4 OR o.shipping_city LIKE :s5)";
    $params[':s1'] = "%$search%";
    $params[':s2'] = "%$search%";
    $params[':s3'] = "%$search%";
    $params[':s4'] = "%$search%";
    $params[':s5'] = "%$search%";
}

if ($filter_status !== '' && isset(RK_ORDER_STATUSES[$filter_status])) {
    $sql .= " AND o.status = :status";
    $params[':status'] = $filter_status;
} elseif ($filter_group !== '') {
    // Sidebar group, e.g. Process = confirmed + processing (values come from the constant)
    $sql .= " AND o.status IN ('" . implode("','", RK_ORDER_GROUPS[$filter_group][1]) . "')";
}

$sql .= " ORDER BY o.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Metrics
$total_orders     = (int)$pdo->query("SELECT COUNT(*) FROM `orders`")->fetchColumn();
$group_counts     = rk_order_group_counts($pdo);
$total_revenue    = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM `orders` WHERE `status` NOT IN ('cancelled','rto')")->fetchColumn();

$admin_page  = 'orders';
$admin_title = 'Order Management';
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
                    <span class="admin-breadcrumb-current">Orders</span>
                </div>
                <h2 class="admin-page-header__title">Order Management</h2>
                <p class="admin-page-header__subtitle">Review placed orders, move them through Pending, Process, Ready to Ship, Shipped and Delivered, and handle cancellations and RTO.</p>
            </div>
        </div>

        <!-- FLASH NOTIFICATIONS -->
        <?php if (!empty($flash_msg)): // Shown as a SweetAlert by admin.js (rendered as HTML, so escaped twice) ?>
            <div id="adminFlashMessage" hidden data-message="<?php echo htmlspecialchars(htmlspecialchars(html_entity_decode($flash_msg))); ?>" data-type="<?php echo $flash_type === 'error' ? 'error' : 'success'; ?>"></div>
        <?php endif; ?>

        <!-- METRICS CARDS -->
        <div class="admin-metrics-grid">
            <div class="admin-metric-card">
                <span class="admin-metric-card__label">Total Orders</span>
                <div class="admin-metric-card__value"><?php echo number_format($total_orders); ?></div>
                <span class="admin-metric-card__sub">All recorded purchases</span>
            </div>
            <div class="admin-metric-card">
                <span class="admin-metric-card__label">Pending</span>
                <div class="admin-metric-card__value"><?php echo number_format($group_counts['pending']); ?></div>
                <span class="admin-metric-card__sub admin-metric-card__sub--gold">New, awaiting confirmation</span>
            </div>
            <div class="admin-metric-card">
                <span class="admin-metric-card__label">Ready to Ship</span>
                <div class="admin-metric-card__value"><?php echo number_format($group_counts['ready_to_ship']); ?></div>
                <span class="admin-metric-card__sub">Packed, awaiting pickup</span>
            </div>
            <div class="admin-metric-card">
                <span class="admin-metric-card__label">Cancelled &amp; RTO</span>
                <div class="admin-metric-card__value"><?php echo number_format($group_counts['cancelled'] + $group_counts['rto']); ?></div>
                <span class="admin-metric-card__sub" style="color: var(--tone-urgent-fg);">Voided or returned to origin</span>
            </div>
        </div>

        <!-- MAIN ORDERS DATA TABLE CARD -->
        <div class="admin-table-card">

            <!-- FILTER & SEARCH TOOLBAR -->
            <form method="GET" action="orders" class="admin-table-toolbar">
                <div class="admin-table-toolbar__left">
                    <span class="admin-count-badge"><?php echo count($orders); ?> Orders</span>

                    <!-- Quick Status Pills -->
                    <a href="orders" class="admin-btn admin-btn--sm <?php echo ($filter_status === '' && $filter_group === '') ? 'admin-btn--primary' : 'admin-btn--secondary'; ?>">
                        All (<?php echo $total_orders; ?>)
                    </a>
                    <?php foreach (RK_ORDER_GROUPS as $g_key => [$g_label, $g_statuses]): ?>
                        <a href="orders?group=<?php echo $g_key; ?>" class="rk-order-pill<?php echo $filter_group === $g_key ? ' is-active' : ''; ?>">
                            <?php echo htmlspecialchars($g_label); ?> <span><?php echo (int)$group_counts[$g_key]; ?></span>
                        </a>
                    <?php endforeach; ?>

                    <!-- Filter by Status Dropdown -->
                    <div class="admin-toolbar-filter">
                        <select name="status" class="admin-toolbar-select" onchange="this.form.submit()" aria-label="Filter by order status">
                            <option value="">All Statuses</option>
                            <?php foreach (RK_ORDER_STATUSES as $s_val => $s_label): ?>
                                <option value="<?php echo $s_val; ?>" <?php echo $filter_status === $s_val ? 'selected' : ''; ?>><?php echo htmlspecialchars($s_label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if ($search !== '' || $filter_status !== '' || $filter_group !== ''): ?>
                        <a href="orders" class="admin-btn admin-btn--secondary admin-btn--sm">Reset</a>
                    <?php endif; ?>
                </div>

                <div class="admin-table-toolbar__right">
                    <div class="admin-search-box">
                        <i class="bi bi-search admin-search-box__icon" aria-hidden="true"></i>
                        <input type="search" 
                               name="search" 
                               class="admin-search-box__input" 
                               placeholder="Search order #, customer, phone..." 
                               value="<?php echo htmlspecialchars($search); ?>"
                               aria-label="Search orders">
                    </div>
                </div>
            </form>

            <!-- ORDERS TABLE -->
            <?php if (empty($orders)): ?>
                <div class="admin-table-empty">
                    <div class="admin-table-empty__icon">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <h4 class="admin-table-empty__title">No Orders Found</h4>
                    <p class="admin-table-empty__desc">No customer purchases matched the selected status or query.</p>
                    <a href="orders" class="admin-btn admin-btn--secondary">Clear Filters</a>
                </div>
            <?php else: ?>
                <div class="admin-table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th class="admin-col-id">#Order</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th class="admin-col-actions admin-text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $ord): 
                                $sample_img = !empty($ord['sample_image']) ? rk_admin_image_url($ord['sample_image']) : 'assets/images/placeholder.jpg';
                                $item_label = ((int)$ord['item_count'] === 1) ? '1 Item' : ($ord['item_count'] . ' Items');
                            ?>
                            <tr>
                                <!-- Order Number -->
                                <td class="admin-col-id">
                                    <span class="admin-order-num-badge">
                                        #<?php echo htmlspecialchars($ord['order_number']); ?>
                                    </span>
                                </td>

                                <!-- Customer Name -->
                                <td>
                                    <div class="admin-user-info">
                                        <span class="admin-user-name">
                                            <?php if (!empty($ord['customer_id'])): ?>
                                                <a href="customer-profile?id=<?php echo (int)$ord['customer_id']; ?>" title="View Customer Account" style="color: inherit; text-decoration: none; font-weight: 600;">
                                                    <?php echo htmlspecialchars($ord['customer_name']); ?>
                                                </a>
                                            <?php else: ?>
                                                <strong style="color: #1c1d22;"><?php echo htmlspecialchars($ord['customer_name']); ?></strong>
                                            <?php endif; ?>
                                        </span>
                                        <span class="admin-user-email">
                                            <?php echo htmlspecialchars($ord['customer_phone']); ?> &bull; <?php echo htmlspecialchars($ord['shipping_city']); ?>
                                        </span>
                                    </div>
                                </td>

                                <!-- Date -->
                                <td>
                                    <span style="font-size: 13px; color: #475569; font-weight: 500;">
                                        <?php echo date('d M Y', strtotime($ord['created_at'])); ?>
                                    </span>
                                    <div style="font-size: 11px; color: #94a3b8;">
                                        <?php echo date('h:i A', strtotime($ord['created_at'])); ?>
                                    </div>
                                </td>

                                <!-- Items Summary -->
                                <td>
                                    <div class="admin-category-cell">
                                        <img src="<?php echo htmlspecialchars($sample_img); ?>" alt="" class="admin-cat-thumb" style="width: 38px; height: 48px; object-fit: cover; border-radius: 4px;">
                                        <span class="admin-text-body" style="font-weight: 500;">
                                            <?php echo htmlspecialchars($item_label); ?>
                                        </span>
                                    </div>
                                </td>

                                <!-- Total Amount -->
                                <td>
                                    <strong style="color: #1a1a1a; font-size: 14.5px;">₹<?php echo number_format($ord['total_amount'], 0); ?></strong>
                                </td>

                                <!-- Payment Method & Status -->
                                <td>
                                    <div style="font-size: 13px; font-weight: 500; text-transform: uppercase;">
                                        <?php echo htmlspecialchars($ord['payment_method']); ?>
                                    </div>
                                    <?php if ($ord['payment_status'] === 'paid'): ?>
                                        <span class="admin-order-status-badge admin-order-status-badge--delivered" style="font-size: 10.5px; padding: 1px 6px;">Paid</span>
                                    <?php elseif ($ord['payment_status'] === 'refunded'): ?>
                                        <span class="admin-order-status-badge admin-order-status-badge--cancelled" style="font-size: 10.5px; padding: 1px 6px;">Refunded</span>
                                    <?php else: ?>
                                        <span class="admin-order-status-badge admin-order-status-badge--placed" style="font-size: 10.5px; padding: 1px 6px;">Pending</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Order Status -->
                                <td>
                                    <form method="POST" action="orders" class="admin-form-group" style="margin: 0;">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="order_id" value="<?php echo (int)$ord['id']; ?>">
                                        
                                        <select name="status" class="admin-order-status-select admin-order-status-select--<?php echo htmlspecialchars($ord['status']); ?>" onchange="this.form.submit()" title="Change order status">
                                            <?php foreach (RK_ORDER_STATUSES as $s_val => $s_label): ?>
                                                <option value="<?php echo $s_val; ?>" <?php echo $ord['status'] === $s_val ? 'selected' : ''; ?>><?php echo htmlspecialchars($s_label); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </td>

                                <!-- Actions -->
                                <td class="admin-col-actions admin-text-right">
                                    <div class="admin-table-actions admin-actions-end">
                                        <a href="order-details?id=<?php echo (int)$ord['id']; ?>" 
                                           class="admin-btn admin-btn--secondary admin-btn--sm" 
                                           title="View Full Order Details">
                                            <i class="bi bi-eye"></i>
                                            <span>View Details</span>
                                        </a>

                                        <form method="POST" action="orders" style="display: inline;" data-confirm-message="Permanently delete order #<?php echo htmlspecialchars($ord['order_number'], ENT_QUOTES); ?>? This cannot be undone.">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                            <input type="hidden" name="action" value="delete_order">
                                            <input type="hidden" name="order_id" value="<?php echo (int)$ord['id']; ?>">
                                            <button type="submit" class="admin-action-btn admin-action-btn--delete" title="Delete Order">
                                                <i class="bi bi-trash"></i>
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
