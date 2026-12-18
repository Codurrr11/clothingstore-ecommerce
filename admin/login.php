<?php
/**
 * RK ADMIN — SIGN IN
 *
 * Staff sign-in in the storefront's heritage look (see includes/auth-layout.php).
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/auth-layout.php';

// Redirect if already logged in
if (is_admin_logged_in()) {
    header('Location: ./');
    exit;
}

$error   = '';
$success = '';
$email   = '';

if (isset($_GET['logged_out'])) {
    $success = 'You have safely signed out of your session.';
} elseif (isset($_GET['registered'])) {
    $success = 'Admin account registered successfully! Please sign in.';
} elseif (isset($_GET['reset'])) {
    $success = 'Your password has been changed. Please sign in with the new password.';
}

// Process Login POST Request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $remember   = isset($_POST['remember']);

    if (!verify_csrf_token($csrf_token)) {
        $error = 'Security session expired. Please refresh and try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Please enter both your email address and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (rk_login_is_throttled('admin', $email)) {
        $error = 'Too many failed sign-in attempts. Please wait 15 minutes and try again.';
    } else {
        $pdo = get_db_connection();
        if (!$pdo) {
            $error = 'Database connection error. Please try again later.';
        } else {
            try {
                $stmt = $pdo->prepare("SELECT * FROM `admin_users` WHERE `email` = :email LIMIT 1");
                $stmt->execute([':email' => $email]);
                $admin = $stmt->fetch();

                if ($admin && password_verify($password, $admin['password'])) {
                    if ($admin['status'] !== 'active') {
                        $error = 'Your admin account is inactive or pending approval. Contact the store administrator.';
                    } else {
                        rk_login_clear_failures('admin', $email);
                        login_admin($admin, $remember);
                        header('Location: ./');
                        exit;
                    }
                } else {
                    rk_login_record_failure('admin', $email);
                    $error = 'Invalid credentials. Please verify your email and password.';
                }
            } catch (PDOException $e) {
                // The database can drop mid-request; show a message, not a fatal error
                error_log('Admin login failed: ' . $e->getMessage());
                $error = 'Database connection error. Please try again later.';
            }
        }
    }
}

rk_auth_layout_start([
    'title'       => 'Sign In',
    'eyebrow'     => 'Admin Console',
    'headline'    => 'Welcome',
    'headline_em' => 'back',
    'intro'       => 'Sign in to manage products, orders and the Clothing Store storefront.',
    'error'       => $error,
    'success'     => $success,
]);
?>
            <form class="rk-auth__form" method="POST" action="login" autocomplete="on" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">

                <div class="rk-auth__field">
                    <label for="loginEmail">Email address</label>
                    <div class="rk-auth__input-wrap">
                        <i class="bi bi-envelope" aria-hidden="true"></i>
                        <input type="email" id="loginEmail" name="email" class="rk-auth__input"
                               value="<?php echo htmlspecialchars($email); ?>"
                               placeholder="you@clothingstore.com" required autofocus autocomplete="username">
                    </div>
                </div>

                <div class="rk-auth__field">
                    <label for="loginPassword">Password</label>
                    <div class="rk-auth__input-wrap">
                        <i class="bi bi-lock" aria-hidden="true"></i>
                        <input type="password" id="loginPassword" name="password" class="rk-auth__input"
                               placeholder="Your password" required autocomplete="current-password">
                        <button type="button" class="rk-auth__toggle" data-toggle-password="loginPassword" aria-label="Show password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="rk-auth__row">
                    <label class="rk-auth__check">
                        <input type="checkbox" name="remember" value="1" <?php echo !empty($_POST['remember']) ? 'checked' : ''; ?>>
                        Keep me signed in
                    </label>
                    <a href="forgot-password" class="rk-auth__link">Forgot password?</a>
                </div>

                <button type="submit" class="rk-auth__btn">
                    <span class="rk-auth__spinner" aria-hidden="true"></span>
                    Sign In <i class="bi bi-arrow-right rk-auth__btn-arrow" aria-hidden="true"></i>
                </button>
            </form>

            <p class="rk-auth__aside">New to the team? Ask an existing admin to create your account.</p>
<?php
rk_auth_layout_end();
