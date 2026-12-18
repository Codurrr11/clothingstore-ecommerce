<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cashfree.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit; }
if ((!is_customer_logged_in() && empty($_SESSION['guest_orders'])) || !verify_customer_csrf_token($_POST['csrf_token'] ?? '')) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Please sign in and reload this page.']); exit; }
try {
    $pdo = get_db_connection();
    $id = (int)($_POST['order_id'] ?? 0);
    $order = rk_cf_order($pdo, $id);
    if (!rk_order_belongs_to_visitor($order)) { http_response_code(404); throw new RuntimeException('Order not found.'); }
    echo json_encode(['success'=>true, 'cashfree'=>rk_cf_start($pdo, $id)]);
} catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'Unable to open payment. Please check your order status or contact the store.']); }
