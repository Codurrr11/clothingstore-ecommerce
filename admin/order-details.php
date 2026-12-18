<?php
/**
 * RK ADMIN — DEDICATED ORDER DETAILS & FULFILLMENT INSPECTOR
 * Full view page for customer order, items, delivery, customer profile, and status workflows.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();
require_once __DIR__ . '/includes/invoice-helpers.php';

$pdo = get_db_connection();
require_once dirname(__DIR__) . '/includes/inventory.php';
require_once dirname(__DIR__) . '/includes/refunds.php';
header('Cache-Control: private, no-store');
$bankRefundModule = dirname(__DIR__) . '/mobileapp/backend/admin-bank-refunds.php';
if (is_file($bankRefundModule)) require_once $bankRefundModule;
require_once dirname(__DIR__) . '/includes/order-status.php';
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

$order_id = (int)($_GET['id'] ?? 0);
if ($order_id <= 0) {
    header('Location: orders');
    exit;
}

$flash_msg = $_SESSION['flash_msg'] ?? '';
$flash_type = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);

// Handle POST actions on this page
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $flash_msg  = 'Security validation failed or session expired. Please refresh.';
        $flash_type = 'error';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'refund_order') {
            // Cancel and/or refund: wallet portion back to wallet, the rest to the
            // original payment (Cashfree Refund API) or to the wallet
            try {
                $raw_amt = trim((string)($_POST['refund_amount'] ?? '0'));
                if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $raw_amt)) throw new RuntimeException('Enter a valid refund amount.');
                $flash_msg = rk_refund_create($pdo, $order_id, (string)($_POST['refund_method'] ?? ''), (int)round((float)$raw_amt * 100),
                    trim((string)($_POST['refund_note'] ?? '')), (int)($_SESSION['admin_user_id'] ?? 0) ?: null, !empty($_POST['cancel_order']));
                $flash_type = 'success';
            } catch (RuntimeException $e) {
                $flash_msg  = $e->getMessage();
                $flash_type = 'error';
            }
        } elseif (function_exists('rk_mobile_admin_bank_refund') && in_array($action, ['reserve_bank_refund', 'complete_bank_refund', 'cancel_bank_refund'], true)) {
            try {
                $flash_msg = rk_mobile_admin_bank_refund($pdo, $order_id, (int)($_SESSION['admin_user_id'] ?? 0), $action, $_POST);
                $flash_type = 'success';
            } catch (PDOException $e) {
                $flash_msg = 'The bank refund could not be saved. Please try again.';
                $flash_type = 'error';
            } catch (RuntimeException $e) {
                $flash_msg = $e->getMessage();
                $flash_type = 'error';
            }
        } elseif ($action === 'sync_refund') {
            try {
                $flash_msg  = rk_refund_sync($pdo, (string)($_POST['refund_id'] ?? ''));
                $flash_type = 'success';
            } catch (RuntimeException $e) {
                $flash_msg  = $e->getMessage();
                $flash_type = 'error';
            }
        } elseif ($action === 'update_preorder') {
            $pdo->prepare('UPDATE orders SET is_preorder=? WHERE id=?')->execute([isset($_POST['is_preorder']) ? 1 : 0, $order_id]);
            $flash_msg = 'Pre-order classification updated.';
            $flash_type = 'success';
        } elseif ($action === 'update_status') {
            $new_status = trim($_POST['status'] ?? '');
            if (isset(RK_ORDER_STATUSES[$new_status])) {
                // Cancelling puts the pieces back into stock; reopening takes them out again
                try {
                    $old_status = rk_set_order_status($pdo, $order_id, $new_status);
                    $flash_msg  = 'Order status updated to ' . rk_order_status_label($new_status) . '.'
                        . (in_array($new_status, RK_ORDER_CLOSED, true) && !in_array($old_status, RK_ORDER_CLOSED, true) ? ' Tracked stock and any wallet payment were returned.' : '');
                    $flash_type = 'success';
                } catch (RkStockException $e) {
                    $flash_msg  = 'Cannot reopen this order: ' . $e->getMessage();
                    $flash_type = 'error';
                }
            }
        } elseif ($action === 'update_payment_status') {
            $new_pstatus = trim($_POST['payment_status'] ?? '');
            $valid_pstatuses = ['pending', 'paid', 'failed', 'refunded'];
            if (in_array($new_pstatus, $valid_pstatuses, true)) {
                $pdo->beginTransaction();
                if($new_pstatus==='refunded')rk_wallet_refund_order($pdo,$order_id);
                $upd = $pdo->prepare("UPDATE `orders` SET `payment_status` = :pst, `updated_at` = NOW() WHERE `id` = :id");
                $upd->execute([':pst' => $new_pstatus, ':id' => $order_id]);
                $pdo->commit();
                $flash_msg  = 'Payment status updated to ' . ucfirst($new_pstatus) . '.';
                $flash_type = 'success';
            }
        } elseif ($action === 'generate_invoice') {
            $ord = $pdo->prepare("SELECT `status` FROM `orders` WHERE `id` = :id");
            $ord->execute([':id' => $order_id]);
            $ord_status = $ord->fetchColumn();
            $inv_settings = rk_get_invoice_settings($pdo);
            if ($ord_status === 'cancelled') {
                $flash_msg  = 'Cancelled orders cannot be invoiced.';
                $flash_type = 'error';
            } elseif (($inv_settings['gstin'] ?? '') === '') {
                $flash_msg  = 'Add your GSTIN in Invoice & GST Settings before generating invoices.';
                $flash_type = 'error';
            } else {
                try {
                    $current = get_current_admin();
                    rk_create_order_invoice($pdo, $order_id, $current['id'] ?? null);
                    header('Location: invoice?id=' . $order_id);
                    exit;
                } catch (Throwable $e) {
                    error_log('Invoice generation failed for order ' . $order_id . ': ' . $e->getMessage());
                    $flash_msg  = 'Could not generate the invoice. Please try again.';
                    $flash_type = 'error';
                }
            }
        } elseif ($action === 'delete_order' && rk_get_order_invoice($pdo, $order_id)) {
            // GST invoices must be kept; an invoiced order is cancelled, never deleted
            $flash_msg  = 'This order has a GST invoice, so it cannot be deleted. Mark it as Cancelled instead.';
            $flash_type = 'error';
        } elseif ($action === 'delete_order') {
            $ord_num = $pdo->query("SELECT `order_number` FROM `orders` WHERE `id` = $order_id")->fetchColumn();
            $del = $pdo->prepare("DELETE FROM `orders` WHERE `id` = :id");
            $del->execute([':id' => $order_id]);
            $_SESSION['flash_msg']  = 'Order #' . htmlspecialchars($ord_num) . ' was permanently deleted.';
            $_SESSION['flash_type'] = 'success';
            header('Location: orders');
            exit;
        }
    }
}

// Fetch Order
$stmt = $pdo->prepare("SELECT * FROM `orders` WHERE `id` = :id LIMIT 1");
$stmt->execute([':id' => $order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    $_SESSION['flash_msg'] = 'Order not found or was removed.';
    $_SESSION['flash_type'] = 'error';
    header('Location: orders');
    exit;
}

// Fetch Order Items
$item_stmt = $pdo->prepare("SELECT * FROM `order_items` WHERE `order_id` = :oid ORDER BY `id` ASC");
$item_stmt->execute([':oid' => $order_id]);
$order_items = $item_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Linked Customer Account (if registered)
$customer_account = null;
if (!empty($order['customer_id'])) {
    $c_stmt = $pdo->prepare("SELECT * FROM `customers` WHERE `id` = :cid LIMIT 1");
    $c_stmt->execute([':cid' => (int)$order['customer_id']]);
    $customer_account = $c_stmt->fetch(PDO::FETCH_ASSOC);
} elseif (!empty($order['customer_email'])) {
    $c_stmt = $pdo->prepare("SELECT * FROM `customers` WHERE `email` = :em LIMIT 1");
    $c_stmt->execute([':em' => $order['customer_email']]);
    $customer_account = $c_stmt->fetch(PDO::FETCH_ASSOC);
}

$order_invoice = rk_get_order_invoice($pdo, $order_id);

$admin_page  = 'orders';
$admin_title = 'Order #' . $order['order_number'] . ' Details';
$csrf_token  = get_csrf_token();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
    <div class="admin-content">

        <!-- BREADCRUMB & HEADER -->
        <div class="admin-page-header">
            <div class="admin-page-header__left">
                <div class="admin-breadcrumb-strip">
                    <a href="./" class="admin-back-link"><i class="bi bi-house"></i> Dashboard</a>
                    <span class="admin-breadcrumb-sep">/</span>
                    <a href="orders" class="admin-back-link">Orders</a>
                    <span class="admin-breadcrumb-sep">/</span>
                    <span class="admin-breadcrumb-current">#<?php echo htmlspecialchars($order['order_number']); ?></span>
                </div>
                <div class="admin-order-header-title-row">
                    <h2 class="admin-page-header__title" style="margin: 0;">Order #<?php echo htmlspecialchars($order['order_number']); ?></h2>
                    <span class="admin-order-status-badge admin-order-status-badge--<?php echo htmlspecialchars($order['status']); ?>">
                        <?php 
                        echo htmlspecialchars(rk_order_status_label($order['status']));
                        ?>
                    </span>
                    <?php if ($order['payment_status'] === 'paid'): ?>
                        <span class="admin-pill admin-pill--done"><i class="bi bi-check-circle"></i> Paid</span>
                    <?php elseif ($order['payment_status'] === 'refunded'): ?>
                        <span class="admin-pill admin-pill--urgent"><i class="bi bi-arrow-counterclockwise"></i> Refunded</span>
                    <?php else: ?>
                        <span class="admin-pill admin-pill--todo"><i class="bi bi-clock"></i> Payment Pending</span>
                    <?php endif; ?>
                </div>
                <p class="admin-page-header__subtitle">
                    Recorded on <?php echo date('d F Y, h:i A', strtotime($order['created_at'])); ?> &bull; 
                    Customer: <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong>
                </p>
            </div>
            <div class="admin-page-header__actions">
                <a href="orders" class="admin-btn admin-btn--secondary">
                    <i class="bi bi-arrow-left"></i> <span>Back to Orders</span>
                </a>
                <a href="delivery-slip?id=<?php echo (int)$order_id; ?>" target="_blank" rel="noopener" class="admin-btn admin-btn--secondary" title="Shipping receipt to stick on the parcel (4×6 in label)">
                    <i class="bi bi-truck"></i> <span>Delivery Slip</span>
                </a>
                <?php if ($order_invoice): ?>
                    <a href="invoice?id=<?php echo (int)$order_id; ?>" target="_blank" rel="noopener" class="admin-btn admin-btn--primary" title="View or print the GST tax invoice">
                        <i class="bi bi-receipt"></i> <span>Invoice <?php echo htmlspecialchars($order_invoice['invoice_number']); ?></span>
                    </a>
                <?php elseif ($order['status'] !== 'cancelled'): ?>
                    <form method="POST" action="order-details?id=<?php echo (int)$order_id; ?>" style="display: inline;"
                          data-confirm-message="Generate the GST invoice for this order? Invoice numbers are permanent and run in sequence.">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                        <input type="hidden" name="action" value="generate_invoice">
                        <button type="submit" class="admin-btn admin-btn--primary" title="Issue a GST tax invoice with the next invoice number">
                            <i class="bi bi-receipt"></i> <span>Generate Invoice</span>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- FLASH NOTIFICATIONS -->
        <?php if (!empty($flash_msg)): // Shown as a SweetAlert by admin.js, which renders it as HTML: escape twice ?>
            <div id="adminFlashMessage" hidden
                 data-message="<?php echo htmlspecialchars(htmlspecialchars($flash_msg)); ?>"
                 data-type="<?php echo $flash_type === 'error' ? 'error' : 'success'; ?>"></div>
        <?php endif; ?>

        <!-- KEY METRICS ROW -->
        <div class="admin-metrics-grid">
            <div class="admin-metric-card">
                <span class="admin-metric-card__label">Total Order Value</span>
                <div class="admin-metric-card__value">₹<?php echo number_format($order['total_amount'], 0); ?></div>
                <span class="admin-metric-card__sub">Inclusive of GST</span>
            </div>
            <div class="admin-metric-card">
                <span class="admin-metric-card__label">Items Count</span>
                <div class="admin-metric-card__value"><?php echo count($order_items); ?></div>
                <span class="admin-metric-card__sub"><?php echo (count($order_items) === 1) ? '1 Heritage drape' : count($order_items) . ' Heritage drapes'; ?></span>
            </div>
            <div class="admin-metric-card">
                <span class="admin-metric-card__label">Payment Gateway</span>
                <div class="admin-metric-card__value admin-metric-card__value--text"><?php echo htmlspecialchars($order['payment_method']); ?></div>
                <span class="admin-metric-card__sub admin-metric-card__sub--<?php echo ($order['payment_status'] === 'paid') ? 'green' : 'gold'; ?>">Status: <?php echo ucfirst($order['payment_status']); ?></span>
            </div>
            <div class="admin-metric-card">
                <span class="admin-metric-card__label">Delivery Destination</span>
                <div class="admin-metric-card__value admin-metric-card__value--text"><?php echo htmlspecialchars($order['shipping_city']); ?></div>
                <span class="admin-metric-card__sub"><?php echo htmlspecialchars($order['shipping_state']); ?> &bull; <?php echo htmlspecialchars($order['shipping_pincode']); ?></span>
            </div>
        </div>

        <!-- 2-COLUMN LAYOUT -->
        <div class="admin-product-layout">

            <!-- LEFT COLUMN: ITEMS & NOTES -->
            <div class="admin-product-layout__main">

                <!-- 01. ITEMIZED SAREES TABLE -->
                <div class="admin-form-card">
                    <div class="admin-form-card__header">
                        <div class="admin-form-label-row">
                            <div>
                                <h3 class="admin-form-card__title">Itemized Saree Purchases (<?php echo count($order_items); ?>)</h3>
                                <p class="admin-form-card__subtitle">Purchased garments, SKU codes, custom blouse options, and rates.</p>
                            </div>
                            <span class="admin-count-badge"><?php echo count($order_items); ?> Sarees</span>
                        </div>
                    </div>

                    <div class="admin-table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th class="admin-col-thumb">Item</th>
                                    <th>Saree Title &amp; SKU</th>
                                    <th>Customization</th>
                                    <th>Qty</th>
                                    <th>Unit Price</th>
                                    <th class="admin-text-right">Line Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($order_items as $item): 
                                    $item_img = !empty($item['product_image']) ? rk_admin_image_url($item['product_image']) : 'assets/images/placeholder.jpg';
                                ?>
                                <tr>
                                    <td class="admin-col-thumb">
                                        <img src="<?php echo htmlspecialchars($item_img); ?>" alt="<?php echo htmlspecialchars($item['product_title']); ?>" class="admin-cat-thumb" style="width: 40px; height: 50px; object-fit: cover; border-radius: 4px;">
                                    </td>
                                    <td>
                                        <div class="admin-user-info">
                                            <span class="admin-user-name">
                                                <?php if (!empty($item['product_id'])): ?>
                                                    <a href="../product-details?id=<?php echo (int)$item['product_id']; ?>" target="_blank" style="color: inherit; text-decoration: none; font-weight: 600;">
                                                        <?php echo htmlspecialchars($item['product_title']); ?> <i class="bi bi-box-arrow-up-right" style="font-size: 10.5px; opacity: 0.6; margin-left: 2px;"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <strong><?php echo htmlspecialchars($item['product_title']); ?></strong>
                                                <?php endif; ?>
                                            </span>
                                            <span class="admin-user-email">
                                                SKU: <strong><?php echo htmlspecialchars($item['product_sku'] ?: ('RK-SILK-' . $item['id'])); ?></strong>
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="admin-order-custom-meta">
                                            <div>Color: <strong><?php echo htmlspecialchars($item['color'] ?: 'Standard'); ?></strong></div>
                                            <div>Blouse: <strong><?php echo htmlspecialchars($item['blouse'] ?: 'Unstitched Included'); ?></strong></div>
                                            <div class="admin-order-custom-meta__perk"><i class="bi bi-check2"></i> Complimentary Fall &amp; Piku</div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="admin-cat-id-badge"><?php echo (int)$item['quantity']; ?></span>
                                    </td>
                                    <td>
                                        <span style="font-size: 13px; color: #475569; font-weight: 500;">₹<?php echo number_format($item['unit_price'], 0); ?></span>
                                    </td>
                                    <td class="admin-text-right">
                                        <strong style="color: #1a1a1a; font-size: 13.5px;">₹<?php echo number_format($item['total_price'], 0); ?></strong>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Financial Summary Box -->
                    <div class="admin-order-totals-card">
                        <div class="admin-order-totals-table">
                            <div class="admin-order-totals-row">
                                <span class="admin-order-totals-label">Subtotal</span>
                                <span class="admin-order-totals-val">₹<?php echo number_format($order['subtotal'], 0); ?></span>
                            </div>
                            <div class="admin-order-totals-row">
                                <span class="admin-order-totals-label">Shipping / Express Courier</span>
                                <span class="admin-order-totals-val admin-order-totals-val--free">Free (Complimentary)</span>
                            </div>
                            <?php if ((float)($order['discount_amount'] ?? 0) > 0): ?>
                            <div class="admin-order-totals-row">
                                <span class="admin-order-totals-label">Coupon <?php echo htmlspecialchars((string)$order['coupon_code']); ?></span>
                                <span class="admin-order-totals-val" style="color:#047857">− ₹<?php echo number_format((float)$order['discount_amount'], 2); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="admin-order-totals-row">
                                <span class="admin-order-totals-label">Taxes (GST)</span>
                                <span class="admin-order-totals-val">₹<?php echo number_format($order['tax_amount'], 0); ?></span>
                            </div>
                            <div class="admin-order-totals-row admin-order-totals-row--grand">
                                <span class="admin-order-totals-label">Total Payable</span>
                                <span class="admin-order-totals-val admin-order-totals-val--grand">₹<?php echo number_format($order['total_amount'], 0); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 02. ATELIER & CLIENT NOTES -->
                <div class="admin-form-card">
                    <div class="admin-form-card__header">
                        <h3 class="admin-form-card__title"><i class="bi bi-chat-left-text"></i> Atelier &amp; Client Instructions</h3>
                        <p class="admin-form-card__subtitle">Special requests, custom saree measurements, or delivery directives.</p>
                    </div>
                    <div class="admin-form-card__body">
                        <?php if (!empty($order['notes'])): ?>
                            <div class="admin-order-notes-box">
                                <?php echo nl2br(htmlspecialchars($order['notes'])); ?>
                            </div>
                        <?php else: ?>
                            <p class="admin-order-notes-empty">
                                <i class="bi bi-info-circle"></i> No special custom stitching or delivery notes were left for this order.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <!-- RIGHT COLUMN: STATUS, CUSTOMER, SHIPPING, ACTIONS -->
            <div class="admin-product-layout__side">

                <!-- 00. PAYMENT & REFUNDS CARD -->
                <?php
                $rf_sum  = rk_refund_summary($pdo, $order);
                $rf_rows = rk_refund_rows($pdo, $order_id);
                // Not through Cashfree: name the method the order recorded (COD, or a manual/older UPI payment)
                $rf_other_label = $rf_sum['other_method'] === 'cashfree' ? 'Online (Cashfree)'
                    : (trim(preg_replace('/^Wallet\s*\+\s*/i', '', (string)$order['payment_method'])) ?: 'Other payment');
                $rf_can_cancel = !in_array($order['status'], ['cancelled', 'rto', 'delivered'], true);
                $rf_wallet_back = $rf_sum['wallet_paid'] - $rf_sum['wallet_returned'];
                ?>
                <div class="admin-form-card rk-refund-card" id="refunds">
                    <div class="admin-form-card__header">
                        <h3 class="admin-form-card__title">Payment &amp; Refunds</h3>
                        <p class="admin-form-card__subtitle">Money goes back the way it came in.</p>
                    </div>
                    <div class="admin-form-card__body">
                        <dl class="rk-pay-split">
                            <div><dt><i class="bi bi-wallet2"></i> Wallet</dt><dd>₹<?php echo rk_wallet_money($rf_sum['wallet_paid']); ?></dd></div>
                            <div><dt><i class="bi bi-credit-card"></i> <?php echo htmlspecialchars($rf_other_label); ?></dt>
                                <dd>₹<?php echo number_format(rk_wallet_due($order), 2); ?><?php if ($rf_sum['other_paid'] === 0 && rk_wallet_due($order) > 0): ?> <small>not received</small><?php endif; ?></dd></div>
                            <?php if ($rf_sum['wallet_returned'] > 0): ?>
                                <div class="is-back"><dt><i class="bi bi-arrow-counterclockwise"></i> Back to wallet</dt><dd>₹<?php echo rk_wallet_money($rf_sum['wallet_returned']); ?></dd></div>
                            <?php endif; ?>
                            <?php if ($rf_sum['other_refunded'] > 0): ?>
                                <div class="is-back"><dt><i class="bi bi-arrow-counterclockwise"></i> Refunded (other)</dt><dd>₹<?php echo rk_wallet_money($rf_sum['other_refunded']); ?></dd></div>
                            <?php endif; ?>
                        </dl>

                        <?php foreach ($rf_rows as $rf): $rf_st = strtolower($rf['status']); ?>
                            <div class="rk-refund-row">
                                <div>
                                    <strong>₹<?php echo rk_wallet_money((int)$rf['amount_paise']); ?></strong>
                                    → <?php echo match ($rf['method']) { 'cashfree' => 'Original payment', 'bank' => 'Bank account', default => 'Wallet' }; ?>
                                    <span class="rk-refund-badge rk-refund-badge--<?php echo htmlspecialchars($rf_st); ?>"><?php echo htmlspecialchars(ucfirst($rf_st)); ?></span>
                                    <small><?php echo htmlspecialchars(date('d M Y, h:i A', strtotime($rf['created_at'])) . ' · ' . $rf['note']); ?></small>
                                    <?php if ($rf['status_message']): ?><small><?php echo htmlspecialchars($rf['status_message']); ?></small><?php endif; ?>
                                </div>
                                <?php if ($rf['method'] === 'cashfree' && in_array($rf['status'], ['PENDING', 'ONHOLD'], true)): ?>
                                    <form method="post" action="order-details?id=<?php echo $order_id; ?>#refunds">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                        <input type="hidden" name="action" value="sync_refund">
                                        <input type="hidden" name="refund_id" value="<?php echo htmlspecialchars($rf['refund_id']); ?>">
                                        <button type="submit" class="admin-btn admin-btn--secondary admin-btn--sm">Check status</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>

                        <?php if (function_exists('rk_mobile_admin_bank_panel')) rk_mobile_admin_bank_panel($pdo, $order, $rf_sum, $csrf_token); ?>
                        <?php if ($rf_sum['other_refundable'] > 0 || ($rf_can_cancel)): ?>
                        <form method="post" action="order-details?id=<?php echo $order_id; ?>#refunds" class="rk-refund-form" id="refundForm"
                              data-wallet-back="<?php echo $rf_can_cancel ? number_format($rf_wallet_back / 100, 2, '.', '') : '0'; ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="action" value="refund_order">

                            <?php if ($rf_can_cancel): ?>
                                <label class="rk-check"><input type="checkbox" name="cancel_order" value="1" checked>
                                    <span><strong>Cancel this order</strong>
                                    <small>Restocks tracked items<?php echo $rf_wallet_back > 0 ? ' and returns ₹' . rk_wallet_money($rf_wallet_back) . ' to the wallet' : ''; ?>.</small></span></label>
                            <?php endif; ?>

                            <?php if ($rf_sum['other_refundable'] > 0): ?>
                                <span class="admin-form-label">Refund ₹<?php echo rk_wallet_money($rf_sum['other_refundable']); ?> paid by <?php echo htmlspecialchars($rf_other_label); ?> to</span>
                                <div class="rk-refund-methods">
                                    <?php if ($rf_sum['other_method'] === 'cashfree'): ?>
                                        <label><input type="radio" name="refund_method" value="original" checked>
                                            <span><i class="bi bi-bank"></i> Original payment<small>Same UPI / card / bank via Cashfree</small></span></label>
                                    <?php endif; ?>
                                    <label><input type="radio" name="refund_method" value="wallet" <?php echo $rf_sum['other_method'] !== 'cashfree' ? 'checked' : ''; ?>>
                                        <span><i class="bi bi-wallet2"></i> Customer wallet<small>Instant store credit</small></span></label>
                                </div>
                                <div class="admin-form-group">
                                    <label class="admin-form-label" for="refundAmount">Amount (₹)</label>
                                    <input class="admin-form-input" type="number" id="refundAmount" name="refund_amount" min="0" step="0.01"
                                           max="<?php echo number_format($rf_sum['other_refundable'] / 100, 2, '.', ''); ?>" value="<?php echo number_format($rf_sum['other_refundable'] / 100, 2, '.', ''); ?>">
                                </div>
                            <?php else: ?>
                                <input type="hidden" name="refund_method" value="wallet"><input type="hidden" name="refund_amount" value="0">
                            <?php endif; ?>
                            <div class="admin-form-group">
                                <label class="admin-form-label" for="refundNote">Reason</label>
                                <input class="admin-form-input" id="refundNote" name="refund_note" maxlength="255" required placeholder="e.g. Customer cancelled, item out of stock">
                            </div>
                            <button type="submit" class="admin-btn admin-btn--danger" style="width:100%">
                                <i class="bi bi-arrow-counterclockwise"></i>
                                <span><?php echo $rf_can_cancel ? ($rf_sum['other_refundable'] > 0 ? 'Cancel & Refund' : 'Cancel order') : 'Refund'; ?></span>
                            </button>
                        </form>
                        <script>
                        // Confirmation popup listing where each part of the money goes
                        (function () {
                            var f = document.getElementById('refundForm'), ok = false;
                            if (!f) return;
                            f.addEventListener('submit', function (e) {
                                if (ok || !window.rkSwal) return;
                                e.preventDefault();
                                var cancel = f.cancel_order && f.cancel_order.checked;
                                var wb = cancel ? parseFloat(f.getAttribute('data-wallet-back')) || 0 : 0;
                                var amt = f.refund_amount ? parseFloat(f.refund_amount.value) || 0 : 0;
                                var m = f.querySelector('input[name=refund_method]:checked');
                                var lines = [];
                                if (cancel) lines.push('The order will be cancelled and tracked stock restored.');
                                if (wb > 0) lines.push('₹' + wb.toFixed(2) + ' back to the customer\'s wallet.');
                                if (amt > 0) lines.push('₹' + amt.toFixed(2) + (m && m.value === 'original' ? ' refunded to the original payment method via Cashfree.' : ' credited to the customer\'s wallet.'));
                                if (!lines.length) { window.rkSwal({ icon: 'warning', title: 'Nothing selected', text: 'Tick "Cancel this order" or enter a refund amount.' }); return; }
                                window.rkSwal({ icon: 'warning', tone: 'danger', title: cancel ? 'Cancel & refund?' : 'Refund?',
                                    html: lines.map(function (l) { return '<div style="text-align:left;margin:4px 0">• ' + l.replace(/</g, '&lt;') + '</div>'; }).join(''),
                                    showCancelButton: true, confirmButtonText: 'Yes, go ahead', cancelButtonText: 'Back' })
                                    .then(function (r) { if (r.isConfirmed) { ok = true; f.requestSubmit(); } });
                            });
                        }());
                        </script>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 01. STATUS CONTROLLER CARD -->
                <div class="admin-form-card">
                    <div class="admin-form-card__header">
                        <h3 class="admin-form-card__title"><i class="bi bi-sliders"></i> Fulfillment &amp; Status</h3>
                        <p class="admin-form-card__subtitle">Update lifecycle stage and payment</p>
                    </div>
                    <div class="admin-form-card__body">
                        <form method="POST" action="order-details?id=<?php echo (int)$order['id']; ?>" class="admin-form-group">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="action" value="update_preorder">
                            <label class="admin-form-label"><input type="checkbox" name="is_preorder" value="1" <?php echo !empty($order['is_preorder']) ? 'checked' : ''; ?>> This is a pre-order</label>
                            <p class="admin-form-hint">Use for items booked before they are ready for dispatch.</p>
                            <button class="admin-btn admin-btn--secondary admin-btn--sm" type="submit">Save pre-order classification</button>
                        </form>
                        <form method="POST" action="order-details?id=<?php echo (int)$order['id']; ?>" class="admin-form-group">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="action" value="update_status">
                            
                            <label class="admin-form-label" for="orderFulfillmentStatus">Fulfillment Status</label>
                            <select id="orderFulfillmentStatus" name="status" class="admin-order-status-select admin-order-status-select--<?php echo htmlspecialchars($order['status']); ?>" style="width: 100%; height: 32px;" onchange="this.form.submit()" title="Change fulfillment status">
                                <?php foreach (RK_ORDER_STATUSES as $s_val => $s_label): ?>
                                    <option value="<?php echo $s_val; ?>" <?php echo $order['status'] === $s_val ? 'selected' : ''; ?>><?php echo htmlspecialchars($s_label); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="admin-text-muted" style="font-size: 11px; margin-top: 4px; display: block;">Instant update on selection.</small>
                        </form>

                        <form method="POST" action="order-details?id=<?php echo (int)$order['id']; ?>" class="admin-form-group" style="margin-top: 14px; margin-bottom: 0;">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="action" value="update_payment_status">
                            
                            <label class="admin-form-label" for="orderPaymentStatus">Payment Status</label>
                            <select id="orderPaymentStatus" name="payment_status" class="admin-form-select" style="height: 32px; font-size: 12.5px;" onchange="this.form.submit()" title="Change payment status">
                                <option value="pending" <?php echo ($order['payment_status'] === 'pending') ? 'selected' : ''; ?>>Payment Pending</option>
                                <option value="paid" <?php echo ($order['payment_status'] === 'paid') ? 'selected' : ''; ?>>Paid / Captured</option>
                                <option value="refunded" <?php echo ($order['payment_status'] === 'refunded') ? 'selected' : ''; ?>>Refunded</option>
                                <option value="failed" <?php echo ($order['payment_status'] === 'failed') ? 'selected' : ''; ?>>Failed / Declined</option>
                            </select>
                        </form>
                    </div>
                </div>

                <!-- 02. CUSTOMER DETAILS CARD -->
                <div class="admin-form-card">
                    <div class="admin-form-card__header">
                        <h3 class="admin-form-card__title"><i class="bi bi-person"></i> Customer Information</h3>
                        <p class="admin-form-card__subtitle">Purchaser identity &amp; membership</p>
                    </div>
                    <div class="admin-form-card__body">
                        <div class="admin-user-cell" style="margin-bottom: 12px;">
                            <div class="admin-user-initials" style="width: 38px; height: 38px; font-size: 13px;">
                                <?php echo strtoupper(substr($order['customer_name'], 0, 2)); ?>
                            </div>
                            <div class="admin-user-info">
                                <div class="admin-user-name" style="font-size: 13.5px; font-weight: 600;">
                                    <?php echo htmlspecialchars($order['customer_name']); ?>
                                </div>
                                <div class="admin-user-email">
                                    <?php if ($customer_account): ?>
                                        <span class="admin-pill admin-pill--done" style="padding: 1px 7px; font-size: 10px;">Registered Member</span>
                                    <?php else: ?>
                                        <span class="admin-pill admin-pill--todo" style="padding: 1px 7px; font-size: 10px;">Guest Checkout</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="admin-profile-card__divider"></div>

                        <div class="admin-profile-card__meta">
                            <div class="admin-profile-card__row">
                                <span class="admin-profile-card__label">Email</span>
                                <span class="admin-profile-card__val" style="font-size: 12px; max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($order['customer_email']); ?>">
                                    <?php echo htmlspecialchars($order['customer_email']); ?>
                                </span>
                            </div>
                            <div class="admin-profile-card__row">
                                <span class="admin-profile-card__label">Mobile</span>
                                <span class="admin-profile-card__val" style="font-size: 12px;">
                                    <?php echo htmlspecialchars($order['customer_phone']); ?>
                                </span>
                            </div>
                            <?php if ($customer_account): ?>
                            <div class="admin-profile-card__row">
                                <span class="admin-profile-card__label">Account ID</span>
                                <span class="admin-cat-id-badge">#<?php echo (int)$customer_account['id']; ?></span>
                            </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($customer_account): ?>
                            <div style="margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--admin-border-light);">
                                <a href="customer-profile?id=<?php echo (int)$customer_account['id']; ?>" class="admin-btn admin-btn--secondary admin-btn--sm" style="width: 100%; justify-content: center;">
                                    <i class="bi bi-person-badge"></i> <span>View Customer Profile</span>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 03. SHIPPING DESTINATION CARD -->
                <div class="admin-form-card">
                    <div class="admin-form-card__header">
                        <h3 class="admin-form-card__title"><i class="bi bi-geo-alt"></i> Shipping Destination</h3>
                        <p class="admin-form-card__subtitle">Courier recipient &amp; dispatch address</p>
                    </div>
                    <div class="admin-form-card__body">
                        <div class="admin-profile-card__meta">
                            <div class="admin-profile-card__row">
                                <span class="admin-profile-card__label">Recipient</span>
                                <span class="admin-profile-card__val"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                            </div>
                            <div class="admin-profile-card__row" style="align-items: flex-start;">
                                <span class="admin-profile-card__label" style="margin-top: 2px;">Street</span>
                                <span class="admin-profile-card__val" style="text-align: right; max-width: 180px; font-size: 12px; line-height: 1.4;"><?php echo htmlspecialchars($order['shipping_street']); ?></span>
                            </div>
                            <div class="admin-profile-card__row">
                                <span class="admin-profile-card__label">City / State</span>
                                <span class="admin-profile-card__val" style="font-size: 12px; text-align: right;"><?php echo htmlspecialchars($order['shipping_city']); ?>, <?php echo htmlspecialchars($order['shipping_state']); ?></span>
                            </div>
                            <div class="admin-profile-card__row">
                                <span class="admin-profile-card__label">PIN Code</span>
                                <span class="admin-cat-id-badge"><?php echo htmlspecialchars($order['shipping_pincode']); ?></span>
                            </div>
                            <div class="admin-profile-card__row">
                                <span class="admin-profile-card__label">Phone</span>
                                <span class="admin-profile-card__val" style="font-size: 12px;"><?php echo htmlspecialchars($order['customer_phone']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 04. DANGER ZONE -->
                <div class="admin-form-card" style="border-color: #fca5a5;">
                    <div class="admin-form-card__header" style="background-color: #fff5f5; border-bottom-color: #fed7d7;">
                        <h3 class="admin-form-card__title" style="color: #dc2626;"><i class="bi bi-exclamation-triangle"></i> Void / Remove Order</h3>
                        <p class="admin-form-card__subtitle" style="color: #b91c1c;">Permanently delete this order record</p>
                    </div>
                    <div class="admin-form-card__body">
                        <p class="admin-text-muted" style="font-size: 11.5px; margin: 0 0 12px; line-height: 1.5;">
                            Permanently delete order #<?php echo htmlspecialchars($order['order_number']); ?> and remove itemized history.
                        </p>
                        <form method="POST" action="order-details?id=<?php echo (int)$order['id']; ?>" data-confirm-message="Permanently delete order #<?php echo htmlspecialchars($order['order_number'], ENT_QUOTES); ?>? This cannot be undone.">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="action" value="delete_order">
                            <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm" style="width: 100%; justify-content: center;">
                                <i class="bi bi-trash"></i> <span>Delete Order</span>
                            </button>
                        </form>
                    </div>
                </div>

            </div>

        </div>


    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
