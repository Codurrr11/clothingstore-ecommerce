<?php
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit; }
require_once __DIR__ . '/admin/includes/db.php';
require_once __DIR__ . '/includes/cashfree.php';
try {
    $pdo = get_db_connection();
    if (!$pdo) throw new RuntimeException('Database unavailable');
    $settings = rk_cf_settings($pdo);
    $raw = file_get_contents('php://input');
    $timestamp = $_SERVER['HTTP_X_WEBHOOK_TIMESTAMP'] ?? '';
    $signature = $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '';
    $valid_modes = [];
    foreach (['sandbox', 'production'] as $env) {
        if (!empty($settings[$env . '_secret']) && rk_cf_valid_signature(rk_cf_decrypt($settings[$env . '_secret']), $timestamp, $raw, $signature)) $valid_modes[] = $env;
    }
    if (!$valid_modes) { http_response_code(401); echo json_encode(['error' => 'Invalid signature']); exit; }
    $event = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    // Refund status (ours or Cashfree's auto-refund): settle the matching order_refunds row
    if (in_array($event['type'] ?? '', ['REFUND_STATUS_WEBHOOK', 'AUTO_REFUND_STATUS_WEBHOOK'], true)) {
        require_once __DIR__ . '/includes/refunds.php';
        $refund = $event['data']['refund'] ?? [];
        $q = $pdo->prepare("SELECT c.mode FROM order_refunds r JOIN cashfree_orders c ON c.order_id=r.order_id WHERE r.refund_id=?");
        $q->execute([(string)($refund['refund_id'] ?? '')]);
        $mode = $q->fetchColumn();
        if ($mode && in_array($mode, $valid_modes, true)) rk_refund_apply($pdo, (string)$refund['refund_id'], $refund);
        echo json_encode(['received' => true]);
        exit;
    }
    $number = $event['data']['order']['order_id'] ?? '';
    $q = $pdo->prepare('SELECT o.id,c.mode FROM orders o JOIN cashfree_orders c ON c.order_id=o.id WHERE o.order_number=?');
    $q->execute([$number]);
    $order = $q->fetch(PDO::FETCH_ASSOC);
    if ($order && in_array($order['mode'], $valid_modes, true)) rk_cf_verify($pdo, (int)$order['id']);
    echo json_encode(['received' => true]);
} catch (Throwable $e) { http_response_code(503); echo json_encode(['error' => 'Please retry notification']); }
