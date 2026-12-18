<?php
/**
 * RK ADMIN — DEDICATED CUSTOMER PROFILE & ACCOUNT DETAILS
 * 
 * Inspect and manage comprehensive customer details including:
 * - Personal & Contact Information
 * - Membership Tier & Loyalty Points
 * - Account Status (Active / Blocked / Inactive)
 * - Saved Delivery Addresses
 * - Active Shopping Bag Items
 * - Saved Wishlist Items
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

$customer_id = (int)($_GET['id'] ?? ($_POST['customer_id'] ?? 0));
if ($customer_id <= 0) {
    $_SESSION['flash_msg']  = 'Invalid customer ID.';
    $_SESSION['flash_type'] = 'error';
    header('Location: customers');
    exit;
}

// Fetch Customer Record
$cust_stmt = $pdo->prepare("SELECT * FROM `customers` WHERE `id` = :id LIMIT 1");
$cust_stmt->execute([':id' => $customer_id]);
$customer = $cust_stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    $_SESSION['flash_msg']  = 'Customer not found or already deleted.';
    $_SESSION['flash_type'] = 'error';
    header('Location: customers');
    exit;
}

$form_errors = [];
$success_msg = '';

// Handle POST Actions
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $form_errors[] = 'Security token expired. Please reload and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_profile') {
            $full_name       = trim($_POST['full_name'] ?? '');
            $email           = trim($_POST['email'] ?? '');
            $phone           = trim($_POST['phone'] ?? '');
            $gender          = trim($_POST['gender'] ?? '');
            $dob             = trim($_POST['dob'] ?? '');
            $city            = trim($_POST['city'] ?? '');
            $state           = trim($_POST['state'] ?? '');
            $preferred_weave = trim($_POST['preferred_weave'] ?? '');
            $status          = trim($_POST['status'] ?? 'active');

            if ($full_name === '') {
                $form_errors[] = 'Full name is required.';
            }

            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $form_errors[] = 'A valid email address is required.';
            } else {
                $chk_email = $pdo->prepare("SELECT `id` FROM `customers` WHERE `email` = :email AND `id` != :id LIMIT 1");
                $chk_email->execute([':email' => $email, ':id' => $customer_id]);
                if ($chk_email->fetch()) {
                    $form_errors[] = 'This email address is already assigned to another customer.';
                }
            }

            if ($phone === '') {
                $form_errors[] = 'Mobile phone number is required.';
            } else {
                $chk_phone = $pdo->prepare("SELECT `id` FROM `customers` WHERE `phone` = :phone AND `id` != :id LIMIT 1");
                $chk_phone->execute([':phone' => $phone, ':id' => $customer_id]);
                if ($chk_phone->fetch()) {
                    $form_errors[] = 'This mobile number is already assigned to another customer.';
                }
            }

            if (!in_array($status, ['active', 'inactive', 'blocked'], true)) {
                $status = 'active';
            }

            $dob_val = !empty($dob) ? date('Y-m-d', strtotime($dob)) : null;

            if (empty($form_errors)) {
                $upd = $pdo->prepare("
                    UPDATE `customers` SET
                        `full_name`       = :full_name,
                        `email`           = :email,
                        `phone`           = :phone,
                        `gender`          = :gender,
                        `dob`             = :dob,
                        `city`            = :city,
                        `state`           = :state,
                        `preferred_weave` = :weave,
                        `status`          = :status,
                        `updated_at`      = NOW()
                    WHERE `id` = :id
                ");

                $upd->execute([
                    ':full_name'  => $full_name,
                    ':email'      => $email,
                    ':phone'      => $phone,
                    ':gender'     => $gender ?: null,
                    ':dob'        => $dob_val,
                    ':city'       => $city ?: null,
                    ':state'      => $state ?: null,
                    ':weave'      => $preferred_weave ?: null,
                    ':status'     => $status,
                    ':id'         => $customer_id
                ]);

                $success_msg = 'Customer profile updated successfully.';

                // Refresh customer row
                $cust_stmt->execute([':id' => $customer_id]);
                $customer = $cust_stmt->fetch(PDO::FETCH_ASSOC);
            }
        } elseif ($action === 'delete_customer') {
            $del = $pdo->prepare("DELETE FROM `customers` WHERE `id` = :id");
            $del->execute([':id' => $customer_id]);

            $_SESSION['flash_msg']  = 'Customer "' . $customer['full_name'] . '" and all associated data deleted.';
            $_SESSION['flash_type'] = 'success';
            header('Location: customers');
            exit;
        } elseif ($action === 'delete_address') {
            $addr_id = (int)($_POST['address_id'] ?? 0);
            if ($addr_id > 0) {
                $del_addr = $pdo->prepare("DELETE FROM `customer_addresses` WHERE `id` = :aid AND `customer_id` = :cid");
                $del_addr->execute([':aid' => $addr_id, ':cid' => $customer_id]);
                $success_msg = 'Delivery address removed successfully.';
            }
        }
    }
}

// Fetch Saved Delivery Addresses
$addr_stmt = $pdo->prepare("SELECT * FROM `customer_addresses` WHERE `customer_id` = :cid ORDER BY `is_default` DESC, `id` ASC");
$addr_stmt->execute([':cid' => $customer_id]);
$addresses = $addr_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Active Cart Items
$cart_stmt = $pdo->prepare("
    SELECT 
        cc.*, 
        p.title AS product_title, 
        p.sku AS product_sku, 
        p.price AS regular_price, 
        p.sale_price, 
        COALESCE(p.primary_image, (SELECT pi.image_path FROM `product_images` pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.id ASC LIMIT 1)) AS product_image
    FROM `customer_cart` cc
    LEFT JOIN `products` p ON p.id = cc.product_id
    WHERE cc.customer_id = :cid
    ORDER BY cc.id DESC
");
$cart_stmt->execute([':cid' => $customer_id]);
$cart_items = $cart_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Wishlist Items
$wish_stmt = $pdo->prepare("
    SELECT 
        cw.*, 
        p.title AS product_title, 
        p.sku AS product_sku, 
        p.price AS regular_price, 
        p.sale_price, 
        p.stock_status,
        COALESCE(p.primary_image, (SELECT pi.image_path FROM `product_images` pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.id ASC LIMIT 1)) AS product_image
    FROM `customer_wishlist` cw
    LEFT JOIN `products` p ON p.id = cw.product_id
    WHERE cw.customer_id = :cid
    ORDER BY cw.id DESC
");
$wish_stmt->execute([':cid' => $customer_id]);
$wishlist_items = $wish_stmt->fetchAll(PDO::FETCH_ASSOC);

if (file_exists(__DIR__ . '/../includes/products-data.php')) {
    require_once __DIR__ . '/../includes/products-data.php';
}

// Fetch Customer Orders
$orders_stmt = $pdo->prepare("
    SELECT 
        o.*,
        (SELECT COUNT(*) FROM `order_items` oi WHERE oi.order_id = o.id) AS item_count,
        (SELECT oi.product_image FROM `order_items` oi WHERE oi.order_id = o.id AND oi.product_image IS NOT NULL LIMIT 1) AS sample_image
    FROM `orders` o
    WHERE o.customer_id = :cid
    ORDER BY o.id DESC
");
$orders_stmt->execute([':cid' => $customer_id]);
$customer_orders = $orders_stmt->fetchAll(PDO::FETCH_ASSOC);

// Wallet: balance and every credit/debit for this customer
require_once __DIR__ . '/../includes/wallet.php';
$wallet_balance_paise = rk_wallet_balance($pdo, $customer_id);
$wallet_stmt = $pdo->prepare("
    SELECT l.*, a.name AS admin_name, o.order_number
    FROM `wallet_ledger` l
    LEFT JOIN `admin_users` a ON a.id = l.admin_id
    LEFT JOIN `orders` o ON o.id = l.order_id
    WHERE l.customer_id = :cid
    ORDER BY l.id DESC
    LIMIT 200
");
$wallet_stmt->execute([':cid' => $customer_id]);
$wallet_rows = $wallet_stmt->fetchAll(PDO::FETCH_ASSOC);
$wallet_kinds = ['admin_credit' => 'Added by admin', 'admin_debit' => 'Deducted by admin', 'order_payment' => 'Order payment', 'order_refund' => 'Order refund'];

$admin_page  = 'customer-profile';
$admin_title = 'Customer Profile: ' . htmlspecialchars($customer['full_name']);
$csrf_token  = get_csrf_token();
$initials    = strtoupper(substr($customer['full_name'], 0, 1));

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
                    <a href="customers" class="admin-back-link">Customers</a>
                    <span class="admin-breadcrumb-sep">/</span>
                    <span class="admin-breadcrumb-current"><?php echo htmlspecialchars($customer['full_name']); ?></span>
                </div>
                <h2 class="admin-page-header__title"><?php echo htmlspecialchars($customer['full_name']); ?></h2>
                <p class="admin-page-header__subtitle">
                    Registered on <?php echo date('d M Y', strtotime($customer['created_at'])); ?> &bull; 
                    Status: <strong><?php echo ucfirst($customer['status']); ?></strong>
                </p>
            </div>
            <div class="admin-page-header__actions">
                <a href="customers" class="admin-btn admin-btn--secondary">
                    <i class="bi bi-arrow-left"></i>
                    <span>Back to Customers</span>
                </a>
                <button type="submit" form="customerProfileForm" class="admin-btn admin-btn--primary">
                    <i class="bi bi-check2"></i>
                    <span>Save Changes</span>
                </button>
            </div>
        </div>

        <!-- NOTIFICATIONS -->
        <?php if (!empty($success_msg)): ?>
            <div class="admin-form-alert admin-form-alert--success" role="alert">
                <div class="admin-form-alert__icon">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
                <div class="admin-form-alert__content">
                    <h4 class="admin-form-alert__title"><?php echo htmlspecialchars($success_msg); ?></h4>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($form_errors)): ?>
            <div class="admin-form-alert admin-form-alert--error" role="alert">
                <div class="admin-form-alert__icon">
                    <i class="bi bi-exclamation-circle-fill"></i>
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

        <!-- PROFILE FORM WRAPPER -->
        <form id="customerProfileForm" method="POST" action="customer-profile?id=<?php echo (int)$customer_id; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" value="update_profile">
            <input type="hidden" name="customer_id" value="<?php echo (int)$customer_id; ?>">
        </form>

        <!-- TWO-COLUMN EDIT LAYOUT -->
        <div class="admin-product-layout">

            <!-- ==============================================================
                 LEFT COLUMN: MAIN CUSTOMER DATA & ACTIVITY
                 ============================================================== -->
            <div class="admin-product-layout__main">

                <!-- CARD 1: PERSONAL & CONTACT INFORMATION -->
                <div class="admin-form-card">
                    <div class="admin-form-card__header">
                        <h3 class="admin-form-card__title">Personal &amp; Contact Details</h3>
                        <p class="admin-form-card__subtitle">Essential shopper credentials, phone, date of birth, and location.</p>
                    </div>
                    <div class="admin-form-card__body">
                        <div class="admin-form-grid-2">
                            <div class="admin-form-group">
                                <label class="admin-form-label" for="custFullName">
                                    Full Name <span class="req">*</span>
                                </label>
                                <input type="text" 
                                       id="custFullName" 
                                       name="full_name" 
                                       form="customerProfileForm"
                                       class="admin-form-input" 
                                       value="<?php echo htmlspecialchars($customer['full_name']); ?>" 
                                       required>
                            </div>

                            <div class="admin-form-group">
                                <label class="admin-form-label" for="custEmail">
                                    Email Address <span class="req">*</span>
                                </label>
                                <input type="email" 
                                       id="custEmail" 
                                       name="email" 
                                       form="customerProfileForm"
                                       class="admin-form-input" 
                                       value="<?php echo htmlspecialchars($customer['email']); ?>" 
                                       required>
                            </div>

                            <div class="admin-form-group">
                                <label class="admin-form-label" for="custPhone">
                                    Mobile Phone Number <span class="req">*</span>
                                </label>
                                <input type="text" 
                                       id="custPhone" 
                                       name="phone" 
                                       form="customerProfileForm"
                                       class="admin-form-input" 
                                       value="<?php echo htmlspecialchars($customer['phone']); ?>" 
                                       required>
                            </div>

                            <div class="admin-form-group">
                                <label class="admin-form-label" for="custGender">
                                    Gender
                                </label>
                                <select id="custGender" name="gender" form="customerProfileForm" class="admin-form-select">
                                    <option value="">Select Gender</option>
                                    <option value="Female" <?php echo ($customer['gender'] === 'Female') ? 'selected' : ''; ?>>Female</option>
                                    <option value="Male" <?php echo ($customer['gender'] === 'Male') ? 'selected' : ''; ?>>Male</option>
                                    <option value="Non-binary" <?php echo ($customer['gender'] === 'Non-binary') ? 'selected' : ''; ?>>Non-binary</option>
                                    <option value="Prefer not to say" <?php echo ($customer['gender'] === 'Prefer not to say') ? 'selected' : ''; ?>>Prefer not to say</option>
                                </select>
                            </div>

                            <div class="admin-form-group">
                                <label class="admin-form-label" for="custDob">
                                    Date of Birth
                                </label>
                                <input type="date" 
                                       id="custDob" 
                                       name="dob" 
                                       form="customerProfileForm"
                                       class="admin-form-input" 
                                       value="<?php echo !empty($customer['dob']) ? htmlspecialchars($customer['dob']) : ''; ?>">
                            </div>

                            <div class="admin-form-group">
                                <label class="admin-form-label" for="custCity">
                                    City
                                </label>
                                <input type="text" 
                                       id="custCity" 
                                       name="city" 
                                       form="customerProfileForm"
                                       class="admin-form-input" 
                                       value="<?php echo htmlspecialchars($customer['city'] ?? ''); ?>"
                                       placeholder="e.g. Kota">
                            </div>

                            <div class="admin-form-group">
                                <label class="admin-form-label" for="custState">
                                    State
                                </label>
                                <input type="text" 
                                       id="custState" 
                                       name="state" 
                                       form="customerProfileForm"
                                       class="admin-form-input" 
                                       value="<?php echo htmlspecialchars($customer['state'] ?? ''); ?>"
                                       placeholder="e.g. Rajasthan">
                            </div>

                            <div class="admin-form-group">
                                <label class="admin-form-label" for="custWeave">
                                    Preferred Weaves &amp; Crafts
                                </label>
                                <input type="text" 
                                       id="custWeave" 
                                       name="preferred_weave" 
                                       form="customerProfileForm"
                                       class="admin-form-input" 
                                       value="<?php echo htmlspecialchars($customer['preferred_weave'] ?? ''); ?>"
                                       placeholder="e.g. Kanjivaram Pure Silk, Banarasi Brocade">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CARD 1.5: WALLET -->
                <div class="admin-form-card" id="wallet">
                    <div class="admin-form-card__header">
                        <div class="admin-form-label-row">
                            <div>
                                <h3 class="admin-form-card__title">Wallet</h3>
                                <p class="admin-form-card__subtitle">Store credit balance and every credit and debit.</p>
                            </div>
                            <?php if (rk_admin_can_page('wallet')): ?>
                                <a href="wallet?customer_id=<?php echo (int)$customer_id; ?>" class="admin-btn admin-btn--secondary admin-btn--sm">
                                    <i class="bi bi-wallet2"></i>
                                    <span>Add / Deduct</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="admin-form-card__body">
                        <div class="rk-wallet-balance">
                            <span class="rk-wallet-balance__label">Available balance</span>
                            <strong class="rk-wallet-balance__value">₹<?php echo rk_wallet_money($wallet_balance_paise); ?></strong>
                        </div>
                        <?php if (empty($wallet_rows)): ?>
                            <p class="admin-form-empty-hint">No wallet transactions yet.</p>
                        <?php else: ?>
                            <div class="admin-table-responsive">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Type</th>
                                            <th>Amount</th>
                                            <th>Balance after</th>
                                            <th>Order</th>
                                            <th>Reason</th>
                                            <th>By</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($wallet_rows as $wr): $w_amt = (int)$wr['amount_paise']; ?>
                                            <tr>
                                                <td><span class="admin-user-email"><?php echo date('d M Y, h:i A', strtotime($wr['created_at'])); ?></span></td>
                                                <td><?php echo htmlspecialchars($wallet_kinds[$wr['kind']] ?? $wr['kind']); ?></td>
                                                <td><strong class="rk-wallet-amt <?php echo $w_amt < 0 ? 'is-debit' : 'is-credit'; ?>"><?php echo $w_amt < 0 ? '−' : '+'; ?> ₹<?php echo rk_wallet_money(abs($w_amt)); ?></strong></td>
                                                <td>₹<?php echo rk_wallet_money((int)$wr['balance_paise']); ?></td>
                                                <td>
                                                    <?php if ($wr['order_id']): ?>
                                                        <a href="order-details?id=<?php echo (int)$wr['order_id']; ?>">#<?php echo htmlspecialchars($wr['order_number'] ?? $wr['order_id']); ?></a>
                                                    <?php else: ?>—<?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($wr['note']); ?></td>
                                                <td><?php echo htmlspecialchars($wr['admin_name'] ?? 'System'); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- CARD 2: ORDER HISTORY -->
                <div class="admin-form-card">
                    <div class="admin-form-card__header">
                        <div class="admin-form-label-row">
                            <div>
                                <h3 class="admin-form-card__title">Order History (<?php echo count($customer_orders); ?>)</h3>
                                <p class="admin-form-card__subtitle">Purchases and fulfillment tracking for this customer.</p>
                            </div>
                            <span class="admin-count-badge"><?php echo count($customer_orders); ?> Orders</span>
                        </div>
                    </div>
                    <div class="admin-form-card__body">
                        <?php if (empty($customer_orders)): ?>
                            <div class="admin-table-empty">
                                <div class="admin-table-empty__icon">
                                    <i class="bi bi-box-seam"></i>
                                </div>
                                <h4 class="admin-table-empty__title">No Orders Yet</h4>
                                <p class="admin-table-empty__desc">Customer has not placed any saree orders so far.</p>
                            </div>
                        <?php else: ?>
                            <div class="admin-table-responsive">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th>#Order</th>
                                            <th>Date</th>
                                            <th>Sarees</th>
                                            <th>Total</th>
                                            <th>Payment</th>
                                            <th>Status</th>
                                            <th class="admin-col-actions admin-text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($customer_orders as $cord): 
                                            $c_sample_img = !empty($cord['sample_image']) ? rk_admin_image_url($cord['sample_image']) : 'assets/img/placeholder.jpg';
                                        ?>
                                            <tr>
                                                <td>
                                                    <span class="admin-order-num-badge">#<?php echo htmlspecialchars($cord['order_number']); ?></span>
                                                </td>
                                                <td>
                                                    <span class="admin-user-email"><?php echo date('d M Y', strtotime($cord['created_at'])); ?></span>
                                                </td>
                                                <td>
                                                    <div class="admin-category-cell">
                                                        <img src="<?php echo htmlspecialchars($c_sample_img); ?>" alt="" class="admin-cat-thumb">
                                                        <span class="admin-text-body"><?php echo (int)$cord['item_count']; ?> <?php echo ((int)$cord['item_count'] === 1) ? 'Saree' : 'Sarees'; ?></span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <strong>₹<?php echo number_format($cord['total_amount'], 0); ?></strong>
                                                </td>
                                                <td>
                                                    <span class="admin-user-name"><?php echo htmlspecialchars($cord['payment_method']); ?></span>
                                                </td>
                                                <td>
                                                    <span class="admin-order-status-badge admin-order-status-badge--<?php echo htmlspecialchars($cord['status']); ?>">
                                                        <?php require_once dirname(__DIR__) . '/includes/order-status.php'; echo htmlspecialchars(rk_order_status_label($cord['status'])); ?>
                                                    </span>
                                                </td>
                                                <td class="admin-col-actions admin-text-right">
                                                    <a href="order-details?id=<?php echo (int)$cord['id']; ?>" class="admin-btn admin-btn--secondary admin-btn--sm" title="View Full Order Details">
                                                        <i class="bi bi-eye"></i>
                                                        <span>View Details</span>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- CARD 3: SAVED DELIVERY ADDRESSES -->
                <div class="admin-form-card">
                    <div class="admin-form-card__header">
                        <div class="admin-form-label-row">
                            <div>
                                <h3 class="admin-form-card__title">Saved Delivery Addresses (<?php echo count($addresses); ?>)</h3>
                                <p class="admin-form-card__subtitle">Registered delivery destinations saved in customer address book.</p>
                            </div>
                            <span class="admin-count-badge"><?php echo count($addresses); ?> Saved</span>
                        </div>
                    </div>
                    <div class="admin-form-card__body">
                        <?php if (empty($addresses)): ?>
                            <div class="admin-table-empty">
                                <div class="admin-table-empty__icon">
                                    <i class="bi bi-geo-alt"></i>
                                </div>
                                <h4 class="admin-table-empty__title">No Delivery Addresses</h4>
                                <p class="admin-table-empty__desc">This customer has not registered any delivery addresses yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="admin-table-responsive">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th>Type / Tag</th>
                                            <th>Recipient</th>
                                            <th>Phone</th>
                                            <th>Street Address</th>
                                            <th>City &amp; State</th>
                                            <th>Pincode</th>
                                            <th class="admin-col-actions admin-text-right">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($addresses as $addr): ?>
                                            <tr>
                                                <td>
                                                    <?php if (!empty($addr['is_default'])): ?>
                                                        <span class="admin-pill admin-pill--done">
                                                            <i class="bi bi-check-circle"></i> DEFAULT
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="admin-pill admin-pill--dark-tag">
                                                            <?php echo htmlspecialchars($addr['tag'] ?: 'ADDRESS'); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($addr['name']); ?></strong>
                                                </td>
                                                <td><?php echo htmlspecialchars($addr['phone']); ?></td>
                                                <td><?php echo htmlspecialchars($addr['street']); ?></td>
                                                <td><?php echo htmlspecialchars($addr['city'] . ', ' . $addr['state']); ?></td>
                                                <td><?php echo htmlspecialchars($addr['pincode']); ?></td>
                                                <td class="admin-col-actions admin-text-right">
                                                    <form method="POST" action="customer-profile?id=<?php echo (int)$customer_id; ?>" data-confirm-message="Remove this delivery address from customer profile?">
                                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                                        <input type="hidden" name="action" value="delete_address">
                                                        <input type="hidden" name="customer_id" value="<?php echo (int)$customer_id; ?>">
                                                        <input type="hidden" name="address_id" value="<?php echo (int)$addr['id']; ?>">
                                                        <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm" title="Remove Address">
                                                            <i class="bi bi-trash3"></i> <span>Remove</span>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- CARD 3: ACTIVE SHOPPING BAG & WISHLIST -->
                <div class="admin-form-card">
                    <div class="admin-form-card__header">
                        <div class="admin-form-label-row">
                            <div>
                                <h3 class="admin-form-card__title">Active Shopping Bag (<?php echo count($cart_items); ?>)</h3>
                                <p class="admin-form-card__subtitle">Sarees currently held in customer shopping cart.</p>
                            </div>
                            <span class="admin-count-badge"><?php echo count($cart_items); ?> Items</span>
                        </div>
                    </div>
                    <div class="admin-form-card__body">
                        <?php if (empty($cart_items)): ?>
                            <div class="admin-table-empty">
                                <div class="admin-table-empty__icon">
                                    <i class="bi bi-bag"></i>
                                </div>
                                <h4 class="admin-table-empty__title">Shopping Bag is Empty</h4>
                                <p class="admin-table-empty__desc">Customer has no sarees currently placed in their cart.</p>
                            </div>
                        <?php else: ?>
                            <div class="admin-table-responsive">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th class="admin-col-thumb">Item</th>
                                            <th>Saree Title</th>
                                            <th>SKU</th>
                                            <th>Options</th>
                                            <th>Qty</th>
                                            <th class="admin-text-right">Price</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($cart_items as $item): 
                                            $thumb = !empty($item['product_image']) ? rk_admin_image_url($item['product_image']) : 'assets/img/placeholder.jpg';
                                            $effective_price = !empty($item['sale_price']) ? (float)$item['sale_price'] : (float)($item['regular_price'] ?? 0);
                                            if (empty($item['product_title']) || $effective_price <= 0) {
                                                if (isset($shop_products)) {
                                                    $sp = rk_find_product($shop_products, (int)$item['product_id']);
                                                    if ($sp) {
                                                        $item['product_title'] = $sp['title'];
                                                        $item['product_sku']   = $sp['sku'] ?? ('RK-SKU-' . $item['product_id']);
                                                        $thumb = !empty($sp['image']) ? rk_admin_image_url($sp['image']) : $thumb;
                                                        if (!empty($sp['sale_price_value'])) {
                                                            $effective_price = (float)$sp['sale_price_value'];
                                                        } elseif (!empty($sp['price_value'])) {
                                                            $effective_price = (float)$sp['price_value'];
                                                        } else {
                                                            $effective_price = (float)preg_replace('/[^\d.]/', '', (string)($sp['sale_price'] ?: $sp['price']));
                                                        }
                                                    }
                                                }
                                            }
                                        ?>
                                            <tr>
                                                <td class="admin-col-thumb">
                                                    <img src="<?php echo htmlspecialchars($thumb); ?>" alt="" class="admin-cat-thumb">
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($item['product_title'] ?? 'Custom Order'); ?></strong>
                                                </td>
                                                <td>
                                                    <span class="admin-product-sku"><?php echo htmlspecialchars($item['product_sku'] ?? '—'); ?></span>
                                                </td>
                                                <td>
                                                    <small class="admin-text-muted">
                                                        Color: <?php echo htmlspecialchars($item['color'] ?? 'Standard'); ?><br>
                                                        Blouse: <?php echo htmlspecialchars($item['blouse'] ?? 'Standard'); ?>
                                                    </small>
                                                </td>
                                                <td><?php echo (int)$item['quantity']; ?></td>
                                                <td class="admin-text-right">
                                                    <strong>₹<?php echo number_format($effective_price * (int)$item['quantity'], 0); ?></strong>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- CARD 4: SAVED WISHLIST -->
                <div class="admin-form-card">
                    <div class="admin-form-card__header">
                        <div class="admin-form-label-row">
                            <div>
                                <h3 class="admin-form-card__title">Saved Wishlist (<?php echo count($wishlist_items); ?>)</h3>
                                <p class="admin-form-card__subtitle">Heritage sarees shortlisted by this customer.</p>
                            </div>
                            <span class="admin-count-badge"><?php echo count($wishlist_items); ?> Shortlisted</span>
                        </div>
                    </div>
                    <div class="admin-form-card__body">
                        <?php if (empty($wishlist_items)): ?>
                            <div class="admin-table-empty">
                                <div class="admin-table-empty__icon">
                                    <i class="bi bi-heart"></i>
                                </div>
                                <h4 class="admin-table-empty__title">Wishlist is Empty</h4>
                                <p class="admin-table-empty__desc">Customer has not bookmarked any sarees yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="admin-table-responsive">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th class="admin-col-thumb">Item</th>
                                            <th>Saree Title</th>
                                            <th>SKU</th>
                                            <th>Stock Status</th>
                                            <th class="admin-text-right">Price</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($wishlist_items as $w): 
                                            $wthumb = !empty($w['product_image']) ? rk_admin_image_url($w['product_image']) : 'assets/img/placeholder.jpg';
                                            $wprice = !empty($w['sale_price']) ? (float)$w['sale_price'] : (float)($w['regular_price'] ?? 0);
                                            if (empty($w['product_title']) || $wprice <= 0) {
                                                if (isset($shop_products)) {
                                                    $sp = rk_find_product($shop_products, (int)$w['product_id']);
                                                    if ($sp) {
                                                        $w['product_title'] = $sp['title'];
                                                        $w['product_sku']   = $sp['sku'] ?? ('RK-SKU-' . $w['product_id']);
                                                        $wthumb = !empty($sp['image']) ? rk_admin_image_url($sp['image']) : $wthumb;
                                                        if (!empty($sp['sale_price_value'])) {
                                                            $wprice = (float)$sp['sale_price_value'];
                                                        } elseif (!empty($sp['price_value'])) {
                                                            $wprice = (float)$sp['price_value'];
                                                        } else {
                                                            $wprice = (float)preg_replace('/[^\d.]/', '', (string)($sp['sale_price'] ?: $sp['price']));
                                                        }
                                                    }
                                                }
                                            }
                                            $in_stock = ($w['stock_status'] === 'in_stock');
                                        ?>
                                            <tr>
                                                <td class="admin-col-thumb">
                                                    <img src="<?php echo htmlspecialchars($wthumb); ?>" alt="" class="admin-cat-thumb">
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($w['product_title'] ?? 'Archived Saree'); ?></strong>
                                                </td>
                                                <td>
                                                    <span class="admin-product-sku"><?php echo htmlspecialchars($w['product_sku'] ?? '—'); ?></span>
                                                </td>
                                                <td>
                                                    <?php if ($in_stock): ?>
                                                        <span class="admin-stock-badge admin-stock-badge--in">
                                                            <i class="bi bi-check2"></i> In Stock
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="admin-stock-badge admin-stock-badge--out">
                                                            <i class="bi bi-x-lg"></i> Out of Stock
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="admin-text-right">
                                                    <strong>₹<?php echo number_format($wprice, 0); ?></strong>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <!-- ==============================================================
                 RIGHT COLUMN: SUMMARY, MEMBERSHIP, STATUS & DANGER ZONE
                 ============================================================== -->
            <div class="admin-product-layout__side">

                <!-- SIDE CARD 1: ACCOUNT OVERVIEW & IDENTITY -->
                <div class="admin-form-card">
                    <div class="admin-form-card__header">
                        <h3 class="admin-form-card__title">Account Identity</h3>
                        <p class="admin-form-card__subtitle">Registered member credentials and timestamps.</p>
                    </div>
                    <div class="admin-form-card__body">
                        <div class="admin-customer-overview-card">
                            <?php if (!empty($customer['avatar'])): ?>
                                <img src="<?php echo htmlspecialchars(rk_admin_image_url($customer['avatar'])); ?>" alt="" class="admin-customer-avatar-lg">
                            <?php else: ?>
                                <div class="admin-customer-initials-lg">
                                    <?php echo htmlspecialchars($initials); ?>
                                </div>
                            <?php endif; ?>
                            <div class="admin-user-info">
                                <h4 class="admin-user-name"><?php echo htmlspecialchars($customer['full_name']); ?></h4>
                                <div class="admin-user-email"><?php echo htmlspecialchars($customer['email']); ?></div>
                            </div>
                        </div>

                        <div class="admin-profile-card__meta">
                            <div class="admin-profile-card__row">
                                <span class="admin-profile-card__label">Customer ID</span>
                                <span class="admin-cat-id-badge">#<?php echo (int)$customer['id']; ?></span>
                            </div>

                            <div class="admin-profile-card__row">
                                <span class="admin-profile-card__label">Account Status</span>
                                <?php if ($customer['status'] === 'active'): ?>
                                    <span class="admin-pill admin-pill--done"><i class="bi bi-check2"></i> Active</span>
                                <?php elseif ($customer['status'] === 'blocked'): ?>
                                    <span class="admin-pill admin-pill--urgent"><i class="bi bi-slash-circle"></i> Blocked</span>
                                <?php else: ?>
                                    <span class="admin-pill admin-pill--todo"><i class="bi bi-clock"></i> Inactive</span>
                                <?php endif; ?>
                            </div>


                            <div class="admin-profile-card__row">
                                <span class="admin-profile-card__label">Saved Addresses</span>
                                <span><?php echo count($addresses); ?> Locations</span>
                            </div>

                            <div class="admin-profile-card__row">
                                <span class="admin-profile-card__label">Orders Placed</span>
                                <span><?php echo count($customer_orders); ?> Purchases</span>
                            </div>

                            <div class="admin-profile-card__row">
                                <span class="admin-profile-card__label">Shopping Bag</span>
                                <span><?php echo count($cart_items); ?> Sarees</span>
                            </div>

                            <div class="admin-profile-card__row">
                                <span class="admin-profile-card__label">Wishlist</span>
                                <span><?php echo count($wishlist_items); ?> Shortlisted</span>
                            </div>

                            <div class="admin-profile-card__row">
                                <span class="admin-profile-card__label">Registered On</span>
                                <span><?php echo date('d M Y, h:i A', strtotime($customer['created_at'])); ?></span>
                            </div>

                            <div class="admin-profile-card__row">
                                <span class="admin-profile-card__label">Last Login</span>
                                <span><?php echo !empty($customer['last_login']) ? date('d M Y, h:i A', strtotime($customer['last_login'])) : 'Never'; ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SIDE CARD 2: ACCESS STATUS (EDITABLE) -->
                <div class="admin-form-card">
                    <div class="admin-form-card__header">
                        <h3 class="admin-form-card__title">Account Access &amp; Status</h3>
                        <p class="admin-form-card__subtitle">Control customer privileges and store access.</p>
                    </div>
                    <div class="admin-form-card__body">
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="custStatus">
                                Account Access Status <span class="req">*</span>
                            </label>
                            <select id="custStatus" name="status" form="customerProfileForm" class="admin-form-select">
                                <option value="active" <?php echo ($customer['status'] === 'active') ? 'selected' : ''; ?>>Active (Can place orders)</option>
                                <option value="inactive" <?php echo ($customer['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive (Dormant)</option>
                                <option value="blocked" <?php echo ($customer['status'] === 'blocked') ? 'selected' : ''; ?>>Blocked (Ordering restricted)</option>
                            </select>
                        </div>

                        <div class="admin-form-group" style="margin-bottom: 0; margin-top: 16px;">
                            <button type="submit" form="customerProfileForm" class="admin-btn admin-btn--primary">
                                <i class="bi bi-check2"></i>
                                <span>Save Status</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- SIDE CARD 3: DANGER ZONE -->
                <div class="admin-form-card admin-danger-card">
                    <div class="admin-form-card__header">
                        <h3 class="admin-form-card__title">Danger Zone</h3>
                        <p class="admin-form-card__subtitle">Irreversible administrative actions.</p>
                    </div>
                    <div class="admin-form-card__body">
                        <p class="admin-form-empty-hint">
                            Deleting this customer account will permanently erase their profile, delivery addresses, shopping bag, and wishlist from the database.
                        </p>
                        <form method="POST" action="customer-profile?id=<?php echo (int)$customer_id; ?>" data-confirm-message="Are you absolutely sure you want to permanently delete customer <?php echo htmlspecialchars($customer['full_name'], ENT_QUOTES); ?>? This action CANNOT be undone.">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="action" value="delete_customer">
                            <input type="hidden" name="customer_id" value="<?php echo (int)$customer_id; ?>">
                            <div class="admin-form-group">
                                <button type="submit" class="admin-btn admin-btn--danger">
                                    <i class="bi bi-trash3"></i>
                                    <span>Delete Customer Account</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>

        </div>

    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
