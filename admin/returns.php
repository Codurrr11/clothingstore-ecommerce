<?php
/**
 * RK ADMIN — RETURN SHIPMENTS
 * Customer return requests: Pending → Process → Delivered → Acknowledge, or Rejected.
 * returns?status=<key> lists one stage; returns?id=<n> manages one request.
 */
require_once __DIR__ . '/includes/auth.php';
require_admin_login();
require_once dirname(__DIR__) . '/includes/returns.php';

$pdo = get_db_connection();
$flash_msg = ''; $flash_type = 'success';
$return_id = (int)($_GET['id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $flash_msg = 'Session expired. Please reload and try again.'; $flash_type = 'error';
    } else {
        try {
            $flash_msg = rk_return_set_status($pdo, $return_id, (string)($_POST['to'] ?? ''),
                trim((string)($_POST['admin_note'] ?? '')), trim((string)($_POST['pickup_awb'] ?? '')));
        } catch (RuntimeException $e) {
            $flash_msg = $e->getMessage(); $flash_type = 'error';
        }
    }
}

$counts = rk_return_counts($pdo);
$filter = isset(RK_RETURN_STATUSES[$_GET['status'] ?? '']) ? $_GET['status'] : '';
$search = trim((string)($_GET['search'] ?? ''));

$ret = null;
if ($return_id > 0) {
    $s = $pdo->prepare('SELECT r.*, o.order_number, o.total_amount, o.payment_method, o.payment_status, o.delivered_at,
                               c.full_name, c.email, c.phone
                        FROM return_requests r JOIN orders o ON o.id = r.order_id LEFT JOIN customers c ON c.id = r.customer_id
                        WHERE r.id = ?');
    $s->execute([$return_id]);
    $ret = $s->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($ret) [$ret_lines, $ret_value] = rk_return_lines($pdo, $ret);
} else {
    $sql = 'SELECT r.*, o.order_number, c.full_name, c.phone FROM return_requests r
            JOIN orders o ON o.id = r.order_id LEFT JOIN customers c ON c.id = r.customer_id WHERE 1=1';
    $params = [];
    if ($filter !== '') { $sql .= ' AND r.status = ?'; $params[] = $filter; }
    if ($search !== '') {
        $sql .= ' AND (r.return_number LIKE ? OR o.order_number LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ? OR c.email LIKE ?)';
        array_push($params, ...array_fill(0, 5, '%' . $search . '%'));
    }
    $sql .= ' ORDER BY r.id DESC LIMIT 300';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $returns = $st->fetchAll(PDO::FETCH_ASSOC);
}

$admin_page  = 'returns';
$admin_title = 'Return Shipments';
$csrf_token  = get_csrf_token();
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$badge = function ($status) {
    return '<span class="rk-ret-badge rk-ret-badge--' . htmlspecialchars($status) . '">' . htmlspecialchars(RK_RETURN_STATUSES[$status] ?? $status) . '</span>';
};
?>
<main class="admin-main">
<div class="admin-content">
    <?php if ($flash_msg !== ''): ?>
        <div id="adminFlashMessage" hidden data-message="<?php echo htmlspecialchars(htmlspecialchars($flash_msg)); ?>" data-type="<?php echo $flash_type; ?>"></div>
    <?php endif; ?>

    <div class="admin-page-header">
        <div class="admin-page-header__left">
            <h2 class="admin-page-header__title">Return Shipments</h2>
            <p class="admin-page-header__subtitle">Customers can request a return within <?php echo RK_RETURN_WINDOW_DAYS; ?> days of delivery. Move each request through its stages; refund from the order page.</p>
        </div>
    </div>

    <nav class="rk-ret-tabs" aria-label="Return stages">
        <a href="returns" class="rk-order-pill<?php echo $filter === '' && !$ret ? ' is-active' : ''; ?>">All <span><?php echo array_sum($counts); ?></span></a>
        <?php foreach (RK_RETURN_STATUSES as $k => $label): ?>
            <a href="returns?status=<?php echo $k; ?>" class="rk-order-pill<?php echo $filter === $k ? ' is-active' : ''; ?>"><?php echo $label; ?> <span><?php echo $counts[$k]; ?></span></a>
        <?php endforeach; ?>
    </nav>

<?php if ($return_id > 0 && !$ret): ?>
    <div class="admin-table-card"><div class="admin-table-empty"><h4 class="admin-table-empty__title">Return request not found</h4><a href="returns" class="admin-btn admin-btn--secondary admin-btn--sm">Back to returns</a></div></div>

<?php elseif ($ret): ?>
    <div class="admin-product-layout">
        <div class="admin-product-layout__main">
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-label-row">
                        <div>
                            <h3 class="admin-form-card__title">Return <?php echo htmlspecialchars($ret['return_number']); ?> <?php echo $badge($ret['status']); ?></h3>
                            <p class="admin-form-card__subtitle">Requested <?php echo date('d M Y, h:i A', strtotime($ret['created_at'])); ?> for order
                                <a href="order-details?id=<?php echo (int)$ret['order_id']; ?>">#<?php echo htmlspecialchars($ret['order_number']); ?></a></p>
                        </div>
                        <a href="returns?status=<?php echo htmlspecialchars($ret['status']); ?>" class="admin-btn admin-btn--secondary admin-btn--sm">Back</a>
                    </div>
                </div>
                <div class="admin-form-card__body">
                    <div class="admin-table-responsive">
                        <table class="admin-table">
                            <thead><tr><th>Product</th><th>Qty</th><th class="admin-text-right">Value (incl. GST)</th></tr></thead>
                            <tbody>
                                <?php foreach ($ret_lines as $l): ?>
                                    <tr>
                                        <td><div class="admin-category-cell"><img class="admin-cat-thumb" src="<?php echo htmlspecialchars(rk_admin_image_url((string)$l['image'])); ?>" alt=""><span><strong><?php echo htmlspecialchars($l['title']); ?></strong><br><small class="admin-user-email"><?php echo htmlspecialchars((string)$l['sku']); ?></small></span></div></td>
                                        <td><?php echo (int)$l['qty']; ?></td>
                                        <td class="admin-text-right">₹<?php echo number_format($l['amount'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr><td colspan="2"><strong>Total value</strong></td><td class="admin-text-right"><strong>₹<?php echo number_format($ret_value, 2); ?></strong></td></tr>
                            </tbody>
                        </table>
                    </div>
                    <dl class="rk-ret-facts">
                        <div><dt>Reason</dt><dd><?php echo htmlspecialchars(RK_RETURN_REASONS[$ret['reason']] ?? $ret['reason']); ?></dd></div>
                        <?php if ($ret['details']): ?><div><dt>Customer's note</dt><dd><?php echo nl2br(htmlspecialchars($ret['details'])); ?></dd></div><?php endif; ?>
                        <?php if ($ret['pickup_awb']): ?><div><dt>Pickup tracking</dt><dd><?php echo htmlspecialchars($ret['pickup_awb']); ?></dd></div><?php endif; ?>
                        <?php if ($ret['admin_note']): ?><div><dt>Store note</dt><dd><?php echo nl2br(htmlspecialchars($ret['admin_note'])); ?></dd></div><?php endif; ?>
                        <?php if ($ret['restocked']): ?><div><dt>Stock</dt><dd>Tracked items were added back to stock</dd></div><?php endif; ?>
                    </dl>
                </div>
            </div>
        </div>

        <div class="admin-product-layout__side">
            <div class="admin-form-card">
                <div class="admin-form-card__header"><h3 class="admin-form-card__title">Customer</h3></div>
                <div class="admin-form-card__body">
                    <p style="margin:0"><strong><?php echo htmlspecialchars($ret['full_name'] ?? 'Customer'); ?></strong><br>
                        <span class="admin-user-email"><?php echo htmlspecialchars(trim(($ret['phone'] ?? '') . ' · ' . ($ret['email'] ?? ''), ' ·')); ?></span></p>
                    <p style="margin:8px 0 0" class="admin-user-email">Paid by <?php echo htmlspecialchars($ret['payment_method']); ?> · delivered <?php echo $ret['delivered_at'] ? date('d M Y', strtotime($ret['delivered_at'])) : '—'; ?></p>
                </div>
            </div>

            <?php $next = RK_RETURN_NEXT[$ret['status']]; ?>
            <?php if ($next): ?>
            <div class="admin-form-card">
                <div class="admin-form-card__header"><h3 class="admin-form-card__title">Next step</h3></div>
                <div class="admin-form-card__body">
                    <form method="post" action="returns?id=<?php echo (int)$ret['id']; ?>" class="rk-ret-form">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        <?php if (in_array('process', $next, true) || $ret['status'] === 'process'): ?>
                            <div class="admin-form-group">
                                <label class="admin-form-label" for="pickupAwb">Pickup tracking / AWB</label>
                                <input class="admin-form-input" id="pickupAwb" name="pickup_awb" maxlength="60" value="<?php echo htmlspecialchars((string)$ret['pickup_awb']); ?>" placeholder="Optional">
                            </div>
                        <?php endif; ?>
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="adminNote">Note <small class="admin-form-optional">(required to reject)</small></label>
                            <textarea class="admin-form-textarea" id="adminNote" name="admin_note" rows="2" maxlength="500" placeholder="e.g. Pickup on 5 Nov, or why it was rejected"></textarea>
                        </div>
                        <div class="rk-ret-actions">
                            <?php foreach ($next as $to): ?>
                                <button type="submit" name="to" value="<?php echo $to; ?>"
                                        class="admin-btn <?php echo $to === 'rejected' ? 'admin-btn--danger' : 'admin-btn--primary'; ?>">
                                    <?php echo ['process' => 'Approve &amp; arrange pickup', 'delivered' => 'Mark received back', 'acknowledged' => 'Acknowledge &amp; close', 'rejected' => 'Reject'][$to]; ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>

            <?php if (in_array($ret['status'], ['delivered', 'acknowledged'], true)): ?>
                <a class="admin-btn admin-btn--secondary" style="width:100%;justify-content:center" href="order-details?id=<?php echo (int)$ret['order_id']; ?>#refunds">
                    <i class="bi bi-arrow-counterclockwise"></i> Refund ₹<?php echo number_format($ret_value, 2); ?> from the order
                </a>
            <?php endif; ?>
        </div>
    </div>

<?php else: ?>
    <div class="admin-table-card">
        <form method="get" action="returns" class="admin-table-toolbar">
            <div class="admin-table-toolbar__left">
                <span class="admin-count-badge"><?php echo count($returns); ?> Returns</span>
                <?php if ($filter !== ''): ?><input type="hidden" name="status" value="<?php echo $filter; ?>"><?php endif; ?>
            </div>
            <div class="admin-table-toolbar__right">
                <div class="admin-search-box">
                    <i class="bi bi-search admin-search-box__icon" aria-hidden="true"></i>
                    <input type="search" name="search" class="admin-search-box__input" placeholder="Return #, order #, name, mobile, email" value="<?php echo htmlspecialchars($search); ?>" aria-label="Search returns">
                </div>
            </div>
        </form>
        <?php if (empty($returns)): ?>
            <div class="admin-table-empty">
                <div class="admin-table-empty__icon"><i class="bi bi-truck"></i></div>
                <h4 class="admin-table-empty__title">No return requests<?php echo $filter ? ' in ' . RK_RETURN_STATUSES[$filter] : ''; ?></h4>
                <p class="admin-table-empty__desc">Customers request returns from My Orders within <?php echo RK_RETURN_WINDOW_DAYS; ?> days of delivery.</p>
            </div>
        <?php else: ?>
            <div class="admin-table-responsive">
                <table class="admin-table">
                    <thead><tr><th>Return</th><th>Order</th><th>Customer</th><th>Reason</th><th>Status</th><th>Requested</th><th class="admin-text-right">Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($returns as $r): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($r['return_number']); ?></strong></td>
                                <td><a href="order-details?id=<?php echo (int)$r['order_id']; ?>">#<?php echo htmlspecialchars($r['order_number']); ?></a></td>
                                <td><?php echo htmlspecialchars($r['full_name'] ?? '—'); ?><br><small class="admin-user-email"><?php echo htmlspecialchars((string)$r['phone']); ?></small></td>
                                <td><?php echo htmlspecialchars(RK_RETURN_REASONS[$r['reason']] ?? $r['reason']); ?></td>
                                <td><?php echo $badge($r['status']); ?></td>
                                <td><span class="admin-user-email"><?php echo date('d M Y', strtotime($r['created_at'])); ?></span></td>
                                <td class="admin-text-right"><a class="admin-btn admin-btn--secondary admin-btn--sm" href="returns?id=<?php echo (int)$r['id']; ?>">Manage</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
</div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
