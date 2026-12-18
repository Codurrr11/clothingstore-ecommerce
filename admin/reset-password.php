<?php
/**
 * RK ADMIN — RESET PASSWORD
 *
 * Opened from the emailed link (reset-password?token=...). A valid token is
 * unused, under an hour old and belongs to an active admin. Setting the new
 * password uses up the token, signs the account out everywhere and clears
 * any failed-login lockout.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/auth-layout.php';

$token = (string)($_POST['token'] ?? $_GET['token'] ?? '');
$error = '';
$reset = null;

$pdo = get_db_connection();
if ($pdo && preg_match('/^[a-f0-9]{64}$/', $token)) {
    $stmt = $pdo->prepare("
        SELECT r.`id` AS reset_id, a.`id` AS admin_id, a.`email`
        FROM `admin_password_resets` r
        JOIN `admin_users` a ON a.`id` = r.`admin_id` AND a.`status` = 'active'
        WHERE r.`token_hash` = :hash AND r.`used_at` IS NULL AND r.`expires_at` > NOW()
        LIMIT 1
    ");
    $stmt->execute([':hash' => hash('sha256', $token)]);
    $reset = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Security session expired. Please refresh and try again.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE `admin_users` SET `password` = :pwd, `remember_token` = NULL, `updated_at` = NOW() WHERE `id` = :id")
            ->execute([':pwd' => password_hash($password, PASSWORD_BCRYPT), ':id' => (int)$reset['admin_id']]);
        $pdo->prepare("UPDATE `admin_password_resets` SET `used_at` = NOW() WHERE `admin_id` = :id AND `used_at` IS NULL")
            ->execute([':id' => (int)$reset['admin_id']]);
        $pdo->commit();

        rk_login_clear_failures('admin', $reset['email']);
        header('Location: login?reset=1');
        exit;
    }
}

rk_auth_layout_start([
    'title'       => 'Reset Password',
    'eyebrow'     => 'Account recovery',
    'headline'    => $reset ? 'Choose a new' : 'Link',
    'headline_em' => $reset ? 'password' : 'expired',
    'intro'       => $reset
        ? 'Setting it signs this account out on every other device.'
        : 'This reset link is invalid, already used, or older than an hour. Request a new one below.',
    'error'       => $error,
]);
?>
            <?php if ($reset): ?>
            <form class="rk-auth__form" method="POST" action="reset-password" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                <input type="text" name="username" value="<?php echo htmlspecialchars($reset['email']); ?>" autocomplete="username" hidden>

                <div class="rk-auth__field">
                    <label for="newPassword">New password</label>
                    <div class="rk-auth__input-wrap">
                        <i class="bi bi-lock" aria-hidden="true"></i>
                        <input type="password" id="newPassword" name="password" class="rk-auth__input"
                               placeholder="At least 8 characters" required autofocus autocomplete="new-password"
                               data-strength-meter="resetMeter">
                        <button type="button" class="rk-auth__toggle" data-toggle-password="newPassword" aria-label="Show password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <div class="rk-auth__meter" id="resetMeter">
                        <div class="rk-auth__meter-bars">
                            <span class="rk-auth__meter-bar"></span>
                            <span class="rk-auth__meter-bar"></span>
                            <span class="rk-auth__meter-bar"></span>
                            <span class="rk-auth__meter-bar"></span>
                        </div>
                        <span class="rk-auth__meter-label">Minimum 8 characters</span>
                    </div>
                </div>

                <div class="rk-auth__field">
                    <label for="confirmPassword">Confirm new password</label>
                    <div class="rk-auth__input-wrap">
                        <i class="bi bi-lock" aria-hidden="true"></i>
                        <input type="password" id="confirmPassword" name="confirm_password" class="rk-auth__input"
                               placeholder="Type it again" required autocomplete="new-password">
                        <button type="button" class="rk-auth__toggle" data-toggle-password="confirmPassword" aria-label="Show password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="rk-auth__btn">
                    <span class="rk-auth__spinner" aria-hidden="true"></span>
                    Save Password <i class="bi bi-arrow-right rk-auth__btn-arrow" aria-hidden="true"></i>
                </button>
            </form>
            <?php else: ?>
            <a href="forgot-password" class="rk-auth__btn" style="text-decoration: none;">
                Request a New Link <i class="bi bi-arrow-right rk-auth__btn-arrow" aria-hidden="true"></i>
            </a>
            <?php endif; ?>

            <p class="rk-auth__aside"><a href="login" class="rk-auth__link">Back to sign in</a></p>
<?php
rk_auth_layout_end();
