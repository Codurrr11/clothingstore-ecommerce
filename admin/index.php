<?php
/**
 * RK ADMIN — EXECUTIVE DASHBOARD & REAL-TIME BUSINESS ANALYTICS
 *
 * Connected dynamically to live database tables:
 * - Orders, Order Items, Revenue & Fulfillment Funnel
 * - Artisanal Products & Category Weave Inventory Distribution
 * - Customer Inquiries, Testimonials & Storefront Module Health
 * - Admin Executive Profile & Interactive Chart Visualizations
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$admin_page     = 'dashboard';
$admin_title    = 'Executive Dashboard';
$admin_subtitle = 'Live Storefront Operations • Real-time Business Analytics';

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}

// Fetch Logged-in Administrator
$current_admin = get_current_admin();
$admin_name    = $current_admin['name'] ?? 'Radhika Sharma';
$admin_role    = $current_admin['role'] ?? 'Store Manager';
$admin_avatar  = (!empty($current_admin['avatar']) && file_exists(dirname(__DIR__) . '/' . $current_admin['avatar'])) ? rk_admin_image_url($current_admin['avatar']) : '';
$admin_parts   = explode(' ', $admin_name);
$admin_init    = strtoupper(substr($admin_parts[0], 0, 1) . (isset($admin_parts[1]) ? substr($admin_parts[1], 0, 1) : ''));

// --------------------------------------------------------------------------
// 1. LIVE BUSINESS METRICS & KPI CALCULATIONS
// --------------------------------------------------------------------------
// Gross non-cancelled revenue
$total_revenue = (float) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM `orders` WHERE `status` != 'cancelled'")->fetchColumn();
$paid_revenue  = (float) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM `orders` WHERE `payment_status` = 'paid'")->fetchColumn();
$total_orders  = (int) $pdo->query("SELECT COUNT(*) FROM `orders`")->fetchColumn();
$placed_orders = (int) $pdo->query("SELECT COUNT(*) FROM `orders` WHERE `status` = 'placed'")->fetchColumn();
$pending_orders= (int) $pdo->query("SELECT COUNT(*) FROM `orders` WHERE `status` = 'pending'")->fetchColumn();
$active_orders = $placed_orders + $pending_orders;
$non_cancelled = max(1, (int)$pdo->query("SELECT COUNT(*) FROM `orders` WHERE `status` != 'cancelled'")->fetchColumn());
$avg_order_val = $total_orders > 0 ? ($total_revenue / $non_cancelled) : 0;

// Saree Inventory Health
$total_products    = (int) $pdo->query("SELECT COUNT(*) FROM `products`")->fetchColumn();
$in_stock_products = (int) $pdo->query("SELECT COUNT(*) FROM `products` WHERE `stock_status` = 'in_stock'")->fetchColumn();
$out_of_stock      = (int) $pdo->query("SELECT COUNT(*) FROM `products` WHERE `stock_status` = 'out_of_stock'")->fetchColumn();
$featured_products = (int) $pdo->query("SELECT COUNT(*) FROM `products` WHERE `is_featured` = 1")->fetchColumn();

// Customers & Enquiries
$total_customers   = (int) $pdo->query("SELECT COUNT(*) FROM `customers`")->fetchColumn();
$total_enquiries   = (int) $pdo->query("SELECT COUNT(*) FROM `contact_enquiries`")->fetchColumn();
$unread_enquiries  = (int) $pdo->query("SELECT COUNT(*) FROM `contact_enquiries` WHERE `status` = 'unread'")->fetchColumn();

// --------------------------------------------------------------------------
// 2. CATEGORY WEAVE DISTRIBUTION & INVENTORY
// --------------------------------------------------------------------------
$categories_stmt = $pdo->query("
    SELECT c.id, c.name, c.slug, COUNT(p.id) as product_count, COALESCE(AVG(p.price), 0) as avg_price
    FROM `categories` c
    LEFT JOIN `products` p ON p.category_id = c.id
    GROUP BY c.id
    ORDER BY product_count DESC
");
$categories_data = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);

// --------------------------------------------------------------------------
// 3. ORDER STATUS BREAKDOWN
// --------------------------------------------------------------------------
$status_stmt = $pdo->query("
    SELECT `status`, COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total_val
    FROM `orders`
    GROUP BY `status`
");
$order_statuses = $status_stmt->fetchAll(PDO::FETCH_ASSOC);

// --------------------------------------------------------------------------
// 4. RECENT ORDERS STREAM
// --------------------------------------------------------------------------
$recent_orders = $pdo->query("
    SELECT o.*,
           (SELECT COUNT(*) FROM `order_items` oi WHERE oi.order_id = o.id) as items_count
    FROM `orders` o
    ORDER BY o.created_at DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

// --------------------------------------------------------------------------
// 5. INVENTORY & VAULT WATCH (Out-of-Stock & Highlighted Items)
// --------------------------------------------------------------------------
$stock_watch = $pdo->query("
    SELECT p.id, p.title, p.sku, p.price, p.sale_price, p.stock_status, p.primary_image, p.is_featured,
           c.name as category_name
    FROM `products` p
    LEFT JOIN `categories` c ON c.id = p.category_id
    WHERE p.stock_status = 'out_of_stock' OR p.is_featured = 1
    ORDER BY (p.stock_status = 'out_of_stock') DESC, p.id DESC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

// --------------------------------------------------------------------------
// 6. CLIENT INQUIRIES FEED
// --------------------------------------------------------------------------
$recent_enquiries = $pdo->query("
    SELECT * FROM `contact_enquiries`
    ORDER BY `created_at` DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);


// --------------------------------------------------------------------------
// 7. SIDEBAR HIGHLIGHTS: LATEST BLOG, RECENT PRODUCT & MOST WISHLISTED ITEM
// --------------------------------------------------------------------------
$latest_blog = $pdo->query("
    SELECT id, title, slug, category, date, author, image, created_at 
    FROM `blogs` 
    ORDER BY id DESC 
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

$latest_product = $pdo->query("
    SELECT p.id, p.title, p.sku, p.price, p.sale_price, p.primary_image, p.created_at, c.name as category_name
    FROM `products` p
    LEFT JOIN `categories` c ON c.id = p.category_id
    ORDER BY p.id DESC 
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

$most_wishlisted = $pdo->query("
    SELECT p.id, p.title, p.sku, p.price, p.sale_price, p.primary_image, COUNT(cw.id) as wishlist_count, c.name as category_name
    FROM `customer_wishlist` cw
    JOIN `products` p ON p.id = cw.product_id
    LEFT JOIN `categories` c ON c.id = p.category_id
    GROUP BY p.id
    ORDER BY wishlist_count DESC
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

if (!$most_wishlisted) {
    $most_wishlisted = $pdo->query("
        SELECT p.id, p.title, p.sku, p.price, p.sale_price, p.primary_image, 1 as wishlist_count, c.name as category_name
        FROM `products` p
        LEFT JOIN `categories` c ON c.id = p.category_id
        WHERE p.is_featured = 1
        ORDER BY p.id ASC
        LIMIT 1
    ")->fetch(PDO::FETCH_ASSOC);
}

// --------------------------------------------------------------------------
// 8. CHART.JS PAYLOAD COMPILATION
// --------------------------------------------------------------------------
// Revenue trajectory
$rev_chart_stmt = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%b %e') as day_label,
           SUM(CASE WHEN `status` != 'cancelled' THEN total_amount ELSE 0 END) as revenue_sum
    FROM `orders`
    GROUP BY DATE(created_at)
    ORDER BY DATE(created_at) ASC
");
$rev_rows = $rev_chart_stmt->fetchAll(PDO::FETCH_ASSOC);

$chart_rev_labels = [];
$chart_rev_values = [];
if (empty($rev_rows)) {
    $chart_rev_labels = ['Sept 1', 'Sept 3', 'Sept 5', 'Sept 7', 'Sept 9'];
    $chart_rev_values = [0, 0, 0, 0, 0];
} else {
    foreach ($rev_rows as $row) {
        $chart_rev_labels[] = $row['day_label'];
        $chart_rev_values[] = (float)$row['revenue_sum'];
    }
}

// Categories bar data
$chart_cat_labels = [];
$chart_cat_values = [];
foreach ($categories_data as $cat) {
    $chart_cat_labels[] = $cat['name'];
    $chart_cat_values[] = (int)$cat['product_count'];
}

// Order Status doughnut data
$chart_status_labels = [];
$chart_status_values = [];
if (empty($order_statuses)) {
    $chart_status_labels = ['No Orders'];
    $chart_status_values = [1];
} else {
    foreach ($order_statuses as $st) {
        $chart_status_labels[] = ucfirst($st['status']);
        $chart_status_values[] = (int)$st['count'];
    }
}

$chart_payload = json_encode([
    'revenue'    => ['labels' => $chart_rev_labels, 'values' => $chart_rev_values],
    'categories' => ['labels' => $chart_cat_labels, 'values' => $chart_cat_values],
    'status'     => ['labels' => $chart_status_labels, 'values' => $chart_status_values]
]);

// Highest single order calculation
$max_order_val = (float) $pdo->query("SELECT COALESCE(MAX(total_amount), 0) FROM `orders` WHERE `status` != 'cancelled'")->fetchColumn();

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="assets/css/admin-dashboard.css?v=<?php echo rk_asset_v('assets/css/admin-dashboard.css'); ?>">

<!-- Page Header Bar -->
<div class="admin-page-header" style="margin-bottom: 14px;">
    <div class="admin-page-header__left">
        <h2 class="admin-page-header__title" style="display: flex; align-items: center; gap: 8px; font-size: 1.35rem;">
            <span>Executive Atelier Dashboard</span>
            <span class="admin-status-dot admin-status-dot--published" title="System Operational"></span>
        </h2>
        <p class="admin-page-header__subtitle" style="font-size: 12px; margin-top: 2px;">
            Live operational intelligence across orders, artisan weave inventory, revenue pipeline, and storefront inquiries.
        </p>
    </div>
    <div class="admin-page-header__actions">
        <a href="product-form" class="admin-btn admin-btn--secondary admin-btn--sm">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>Add Product</span>
        </a>
        <a href="orders" class="admin-btn admin-btn--primary admin-btn--sm">
            <i class="bi bi-bag-check" aria-hidden="true"></i>
            <span>Manage Orders</span>
        </a>
    </div>
</div>

<!-- ========================================================================
     1. TOP STAT KPI CARDS ROW (Live Database Calculations)
     ======================================================================== -->
<section class="admin-kpi-grid" aria-label="Executive Performance Summary">

    <!-- KPI 1: Net Revenue -->
    <article class="admin-kpi-card">
        <div class="admin-kpi-card__top">
            <div class="admin-kpi-card__icon-chip admin-kpi-card__icon-chip--emerald">
                <i class="bi bi-currency-rupee" aria-hidden="true"></i>
            </div>
            <span class="admin-shiny-badge admin-shiny-badge--emerald">
                <i class="bi bi-arrow-up-right"></i> Live
            </span>
        </div>
        <div>
            <div class="admin-kpi-card__val">₹<?php echo number_format($total_revenue, 2); ?></div>
            <div class="admin-kpi-card__label">Net Storefront Revenue</div>
        </div>
        <div class="admin-kpi-card__sub">
            <i class="bi bi-shield-check text-success"></i>
            <span>₹<?php echo number_format($paid_revenue, 0); ?> verified paid</span>
        </div>
    </article>

    <!-- KPI 2: Customer Orders -->
    <article class="admin-kpi-card">
        <div class="admin-kpi-card__top">
            <div class="admin-kpi-card__icon-chip admin-kpi-card__icon-chip--purple">
                <i class="bi bi-bag-check-fill" aria-hidden="true"></i>
            </div>
            <span class="admin-shiny-badge admin-shiny-badge--amber">
                <i class="bi bi-clock-history"></i> <?php echo $active_orders; ?> To Fulfill
            </span>
        </div>
        <div>
            <div class="admin-kpi-card__val"><?php echo $total_orders; ?> <span style="font-size: 13px; font-weight: 500; color: #64748b;">Orders</span></div>
            <div class="admin-kpi-card__label">Total Order Pipeline</div>
        </div>
        <div class="admin-kpi-card__sub">
            <i class="bi bi-calculator"></i>
            <span>AOV: ₹<?php echo number_format($avg_order_val, 0); ?> / order</span>
        </div>
    </article>

    <!-- KPI 3: Saree Inventory -->
    <article class="admin-kpi-card">
        <div class="admin-kpi-card__top">
            <div class="admin-kpi-card__icon-chip admin-kpi-card__icon-chip--gold">
                <i class="bi bi-grid-fill" aria-hidden="true"></i>
            </div>
            <?php if ($out_of_stock > 0): ?>
                <span class="admin-shiny-badge admin-shiny-badge--rose">
                    <i class="bi bi-exclamation-circle-fill"></i> <?php echo $out_of_stock; ?> Out of Stock
                </span>
            <?php else: ?>
                <span class="admin-shiny-badge admin-shiny-badge--emerald">
                    <i class="bi bi-check-circle-fill"></i> 100% In Stock
                </span>
            <?php endif; ?>
        </div>
        <div>
            <div class="admin-kpi-card__val"><?php echo $total_products; ?> <span style="font-size: 13px; font-weight: 500; color: #64748b;">Products</span></div>
            <div class="admin-kpi-card__label">Active Product Catalog</div>
        </div>
        <div class="admin-kpi-card__sub">
            <i class="bi bi-check2-circle text-success"></i>
            <span><?php echo $in_stock_products; ?> available in stock</span>
        </div>
    </article>

    <!-- KPI 4: Artisanal Categories -->
    <article class="admin-kpi-card">
        <div class="admin-kpi-card__top">
            <div class="admin-kpi-card__icon-chip admin-kpi-card__icon-chip--sky">
                <i class="bi bi-palette-fill" aria-hidden="true"></i>
            </div>
            <span class="admin-shiny-badge admin-shiny-badge--sky">
                <i class="bi bi-collection"></i> <?php echo count($categories_data); ?> Guilds
            </span>
        </div>
        <div>
            <div class="admin-kpi-card__val"><?php echo count($categories_data); ?> <span style="font-size: 13px; font-weight: 500; color: #64748b;">Categories</span></div>
            <div class="admin-kpi-card__label">Heritage Weaves &amp; Silks</div>
        </div>
        <div class="admin-kpi-card__sub">
            <i class="bi bi-award"></i>
            <span>Top: <?php echo htmlspecialchars($categories_data[0]['name'] ?? 'Clothing'); ?> (<?php echo (int)($categories_data[0]['product_count'] ?? 0); ?>)</span>
        </div>
    </article>

    <!-- KPI 5: Client Concierge -->
    <article class="admin-kpi-card">
        <div class="admin-kpi-card__top">
            <div class="admin-kpi-card__icon-chip admin-kpi-card__icon-chip--rose">
                <i class="bi bi-chat-left-heart-fill" aria-hidden="true"></i>
            </div>
            <?php if ($unread_enquiries > 0): ?>
                <span class="admin-shiny-badge admin-shiny-badge--amber">
                    <i class="bi bi-envelope-fill"></i> <?php echo $unread_enquiries; ?> Unread
                </span>
            <?php else: ?>
                <span class="admin-shiny-badge admin-shiny-badge--emerald">
                    <i class="bi bi-check2-all"></i> All Addressed
                </span>
            <?php endif; ?>
        </div>
        <div>
            <div class="admin-kpi-card__val"><?php echo $total_enquiries; ?> <span style="font-size: 13px; font-weight: 500; color: #64748b;">Inquiries</span></div>
            <div class="admin-kpi-card__label">Client Concierge &amp; Queries</div>
        </div>
        <div class="admin-kpi-card__sub">
            <i class="bi bi-people"></i>
            <span><?php echo $total_customers; ?> registered patrons</span>
        </div>
    </article>

</section>

<!-- ========================================================================
     2. MAIN 2-COLUMN DASHBOARD ARCHITECTURE
     ======================================================================== -->
<div class="admin-main-dashboard-layout">

    <!-- ====================================================================
         LEFT/CENTER WORKSPACE (70%)
         ==================================================================== -->
    <div class="admin-workspace-col">

        <!-- CARD 1: INTERACTIVE ANALYTICS & PERFORMANCE HUB -->
        <article class="admin-dash-card">
            <header class="admin-dash-card__header">
                <h3 class="admin-dash-card__title">
                    <i class="bi bi-graph-up-arrow"></i>
                    Atelier Commercial Analytics
                </h3>
                <div class="admin-dash-tabs" role="tablist" aria-label="Analytics Metric Tabs">
                    <button type="button" class="admin-dash-tab-btn is-active" data-chart-metric="revenue" aria-selected="true">
                        <i class="bi bi-currency-rupee"></i>
                        <span>Revenue</span>
                    </button>
                    <button type="button" class="admin-dash-tab-btn" data-chart-metric="categories" aria-selected="false">
                        <i class="bi bi-bar-chart"></i>
                        <span>Weave Share</span>
                    </button>
                    <button type="button" class="admin-dash-tab-btn" data-chart-metric="status" aria-selected="false">
                        <i class="bi bi-pie-chart"></i>
                        <span>Fulfillment</span>
                    </button>
                </div>
            </header>

            <div class="admin-dash-card__body">
                <div class="admin-chart-stage">
                    <canvas id="adminAnalyticsChart"
                            data-chart-payload='<?php echo htmlspecialchars($chart_payload, ENT_QUOTES); ?>'
                            aria-label="Atelier Business Analytics Chart"
                            role="img"></canvas>
                </div>

                <div class="admin-chart-meta-bar">
                    <div class="admin-chart-meta-item">
                        <span class="admin-chart-meta-lbl">Top Single Order</span>
                        <span class="admin-chart-meta-val">₹<?php echo number_format($max_order_val, 2); ?></span>
                    </div>
                    <div class="admin-chart-meta-item">
                        <span class="admin-chart-meta-lbl">Average Ticket Size</span>
                        <span class="admin-chart-meta-val">₹<?php echo number_format($avg_order_val, 2); ?></span>
                    </div>
                    <div class="admin-chart-meta-item">
                        <span class="admin-chart-meta-lbl">Total Catalog Valuation</span>
                        <span class="admin-chart-meta-val">
                            <?php
                            $cat_val = (float)$pdo->query("SELECT COALESCE(SUM(price), 0) FROM `products`")->fetchColumn();
                            echo '₹' . number_format($cat_val, 0);
                            ?>
                        </span>
                    </div>
                </div>
            </div>
        </article>

        <!-- CARD 2: OPERATIVE MULTI-TAB CENTER -->
        <article class="admin-dash-card">
            <header class="admin-dash-card__header">
                <div class="admin-dash-tabs" role="tablist" aria-label="Operative Panes">
                    <button type="button" class="admin-dash-tab-btn is-active" data-oper-tab="orders" aria-selected="true">
                        <i class="bi bi-bag"></i>
                        <span>Recent Orders</span>
                        <span class="badge"><?php echo count($recent_orders); ?></span>
                    </button>
                    <button type="button" class="admin-dash-tab-btn" data-oper-tab="stock" aria-selected="false">
                        <i class="bi bi-box-seam"></i>
                        <span>Inventory Watch</span>
                        <?php if ($out_of_stock > 0): ?>
                            <span class="badge" style="background:#ef4444; color:#fff;"><?php echo $out_of_stock; ?></span>
                        <?php else: ?>
                            <span class="badge"><?php echo count($stock_watch); ?></span>
                        <?php endif; ?>
                    </button>
                    <button type="button" class="admin-dash-tab-btn" data-oper-tab="enquiries" aria-selected="false">
                        <i class="bi bi-chat-dots"></i>
                        <span>Client Queries</span>
                        <span class="badge"><?php echo count($recent_enquiries); ?></span>
                    </button>
                </div>
                <a href="orders" class="admin-btn admin-btn--secondary admin-btn--sm" style="font-size: 11px; padding: 4px 10px;">
                    View All &rarr;
                </a>
            </header>

            <div class="admin-dash-card__body">

                <!-- TAB PANE 1: LIVE ORDERS STREAM -->
                <div class="admin-oper-pane is-active" id="operPane-orders">
                    <?php if (empty($recent_orders)): ?>
                        <div class="admin-table-empty">
                            <i class="bi bi-inbox admin-table-empty__icon"></i>
                            <p class="admin-table-empty__title">No orders recorded yet</p>
                            <p class="admin-table-empty__subtitle">New orders placed on the storefront will appear here immediately.</p>
                        </div>
                    <?php else: ?>
                        <div class="admin-orders-table-wrap">
                            <table class="admin-orders-table">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Customer</th>
                                        <th>Items</th>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Payment</th>
                                        <th>Fulfillment</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_orders as $ord): ?>
                                        <?php
                                            $st_class = 'admin-status-pill--' . strtolower($ord['status']);
                                            $pay_class = 'admin-pay-pill--' . strtolower($ord['payment_status']);
                                            $order_date = !empty($ord['created_at']) ? date('M j, H:i', strtotime($ord['created_at'])) : 'Recent';
                                        ?>
                                        <tr>
                                            <td>
                                                <a href="order-details?id=<?php echo (int)$ord['id']; ?>" class="admin-order-id-link">
                                                    #<?php echo htmlspecialchars($ord['order_number']); ?>
                                                </a>
                                            </td>
                                            <td>
                                                <div style="font-weight: 600; color: #0f172a;"><?php echo htmlspecialchars($ord['customer_name']); ?></div>
                                                <div style="font-size: 11px; color: #64748b;"><?php echo htmlspecialchars($ord['customer_email'] ?: $ord['customer_phone']); ?></div>
                                            </td>
                                            <td>
                                                <span style="font-weight: 600; color: #334155;"><?php echo (int)$ord['items_count']; ?></span> saree<?php echo (int)$ord['items_count'] === 1 ? '' : 's'; ?>
                                            </td>
                                            <td style="font-size: 11.5px; color: #64748b;">
                                                <?php echo htmlspecialchars($order_date); ?>
                                            </td>
                                            <td>
                                                <strong style="color: #0f172a;">₹<?php echo number_format($ord['total_amount'], 2); ?></strong>
                                            </td>
                                            <td>
                                                <span class="admin-pay-pill <?php echo $pay_class; ?>">
                                                    <?php echo htmlspecialchars($ord['payment_status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="admin-status-pill <?php echo $st_class; ?>">
                                                    <?php echo htmlspecialchars($ord['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="order-details?id=<?php echo (int)$ord['id']; ?>" class="admin-btn-action admin-btn-action--sm admin-btn-action--secondary" title="View full order details">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- TAB PANE 2: INVENTORY WATCH -->
                <div class="admin-oper-pane" id="operPane-stock">
                    <div class="admin-stock-watch-list">
                        <?php if (empty($stock_watch)): ?>
                            <p style="text-align: center; color: #64748b; padding: 20px;">All products are well stocked.</p>
                        <?php else: ?>
                            <?php foreach ($stock_watch as $item): ?>
                                <?php
                                    $is_out = ($item['stock_status'] === 'out_of_stock');
                                    $thumb = rk_admin_image_url($item['primary_image'] ?? 'assets/images/placeholder.jpg');
                                ?>
                                <div class="admin-stock-watch-item">
                                    <div class="admin-stock-watch-left">
                                        <img src="<?php echo htmlspecialchars($thumb); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>" class="admin-stock-watch-thumb">
                                        <div class="admin-stock-watch-info">
                                            <h4 class="admin-stock-watch-title"><?php echo htmlspecialchars($item['title']); ?></h4>
                                            <p class="admin-stock-watch-sub">
                                                <span>SKU: <?php echo htmlspecialchars($item['sku'] ?: 'N/A'); ?></span> &middot;
                                                <span><?php echo htmlspecialchars($item['category_name'] ?: 'Silk'); ?></span> &middot;
                                                <strong>₹<?php echo number_format($item['price'], 0); ?></strong>
                                            </p>
                                        </div>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 6px;">
                                        <?php if ($is_out): ?>
                                            <span class="admin-shiny-badge admin-shiny-badge--rose">
                                                <i class="bi bi-x-circle-fill"></i> Out of Stock
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($item['is_featured'])): ?>
                                            <span class="admin-shiny-badge admin-shiny-badge--amber">
                                                <i class="bi bi-star-fill"></i> Featured
                                            </span>
                                        <?php endif; ?>
                                        <a href="product-form?id=<?php echo (int)$item['id']; ?>" class="admin-btn-action admin-btn-action--sm admin-btn-action--secondary" title="Edit Saree">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TAB PANE 3: CLIENT INQUIRIES -->
                <div class="admin-oper-pane" id="operPane-enquiries">
                    <div class="admin-dash-enquiry-list">
                        <?php if (empty($recent_enquiries)): ?>
                            <p style="text-align: center; color: #64748b; padding: 20px;">No pending client inquiries.</p>
                        <?php else: ?>
                            <?php foreach ($recent_enquiries as $enq): ?>
                                <div class="admin-dash-enquiry-item">
                                    <div class="admin-dash-enquiry-head">
                                        <div class="admin-dash-enquiry-name">
                                            <i class="bi bi-person-circle" style="color: var(--admin-accent); margin-right: 4px;"></i>
                                            <?php echo htmlspecialchars($enq['name']); ?>
                                            <span style="font-weight: normal; color: #64748b; font-size: 11.5px; margin-left: 6px;">
                                                &lt;<?php echo htmlspecialchars($enq['email']); ?>&gt;
                                            </span>
                                        </div>
                                        <span class="admin-dash-enquiry-meta">
                                            <?php echo !empty($enq['created_at']) ? date('M j, Y, H:i', strtotime($enq['created_at'])) : 'Recent'; ?>
                                        </span>
                                    </div>
                                    <div style="font-weight: 600; font-size: 12px; color: #0f172a; margin-bottom: 2px;">
                                        Subject: <?php echo htmlspecialchars($enq['subject'] ?: 'Customer Inquiry'); ?>
                                    </div>
                                    <div class="admin-dash-enquiry-body">
                                        <?php echo nl2br(htmlspecialchars($enq['message'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>


            </div>
        </article>

    </div>

    <!-- ====================================================================
         RIGHT SIDEBAR COLUMN (30%)
         ==================================================================== -->
    <aside class="admin-sidebar-col">

        <!-- CARD 1: RECENT ATELIER HIGHLIGHTS & ACTIVITY -->
        <article class="admin-dash-card">
            <header class="admin-dash-card__header">
                <h3 class="admin-dash-card__title">
                    <i class="bi bi-stars"></i>
                    Recent Atelier Highlights
                </h3>
                <span class="admin-shiny-badge admin-shiny-badge--emerald">
                    <span class="admin-status-dot admin-status-dot--published"></span> Live
                </span>
            </header>

            <div class="admin-dash-card__body">
                <div class="admin-highlight-list">

                    <!-- 1. Last Blog Post -->
                    <?php if (!empty($latest_blog)): ?>
                        <a href="blog-form?id=<?php echo (int)$latest_blog['id']; ?>" class="admin-highlight-item" title="Edit Journal Article">
                            <div class="admin-highlight-thumb-wrap">
                                <img src="<?php echo htmlspecialchars(rk_admin_image_url($latest_blog['image'])); ?>" alt="Blog Thumbnail" class="admin-highlight-thumb">
                            </div>
                            <div class="admin-highlight-body">
                                <div class="admin-highlight-badge-row">
                                    <span class="admin-shiny-badge admin-highlight-badge admin-highlight-badge--blog">
                                        <i class="bi bi-journal-text"></i> Latest Story
                                    </span>
                                    <span style="font-size: 10.5px; color: #94a3b8;"><?php echo htmlspecialchars($latest_blog['date'] ?? 'Recent'); ?></span>
                                </div>
                                <h4 class="admin-highlight-title"><?php echo htmlspecialchars($latest_blog['title']); ?></h4>
                                <p class="admin-highlight-meta">By <?php echo htmlspecialchars($latest_blog['author'] ?? 'Atelier'); ?> &middot; <?php echo htmlspecialchars($latest_blog['category'] ?? 'Journal'); ?></p>
                            </div>
                            <i class="bi bi-chevron-right admin-highlight-arrow"></i>
                        </a>
                    <?php endif; ?>

                    <!-- 2. Recent Product Added -->
                    <?php if (!empty($latest_product)): ?>
                        <a href="product-form?id=<?php echo (int)$latest_product['id']; ?>" class="admin-highlight-item" title="Edit Saree Product">
                            <div class="admin-highlight-thumb-wrap">
                                <img src="<?php echo htmlspecialchars(rk_admin_image_url($latest_product['primary_image'])); ?>" alt="Product Thumbnail" class="admin-highlight-thumb">
                            </div>
                            <div class="admin-highlight-body">
                                <div class="admin-highlight-badge-row">
                                    <span class="admin-shiny-badge admin-highlight-badge admin-highlight-badge--product">
                                        <i class="bi bi-plus-circle"></i> Newest Product
                                    </span>
                                    <span style="font-size: 10.5px; color: #059669; font-weight: 700;">₹<?php echo number_format($latest_product['price'], 0); ?></span>
                                </div>
                                <h4 class="admin-highlight-title"><?php echo htmlspecialchars($latest_product['title']); ?></h4>
                                <p class="admin-highlight-meta">SKU: <?php echo htmlspecialchars($latest_product['sku'] ?: 'N/A'); ?> &middot; <?php echo htmlspecialchars($latest_product['category_name'] ?? 'Clothing'); ?></p>
                            </div>
                            <i class="bi bi-chevron-right admin-highlight-arrow"></i>
                        </a>
                    <?php endif; ?>

                    <!-- 3. Most Wishlisted Item -->
                    <?php if (!empty($most_wishlisted)): ?>
                        <a href="product-form?id=<?php echo (int)$most_wishlisted['id']; ?>" class="admin-highlight-item" title="View Most Wishlisted Saree">
                            <div class="admin-highlight-thumb-wrap">
                                <img src="<?php echo htmlspecialchars(rk_admin_image_url($most_wishlisted['primary_image'])); ?>" alt="Wishlisted Thumbnail" class="admin-highlight-thumb">
                            </div>
                            <div class="admin-highlight-body">
                                <div class="admin-highlight-badge-row">
                                    <span class="admin-shiny-badge admin-highlight-badge admin-highlight-badge--wishlist">
                                        <i class="bi bi-heart-fill"></i> Most Wishlisted
                                    </span>
                                    <span style="font-size: 10.5px; color: #e11d48; font-weight: 700;"><?php echo (int)$most_wishlisted['wishlist_count']; ?> Patron Saves</span>
                                </div>
                                <h4 class="admin-highlight-title"><?php echo htmlspecialchars($most_wishlisted['title']); ?></h4>
                                <p class="admin-highlight-meta">₹<?php echo number_format($most_wishlisted['price'], 0); ?> &middot; <?php echo htmlspecialchars($most_wishlisted['category_name'] ?? 'Artisanal Silk'); ?></p>
                            </div>
                            <i class="bi bi-chevron-right admin-highlight-arrow"></i>
                        </a>
                    <?php endif; ?>

                </div>
            </div>
        </article>


        <!-- CARD 3: LIVE STORE ACTIVITY STREAM -->
        <article class="admin-dash-card">
            <header class="admin-dash-card__header">
                <h3 class="admin-dash-card__title">
                    <i class="bi bi-lightning-charge"></i>
                    Chronological Activity
                </h3>
            </header>

            <div class="admin-dash-card__body">
                <div class="admin-live-activity-list">
                    <?php if (!empty($recent_orders)): ?>
                        <?php foreach (array_slice($recent_orders, 0, 3) as $r_ord): ?>
                            <div class="admin-live-activity-item">
                                <div class="admin-live-activity-icon">
                                    <i class="bi bi-bag-check" style="color: #059669;"></i>
                                </div>
                                <div class="admin-live-activity-body">
                                    <div>
                                        Order <strong>#<?php echo htmlspecialchars($r_ord['order_number']); ?></strong>
                                        placed by <strong><?php echo htmlspecialchars($r_ord['customer_name']); ?></strong>
                                        (₹<?php echo number_format($r_ord['total_amount'], 2); ?>)
                                    </div>
                                    <span class="admin-live-activity-time">
                                        <?php echo !empty($r_ord['created_at']) ? date('M j, H:i', strtotime($r_ord['created_at'])) : 'Recent'; ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <?php if (!empty($recent_enquiries)): ?>
                        <?php $top_enq = $recent_enquiries[0]; ?>
                        <div class="admin-live-activity-item">
                            <div class="admin-live-activity-icon">
                                <i class="bi bi-chat-left-dots" style="color: #0284c7;"></i>
                            </div>
                            <div class="admin-live-activity-body">
                                <div>
                                    Customer <strong><?php echo htmlspecialchars($top_enq['name']); ?></strong> sent an inquiry regarding
                                    <em>"<?php echo htmlspecialchars($top_enq['subject'] ?: 'Artisanal Silks'); ?>"</em>
                                </div>
                                <span class="admin-live-activity-time">
                                    <?php echo !empty($top_enq['created_at']) ? date('M j, H:i', strtotime($top_enq['created_at'])) : 'Recent'; ?>
                                </span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="admin-live-activity-item">
                        <div class="admin-live-activity-icon">
                            <i class="bi bi-box-seam" style="color: #d97706;"></i>
                        </div>
                        <div class="admin-live-activity-body">
                            <div>
                                Catalog active with <strong><?php echo $total_products; ?> products</strong> across <strong><?php echo count($categories_data); ?> categories</strong>
                            </div>
                            <span class="admin-live-activity-time">Synchronized Live</span>
                        </div>
                    </div>
                </div>
            </div>
        </article>

    </aside>

</div>

<script src="assets/js/admin-dashboard.js?v=<?php echo rk_asset_v('assets/js/admin-dashboard.js'); ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
