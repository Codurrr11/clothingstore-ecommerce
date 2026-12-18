<?php
/**
 * CLOTHING STORE — LUXURY CUSTOMER PROFILE & ACCOUNT HUB
 */

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' && strpos($_SERVER['REQUEST_URI'] ?? '', 'profile.php') !== false) {
    $qs = !empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '';
    header("Location: profile" . $qs, true, 301);
    exit;
}

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/indian-states.php';
require_customer_login('profile');

$pdo = get_db_connection();
$customer_id = (int)$_SESSION['customer_id'];

$toast_message = '';
$profile_conflict_field = null;
$toast_type = 'success'; // 'success' or 'error'

// Handle POST actions
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $pdo) {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_customer_csrf_token($csrf)) {
        $toast_message = 'Security validation expired. Please refresh the page.';
        $toast_type = 'error';
    } else {
        $action = $_POST['action'] ?? '';

        // 0. RETURN REQUEST for a delivered order
        if ($action === 'delete_try_on') {
            $id = filter_var($_POST['try_on_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id) {
                $delete = $pdo->prepare('DELETE FROM customer_try_on_gallery WHERE id = ? AND customer_id = ?');
                $delete->execute([$id, $customer_id]);
            }
            header('Location: profile#tab-try-saree', true, 303);
            exit;
        } elseif ($action === 'request_return') {
            require_once __DIR__ . '/includes/returns.php';
            try {
                $ret_no = rk_return_create($pdo, $customer_id, (int)($_POST['order_id'] ?? 0),
                    (array)($_POST['return_qty'] ?? []), (string)($_POST['return_reason'] ?? ''), trim((string)($_POST['return_details'] ?? '')));
                $toast_message = '✓ Return request ' . $ret_no . ' sent. We will contact you to arrange the pickup.';
            } catch (RuntimeException $e) {
                $toast_message = $e->getMessage();
                $toast_type = 'error';
            }
        }

        // 1. UPDATE PERSONAL INFORMATION
        if ($action === 'update_profile') {
            $first_name = trim($_POST['first_name'] ?? '');
            $last_name  = trim($_POST['last_name'] ?? '');
            $full_name  = trim($first_name . ' ' . $last_name);
            $email      = strtolower(trim($_POST['email'] ?? ''));
            $phone      = trim($_POST['phone'] ?? '');
            $gender     = $_POST['gender'] ?? null;
            $dob        = !empty($_POST['dob']) ? $_POST['dob'] : null;
            $weave      = trim($_POST['preferred_weave'] ?? '');

            if ($full_name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || empty($phone)) {
                $toast_message = 'Please provide a valid full name, email, and mobile number.';
                $toast_type = 'error';
            } else {
                // Check if email belongs to someone else
                $chk = $pdo->prepare("SELECT id FROM `customers` WHERE `email` = :email AND `id` != :id LIMIT 1");
                $chk->execute([':email' => $email, ':id' => $customer_id]);
                $phone_owner = rk_find_customer_by_phone($pdo, $phone);
                if ($chk->fetch()) {
                    $toast_message = 'This email address is already used by another account.';
                    $toast_type = 'error';
                    $profile_conflict_field = 'editEmail';
                } elseif ($phone_owner && (int)$phone_owner['id'] !== $customer_id) {
                    $toast_message = 'This mobile number is already used by another account.';
                    $toast_type = 'error';
                    $profile_conflict_field = 'editPhone';
                } else {
                    $up = $pdo->prepare("
                        UPDATE `customers` SET
                            `full_name` = :name,
                            `email` = :email,
                            `phone` = :phone,
                            `gender` = :gender,
                            `dob` = :dob,
                            `preferred_weave` = :weave
                        WHERE `id` = :id
                    ");
                    try {
                        $up->execute([
                            ':name'   => $full_name,
                            ':email'  => $email,
                            ':phone'  => $phone,
                            ':gender' => $gender,
                            ':dob'    => $dob,
                            ':weave'  => $weave,
                            ':id'     => $customer_id
                        ]);
                        $_SESSION['customer_name']  = $full_name;
                        $_SESSION['customer_email'] = $email;
                        $_SESSION['customer_phone'] = $phone;
                        $toast_message = '✓ Personal information updated successfully!';
                        $toast_type = 'success';
                    } catch (PDOException $error) {
                        if ((int)($error->errorInfo[1] ?? 0) !== 1062) throw $error;
                        $toast_message = 'This email address is already used by another account.';
                        $toast_type = 'error';
                        $profile_conflict_field = 'editEmail';
                    }
                }
            }
        }

        // 2. ADD SAVED ADDRESS
        elseif ($action === 'add_address') {
            $tag      = trim($_POST['tag'] ?? 'PRIMARY RESIDENCE');
            $name     = trim($_POST['name'] ?? '');
            $phone    = trim($_POST['phone'] ?? '');
            $street   = trim($_POST['street'] ?? '');
            $city     = trim($_POST['city'] ?? '');
            $state    = trim($_POST['state'] ?? 'Rajasthan');
            $pincode  = trim($_POST['pincode'] ?? '');
            $is_default = !empty($_POST['is_default']) ? 1 : 0;

            if (empty($name) || empty($phone) || empty($street) || empty($city) || empty($state) || empty($pincode)) {
                $toast_message = 'Please fill all required address fields.';
                $toast_type = 'error';
            } else {
                if ($is_default) {
                    $pdo->prepare("UPDATE `customer_addresses` SET `is_default` = 0 WHERE `customer_id` = :cid")->execute([':cid' => $customer_id]);
                } else {
                    // If no addresses yet, make this default
                    $addr_cnt = (int)$pdo->query("SELECT COUNT(*) FROM `customer_addresses` WHERE `customer_id` = $customer_id")->fetchColumn();
                    if ($addr_cnt === 0) {
                        $is_default = 1;
                    }
                }

                $ins_addr = $pdo->prepare("
                    INSERT INTO `customer_addresses` 
                        (`customer_id`, `tag`, `name`, `phone`, `street`, `city`, `state`, `pincode`, `is_default`)
                    VALUES
                        (:cid, :tag, :name, :phone, :street, :city, :state, :pincode, :is_default)
                ");
                $ins_addr->execute([
                    ':cid'        => $customer_id,
                    ':tag'        => $tag,
                    ':name'       => $name,
                    ':phone'      => $phone,
                    ':street'     => $street,
                    ':city'       => $city,
                    ':state'      => $state,
                    ':pincode'    => $pincode,
                    ':is_default' => $is_default
                ]);
                $toast_message = '✓ New address added successfully!';
                $toast_type = 'success';
            }
        }

        // 3. UPDATE A SAVED ADDRESS
        elseif ($action === 'update_address') {
            $addr_id = (int)($_POST['address_id'] ?? 0);
            $tag = trim($_POST['tag'] ?? 'PRIMARY RESIDENCE');
            $name = trim($_POST['name'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $street = trim($_POST['street'] ?? '');
            $city = trim($_POST['city'] ?? '');
            $state = trim($_POST['state'] ?? '');
            $pincode = trim($_POST['pincode'] ?? '');
            $is_default = !empty($_POST['is_default']) ? 1 : 0;

            if ($addr_id <= 0 || empty($name) || empty($phone) || empty($street) || empty($city) || empty($state) || empty($pincode)) {
                $toast_message = 'Please fill all required address fields.';
                $toast_type = 'error';
            } else {
                $owned_addr = $pdo->prepare("SELECT is_default FROM customer_addresses WHERE id = :aid AND customer_id = :cid LIMIT 1");
                $owned_addr->execute([':aid' => $addr_id, ':cid' => $customer_id]);
                $current_address = $owned_addr->fetch(PDO::FETCH_ASSOC);

                if (!$current_address) {
                    $toast_message = 'This saved address could not be found.';
                    $toast_type = 'error';
                } else {
                    $pdo->beginTransaction();
                    if ($is_default || !empty($current_address['is_default'])) {
                        $pdo->prepare("UPDATE customer_addresses SET is_default = 0 WHERE customer_id = :cid")->execute([':cid' => $customer_id]);
                    }
                    $address_count = $pdo->prepare("SELECT COUNT(*) FROM customer_addresses WHERE customer_id = :cid");
                    $address_count->execute([':cid' => $customer_id]);
                    if ((int)$address_count->fetchColumn() === 1) {
                        $is_default = 1;
                    }
                    $update_addr = $pdo->prepare("UPDATE customer_addresses SET tag = :tag, name = :name, phone = :phone, street = :street, city = :city, state = :state, pincode = :pincode, is_default = :is_default WHERE id = :aid AND customer_id = :cid");
                    $update_addr->execute([
                        ':tag' => $tag, ':name' => $name, ':phone' => $phone,
                        ':street' => $street, ':city' => $city, ':state' => $state,
                        ':pincode' => $pincode, ':is_default' => $is_default,
                        ':aid' => $addr_id, ':cid' => $customer_id
                    ]);
                    if (!$is_default && !empty($current_address['is_default'])) {
                        $next_default = $pdo->prepare("SELECT id FROM customer_addresses WHERE customer_id = :cid ORDER BY (id = :aid) ASC, id ASC LIMIT 1");
                        $next_default->execute([':cid' => $customer_id, ':aid' => $addr_id]);
                        $next_default_id = (int)$next_default->fetchColumn();
                        if ($next_default_id <= 0) {
                            $next_default_id = $addr_id;
                        }
                        if ($next_default_id > 0) {
                            $pdo->prepare("UPDATE customer_addresses SET is_default = 1 WHERE id = :aid AND customer_id = :cid")
                                ->execute([':aid' => $next_default_id, ':cid' => $customer_id]);
                        }
                    }
                    $pdo->commit();
                    $toast_message = '✓ Address updated successfully!';
                    $toast_type = 'success';
                }
            }
        }

        // 4. SET DEFAULT ADDRESS
        elseif ($action === 'set_default_address') {
            $addr_id = (int)($_POST['address_id'] ?? 0);
            if ($addr_id > 0) {
                $check_addr = $pdo->prepare("SELECT id FROM customer_addresses WHERE id = :aid AND customer_id = :cid LIMIT 1");
                $check_addr->execute([':aid' => $addr_id, ':cid' => $customer_id]);
                if ($check_addr->fetchColumn()) {
                    $pdo->beginTransaction();
                    $pdo->prepare("UPDATE customer_addresses SET is_default = 0 WHERE customer_id = :cid")->execute([':cid' => $customer_id]);
                    $pdo->prepare("UPDATE customer_addresses SET is_default = 1 WHERE id = :aid AND customer_id = :cid")->execute([':aid' => $addr_id, ':cid' => $customer_id]);
                    $pdo->commit();
                    $toast_message = '✓ Default shipping address updated!';
                    $toast_type = 'success';
                } else {
                    $toast_message = 'This saved address could not be found.';
                    $toast_type = 'error';
                }
            }
        }

        // 4. DELETE ADDRESS
        elseif ($action === 'delete_address') {
            $addr_id = (int)($_POST['address_id'] ?? 0);
            if ($addr_id > 0) {
                $delete_check = $pdo->prepare("SELECT is_default FROM customer_addresses WHERE id = :aid AND customer_id = :cid LIMIT 1");
                $delete_check->execute([':aid' => $addr_id, ':cid' => $customer_id]);
                $deleted_address = $delete_check->fetch(PDO::FETCH_ASSOC);
                $pdo->prepare("DELETE FROM `customer_addresses` WHERE `id` = :aid AND `customer_id` = :cid")->execute([':aid' => $addr_id, ':cid' => $customer_id]);
                if ($deleted_address && !empty($deleted_address['is_default'])) {
                    $next_default = $pdo->prepare("SELECT id FROM customer_addresses WHERE customer_id = :cid ORDER BY id ASC LIMIT 1");
                    $next_default->execute([':cid' => $customer_id]);
                    $next_default_id = (int)$next_default->fetchColumn();
                    if ($next_default_id > 0) {
                        $pdo->prepare("UPDATE customer_addresses SET is_default = 1 WHERE id = :aid AND customer_id = :cid")
                            ->execute([':aid' => $next_default_id, ':cid' => $customer_id]);
                    }
                }
                $toast_message = $deleted_address ? '✓ Address removed.' : 'This saved address could not be found.';
                $toast_type = $deleted_address ? 'success' : 'error';
            }
        }

        // 5. UPDATE PASSWORD
        elseif ($action === 'update_password') {
            $curr_pass    = (string)($_POST['curr_pass'] ?? '');
            $new_pass     = (string)($_POST['new_pass'] ?? '');
            $confirm_pass = (string)($_POST['confirm_pass'] ?? '');

            $cust_stmt = $pdo->prepare("SELECT `password` FROM `customers` WHERE `id` = :id LIMIT 1");
            $cust_stmt->execute([':id' => $customer_id]);
            $current_hash = $cust_stmt->fetchColumn();

            if (!password_verify($curr_pass, $current_hash)) {
                $toast_message = 'Current password does not match our records.';
                $toast_type = 'error';
            } elseif (strlen($new_pass) < 6) {
                $toast_message = 'New password must be at least 6 characters long.';
                $toast_type = 'error';
            } elseif ($new_pass !== $confirm_pass) {
                $toast_message = 'New passwords do not match. Please re-enter.';
                $toast_type = 'error';
            } else {
                $new_hash = password_hash($new_pass, PASSWORD_BCRYPT);
                $pdo->prepare("UPDATE `customers` SET `password` = :p WHERE `id` = :id")->execute([':p' => $new_hash, ':id' => $customer_id]);
                $toast_message = '✓ Password updated successfully!';
                $toast_type = 'success';
            }
        }
    }
}

// Fetch active customer from DB
$customer = get_logged_customer(true);
if (!$customer) {
    customer_logout();
    header("Location: login.php?notice=login_required");
    exit;
}

if (empty($customer['state']) && !empty($customer['city']) && strpos($customer['city'], ',') !== false) {
    $geo_parts = array_map('trim', explode(',', $customer['city'], 2));
    $customer['city']  = $geo_parts[0];
    $customer['state'] = $geo_parts[1];
}

// Parse name components
$name_parts = explode(' ', trim($customer['full_name']));
$first_name = $name_parts[0] ?? '';
$last_name  = count($name_parts) > 1 ? implode(' ', array_slice($name_parts, 1)) : '';

$dob_display = !empty($customer['dob']) ? date('d F Y', strtotime($customer['dob'])) : 'Not specified';
$created_date = !empty($customer['created_at']) ? date('F Y', strtotime($customer['created_at'])) : 'August 2026';

// Fetch customer saved addresses
$addr_stmt = $pdo->prepare("SELECT * FROM `customer_addresses` WHERE `customer_id` = :cid ORDER BY `is_default` DESC, `id` ASC");
$addr_stmt->execute([':cid' => $customer_id]);
$addresses = $addr_stmt->fetchAll(PDO::FETCH_ASSOC);

// Load products data for orders dataset
require_once __DIR__ . '/includes/products-data.php';

// Fetch customer orders from database
$cust_orders = [];
if ($pdo) {
    require_once __DIR__ . '/includes/refunds.php';
    require_once __DIR__ . '/includes/returns.php';
    $c_ord_stmt = $pdo->prepare("
        SELECT * FROM `orders` 
        WHERE `customer_id` = :cid OR `customer_email` = :cemail 
        ORDER BY `id` DESC
    ");
    $c_ord_stmt->execute([':cid' => $customer_id, ':cemail' => $customer['email']]);
    $raw_orders = $c_ord_stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($raw_orders as $ro) {
        $invoice_stmt = $pdo->prepare("SELECT id AS invoice_id, invoice_number FROM order_invoices WHERE order_id = :oid LIMIT 1");
        $invoice_stmt->execute([':oid' => (int)$ro['id']]);
        $invoice_record = $invoice_stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $ro['invoice_id'] = $invoice_record['invoice_id'] ?? null;
        $ro['invoice_number'] = $invoice_record['invoice_number'] ?? null;
        $items_stmt = $pdo->prepare("SELECT * FROM `order_items` WHERE `order_id` = :oid ORDER BY `id` ASC");
        $items_stmt->execute([':oid' => (int)$ro['id']]);
        $ro['items'] = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
        // Refunds of the online/COD portion (failed attempts are an admin matter)
        $rf_stmt = $pdo->prepare("SELECT method, amount_paise, status, created_at FROM order_refunds WHERE order_id = :oid AND status <> 'FAILED' ORDER BY id ASC");
        $rf_stmt->execute([':oid' => (int)$ro['id']]);
        $ro['refunds'] = $rf_stmt->fetchAll(PDO::FETCH_ASSOC);
        $ret_stmt = $pdo->prepare("SELECT `return_number`, `status`, `admin_note`, `pickup_awb` FROM `return_requests` WHERE `order_id` = :oid ORDER BY `id` DESC LIMIT 1");
        $ret_stmt->execute([':oid' => (int)$ro['id']]);
        $ro['return'] = $ret_stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        $cust_orders[] = $ro;
    }
}
$orders = $cust_orders;
$tryOnPage = filter_var($_GET['try_on_page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]) ?: 1;
$tryOnGallery = [];
if ($pdo) {
    $galleryQuery = $pdo->prepare('SELECT id, product_title, created_at FROM customer_try_on_gallery WHERE customer_id = ? ORDER BY id DESC LIMIT 13 OFFSET ?');
    $galleryQuery->bindValue(1, $customer_id, PDO::PARAM_INT);
    $galleryQuery->bindValue(2, ($tryOnPage - 1) * 12, PDO::PARAM_INT);
    $galleryQuery->execute();
    $tryOnGallery = $galleryQuery->fetchAll();
}
$hasMoreTryOns = count($tryOnGallery) > 12;
if ($hasMoreTryOns) array_pop($tryOnGallery);
$new_order_num = trim($_GET['new_order'] ?? '');

$csrf_token = get_customer_csrf_token();
$page_title = 'My Account & Profile | Clothing Store Luxury Silks';
$page_robots = 'noindex,follow';
$page_css   = ['assets/css/pages.css'];

require_once __DIR__ . '/includes/header.php';
?>

<main class="profile-page">

    <!-- BREADCRUMBS -->
    <div class="profile-crumbs-wrapper">
        <nav class="profile-crumbs" aria-label="Breadcrumb navigation">
            <a href="index">HOME</a>
            <span>/</span>
            <span class="active">MY ACCOUNT</span>
        </nav>
    </div>

    <div class="profile-container">
        <div class="profile-layout">

            <!-- 01. LEFT SIDEBAR -->
            <aside class="profile-sidebar">
                
                <!-- User Header Card -->
                <div class="profile-user-card">
                    <div class="profile-avatar-box">
                        <?php
                        // No photo yet: the customer's initial on a maroon disc, not a stock saree image
                        $rk_initial = mb_strtoupper(mb_substr(trim((string)$customer['full_name']), 0, 1)) ?: 'R';
                        $rk_avatar_fallback = 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" fill="#5a141b"/><text x="50" y="50" dy=".35em" text-anchor="middle" font-family="Georgia,serif" font-size="46" fill="#f5c877">' . htmlspecialchars($rk_initial, ENT_XML1) . '</text></svg>');
                        ?>
                        <img src="<?php echo !empty($customer['avatar']) ? htmlspecialchars($customer['avatar']) : htmlspecialchars($rk_avatar_fallback); ?>"
                             alt="<?php echo htmlspecialchars($customer['full_name']); ?>" 
                             class="profile-avatar-img">
                        <button type="button" class="profile-avatar-btn" id="heroChangeAvatarBtn" title="Member Avatar">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </button>
                    </div>

                    <div class="profile-user-info">
                        <span class="profile-greeting">Welcome,</span>
                        <h1 class="profile-hero-name"><?php echo htmlspecialchars($customer['full_name']); ?></h1>
                    </div>
                </div>

                <!-- Quick Stat Metrics -->
                <div class="profile-mini-stats">
                    <div class="mini-stat-item">
                        <span class="mini-stat-val"><?php echo sprintf('%02d', count($orders)); ?></span>
                        <span class="mini-stat-lbl">Orders</span>
                    </div>
                    <div class="mini-stat-sep"></div>
                    <div class="mini-stat-item">
                        <span class="mini-stat-val"><?php echo sprintf('%02d', count($addresses)); ?></span>
                        <span class="mini-stat-lbl">Addresses</span>
                    </div>
                </div>

                <!-- Sidebar Navigation Menu -->
                <nav class="profile-nav-menu" aria-label="Account Navigation">
                    <div class="profile-tab-list">
                        <button type="button" class="profile-tab-btn active" data-tab="tab-details">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            <span>Profile Information</span>
                        </button>
                        <button type="button" class="profile-tab-btn" data-tab="tab-orders">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                            <span>My Orders</span>
                            <mark class="profile-tab-count"><?php echo sprintf('%02d', count($orders)); ?></mark>
                        </button>
                        <button type="button" class="profile-tab-btn" data-tab="tab-addresses">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                            <span>Saved Addresses</span>
                            <mark class="profile-tab-count"><?php echo sprintf('%02d', count($addresses)); ?></mark>
                        </button>
                        <button type="button" class="profile-tab-btn" data-tab="tab-try-saree">
                            <?= rk_icon('gallery', 16) ?>
                            <span>Virtual Try-On</span>
                        </button>
                        <button type="button" class="profile-tab-btn" data-tab="tab-security">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                            <span>Security & Password</span>
                        </button>
                        <a href="wallet" class="profile-nav-link">My Wallet</a>
                        <a href="wishlist" class="profile-nav-link">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
                            <span>My Wishlist</span>
                        </a>
                        <a href="logout" class="profile-nav-link" style="color: #c93b48; margin-top: 8px;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                            <span>Sign Out</span>
                        </a>
                    </div>
                </nav>

            </aside>

            <!-- 02. RIGHT MAIN CONTENT PANELS -->
            <div class="profile-main-content">
                <div class="profile-panels-host">

                    <!-- TAB 1: PROFILE DETAILS -->
                    <div class="profile-panel active" id="tab-details">
                        <div class="profile-card">
                            <div class="profile-card-header">
                                <div>
                                    <h2 class="profile-card-heading">Personal Information</h2>
                                    <p class="profile-card-subheading">Manage your contact details, preferences and delivery profile.</p>
                                </div>
                                <button type="button" class="profile-action-btn" id="toggleEditProfileBtn">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                    </svg>
                                    <span id="editBtnText">EDIT PROFILE</span>
                                </button>
                            </div>

                            <!-- VIEW MODE DISPLAY -->
                            <div class="profile-view-mode" id="profileViewMode">
                                <div class="profile-info-grid">
                                    <div class="profile-info-item">
                                        <span class="profile-info-lbl">First Name</span>
                                        <span class="profile-info-val"><?php echo htmlspecialchars($first_name); ?></span>
                                    </div>
                                    <div class="profile-info-item">
                                        <span class="profile-info-lbl">Last Name</span>
                                        <span class="profile-info-val"><?php echo htmlspecialchars($last_name ?: '—'); ?></span>
                                    </div>
                                    <div class="profile-info-item">
                                        <span class="profile-info-lbl">Email Address</span>
                                        <span class="profile-info-val"><?php echo htmlspecialchars($customer['email']); ?></span>
                                    </div>
                                    <div class="profile-info-item">
                                        <span class="profile-info-lbl">Mobile Number</span>
                                        <span class="profile-info-val"><?php echo htmlspecialchars($customer['phone']); ?></span>
                                    </div>
                                    <div class="profile-info-item">
                                        <span class="profile-info-lbl">Gender</span>
                                        <span class="profile-info-val"><?php echo htmlspecialchars($customer['gender'] ?? 'Not specified'); ?></span>
                                    </div>
                                    <div class="profile-info-item">
                                        <span class="profile-info-lbl">Date of Birth</span>
                                        <span class="profile-info-val"><?php echo htmlspecialchars($dob_display); ?></span>
                                    </div>
                                    <div class="profile-info-item">
                                        <span class="profile-info-lbl">Preferred Weaves</span>
                                        <span class="profile-info-val"><?php echo htmlspecialchars(($customer['preferred_weave'] ?? '') !== '' ? $customer['preferred_weave'] : 'Not set yet'); ?></span>
                                    </div>
                                    <div class="profile-info-item">
                                        <span class="profile-info-lbl">Member Since</span>
                                        <span class="profile-info-val"><?php echo htmlspecialchars($created_date); ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- EDIT MODE FORM -->
                            <form method="POST" action="profile" class="profile-edit-mode" id="profileEditMode" style="display: none;">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="action" value="update_profile">

                                <div class="profile-form-grid">
                                    <div class="profile-form-field">
                                        <label for="editFirstName" class="profile-form-label">First Name</label>
                                        <input type="text" id="editFirstName" name="first_name" class="profile-form-input" value="<?php echo htmlspecialchars($first_name); ?>" required>
                                    </div>
                                    <div class="profile-form-field">
                                        <label for="editLastName" class="profile-form-label">Last Name</label>
                                        <input type="text" id="editLastName" name="last_name" class="profile-form-input" value="<?php echo htmlspecialchars($last_name); ?>">
                                    </div>
                                    <div class="profile-form-field">
                                        <label for="editEmail" class="profile-form-label">Email Address</label>
                                        <input type="email" id="editEmail" name="email" class="profile-form-input" value="<?php echo htmlspecialchars($customer['email']); ?>" required>
                                    </div>
                                    <div class="profile-form-field">
                                        <label for="editPhone" class="profile-form-label">Mobile Number</label>
                                        <input type="tel" id="editPhone" name="phone" class="profile-form-input" value="<?php echo htmlspecialchars($customer['phone']); ?>" required>
                                    </div>
                                    <div class="profile-form-field">
                                        <label for="editGender" class="profile-form-label">Gender</label>
                                        <select id="editGender" name="gender" class="profile-form-select">
                                            <option value="Female" <?php echo ($customer['gender'] === 'Female') ? 'selected' : ''; ?>>Female</option>
                                            <option value="Male" <?php echo ($customer['gender'] === 'Male') ? 'selected' : ''; ?>>Male</option>
                                            <option value="Other" <?php echo ($customer['gender'] === 'Other') ? 'selected' : ''; ?>>Other / Prefer not to say</option>
                                        </select>
                                    </div>
                                    <div class="profile-form-field">
                                        <label for="editDob" class="profile-form-label">Date of Birth</label>
                                        <input type="date" id="editDob" name="dob" class="profile-form-input" value="<?php echo htmlspecialchars($customer['dob'] ?? ''); ?>">
                                    </div>
                                    <div class="profile-form-field" style="grid-column: 1 / -1;">
                                        <label for="editWeave" class="profile-form-label">Preferred Weaves</label>
                                        <input type="text" id="editWeave" name="preferred_weave" class="profile-form-input" value="<?php echo htmlspecialchars($customer['preferred_weave'] ?? ''); ?>" placeholder="e.g. Pattu, Organza, Chanderi">
                                    </div>
                                </div>

                                <div class="profile-form-actions">
                                    <button type="submit" class="profile-save-btn">SAVE CHANGES</button>
                                    <button type="button" class="profile-cancel-btn" id="cancelEditProfileBtn">CANCEL</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- TAB 2: MY ORDERS -->
                    <div class="profile-panel" id="tab-orders">
                        <div class="profile-card">
                            <div class="profile-card-header">
                                <div>
                                    <h2 class="profile-card-heading">My Orders</h2>
                                    <p class="profile-card-subheading">Track ongoing shipments and view complete order history.</p>
                                </div>
                            </div>

                            <?php if (!empty($new_order_num)): ?>
                                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 14px 18px; margin-bottom: 20px; font-size: 13.5px; color: #166534; display: flex; align-items: center; gap: 10px;">
                                    <span style="font-size: 18px;">✓</span>
                                    <div>
                                        <strong>Thank you! Your order #<?php echo htmlspecialchars($new_order_num); ?> has been successfully placed.</strong>
                                        <div style="font-size: 12px; color: #15803d; margin-top: 2px;">Our team is preparing your order. Current status: <strong>Placed</strong>.</div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if (empty($cust_orders)): ?>
                                <div style="text-align: center; padding: 48px 20px;">
                                    <div style="width: 56px; height: 56px; border-radius: 50%; background: #faf7f2; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px; color: #E91E63;">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                                    </div>
                                    <h3 style="font-size: 16px; font-weight: 600; color: #1a1a1a; margin-bottom: 6px;">No Orders Placed Yet</h3>
                                    <p style="font-size: 13px; color: #64748b; margin-bottom: 20px;">You haven't placed any saree purchases yet. Explore our handcrafted bridal & festive silks.</p>
                                    <a href="shop" class="profile-order-btn profile-order-btn--primary">Browse Silk Collection</a>
                                </div>
                            <?php else: ?>
                                <div class="profile-orders-list">
                                    <?php foreach ($cust_orders as $ord): 
                                        $status_class = 'profile-order-status--' . htmlspecialchars($ord['status']);
                                        // Shopper-facing wording for every order status
                                        $status_label = ['placed' => 'Placed (New)', 'pending' => 'Pending Verification', 'confirmed' => 'Confirmed',
                                            'processing' => 'Being Prepared', 'ready_to_ship' => 'Ready to Ship', 'shipped' => 'Shipped',
                                            'delivered' => 'Delivered', 'cancelled' => 'Cancelled', 'rto' => 'Returned to Sender', 'other' => 'On Hold'][$ord['status']] ?? ucfirst($ord['status']);
                                        $history_id = 'order-history-' . (int)$ord['id'];
                                    ?>
                                    <div class="profile-order-card">
                                        <div class="profile-order-top">
                                            <div class="profile-order-meta">
                                                <span class="profile-order-id">#<?php echo htmlspecialchars($ord['order_number']); ?></span>
                                                <span class="profile-order-dot">•</span>
                                                <span class="profile-order-date">Ordered on <?php echo date('d F Y, h:i A', strtotime($ord['created_at'])); ?></span>
                                            </div>
                                            <span class="profile-order-status <?php echo $status_class; ?>">
                                                <?php if ($ord['status'] === 'delivered'): ?>✓<?php elseif ($ord['status'] === 'cancelled'): ?>✕<?php else: ?>●<?php endif; ?>
                                                <?php echo htmlspecialchars($status_label); ?>
                                            </span>
                                        </div>

                                        <div class="profile-order-bottom">
                                            <div class="profile-order-total">
                                                <?php echo count($ord['items'] ?? []); ?> item<?php echo count($ord['items'] ?? []) === 1 ? '' : 's'; ?> ·
                                                Total Amount: <strong>₹<?php echo number_format($ord['total_amount'], 0); ?></strong> 
                                                <span style="font-size: 11.5px; color: #94a3b8;">(<?php echo htmlspecialchars($ord['payment_method']); ?>)</span>
                                            </div>
                                            <div class="profile-order-btns">
                                                <button type="button" class="profile-order-btn" onclick="showProfileToast('Order #<?php echo htmlspecialchars(addslashes($ord['order_number'])); ?> is <?php echo ucfirst($ord['status']); ?>. Tracking updates dispatched via SMS.')">Track Order</button>
                                                <button type="button" class="profile-order-btn profile-order-btn--history" data-order-history-toggle aria-expanded="false" aria-controls="<?php echo htmlspecialchars($history_id); ?>">Check Order History</button>
                                                <?php
                                                $ret_deadline = rk_return_deadline($ord);
                                                $can_return = $ret_deadline && time() <= $ret_deadline && (!$ord['return'] || $ord['return']['status'] === 'rejected');
                                                if ($can_return): ?>
                                                    <button type="button" class="profile-order-btn profile-order-btn--return" data-return-toggle="return-form-<?php echo (int)$ord['id']; ?>">Request Return</button>
                                                <?php endif; ?>
                                                <?php if (($ord['status'] ?? '') === 'delivered' && !empty($ord['invoice_id'])): ?>
                                                    <a href="customer-invoice?id=<?php echo (int)$ord['id']; ?>" class="profile-order-btn profile-order-btn--invoice" target="_blank" rel="noopener">
                                                        <span>Download Invoice<?php if (!empty($ord['invoice_number'])): ?> · <?php echo htmlspecialchars($ord['invoice_number']); ?><?php endif; ?></span>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <?php if ($ord['return']):
                                            $ret_texts = ['pending' => 'Return requested — we will confirm shortly', 'process' => 'Return approved — pickup arranged',
                                                          'delivered' => 'Return received at our store — checking the saree', 'acknowledged' => 'Return completed',
                                                          'rejected' => 'Return not accepted']; ?>
                                            <p class="profile-order-return profile-order-return--<?php echo htmlspecialchars($ord['return']['status']); ?>">
                                                <strong><?php echo htmlspecialchars($ord['return']['return_number']); ?>:</strong>
                                                <?php echo htmlspecialchars($ret_texts[$ord['return']['status']] ?? $ord['return']['status']); ?>
                                                <?php if ($ord['return']['pickup_awb']): ?><span>· Pickup tracking <?php echo htmlspecialchars($ord['return']['pickup_awb']); ?></span><?php endif; ?>
                                                <?php if ($ord['return']['admin_note'] && $ord['return']['status'] === 'rejected'): ?><span>· <?php echo htmlspecialchars($ord['return']['admin_note']); ?></span><?php endif; ?>
                                            </p>
                                        <?php endif; ?>
                                        <?php if ($can_return): ?>
                                            <form method="post" action="profile?tab=orders" class="profile-return-form" id="return-form-<?php echo (int)$ord['id']; ?>" hidden>
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                                <input type="hidden" name="action" value="request_return">
                                                <input type="hidden" name="order_id" value="<?php echo (int)$ord['id']; ?>">
                                                <p class="profile-return-form__title">Which sarees would you like to return? <small>Return window closes on <?php echo date('d M Y', $ret_deadline); ?></small></p>
                                                <?php foreach ($ord['items'] as $it): ?>
                                                    <label class="profile-return-item">
                                                        <span><?php echo htmlspecialchars($it['product_title']); ?></span>
                                                        <select name="return_qty[<?php echo (int)$it['id']; ?>]" aria-label="Quantity to return">
                                                            <?php for ($q = 0; $q <= (int)$it['quantity']; $q++): ?>
                                                                <option value="<?php echo $q; ?>" <?php echo ($q === (int)$it['quantity'] && count($ord['items']) === 1) ? 'selected' : ''; ?>><?php echo $q === 0 ? 'Keep' : 'Return ' . $q; ?></option>
                                                            <?php endfor; ?>
                                                        </select>
                                                    </label>
                                                <?php endforeach; ?>
                                                <label class="profile-return-field">Reason
                                                    <select name="return_reason" required>
                                                        <option value="">Choose a reason</option>
                                                        <?php foreach (RK_RETURN_REASONS as $rk => $rl): ?><option value="<?php echo $rk; ?>"><?php echo htmlspecialchars($rl); ?></option><?php endforeach; ?>
                                                    </select>
                                                </label>
                                                <label class="profile-return-field">Details <small>(optional)</small>
                                                    <textarea name="return_details" rows="2" maxlength="1000" placeholder="Tell us what went wrong. For damage, please keep the photos and unboxing video ready."></textarea>
                                                </label>
                                                <p class="profile-return-form__note">The saree must be unused, unwashed and unaltered, with tags and packaging intact.</p>
                                                <button type="submit" class="profile-order-btn profile-order-btn--primary">Send Return Request</button>
                                            </form>
                                        <?php endif; ?>

                                        <section class="profile-order-history" id="<?php echo htmlspecialchars($history_id); ?>" hidden aria-label="Order history for <?php echo htmlspecialchars($ord['order_number']); ?>">
                                            <div class="profile-order-history__facts">
                                                <div><span>Order placed</span><strong><?php echo date('d F Y, h:i A', strtotime($ord['created_at'])); ?></strong></div>
                                                <div><span>Order status</span><strong><?php echo htmlspecialchars($status_label); ?></strong></div>
                                                <div><span>Payment method</span><strong><?php echo htmlspecialchars($ord['payment_method'] ?? 'Not specified'); ?></strong></div>
                                                <div><span>Payment status</span><strong><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $ord['payment_status'] ?? 'pending'))); ?></strong></div>
                                                <div class="profile-order-history__address"><span>Delivery address</span><strong><?php echo htmlspecialchars($ord['customer_name'] ?? $customer['full_name']); ?><?php if (!empty($ord['customer_phone'])): ?> · <?php echo htmlspecialchars($ord['customer_phone']); ?><?php endif; ?></strong><p><?php echo nl2br(htmlspecialchars(implode(", ", array_filter([$ord['shipping_street'] ?? '', $ord['shipping_city'] ?? '', $ord['shipping_state'] ?? '', $ord['shipping_pincode'] ?? ''])))); ?></p></div>
                                            </div>

                                            <h3 class="profile-order-history__heading">Items in this order</h3>
                                            <?php if (!empty($ord['items'])): ?>
                                                <div class="profile-order-history__items">
                                                    <?php foreach ($ord['items'] as $item):
                                                        $item_img = !empty($item['product_image']) ? $item['product_image'] : 'assets/images/placeholder.jpg';
                                                        $matched_product = function_exists('rk_find_product') ? rk_find_product($shop_products, (int)$item['product_id']) : null;
                                                        $product_url = $matched_product ? rk_product_url($matched_product) : 'product-details?id=' . (int)$item['product_id'];
                                                        $review_url = $product_url . (strpos($product_url, '?') === false ? '?' : '&') . 'write-review=1#productReviewsSection';
                                                        $line_total = isset($item['total_price']) ? (float)$item['total_price'] : (float)$item['unit_price'] * (int)$item['quantity'];
                                                    ?>
                                                    <div class="profile-order-history__item">
                                                        <div class="profile-order-thumb"><img src="<?php echo htmlspecialchars($item_img); ?>" alt="<?php echo htmlspecialchars($item['product_title']); ?>"></div>
                                                        <div class="profile-order-details">
                                                            <a href="<?php echo htmlspecialchars($product_url); ?>" class="profile-order-title"><?php echo htmlspecialchars($item['product_title']); ?></a>
                                                            <div class="profile-order-specs"><span>Color: <strong><?php echo htmlspecialchars($item['color'] ?? 'Standard'); ?></strong></span><span>Blouse: <strong><?php echo htmlspecialchars($item['blouse'] ?? 'Unstitched'); ?></strong></span><span>Qty: <strong><?php echo (int)$item['quantity']; ?></strong></span></div>
                                                            <div class="profile-order-price">₹<?php echo number_format((float)$item['unit_price'], 2); ?> each · ₹<?php echo number_format($line_total, 2); ?> total</div>
                                                            <?php if (($ord['status'] ?? '') === 'delivered'): ?>
                                                                <a class="profile-order-review" href="<?php echo htmlspecialchars($review_url); ?>">Write a review</a>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <p class="profile-order-history__empty">Order item details are unavailable.</p>
                                            <?php endif; ?>

                                            <div class="profile-order-history__total">
                                                <?php if (isset($ord['subtotal'])): ?><span>Subtotal <strong>₹<?php echo number_format((float)$ord['subtotal'], 2); ?></strong></span><?php endif; ?>
                                                <?php if ((float)($ord['discount_amount'] ?? 0) > 0): ?><span>Coupon <?php echo htmlspecialchars((string)$ord['coupon_code']); ?> <strong>− ₹<?php echo number_format((float)$ord['discount_amount'], 2); ?></strong></span><?php endif; ?>
                                                <?php if (isset($ord['tax_amount'])): ?><span>Tax <strong>₹<?php echo number_format((float)$ord['tax_amount'], 2); ?></strong></span><?php endif; ?>
                                                <?php if(!empty($ord['wallet_paid_paise'])): ?><span>Wallet paid: Rs <?= number_format($ord['wallet_paid_paise']/100,2) ?> | Other payment: Rs <?= number_format(max(0,$ord['total_amount']-$ord['wallet_paid_paise']/100),2) ?><?php if(!empty($ord['wallet_refunded_paise'])): ?> | Wallet returned: Rs <?= number_format($ord['wallet_refunded_paise']/100,2) ?><?php endif; ?></span><?php endif; ?>
                                                <span>Order total <strong>₹<?php echo number_format((float)$ord['total_amount'], 2); ?></strong></span>
                                            </div>
                                            <?php foreach ($ord['refunds'] ?? [] as $rf):
                                                $rf_done = $rf['status'] === 'SUCCESS'; ?>
                                                <p class="profile-order-refund<?php echo $rf_done ? ' is-done' : ''; ?>">
                                                    <?php echo $rf_done ? 'Refunded' : 'Refund in progress:'; ?>
                                                    <strong>₹<?php echo number_format($rf['amount_paise'] / 100, 2); ?></strong>
                                                    <?php echo match ($rf['method']) { 'wallet' => 'to your RK wallet', 'bank' => 'to your bank account', default => 'to your original payment method' }; ?>
                                                    <?php if (!$rf_done && $rf['method'] === 'cashfree'): ?><span>· usually 5–7 working days</span><?php endif; ?>
                                                </p>
                                            <?php endforeach; ?>
                                        </section>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- TAB 3: SAVED ADDRESSES -->
                    <div class="profile-panel" id="tab-addresses">
                        <div class="profile-card">
                            <div class="profile-card-header">
                                <div>
                                    <h2 class="profile-card-heading">Saved Delivery Addresses</h2>
                                    <p class="profile-card-subheading">Manage your shipping destinations for instantaneous 1-click checkout.</p>
                                </div>
                                <button type="button" class="profile-action-btn" id="showAddAddressBtn">
                                    + ADD NEW ADDRESS
                                </button>
                            </div>

                            <!-- ADD ADDRESS FORM CARD (TOGGLEABLE) -->
                            <div id="addAddressFormCard" style="display: none; background: #fdfbf7; border: 1.5px dashed #dcd5c7; border-radius: 8px; padding: 22px; margin-bottom: 24px;">
                                <h3 id="addressFormTitle" style="font-size: 15px; font-weight: 600; margin: 0 0 16px; color: #1c1d22;">Add New Delivery Address</h3>
                                <form method="POST" action="profile" id="savedAddressForm">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                    <input type="hidden" name="action" id="addressFormAction" value="add_address">
                                    <input type="hidden" name="address_id" id="editAddressId" value="">

                                    <div class="profile-form-grid" style="margin-bottom: 16px;">
                                        <div class="profile-form-field">
                                            <label class="profile-form-label">Address Tag / Label</label>
                                            <select name="tag" id="addressTag" class="profile-form-select">
                                                <option value="PRIMARY RESIDENCE">Primary Residence</option>
                                                <option value="HOME">Home</option>
                                                <option value="WORK / STUDIO">Work / Studio</option>
                                                <option value="DELIVERY DESTINATION">Delivery Destination</option>
                                                <option value="OTHER">Other</option>
                                            </select>
                                        </div>
                                        <div class="profile-form-field">
                                            <label class="profile-form-label">Recipient Full Name</label>
                                            <input type="text" name="name" id="addressName" class="profile-form-input" placeholder="e.g. Ananya Reddy" required value="<?php echo htmlspecialchars($customer['full_name']); ?>">
                                        </div>
                                        <div class="profile-form-field">
                                            <label class="profile-form-label">Contact Mobile Number</label>
                                            <input type="tel" name="phone" id="addressPhone" class="profile-form-input" placeholder="e.g. 9876543210" required value="<?php echo htmlspecialchars($customer['phone']); ?>">
                                        </div>
                                        <div class="profile-form-field">
                                            <label class="profile-form-label">PIN Code</label>
                                            <input type="text" name="pincode" id="addressPincode" class="profile-form-input" placeholder="e.g. 500033" required>
                                        </div>
                                        <div class="profile-form-field" style="grid-column: 1 / -1;">
                                            <label class="profile-form-label">Street Address / Flat / Building / Landmark</label>
                                            <input type="text" name="street" id="addressStreet" class="profile-form-input" placeholder="e.g. Plot No. 42, Road No. 12, Jubilee Hills" required>
                                        </div>
                                        <div class="profile-form-field">
                                            <label class="profile-form-label">City / Town</label>
                                            <input type="text" name="city" id="addressCity" class="profile-form-input" placeholder="e.g. Kota" required>
                                        </div>
                                        <div class="profile-form-field">
                                            <label class="profile-form-label">State</label>
                                            <select name="state" id="addressState" class="profile-form-select" autocomplete="address-level1" required>
                                                <?php echo rk_indian_state_options('Rajasthan'); ?>
                                            </select>
                                        </div>
                                    </div>

                                    <div style="margin-bottom: 16px;">
                                        <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #4b4f5e; cursor: pointer;">
                                            <input type="checkbox" name="is_default" id="addressIsDefault" value="1" <?php echo empty($addresses) ? 'checked' : ''; ?>>
                                            <span>Set as my default shipping address</span>
                                        </label>
                                    </div>

                                    <div class="profile-form-actions">
                                        <button type="submit" class="profile-save-btn" id="addressSaveButton">SAVE ADDRESS</button>
                                        <button type="button" class="profile-cancel-btn" onclick="toggleAddAddressForm()">CANCEL</button>
                                    </div>
                                </form>
                            </div>

                            <!-- SAVED ADDRESSES GRID -->
                            <?php if (empty($addresses)): ?>
                                <div style="text-align: center; padding: 40px 20px; color: #7e818c;">
                                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#ccc" stroke-width="1.5" style="margin-bottom: 12px;"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                                    <p style="margin: 0 0 12px; font-size: 14px;">No addresses saved yet.</p>
                                    <button type="button" class="profile-action-btn" onclick="openAddAddressForm()">+ ADD FIRST ADDRESS</button>
                                </div>
                            <?php else: ?>
                                <div class="profile-address-grid">
                                    <?php foreach ($addresses as $addr): ?>
                                    <div class="profile-address-card <?php echo $addr['is_default'] ? 'is-default' : ''; ?>">
                                        <div class="profile-address-top">
                                            <?php if ($addr['is_default']): ?>
                                                <span class="profile-address-badge">DEFAULT</span>
                                            <?php else: ?>
                                                <span class="profile-address-badge profile-address-badge--alt"><?php echo htmlspecialchars($addr['tag']); ?></span>
                                            <?php endif; ?>
                                        </div>

                                        <h4 class="profile-address-name"><?php echo htmlspecialchars($addr['name']); ?></h4>
                                        <p class="profile-address-text">
                                            <?php echo htmlspecialchars($addr['street']); ?><br>
                                            <?php echo htmlspecialchars($addr['city']); ?>, <?php echo htmlspecialchars($addr['state']); ?> - <?php echo htmlspecialchars($addr['pincode']); ?><br>
                                            <span class="profile-address-phone">Mobile: <strong><?php echo htmlspecialchars($addr['phone']); ?></strong></span>
                                        </p>

                                        <div class="profile-address-actions">
                                            <button type="button" class="profile-address-action profile-address-action--edit js-edit-address"
                                                data-address="<?php echo htmlspecialchars(json_encode($addr), ENT_QUOTES, 'UTF-8'); ?>">Edit</button>
                                            <?php if (!$addr['is_default']): ?>
                                                <form method="POST" action="profile" style="display: inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                                    <input type="hidden" name="action" value="set_default_address">
                                                    <input type="hidden" name="address_id" value="<?php echo (int)$addr['id']; ?>">
                                                    <button type="submit" class="profile-address-action">Set as Default</button>
                                                </form>
                                            <?php endif; ?>
                                                <form method="POST" action="profile" style="display: inline;" onsubmit="return confirm('Delete this saved address?');">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                                    <input type="hidden" name="action" value="delete_address">
                                                    <input type="hidden" name="address_id" value="<?php echo (int)$addr['id']; ?>">
                                                    <button type="submit" class="profile-address-action profile-address-action--delete">Delete</button>
                                                </form>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="profile-panel" id="tab-try-saree">
                        <section class="profile-card profile-try-on" aria-labelledby="trySareeGalleryTitle">
                            <header class="profile-try-on__heading">
                                <h2 id="trySareeGalleryTitle">Try Saree Gallery</h2>
                                <span><?= rk_icon('lock', 14) ?> Only you</span>
                            </header>
                            <?php if (!$tryOnGallery): ?>
                                <div class="profile-try-on__empty">
                                    <?= rk_icon('gallery', 32, 1.4) ?>
                                    <p><?= $tryOnPage === 1 ? 'Your saree previews will appear here after you generate them.' : 'There are no previews on this page.' ?></p>
                                    <a href="shop">Browse sarees</a>
                                </div>
                            <?php else: ?>
                                <div class="profile-try-on__grid">
                                    <?php foreach ($tryOnGallery as $savedTryOn): ?>
                                        <?php $savedUrl = 'try-on-image?id=' . (int)$savedTryOn['id']; ?>
                                        <article class="profile-try-on__card">
                                            <a class="profile-try-on__photo" href="<?= $savedUrl ?>" aria-label="Enlarge preview for <?= htmlspecialchars($savedTryOn['product_title']) ?>">
                                                <img src="<?= $savedUrl ?>" alt="" loading="lazy" decoding="async" width="240" height="360">
                                                <span class="profile-try-on__expand"><?= rk_icon('expand', 17) ?></span>
                                            </a>
                                            <div class="profile-try-on__details">
                                                <time datetime="<?= date('Y-m-d', strtotime($savedTryOn['created_at'])) ?>"><?= date('d M Y', strtotime($savedTryOn['created_at'])) ?></time>
                                                <h3><?= htmlspecialchars($savedTryOn['product_title']) ?></h3>
                                                <div class="profile-try-on__actions">
                                                    <a class="profile-try-on__download" href="<?= $savedUrl ?>&amp;download=1"><?= rk_icon('download', 16) ?> Download</a>
                                                    <form method="post" action="profile">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                                        <input type="hidden" name="action" value="delete_try_on">
                                                        <input type="hidden" name="try_on_id" value="<?= (int)$savedTryOn['id'] ?>">
                                                        <button type="submit" class="profile-try-on__remove" title="Remove preview" aria-label="Remove preview for <?= htmlspecialchars($savedTryOn['product_title']) ?>"><?= rk_icon('trash', 17) ?></button>
                                                    </form>
                                                </div>
                                            </div>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                                <dialog class="profile-try-on__viewer" aria-labelledby="savedPreviewTitle">
                                    <header>
                                        <h3 id="savedPreviewTitle">Your saree preview</h3>
                                        <form method="dialog"><button type="submit" aria-label="Close preview"><?= rk_icon('close', 18) ?></button></form>
                                    </header>
                                    <div class="profile-try-on__full-photo"></div>
                                    <div class="profile-try-on__viewer-actions">
                                        <a class="profile-try-on__download"><?= rk_icon('download', 16) ?> Download</a>
                                        <?php if (count($tryOnGallery) > 1): ?>
                                            <div class="profile-try-on__step">
                                                <button type="button" data-direction="-1" aria-label="Previous preview"><?= rk_icon('chevron-left', 16) ?></button>
                                                <span role="status"></span>
                                                <button type="button" data-direction="1" aria-label="Next preview"><?= rk_icon('chevron-right', 16) ?></button>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </dialog>
                            <?php endif; ?>
                            <?php if ($tryOnPage > 1 || $hasMoreTryOns): ?>
                                <nav class="profile-try-on__pages" aria-label="Try-on gallery pages">
                                    <?php if ($tryOnPage > 1): ?><a href="profile?try_on_page=<?= $tryOnPage - 1 ?>#tab-try-saree">Newer previews</a><?php endif; ?>
                                    <?php if ($hasMoreTryOns): ?><a href="profile?try_on_page=<?= $tryOnPage + 1 ?>#tab-try-saree">Older previews</a><?php endif; ?>
                                </nav>
                            <?php endif; ?>
                        </section>
                    </div>

                    <!-- SECURITY & PASSWORD -->
                    <div class="profile-panel" id="tab-security">
                        <div class="profile-card">
                            <div class="profile-card-header">
                                <div>
                                    <h2 class="profile-card-heading">Security & Password</h2>
                                    <p class="profile-card-subheading">Update your password to keep your heritage account safe.</p>
                                </div>
                            </div>

                            <form method="POST" action="profile" class="profile-security-form" id="securityForm">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="action" value="update_password">

                                <div class="profile-form-field">
                                    <label for="currPass" class="profile-form-label">Current Password</label>
                                    <input type="password" id="currPass" name="curr_pass" class="profile-form-input" required placeholder="Enter current password" autocomplete="current-password">
                                </div>

                                <div class="profile-form-field">
                                    <label for="newPass" class="profile-form-label">New Password</label>
                                    <input type="password" id="newPass" name="new_pass" class="profile-form-input" required placeholder="Minimum 6 characters" minlength="6" autocomplete="new-password">
                                </div>

                                <div class="profile-form-field">
                                    <label for="confirmPass" class="profile-form-label">Confirm New Password</label>
                                    <input type="password" id="confirmPass" name="confirm_pass" class="profile-form-input" required placeholder="Re-enter new password" minlength="6" autocomplete="new-password">
                                </div>

                                <button type="submit" class="profile-save-btn" style="margin-top: 10px;">UPDATE PASSWORD</button>
                            </form>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>

</main>

<!-- TOAST NOTIFICATION -->
<div class="profile-toast-box" id="profileToastBox"></div>

<script src="assets/js/profile.js?v=<?php echo rk_asset_v('assets/js/profile.js'); ?>"></script>
<?php if ($profile_conflict_field !== null): ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.25/dist/sweetalert2.all.min.js" integrity="sha384-nLoOnA/BDh8A/jxqtckg4DumuCGOBYUnNJLZdQz/zfYNp3wcjGSoWTAzgko06G/2" crossorigin="anonymous"></script>
<?php endif; ?>

<script>
function openAddAddressForm() {
    const form = document.getElementById('savedAddressForm');
    if (form) form.reset();
    document.getElementById('addressFormTitle').textContent = 'Add New Delivery Address';
    document.getElementById('addressFormAction').value = 'add_address';
    document.getElementById('editAddressId').value = '';
    document.getElementById('addressSaveButton').textContent = 'SAVE ADDRESS';
    document.getElementById('addressName').value = <?php echo json_encode($customer['full_name'] ?? ''); ?>;
    document.getElementById('addressPhone').value = <?php echo json_encode($customer['phone'] ?? ''); ?>;
    document.getElementById('addressState').value = 'Rajasthan';
    document.getElementById('addressIsDefault').checked = <?php echo empty($addresses) ? 'true' : 'false'; ?>;
    const card = document.getElementById('addAddressFormCard');
    card.style.display = 'block';
    card.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function openEditAddressForm(address) {
    if (!address) return;
    const card = document.getElementById('addAddressFormCard');
    const form = document.getElementById('savedAddressForm');
    form.reset();
    document.getElementById('addressFormTitle').textContent = 'Edit Delivery Address';
    document.getElementById('addressFormAction').value = 'update_address';
    document.getElementById('editAddressId').value = address.id || '';
    document.getElementById('addressSaveButton').textContent = 'UPDATE ADDRESS';
    const tagSelect = document.getElementById('addressTag');
    const tagValue = address.tag || 'PRIMARY RESIDENCE';
    if (!Array.from(tagSelect.options).some(function (option) { return option.value === tagValue; })) {
        tagSelect.add(new Option(tagValue, tagValue));
    }
    tagSelect.value = tagValue;
    document.getElementById('addressName').value = address.name || '';
    document.getElementById('addressPhone').value = address.phone || '';
    document.getElementById('addressPincode').value = address.pincode || '';
    document.getElementById('addressStreet').value = address.street || '';
    document.getElementById('addressCity').value = address.city || '';
    const stateSelect = document.getElementById('addressState');
    const stateValue = address.state || '';
    const stateOption = Array.from(stateSelect.options).find(function (option) {
        return option.value.toLowerCase() === stateValue.toLowerCase();
    });
    if (stateOption) {
        stateSelect.value = stateOption.value;
    } else if (stateValue) {
        stateSelect.add(new Option(stateValue, stateValue, true, true));
    } else {
        stateSelect.value = '';
    }
    document.getElementById('addressIsDefault').checked = Number(address.is_default) === 1;
    card.style.display = 'block';
    card.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function toggleAddAddressForm() {
    const card = document.getElementById('addAddressFormCard');
    if (!card) return;
    const isShowing = (card.style.display === 'none' || card.style.display === '');
    card.style.display = isShowing ? 'block' : 'none';
    if (isShowing) {
        const headerH = (document.getElementById('siteHeader') ? document.getElementById('siteHeader').offsetHeight : 80);
        const rect = card.getBoundingClientRect();
        if (rect.top < headerH + 20 || rect.bottom > window.innerHeight) {
            window.scrollBy({
                top: rect.top - headerH - 24,
                behavior: 'smooth'
            });
        }
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const addBtn = document.getElementById('showAddAddressBtn');
    if (addBtn) {
        addBtn.addEventListener('click', openAddAddressForm);
    }
    document.querySelectorAll('.js-edit-address').forEach(function (button) {
        button.addEventListener('click', function () {
            try {
                openEditAddressForm(JSON.parse(this.dataset.address || '{}'));
            } catch (error) {
                showProfileToast('Unable to open this address. Please refresh and try again.');
            }
        });
    });

    // Request Return: show the form under its order
    document.querySelectorAll('[data-return-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var form = document.getElementById(btn.getAttribute('data-return-toggle'));
            if (!form) return;
            form.hidden = !form.hidden;
            if (!form.hidden) form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    });

    <?php if ($profile_conflict_field !== null): ?>
        const conflictField = document.getElementById(<?php echo json_encode($profile_conflict_field); ?>);
        const conflictMessage = <?php echo json_encode($toast_message); ?>;
        document.getElementById('toggleEditProfileBtn')?.click();
        if (window.Swal) {
            Swal.fire({
                icon: 'error',
                title: conflictField?.id === 'editEmail' ? 'Email address already used' : 'Mobile number already used',
                text: conflictMessage,
                confirmButtonText: 'Back to edit',
                returnFocus: false
            }).then(() => conflictField?.focus());
        } else {
            showProfileToast(conflictMessage);
            conflictField?.focus();
        }
    <?php elseif (!empty($toast_message)): ?>
        showProfileToast(<?php echo json_encode($toast_message); ?>);
    <?php endif; ?>
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
