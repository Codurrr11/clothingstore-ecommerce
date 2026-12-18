<?php
/**
 * RK ADMIN — CREATE AN ADMIN ACCOUNT
 *
 * Signed-in admins add team members here; on a fresh install with no admins
 * it creates the first account. Shares the sign-in layout (includes/auth-layout.php).
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/auth-layout.php';

// Only a signed-in administrator may create further admin accounts.
// Exception: first-run setup on a fresh install with no admins at all.
$setup_pdo   = get_db_connection();
$is_first_run = $setup_pdo && (int)$setup_pdo->query("SELECT COUNT(*) FROM `admin_users`")->fetchColumn() === 0;
if (!$is_first_run) {
    require_admin_login();
    // Team members are added (with their page access) in Staff & Access
    header('Location: staff-users?new=1');
    exit;
}

$error   = '';
$success = '';

$val_name  = '';
$val_email = '';
$val_phone = '';

// Process Register POST Request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token       = $_POST['csrf_token'] ?? '';
    $name             = trim($_POST['name'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $phone            = trim($_POST['phone'] ?? '');
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $val_name  = $name;
    $val_email = $email;
    $val_phone = $phone;

    if (!verify_csrf_token($csrf_token)) {
        $error = 'Security session expired. Please refresh and try again.';
    } elseif ($name === '' || $email === '' || $phone === '' || $password === '' || $confirm_password === '') {
        $error = 'All fields are required. Please fill in your complete details.';
    } elseif (strlen($name) < 2) {
        $error = 'Please enter your full legal name.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid email address.';
    } elseif (strlen(preg_replace('/[^0-9]/', '', $phone)) < 8) {
        $error = 'Please enter a valid mobile / contact number.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match. Please re-check confirmation.';
    } else {
        $pdo = get_db_connection();
        if (!$pdo) {
            $error = 'Database connection error. Please try again later.';
        } else {
            // Check existing email
            $stmt = $pdo->prepare("SELECT `id` FROM `admin_users` WHERE `email` = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            if ($stmt->fetch()) {
                $error = 'An admin account with this email address already exists. Please sign in instead.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $ins_stmt = $pdo->prepare("
                    INSERT INTO `admin_users` (`name`, `email`, `phone`, `password`, `role`, `status`)
                    VALUES (:name, :email, :phone, :password, 'Super Admin', 'active')
                ");
                $ins_stmt->execute([
                    ':name'     => $name,
                    ':email'    => $email,
                    ':phone'    => $phone,
                    ':password' => $hash
                ]);

                if ($is_first_run) {
                    header('Location: login?registered=1');
                    exit;
                }

                // Stay signed in as the current admin; the new account signs in separately
                $success   = 'Admin account for ' . $email . ' created successfully.';
                $val_name  = '';
                $val_email = '';
                $val_phone = '';
            }
        }
    }
}

rk_auth_layout_start([
    'title'       => $is_first_run ? 'Set Up Admin' : 'Add Admin',
    'eyebrow'     => $is_first_run ? 'First-time setup' : 'Team access',
    'headline'    => $is_first_run ? 'Create the first' : 'Add a team',
    'headline_em' => $is_first_run ? 'admin' : 'member',
    'intro'       => $is_first_run
        ? 'No admin accounts exist yet. Create the owner account to start managing the store.'
        : 'Create a sign-in for a colleague. They can change their password after signing in.',
    'error'       => $error,
    'success'     => $success,
]);
?>
            <form class="rk-auth__form" method="POST" action="register" autocomplete="off" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">

                <div class="rk-auth__field">
                    <label for="regName">Full name</label>
                    <div class="rk-auth__input-wrap">
                        <i class="bi bi-person" aria-hidden="true"></i>
                        <input type="text" id="regName" name="name" class="rk-auth__input"
                               value="<?php echo htmlspecialchars($val_name); ?>"
                               placeholder="e.g. Radhika Sharma" required autofocus autocomplete="off">
                    </div>
                </div>

                <div class="rk-auth__field">
                    <label for="regEmail">Work email</label>
                    <div class="rk-auth__input-wrap">
                        <i class="bi bi-envelope" aria-hidden="true"></i>
                        <input type="email" id="regEmail" name="email" class="rk-auth__input"
                               value="<?php echo htmlspecialchars($val_email); ?>"
                               placeholder="name@clothingstore.com" required autocomplete="off">
                    </div>
                </div>

                <div class="rk-auth__field">
                    <label for="regPhone">Mobile number</label>
                    <div class="rk-auth__input-wrap">
                        <i class="bi bi-phone" aria-hidden="true"></i>
                        <input type="tel" id="regPhone" name="phone" class="rk-auth__input"
                               value="<?php echo htmlspecialchars($val_phone); ?>"
                               placeholder="+91 98765 43210" required autocomplete="off">
                    </div>
                </div>

                <div class="rk-auth__field">
                    <label for="regPassword">Password</label>
                    <div class="rk-auth__input-wrap">
                        <i class="bi bi-lock" aria-hidden="true"></i>
                        <input type="password" id="regPassword" name="password" class="rk-auth__input"
                               placeholder="At least 8 characters" required autocomplete="new-password"
                               data-strength-meter="regMeter">
                        <button type="button" class="rk-auth__toggle" data-toggle-password="regPassword" aria-label="Show password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <div class="rk-auth__meter" id="regMeter">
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
                    <label for="regConfirmPassword">Confirm password</label>
                    <div class="rk-auth__input-wrap">
                        <i class="bi bi-lock" aria-hidden="true"></i>
                        <input type="password" id="regConfirmPassword" name="confirm_password" class="rk-auth__input"
                               placeholder="Type the password again" required autocomplete="new-password">
                        <button type="button" class="rk-auth__toggle" data-toggle-password="regConfirmPassword" aria-label="Show password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="rk-auth__btn">
                    <span class="rk-auth__spinner" aria-hidden="true"></span>
                    Create Account <i class="bi bi-arrow-right rk-auth__btn-arrow" aria-hidden="true"></i>
                </button>
            </form>

            <p class="rk-auth__aside">
                <?php if ($is_first_run): ?>
                    Already set up? <a href="login" class="rk-auth__link">Sign in</a>
                <?php else: ?>
                    <a href="./" class="rk-auth__link">Back to dashboard</a>
                <?php endif; ?>
            </p>
<?php
rk_auth_layout_end();
