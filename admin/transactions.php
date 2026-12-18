<?php
/**
 * RK ADMIN — TRANSACTIONS
 *   transactions?type=online   online payments taken through Cashfree
 *   transactions?type=refund   refunds to the original payment (Cashfree) or to the wallet
 * Wallet credits/debits live on the Wallet page and each customer's profile.
 */
require_once __DIR__ . '/includes/auth.php';
require_admin_login();
require_once dirname(__DIR__) . '/includes/refunds.php';

$pdo = get_db_connection();
$type   = ($_GET['type'] ?? 'online') === 'refund' ? 'refund' : 'online';
$search = trim((string)($_GET['search'] ?? ''));
$like   = '%' . $search . '%';

if ($type === 'online') {
    // Gateway amount = order total minus the wallet portion
    $sql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.payment_method, o.payment_status, o.status,
                   o.total_amount, o.wallet_paid_paise, o.created_at, c.mode
            FROM cashfree_orders c JOIN orders o ON o.id = c.order_id";
    $params = [];
    if ($search !== '') { $sql .= ' WHERE o.order_number LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ?'; $params = [$like, $like, $like]; }
    $st = $pdo->prepare($sql . ' ORDER BY o.id DESC LIMIT 500');
    $st->execute($params);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    $paid_total = 0;
    foreach ($rows as $r) if (in_array($r['payment_status'], ['paid', 'refunded'], true)) $paid_total += (int)round((float)$r['total_amount'] * 100) - (int)$r['wallet_paid_paise'];
} else {
    $sql = "SELECT r.*, o.order_number, o.customer_name, o.customer_phone, a.name AS admin_name
            FROM order_refunds r JOIN orders o ON o.id = r.order_id LEFT JOIN admin_users a ON a.id = r.admin_id";
    $params = [];
    if ($search !== '') { $sql .= ' WHERE o.order_number LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ? OR r.refund_id LIKE ?'; $params = [$like, $like, $like, $like]; }
    $st = $pdo->prepare($sql . ' ORDER BY r.id DESC LIMIT 500');
    $st->execute($params);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    $refund_done = 0; $refund_pending = 0;
    foreach ($rows as $r) {
        if ($r['status'] === 'SUCCESS') $refund_done += (int)$r['amount_paise'];
        elseif (in_array($r['status'], ['PENDING', 'ONHOLD'], true)) $refund_pending += (int)$r['amount_paise'];
    }
}

$admin_page  = 'transactions';
$admin_title = $type === 'online' ? 'Online Transactions' : 'Refund Transactions';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>
<main class="admin-main">
<div class="admin-content">
    <div class="admin-page-header">
        <div class="admin-page-header__left">
            <h2 class="admin-page-header__title"><?php echo $admin_title; ?></h2>
            <p class="admin-page-header__subtitle"><?php echo $type === 'online'
                ? 'Payments taken online through Cashfree (the wallet portion of an order is not included).'
                : 'Refunds sent to the original payment method through Cashfree, credited to the customer\'s wallet, or recorded as a bank transfer.'; ?></p>
        </div>
    </div>

    <nav class="rk-ret-tabs" aria-label="Transaction type">
        <a href="transactions?type=online" class="rk-order-pill<?php echo $type === 'online' ? ' is-active' : ''; ?>"><i class="bi bi-credit-card"></i> Online Transaction</a>
        <a href="transactions?type=refund" class="rk-order-pill<?php echo $type === 'refund' ? ' is-active' : ''; ?>"><i class="bi bi-arrow-counterclockwise"></i> Refund Transaction</a>
        <?php if (rk_admin_can_page('wallet')): ?><a href="wallet" class="rk-order-pill"><i class="bi bi-wallet2"></i> Wallet</a><?php endif; ?>
    </nav>

    <div class="admin-metrics-grid">
        <?php if ($type === 'online'): ?>
            <div class="admin-metric-card"><span class="admin-metric-card__label">Online payments</span><div class="admin-metric-card__value"><?php echo count($rows); ?></div><span class="admin-metric-card__sub">Orders sent to Cashfree</span></div>
            <div class="admin-metric-card"><span class="admin-metric-card__label">Received online</span><div class="admin-metric-card__value">₹<?php echo rk_wallet_money($paid_total); ?></div><span class="admin-metric-card__sub">Paid (and later refunded) orders</span></div>
        <?php else: ?>
            <div class="admin-metric-card"><span class="admin-metric-card__label">Refunds</span><div class="admin-metric-card__value"><?php echo count($rows); ?></div><span class="admin-metric-card__sub">All attempts</span></div>
            <div class="admin-metric-card"><span class="admin-metric-card__label">Refunded</span><div class="admin-metric-card__value">₹<?php echo rk_wallet_money($refund_done); ?></div><span class="admin-metric-card__sub">Completed</span></div>
            <div class="admin-metric-card"><span class="admin-metric-card__label">In progress</span><div class="admin-metric-card__value">₹<?php echo rk_wallet_money($refund_pending); ?></div><span class="admin-metric-card__sub admin-metric-card__sub--gold">Awaiting completion</span></div>
        <?php endif; ?>
    </div>

    <div class="admin-table-card">
        <form method="get" action="transactions" class="admin-table-toolbar">
            <input type="hidden" name="type" value="<?php echo $type; ?>">
            <div class="admin-table-toolbar__left"><span class="admin-count-badge"><?php echo count($rows); ?> Records</span></div>
            <div class="admin-table-toolbar__right">
                <div class="admin-search-box">
                    <i class="bi bi-search admin-search-box__icon" aria-hidden="true"></i>
                    <input type="search" name="search" class="admin-search-box__input" placeholder="Order #, name, mobile<?php echo $type === 'refund' ? ', refund id' : ''; ?>" value="<?php echo htmlspecialchars($search); ?>" aria-label="Search transactions">
                </div>
            </div>
        </form>

        <?php if (empty($rows)): ?>
            <div class="admin-table-empty">
                <div class="admin-table-empty__icon"><i class="bi <?php echo $type === 'online' ? 'bi-credit-card' : 'bi-arrow-counterclockwise'; ?>"></i></div>
                <h4 class="admin-table-empty__title">No <?php echo $type === 'online' ? 'online payments' : 'refunds'; ?> yet</h4>
                <p class="admin-table-empty__desc"><?php echo $type === 'online' ? 'Orders paid through Cashfree appear here.' : 'Refunds made from an order\'s Payment & Refunds card appear here.'; ?></p>
            </div>
        <?php elseif ($type === 'online'): ?>
            <div class="admin-table-responsive">
                <table class="admin-table">
                    <thead><tr><th>Date</th><th>Order</th><th>Customer</th><th>Method</th><th class="admin-text-right">Online amount</th><th>Payment</th><th>Mode</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): $online = (int)round((float)$r['total_amount'] * 100) - (int)$r['wallet_paid_paise']; ?>
                        <tr>
                            <td><span class="admin-user-email"><?php echo date('d M Y, h:i A', strtotime($r['created_at'])); ?></span></td>
                            <td><a href="order-details?id=<?php echo (int)$r['id']; ?>">#<?php echo htmlspecialchars($r['order_number']); ?></a></td>
                            <td><?php echo htmlspecialchars($r['customer_name']); ?><br><small class="admin-user-email"><?php echo htmlspecialchars((string)$r['customer_phone']); ?></small></td>
                            <td><?php echo htmlspecialchars($r['payment_method']); ?></td>
                            <td class="admin-text-right"><strong>₹<?php echo rk_wallet_money($online); ?></strong></td>
                            <td><span class="rk-refund-badge rk-refund-badge--<?php echo ['paid' => 'success', 'refunded' => 'cancelled', 'failed' => 'failed'][$r['payment_status']] ?? 'pending'; ?>"><?php echo htmlspecialchars(ucfirst($r['payment_status'])); ?></span></td>
                            <td><?php echo $r['mode'] === 'production' ? 'Live' : 'Test'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="admin-table-responsive">
                <table class="admin-table">
                    <thead><tr><th>Date</th><th>Order</th><th>Customer</th><th>To</th><th class="admin-text-right">Amount</th><th>Status</th><th>Refund ID</th><th>Reason</th><th>By</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><span class="admin-user-email"><?php echo date('d M Y, h:i A', strtotime($r['created_at'])); ?></span></td>
                            <td><a href="order-details?id=<?php echo (int)$r['order_id']; ?>#refunds">#<?php echo htmlspecialchars($r['order_number']); ?></a></td>
                            <td><?php echo htmlspecialchars($r['customer_name']); ?><br><small class="admin-user-email"><?php echo htmlspecialchars((string)$r['customer_phone']); ?></small></td>
                            <td><?php echo match ($r['method']) { 'cashfree' => 'Original payment', 'bank' => 'Bank account', default => 'Wallet' }; ?></td>
                            <td class="admin-text-right"><strong>₹<?php echo rk_wallet_money((int)$r['amount_paise']); ?></strong></td>
                            <td><span class="rk-refund-badge rk-refund-badge--<?php echo strtolower(htmlspecialchars($r['status'])); ?>"><?php echo htmlspecialchars(ucfirst(strtolower($r['status']))); ?></span>
                                <?php if ($r['status_message']): ?><br><small class="admin-user-email"><?php echo htmlspecialchars($r['status_message']); ?></small><?php endif; ?></td>
                            <td><code><?php echo htmlspecialchars($r['refund_id']); ?></code></td>
                            <td><?php echo htmlspecialchars($r['note']); ?></td>
                            <td><?php echo htmlspecialchars($r['admin_name'] ?? '—'); ?></td>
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
