<?php
if (!function_exists('rk_mobile_reply')) { http_response_code(404); exit; }
require_once $root . '/admin/includes/upload.php';

$csrf = $_POST['csrf'] ?? '';
if (!is_string($csrf) || !verify_customer_csrf_token($csrf)) {
    rk_mobile_reply(['message' => 'Your session expired. Refresh the page and try again.'], 403);
}

$id = (int)$customer['id'];
$directory = 'uploads/avatars/';
$photo = $_FILES['photo'] ?? null;
$remove = ($_POST['remove'] ?? '') === '1';
$newPath = null;
if (!$remove) {
    if (!$photo || ($photo['error'] ?? null) !== UPLOAD_ERR_OK || (int)$photo['size'] > 2 * 1024 * 1024) {
        rk_mobile_reply(['message' => 'Choose a JPG, PNG or WebP photo up to 2 MB.'], 422);
    }
    $image = @getimagesize($photo['tmp_name']);
    $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$image['mime'] ?? ''] ?? null;
    if (!$extension || !$image[0] || !$image[1] || $image[0] > 5000 || $image[1] > 5000) {
        rk_mobile_reply(['message' => 'Choose a JPG, PNG or WebP image up to 5,000 pixels per side.'], 422);
    }
    $newPath = rk_store_upload($photo, [
        'dir' => $root . '/' . $directory,
        'rel' => $directory,
        'name' => 'customer_' . $id . '_' . bin2hex(random_bytes(16)),
        'exts' => ['jpg', 'jpeg', 'png', 'webp'],
        'mimes' => ['image/jpeg', 'image/png', 'image/webp'],
        'save_ext' => $extension,
        'max_mb' => 2,
    ], $error);
    if (!$newPath) rk_mobile_reply(['message' => $error], 422);
}

try {
    $pdo->beginTransaction();
    $select = $pdo->prepare('SELECT avatar FROM customers WHERE id = ? FOR UPDATE');
    $select->execute([$id]);
    $oldPath = $select->fetchColumn();
    if ($oldPath === false) throw new RuntimeException('Customer account no longer exists.');
    $pdo->prepare('UPDATE customers SET avatar = ? WHERE id = ?')->execute([$newPath, $id]);
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($newPath) @unlink($root . '/' . $newPath);
    throw $error;
}

if (is_string($oldPath) && preg_match('~^uploads/avatars/customer_' . $id . '_[a-f0-9]{32}\.(?:jpg|png|webp)$~D', $oldPath)) {
    @unlink($root . '/' . $oldPath);
}
rk_mobile_reply(['src' => rk_mobile_image_path($newPath)]);
