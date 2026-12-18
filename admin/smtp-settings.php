<?php
/**
 * RK ADMIN — SIMPLE & SOBER SMTP MAIL SETTINGS
 * 
 * Clean, minimal outgoing mail configuration and test delivery
 * matching the RK Admin executive aesthetic.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/../includes/mailer.php';

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

$current_admin = get_current_admin();
$admin_email   = $current_admin['email'] ?? 'admin@clothingstore.com';

// --------------------------------------------------------------------------
// 1. AJAX & POST REQUEST DISPATCHER
// --------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $is_ajax    = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    $csrf_token = $_POST['csrf_token'] ?? '';
    $action     = trim($_POST['action'] ?? '');

    $response = ['success' => false, 'message' => ''];

    if (!verify_csrf_token($csrf_token)) {
        $response['message'] = 'Security validation failed or session expired. Please refresh the page.';
    } elseif ($action === 'save_settings') {
        $host       = trim($_POST['smtp_host'] ?? '');
        $port       = (int)($_POST['smtp_port'] ?? 587);
        $encryption = in_array($_POST['smtp_encryption'] ?? '', ['tls', 'ssl', 'none'], true) ? $_POST['smtp_encryption'] : 'tls';
        $auth       = !empty($_POST['smtp_auth']) ? 1 : 1; // Standard auth enabled
        $username   = trim($_POST['smtp_username'] ?? '');
        $password   = trim($_POST['smtp_password'] ?? '');
        $from_email = trim($_POST['from_email'] ?? '');
        $from_name  = trim($_POST['from_name'] ?? 'Clothing Store');
        $reply_to   = trim($_POST['reply_to_email'] ?? '');
        $status     = ($_POST['status'] ?? '') === 'active' ? 'active' : 'inactive';

        if ($host === '') {
            $response['message'] = 'Please enter an SMTP server host.';
        } elseif ($port < 1 || $port > 65535) {
            $response['message'] = 'Please enter a valid port number between 1 and 65535.';
        } elseif ($from_email === '' || !filter_var($from_email, FILTER_VALIDATE_EMAIL)) {
            $response['message'] = 'Please enter a valid sender email address.';
        } else {
            $saved = save_smtp_settings([
                'mail_driver'     => 'smtp',
                'smtp_host'       => $host,
                'smtp_port'       => $port,
                'smtp_encryption' => $encryption,
                'smtp_auth'       => $auth,
                'smtp_username'   => $username,
                'smtp_password'   => $password,
                'from_email'      => $from_email,
                'from_name'       => $from_name,
                'reply_to_email'  => $reply_to,
                'status'          => $status,
            ], $pdo);

            if ($saved) {
                $response['success'] = true;
                $response['message'] = 'SMTP mail settings saved successfully.';
            } else {
                $response['message'] = 'Database error while saving SMTP settings.';
            }
        }
    } elseif ($action === 'test_connection') {
        $test_email = trim($_POST['test_email'] ?? $admin_email);

        if (!filter_var($test_email, FILTER_VALIDATE_EMAIL)) {
            $response['message'] = 'Please enter a valid recipient email address.';
        } else {
            $current_settings = get_smtp_settings($pdo);

            $test_config = [
                'smtp_host'       => trim($_POST['smtp_host'] ?? $current_settings['smtp_host']),
                'smtp_port'       => (int)($_POST['smtp_port'] ?? $current_settings['smtp_port']),
                'smtp_encryption' => trim($_POST['smtp_encryption'] ?? $current_settings['smtp_encryption']),
                'smtp_auth'       => 1,
                'smtp_username'   => trim($_POST['smtp_username'] ?? $current_settings['smtp_username']),
                'smtp_password'   => trim($_POST['smtp_password'] ?? '') !== '' ? trim($_POST['smtp_password']) : ($current_settings['smtp_password'] ?? ''),
                'from_email'      => trim($_POST['from_email'] ?? $current_settings['from_email']),
                'from_name'       => trim($_POST['from_name'] ?? $current_settings['from_name']),
                'reply_to_email'  => trim($_POST['reply_to_email'] ?? $current_settings['reply_to_email']),
                'timeout'         => 10,
            ];

            $mailer = new RKSmtpMailer($test_config);

            try {
                $mailer->connect();

                $subject = "Clothing Store: your email setup is working";
                $html_content = '
                    <p style="margin: 0 0 14px;">Hello,</p>
                    <p style="margin: 0 0 16px;">
                        Good news: your Clothing Store store can now send email. This test message confirms that the outgoing mail
                        settings in your admin panel are connected and working correctly.
                    </p>
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 0 0 16px;">
                        <tr>
                            <td style="padding: 14px 16px; background: #faf6ef; border: 1px solid #eadfce; border-radius: 10px; font-size: 13.5px; line-height: 1.8; color: #5c4a43;">
                                <strong style="color: #5a141b;">Mail server:</strong> ' . htmlspecialchars($test_config['smtp_host']) . ':' . (int)$test_config['smtp_port'] . ' (' . strtoupper(htmlspecialchars($test_config['smtp_encryption'])) . ')<br>
                                <strong style="color: #5a141b;">Sent from:</strong> ' . htmlspecialchars($test_config['from_name']) . ' &lt;' . htmlspecialchars($test_config['from_email']) . '&gt;<br>
                                <strong style="color: #5a141b;">Sent on:</strong> ' . date('d M Y, h:i A') . '
                            </td>
                        </tr>
                    </table>
                    <p style="margin: 0; font-size: 13.5px; color: #7a6a62;">
                        No action is needed. If this message landed in your spam folder, mark it as "Not spam" so future store emails reach the inbox.
                    </p>
                ';

                $mailer->send($test_email, $subject, rk_build_luxury_email_template('Your email setup is working', $html_content, '', '', [
                    'eyebrow'     => 'Test email',
                    'preheader'   => 'Your store\'s outgoing email settings are connected and working.',
                    'footer_note' => 'You are receiving this test because it was sent from Admin › SMTP Settings.',
                ]));

                $msg = "Test email sent successfully to " . $test_email . ".";
                update_smtp_test_result('success', $msg, $pdo);

                $response['success'] = true;
                $response['message'] = $msg;
            } catch (Exception $e) {
                $err_msg = $e->getMessage();
                update_smtp_test_result('failed', $err_msg, $pdo);

                $response['success'] = false;
                $response['message'] = "Delivery failed: " . $err_msg;
            }
        }
    }

    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response);
        exit;
    }

    $_SESSION['flash_msg']  = $response['message'];
    $_SESSION['flash_type'] = $response['success'] ? 'success' : 'error';
    header('Location: smtp-settings');
    exit;
}

// --------------------------------------------------------------------------
// 2. RETRIEVE CURRENT SETTINGS
// --------------------------------------------------------------------------
$smtp = get_smtp_settings($pdo);
if (!$smtp) {
    $smtp = [
        'mail_driver'       => 'smtp',
        'smtp_host'         => 'smtp.gmail.com',
        'smtp_port'         => 587,
        'smtp_encryption'   => 'tls',
        'smtp_auth'         => 1,
        'smtp_username'     => '',
        'smtp_password'     => '',
        'from_email'        => 'orders@clothingstore.com',
        'from_name'         => 'Clothing Store',
        'reply_to_email'    => '',
        'status'            => 'inactive',
    ];
}

$is_active = ($smtp['status'] === 'active');
$has_pass  = !empty($smtp['smtp_password']);

$admin_page  = 'smtp-settings';
$admin_title = 'SMTP Settings';
$csrf_token  = get_csrf_token();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main">
    <div class="admin-content" style="max-width: 860px; margin: 0 auto;">

        <!-- PAGE HEADER -->
        <div class="admin-page-header" style="margin-bottom: 20px;">
            <div class="admin-page-header__left">
                <div class="admin-breadcrumb-strip">
                    <a href="./" class="admin-back-link"><i class="bi bi-house"></i> Dashboard</a>
                    <span class="admin-breadcrumb-sep">/</span>
                    <a href="orders" class="admin-back-link">Orders &amp; Management</a>
                    <span class="admin-breadcrumb-sep">/</span>
                    <span class="admin-breadcrumb-current">SMTP Settings</span>
                </div>
                <h2 class="admin-page-header__title">SMTP Mail Settings</h2>
                <p class="admin-page-header__subtitle">Configure outgoing mail gateway for order confirmations, notifications, and customer messages.</p>
            </div>
            <div class="admin-page-header__actions">
                <?php if ($is_active): ?>
                    <span class="admin-order-status-badge admin-order-status-badge--delivered" style="font-size: 11.5px; padding: 4px 10px;">
                        <i class="bi bi-check-circle me-1"></i> Active
                    </span>
                <?php else: ?>
                    <span class="admin-order-status-badge admin-order-status-badge--cancelled" style="font-size: 11.5px; padding: 4px 10px;">
                        <i class="bi bi-pause-circle me-1"></i> Inactive
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- FORM CARD: SMTP SETTINGS -->
        <form id="smtpSettingsForm" method="POST" action="smtp-settings">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" value="save_settings">

            <div class="admin-form-card" style="margin-bottom: 20px;">
                <div class="admin-form-card__header" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                    <div>
                        <h3 class="admin-form-card__title">Mail Server Configuration</h3>
                        <p class="admin-form-card__subtitle">Connection credentials and sender parameters for outgoing mail delivery</p>
                    </div>
                    <!-- Master Status Toggle -->
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="font-size: 12.5px; font-weight: 600; color: #475569;" id="statusLabel">
                            <?php echo $is_active ? 'Status: Active' : 'Status: Inactive'; ?>
                        </span>
                        <label style="position: relative; display: inline-block; width: 40px; height: 22px; cursor: pointer; margin: 0;">
                            <input type="checkbox" name="status" value="active" <?php echo $is_active ? 'checked' : ''; ?> id="statusToggle" style="opacity: 0; width: 0; height: 0;">
                            <span id="statusSlider" style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: <?php echo $is_active ? '#10b981' : '#cbd5e1'; ?>; transition: .2s; border-radius: 22px;">
                                <span id="statusKnob" style="position: absolute; height: 16px; width: 16px; left: <?php echo $is_active ? '21px' : '3px'; ?>; bottom: 3px; background-color: white; transition: .2s; border-radius: 50%; box-shadow: 0 1px 3px rgba(0,0,0,0.2);"></span>
                            </span>
                        </label>
                    </div>
                </div>

                <div class="admin-form-card__body">

                    <!-- Section: Server Details -->
                    <div class="admin-form-grid-3" style="margin-bottom: 16px;">
                        <div>
                            <label class="admin-form-label" for="smtpHost">
                                SMTP Host <span style="color: #ef4444;">*</span>
                            </label>
                            <input type="text" 
                                   id="smtpHost" 
                                   name="smtp_host" 
                                   class="admin-form-input" 
                                   placeholder="e.g. smtp.gmail.com" 
                                   value="<?php echo htmlspecialchars($smtp['smtp_host']); ?>" 
                                   required>
                        </div>

                        <div>
                            <label class="admin-form-label" for="smtpPort">
                                Port <span style="color: #ef4444;">*</span>
                            </label>
                            <input type="number" 
                                   id="smtpPort" 
                                   name="smtp_port" 
                                   class="admin-form-input" 
                                   placeholder="587" 
                                   min="1" 
                                   max="65535" 
                                   value="<?php echo (int)$smtp['smtp_port']; ?>" 
                                   required>
                        </div>

                        <div>
                            <label class="admin-form-label" for="smtpEncryption">
                                Encryption
                            </label>
                            <select id="smtpEncryption" name="smtp_encryption" class="admin-form-select">
                                <option value="tls" <?php echo ($smtp['smtp_encryption'] === 'tls') ? 'selected' : ''; ?>>TLS / STARTTLS (Port 587)</option>
                                <option value="ssl" <?php echo ($smtp['smtp_encryption'] === 'ssl') ? 'selected' : ''; ?>>SSL / SMTPS (Port 465)</option>
                                <option value="none" <?php echo ($smtp['smtp_encryption'] === 'none') ? 'selected' : ''; ?>>None (Port 25)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Section: Authentication Credentials -->
                    <div class="admin-form-grid-2" style="margin-bottom: 16px;">
                        <div>
                            <label class="admin-form-label" for="smtpUsername">
                                SMTP Username / Email
                            </label>
                            <input type="text" 
                                   id="smtpUsername" 
                                   name="smtp_username" 
                                   class="admin-form-input" 
                                   placeholder="your-email@gmail.com" 
                                   value="<?php echo htmlspecialchars($smtp['smtp_username']); ?>" 
                                   autocomplete="off">
                        </div>

                        <div>
                            <label class="admin-form-label" for="smtpPassword">
                                SMTP Password
                            </label>
                            <div style="position: relative; display: flex; align-items: center;">
                                <input type="password" 
                                       id="smtpPassword" 
                                       name="smtp_password" 
                                       class="admin-form-input" 
                                       style="padding-right: 36px;" 
                                       placeholder="<?php echo $has_pass ? '•••••••••••• (Leave blank to retain current)' : 'Enter SMTP or App Password'; ?>" 
                                       autocomplete="new-password">
                                <button type="button" 
                                        id="togglePassBtn" 
                                        style="position: absolute; right: 8px; background: none; border: none; color: #64748b; cursor: pointer; padding: 4px;" 
                                        title="Show / Hide Password">
                                    <i class="bi bi-eye" id="togglePassIcon"></i>
                                </button>
                            </div>
                            <span class="admin-form-hint">For Gmail, use a generated 16-character App Password.</span>
                        </div>
                    </div>

                    <!-- Section: Sender Information -->
                    <div class="admin-form-grid-2" style="margin-bottom: 16px;">
                        <div>
                            <label class="admin-form-label" for="fromName">
                                Sender Name <span style="color: #ef4444;">*</span>
                            </label>
                            <input type="text" 
                                   id="fromName" 
                                   name="from_name" 
                                   class="admin-form-input" 
                                   placeholder="Clothing Store" 
                                   value="<?php echo htmlspecialchars($smtp['from_name']); ?>" 
                                   required>
                        </div>

                        <div>
                            <label class="admin-form-label" for="fromEmail">
                                Sender Email <span style="color: #ef4444;">*</span>
                            </label>
                            <input type="email" 
                                   id="fromEmail" 
                                   name="from_email" 
                                   class="admin-form-input" 
                                   placeholder="orders@clothingstore.com" 
                                   value="<?php echo htmlspecialchars($smtp['from_email']); ?>" 
                                   required>
                        </div>
                    </div>

                    <div>
                        <label class="admin-form-label" for="replyToEmail">
                            Reply-To Email <span style="color: #94a3b8; font-weight: 400;">(Optional)</span>
                        </label>
                        <input type="email" 
                               id="replyToEmail" 
                               name="reply_to_email" 
                               class="admin-form-input" 
                               placeholder="support@clothingstore.com" 
                               value="<?php echo htmlspecialchars($smtp['reply_to_email']); ?>">
                    </div>

                </div>

                <!-- Card Footer Actions -->
                <div style="padding: 12px 18px; background: #fafaf9; border-top: 1px solid var(--admin-border); display: flex; justify-content: flex-end;">
                    <button type="submit" class="admin-btn admin-btn--primary" id="saveSmtpBtn">
                        <i class="bi bi-check2"></i> <span class="btn-text">Save Settings</span>
                    </button>
                </div>
            </div>
        </form>

        <!-- CARD: TEST MAIL DELIVERY -->
        <div class="admin-form-card">
            <div class="admin-form-card__header">
                <h3 class="admin-form-card__title">Test Mail Delivery</h3>
                <p class="admin-form-card__subtitle">Send a test email to verify connection and credentials</p>
            </div>

            <div class="admin-form-card__body">
                <div style="display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap;">
                    <div style="flex: 1; min-width: 240px; max-width: 400px;">
                        <label class="admin-form-label" for="testEmailInput">
                            Recipient Email Address
                        </label>
                        <input type="email" 
                               id="testEmailInput" 
                               class="admin-form-input" 
                               placeholder="admin@clothingstore.com" 
                               value="<?php echo htmlspecialchars($admin_email); ?>">
                    </div>
                    <button type="button" class="admin-btn admin-btn--secondary" id="sendTestBtn" style="height: 34px;">
                        <i class="bi bi-send"></i> <span class="btn-text">Send Test Email</span>
                    </button>
                </div>

                <!-- Clean Inline Feedback Alert -->
                <div id="testStatusBox" style="display: none; margin-top: 14px; padding: 10px 14px; border-radius: 6px; font-size: 12.5px; line-height: 1.45;"></div>
            </div>
        </div>

    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var form        = document.getElementById('smtpSettingsForm');
    var saveBtn     = document.getElementById('saveSmtpBtn');
    var testBtn     = document.getElementById('sendTestBtn');
    var testInput   = document.getElementById('testEmailInput');
    var testStatus  = document.getElementById('testStatusBox');
    var passToggle  = document.getElementById('togglePassBtn');
    var passInput   = document.getElementById('smtpPassword');
    var passIcon    = document.getElementById('togglePassIcon');
    var statusChk   = document.getElementById('statusToggle');
    var statusSlide = document.getElementById('statusSlider');
    var statusKnob  = document.getElementById('statusKnob');
    var statusLabel = document.getElementById('statusLabel');

    // Password visibility toggle
    if (passToggle && passInput && passIcon) {
        passToggle.addEventListener('click', function () {
            if (passInput.type === 'password') {
                passInput.type = 'text';
                passIcon.className = 'bi bi-eye-slash';
            } else {
                passInput.type = 'password';
                passIcon.className = 'bi bi-eye';
            }
        });
    }

    // Status toggle slider
    if (statusChk && statusSlide && statusKnob && statusLabel) {
        statusChk.addEventListener('change', function () {
            if (statusChk.checked) {
                statusSlide.style.backgroundColor = '#10b981';
                statusKnob.style.left = '21px';
                statusLabel.textContent = 'Status: Active';
            } else {
                statusSlide.style.backgroundColor = '#cbd5e1';
                statusKnob.style.left = '3px';
                statusLabel.textContent = 'Status: Inactive';
            }
        });
    }

    // Async Save Settings
    if (form && saveBtn) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();

            var btnText = saveBtn.querySelector('.btn-text');
            var origText = btnText ? btnText.textContent : 'Save Settings';

            saveBtn.disabled = true;
            if (btnText) btnText.textContent = 'Saving...';

            var formData = new FormData(form);

            fetch('smtp-settings', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (res) { return res.json(); })
            .then(function (resp) {
                if (resp.success) {
                    if (typeof window.showAdminToast === 'function') {
                        window.showAdminToast(resp.message, 'success');
                    }
                } else {
                    if (typeof window.showAdminToast === 'function') {
                        window.showAdminToast(resp.message || 'Failed to save settings.', 'error');
                    }
                }
            })
            .catch(function () {
                if (typeof window.showAdminToast === 'function') {
                    window.showAdminToast('Network error while saving settings.', 'error');
                }
            })
            .finally(function () {
                saveBtn.disabled = false;
                if (btnText) btnText.textContent = origText;
            });
        });
    }

    // Async Test Email
    if (testBtn && testInput && testStatus) {
        testBtn.addEventListener('click', function () {
            var recipient = testInput.value.trim();
            if (!recipient) {
                if (typeof window.showAdminToast === 'function') {
                    window.showAdminToast('Please provide a recipient email address.', 'warning');
                }
                return;
            }

            var btnText = testBtn.querySelector('.btn-text');
            var origText = btnText ? btnText.textContent : 'Send Test Email';

            testBtn.disabled = true;
            if (btnText) btnText.textContent = 'Sending...';

            testStatus.style.display = 'block';
            testStatus.style.backgroundColor = '#f8fafc';
            testStatus.style.border = '1px solid #e2e8f0';
            testStatus.style.color = '#475569';
            testStatus.innerHTML = '<i class="bi bi-arrow-repeat spin me-1"></i> Connecting to mail server and sending test email...';

            var formData = new FormData(form);
            formData.set('action', 'test_connection');
            formData.set('test_email', recipient);

            fetch('smtp-settings', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (res) { return res.json(); })
            .then(function (resp) {
                if (resp.success) {
                    testStatus.style.backgroundColor = '#ecfdf5';
                    testStatus.style.border = '1px solid #a7f3d0';
                    testStatus.style.color = '#065f46';
                    testStatus.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> ' + escapeHtml(resp.message);

                    if (typeof window.showAdminToast === 'function') {
                        window.showAdminToast(resp.message, 'success');
                    }
                } else {
                    testStatus.style.backgroundColor = '#fef2f2';
                    testStatus.style.border = '1px solid #fecaca';
                    testStatus.style.color = '#991b1b';
                    testStatus.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i> ' + escapeHtml(resp.message);

                    if (typeof window.showAdminToast === 'function') {
                        window.showAdminToast(resp.message || 'Test email failed.', 'error');
                    }
                }
            })
            .catch(function () {
                testStatus.style.backgroundColor = '#fef2f2';
                testStatus.style.border = '1px solid #fecaca';
                testStatus.style.color = '#991b1b';
                testStatus.innerHTML = '<i class="bi bi-wifi-off me-1"></i> Network error during transmission.';

                if (typeof window.showAdminToast === 'function') {
                    window.showAdminToast('Network error during test.', 'error');
                }
            })
            .finally(function () {
                testBtn.disabled = false;
                if (btnText) btnText.textContent = origText;
            });
        });
    }

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
});
</script>

<!-- Non-AJAX Flash Message Data Element (Picked up by admin.js showAdminToast) -->
<?php if (!empty($_SESSION['flash_msg'])): ?>
    <div id="adminFlashMessage" 
         data-message="<?php echo htmlspecialchars($_SESSION['flash_msg']); ?>" 
         data-type="<?php echo htmlspecialchars($_SESSION['flash_type'] ?? 'success'); ?>" 
         hidden></div>
    <?php unset($_SESSION['flash_msg'], $_SESSION['flash_type']); ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
