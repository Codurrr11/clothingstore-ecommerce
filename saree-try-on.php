<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/meta-try-on.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function rk_try_on_error(int $status, string $message): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['message' => $message]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    rk_try_on_error(405, 'Use the product try-on form.');
}
if (!is_customer_logged_in()) rk_try_on_error(401, 'Sign in to generate your try-on image.');
$customerId = (int)$_SESSION['customer_id'];
$csrf = $_POST['csrf_token'] ?? '';
if (!is_string($csrf) || !verify_customer_csrf_token($csrf)) rk_try_on_error(403, 'Refresh the page and try again.');

$photo = $_FILES['photo'] ?? [];
if (($photo['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($photo['tmp_name'] ?? null)
    || !is_uploaded_file($photo['tmp_name']) || $photo['size'] > RK_TRY_ON_UPLOAD_MB * 1024 * 1024) {
    rk_try_on_error(422, 'Choose a JPG, PNG or WebP photo up to ' . RK_TRY_ON_UPLOAD_MB . ' MB.');
}
$allowed = ['image/jpeg', 'image/png', 'image/webp'];
$dimensions = @getimagesize($photo['tmp_name']);
if (!$dimensions || !in_array($dimensions['mime'], $allowed, true)
    || $dimensions[0] * $dimensions[1] > 24000000) {
    rk_try_on_error(422, 'Choose a supported photo with fewer than 24 megapixels.');
}

$productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$productId) rk_try_on_error(422, 'Select a valid saree.');

try {
    $pdo = get_db_connection();
    $encrypted = $pdo ? rk_meta_try_on_key($pdo) : '';
    if ($encrypted === '') rk_try_on_error(503, 'AI try-on is currently unavailable.');

    $query = $pdo->prepare("SELECT p.title, p.primary_image, pi.image_path FROM products p
        LEFT JOIN product_images pi ON pi.product_id = p.id
        WHERE p.id = ? AND (p.stock_status IS NULL OR p.stock_status != 'archived')
        ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC");
    $query->execute([$productId]);
    $rows = $query->fetchAll();
    $paths = array_column($rows, 'image_path');
    $paths[] = $rows[0]['primary_image'] ?? '';
    $reference = null;
    foreach (rk_try_on_reference_paths($paths) as $relative) {
        if (!$relative || !preg_match('~^(uploads/products|assets/images/products)/~', rk_frontend_image_url($relative))) continue;
        $file = realpath(__DIR__ . '/' . rk_frontend_image_url($relative));
        $directory = $file ? str_replace('\\', '/', $file) : '';
        $root = str_replace('\\', '/', __DIR__) . '/';
        if (!str_starts_with($directory, $root . 'uploads/products/')
            && !str_starts_with($directory, $root . 'assets/images/products/')) continue;
        if (!is_file($file) || filesize($file) > 5 * 1024 * 1024) continue;
        $info = @getimagesize($file);
        if ($info && in_array($info['mime'], $allowed, true)) {
            $reference = 'data:' . $info['mime'] . ';base64,' . base64_encode(file_get_contents($file));
            break;
        }
    }
    if ($reference === null) rk_try_on_error(422, 'This saree does not have a supported try-on photo.');
    if (time() - (int)($_SESSION['meta_try_on_at'] ?? 0) < 60) {
        rk_try_on_error(429, 'Please wait one minute between generations.');
    }
    $_SESSION['meta_try_on_at'] = time();
    session_write_close();

    require_once __DIR__ . '/includes/cashfree.php';
    $payload = rk_try_on_edit_payload(
        'data:' . $dimensions['mime'] . ';base64,' . base64_encode(file_get_contents($photo['tmp_name'])),
        $reference
    );
    $options = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\nAuthorization: Bearer " . rk_cf_decrypt($encrypted) . "\r\n",
        'content' => $payload,
        'timeout' => 100,
        'follow_location' => 0,
        'ignore_errors' => true,
    ]]);
    $response = @file_get_contents('https://api.meta.ai/v1/images/edits', false, $options);
    if ($response === false || !preg_match('~^HTTP/\S+ 2\d\d\b~', $http_response_header[0] ?? '')) {
        throw new RuntimeException('Meta image request failed');
    }
    $result = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
    unset($response);
    $image = base64_decode($result['data'][0]['b64_json'] ?? '', true);
    unset($result);
    if (!$image || (@getimagesizefromstring($image)['mime'] ?? '') !== 'image/png') {
        throw new RuntimeException('Invalid image response');
    }
    try {
        $pdo->beginTransaction();
        $save = $pdo->prepare('INSERT INTO customer_try_on_gallery (customer_id, product_title, image, product_id) VALUES (?, ?, ?, ?)');
        $save->bindValue(1, $customerId, PDO::PARAM_INT);
        $save->bindValue(2, $rows[0]['title']);
        $save->bindValue(3, '', PDO::PARAM_LOB);
        $save->bindValue(4, $productId, PDO::PARAM_INT);
        $save->execute();
        $galleryId = $pdo->lastInsertId();
        $chunk = $pdo->prepare('INSERT INTO try_on_image_chunks (gallery_id, position, image_data) VALUES (?, ?, ?)');
        $chunk->bindValue(1, $galleryId);
        $chunkSize = 256 * 1024;
        $imageSize = strlen($image);
        for ($offset = 0, $position = 0; $offset < $imageSize; $offset += $chunkSize, $position++) {
            $chunk->bindValue(2, $position, PDO::PARAM_INT);
            $chunk->bindValue(3, substr($image, $offset, $chunkSize), PDO::PARAM_LOB);
            $chunk->execute();
        }
        $pdo->commit();
        header('X-Try-On-Saved: 1');
        header('X-Try-On-Gallery-Id: ' . $galleryId);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Try-on gallery save failed (SQLSTATE ' . $e->getCode() . ')');
    }
    header('Content-Type: image/png');
    echo $image;
} catch (Throwable $e) {
    rk_try_on_error(502, 'The AI service could not generate your image. Please try again later.');
}
