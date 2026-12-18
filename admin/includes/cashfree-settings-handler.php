<?php
require_once dirname(__DIR__, 2) . '/includes/cashfree.php';
$cf_settings = rk_cf_settings($pdo);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_cashfree') {
    try {
        if (!verify_csrf_token($_POST['csrf_token'] ?? '')) throw new RuntimeException('Security token expired. Please reload and try again.');
        $mode = $_POST['cashfree_mode'] ?? '';
        if (!in_array($mode, ['sandbox', 'production'], true)) throw new RuntimeException('Choose Test or Live mode.');
        $values = ['enabled' => isset($_POST['cashfree_enabled']) ? 1 : 0, 'mode' => $mode];
        foreach (['sandbox', 'production'] as $env) {
            $app = trim($_POST[$env . '_app_id'] ?? '');
            $secret = trim($_POST[$env . '_secret'] ?? '');
            if (strlen($app) > 255 || preg_match('/[\r\n]/', $app . $secret) || strlen($secret) > 2048) throw new RuntimeException('Invalid Cashfree credentials.');
            // A blank password input preserves the encrypted secret, never exposes it.
            $values[$env . '_app_id'] = $app;
            if ($secret !== '') rk_cf_ensure_key();
            $values[$env . '_secret'] = $secret !== '' ? rk_cf_encrypt($secret) : ($cf_settings[$env . '_secret'] ?? '');
        }
        if ($values['enabled'] && (!$values[$mode . '_app_id'] || !$values[$mode . '_secret'])) throw new RuntimeException('Add the App ID and Secret Key for the selected mode before enabling payments.');
        $pdo->prepare('UPDATE cashfree_settings SET enabled=:enabled, mode=:mode, sandbox_app_id=:sandbox_app_id, sandbox_secret=:sandbox_secret, production_app_id=:production_app_id, production_secret=:production_secret WHERE id=1')->execute($values);
        $_SESSION['cf_notice'] = 'Cashfree settings saved.';
    } catch (Throwable $e) { $_SESSION['cf_notice'] = $e instanceof RuntimeException ? $e->getMessage() : 'Unable to save payment settings.'; }
    header('Location: site-branding#cashfree-settings');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'test_cashfree') {
    // Tests the keys already saved for the chosen environment; nothing is changed
    $env = ($_POST['test_mode'] ?? '') === 'production' ? 'production' : 'sandbox';
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['cf_notice'] = 'Security token expired. Please reload and try again.';
    } elseif (empty($cf_settings[$env . '_app_id']) || empty($cf_settings[$env . '_secret'])) {
        $_SESSION['cf_notice'] = 'Save the ' . ($env === 'production' ? 'Live' : 'Test') . ' App ID and Secret Key first, then test.';
    } else {
        [$ok, $message] = rk_cf_test_connection($cf_settings, $env);
        $_SESSION['cf_notice'] = ($ok ? '✓ ' : '✗ ') . $message;
    }
    header('Location: site-branding#cashfree-settings');
    exit;
}
