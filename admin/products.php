<?php
/**
 * ADMIN — PRODUCTS CATALOG MANAGEMENT
 * 
 * Lists all products with categories, pricing, discounts, stock availability,
 * multi-image galleries, and action buttons (Edit & Delete).
 * Supports AJAX & PRG deletion, live search, and category/stock filtering.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();
require_once __DIR__ . '/includes/category-helpers.php';

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

// --------------------------------------------------------------------------
// 1. PROCESS DELETE ACTIONS (AJAX & PRG FALLBACK)
// --------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_ajax    = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
    $csrf_token = $_POST['csrf_token'] ?? '';
    $action     = $_POST['action'] ?? '';

    $response = ['success' => false, 'message' => ''];

    if (!verify_csrf_token($csrf_token)) {
        $response['message'] = 'Security validation failed or session expired. Please refresh.';
    } elseif ($action === 'delete') {
        $product_id = (int)($_POST['product_id'] ?? 0);

        if ($product_id <= 0) {
            $response['message'] = 'Invalid product ID.';
        } else {
            // Find product and images
            $find_stmt = $pdo->prepare("SELECT `id`, `title` FROM `products` WHERE `id` = :id LIMIT 1");
            $find_stmt->execute([':id' => $product_id]);
            $prod_to_delete = $find_stmt->fetch();

            if (!$prod_to_delete) {
                $response['message'] = 'Product not found or already deleted.';
            } else {
                // Collect and remove physical image files
                $imgs_stmt = $pdo->prepare("SELECT `image_path` FROM `product_images` WHERE `product_id` = :id");
                $imgs_stmt->execute([':id' => $product_id]);
                $all_imgs = $imgs_stmt->fetchAll(PDO::FETCH_COLUMN);

                foreach ($all_imgs as $img_rel) {
                    if (!empty($img_rel)) {
                        $physical_file = dirname(__DIR__) . '/' . ltrim($img_rel, '/');
                        if (file_exists($physical_file) && is_file($physical_file)) {
                            @unlink($physical_file);
                        }
                    }
                }

                // Delete product (cascades to product_images)
                $del_stmt = $pdo->prepare("DELETE FROM `products` WHERE `id` = :id");
                $deleted = $del_stmt->execute([':id' => $product_id]);

                if ($deleted) {
                    $response['success'] = true;
                    $response['message'] = 'Product "' . $prod_to_delete['title'] . '" was deleted successfully.';
                } else {
                    $response['message'] = 'Database error while deleting product.';
                }
            }
        }
    } else {
        $response['message'] = 'Unknown request action.';
    }

    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response);
        exit;
    }

    // Fallback Post-Redirect-Get pattern (Prevents form resubmission on refresh)
    $_SESSION['flash_msg']  = $response['message'];
    $_SESSION['flash_type'] = $response['success'] ? 'success' : 'error';
    header('Location: products');
    exit;
}

// --------------------------------------------------------------------------
// 2. FETCH CATEGORIES FOR TOOLBAR FILTER
// --------------------------------------------------------------------------
$all_categories = $pdo->query("SELECT `id`, `name` FROM `categories` ORDER BY `name` ASC")->fetchAll();

// --------------------------------------------------------------------------
// 3. FETCH ALL PRODUCTS WITH CATEGORY NAMES & IMAGE COUNTS
// --------------------------------------------------------------------------
$query = "
    SELECT 
        p.*, 
        c.name AS category_name,
        pc.name AS parent_category_name,
        (SELECT COUNT(*) FROM `product_images` pi WHERE pi.product_id = p.id) AS image_count,
        COALESCE(p.primary_image, (SELECT pi2.image_path FROM `product_images` pi2 WHERE pi2.product_id = p.id ORDER BY pi2.is_primary DESC, pi2.id ASC LIMIT 1)) AS display_image
    FROM `products` p
    LEFT JOIN `categories` c ON p.category_id = c.id
    LEFT JOIN `categories` pc ON pc.id = c.parent_id
    ORDER BY p.id DESC
";
$products = $pdo->query($query)->fetchAll();

$admin_title    = 'Products';
$admin_subtitle = 'Manage catalog products, pricing, discounts, stock availability, and imagery.';
$admin_page     = 'products';

require_once __DIR__ . '/includes/header.php';
?>

<!-- Page Header Bar -->
<div class="admin-page-header">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title">Product Catalog</h2>
        <p class="admin-page-header__subtitle">Manage collections, pricing, inventory stock, and image galleries.</p>
    </div>
    <div class="admin-page-header__actions">
        <a href="product-form" class="admin-btn admin-btn--primary" id="openAddProductBtn">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Add Product</span>
        </a>
    </div>
</div>

<!-- Main Table Card -->
<div class="admin-table-card">

    <!-- Table Toolbar -->
    <div class="admin-table-toolbar">
        <div class="admin-table-toolbar__left">
            <span class="admin-count-badge" id="productCountBadge"><?php echo count($products); ?> Products</span>

            <!-- Filter by Category -->
            <div class="admin-toolbar-filter">
                <select id="productCategoryFilter" class="admin-toolbar-select" aria-label="Filter by category">
                    <option value="">All Categories</option>
                    <?php echo rk_category_options_html($pdo, null, 'name'); ?>
                </select>
            </div>

            <!-- Filter by Stock Status -->
            <div class="admin-toolbar-filter">
                <select id="productStockFilter" class="admin-toolbar-select" aria-label="Filter by stock status">
                    <option value="">All Stock</option>
                    <option value="in_stock">In Stock</option>
                    <option value="out_of_stock">Out of Stock</option>
                </select>
            </div>
        </div>

        <div class="admin-table-toolbar__right">
            <div class="admin-search-box">
                <i class="bi bi-search admin-search-box__icon" aria-hidden="true"></i>
                <input type="search" 
                       id="productSearchInput" 
                       class="admin-search-box__input" 
                       placeholder="Search product by name, SKU, fabric..." 
                       aria-label="Search products">
            </div>
        </div>
    </div>

    <!-- Table Content Container -->
    <div id="productTableContainer">
        <?php if (empty($products)): ?>
            <div class="admin-table-empty">
                <div class="admin-table-empty__icon">
                    <i class="bi bi-box-seam" aria-hidden="true"></i>
                </div>
                <h4 class="admin-table-empty__title">No Products Found</h4>
                <p class="admin-table-empty__desc">Start building your catalog by adding your first product listing with images, pricing, and specifications.</p>
                <a href="product-form" class="admin-btn admin-btn--primary">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Add First Product</span>
                </a>
            </div>
        <?php else: ?>
            <div class="admin-table-responsive">
                <table class="admin-table" id="productsTable">
                    <thead>
                        <tr>
                            <th class="admin-col-id">#ID</th>
                            <th class="admin-col-thumb">Image</th>
                            <th class="admin-col-details">Product Details</th>
                            <th class="admin-col-category">Category</th>
                            <th class="admin-col-price">Selling Price / MRP</th>
                            <th class="admin-col-stock">Stock Status</th>
                            <th class="admin-col-actions">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="productTableBody">
                        <?php foreach ($products as $prod): ?>
                            <?php
                                $img_src = htmlspecialchars(rk_admin_image_url($prod['display_image'] ?? $prod['primary_image']));
                                $img_count = (int)($prod['image_count'] ?? 1);
                                $regular_price = (float)$prod['price'];
                                $sale_price    = !empty($prod['sale_price']) ? (float)$prod['sale_price'] : null;

                                $discount_pct = 0;
                                if ($sale_price !== null && $regular_price > 0 && $sale_price < $regular_price) {
                                    $discount_pct = (int)round((($regular_price - $sale_price) / $regular_price) * 100);
                                }
                                $is_in_stock = ($prod['stock_status'] === 'in_stock');
                            ?>
                            <tr id="prodRow_<?php echo (int)$prod['id']; ?>" 
                                data-category="<?php echo htmlspecialchars(strtolower(trim(($prod['parent_category_name'] ?? '') . '|' . ($prod['category_name'] ?? ''), '|'))); ?>"
                                data-stock="<?php echo $is_in_stock ? 'in_stock' : 'out_of_stock'; ?>">
                                
                                <!-- Column 1: ID -->
                                <td class="admin-col-id">
                                    <span class="admin-cat-id-badge">#<?php echo (int)$prod['id']; ?></span>
                                </td>

                                <!-- Column 2: Thumbnail with Gallery Count -->
                                <td class="admin-col-thumb">
                                    <div class="admin-product-thumb-wrap">
                                        <img src="<?php echo $img_src; ?>" 
                                             alt="<?php echo htmlspecialchars($prod['title']); ?>" 
                                             class="admin-cat-thumb"
                                             loading="lazy">
                                        <?php if ($img_count > 1): ?>
                                            <span class="admin-gallery-count-pill" title="<?php echo $img_count; ?> images in gallery">
                                                <i class="bi bi-images" aria-hidden="true"></i> <?php echo $img_count; ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- Column 3: Title, SKU, Attributes & Badge -->
                                <td class="admin-col-details">
                                    <div class="admin-product-info">
                                        <div class="admin-product-title-row">
                                            <a href="product-form?id=<?php echo (int)$prod['id']; ?>" class="admin-product-title" title="Edit Product">
                                                <?php echo htmlspecialchars($prod['title']); ?>
                                            </a>
                                            <?php if (!empty($prod['badge'])): ?>
                                                <span class="admin-product-badge"><?php echo htmlspecialchars($prod['badge']); ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($prod['is_featured'])): ?>
                                                <span class="admin-featured-badge" title="Featured in navigation menu">
                                                    <i class="bi bi-star-fill" aria-hidden="true"></i> Featured
                                                </span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="admin-product-meta-row">
                                            <span class="admin-product-sku">SKU: <?php echo htmlspecialchars($prod['sku']); ?></span>
                                            <?php if (!empty($prod['fabric'])): ?>
                                                <span class="admin-product-sep">•</span>
                                                <span class="admin-product-spec"><?php echo htmlspecialchars($prod['fabric']); ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($prod['color'])): ?>
                                                <span class="admin-product-sep">•</span>
                                                <span class="admin-product-spec"><?php echo htmlspecialchars($prod['color']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>

                                <!-- Column 4: Category -->
                                <td class="admin-col-category">
                                    <span class="admin-product-category-pill">
                                        <?php echo htmlspecialchars((!empty($prod['parent_category_name']) ? $prod['parent_category_name'] . ' › ' : '') . ($prod['category_name'] ?? 'Uncategorized')); ?>
                                    </span>
                                </td>

                                <!-- Column 5: Pricing & Discount -->
                                <td class="admin-col-price">
                                    <div class="admin-price-stack">
                                        <?php if ($sale_price !== null && $discount_pct > 0): ?>
                                            <div class="admin-price-row">
                                                <span class="admin-price-sale">₹<?php echo number_format($sale_price, 0); ?></span>
                                                <span class="admin-price-regular admin-price-regular--striked" title="MRP">MRP ₹<?php echo number_format($regular_price, 0); ?></span>
                                            </div>
                                            <span class="admin-discount-pill"><?php echo $discount_pct; ?>% OFF</span>
                                        <?php else: ?>
                                            <span class="admin-price-sale">₹<?php echo number_format($regular_price, 0); ?></span>
                                            <span class="admin-discount-pill admin-discount-pill--none">Same as MRP</span>
                                        <?php endif; ?>
                                    </div>
                                </td>

                                <!-- Column 6: Stock Status (Clean Outlined Badges) -->
                                <td class="admin-col-stock">
                                    <?php if ($is_in_stock): ?>
                                        <span class="admin-stock-badge admin-stock-badge--in">
                                            <i class="bi bi-check2" aria-hidden="true"></i> In Stock
                                        </span>
                                    <?php else: ?>
                                        <span class="admin-stock-badge admin-stock-badge--out">
                                            <i class="bi bi-x-lg" aria-hidden="true"></i> Out of Stock
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Column 7: Actions -->
                                <td class="admin-col-actions admin-text-right">
                                    <div class="admin-table-actions admin-actions-end">
                                        <a href="product-form?id=<?php echo (int)$prod['id']; ?>" 
                                           class="admin-btn admin-btn--secondary admin-btn--sm"
                                           title="Edit Product">
                                            <i class="bi bi-pencil-square" aria-hidden="true"></i> <span>Edit</span>
                                        </a>
                                        <button type="button" 
                                                class="admin-btn admin-btn--danger admin-btn--sm js-delete-product"
                                                data-id="<?php echo (int)$prod['id']; ?>"
                                                data-title="<?php echo htmlspecialchars($prod['title'], ENT_QUOTES); ?>"
                                                title="Delete Product">
                                            <i class="bi bi-trash3" aria-hidden="true"></i> <span>Delete</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- Hidden CSRF token for AJAX delete requests -->
<input type="hidden" id="globalProductCsrfToken" value="<?php echo htmlspecialchars(get_csrf_token()); ?>">

<!-- Non-AJAX Flash Message Data Element (Picked up automatically by admin.js) -->
<?php if (!empty($_SESSION['flash_msg'])): ?>
    <div id="adminFlashMessage" 
         data-message="<?php echo htmlspecialchars($_SESSION['flash_msg']); ?>" 
         data-type="<?php echo htmlspecialchars($_SESSION['flash_type'] ?? 'success'); ?>" 
         hidden></div>
    <?php unset($_SESSION['flash_msg'], $_SESSION['flash_type']); ?>
<?php endif; ?>

<?php
require_once __DIR__ . '/includes/footer.php';
