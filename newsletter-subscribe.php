<?php
require_once __DIR__ . '/includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
function rk_newsletter_reply($status, $success, $message) {
    http_response_code($status);
    echo json_encode(['success' => $success, 'message' => $message]);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    rk_newsletter_reply(405, false, 'Please use the newsletter form.');
}
$csrfToken = $_POST['csrf_token'] ?? '';
if (!is_string($csrfToken) || !verify_customer_csrf_token($csrfToken)) {
    rk_newsletter_reply(403, false, 'Please refresh this page and try again.');
}
$mobile = $_POST['mobile'] ?? '';
if (!is_string($mobile) || strlen($mobile) > 24
    || !preg_match('/^(?:\+?91)?([6-9][0-9]{9})$/D', str_replace([' ', '-'], '', trim($mobile)), $mobileMatch)) {
    rk_newsletter_reply(422, false, 'Please enter a valid Indian mobile number, with or without +91.');
}
if (($_POST['whatsapp_consent'] ?? '') !== '1') {
    rk_newsletter_reply(422, false, 'Please agree to receive WhatsApp updates.');
}
$mobile = '+91' . $mobileMatch[1];
if (time() - (int)($_SESSION['newsletter_last_signup'] ?? 0) < 30) {
    rk_newsletter_reply(429, false, 'Please wait a moment before trying again.');
}
try {
    $pdo = get_db_connection();
    if (!$pdo) throw new RuntimeException('Database unavailable');
    $stmt = $pdo->prepare('INSERT INTO whatsapp_subscribers (mobile) VALUES (?) ON DUPLICATE KEY UPDATE mobile = VALUES(mobile)');
    $stmt->execute([$mobile]);
    $_SESSION['newsletter_last_signup'] = time();
    rk_newsletter_reply(200, true, 'Thanks! You’re signed up for WhatsApp updates.');
} catch (Throwable $e) {
    error_log('Newsletter signup failed: ' . $e->getMessage());
    rk_newsletter_reply(503, false, 'Sign-ups are temporarily unavailable. Please try again later.');
}
