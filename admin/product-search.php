<?php
/**
 * RK ADMIN — PRODUCT LOOKUP (JSON) for the related-products picker.
 *
 *   product-search?q=<name or sku>&exclude=<id>         up to 10 matches
 *   product-search?auto=<category id>&exclude=<id>      up to 8 from that category, newest first
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

header('Content-Type: application/json; charset=utf-8');

$pdo = get_db_connection();
if (!$pdo) {
    echo json_encode([]);
    exit;
}

$exclude = (int)($_GET['exclude'] ?? 0);
$q       = trim((string)($_GET['q'] ?? ''));
$auto    = (int)($_GET['auto'] ?? 0);

$base = "SELECT `id`, `title`, `sku`, `primary_image` FROM `products`
         WHERE `id` != :ex AND (`stock_status` IS NULL OR `stock_status` != 'archived')";

if ($auto > 0) {
    $stmt = $pdo->prepare("$base AND `category_id` = :cid ORDER BY `stock_status` = 'out_of_stock', `id` DESC LIMIT 8");
    $stmt->execute([':ex' => $exclude, ':cid' => $auto]);
} elseif (mb_strlen($q) >= 2) {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $stmt = $pdo->prepare("$base AND (`title` LIKE :q1 OR `sku` LIKE :q2) ORDER BY `id` DESC LIMIT 10");
    $stmt->execute([':ex' => $exclude, ':q1' => $like, ':q2' => $like]);
} else {
    echo json_encode([]);
    exit;
}

$out = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $out[] = [
        'id'    => (int)$r['id'],
        'title' => $r['title'],
        'sku'   => $r['sku'],
        'image' => rk_admin_image_url((string)$r['primary_image']),
    ];
}
echo json_encode($out);
