<?php
if (!function_exists('rk_mobile_reply')) { http_response_code(404); exit; }
require_once dirname(__DIR__, 2) . '/admin/includes/db.php';

$productId = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$productId) rk_mobile_reply(['message' => 'Invalid product identifier.'], 400);

$pdo = get_db_connection();
if (!$pdo) rk_mobile_reply(['message' => 'The store database is unavailable.'], 503);
$product = $pdo->prepare("SELECT id FROM products WHERE id = ? AND (stock_status IS NULL OR stock_status <> 'archived')");
$product->execute([$productId]);
if (!$product->fetchColumn()) rk_mobile_reply(['message' => 'Product not found.'], 404);

$stats = get_product_review_stats($productId, $pdo);
rk_mobile_reply([
    'rating' => $stats['average'],
    'count' => $stats['total'],
    'breakdown' => $stats['breakdown'],
    'reviews' => array_map(static fn($review) => [
        'id' => (string)$review['id'],
        'name' => trim($review['customer_name'] ?? '') ?: 'Clothing Store customer',
        'city' => $review['customer_city'] ?? '',
        'date' => date('d M Y', strtotime($review['created_at'])),
        'rating' => max(1, min(5, (int)$review['rating'])),
        'text' => $review['review_text'] ?? '',
    ], $stats['reviews']),
]);
