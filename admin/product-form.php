<?php

/**
 * ADMIN — PRODUCT ADD & EDIT FORM
 *
 * Manage individual clothing listings, pricing, discounts, stock availability,
 * multi-image gallery (uploads + URLs), sizes, fabric, and fit specifications.
 * Uses PRG pattern to prevent form resubmission on browser refresh.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();
require_once __DIR__ . '/includes/category-helpers.php';

$pdo = get_db_connection();
require_once dirname(__DIR__) . '/includes/inventory.php';
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

// --------------------------------------------------------------------------
// 1. DETERMINE MODE: ADD VS EDIT
// --------------------------------------------------------------------------
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$is_edit    = ($product_id > 0);
$product    = null;
$existing_images = [];

if ($is_edit) {
    $stmt = $pdo->prepare("SELECT * FROM `products` WHERE `id` = :id LIMIT 1");
    $stmt->execute([':id' => $product_id]);
    $product = $stmt->fetch();

    if (!$product) {
        $_SESSION['flash_msg']  = 'The requested product does not exist.';
        $_SESSION['flash_type'] = 'error';
        header('Location: products');
        exit;
    }

    // Fetch existing gallery images
    $img_stmt = $pdo->prepare("SELECT * FROM `product_images` WHERE `product_id` = :id ORDER BY `is_primary` DESC, `sort_order` ASC, `id` ASC");
    $img_stmt->execute([':id' => $product_id]);
    $existing_images = $img_stmt->fetchAll();
}

// Fetch all categories for the top dropdown selector
$cat_stmt = $pdo->query("SELECT `id`, `name` FROM `categories` ORDER BY `name` ASC");
$all_categories = $cat_stmt->fetchAll();

// Fetch all tags for multi-select tag picker
$tag_stmt = $pdo->query("SELECT `id`, `name`, `slug` FROM `tags` ORDER BY `name` ASC");
$all_tags = $tag_stmt->fetchAll();

// Fetch existing assigned tags if in edit mode
$selected_tag_ids = [];
if ($is_edit) {
    $pt_stmt = $pdo->prepare("SELECT `tag_id` FROM `product_tags` WHERE `product_id` = :pid");
    $pt_stmt->execute([':pid' => $product_id]);
    $selected_tag_ids = array_map('intval', $pt_stmt->fetchAll(PDO::FETCH_COLUMN));
}

// Extra categories and hand-picked related products (edit mode)
$selected_extra_cat_ids = [];
$related_products = [];
if ($is_edit) {
    $pc_stmt = $pdo->prepare("SELECT `category_id` FROM `product_categories` WHERE `product_id` = :pid");
    $pc_stmt->execute([':pid' => $product_id]);
    $selected_extra_cat_ids = array_map('intval', $pc_stmt->fetchAll(PDO::FETCH_COLUMN));
}

/** id, title, sku and cover image for the related-products picker, in the given order. */
function rk_related_rows(PDO $pdo, array $ids) {
    if (!$ids) return [];
    $in = implode(',', array_map('intval', $ids));
    $rows = $pdo->query("SELECT `id`, `title`, `sku`, `primary_image` FROM `products` WHERE `id` IN ($in)")->fetchAll(PDO::FETCH_ASSOC);
    $by_id = array_column($rows, null, 'id');
    $out = [];
    foreach ($ids as $id) {
        if (isset($by_id[$id])) $out[] = $by_id[$id];
    }
    return $out;
}

// --------------------------------------------------------------------------
// 2. PROCESS FORM SUBMISSION (POST)
// --------------------------------------------------------------------------
$form_errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $form_errors[] = 'Security validation failed or session expired. Please try again.';
    } else {
        // Collect & sanitize inputs
        $category_id  = (int)($_POST['category_id'] ?? 0);
        $title        = trim($_POST['title'] ?? '');
        $sku          = trim($_POST['sku'] ?? '');
        $price_raw    = trim($_POST['price'] ?? '');
        $sale_raw     = trim($_POST['sale_price'] ?? '');
        $stock_status = ($_POST['stock_status'] ?? 'in_stock') === 'out_of_stock' ? 'out_of_stock' : 'in_stock';
        $stock_raw = trim((string)($_POST['stock_quantity'] ?? ''));
        $threshold_raw = trim((string)($_POST['low_stock_threshold'] ?? '5'));
        $stock_quantity = $stock_raw === '' ? null : filter_var($stock_raw, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>1000000]]);
        $low_stock_threshold = filter_var($threshold_raw, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>1000000]]);
        if ($stock_quantity === false || $low_stock_threshold === false) $form_errors[] = 'Stock quantity and alert threshold must be whole numbers from 0 to 1,000,000.';
        if ($stock_quantity !== null && $stock_quantity !== false) $stock_status = $stock_quantity === 0 ? 'out_of_stock' : 'in_stock';
        $badge             = trim($_POST['badge'] ?? '');
        $fabric            = trim($_POST['fabric'] ?? '');
        $color             = trim($_POST['color'] ?? '');
        $sizes             = trim($_POST['sizes'] ?? '');
        $weave             = trim($_POST['weave'] ?? '');
        $occasion          = trim($_POST['occasion'] ?? '');
        $description       = trim($_POST['description'] ?? '');
        $short_desc        = trim($_POST['short_description'] ?? '');
        if ($short_desc === '' && $description !== '') {
            $short_desc = mb_substr(strip_tags($description), 0, 180);
        }
        $washing           = trim($_POST['washing'] ?? '');
        $wash_care         = trim($_POST['wash_care'] ?? '');

        // Primary image selection for existing images
        $selected_primary_image_id = (int)($_POST['primary_image_id'] ?? 0);
        // Images marked for deletion in edit mode
        $delete_image_ids = isset($_POST['delete_images']) && is_array($_POST['delete_images'])
            ? array_map('intval', $_POST['delete_images'])
            : [];

        // Assigned Tag IDs (Multi-select)
        $tag_ids = isset($_POST['tag_ids']) && is_array($_POST['tag_ids'])
            ? array_map('intval', $_POST['tag_ids'])
            : [];

        // Featured in menu flag (one per category — exclusive)
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;

        // Extra categories (the main one is category_id); unknown ids are dropped
        $valid_cat_ids = array_map('intval', array_column($all_categories, 'id'));
        $extra_category_ids = array_values(array_unique(array_intersect(
            array_map('intval', (array)($_POST['extra_category_ids'] ?? [])),
            $valid_cat_ids
        )));
        $extra_category_ids = array_values(array_diff($extra_category_ids, [$category_id]));

        // Tax, unit and shipping weight
        $unit = in_array($_POST['unit'] ?? '', RK_PRODUCT_UNITS, true) ? $_POST['unit'] : 'Piece';
        $gst_percent = (float)($_POST['gst_percent'] ?? 5);
        if (!in_array($gst_percent, array_map('floatval', RK_GST_RATES), true)) {
            $form_errors[] = 'Please choose a valid GST rate.';
        }
        $hsn_code = trim((string)($_POST['hsn_code'] ?? ''));
        if ($hsn_code !== '' && !preg_match('/^\d{4,8}$/', $hsn_code)) {
            $form_errors[] = 'HSN code must be 4 to 8 digits (e.g. 6205 for shirts, 6203 for trousers/jackets).';
        }
        $weight_raw = trim((string)($_POST['weight_grams'] ?? ''));
        $weight_grams = $weight_raw === '' ? null : filter_var($weight_raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
        if ($weight_grams === false) $form_errors[] = 'Weight must be a whole number of grams (1 to 100000).';

        // Inventory and pre-order
        $track_inventory = isset($_POST['track_inventory']) ? 1 : 0;
        $allow_preorder  = isset($_POST['allow_preorder']) ? 1 : 0;
        if ($track_inventory && $stock_quantity === null) {
            $form_errors[] = 'Enter the current stock when Inventory Enable is on.';
        }

        // Product group: sarees sharing a code show as options of each other
        $group_code        = mb_substr(trim((string)($_POST['group_code'] ?? '')), 0, 60);
        $group_title       = mb_substr(trim((string)($_POST['group_title'] ?? '')), 0, 100);
        $group_option_name = mb_substr(trim((string)($_POST['group_option_name'] ?? '')), 0, 100);
        if ($group_code !== '' && $group_option_name === '') {
            $form_errors[] = 'Enter the group option name (e.g. the colour) so shoppers can tell the options apart.';
        }

        // Hand-picked related products, in the order chosen; never the product itself
        $related_ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['related_ids'] ?? [])))));
        $related_ids = array_slice(array_values(array_diff($related_ids, [$product_id])), 0, 20);

        // Validation: Category
        if ($category_id <= 0) {
            $form_errors[] = 'Please select a catalog category.';
        } else {
            $cat_check = $pdo->prepare("SELECT `id`, `name` FROM `categories` WHERE `id` = :id LIMIT 1");
            $cat_check->execute([':id' => $category_id]);
            $cat_row = $cat_check->fetch();
            if (!$cat_row) {
                $form_errors[] = 'The chosen category is invalid.';
            }
        }

        // Validation: Title
        if ($title === '') {
            $form_errors[] = 'Product title is required.';
        } elseif (mb_strlen($title) < 3 || mb_strlen($title) > 255) {
            $form_errors[] = 'Title must be between 3 and 255 characters.';
        }

        // Validation: Pricing
        if ($price_raw === '' || !is_numeric($price_raw) || (float)$price_raw < 0) {
            $form_errors[] = 'Please enter a valid regular price.';
        }
        $price = (float)$price_raw;

        // Selling price is what the customer pays; stored as sale_price only
        // when it is below the MRP (equal means no discount)
        $sale_price = null;
        if ($sale_raw === '' || !is_numeric($sale_raw) || (float)$sale_raw <= 0) {
            $form_errors[] = 'Please enter the selling price.';
        } else {
            $sale_price = (float)$sale_raw;
            if ($sale_price > $price) {
                $form_errors[] = 'Selling price cannot be higher than the MRP.';
            } elseif ($sale_price >= $price) {
                $sale_price = null;
            }
        }

        // Auto-generate SKU if empty
        if ($sku === '') {
            $cat_prefix = !empty($cat_row['name']) ? strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $cat_row['name']), 0, 3)) : 'CS';
            $sku = 'CS-' . ($cat_prefix ?: 'PRD') . '-' . str_pad((string)mt_rand(1, 999), 3, '0', STR_PAD_LEFT);
        }

        // Generate clean unique slug
        $slug = rk_generate_unique_slug($pdo, $title, $is_edit ? $product_id : 0);

        // Upload verification
        $has_new_uploads = false;
        if (isset($_FILES['images']) && is_array($_FILES['images']['name'])) {
            foreach ($_FILES['images']['error'] as $err) {
                if ($err === UPLOAD_ERR_OK) {
                    $has_new_uploads = true;
                    break;
                }
            }
        }

        // Parse optional image URLs (one per line: https://..., http://..., or assets/...)
        $image_urls_raw = trim((string)($_POST['image_urls'] ?? ''));
        $url_paths = [];
        if ($image_urls_raw !== '') {
            foreach (preg_split('/\r\n|\r|\n/', $image_urls_raw) as $line) {
                $u = trim($line);
                if ($u === '') continue;
                if (preg_match('#^(https?://|assets/)#i', $u)) {
                    $url_paths[] = $u;
                } else {
                    $form_errors[] = 'Invalid image URL "' . htmlspecialchars($u) . '". Must start with https://, http://, or assets/.';
                }
            }
        }

        // In Add mode, at least one photo (upload or URL) is required
        $has_new_photo = !empty($url_paths);
        if (!$has_new_photo && $has_new_uploads) {
            foreach ($_FILES['images']['name'] as $k => $nm) {
                if ($_FILES['images']['error'][$k] === UPLOAD_ERR_OK && !rk_is_video_path($nm)) {
                    $has_new_photo = true;
                    break;
                }
            }
        }
        if (!$is_edit && !$has_new_photo) {
            $form_errors[] = 'Please upload at least one product photo or provide an image URL.';
        }

        // Execute save if no validation errors
        if (empty($form_errors)) {
            $target_dir = dirname(__DIR__) . '/uploads/products/';
            if (!is_dir($target_dir)) {
                @mkdir($target_dir, 0777, true);
            }

            $allowed_exts  = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            // Short product videos (drape, pallu, zari close-ups) live in the same gallery
            $video_exts    = ['mp4', 'webm', 'mov', 'm4v'];
            $video_mimes   = ['video/mp4', 'video/webm', 'video/quicktime', 'video/x-m4v'];
            $uploaded_paths = [];

            // Process new file uploads
            if ($has_new_uploads) {
                $file_count = count($_FILES['images']['name']);

                for ($i = 0; $i < $file_count; $i++) {
                    if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) {
                        continue;
                    }

                    $file_tmp  = $_FILES['images']['tmp_name'][$i];
                    $file_name = $_FILES['images']['name'][$i];
                    $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                    $is_video = in_array($file_ext, $video_exts, true);

                    if (!$is_video && !in_array($file_ext, $allowed_exts, true)) {
                        $form_errors[] = 'File "' . htmlspecialchars($file_name) . '" format is not supported (photos: JPG, PNG, WEBP, GIF; videos: MP4, WEBM, MOV).';
                        continue;
                    }

                    $stored = rk_store_upload([
                        'name'     => $file_name,
                        'tmp_name' => $file_tmp,
                        'size'     => $_FILES['images']['size'][$i],
                    ], [
                        'dir'      => $target_dir,
                        'rel'      => 'uploads/products/',
                        'name'     => ($is_video ? 'product_video_' : 'product_') . bin2hex(random_bytes(6)) . '_' . time() . '_' . $i,
                        'save_ext' => $file_ext === 'm4v' ? 'mp4' : $file_ext,
                        'exts'     => $is_video ? $video_exts : $allowed_exts,
                        'mimes'    => $is_video ? $video_mimes : $allowed_mimes,
                        'max_mb'   => $is_video ? 30 : 8,
                        'msg_size' => $is_video
                            ? 'Video "' . htmlspecialchars($file_name) . '" exceeds the 30MB size limit. Keep product videos short (10 to 30 seconds).'
                            : 'Photo "' . htmlspecialchars($file_name) . '" exceeds the 8MB size limit.',
                        'msg_mime' => 'File "' . htmlspecialchars($file_name) . '" is not a valid ' . ($is_video ? 'video' : 'image') . '.',
                        'msg_save' => 'Failed to save uploaded image "' . htmlspecialchars($file_name) . '".',
                    ], $upload_error);

                    if ($stored === false) {
                        $form_errors[] = $upload_error;
                        continue;
                    }
                    $uploaded_paths[] = $stored;
                }
            }

            if (empty($form_errors)) {
                $uploaded_paths = array_merge($uploaded_paths, $url_paths);
                $extra_params = [
                    ':unit'              => $unit,
                    ':gst_percent'       => $gst_percent,
                    ':hsn_code'          => $hsn_code !== '' ? $hsn_code : null,
                    ':weight_grams'      => $weight_grams,
                    ':track_inventory'   => $track_inventory,
                    ':allow_preorder'    => $allow_preorder,
                    ':group_code'        => $group_code !== '' ? $group_code : null,
                    ':group_title'       => $group_title !== '' ? $group_title : null,
                    ':group_option_name' => $group_option_name !== '' ? $group_option_name : null,
                ];
                // Replace a product's extra categories and related products
                $rk_sync_links = function ($pid) use ($pdo, $extra_category_ids, $related_ids) {
                    $pdo->prepare("DELETE FROM `product_categories` WHERE `product_id` = :pid")->execute([':pid' => $pid]);
                    $ins_pc = $pdo->prepare("INSERT INTO `product_categories` (`product_id`, `category_id`) VALUES (:pid, :cid)");
                    foreach ($extra_category_ids as $cid) {
                        $ins_pc->execute([':pid' => $pid, ':cid' => $cid]);
                    }
                    $pdo->prepare("DELETE FROM `product_related` WHERE `product_id` = :pid")->execute([':pid' => $pid]);
                    if ($related_ids) {
                        $existing = $pdo->query("SELECT `id` FROM `products` WHERE `id` IN (" . implode(',', $related_ids) . ")")->fetchAll(PDO::FETCH_COLUMN);
                        $ins_pr = $pdo->prepare("INSERT INTO `product_related` (`product_id`, `related_id`, `sort_order`) VALUES (:pid, :rid, :sort)");
                        foreach ($related_ids as $sort => $rid) {
                            if (in_array($rid, array_map('intval', $existing), true)) {
                                $ins_pr->execute([':pid' => $pid, ':rid' => $rid, ':sort' => $sort]);
                            }
                        }
                    }
                };

                if ($is_edit) {
                    // Update existing product
                    $update_stmt = $pdo->prepare("
                        UPDATE `products` SET
                            `category_id`       = :category_id,
                            `title`             = :title,
                            `slug`              = :slug,
                            `sku`               = :sku,
                            `price`             = :price,
                            `sale_price`        = :sale_price,
                            `stock_status`      = :stock_status,
                            `stock_quantity` = :stock_quantity,
                            `low_stock_threshold` = :low_stock_threshold,
                            `fabric`            = :fabric,
                            `color`             = :color,
                            `sizes`             = :sizes,
                            `weave`             = :weave,
                            `occasion`          = :occasion,
                            `badge`             = :badge,
                            `short_description` = :short_description,
                            `description`       = :description,
                            `washing`           = :washing,
                            `wash_care`         = :wash_care,
                            `is_featured`       = :is_featured,
                            `unit`              = :unit,
                            `gst_percent`       = :gst_percent,
                            `hsn_code`          = :hsn_code,
                            `weight_grams`      = :weight_grams,
                            `track_inventory`   = :track_inventory,
                            `allow_preorder`    = :allow_preorder,
                            `group_code`        = :group_code,
                            `group_title`       = :group_title,
                            `group_option_name` = :group_option_name
                        WHERE `id` = :id
                    ");

                    // If marking as featured, clear the flag on other products in the same category first
                    if ($is_featured) {
                        $pdo->prepare("UPDATE `products` SET `is_featured` = 0 WHERE `category_id` = :cid AND `id` != :pid")
                            ->execute([':cid' => $category_id, ':pid' => $product_id]);
                    }

                    $update_stmt->execute([
                        ':category_id'       => $category_id,
                        ':title'             => $title,
                        ':slug'              => $slug,
                        ':sku'               => $sku,
                        ':price'             => $price,
                        ':sale_price'        => $sale_price,
                        ':stock_status'      => $stock_status,
                        ':stock_quantity' => $stock_quantity,
                        ':low_stock_threshold' => $low_stock_threshold,
                        ':fabric'            => $fabric,
                        ':color'             => $color,
                        ':sizes'             => $sizes,
                        ':weave'             => $weave,
                        ':occasion'          => $occasion,
                        ':badge'             => $badge,
                        ':short_description' => $short_desc,
                        ':description'       => $description,
                        ':washing'           => $washing,
                        ':wash_care'         => $wash_care,
                        ':is_featured'       => $is_featured,
                        ':id'                => $product_id
                    ] + $extra_params);
                    $rk_sync_links($product_id);

                    // Remove marked gallery images
                    if (!empty($delete_image_ids)) {
                        $del_img_stmt = $pdo->prepare("SELECT `id`, `image_path` FROM `product_images` WHERE `product_id` = :pid AND `id` = :id LIMIT 1");
                        $del_exec = $pdo->prepare("DELETE FROM `product_images` WHERE `id` = :id");

                        foreach ($delete_image_ids as $del_id) {
                            $del_img_stmt->execute([':pid' => $product_id, ':id' => $del_id]);
                            $img_to_del = $del_img_stmt->fetch();
                            if ($img_to_del) {
                                if (!preg_match('#^https?://#i', (string)$img_to_del['image_path'])) {
                                    $physical_path = dirname(__DIR__) . '/' . ltrim($img_to_del['image_path'], '/');
                                    if (file_exists($physical_path) && is_file($physical_path)) {
                                        @unlink($physical_path);
                                    }
                                }
                                $del_exec->execute([':id' => $del_id]);
                            }
                        }
                    }

                    // Insert newly uploaded images into product_images
                    if (!empty($uploaded_paths)) {
                        $insert_img_stmt = $pdo->prepare("INSERT INTO `product_images` (`product_id`, `image_path`, `is_primary`, `sort_order`) VALUES (:pid, :path, 0, :sort)");
                        $curr_max_sort = (int)$pdo->query("SELECT COALESCE(MAX(`sort_order`), 0) FROM `product_images` WHERE `product_id` = $product_id")->fetchColumn();

                        foreach ($uploaded_paths as $idx => $up_path) {
                            $insert_img_stmt->execute([
                                ':pid'  => $product_id,
                                ':path' => $up_path,
                                ':sort' => $curr_max_sort + $idx + 1
                            ]);
                        }
                    }

                    // Handle primary image designation
                    $all_imgs = $pdo->prepare("SELECT * FROM `product_images` WHERE `product_id` = :pid ORDER BY `id` ASC");
                    $all_imgs->execute([':pid' => $product_id]);
                    $remaining_images = $all_imgs->fetchAll();

                    $primary_path = null;
                    // The cover must be a photo: videos are skipped when choosing it
                    $remaining_photos = array_values(array_filter($remaining_images, function ($r) { return !rk_is_video_path($r['image_path']); }));
                    if (!empty($remaining_photos)) {
                        $has_primary = false;
                        foreach ($remaining_photos as $rimg) {
                            if ((int)$rimg['id'] === $selected_primary_image_id) {
                                $primary_path = $rimg['image_path'];
                                $has_primary = true;
                                break;
                            }
                        }
                        if (!$has_primary) {
                            $primary_path = $remaining_photos[0]['image_path'];
                            $selected_primary_image_id = (int)$remaining_photos[0]['id'];
                        }

                        // Update is_primary flags
                        $pdo->prepare("UPDATE `product_images` SET `is_primary` = 0 WHERE `product_id` = :pid")->execute([':pid' => $product_id]);
                        $pdo->prepare("UPDATE `product_images` SET `is_primary` = 1 WHERE `id` = :id")->execute([':id' => $selected_primary_image_id]);
                    }

                    $pdo->prepare("UPDATE `products` SET `primary_image` = :pimg WHERE `id` = :id")->execute([
                        ':pimg' => $primary_path,
                        ':id'   => $product_id
                    ]);

                    // Sync product tags
                    $del_pt = $pdo->prepare("DELETE FROM `product_tags` WHERE `product_id` = :pid");
                    $del_pt->execute([':pid' => $product_id]);

                    if (!empty($tag_ids)) {
                        $ins_pt = $pdo->prepare("INSERT INTO `product_tags` (`product_id`, `tag_id`) VALUES (:pid, :tid)");
                        foreach ($tag_ids as $tid) {
                            if ($tid > 0) {
                                $ins_pt->execute([':pid' => $product_id, ':tid' => $tid]);
                            }
                        }
                    }

                    $_SESSION['flash_msg']  = 'Product "' . $title . '" updated successfully!';
                    $_SESSION['flash_type'] = 'success';
                    header('Location: products');
                    exit;
                } else {
                    // Add new product
                    $uploaded_photos = array_values(array_filter($uploaded_paths, function ($p) { return !rk_is_video_path($p); }));
                    $first_img = $uploaded_photos[0] ?? null;

                    $insert_stmt = $pdo->prepare("
                        INSERT INTO `products` (
                            `category_id`, `title`, `slug`, `sku`, `price`, `sale_price`, `stock_status`, `stock_quantity`, `low_stock_threshold`,
                            `fabric`, `color`, `sizes`, `weave`, `occasion`, `badge`, `short_description`, `description`,
                            `washing`, `wash_care`, `is_featured`,
                            `primary_image`,
                            `unit`, `gst_percent`, `hsn_code`, `weight_grams`, `track_inventory`, `allow_preorder`,
                            `group_code`, `group_title`, `group_option_name`
                        ) VALUES (
                            :category_id, :title, :slug, :sku, :price, :sale_price, :stock_status, :stock_quantity, :low_stock_threshold,
                            :fabric, :color, :sizes, :weave, :occasion, :badge, :short_description, :description,
                            :washing, :wash_care, :is_featured,
                            :primary_image,
                            :unit, :gst_percent, :hsn_code, :weight_grams, :track_inventory, :allow_preorder,
                            :group_code, :group_title, :group_option_name
                        )
                    ");

                    // If marking as featured, clear it from others in same category first
                    if ($is_featured) {
                        $pdo->prepare("UPDATE `products` SET `is_featured` = 0 WHERE `category_id` = :cid")
                            ->execute([':cid' => $category_id]);
                    }

                    $insert_stmt->execute([
                        ':category_id'       => $category_id,
                        ':title'             => $title,
                        ':slug'              => $slug,
                        ':sku'               => $sku,
                        ':price'             => $price,
                        ':sale_price'        => $sale_price,
                        ':stock_status'      => $stock_status,
                        ':stock_quantity' => $stock_quantity,
                        ':low_stock_threshold' => $low_stock_threshold,
                        ':fabric'            => $fabric,
                        ':color'             => $color,
                        ':sizes'             => $sizes,
                        ':weave'             => $weave,
                        ':occasion'          => $occasion,
                        ':badge'             => $badge,
                        ':short_description' => $short_desc,
                        ':description'       => $description,
                        ':washing'           => $washing,
                        ':wash_care'         => $wash_care,
                        ':is_featured'       => $is_featured,
                        ':primary_image'     => $first_img
                    ] + $extra_params);

                    $new_product_id = (int)$pdo->lastInsertId();
                    $rk_sync_links($new_product_id);

                    // Insert all uploaded gallery images into product_images
                    if (!empty($uploaded_paths)) {
                        $insert_img_stmt = $pdo->prepare("INSERT INTO `product_images` (`product_id`, `image_path`, `is_primary`, `sort_order`) VALUES (:pid, :path, :is_prim, :sort)");
                        foreach ($uploaded_paths as $idx => $up_path) {
                            $insert_img_stmt->execute([
                                ':pid'     => $new_product_id,
                                ':path'    => $up_path,
                                ':is_prim' => ($up_path === $first_img ? 1 : 0),
                                ':sort'    => $idx + 1
                            ]);
                        }
                    }

                    // Assign tags to new product
                    if (!empty($tag_ids)) {
                        $ins_pt = $pdo->prepare("INSERT INTO `product_tags` (`product_id`, `tag_id`) VALUES (:pid, :tid)");
                        foreach ($tag_ids as $tid) {
                            if ($tid > 0) {
                                $ins_pt->execute([':pid' => $new_product_id, ':tid' => $tid]);
                            }
                        }
                    }

                    $_SESSION['flash_msg']  = 'New product "' . $title . '" created successfully!';
                    $_SESSION['flash_type'] = 'success';
                    header('Location: products');
                    exit;
                }
            }
        }
    }
}

// --------------------------------------------------------------------------
// 3. PREPARE VIEW DATA
// --------------------------------------------------------------------------
$val_category_id  = $_POST['category_id'] ?? ($product['category_id'] ?? '');
$val_title        = $_POST['title'] ?? ($product['title'] ?? '');
$val_sku          = $_POST['sku'] ?? ($product['sku'] ?? '');
$val_price        = $_POST['price'] ?? ($product['price'] ?? '');
$val_sale_price   = $_POST['sale_price'] ?? ($product['sale_price'] ?? '');
$val_stock_status = $_POST['stock_status'] ?? ($product['stock_status'] ?? 'in_stock');
$val_badge             = $_POST['badge'] ?? ($product['badge'] ?? '');
// Typical-value hints only for a brand-new product. Editing never invents
// facts: an empty fabric, colour, or size stays empty.
$rk_new = !$is_edit;
$val_fabric            = $_POST['fabric'] ?? ($product['fabric'] ?? '');
$val_color             = $_POST['color'] ?? ($product['color'] ?? '');
$val_sizes             = $_POST['sizes'] ?? ($product['sizes'] ?? ($rk_new ? 'S, M, L, XL, XXL' : ''));
$val_weave             = $_POST['weave'] ?? ($product['weave'] ?? '');
$val_occasion          = $_POST['occasion'] ?? ($product['occasion'] ?? '');
$val_short_desc        = $_POST['short_description'] ?? ($product['short_description'] ?? '');
$val_description       = $_POST['description'] ?? ($product['description'] ?? '');
$val_washing           = $_POST['washing'] ?? ($product['washing'] ?? ($rk_new ? 'Machine wash cold' : ''));
$val_wash_care         = $_POST['wash_care'] ?? ($product['wash_care'] ?? ($rk_new ? 'Machine wash cold on gentle cycle with similar colours. Do not bleach. Tumble dry low or line dry in shade. Warm iron if needed.' : ''));
$val_image_urls        = $_POST['image_urls'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected_tag_ids = $tag_ids;
}

$val_is_featured = isset($_POST['is_featured']) ? 1 : (int)($product['is_featured'] ?? 0);

$is_post = $_SERVER['REQUEST_METHOD'] === 'POST';
$val_unit          = $_POST['unit'] ?? ($product['unit'] ?? 'Piece');
$val_gst_percent   = (float)($_POST['gst_percent'] ?? ($product['gst_percent'] ?? 5));
$val_hsn_code      = $_POST['hsn_code'] ?? ($product['hsn_code'] ?? '');
$val_weight_grams  = $_POST['weight_grams'] ?? ($product['weight_grams'] ?? '');
$val_track_inv     = $is_post ? (int)isset($_POST['track_inventory']) : (int)($product['track_inventory'] ?? 0);
$val_allow_preorder = $is_post ? (int)isset($_POST['allow_preorder']) : (int)($product['allow_preorder'] ?? 0);
$val_group_code    = $_POST['group_code'] ?? ($product['group_code'] ?? '');
$val_group_title   = $_POST['group_title'] ?? ($product['group_title'] ?? '');
$val_group_option  = $_POST['group_option_name'] ?? ($product['group_option_name'] ?? '');
if ($is_post) {
    $selected_extra_cat_ids = $extra_category_ids ?? [];
    $related_products = rk_related_rows($pdo, $related_ids ?? []);
} elseif ($is_edit) {
    $rel_stmt = $pdo->prepare("SELECT `related_id` FROM `product_related` WHERE `product_id` = :pid ORDER BY `sort_order` ASC");
    $rel_stmt->execute([':pid' => $product_id]);
    $related_products = rk_related_rows($pdo, array_map('intval', $rel_stmt->fetchAll(PDO::FETCH_COLUMN)));
}

// Other sarees in the same group, with their current stock
$group_siblings = [];
if ($val_group_code !== '') {
    $gs = $pdo->prepare("SELECT `id`, `title`, `sku`, `group_option_name`, `stock_quantity`, `stock_status`, `track_inventory`
                         FROM `products` WHERE `group_code` = :gc AND `id` != :pid ORDER BY `group_option_name`, `id`");
    $gs->execute([':gc' => $val_group_code, ':pid' => $product_id]);
    $group_siblings = $gs->fetchAll(PDO::FETCH_ASSOC);
}

$admin_title       = $is_edit ? 'Edit Product: ' . htmlspecialchars($val_title) : 'Add New Product';
$admin_subtitle    = $is_edit ? 'Update product specifications, sizes, pricing, inventory, and gallery.' : 'Create a new clothing product listing.';
$admin_page        = 'product-form';
$admin_back_url    = 'products';
$admin_breadcrumbs = [
    ['label' => 'Products', 'url' => 'products'],
    ['label' => ($is_edit ? 'Edit Product' : 'Add New Product'), 'url' => null]
];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">
            <?php echo $is_edit ? 'Edit Product: ' . htmlspecialchars($val_title) : 'Add New Product'; ?>
        </h2>
        <p class="admin-page-header__subtitle">
            <?php echo $is_edit ? 'Update pricing, category grouping, clothing specifications, and images.' : 'Enter category, pricing, clothing details, and upload gallery imagery.'; ?>
        </p>
    </div>
    <div class="admin-page-header__actions">
        <a href="products" class="admin-btn admin-btn--secondary">
            Cancel
        </a>
        <button type="submit" form="productForm" class="admin-btn admin-btn--primary" id="saveProductBtn">
            <i class="bi bi-check2" aria-hidden="true"></i>
            <span class="btn-text"><?php echo $is_edit ? 'Update Product' : 'Save Product'; ?></span>
        </button>
    </div>
</div>

<!-- Validation Errors Banner -->
<?php if (!empty($form_errors)): ?>
    <div class="admin-form-alert admin-form-alert--error" role="alert">
        <div class="admin-form-alert__icon">
            <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
        </div>
        <div class="admin-form-alert__content">
            <h4 class="admin-form-alert__title">Please correct the following errors:</h4>
            <ul class="admin-form-alert__list">
                <?php foreach ($form_errors as $err): ?>
                    <li><?php echo htmlspecialchars($err); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<!-- Main Form Form Container -->
<form action="product-form<?php echo $is_edit ? '?id=' . $product_id : ''; ?>"
    method="POST"
    enctype="multipart/form-data"
    id="productForm"
    class="admin-product-form"
    novalidate>

    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">
    <?php if ($is_edit): ?>
        <input type="hidden" name="product_id" value="<?php echo (int)$product_id; ?>">
    <?php endif; ?>

    <div class="admin-product-layout">

        <!-- ==============================================================
             LEFT / MAIN COLUMN (Category, Basic Info, Craft Specs, Gallery)
             ============================================================== -->
        <div class="admin-product-layout__main">

            <!-- CARD 1: CATEGORY & CORE INFORMATION -->
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Category &amp; Basic Information</h3>
                        <p class="admin-form-card__subtitle">Assign this piece to a catalog collection and define its title.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">

                    <!-- FIELD 1: CATEGORY DROPDOWN SELECTOR (MANDATORY FIRST FIELD) -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="productCategory">
                            Catalog Category <span class="req">*</span>
                        </label>
                        <select name="category_id" id="productCategory" class="admin-form-select" required>
                            <option value="">-- Select Category --</option>
                            <?php // Main categories with their subcategories indented underneath
                            echo rk_category_options_html($pdo, (int)$val_category_id ?: null); ?>
                        </select>
                    </div>

                    <!-- FIELD 1.2: ADDITIONAL CATEGORIES -->
                    <div class="admin-form-group admin-tags-form-group">
                        <label class="admin-form-label">
                            Also Show In <small class="admin-form-optional">(Additional categories, optional)</small>
                        </label>
                        <div class="admin-tags-picker" id="extraCategoriesPicker">
                            <?php // Tree order; a subcategory reads "Main › Sub" so same-named ones stay distinct
                            foreach (rk_categories_tree($pdo) as $cat_item): ?>
                                <?php $is_checked = in_array((int)$cat_item['id'], $selected_extra_cat_ids, true);
                                $is_main = (int)$cat_item['id'] === (int)$val_category_id; ?>
                                <label class="admin-tag-choice <?php echo $is_checked ? 'is-selected' : ''; ?>" for="cat_chk_<?php echo (int)$cat_item['id']; ?>"<?php echo $is_main ? ' hidden' : ''; ?>>
                                    <input type="checkbox"
                                           name="extra_category_ids[]"
                                           id="cat_chk_<?php echo (int)$cat_item['id']; ?>"
                                           value="<?php echo (int)$cat_item['id']; ?>"
                                           class="admin-tag-choice__input js-tag-checkbox"
                                           <?php echo $is_checked ? 'checked' : ''; ?>>
                                    <span class="admin-tag-choice__pill">
                                        <i class="bi <?php echo $is_checked ? 'bi-check2' : 'bi-tag'; ?> admin-tag-choice__icon" aria-hidden="true"></i>
                                        <span class="admin-tag-choice__text"><?php echo htmlspecialchars(($cat_item['parent_name'] !== '' ? $cat_item['parent_name'] . ' › ' : '') . $cat_item['name']); ?></span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="admin-form-hint">The product also appears on these category pages. The main category above stays its home in breadcrumbs.</p>
                    </div>

                    <!-- FIELD 1.5: PRODUCT TAGS (MULTI-SELECT COMPACT SHINY PILLS) -->
                    <div class="admin-form-group admin-tags-form-group">
                        <div class="admin-tags-header">
                            <label class="admin-form-label">
                                Assigned Tags <small class="admin-form-optional">(Select multiple tags)</small>
                            </label>
                            <a href="tags" target="_blank" class="admin-tags-manage-link" title="Manage tags in Tags Manager">
                                <i class="bi bi-tag" aria-hidden="true"></i>
                                <span>Manage Tags</span>
                            </a>
                        </div>
                        <?php if (empty($all_tags)): ?>
                            <p class="admin-form-empty-hint">No tags created yet. <a href="tags" target="_blank">Create your first tag here</a>.</p>
                        <?php else: ?>
                            <div class="admin-tags-picker" id="adminTagsPicker">
                                <?php foreach ($all_tags as $tag_item): ?>
                                    <?php $is_checked = in_array((int)$tag_item['id'], $selected_tag_ids, true); ?>
                                    <label class="admin-tag-choice <?php echo $is_checked ? 'is-selected' : ''; ?>" for="tag_chk_<?php echo (int)$tag_item['id']; ?>">
                                        <input type="checkbox" 
                                               name="tag_ids[]" 
                                               id="tag_chk_<?php echo (int)$tag_item['id']; ?>" 
                                               value="<?php echo (int)$tag_item['id']; ?>" 
                                               class="admin-tag-choice__input js-tag-checkbox"
                                               <?php echo $is_checked ? 'checked' : ''; ?>>
                                        <span class="admin-tag-choice__pill">
                                            <i class="bi <?php echo $is_checked ? 'bi-check2' : 'bi-tag'; ?> admin-tag-choice__icon" aria-hidden="true"></i>
                                            <span class="admin-tag-choice__text"><?php echo htmlspecialchars($tag_item['name']); ?></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- FIELD 2: TITLE / NAME -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="productTitle">
                            Product Title <span class="req">*</span>
                        </label>
                        <input type="text"
                            id="productTitle"
                            name="title"
                            class="admin-form-input"
                            value="<?php echo htmlspecialchars($val_title); ?>"
                            placeholder="e.g. Slim Fit Cotton Formal Shirt – Sky Blue"
                            required
                            maxlength="255"
                            autocomplete="off">
                    </div>

                    <!-- FIELD 2.5: SHORT DESCRIPTION -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="productShortDescription">
                            Short Description <small class="admin-form-optional">(Shown below the title on product page)</small>
                        </label>
                        <input type="text"
                            id="productShortDescription"
                            name="short_description"
                            class="admin-form-input"
                            value="<?php echo htmlspecialchars($val_short_desc); ?>"
                            placeholder="e.g. Breathable 100% combed cotton formal shirt with tailored slim fit and spread collar."
                            maxlength="255">
                    </div>

                    <!-- FIELD 3: PRODUCT DESCRIPTION -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="productDescription">
                            Full Description
                        </label>
                        <textarea id="productDescription"
                            name="description"
                            class="admin-form-textarea"
                            rows="4"
                            placeholder="Detailed fabric feel, fit, styling tips, and construction details..."><?php echo htmlspecialchars(!empty($val_description) ? $val_description : $val_short_desc); ?></textarea>
                    </div>

                </div>
            </div>

            <!-- CARD 2: CLOTHING SPECIFICATIONS -->
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Clothing Specifications</h3>
                        <p class="admin-form-card__subtitle">Sizes, fabric, colour, fit, occasion, and wash care shown on the product page.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">

                    <!-- Row 1: Fabric & Color -->
                    <div class="admin-form-grid-2">
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="productFabric">Fabric</label>
                            <input type="text"
                                id="productFabric"
                                name="fabric"
                                list="fabricPresets"
                                class="admin-form-input"
                                value="<?php echo htmlspecialchars($val_fabric); ?>"
                                placeholder="e.g. Cotton, Linen, Denim, Wool">
                            <datalist id="fabricPresets">
                                <option value="Cotton">
                                <option value="Linen">
                                <option value="Denim">
                                <option value="Wool">
                                <option value="Polyester">
                                <option value="Leather">
                                <option value="Fleece">
                                <option value="Cotton Blend">
                            </datalist>
                        </div>

                        <div class="admin-form-group">
                            <label class="admin-form-label" for="productColor">Colour</label>
                            <input type="text"
                                id="productColor"
                                name="color"
                                list="colorPresets"
                                class="admin-form-input"
                                value="<?php echo htmlspecialchars($val_color); ?>"
                                placeholder="e.g. Black, Navy Blue, White">
                            <datalist id="colorPresets">
                                <option value="Black">
                                <option value="White">
                                <option value="Navy Blue">
                                <option value="Olive Green">
                                <option value="Grey">
                                <option value="Beige">
                                <option value="Maroon">
                                <option value="Sky Blue">
                                <option value="Charcoal">
                            </datalist>
                        </div>
                    </div>

                    <!-- Row 2: Available Sizes (with quick presets) -->
                    <div class="admin-form-group">
                        <div class="admin-form-label-row">
                            <label class="admin-form-label" for="productSizes">Available Sizes</label>
                            <div class="admin-size-presets" style="display:flex;gap:8px;flex-wrap:wrap;">
                                <button type="button" class="admin-link-btn js-size-preset" data-sizes="S, M, L, XL, XXL">Tops / Jackets (S–XXL)</button>
                                <button type="button" class="admin-link-btn js-size-preset" data-sizes="28, 30, 32, 34, 36, 38">Pants (28–38)</button>
                                <button type="button" class="admin-link-btn js-size-preset" data-sizes="Free Size">Free Size</button>
                            </div>
                        </div>
                        <input type="text"
                            id="productSizes"
                            name="sizes"
                            class="admin-form-input"
                            value="<?php echo htmlspecialchars($val_sizes); ?>"
                            placeholder="e.g. S, M, L, XL, XXL or 28, 30, 32, 34, 36, 38">
                        <p class="admin-form-hint">Comma-separated sizes shown as selectable pills on the product page.</p>
                    </div>

                    <!-- Row 3: Fit / Weave & Occasion -->
                    <div class="admin-form-grid-2">
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="productWeave">Fit / Weave</label>
                            <input type="text"
                                id="productWeave"
                                name="weave"
                                list="fitPresets"
                                class="admin-form-input"
                                value="<?php echo htmlspecialchars($val_weave); ?>"
                                placeholder="e.g. Slim Fit, Regular Fit, Relaxed Fit">
                            <datalist id="fitPresets">
                                <option value="Slim Fit">
                                <option value="Regular Fit">
                                <option value="Relaxed Fit">
                                <option value="Oversized Fit">
                                <option value="Tailored Fit">
                                <option value="Oxford Weave">
                                <option value="Twill Weave">
                            </datalist>
                        </div>

                        <div class="admin-form-group">
                            <label class="admin-form-label" for="productOccasion">Occasion</label>
                            <input type="text"
                                id="productOccasion"
                                name="occasion"
                                list="occasionPresets"
                                class="admin-form-input"
                                value="<?php echo htmlspecialchars($val_occasion); ?>"
                                placeholder="e.g. Office & Formal, Casual & Everyday">
                            <datalist id="occasionPresets">
                                <option value="Office & Formal">
                                <option value="Casual & Everyday">
                                <option value="Smart Casual">
                                <option value="Weekend & Travel">
                                <option value="Winter & Layering">
                                <option value="Party & Evening">
                            </datalist>
                        </div>
                    </div>

                    <!-- Row 4: Short Wash Care -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="productWashing">Wash Care Summary</label>
                        <input type="text"
                            id="productWashing"
                            name="washing"
                            list="washingPresets"
                            class="admin-form-input"
                            value="<?php echo htmlspecialchars($val_washing); ?>"
                            placeholder="e.g. Machine wash cold">
                        <datalist id="washingPresets">
                            <option value="Machine wash cold">
                            <option value="Gentle hand wash">
                            <option value="Dry clean only">
                            <option value="Wipe with damp cloth">
                        </datalist>
                    </div>

                    <!-- Other Descriptions Title -->
                    <div class="admin-other-desc-heading">
                        <span>Care Instructions</span>
                    </div>

                    <!-- Textarea: Detailed Wash & Care -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="productWashCare">Detailed Wash &amp; Care</label>
                        <textarea id="productWashCare"
                            name="wash_care"
                            class="admin-form-textarea"
                            rows="3"
                            placeholder="Machine wash cold on gentle cycle with similar colours. Do not bleach. Tumble dry low or line dry in shade."><?php echo htmlspecialchars($val_wash_care); ?></textarea>
                    </div>

                </div>
            </div>

            <!-- CARD 3: MULTIPLE IMAGES & GALLERY -->
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Imagery &amp; Multi-Image Gallery</h3>
                        <p class="admin-form-card__subtitle">Upload product photos/videos or add direct image URLs, and choose the primary cover photo.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">

                    <!-- Existing Gallery (When in Edit Mode) -->
                    <?php if ($is_edit && !empty($existing_images)): ?>
                        <div class="admin-existing-gallery-section">
                            <label class="admin-form-label">Current Gallery Photos &amp; Videos</label>

                            <div class="admin-gallery-tiles-grid" id="existingGalleryGrid">
                                <?php foreach ($existing_images as $eimg): ?>
                                    <?php
                                    $img_src = htmlspecialchars(rk_admin_image_url($eimg['image_path']));
                                    $is_prim = (bool)$eimg['is_primary'];
                                    ?>
                                    <div class="admin-gallery-tile<?php echo $is_prim ? ' is-primary-tile' : ''; ?>" id="galleryTile_<?php echo (int)$eimg['id']; ?>">
                                        <div class="admin-gallery-tile__img-wrap">
                                            <?php if (rk_is_video_path($eimg['image_path'])): ?>
                                                <video src="<?php echo $img_src; ?>#t=0.5" class="admin-gallery-tile__img" muted playsinline preload="metadata"></video>
                                                <span class="admin-gallery-tile__primary-badge" style="background:#1e293b;"><i class="bi bi-play-fill"></i> Video</span>
                                            <?php else: ?>
                                                <img src="<?php echo $img_src; ?>" alt="Product view" class="admin-gallery-tile__img" loading="lazy">
                                            <?php endif; ?>
                                            <?php if ($is_prim): ?>
                                                <span class="admin-gallery-tile__primary-badge">Cover Photo</span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="admin-gallery-tile__controls">
                                            <?php if (!rk_is_video_path($eimg['image_path'])): ?>
                                            <label class="admin-gallery-tile__radio-label" title="Set as primary cover image">
                                                <input type="radio"
                                                    name="primary_image_id"
                                                    value="<?php echo (int)$eimg['id']; ?>"
                                                    <?php echo $is_prim ? 'checked' : ''; ?>>
                                                <span>Primary</span>
                                            </label>
                                            <?php endif; ?>

                                            <label class="admin-gallery-tile__del-label" title="Mark this image for deletion">
                                                <input type="checkbox"
                                                    name="delete_images[]"
                                                    value="<?php echo (int)$eimg['id']; ?>"
                                                    class="js-delete-img-checkbox">
                                                <span>Delete</span>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Upload New Images Dropzone -->
                    <div class="admin-form-group">
                        <label class="admin-form-label">
                            <?php echo $is_edit ? 'Upload Additional Photos or Videos' : 'Upload Product Photos &amp; Videos'; ?>
                        </label>

                        <div class="admin-multi-dropzone" id="productMultiDropzone">
                            <input type="file"
                                name="images[]"
                                id="productImagesInput"
                                multiple
                                accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime"
                                aria-label="Upload multiple product photos">

                            <div class="admin-multi-dropzone__content">
                                <i class="bi bi-images admin-multi-dropzone__icon" aria-hidden="true"></i>
                                <span class="admin-multi-dropzone__title">Click or drag photos and videos to upload</span>
                                <span class="admin-multi-dropzone__desc">Photos: JPG, PNG, WEBP up to 8MB each. Videos: MP4, WEBM, MOV up to 30MB. The first photo becomes the cover.</span>
                            </div>
                        </div>

                        <!-- Live Multi-File Preview Container -->
                        <div id="productFilesPreviewList" class="admin-gallery-preview-grid"></div>
                    </div>

                    <!-- Or Add Image URLs -->
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="productImageUrls">
                            Or Add Image URLs <small class="admin-form-optional">(One URL per line — e.g. https://... or assets/images/products/...)</small>
                        </label>
                        <textarea id="productImageUrls"
                            name="image_urls"
                            class="admin-form-textarea"
                            rows="3"
                            placeholder="https://images.unsplash.com/photo-...&#10;assets/images/products/example.png"><?php echo htmlspecialchars((string)$val_image_urls); ?></textarea>
                        <p class="admin-form-hint">In Add mode, provide at least one uploaded photo or one image URL.</p>
                    </div>

                </div>
            </div>

            <!-- CARD 4: PRODUCT GROUP (COLOUR VARIANTS) -->
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Product Group</h3>
                        <p class="admin-form-card__subtitle">Give the same design in different colours one group code; the product page shows them as options.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">
                    <div class="admin-form-grid-2">
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="groupCode">Product Group Code</label>
                            <input type="text" id="groupCode" name="group_code" class="admin-form-input" maxlength="60"
                                value="<?php echo htmlspecialchars((string)$val_group_code); ?>" placeholder="e.g. SLIM-OXFORD-SHIRT" autocomplete="off">
                        </div>
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="groupTitle">Product Group Title</label>
                            <input type="text" id="groupTitle" name="group_title" class="admin-form-input" maxlength="100"
                                value="<?php echo htmlspecialchars((string)$val_group_title); ?>" placeholder="e.g. Colour">
                        </div>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label" for="groupOption">Product Group Option Name</label>
                        <input type="text" id="groupOption" name="group_option_name" class="admin-form-input" maxlength="100"
                            value="<?php echo htmlspecialchars((string)$val_group_option); ?>" placeholder="e.g. Navy Blue">
                        <p class="admin-form-hint">What this product is called among its group, usually its colour.</p>
                    </div>

                    <?php if ($val_group_code !== ''): ?>
                        <label class="admin-form-label">Other products in this group</label>
                        <?php if (empty($group_siblings)): ?>
                            <p class="admin-form-empty-hint">No other product uses this group code yet.</p>
                        <?php else: ?>
                            <ul class="rk-group-list">
                                <?php foreach ($group_siblings as $sib):
                                    $sib_qty = $sib['stock_quantity'] !== null ? (int)$sib['stock_quantity'] . ' in stock' : 'Stock not recorded';
                                    if ($sib['stock_status'] === 'out_of_stock') $sib_qty = 'Out of stock'; ?>
                                    <li>
                                        <a href="product-form?id=<?php echo (int)$sib['id']; ?>"><?php echo htmlspecialchars($sib['group_option_name'] ?: $sib['title']); ?></a>
                                        <span class="rk-group-list__sku"><?php echo htmlspecialchars($sib['sku']); ?></span>
                                        <span class="rk-group-list__stock<?php echo $sib['stock_status'] === 'out_of_stock' ? ' is-out' : ''; ?>"><?php echo htmlspecialchars($sib_qty); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- CARD 5: RELATED PRODUCTS -->
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Related Products</h3>
                        <p class="admin-form-card__subtitle">Shown first under "You may also like". Leave empty to pick automatically from the same category.</p>
                    </div>
                    <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm" id="relatedAutoBtn" title="Fill with products from the same category">
                        <i class="bi bi-shuffle" aria-hidden="true"></i> <span>Auto</span>
                    </button>
                </div>

                <div class="admin-form-card__body">
                    <div class="admin-form-group rk-related-search">
                        <input type="search" id="relatedSearch" class="admin-form-input" placeholder="Search by name or SKU to add..." autocomplete="off" aria-label="Search products to relate">
                        <ul class="rk-related-results" id="relatedResults" hidden></ul>
                    </div>
                    <ul class="rk-related-list" id="relatedList" data-product-id="<?php echo (int)$product_id; ?>">
                        <?php foreach ($related_products as $rp): ?>
                            <li class="rk-related-item" data-id="<?php echo (int)$rp['id']; ?>">
                                <input type="hidden" name="related_ids[]" value="<?php echo (int)$rp['id']; ?>">
                                <img src="<?php echo htmlspecialchars(rk_admin_image_url((string)$rp['primary_image'])); ?>" alt="" loading="lazy">
                                <span class="rk-related-item__text"><strong><?php echo htmlspecialchars($rp['title']); ?></strong><small><?php echo htmlspecialchars($rp['sku']); ?></small></span>
                                <button type="button" class="rk-related-item__remove" aria-label="Remove">&times;</button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="admin-form-empty-hint" id="relatedEmpty"<?php echo $related_products ? ' hidden' : ''; ?>>No related products picked.</p>
                </div>
            </div>

        </div>

        <!-- ==============================================================
             RIGHT / SIDE COLUMN (Pricing, Stock Status, SKU, Badges)
             ============================================================== -->
        <div class="admin-product-layout__side">

            <!-- CARD: PRICING & DISCOUNT -->
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">MRP &amp; Selling Price</h3>
                        <p class="admin-form-card__subtitle">Customers pay the selling price; the MRP shows crossed out beside it.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">

                    <div class="admin-form-group">
                        <label class="admin-form-label" for="productPrice">
                            MRP (₹) <span class="req">*</span>
                        </label>
                        <div class="admin-input-group">
                            <span class="admin-input-group__prefix">₹</span>
                            <input type="number"
                                step="0.01"
                                min="0"
                                id="productPrice"
                                name="price"
                                class="admin-form-input"
                                value="<?php echo htmlspecialchars((string)$val_price); ?>"
                                placeholder="2179"
                                required>
                        </div>
                        <small class="admin-price-hint">Printed price, shown crossed out on the website.</small>
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-form-label" for="productSalePrice">
                            Selling Price (₹) <span class="req">*</span>
                        </label>
                        <div class="admin-input-group">
                            <span class="admin-input-group__prefix">₹</span>
                            <input type="number"
                                step="0.01"
                                min="0"
                                id="productSalePrice"
                                name="sale_price"
                                class="admin-form-input"
                                value="<?php echo htmlspecialchars((string)($val_sale_price !== '' && $val_sale_price !== null ? $val_sale_price : $val_price)); ?>"
                                placeholder="1670"
                                required>
                        </div>
                        <small class="admin-price-hint">What the customer pays. Same as MRP means no discount.</small>
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-form-label" for="productDiscountPct">Discount (%)</label>
                        <div class="admin-input-group">
                            <input type="number" step="0.01" min="0" max="99" id="productDiscountPct" class="admin-form-input" placeholder="0">
                            <span class="admin-input-group__prefix">%</span>
                        </div>
                        <small class="admin-price-hint">Type a discount to fill the selling price from the MRP, or edit the prices and it updates itself.</small>
                    </div>

                    <!-- Live preview: how the price reads on the website -->
                    <div class="admin-price-preview" aria-live="polite">
                        <span class="admin-price-preview__label">On the website</span>
                        <div class="admin-price-preview__row">
                            <strong id="productPricePreviewSell">₹0</strong>
                            <s id="productPricePreviewMrp"></s>
                            <span class="admin-discount-preview-badge" id="productDiscountPreview">No Discount</span>
                        </div>
                        <span class="admin-price-preview__save" id="productPricePreviewSave"></span>
                    </div>

                </div>
            </div>

            <!-- CARD: GST, UNIT & WEIGHT -->
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">GST, Unit &amp; Weight</h3>
                        <p class="admin-form-card__subtitle">Charged at checkout and printed on the GST invoice.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">
                    <div class="admin-form-grid-2">
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="gstPercent">GST Percentage <span class="req">*</span></label>
                            <select name="gst_percent" id="gstPercent" class="admin-form-select">
                                <?php foreach (RK_GST_RATES as $rate): ?>
                                    <option value="<?php echo $rate; ?>" <?php echo (float)$rate === $val_gst_percent ? 'selected' : ''; ?>><?php echo $rate; ?>%</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="hsnCode">HSN Code</label>
                            <input type="text" id="hsnCode" name="hsn_code" class="admin-form-input" maxlength="8" inputmode="numeric"
                                value="<?php echo htmlspecialchars((string)$val_hsn_code); ?>" placeholder="e.g. 6205">
                        </div>
                    </div>
                    <div class="admin-form-grid-2">
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="productUnit">Unit <span class="req">*</span></label>
                            <select name="unit" id="productUnit" class="admin-form-select">
                                <?php foreach (RK_PRODUCT_UNITS as $u): ?>
                                    <option value="<?php echo $u; ?>" <?php echo $val_unit === $u ? 'selected' : ''; ?>><?php echo $u; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="weightGrams">Weight (grams)</label>
                            <input type="number" id="weightGrams" name="weight_grams" class="admin-form-input" min="1" max="100000" step="1"
                                value="<?php echo htmlspecialchars((string)$val_weight_grams); ?>" placeholder="e.g. 350">
                        </div>
                    </div>
                </div>
            </div>

            <!-- CARD: INVENTORY & STOCK AVAILABILITY -->
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Inventory Stock Status</h3>
                        <p class="admin-form-card__subtitle">Control availability on customer storefront.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">

                    <div class="admin-form-group">
                        <label class="rk-check" for="trackInventory">
                            <input type="checkbox" id="trackInventory" name="track_inventory" value="1" <?php echo $val_track_inv ? 'checked' : ''; ?>>
                            <span><strong>Inventory Enable</strong> <small>Each order takes its pieces out of Current Stock; a cancelled order puts them back.</small></span>
                        </label>
                        <label class="rk-check" for="allowPreorder">
                            <input type="checkbox" id="allowPreorder" name="allow_preorder" value="1" <?php echo $val_allow_preorder ? 'checked' : ''; ?>>
                            <span><strong>Pre Order Enable</strong> <small>Customers can still order when it is out of stock; the order is marked as a pre-order.</small></span>
                        </label>
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-form-label">
                            Stock Availability <span class="req">*</span>
                        </label>

                        <!-- Segmented Outlined Stock Selector -->
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="stockQuantity">Current Stock</label>
                            <input class="admin-form-input" type="number" min="0" max="1000000" step="1" id="stockQuantity" name="stock_quantity" value="<?php echo htmlspecialchars((string)($_POST['stock_quantity'] ?? $product['stock_quantity'] ?? '')); ?>" placeholder="Not recorded">
                            <p class="admin-form-hint">Pieces on hand. With Inventory Enable on, checkout deducts from this automatically. A recorded zero marks the product sold out; a positive count marks it in stock.</p>
                        </div>
                        <div class="admin-form-group">
                            <label class="admin-form-label" for="lowStockThreshold">Low stock alert threshold</label>
                            <input class="admin-form-input" type="number" min="0" max="1000000" step="1" id="lowStockThreshold" name="low_stock_threshold" value="<?php echo htmlspecialchars((string)($_POST['low_stock_threshold'] ?? $product['low_stock_threshold'] ?? 5)); ?>" required>
                        </div>
                        <div class="admin-stock-selector" role="radiogroup" aria-label="Stock status selection">
                            <label class="admin-stock-option">
                                <input type="radio"
                                    name="stock_status"
                                    value="in_stock"
                                    <?php echo $val_stock_status === 'in_stock' ? 'checked' : ''; ?>>
                                <span class="admin-stock-option__pill admin-stock-option__pill--in">
                                    <i class="bi bi-check2" aria-hidden="true"></i>
                                    <span>In Stock</span>
                                </span>
                            </label>

                            <label class="admin-stock-option">
                                <input type="radio"
                                    name="stock_status"
                                    value="out_of_stock"
                                    <?php echo $val_stock_status === 'out_of_stock' ? 'checked' : ''; ?>>
                                <span class="admin-stock-option__pill admin-stock-option__pill--out">
                                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                                    <span>Out of Stock</span>
                                </span>
                            </label>
                        </div>
                    </div>

                </div>
            </div>

            <!-- CARD: IDENTIFIERS & PROMOTIONS -->
            <div class="admin-form-card">
                <div class="admin-form-card__header">
                    <div class="admin-form-card__title-group">
                        <h3 class="admin-form-card__title">Identifiers &amp; Promo Badges</h3>
                        <p class="admin-form-card__subtitle">SKU and visual storefront tags.</p>
                    </div>
                </div>

                <div class="admin-form-card__body">

                    <div class="admin-form-group">
                        <div class="admin-form-label-row">
                            <label class="admin-form-label" for="productSku">Product SKU</label>
                            <button type="button" class="admin-link-btn" id="generateSkuBtn" title="Auto-generate an SKU code">
                                Generate
                            </button>
                        </div>
                        <input type="text"
                            id="productSku"
                            name="sku"
                            class="admin-form-input"
                            value="<?php echo htmlspecialchars($val_sku); ?>"
                            placeholder="e.g. CS-SHIR-001"
                            autocomplete="off">
                    </div>

                    <div class="admin-form-group">
                        <label class="admin-form-label" for="productBadge">Storefront Promo Badge</label>
                        <?php
                        $badge_options = ['BESTSELLER', 'NEW', 'TRENDING', 'SALE', 'TOP RATED', 'COMBO DEAL', 'LIMITED'];
                        if ($val_badge !== '' && !in_array($val_badge, $badge_options, true)) {
                            $badge_options[] = $val_badge;
                        }
                        ?>
                        <select name="badge" id="productBadge" class="admin-form-select">
                            <option value="" <?php echo $val_badge === '' ? 'selected' : ''; ?>>-- None / Standard --</option>
                            <?php foreach ($badge_options as $b_opt): ?>
                                <option value="<?php echo htmlspecialchars($b_opt); ?>" <?php echo $val_badge === $b_opt ? 'selected' : ''; ?>><?php echo htmlspecialchars($b_opt); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- FEATURED IN MENU TOGGLE -->
                    <div class="admin-form-group">
                        <div class="admin-featured-wrap">
                            <label class="admin-featured-toggle" for="productFeatured">
                                <input type="checkbox"
                                       id="productFeatured"
                                       name="is_featured"
                                       value="1"
                                       class="admin-featured-toggle__input"
                                       <?php echo $val_is_featured ? 'checked' : ''; ?>>
                                <span class="admin-featured-toggle__track" aria-hidden="true">
                                    <span class="admin-featured-toggle__thumb"></span>
                                </span>
                                <span class="admin-featured-toggle__label">Featured</span>
                            </label>
                            <span class="admin-featured-info" tabindex="0" aria-label="What does Featured mean?">
                                <i class="bi bi-info-circle"></i>
                                <span class="admin-featured-info__tooltip" role="tooltip">
                                    Marks this product as the <strong>hero image</strong> in the navigation mega-menu panel for its category.<br><br>
                                    Only <strong>one product per category</strong> can be featured at a time.
                                </span>
                            </span>
                        </div>
                    </div>

                </div>
            </div>




        </div>

    </div>
</form>

<?php
require_once __DIR__ . '/includes/footer.php';
