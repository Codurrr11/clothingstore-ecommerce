<?php
/**
 * CLOTHING STORE — FRONTEND CUSTOMER LOGOUT
 */
require_once __DIR__ . '/includes/auth.php';

customer_logout();

// Only same-site relative redirects are allowed
$redirect = rk_safe_redirect($_GET['redirect'] ?? '', 'login?notice=logged_out');

header("Location: $redirect");
exit;
