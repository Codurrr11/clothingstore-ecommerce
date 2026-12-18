<?php
/**
 * CLOTHING STORE — PRODUCT REVIEW SUBMISSION & VERIFICATION ENDPOINT
 *
 * Enforces customer authentication, verified order history validation,
 * duplicate submission checks, and handles submission into the moderation queue (pending).
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/includes/auth.php';

$action = trim($_REQUEST['action'] ?? 'submit_review');
$is_logged = is_customer_logged_in();
$customer = $is_logged ? get_logged_customer() : null;
$customer_id = $customer ? (int)$customer['id'] : 0;
$product_id = (int)($_REQUEST['product_id'] ?? 0);

$pdo = get_db_connection();
if (!$pdo) {
    echo json_encode([
        'success' => false,
        'message' => 'Database service temporarily unavailable. Please try again.'
    ]);
    exit;
}

// --------------------------------------------------------------------------
// ACTION 1: CHECK REVIEW ELIGIBILITY FOR THE ACTIVE PRODUCT
// --------------------------------------------------------------------------
if ($action === 'check_eligibility') {
    if (!$is_logged || $customer_id <= 0) {
        $login_redirect = 'login?redirect=' . urlencode('product-details?id=' . $product_id . '#productReviewsSection');
        echo json_encode([
            'success'       => true,
            'is_logged_in'  => false,
            'can_review'    => false,
            'reason'        => 'not_logged_in',
            'login_url'     => $login_redirect,
            'message'       => 'Please sign in to your Clothing Store account to write a verified review.'
        ]);
        exit;
    }

    if ($product_id <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid product identifier.'
        ]);
        exit;
    }

    // 1. Check existing customer review
    $existing = get_customer_product_review($customer_id, $product_id, $pdo);
    if ($existing) {
        if ($existing['status'] === 'pending') {
            echo json_encode([
                'success'      => true,
                'is_logged_in' => true,
                'can_review'   => false,
                'reason'       => 'already_pending',
                'review'       => [
                    'rating'     => (int)$existing['rating'],
                    'text'       => $existing['review_text'],
                    'created_at' => date('d M Y', strtotime($existing['created_at']))
                ],
                'message'      => 'Your review has been submitted and is currently pending curatorial verification.'
            ]);
            exit;
        }

        if ($existing['status'] === 'approved') {
            echo json_encode([
                'success'      => true,
                'is_logged_in' => true,
                'can_review'   => false,
                'reason'       => 'already_approved',
                'review'       => [
                    'rating'     => (int)$existing['rating'],
                    'text'       => $existing['review_text'],
                    'created_at' => date('d M Y', strtotime($existing['created_at']))
                ],
                'message'      => 'You have already published a verified review for this product.'
            ]);
            exit;
        }
    }

    // 2. Check completed purchase in order history
    $order = customer_has_purchased_product($customer_id, $product_id, $pdo);
    if (!$order) {
        echo json_encode([
            'success'      => true,
            'is_logged_in' => true,
            'can_review'   => false,
            'reason'       => 'not_purchased',
            'message'      => 'Please place an order for this product first. You can write a review after your order has been delivered.'
        ]);
        exit;
    }

    // Eligible!
    echo json_encode([
        'success'      => true,
        'is_logged_in' => true,
        'can_review'   => true,
        'reason'       => 'eligible',
        'order'        => [
            'id'     => (int)$order['order_id'],
            'number' => $order['order_number']
        ],
        'customer'     => [
            'name'  => $customer['full_name'],
            'email' => $customer['email'],
            'city'  => !empty($customer['city']) ? $customer['city'] : 'India'
        ],
        'csrf_token'   => get_customer_csrf_token()
    ]);
    exit;
}

// --------------------------------------------------------------------------
// ACTION 2: SUBMIT PRODUCT REVIEW
// --------------------------------------------------------------------------
if ($action === 'submit_review') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
        exit;
    }

    if (!$is_logged || $customer_id <= 0) {
        echo json_encode([
            'success'       => false,
            'require_login' => true,
            'message'       => 'Your session has expired. Please sign in to submit your review.'
        ]);
        exit;
    }

    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_customer_csrf_token($csrf)) {
        echo json_encode([
            'success' => false,
            'message' => 'Security token expired. Please refresh the page and try again.'
        ]);
        exit;
    }

    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product identifier.']);
        exit;
    }

    $rating = (int)($_POST['rating'] ?? 5);
    if ($rating < 1 || $rating > 5) {
        $rating = 5;
    }

    $review_text = trim($_POST['review_text'] ?? '');
    if (empty($review_text)) {
        echo json_encode(['success' => false, 'message' => 'Please provide your review thoughts on this product.']);
        exit;
    }
    if (mb_strlen($review_text) < 10) {
        echo json_encode(['success' => false, 'message' => 'Please share a few more details (minimum 10 characters).']);
        exit;
    }
    if (mb_strlen($review_text) > 3000) {
        echo json_encode(['success' => false, 'message' => 'Review exceeds the maximum 3,000 character limit.']);
        exit;
    }

    $city = trim($_POST['city'] ?? '');
    if (empty($city)) {
        $city = !empty($customer['city']) ? $customer['city'] : 'India';
    }

    // 1. Mandatory verification: Customer must have purchased this product
    $order = customer_has_purchased_product($customer_id, $product_id, $pdo);
    if (!$order) {
        echo json_encode([
            'success' => false,
            'message' => 'Only customers with a delivered order for this product can write a review. Please try again after your order is delivered.'
        ]);
        exit;
    }

    // 2. Prevent duplicate pending/approved reviews
    $existing = get_customer_product_review($customer_id, $product_id, $pdo);
    if ($existing && in_array($existing['status'], ['pending', 'approved'], true)) {
        echo json_encode([
            'success' => false,
            'message' => 'You have already submitted a review for this product.'
        ]);
        exit;
    }

    try {
        if ($existing && $existing['status'] === 'rejected') {
            // Update the previously rejected review back to pending with revised text
            $stmt = $pdo->prepare("
                UPDATE `product_reviews`
                SET `rating` = :rating,
                    `review_text` = :text,
                    `customer_city` = :city,
                    `order_id` = :oid,
                    `status` = 'pending',
                    `admin_note` = NULL,
                    `updated_at` = NOW()
                WHERE `id` = :id
            ");
            $stmt->execute([
                ':rating' => $rating,
                ':text'   => $review_text,
                ':city'   => $city,
                ':oid'    => (int)$order['order_id'],
                ':id'     => (int)$existing['id']
            ]);
        } else {
            // Insert fresh pending review
            $stmt = $pdo->prepare("
                INSERT INTO `product_reviews` 
                    (`product_id`, `customer_id`, `customer_name`, `customer_email`, `customer_city`, `order_id`, `rating`, `review_text`, `status`, `created_at`)
                VALUES 
                    (:pid, :cid, :cname, :cemail, :ccity, :oid, :rating, :text, 'pending', NOW())
            ");
            $stmt->execute([
                ':pid'    => $product_id,
                ':cid'    => $customer_id,
                ':cname'  => $customer['full_name'],
                ':cemail' => $customer['email'],
                ':ccity'  => $city,
                ':oid'    => (int)$order['order_id'],
                ':rating' => $rating,
                ':text'   => $review_text
            ]);
        }

        echo json_encode([
            'success'     => true,
            'status'      => 'pending',
            'message'     => 'Thank you! Your review has been submitted and is currently pending curatorial moderation.',
            'rating'      => $rating,
            'review_text' => $review_text,
            'city'        => $city,
            'date'        => date('d M Y')
        ]);
        exit;
    } catch (PDOException $e) {
        error_log("Failed to save product review: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Unable to submit review due to a server error. Please try again shortly.'
        ]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid action.']);
