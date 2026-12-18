<?php
/**
 * CLOTHING STORE — MINIMAL LUXURY CUSTOMER AUTHENTICATION (SIGN IN & REGISTER)
 * Standalone modern editorial authentication portal (Zero header / footer bloat).
 */

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' && strpos($_SERVER['REQUEST_URI'] ?? '', 'login.php') !== false) {
    $qs = !empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '';
    header("Location: login" . $qs, true, 301);
    exit;
}

require_once __DIR__ . '/includes/auth.php';
$firebase_config = require __DIR__ . '/includes/firebase-config.php';
$login_branding  = function_exists('get_site_settings') ? get_site_settings() : [];
$login_logo_src  = function_exists('rk_site_logo_url') ? rk_site_logo_url($login_branding['header_logo'] ?? '') : 'assets/images/logo/clothingstore-logo.webp';
$login_fav_src   = function_exists('rk_site_logo_url') ? rk_site_logo_url($login_branding['favicon'] ?? ($login_branding['header_logo'] ?? 'assets/images/logo/clothingstore-favicon.ico')) : 'assets/images/logo/clothingstore-favicon.ico';

// Sanitize redirect target
$raw_redirect = !empty($_REQUEST['redirect']) ? trim((string)$_REQUEST['redirect']) : 'profile';
$redirect = rk_safe_redirect(str_replace('.php', '', $raw_redirect), 'profile');

// If already logged in, redirect directly
if (is_customer_logged_in()) {
    header("Location: $redirect");
    exit;
}

$active_tab  = (isset($_GET['tab']) && $_GET['tab'] === 'register') ? 'register' : 'login';
$error_msg   = '';
$success_msg = '';

if (!empty($_SESSION['google_oauth_error'])) {
    $error_msg = (string)$_SESSION['google_oauth_error'];
    unset($_SESSION['google_oauth_error']);
}

// Handle notices
if (isset($_GET['notice'])) {
    if ($_GET['notice'] === 'login_required') {
        $error_msg = 'Please sign in or create an account to proceed to checkout or access your profile.';
    } elseif ($_GET['notice'] === 'logged_out') {
        $success_msg = 'You have safely signed out of your account.';
    }
}

// Handle POST submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_customer_csrf_token($csrf)) {
        $error_msg = 'Session validation expired. Please submit again.';
    } else {
        $action = $_POST['action'] ?? 'login';

        if ($action === 'login') {
            $identity = trim($_POST['identity'] ?? '');
            $password = $_POST['password'] ?? '';
            $remember = !empty($_POST['remember_me']);

            $result = customer_login($identity, $password, $remember);
            if ($result['success']) {
                header("Location: $redirect");
                exit;
            } else {
                $error_msg = $result['error'];
                $active_tab = 'login';
            }
        } elseif ($action === 'register') {
            $full_name = trim($_POST['full_name'] ?? '');
            $email     = trim($_POST['email'] ?? '');
            $phone     = trim($_POST['phone'] ?? '');
            $password  = $_POST['password'] ?? '';

            $result = customer_register($full_name, $email, $phone, $password);
            if ($result['success']) {
                header("Location: $redirect");
                exit;
            } else {
                $error_msg = $result['error'];
                $active_tab = 'register';
            }
        }
    }
}

$csrf_token = get_customer_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require_once __DIR__ . '/includes/seo.php'; rk_seo_head([
        'title' => ($active_tab === 'register') ? 'Create Account | Clothing Store' : 'Sign In | Clothing Store',
        'description' => rk_seo_page_defaults()['description'],
        'canonical' => 'login',
        'robots' => 'noindex,follow',
    ]); ?>
    <link rel="icon" href="<?php echo htmlspecialchars($login_fav_src); ?>" type="image/x-icon">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300..700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="assets/css/customer-auth.css?v=<?php echo rk_asset_v('assets/css/customer-auth.css'); ?>">
    <link rel="stylesheet" href="assets/css/theme.css?v=<?php echo rk_asset_v('assets/css/theme.css'); ?>">
</head>
<body>

<div class="auth-layout">

    <!-- ==============================================================
         LEFT VISUAL CANVAS (EDITORIAL LUXURY HERO)
         ============================================================== -->
    <aside class="auth-visual-pane">
        <div class="auth-visual-bg"></div>
        <div class="auth-visual-overlay"></div>

        <div class="auth-visual-top">
            <a href="index" class="auth-visual-brand" aria-label="Clothing Store Home">
                <img src="<?php echo htmlspecialchars($login_logo_src); ?>" alt="Clothing Store">
            </a>
            <span class="auth-visual-badge">Modern Essentials</span>
        </div>

        <div class="auth-visual-bottom">
            <p class="auth-visual-quote">“Every thread carries a heritage, every drape tells a story of royalty.”</p>
            <p class="auth-visual-meta">Tailored shirts, tees, pants, jackets &amp; combos — S-30 II Floor Paliwal Complex Gumanpura.</p>
        </div>
    </aside>

    <!-- ==============================================================
         RIGHT FORM CANVAS (MINIMAL & SOBER)
         ============================================================== -->
    <main class="auth-form-pane">

        <nav class="auth-form-top-nav">
            <a href="index" class="auth-back-link">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="19" y1="12" x2="5" y2="12"></line>
                    <polyline points="12 19 5 12 12 5"></polyline>
                </svg>
                <span>Return to Boutique</span>
            </a>
            <a href="index" class="auth-top-logo">
                <img src="<?php echo htmlspecialchars($login_logo_src); ?>" alt="Clothing Store" style="height: 24px;">
            </a>
        </nav>

        <div class="auth-card-body">

            <div class="auth-title-block">
                <h1 class="auth-heading" id="authHeading">
                    <?php echo ($active_tab === 'register') ? 'Create an Account' : 'Welcome Back'; ?>
                </h1>
                <p class="auth-subheading" id="authSubheading">
                    <?php echo ($active_tab === 'register') ? 'Register to manage orders and saved delivery addresses.' : 'Please enter your account details to access your profile and cart.'; ?>
                </p>
            </div>

            <!-- TAB SWITCHER -->
            <div class="auth-switcher" role="tablist">
                <button type="button" class="auth-switch-btn <?php echo ($active_tab === 'login') ? 'active' : ''; ?>" id="tabBtnLogin" onclick="setAuthMode('login')">
                    Sign In
                </button>
                <button type="button" class="auth-switch-btn <?php echo ($active_tab === 'register') ? 'active' : ''; ?>" id="tabBtnRegister" onclick="setAuthMode('register')">
                    Register
                </button>
            </div>

            <!-- ALERTS -->
            <?php if (!empty($error_msg)): ?>
                <div class="auth-message auth-message--error" role="alert">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink: 0;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                    <span><?php echo htmlspecialchars($error_msg); ?></span>
                </div>
            <?php elseif (!empty($success_msg)): ?>
                <div class="auth-message auth-message--success" role="alert">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink: 0;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    <span><?php echo htmlspecialchars($success_msg); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($firebase_config): ?>
            <button type="button" class="auth-google-btn" id="firebaseGoogleBtn">
                <svg width="19" height="19" viewBox="0 0 18 18" aria-hidden="true">
                    <path fill="#4285F4" d="M17.64 9.205c0-.638-.057-1.252-.164-1.841H9v3.482h4.844a4.14 4.14 0 0 1-1.797 2.715v2.258h2.909c1.702-1.567 2.684-3.876 2.684-6.614z"/>
                    <path fill="#34A853" d="M9 18c2.43 0 4.468-.806 5.956-2.181l-2.909-2.258c-.806.54-1.835.859-3.047.859-2.344 0-4.328-1.584-5.037-3.712H.956v2.332A9 9 0 0 0 9 18z"/>
                    <path fill="#FBBC05" d="M3.963 10.708A5.41 5.41 0 0 1 3.682 9c0-.593.102-1.169.281-1.708V4.96H.956A9 9 0 0 0 0 9c0 1.452.347 2.827.956 4.04l3.007-2.332z"/>
                    <path fill="#EA4335" d="M9 3.58c1.321 0 2.507.454 3.441 1.346l2.581-2.581C13.464.892 11.426 0 9 0A9 9 0 0 0 .956 4.96l3.007 2.332C4.672 5.164 6.656 3.58 9 3.58z"/>
                </svg>
                <span>Continue with Google</span>
            </button>
            <div class="auth-message auth-message--error" id="firebaseAuthError" role="alert" hidden></div>
            <div class="auth-or-divider"><span>or continue with email</span></div>
            <?php endif; ?>

            <!-- ==========================================
                 01. SIGN IN FORM
                 ========================================== -->
            <form method="POST" action="login" class="auth-form-group" id="formLogin" style="<?php echo ($active_tab === 'register') ? 'display: none;' : 'display: flex;'; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="login">
                <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">

                <div class="auth-field">
                    <label class="auth-field-label" for="loginIdentity">Email or Mobile Number</label>
                    <div class="auth-input-container">
                        <input type="text" class="auth-text-input" id="loginIdentity" name="identity" placeholder="name@example.com or 10-digit mobile" required autofocus value="<?php echo htmlspecialchars($_POST['identity'] ?? ''); ?>">
                    </div>
                </div>

                <div class="auth-field">
                    <div class="auth-field-label">
                        <span>Password</span>
                    </div>
                    <div class="auth-input-container">
                        <input type="password" class="auth-text-input auth-text-input--password" id="loginPassword" name="password" placeholder="••••••••" required autocomplete="current-password">
                        <button type="button" class="auth-pass-toggle" onclick="togglePass('loginPassword', this)" aria-label="Toggle password">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                        </button>
                    </div>
                </div>

                <div class="auth-meta-row">
                    <label class="auth-checkbox-label">
                        <input type="checkbox" name="remember_me" value="1" checked>
                        <span>Keep me signed in</span>
                    </label>
                    <a href="contact" class="auth-forgot-link">Need help?</a>
                </div>

                <button type="submit" class="auth-cta-btn">
                    <span>Sign In</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="9 18 15 12 9 6"></polyline></svg>
                </button>

                <p class="auth-switch-hint">
                    Don't have an account?
                    <span class="auth-switch-action" onclick="setAuthMode('register')">Register now</span>
                </p>
            </form>

            <!-- ==========================================
                 02. REGISTER FORM
                 ========================================== -->
            <form method="POST" action="login" class="auth-form-group" id="formRegister" style="<?php echo ($active_tab === 'register') ? 'display: flex;' : 'display: none;'; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="register">
                <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">

                <div class="auth-field">
                    <label class="auth-field-label" for="regFullName">Full Name</label>
                    <div class="auth-input-container">
                        <input type="text" class="auth-text-input" id="regFullName" name="full_name" placeholder="e.g. Radhika Sharma" required value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" autocomplete="name">
                    </div>
                </div>

                <div class="auth-field">
                    <label class="auth-field-label" for="regEmail">Email Address</label>
                    <div class="auth-input-container">
                        <input type="email" class="auth-text-input" id="regEmail" name="email" placeholder="radhika@example.com" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" autocomplete="email">
                    </div>
                </div>

                <div class="auth-field">
                    <label class="auth-field-label" for="regPhone">Mobile Number</label>
                    <div class="auth-input-container">
                        <input type="tel" class="auth-text-input" id="regPhone" name="phone" placeholder="10-digit mobile number" required value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" autocomplete="tel">
                    </div>
                </div>

                <div class="auth-field">
                    <label class="auth-field-label" for="regPassword">Password</label>
                    <div class="auth-input-container">
                        <input type="password" class="auth-text-input auth-text-input--password" id="regPassword" name="password" placeholder="At least 6 characters" minlength="6" required autocomplete="new-password">
                        <button type="button" class="auth-pass-toggle" onclick="togglePass('regPassword', this)" aria-label="Toggle password">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="auth-cta-btn">
                    <span>Create Account</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="9 18 15 12 9 6"></polyline></svg>
                </button>

                <p class="auth-switch-hint">
                    Already registered?
                    <span class="auth-switch-action" onclick="setAuthMode('login')">Sign In</span>
                </p>
            </form>

        </div>

        <footer class="auth-minimal-footer">
            <span>© <?php echo date('Y'); ?> Clothing Store. All rights reserved.</span>
            <span>256-Bit SSL Encrypted</span>
        </footer>

    </main>

</div>

<script>
function setAuthMode(mode) {
    const formLogin = document.getElementById('formLogin');
    const formRegister = document.getElementById('formRegister');
    const btnLogin = document.getElementById('tabBtnLogin');
    const btnRegister = document.getElementById('tabBtnRegister');
    const heading = document.getElementById('authHeading');
    const subheading = document.getElementById('authSubheading');

    if (mode === 'register') {
        formLogin.style.display = 'none';
        formRegister.style.display = 'flex';
        btnLogin.classList.remove('active');
        btnRegister.classList.add('active');
        heading.textContent = 'Create an Account';
        subheading.textContent = 'Register to manage orders and saved delivery addresses.';
        document.getElementById('regFullName').focus();
    } else {
        formLogin.style.display = 'flex';
        formRegister.style.display = 'none';
        btnLogin.classList.add('active');
        btnRegister.classList.remove('active');
        heading.textContent = 'Welcome Back';
        subheading.textContent = 'Please enter your account details to access your profile and cart.';
        document.getElementById('loginIdentity').focus();
    }
}

function togglePass(id, btn) {
    const input = document.getElementById(id);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        btn.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>';
    } else {
        input.type = 'password';
        btn.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
    }
}
</script>

<?php if ($firebase_config): ?>
<script type="module">
import { initializeApp } from 'https://www.gstatic.com/firebasejs/12.5.0/firebase-app.js';
import { getAuth, GoogleAuthProvider, signInWithPopup } from 'https://www.gstatic.com/firebasejs/12.5.0/firebase-auth.js';

const firebaseConfig = <?php echo json_encode($firebase_config, JSON_HEX_TAG); ?>;
const auth = getAuth(initializeApp(firebaseConfig));
const provider = new GoogleAuthProvider();
provider.setCustomParameters({ prompt: 'select_account' });
const googleButton = document.getElementById('firebaseGoogleBtn');
const firebaseError = document.getElementById('firebaseAuthError');

googleButton?.addEventListener('click', async () => {
    firebaseError.hidden = true;
    googleButton.disabled = true;
    googleButton.classList.add('is-loading');
    try {
        const credential = await signInWithPopup(auth, provider);
        const idToken = await credential.user.getIdToken(true);
        const response = await fetch('firebase-auth', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            credentials: 'same-origin',
            body: JSON.stringify({
                id_token: idToken,
                csrf_token: <?php echo json_encode($csrf_token); ?>,
                redirect: <?php echo json_encode($redirect); ?>
            })
        });
        const result = await response.json().catch(() => null);
        if (!response.ok || !result?.success) {
            throw new Error(result?.message || 'Google sign-in could not be completed. Please try again.');
        }
        window.location.assign(result.redirect || 'profile');
    } catch (error) {
        if (error?.code !== 'auth/popup-closed-by-user') {
            firebaseError.textContent = error?.message || 'Google sign-in could not be completed.';
            firebaseError.hidden = false;
        }
    } finally {
        googleButton.disabled = false;
        googleButton.classList.remove('is-loading');
    }
});
</script>
<?php endif; ?>

</body>
</html>
