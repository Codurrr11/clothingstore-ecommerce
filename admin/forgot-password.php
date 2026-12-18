<?php
/**
 * RK ADMIN — FORGOT PASSWORD
 *
 * Emails a one-time reset link (valid for 1 hour) to an admin address. The
 * reply is the same whether or not the address exists, so the form cannot be
 * used to discover admin emails. Requests are rate-limited per email + IP.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/auth-layout.php';
require_once __DIR__ . '/../includes/mailer.php';

if (is_admin_logged_in()) {
    header('Location: ./');
    exit;
}

define('RK_RESET_TTL_MINUTES', 60);

/**
 * Absolute URL of this admin folder, for the link in the email. Uses
 * RK_SITE_URL from config.php when set; otherwise the current host, which is
 * fine locally but can be spoofed, hence the config option for live sites.
 */
function rk_admin_base_url() {
    if (defined('RK_SITE_URL') && RK_SITE_URL !== '') {
        return rtrim(RK_SITE_URL, '/') . '/admin/';
    }
    $https  = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host   = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    $folder = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    return ($https ? 'https' : 'http') . '://' . $host . $folder . '/';
}

$error   = '';
$sent    = false;
$email   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security session expired. Please refresh and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (rk_login_is_throttled('admin-reset', $email)) {
        $error = 'Too many reset requests. Please wait 15 minutes and try again.';
    } else {
        // Every request counts toward the limit, whether or not the email exists
        rk_login_record_failure('admin-reset', $email);

        $pdo = get_db_connection();
        if ($pdo) {
            $stmt = $pdo->prepare("SELECT `id`, `name`, `email` FROM `admin_users` WHERE LOWER(`email`) = :email AND `status` = 'active' LIMIT 1");
            $stmt->execute([':email' => $email]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin) {
                $token = bin2hex(random_bytes(32));

                // Only the newest link works: retire any earlier unused ones
                $pdo->prepare("UPDATE `admin_password_resets` SET `used_at` = NOW() WHERE `admin_id` = :id AND `used_at` IS NULL")
                    ->execute([':id' => (int)$admin['id']]);
                $pdo->prepare("
                    INSERT INTO `admin_password_resets` (`admin_id`, `token_hash`, `expires_at`, `request_ip`)
                    VALUES (:id, :hash, NOW() + INTERVAL " . (int)RK_RESET_TTL_MINUTES . " MINUTE, :ip)
                ")->execute([
                    ':id'   => (int)$admin['id'],
                    ':hash' => hash('sha256', $token),
                    ':ip'   => $_SERVER['REMOTE_ADDR'] ?? '',
                ]);

                $link = rk_admin_base_url() . 'reset-password?token=' . $token;
                $ttl  = (int)RK_RESET_TTL_MINUTES;
                $body = '<p style="margin:0 0 14px;">Dear ' . htmlspecialchars($admin['name']) . ',</p>'
                    . '<p style="margin:0 0 14px;">We received a request to reset the password for your Clothing Store admin account. '
                    . 'Please use the button below to set a new password.</p>'
                    . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:6px 0 4px;"><tr>'
                    . '<td style="padding:14px 16px;background:#faf6ef;border:1px solid #eadfce;border-radius:10px;font-size:13.5px;line-height:1.6;color:#5c4a43;">'
                    . '<strong style="color:#5a141b;">For your security:</strong> this link can be used once and expires in ' . $ttl . ' minutes. '
                    . 'Requested on ' . date('d M Y, h:i A') . ' from IP ' . htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '.'
                    . '</td></tr></table>'
                    . '<p style="margin:14px 0 0;font-size:13.5px;color:#7a6a62;">If you did not request this, no action is needed: your password will stay the same. '
                    . 'If you receive repeated requests you did not make, please review your admin account security.</p>';

                $mailed = rk_send_mail(
                    $admin['email'],
                    'Reset your Clothing Store admin password',
                    rk_build_luxury_email_template('Reset your admin password', $body, $link, 'Set a new password', [
                        'eyebrow'     => 'Account security',
                        'preheader'   => 'Use this secure link within ' . $ttl . ' minutes to choose a new admin password.',
                        'footer_note' => 'You are receiving this email because a password reset was requested for this admin account.',
                    ]),
                    "Dear {$admin['name']},\n\nWe received a request to reset your Clothing Store admin password. "
                    . "Set a new password here (valid once, for $ttl minutes):\n$link\n\n"
                    . "If you did not request this, you can ignore this email.\n\nWarm regards,\nTeam Clothing Store"
                );
                if (!$mailed) {
                    error_log('Admin password reset email could not be sent to ' . $admin['email'] . '. Check Admin › SMTP Settings.');
                }
            }
        }

        $sent = true;
    }
}

rk_auth_layout_start([
    'title'       => 'Forgot Password',
    'eyebrow'     => 'Account recovery',
    'headline'    => 'Forgot your',
    'headline_em' => 'password?',
    'intro'       => $sent ? '' : 'Enter your admin email and we will send you a link to choose a new password.',
    'error'       => $error,
    'success'     => $sent ? 'If an admin account exists for that email, a reset link is on its way. It expires in ' . RK_RESET_TTL_MINUTES . ' minutes; check your spam folder too.' : '',
]);
?>
            <?php if (!$sent): ?>
            <form class="rk-auth__form" method="POST" action="forgot-password" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">

                <div class="rk-auth__field">
                    <label for="resetEmail">Email address</label>
                    <div class="rk-auth__input-wrap">
                        <i class="bi bi-envelope" aria-hidden="true"></i>
                        <input type="email" id="resetEmail" name="email" class="rk-auth__input"
                               value="<?php echo htmlspecialchars($email); ?>"
                               placeholder="you@clothingstore.com" required autofocus autocomplete="username">
                    </div>
                </div>

                <button type="submit" class="rk-auth__btn">
                    <span class="rk-auth__spinner" aria-hidden="true"></span>
                    Send Reset Link <i class="bi bi-arrow-right rk-auth__btn-arrow" aria-hidden="true"></i>
                </button>
            </form>
            <?php endif; ?>

            <p class="rk-auth__aside">Remembered it? <a href="login" class="rk-auth__link">Back to sign in</a></p>
<?php
rk_auth_layout_end();
