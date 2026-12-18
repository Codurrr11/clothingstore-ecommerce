<?php
require_once __DIR__ . '/includes/auth.php';

header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id || !is_customer_logged_in()) {
    http_response_code(404);
    exit;
}
$pdo = get_db_connection();
if (!$pdo) {
    http_response_code(503);
    exit;
}
$stmt = $pdo->prepare('SELECT image FROM customer_try_on_gallery WHERE id = ? AND customer_id = ?');
$stmt->execute([$id, (int)$_SESSION['customer_id']]);
$image = $stmt->fetchColumn();
if ($image === false) {
    http_response_code(404);
    exit;
}
if ($image === '') {
    $parts = $pdo->prepare('SELECT image_data FROM try_on_image_chunks WHERE gallery_id = ? ORDER BY position');
    $parts->execute([$id]);
    $image = implode('', $parts->fetchAll(PDO::FETCH_COLUMN));
    if ($image === '') {
        http_response_code(404);
        exit;
    }
}
header('Content-Type: image/png');
if (($_GET['download'] ?? '') === '1') {
    header('Content-Disposition: attachment; filename="clothingstore-try-on-' . $id . '.png"');
}
echo $image;
