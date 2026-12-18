<?php
/**
 * RK ADMIN — EXECUTIVE SETTINGS & PROFILE HUB
 * 
 * High-end architectural layout combining pure white workspace canvas,
 * dark executive profile sidebar, and punchy jewel icon badges.
 * Built with prepared PDO statements, CSRF tokens, and zero blue tints.
 */

require_once __DIR__ . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/meta-try-on.php';
require_admin_login();

$admin_title    = 'Settings';
$admin_subtitle = 'Manage administrator profile, credentials, and system preferences.';
$admin_page     = 'settings';

$success_msg = '';
$error_msg   = '';
$whatsAppSettings = dirname(__DIR__) . '/mobileapp/backend/whatsapp-admin-settings.php';
$hasWhatsAppSettings = rk_admin_is_super() && is_file($whatsAppSettings);
$allowed_tabs = ['tab-profile', 'tab-security', 'tab-preferences'];
if ($hasWhatsAppSettings) $allowed_tabs[] = 'whatsapp-notifications';
if (rk_admin_is_super()) {
    $allowed_tabs[] = 'meta-ai-try-on';
    $success_msg = $_SESSION['meta_try_on_notice'] ?? '';
    unset($_SESSION['meta_try_on_notice']);
}
$active_tab   = isset($_GET['tab']) && in_array($_GET['tab'], $allowed_tabs, true) ? $_GET['tab'] : 'tab-profile';

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

if ($hasWhatsAppSettings && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'save_whatsapp') {
    require $whatsAppSettings;
}

// Fetch current administrator record
$admin = get_current_admin();
if (!$admin) {
    header('Location: login');
    exit;
}

// --------------------------------------------------------------------------
// PROCESS FORM SUBMISSIONS
// --------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $action     = $_POST['action'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $error_msg = 'Security token invalid or session expired. Please refresh and try again.';
    } elseif ($action === 'save_meta_try_on') {
        $active_tab = 'meta-ai-try-on';
        if (!rk_admin_is_super()) {
            http_response_code(403);
            exit;
        }
        $key = is_string($_POST['meta_api_key'] ?? null) ? trim($_POST['meta_api_key']) : '';
        try {
            if (($_POST['remove_meta_key'] ?? '') === '1') {
                $pdo->exec("DELETE FROM meta_try_on_settings WHERE id = 1");
                $success_msg = 'Meta AI try-on disabled.';
            } elseif (!preg_match('/^[!-~]{1,512}$/D', $key)) {
                $error_msg = 'Enter a valid Meta Model API key.';
            } else {
                require_once dirname(__DIR__) . '/includes/cashfree.php';
                rk_cf_ensure_key();
                $stmt = $pdo->prepare("INSERT INTO meta_try_on_settings (id, api_key) VALUES (1, ?) ON DUPLICATE KEY UPDATE api_key = VALUES(api_key)");
                $stmt->execute([rk_cf_encrypt($key)]);
                $success_msg = 'Meta AI API key saved.';
            }
        } catch (Throwable $e) {
            $error_msg = 'The Meta AI key could not be saved.';
        }
        if ($success_msg !== '') {
            $_SESSION['meta_try_on_notice'] = $success_msg;
            header('Location: settings?tab=meta-ai-try-on#meta-ai-try-on', true, 303);
            exit;
        }
    } elseif ($action === 'update_profile') {
        $active_tab = 'tab-profile';

        $name          = trim($_POST['name'] ?? '');
        $email         = trim($_POST['email'] ?? '');
        $phone         = trim($_POST['phone'] ?? '');
        $remove_avatar = isset($_POST['remove_avatar']) && $_POST['remove_avatar'] === '1';

        // Validation
        if ($name === '' || $email === '' || $phone === '') {
            $error_msg = 'Name, email, and phone number are required.';
        } elseif (strlen($name) < 2) {
            $error_msg = 'Full name must be at least 2 characters.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_msg = 'Please enter a valid email address.';
        } elseif (strlen(preg_replace('/[^0-9]/', '', $phone)) < 8) {
            $error_msg = 'Please enter a valid phone or mobile number.';
        } else {
            // Check if email already taken by another admin
            $chk_stmt = $pdo->prepare("SELECT `id` FROM `admin_users` WHERE `email` = :email AND `id` != :id LIMIT 1");
            $chk_stmt->execute([':email' => $email, ':id' => $admin['id']]);
            if ($chk_stmt->fetch()) {
                $error_msg = 'Another administrator is already using this email address.';
            } else {
                $current_avatar = $admin['avatar'];
                $new_avatar     = $current_avatar;

                // 1. Handle Avatar Removal
                if ($remove_avatar) {
                    $new_avatar = null;
                }

                // 2. Handle Avatar File Upload
                if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                    $stored = rk_store_upload($_FILES['avatar'], [
                        'dir'         => dirname(__DIR__) . '/uploads/avatars/',
                        'rel'         => 'uploads/avatars/',
                        'dir_mode'    => 0755,
                        'name'        => 'avatar_' . $admin['id'] . '_' . time() . '_' . bin2hex(random_bytes(4)),
                        'max_mb'      => 4,
                        'check_image' => true,
                        'msg_size'    => 'Profile picture must not exceed 4MB.',
                        'msg_mime'    => 'Invalid or corrupt image file.',
                        'msg_save'    => 'Failed to save uploaded image. Please check server permissions.',
                    ], $upload_error);

                    if ($stored === false) {
                        $error_msg = $upload_error;
                    } else {
                        $new_avatar = $stored;
                    }
                }

                if (isset($_FILES['avatar']) && !in_array($_FILES['avatar']['error'], [UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE], true)) {
                    $error_msg = 'Profile photo upload failed. Please choose the image again (maximum 4MB).';
                }

                // Update Database
                if ($error_msg === '') {
                    $upd_stmt = $pdo->prepare("
                        UPDATE `admin_users`
                        SET `name` = :name, `email` = :email, `phone` = :phone, `avatar` = :avatar, `updated_at` = NOW()
                        WHERE `id` = :id
                    ");
                    $upd_stmt->execute([
                        ':name'   => $name,
                        ':email'  => $email,
                        ':phone'  => $phone,
                        ':avatar' => $new_avatar,
                        ':id'     => $admin['id']
                    ]);

                    // Delete the replaced file only after the new database value is saved.
                    if (!empty($current_avatar) && $current_avatar !== $new_avatar) {
                        $avatar_root = realpath(dirname(__DIR__) . '/uploads/avatars');
                        $old_file_path = realpath(dirname(__DIR__) . '/' . ltrim($current_avatar, '/'));
                        if ($avatar_root && $old_file_path && strpos($old_file_path, $avatar_root . DIRECTORY_SEPARATOR) === 0 && is_file($old_file_path)) {
                            @unlink($old_file_path);
                        }
                    }

                    // Refresh admin record
                    $admin = get_current_admin();
                    $success_msg = 'Administrator profile details updated successfully!';
                }
            }
        }

    } elseif ($action === 'update_password') {
        $active_tab = 'tab-security';

        $current_pwd = $_POST['current_password'] ?? '';
        $new_pwd     = $_POST['new_password'] ?? '';
        $confirm_pwd = $_POST['confirm_password'] ?? '';

        if ($current_pwd === '' || $new_pwd === '' || $confirm_pwd === '') {
            $error_msg = 'All password fields are required.';
        } elseif (strlen($new_pwd) < 8) {
            $error_msg = 'New password must be at least 8 characters long.';
        } elseif ($new_pwd !== $confirm_pwd) {
            $error_msg = 'New password and confirmation do not match.';
        } else {
            // Verify current password with database
            $pwd_stmt = $pdo->prepare("SELECT `password` FROM `admin_users` WHERE `id` = :id LIMIT 1");
            $pwd_stmt->execute([':id' => $admin['id']]);
            $db_pwd = $pwd_stmt->fetchColumn();

            if (!$db_pwd || !password_verify($current_pwd, $db_pwd)) {
                $error_msg = 'Current password is incorrect. Verification failed.';
            } else {
                $new_hash = password_hash($new_pwd, PASSWORD_BCRYPT);
                $upd_pwd_stmt = $pdo->prepare("UPDATE `admin_users` SET `password` = :pwd, `updated_at` = NOW() WHERE `id` = :id");
                $upd_pwd_stmt->execute([':pwd' => $new_hash, ':id' => $admin['id']]);

                $success_msg = 'Your security password has been changed successfully!';
            }
        }

    } elseif ($action === 'update_preferences') {
        $active_tab = 'tab-preferences';
        $_SESSION['admin_pref_order_alerts'] = isset($_POST['pref_order_alerts']);
        $_SESSION['admin_pref_stock_alerts'] = isset($_POST['pref_stock_alerts']);
        $_SESSION['admin_pref_daily_digest'] = isset($_POST['pref_daily_digest']);

        $success_msg = 'Notification preferences updated successfully!';
    }
}

// Compute initials and avatar URL
$admin_name     = $admin['name'] ?? 'Radhika Sharma';
$admin_email    = $admin['email'] ?? 'admin@clothingstore.com';
$admin_phone    = $admin['phone'] ?? '+91 98765 43210';
$admin_role     = $admin['role'] ?? 'Store Manager';
$admin_created  = !empty($admin['created_at']) ? date('M j, Y', strtotime($admin['created_at'])) : 'Sep 5, 2026';
$admin_updated  = !empty($admin['updated_at']) ? date('M j, Y, H:i', strtotime($admin['updated_at'])) : 'Today';

$default_pfp       = 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=100&auto=format&fit=crop&q=80';
$has_custom_avatar = !empty($admin['avatar']) && file_exists(dirname(__DIR__) . '/' . $admin['avatar']);
$avatar_url        = $has_custom_avatar ? htmlspecialchars(rk_admin_image_url($admin['avatar'])) : $default_pfp;
$has_avatar        = true;

$parts          = explode(' ', $admin_name);
$admin_initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));

// Preferences defaults
$pref_orders = $_SESSION['admin_pref_order_alerts'] ?? true;
$pref_stock  = $_SESSION['admin_pref_stock_alerts'] ?? true;
$pref_digest = $_SESSION['admin_pref_daily_digest'] ?? false;

require __DIR__ . '/includes/header.php';
?>

<!-- Dedicated Punchy Executive Settings Stylesheet -->
<link rel="stylesheet" href="assets/css/admin-settings.css?v=<?php echo rk_asset_v('assets/css/admin-settings.css'); ?>">

<div class="admin-settings-container">

    <!-- Page Header & Live Status -->
    <header class="admin-settings-header">
        <div class="admin-settings-header__title-group">
            <h1 class="admin-settings-header__title">Account &amp; System Settings</h1>
            <p class="admin-settings-header__desc">Manage your administrator credentials, profile identity, security, and alert notifications.</p>
        </div>
        <div class="admin-settings-header__status">
            <span class="admin-settings-header__status-dot"></span>
            <span>System Online &middot; Verified Administrator</span>
        </div>
    </header>

    <!-- Contextual Flash Alerts -->
    <?php if ($success_msg !== ''): ?>
        <div class="admin-settings-alert admin-settings-alert--success" role="alert">
            <div class="admin-settings-alert__body">
                <i class="bi bi-check-circle-fill admin-settings-alert__icon" aria-hidden="true"></i>
                <span><?php echo htmlspecialchars($success_msg); ?></span>
            </div>
            <button type="button" class="admin-settings-alert__close" data-dismiss-alert aria-label="Dismiss alert">&times;</button>
        </div>
    <?php endif; ?>

    <?php if ($error_msg !== ''): ?>
        <div class="admin-settings-alert admin-settings-alert--error" role="alert">
            <div class="admin-settings-alert__body">
                <i class="bi bi-exclamation-triangle-fill admin-settings-alert__icon" aria-hidden="true"></i>
                <span><?php echo htmlspecialchars($error_msg); ?></span>
            </div>
            <button type="button" class="admin-settings-alert__close" data-dismiss-alert aria-label="Dismiss alert">&times;</button>
        </div>
    <?php endif; ?>

    <!-- Two-Column Executive Architecture -->
    <div class="admin-settings-grid">

        <!-- ==============================================================
             LEFT COLUMN: SLEEK OBSIDIAN DARK PROFILE CARD (DARK AREA)
             ============================================================== -->
        <aside class="admin-dark-profile-card">

            <!-- Avatar with Punchy Coral Ring & Edit Trigger -->
            <div class="admin-dark-pfp-wrap">
                <div class="admin-dark-pfp-circle">
                    <img id="sidebarAvatarImg" class="admin-dark-pfp-img" src="<?php echo $avatar_url; ?>" alt="<?php echo htmlspecialchars($admin_name); ?>" style="<?php echo $has_avatar ? '' : 'display:none;'; ?>">
                    <span id="sidebarFallback" class="admin-dark-pfp-initials" style="<?php echo $has_avatar ? 'display:none;' : ''; ?>">
                        <?php echo htmlspecialchars($admin_initials); ?>
                    </span>
                </div>
                <button type="button" class="admin-dark-pfp-badge-btn" id="cameraChangeBtn" title="Choose new profile picture" aria-label="Change profile photo">
                    <i class="bi bi-camera-fill"></i>
                </button>
            </div>

            <h2 class="admin-dark-profile__name"><?php echo htmlspecialchars($admin_name); ?></h2>
            <span class="admin-dark-profile__role">
                <i class="bi bi-shield-lock-fill"></i> <?php echo htmlspecialchars($admin_role); ?>
            </span>

            <!-- Dark Glass Metadata Box -->
            <div class="admin-dark-meta-box">
                <div class="admin-dark-meta-row">
                    <span class="admin-dark-meta-label"><i class="bi bi-hash"></i> Admin ID</span>
                    <span class="admin-dark-meta-val admin-dark-meta-val--gold">ADM-00<?php echo (int)$admin['id']; ?></span>
                </div>
                <div class="admin-dark-meta-row">
                    <span class="admin-dark-meta-label"><i class="bi bi-envelope"></i> Email</span>
                    <span class="admin-dark-meta-val" title="<?php echo htmlspecialchars($admin_email); ?>">
                        <?php echo htmlspecialchars($admin_email); ?>
                    </span>
                </div>
                <div class="admin-dark-meta-row">
                    <span class="admin-dark-meta-label"><i class="bi bi-telephone"></i> Mobile</span>
                    <span class="admin-dark-meta-val"><?php echo htmlspecialchars($admin_phone); ?></span>
                </div>
                <div class="admin-dark-meta-row">
                    <span class="admin-dark-meta-label"><i class="bi bi-calendar3"></i> Joined</span>
                    <span class="admin-dark-meta-val"><?php echo htmlspecialchars($admin_created); ?></span>
                </div>
            </div>

            <!-- Dark Tab Navigation with Punchy Colored Jewel Icons -->
            <nav class="admin-dark-nav" aria-label="Settings Categories">
                <button type="button" class="admin-dark-nav-item <?php echo $active_tab === 'tab-profile' ? 'is-active' : ''; ?>" data-settings-tab="tab-profile" aria-selected="<?php echo $active_tab === 'tab-profile' ? 'true' : 'false'; ?>">
                    <span class="admin-tab-icon-box admin-tab-icon-box--coral">
                        <i class="bi bi-person-fill"></i>
                    </span>
                    <span>Profile &amp; Identity</span>
                </button>

                <button type="button" class="admin-dark-nav-item <?php echo $active_tab === 'tab-security' ? 'is-active' : ''; ?>" data-settings-tab="tab-security" aria-selected="<?php echo $active_tab === 'tab-security' ? 'true' : 'false'; ?>">
                    <span class="admin-tab-icon-box admin-tab-icon-box--purple">
                        <i class="bi bi-shield-lock-fill"></i>
                    </span>
                    <span>Security &amp; Password</span>
                </button>

                <button type="button" class="admin-dark-nav-item <?php echo $active_tab === 'tab-preferences' ? 'is-active' : ''; ?>" data-settings-tab="tab-preferences" aria-selected="<?php echo $active_tab === 'tab-preferences' ? 'true' : 'false'; ?>">
                    <span class="admin-tab-icon-box admin-tab-icon-box--emerald">
                        <i class="bi bi-bell-fill"></i>
                    </span>
                    <span>System Notifications</span>
                </button>
                <?php if (rk_admin_is_super()): ?>
                    <button type="button" class="admin-dark-nav-item<?= $active_tab === 'meta-ai-try-on' ? ' is-active' : '' ?>" data-settings-tab="meta-ai-try-on" aria-selected="<?= $active_tab === 'meta-ai-try-on' ? 'true' : 'false' ?>">
                        <span class="admin-tab-icon-box admin-tab-icon-box--purple"><i class="bi bi-stars" aria-hidden="true"></i></span>
                        <span>Meta AI Try-On</span>
                    </button>
                    <?php if ($hasWhatsAppSettings): ?>
                        <button type="button" class="admin-dark-nav-item<?= $active_tab === 'whatsapp-notifications' ? ' is-active' : '' ?>" data-settings-tab="whatsapp-notifications" aria-selected="<?= $active_tab === 'whatsapp-notifications' ? 'true' : 'false' ?>">
                            <span class="admin-tab-icon-box admin-tab-icon-box--emerald"><i class="bi bi-whatsapp" aria-hidden="true"></i></span>
                            <span>WhatsApp Notifications</span>
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
            </nav>

        </aside>

        <!-- ==============================================================
             RIGHT COLUMN: PURE BRIGHT WHITE WORKSPACE CANVAS
             ============================================================== -->
        <main class="admin-settings-workspace">

            <!-- ----------------------------------------------------------
                 TAB 1: PROFILE & IDENTITY
                 ---------------------------------------------------------- -->
            <section class="admin-settings-panel <?php echo $active_tab === 'tab-profile' ? 'is-active' : ''; ?>" id="tab-profile" aria-labelledby="headingProfile">
                <header class="admin-panel-head">
                    <div class="admin-panel-title-wrap">
                        <h2 class="admin-panel-title" id="headingProfile">Personal Information &amp; Avatar</h2>
                        <p class="admin-panel-desc">Update your display photo, official legal name, and verified work contact details.</p>
                    </div>
                </header>

                <form action="settings" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
                    <input type="hidden" name="action" value="update_profile">
                    <input type="hidden" name="remove_avatar" id="removeAvatarInput" value="0">

                    <!-- Hidden File Input for Avatar Upload -->
                    <input type="file" id="avatarFileInput" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" class="admin-visually-hidden">

                    <!-- Redesigned Avatar Uploader Card -->
                    <div class="admin-avatar-card">
                        <div class="admin-avatar-card__preview">
                            <img id="previewBoxImg" src="<?php echo $avatar_url; ?>" alt="Avatar preview" style="<?php echo $has_avatar ? '' : 'display:none;'; ?>">
                            <span id="previewBoxFallback" class="admin-avatar-card__fallback" style="<?php echo $has_avatar ? 'display:none;' : ''; ?>">
                                <?php echo htmlspecialchars($admin_initials); ?>
                            </span>
                        </div>
                        <div class="admin-avatar-card__info">
                            <div class="admin-avatar-card__title">Administrator Profile Photo</div>
                            <div class="admin-avatar-card__actions">
                                <button type="button" class="admin-btn-action admin-btn-action--primary admin-btn-action--sm" id="triggerAvatarChoose">
                                    <i class="bi bi-cloud-arrow-up-fill" style="color: var(--punch-coral);"></i> <span class="admin-btn-text" style="color: #ffffff !important;">Choose Photo</span>
                                </button>
                                <button type="button" class="admin-btn-action admin-btn-action--danger-outline admin-btn-action--sm" id="removeAvatarBtn" style="<?php echo $has_custom_avatar ? '' : 'display:none;'; ?>">
                                    <i class="bi bi-trash3-fill"></i> <span class="admin-btn-text">Remove Photo</span>
                                </button>
                            </div>
                            <span class="admin-avatar-card__hint">
                                Supports high-resolution JPG, PNG, or WEBP (up to 4MB).
                            </span>
                        </div>
                    </div>

                    <!-- Name & Email Row -->
                    <div class="admin-form-row-2">
                        <!-- Full Legal Name -->
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="settingName">Full Legal Name</label>
                            <div class="admin-input-group">
                                <span class="admin-field-icon admin-field-icon--coral">
                                    <i class="bi bi-person-fill"></i>
                                </span>
                                <input type="text" id="settingName" name="name" class="admin-input-control"
                                       value="<?php echo htmlspecialchars($admin_name); ?>" required autocomplete="name">
                            </div>
                            <span class="admin-form-helper-text">Official name printed on purchase orders and generated reports.</span>
                        </div>

                        <!-- Work Email -->
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="settingEmail">
                                <span>Work Email Address</span>
                                <span class="admin-form-label-tag admin-form-label-tag--verified">
                                    <i class="bi bi-check-circle-fill"></i> Verified Work Email
                                </span>
                            </label>
                            <div class="admin-input-group">
                                <span class="admin-field-icon admin-field-icon--amber">
                                    <i class="bi bi-envelope-fill"></i>
                                </span>
                                <input type="email" id="settingEmail" name="email" class="admin-input-control"
                                       value="<?php echo htmlspecialchars($admin_email); ?>" required autocomplete="email">
                            </div>
                            <span class="admin-form-helper-text">Used for security verifications and portal sign-in.</span>
                        </div>
                    </div>

                    <!-- Phone & Role Row -->
                    <div class="admin-form-row-2">
                        <!-- Mobile / Phone -->
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="settingPhone">Mobile / Phone Number</label>
                            <div class="admin-input-group">
                                <span class="admin-field-icon admin-field-icon--emerald">
                                    <i class="bi bi-telephone-fill"></i>
                                </span>
                                <input type="tel" id="settingPhone" name="phone" class="admin-input-control"
                                       value="<?php echo htmlspecialchars($admin_phone); ?>" required autocomplete="tel">
                            </div>
                            <span class="admin-form-helper-text">Primary contact line for emergency operational alerts.</span>
                        </div>

                        <!-- Role -->
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="settingRole">
                                <span>Assigned Access Role</span>
                                <span class="admin-form-label-tag admin-form-label-tag--locked">Superadmin Managed</span>
                            </label>
                            <div class="admin-input-group">
                                <span class="admin-field-icon admin-field-icon--dark">
                                    <i class="bi bi-shield-shaded"></i>
                                </span>
                                <input type="text" id="settingRole" class="admin-input-control"
                                       value="<?php echo htmlspecialchars($admin_role); ?>" readonly disabled>
                            </div>
                            <span class="admin-form-helper-text">Privileges are managed exclusively via the Superadmin root console.</span>
                        </div>
                    </div>

                    <!-- Form Action Bar -->
                    <div class="admin-form-actions-bar">
                        <button type="reset" class="admin-btn-action admin-btn-action--secondary">
                            Reset
                        </button>
                        <button type="submit" class="admin-btn-action admin-btn-action--primary">
                            <i class="bi bi-check2-circle" style="color: var(--punch-coral);"></i> <span class="admin-btn-text" style="color: #ffffff !important;">Save Profile Details</span>
                        </button>
                    </div>
                </form>
            </section>

            <!-- ----------------------------------------------------------
                 TAB 2: SECURITY & PASSWORD
                 ---------------------------------------------------------- -->
            <section class="admin-settings-panel <?php echo $active_tab === 'tab-security' ? 'is-active' : ''; ?>" id="tab-security" aria-labelledby="headingSecurity">
                <header class="admin-panel-head">
                    <div class="admin-panel-title-wrap">
                        <h2 class="admin-panel-title" id="headingSecurity">Security &amp; Password Management</h2>
                        <p class="admin-panel-desc">Update your administrative credentials and manage encrypted password policies.</p>
                    </div>
                </header>

                <form action="settings" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
                    <input type="hidden" name="action" value="update_password">

                    <!-- Dark Security Callout Banner -->
                    <div class="admin-dark-security-banner">
                        <i class="bi bi-shield-lock-fill"></i>
                        <div>
                            <div class="admin-dark-security-banner__title">Encrypted Bcrypt 256-Bit Protection</div>
                            <div class="admin-dark-security-banner__desc">
                                All administrator passwords are salted and secured with Bcrypt cryptography. Use a combination of uppercase letters, numbers, and symbols.
                            </div>
                        </div>
                    </div>

                    <!-- Current Password -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="currentPasswordInput">Current Security Password</label>
                        <div class="admin-input-group">
                            <span class="admin-field-icon admin-field-icon--amber">
                                <i class="bi bi-key-fill"></i>
                            </span>
                            <input type="password" id="currentPasswordInput" name="current_password" class="admin-input-control admin-input-control--has-toggle"
                                   placeholder="Enter your current password" required autocomplete="current-password">
                            <button type="button" class="admin-input-eye-btn" data-toggle-password="currentPasswordInput" title="Toggle visibility" aria-label="Toggle password visibility">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <span class="admin-form-helper-text">Required to authenticate changes before updating password credentials.</span>
                    </div>

                    <!-- New Password & Confirm Password Row -->
                    <div class="admin-form-row-2">
                        <!-- New Password -->
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="newPasswordInput">New Security Password</label>
                            <div class="admin-input-group">
                                <span class="admin-field-icon admin-field-icon--purple">
                                    <i class="bi bi-lock-fill"></i>
                                </span>
                                <input type="password" id="newPasswordInput" name="new_password" class="admin-input-control admin-input-control--has-toggle"
                                       placeholder="Minimum 8 characters" required autocomplete="new-password">
                                <button type="button" class="admin-input-eye-btn" data-toggle-password="newPasswordInput" title="Toggle visibility" aria-label="Toggle password visibility">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <!-- Real-time Strength Meter -->
                            <div class="admin-pwd-meter">
                                <div class="admin-pwd-meter__bars">
                                    <span class="admin-pwd-meter__segment"></span>
                                    <span class="admin-pwd-meter__segment"></span>
                                    <span class="admin-pwd-meter__segment"></span>
                                    <span class="admin-pwd-meter__segment"></span>
                                </div>
                                <span class="admin-pwd-meter__text" id="strengthText">Minimum 8 characters</span>
                            </div>
                        </div>

                        <!-- Confirm Password -->
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="confirmPasswordInput">Confirm New Password</label>
                            <div class="admin-input-group">
                                <span class="admin-field-icon admin-field-icon--emerald">
                                    <i class="bi bi-shield-check"></i>
                                </span>
                                <input type="password" id="confirmPasswordInput" name="confirm_password" class="admin-input-control admin-input-control--has-toggle"
                                       placeholder="Re-type new password" required autocomplete="new-password">
                                <button type="button" class="admin-input-eye-btn" data-toggle-password="confirmPasswordInput" title="Toggle visibility" aria-label="Toggle password visibility">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <span class="admin-form-helper-text" id="passwordMatchHelper">Must match new password exactly.</span>
                        </div>
                    </div>

                    <!-- Form Action Bar -->
                    <div class="admin-form-actions-bar">
                        <button type="submit" class="admin-btn-action admin-btn-action--primary">
                            <i class="bi bi-lock-fill" style="color: var(--punch-coral);"></i> <span class="admin-btn-text" style="color: #ffffff !important;">Update Password Credentials</span>
                        </button>
                    </div>
                </form>
            </section>

            <!-- ----------------------------------------------------------
                 TAB 3: SYSTEM NOTIFICATIONS & ALERTS
                 ---------------------------------------------------------- -->
            <section class="admin-settings-panel <?php echo $active_tab === 'tab-preferences' ? 'is-active' : ''; ?>" id="tab-preferences" aria-labelledby="headingPreferences">
                <header class="admin-panel-head">
                    <div class="admin-panel-title-wrap">
                        <h2 class="admin-panel-title" id="headingPreferences">Administrative Notifications &amp; Alerts</h2>
                        <p class="admin-panel-desc">Configure automated store alerts, inventory monitoring notices, and executive summaries.</p>
                    </div>
                </header>

                <form action="settings" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
                    <input type="hidden" name="action" value="update_preferences">

                    <div class="admin-notif-list">
                        <!-- Row 1: Instant Orders -->
                        <div class="admin-notif-row">
                            <div class="admin-notif-row__left">
                                <span class="admin-notif-icon-box admin-notif-icon-box--emerald">
                                    <i class="bi bi-bag-check-fill"></i>
                                </span>
                                <div class="admin-notif-row__text">
                                    <div class="admin-notif-row__title">Instant Storefront Order Alerts</div>
                                    <div class="admin-notif-row__desc">Receive real-time notifications whenever a customer completes checkout on the storefront.</div>
                                </div>
                            </div>
                            <label class="admin-toggle-switch">
                                <input type="checkbox" name="pref_order_alerts" value="1" <?php echo $pref_orders ? 'checked' : ''; ?>>
                                <span class="admin-toggle-slider"></span>
                            </label>
                        </div>

                        <!-- Row 2: Stock Warnings -->
                        <div class="admin-notif-row">
                            <div class="admin-notif-row__left">
                                <span class="admin-notif-icon-box admin-notif-icon-box--amber">
                                    <i class="bi bi-box-seam-fill"></i>
                                </span>
                                <div class="admin-notif-row__text">
                                    <div class="admin-notif-row__title">Low Stock &amp; Inventory Threshold Warnings</div>
                                    <div class="admin-notif-row__desc">Trigger urgent warnings when product inventory drops below 3 pieces for any SKU.</div>
                                </div>
                            </div>
                            <label class="admin-toggle-switch">
                                <input type="checkbox" name="pref_stock_alerts" value="1" <?php echo $pref_stock ? 'checked' : ''; ?>>
                                <span class="admin-toggle-slider"></span>
                            </label>
                        </div>

                        <!-- Row 3: Daily Digest -->
                        <div class="admin-notif-row">
                            <div class="admin-notif-row__left">
                                <span class="admin-notif-icon-box admin-notif-icon-box--purple">
                                    <i class="bi bi-bar-chart-fill"></i>
                                </span>
                                <div class="admin-notif-row__text">
                                    <div class="admin-notif-row__title">Daily Morning Executive Digest</div>
                                    <div class="admin-notif-row__desc">Receive an email snapshot every morning at 08:00 AM with sales turnover and fulfillment pipeline stats.</div>
                                </div>
                            </div>
                            <label class="admin-toggle-switch">
                                <input type="checkbox" name="pref_daily_digest" value="1" <?php echo $pref_digest ? 'checked' : ''; ?>>
                                <span class="admin-toggle-slider"></span>
                            </label>
                        </div>
                    </div>

                    <!-- Form Action Bar -->
                    <div class="admin-form-actions-bar">
                        <button type="submit" class="admin-btn-action admin-btn-action--primary">
                            <i class="bi bi-check2-circle" style="color: var(--punch-coral);"></i> <span class="admin-btn-text" style="color: #ffffff !important;">Save Notification Preferences</span>
                        </button>
                    </div>
                </form>
            </section>

            <?php if (rk_admin_is_super()): ?>
                <?php $metaTryOnConfigured = rk_meta_try_on_key($pdo) !== ''; ?>
                <section class="admin-settings-panel<?= $active_tab === 'meta-ai-try-on' ? ' is-active' : '' ?>" id="meta-ai-try-on" aria-labelledby="metaTryOnHeading">
                    <header class="admin-panel-head admin-meta-ai__header">
                        <div class="admin-panel-title-wrap">
                            <h2 class="admin-panel-title" id="metaTryOnHeading">Meta AI Virtual Try-On</h2>
                            <p class="admin-panel-desc">Manage the key that enables AI previews on product pages.</p>
                        </div>
                        <span class="admin-meta-ai__status<?= $metaTryOnConfigured ? ' is-configured' : '' ?>">
                            <?= $metaTryOnConfigured ? 'Key saved' : 'Not configured' ?>
                        </span>
                    </header>
                    <form class="admin-meta-ai__form" method="post" action="settings?tab=meta-ai-try-on#meta-ai-try-on">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">
                        <input type="hidden" name="action" value="save_meta_try_on">
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="metaApiKey"><?= $metaTryOnConfigured ? 'Replacement API key' : 'Meta Model API key' ?></label>
                            <input type="password" name="meta_api_key" id="metaApiKey" maxlength="512" autocomplete="new-password" class="admin-input-control" placeholder="Paste your Meta Model API key" aria-describedby="metaKeyHelp" required>
                            <span class="admin-form-helper-text" id="metaKeyHelp">Keys are stored encrypted. The saved key is never displayed here.</span>
                        </div>
                        <button type="submit" class="admin-btn admin-btn--primary"><?= $metaTryOnConfigured ? 'Update API key' : 'Save API key' ?></button>
                    </form>
                    <?php if ($metaTryOnConfigured): ?>
                        <form class="admin-meta-ai__remove" method="post" action="settings?tab=meta-ai-try-on#meta-ai-try-on">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(get_csrf_token()) ?>">
                            <input type="hidden" name="action" value="save_meta_try_on">
                            <p class="admin-panel-desc">Removing the key hides AI try-on from product pages.</p>
                            <button type="submit" name="remove_meta_key" value="1" class="admin-btn admin-btn--danger">Disable and remove key</button>
                        </form>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
            <?php if ($hasWhatsAppSettings) require $whatsAppSettings; ?>
        </main>

    </div>

</div>

<!-- Settings Interaction Script -->
<script src="assets/js/admin-settings.js?v=<?php echo rk_asset_v('assets/js/admin-settings.js'); ?>"></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
