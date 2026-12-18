<?php
/**
 * RK ADMIN — REPORTS & BILLS
 *
 * Date-to-date reports for running the store, each downloadable as Excel or
 * PDF (assets/js/admin-reports.js) and printable:
 *   overview   daily sales, status mix
 *   orders     order list, filterable by status (successful, pending, shipped, cancelled…)
 *   bills      delivered orders with their GST bills; generate missing ones
 *   gst        tax per bill (CGST/SGST or IGST) and a state-wise GSTR-1 B2C summary
 *   customers  every customer with orders, spend and a WhatsApp button
 *   products   sarees sold, quantity and revenue
 *   payments   payment methods and payment status
 *   locations  states and cities ordering
 *
 * Every table is built once as rows of cells; a cell carries what is shown
 * and the plain value the exports use, so the screen, Excel and PDF agree.
 */

require_once __DIR__ . '/includes/auth.php';
require_admin_login();
require_once __DIR__ . '/includes/invoice-helpers.php';

$pdo = get_db_connection();
if (!$pdo) {
    die('Database connection error. Please try again later.');
}
require_once dirname(__DIR__) . '/includes/order-status.php';
$flash_msg  = $_SESSION['flash_msg'] ?? '';
$flash_type = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);

/* --------------------------------------------------------------------------
   Filters
   -------------------------------------------------------------------------- */
$types = [
    'overview'  => ['Overview', 'speedometer2'],
    'orders'    => ['Order List', 'list-check'],
    'bills'     => ['Bills', 'receipt'],
    'gst'       => ['GST Report', 'percent'],
    'customers' => ['Customers', 'people'],
    'products'  => ['Product Sales', 'bag-heart'],
    'payments'  => ['Payments', 'credit-card'],
    'locations' => ['Locations', 'geo-alt'],
    'categories' => ['Category Wise Sales', 'grid'],
    'stock' => ['Stock Summary', 'boxes'],
    'low-stock' => ['Low Stock Summary', 'exclamation-triangle'],
    'shipping' => ['Shipping Charge', 'truck'],
    'wallet' => ['Wallet Summary', 'wallet2'],
    'preorders' => ['Pre Order Summary', 'calendar-check'],
];
$type = isset($types[$_GET['type'] ?? '']) ? $_GET['type'] : 'overview';

$valid_date = function ($d) {
    $dt = DateTime::createFromFormat('Y-m-d', (string)$d);
    return $dt && $dt->format('Y-m-d') === $d ? $d : null;
};
$from = $valid_date($_GET['from'] ?? '') ?: date('Y-m-01');
$to   = $valid_date($_GET['to'] ?? '') ?: date('Y-m-d');
if ($from > $to) {
    [$from, $to] = [$to, $from];
}
$from_dt = $from . ' 00:00:00';
$to_dt   = $to . ' 23:59:59';

$status_options = [
    ''          => 'All statuses',
    'success'   => 'Successful (delivered)',
    'open'      => 'Open (not yet shipped)',
] + array_diff_key(RK_ORDER_STATUSES, ['delivered' => 1]);
$status = $_GET['status'] ?? ($type === 'gst' ? 'success' : '');
if (!isset($status_options[$status])) {
    $status = '';
}
$buyers_only = !empty($_GET['buyers']);

/** SQL for a status filter key (values are fixed, never user text). */
function rk_report_status_sql($key) {
    switch ($key) {
        case 'success':   return " AND o.`status` = 'delivered'";
        case 'open':      return " AND o.`status` IN ('placed','pending','confirmed','processing','ready_to_ship')";
        default:
            // Any other known status (fixed keys from RK_ORDER_STATUSES)
            return isset(RK_ORDER_STATUSES[$key]) ? " AND o.`status` = '" . $key . "'" : '';
    }
}

// Quick date ranges
$fy_start = (int)date('n') >= 4 ? date('Y-04-01') : (date('Y') - 1) . '-04-01';
$quick = [
    'Today'      => [date('Y-m-d'), date('Y-m-d')],
    'Last 7 days' => [date('Y-m-d', strtotime('-6 days')), date('Y-m-d')],
    'This month' => [date('Y-m-01'), date('Y-m-d')],
    'Last month' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))],
    'This FY'    => [$fy_start, date('Y-m-d')],
];
$link = function (array $over = []) use ($type, $from, $to, $status, $buyers_only) {
    $q = array_merge(['type' => $type, 'from' => $from, 'to' => $to, 'status' => $status, 'buyers' => $buyers_only ? 1 : ''], $over);
    return 'reports?' . http_build_query(array_filter($q, function ($v) { return $v !== '' && $v !== null; }));
};

$can_orders = rk_admin_can('orders');

/* --------------------------------------------------------------------------
   Bills: generate missing bills (needs Orders permission)
   -------------------------------------------------------------------------- */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $back = $link(['type' => 'bills']);
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $_SESSION['flash_msg'] = 'Your session expired. Please try again.';
        $_SESSION['flash_type'] = 'error';
        header('Location: ' . $back);
        exit;
    }
    if (!$can_orders) {
        $_SESSION['flash_msg'] = 'Generating bills needs the Orders & Bills permission.';
        $_SESSION['flash_type'] = 'error';
        header('Location: ' . $back);
        exit;
    }
    $settings = rk_get_invoice_settings($pdo);
    if (trim($settings['gstin'] ?? '') === '') {
        $_SESSION['flash_msg'] = 'Add your GSTIN in Invoice & GST settings before generating bills.';
        $_SESSION['flash_type'] = 'error';
        header('Location: ' . $back);
        exit;
    }
    $ids = [];
    if (($_POST['action'] ?? '') === 'generate_bill') {
        $ids = [(int)($_POST['order_id'] ?? 0)];
    } elseif (($_POST['action'] ?? '') === 'generate_all') {
        $st = $pdo->prepare("SELECT o.`id` FROM `orders` o LEFT JOIN `order_invoices` i ON i.`order_id` = o.`id`
                             WHERE o.`status` = 'delivered' AND i.`id` IS NULL AND o.`created_at` BETWEEN :f AND :t ORDER BY o.`created_at` ASC");
        $st->execute([':f' => $from_dt, ':t' => $to_dt]);
        $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }
    $me = get_current_admin();
    $made = 0;
    foreach ($ids as $oid) {
        $chk = $pdo->prepare("SELECT `status` FROM `orders` WHERE `id` = :id");
        $chk->execute([':id' => $oid]);
        if ($chk->fetchColumn() !== 'delivered') {
            continue; // only delivered orders are billed from here
        }
        try {
            $had = rk_get_order_invoice($pdo, $oid);
            rk_create_order_invoice($pdo, $oid, $me['id'] ?? null);
            $made += $had ? 0 : 1;
        } catch (Throwable $e) {
            error_log('Bill generation failed for order ' . $oid . ': ' . $e->getMessage());
        }
    }
    $_SESSION['flash_msg'] = $made ? ($made === 1 ? '1 bill generated.' : $made . ' bills generated.') : 'No new bills were needed.';
    $_SESSION['flash_type'] = 'success';
    header('Location: ' . $back);
    exit;
}

/* --------------------------------------------------------------------------
   Helpers
   -------------------------------------------------------------------------- */
$h = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
$rs = function ($n) { return '₹' . number_format((float)$n, 2); };
$rs0 = function ($n) { return '₹' . number_format((float)$n, 0); };

/** A table cell: what the screen shows, the plain value for Excel/PDF, and alignment. */
require_once __DIR__ . '/includes/report-cells.php';

/** WhatsApp link for an Indian mobile (adds 91 to 10-digit numbers). */
function rk_wa_url($phone, $message) {
    $digits = preg_replace('/\D/', '', (string)$phone);
    if (strlen($digits) === 10) {
        $digits = '91' . $digits;
    } elseif (strlen($digits) === 11 && $digits[0] === '0') {
        $digits = '91' . substr($digits, 1);
    }
    return strlen($digits) >= 11 ? 'https://wa.me/' . $digits . '?text=' . rawurlencode($message) : '';
}
function rk_wa_button($phone, $message) {
    $url = rk_wa_url($phone, $message);
    return $url === '' ? '' : '<a class="rk-wa" href="' . htmlspecialchars($url) . '" target="_blank" rel="noopener" title="Chat on WhatsApp"><i class="bi bi-whatsapp"></i> Chat</a>';
}

$status_badge = function ($st) use ($h) {
    return '<span class="admin-order-status-badge admin-order-status-badge--' . $h($st) . '">' . $h(ucfirst($st)) . '</span>';
};

$settings     = rk_get_invoice_settings($pdo);
$seller_state = rk_gst_state($settings['state'] ?? '');

/* --------------------------------------------------------------------------
   Summary for the period (shown on every report)
   -------------------------------------------------------------------------- */
$sum = $pdo->prepare("
    SELECT COUNT(*) AS orders,
           SUM(o.`status` <> 'cancelled') AS active_orders,
           COALESCE(SUM(CASE WHEN o.`status` <> 'cancelled' THEN o.`total_amount` END), 0) AS gross,
           COALESCE(SUM(CASE WHEN o.`status` <> 'cancelled' THEN o.`tax_amount` END), 0) AS gst,
           SUM(o.`status` = 'delivered') AS delivered,
           COALESCE(SUM(CASE WHEN o.`status` = 'delivered' THEN o.`total_amount` END), 0) AS delivered_value,
           SUM(o.`status` IN ('placed','pending','confirmed')) AS open_orders,
           SUM(o.`status` = 'shipped') AS shipped,
           SUM(o.`status` = 'cancelled') AS cancelled,
           COALESCE(SUM(CASE WHEN o.`status` = 'cancelled' THEN o.`total_amount` END), 0) AS cancelled_value
    FROM `orders` o WHERE o.`created_at` BETWEEN :f AND :t");
$sum->execute([':f' => $from_dt, ':t' => $to_dt]);
$S = $sum->fetch(PDO::FETCH_ASSOC);
$new_cust = $pdo->prepare("SELECT COUNT(*) FROM `customers` WHERE `created_at` BETWEEN :f AND :t");
$new_cust->execute([':f' => $from_dt, ':t' => $to_dt]);
$new_customers = (int)$new_cust->fetchColumn();
$aov = (int)$S['active_orders'] > 0 ? (float)$S['gross'] / (int)$S['active_orders'] : 0;

/* --------------------------------------------------------------------------
   Build the selected report as tables
   -------------------------------------------------------------------------- */
$tables = [];   // each: title, note, columns [label, num?], rows [[cell...]], foot [cell...] | null
$chart  = null;
$period_label = date('d M Y', strtotime($from)) . ' to ' . date('d M Y', strtotime($to));
if (in_array($type, ['stock', 'low-stock'], true)) $period_label = 'Current stock as of ' . date('d M Y H:i');
require __DIR__ . '/includes/extra-reports.php';

if ($type === 'overview') {
    $st = $pdo->prepare("
        SELECT DATE(o.`created_at`) AS d, COUNT(*) AS orders,
               SUM(o.`status` = 'delivered') AS delivered, SUM(o.`status` = 'cancelled') AS cancelled,
               COALESCE(SUM(CASE WHEN o.`status` <> 'cancelled' THEN o.`subtotal` END), 0) AS taxable,
               COALESCE(SUM(CASE WHEN o.`status` <> 'cancelled' THEN o.`tax_amount` END), 0) AS gst,
               COALESCE(SUM(CASE WHEN o.`status` <> 'cancelled' THEN o.`total_amount` END), 0) AS gross
        FROM `orders` o WHERE o.`created_at` BETWEEN :f AND :t GROUP BY DATE(o.`created_at`) ORDER BY d ASC");
    $st->execute([':f' => $from_dt, ':t' => $to_dt]);
    $days = $st->fetchAll(PDO::FETCH_ASSOC);

    $rows = [];
    $tot = ['orders' => 0, 'delivered' => 0, 'cancelled' => 0, 'taxable' => 0, 'gst' => 0, 'gross' => 0];
    foreach ($days as $d) {
        foreach ($tot as $k => $v) { $tot[$k] += $d[$k]; }
        $rows[] = [rk_cell(date('d M Y, D', strtotime($d['d'])), date('d-m-Y', strtotime($d['d']))),
                   rk_int_cell($d['orders']), rk_int_cell($d['delivered']), rk_int_cell($d['cancelled']),
                   rk_money_cell($d['taxable']), rk_money_cell($d['gst']), rk_money_cell($d['gross'])];
    }
    $tables[] = [
        'title' => 'Daily sales', 'note' => 'Sales exclude cancelled orders.',
        'columns' => [['Date'], ['Orders', 1], ['Delivered', 1], ['Cancelled', 1], ['Taxable value', 1], ['GST', 1], ['Sales (incl. GST)', 1]],
        'rows' => $rows,
        'foot' => $rows ? [rk_cell('Total'), rk_int_cell($tot['orders']), rk_int_cell($tot['delivered']), rk_int_cell($tot['cancelled']),
                           rk_money_cell($tot['taxable']), rk_money_cell($tot['gst']), rk_money_cell($tot['gross'])] : null,
    ];

    $st = $pdo->prepare("SELECT o.`status`, COUNT(*) AS n, COALESCE(SUM(o.`total_amount`), 0) AS v
                         FROM `orders` o WHERE o.`created_at` BETWEEN :f AND :t GROUP BY o.`status`");
    $st->execute([':f' => $from_dt, ':t' => $to_dt]);
    $by = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) { $by[$r['status']] = $r; }
    $rows = [];
    foreach (array_keys(RK_ORDER_STATUSES) as $s) {
        $n = (int)($by[$s]['n'] ?? 0);
        $rows[] = [rk_cell($status_badge($s), rk_order_status_label($s)), rk_int_cell($n),
                   rk_cell(((int)$S['orders'] ? round($n / (int)$S['orders'] * 100, 1) : 0) . '%', (int)$S['orders'] ? round($n / (int)$S['orders'] * 100, 1) : 0, true),
                   rk_money_cell($by[$s]['v'] ?? 0)];
    }
    $tables[] = ['title' => 'Orders by status', 'note' => '', 'columns' => [['Status'], ['Orders', 1], ['Share', 1], ['Order value', 1]],
                 'rows' => $rows, 'foot' => [rk_cell('Total'), rk_int_cell($S['orders']), rk_cell('100%', 100, true), rk_money_cell(array_sum(array_column($by, 'v')))]];

    $chart = ['labels' => array_map(function ($d) { return date('d M', strtotime($d['d'])); }, $days),
              'sales' => array_map(function ($d) { return round((float)$d['gross'], 2); }, $days),
              'orders' => array_map(function ($d) { return (int)$d['orders']; }, $days)];
}

if ($type === 'orders') {
    $st = $pdo->prepare("
        SELECT o.*, (SELECT COALESCE(SUM(i.`quantity`), 0) FROM `order_items` i WHERE i.`order_id` = o.`id`) AS pieces
        FROM `orders` o WHERE o.`created_at` BETWEEN :f AND :t" . rk_report_status_sql($status) . " ORDER BY o.`created_at` DESC");
    $st->execute([':f' => $from_dt, ':t' => $to_dt]);
    $rows = [];
    $t = ['pieces' => 0, 'sub' => 0, 'tax' => 0, 'total' => 0];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $o) {
        $t['pieces'] += $o['pieces']; $t['sub'] += $o['subtotal']; $t['tax'] += $o['tax_amount']; $t['total'] += $o['total_amount'];
        $num = $can_orders ? '<a href="order-details?id=' . (int)$o['id'] . '" class="admin-order-num-badge">#' . $h($o['order_number']) . '</a>'
                           : '<span class="admin-order-num-badge">#' . $h($o['order_number']) . '</span>';
        $rows[] = [
            rk_cell($num, $o['order_number']),
            rk_cell($h(date('d M Y', strtotime($o['created_at']))) . '<span class="rk-sub">' . date('h:i A', strtotime($o['created_at'])) . '</span>', date('d-m-Y H:i', strtotime($o['created_at']))),
            rk_cell('<strong>' . $h($o['customer_name']) . '</strong><span class="rk-sub">' . $h($o['customer_email']) . '</span>', $o['customer_name']),
            rk_cell($h($o['customer_phone']), $o['customer_phone']),
            rk_cell($h($o['shipping_city']) . '<span class="rk-sub">' . $h($o['shipping_state']) . '</span>', $o['shipping_city'] . ', ' . $o['shipping_state']),
            rk_int_cell($o['pieces']),
            rk_cell($h($o['payment_method']) . '<span class="rk-sub">' . $h(ucfirst($o['payment_status'])) . '</span>', $o['payment_method'] . ' (' . $o['payment_status'] . ')'),
            rk_cell($status_badge($o['status']), rk_order_status_label($o['status'])),
            rk_money_cell($o['subtotal']), rk_money_cell($o['tax_amount']), rk_money_cell($o['total_amount']),
            rk_cell(rk_wa_button($o['customer_phone'], 'Namaste ' . $o['customer_name'] . ', this is Clothing Store regarding your order ' . $o['order_number'] . '.'), ''),
        ];
    }
    $tables[] = [
        'title' => 'Orders: ' . $status_options[$status], 'sheet' => 'Orders', 'note' => count($rows) . ' orders placed ' . $period_label . '.',
        'columns' => [['Order'], ['Date'], ['Customer'], ['Phone'], ['City / State'], ['Pcs', 1], ['Payment'], ['Status'], ['Taxable', 1], ['GST', 1], ['Total', 1], ['WhatsApp', 0, 'noexport']],
        'rows' => $rows,
        'foot' => $rows ? [rk_cell('Total'), rk_cell(''), rk_cell(count($rows) . ' orders', count($rows)), rk_cell(''), rk_cell(''), rk_int_cell($t['pieces']), rk_cell(''), rk_cell(''),
                           rk_money_cell($t['sub']), rk_money_cell($t['tax']), rk_money_cell($t['total']), rk_cell('')] : null,
    ];
}

if ($type === 'bills') {
    $st = $pdo->prepare("
        SELECT o.*, i.`invoice_number`, i.`invoice_date`
        FROM `orders` o LEFT JOIN `order_invoices` i ON i.`order_id` = o.`id`
        WHERE o.`status` = 'delivered' AND o.`created_at` BETWEEN :f AND :t ORDER BY o.`created_at` DESC");
    $st->execute([':f' => $from_dt, ':t' => $to_dt]);
    $rows = [];
    $missing = 0;
    $t = ['sub' => 0, 'tax' => 0, 'total' => 0];
    $csrf = get_csrf_token();
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $o) {
        $t['sub'] += $o['subtotal']; $t['tax'] += $o['tax_amount']; $t['total'] += $o['total_amount'];
        if ($o['invoice_number']) {
            $bill = '<strong>' . $h($o['invoice_number']) . '</strong><span class="rk-sub">' . date('d M Y', strtotime($o['invoice_date'])) . '</span>';
            $act  = $can_orders ? '<a class="admin-btn admin-btn--secondary rk-bill-btn" href="invoice?id=' . (int)$o['id'] . '" target="_blank" rel="noopener"><i class="bi bi-printer"></i> View / Print</a>' : '';
        } else {
            $missing++;
            $bill = '<span class="rk-muted">Not generated</span>';
            $act  = $can_orders ? '<form method="POST" action="' . $h($link(['type' => 'bills'])) . '" style="margin:0;">'
                . '<input type="hidden" name="csrf_token" value="' . $h($csrf) . '"><input type="hidden" name="action" value="generate_bill">'
                . '<input type="hidden" name="order_id" value="' . (int)$o['id'] . '">'
                . '<button type="submit" class="admin-btn admin-btn--primary rk-bill-btn"><i class="bi bi-receipt"></i> Generate bill</button></form>' : '';
        }
        $rows[] = [
            rk_cell($bill, $o['invoice_number'] ?: 'Not generated'),
            rk_cell('<span class="admin-order-num-badge">#' . $h($o['order_number']) . '</span>', $o['order_number']),
            rk_cell($h(date('d M Y', strtotime($o['created_at']))), date('d-m-Y', strtotime($o['created_at']))),
            rk_cell('<strong>' . $h($o['customer_name']) . '</strong><span class="rk-sub">' . $h($o['customer_phone']) . '</span>', $o['customer_name']),
            rk_cell($h($o['shipping_state']), $o['shipping_state']),
            rk_money_cell($o['subtotal']), rk_money_cell($o['tax_amount']), rk_money_cell($o['total_amount']),
            rk_cell('<div class="rk-row-actions">' . $act . rk_wa_button($o['customer_phone'], 'Namaste ' . $o['customer_name'] . ', thank you for shopping with Clothing Store. Your bill for order ' . $o['order_number'] . ' is ready.') . '</div>', ''),
        ];
    }
    $tables[] = [
        'title' => 'Bills for delivered orders',
        'note' => count($rows) . ' delivered orders' . ($missing ? ', ' . $missing . ' still without a bill' : ', all billed') . '. Bills are GST tax invoices numbered per financial year.',
        'columns' => [['Bill no.'], ['Order'], ['Order date'], ['Customer'], ['State'], ['Taxable', 1], ['GST', 1], ['Bill amount', 1], ['Actions', 0, 'noexport']],
        'rows' => $rows,
        'foot' => $rows ? [rk_cell('Total'), rk_cell(count($rows) . ' bills', count($rows)), rk_cell(''), rk_cell(''), rk_cell(''),
                           rk_money_cell($t['sub']), rk_money_cell($t['tax']), rk_money_cell($t['total']), rk_cell('')] : null,
        'missing' => $missing,
    ];
}

if ($type === 'gst') {
    $st = $pdo->prepare("
        SELECT o.*, i.`invoice_number`
        FROM `orders` o LEFT JOIN `order_invoices` i ON i.`order_id` = o.`id`
        WHERE o.`created_at` BETWEEN :f AND :t AND o.`status` <> 'cancelled'" . rk_report_status_sql($status) . "
        ORDER BY o.`created_at` ASC");
    $st->execute([':f' => $from_dt, ':t' => $to_dt]);
    $rows = [];
    $t = ['taxable' => 0, 'cgst' => 0, 'sgst' => 0, 'igst' => 0, 'total' => 0];
    $by_state = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $o) {
        $buyer = rk_gst_state($o['shipping_state']);
        $intra = $seller_state && $buyer && $seller_state[1] === $buyer[1];
        $tax   = (float)$o['tax_amount'];
        $rate  = (float)$o['subtotal'] > 0 ? round($tax / (float)$o['subtotal'] * 100, 2) : 0;
        $cgst  = $intra ? round($tax / 2, 2) : 0;
        $sgst  = $intra ? round($tax - $cgst, 2) : 0;
        $igst  = $intra ? 0 : $tax;
        $pos   = $buyer ? $buyer[0] . ' (' . $buyer[1] . ')' : $o['shipping_state'];

        $t['taxable'] += $o['subtotal']; $t['cgst'] += $cgst; $t['sgst'] += $sgst; $t['igst'] += $igst; $t['total'] += $o['total_amount'];
        $key = $pos . '|' . $rate;
        if (!isset($by_state[$key])) {
            $by_state[$key] = ['pos' => $pos, 'rate' => $rate, 'n' => 0, 'taxable' => 0, 'cgst' => 0, 'sgst' => 0, 'igst' => 0];
        }
        $by_state[$key]['n']++; $by_state[$key]['taxable'] += $o['subtotal'];
        $by_state[$key]['cgst'] += $cgst; $by_state[$key]['sgst'] += $sgst; $by_state[$key]['igst'] += $igst;

        $rows[] = [
            rk_cell(date('d M Y', strtotime($o['created_at'])), date('d-m-Y', strtotime($o['created_at']))),
            rk_cell($o['invoice_number'] ? $h($o['invoice_number']) : '<span class="rk-muted">Not billed</span>', $o['invoice_number'] ?: 'Not billed'),
            rk_cell('#' . $h($o['order_number']), $o['order_number']),
            rk_cell($h($o['customer_name']), $o['customer_name']),
            rk_cell($h($pos), $pos),
            rk_money_cell($o['subtotal']),
            rk_cell(rtrim(rtrim(number_format($rate, 2), '0'), '.') . '%', $rate, true),
            rk_money_cell($cgst), rk_money_cell($sgst), rk_money_cell($igst), rk_money_cell($tax), rk_money_cell($o['total_amount']),
        ];
    }
    $tax_total = $t['cgst'] + $t['sgst'] + $t['igst'];
    $tables[] = [
        'title' => 'GST register (' . $status_options[$status] . ')', 'sheet' => 'GST register',
        'note' => 'Seller state: ' . ($seller_state ? $seller_state[0] . ' (' . $seller_state[1] . ')' : 'not set in Invoice & GST settings')
                  . '. Same-state orders are split CGST + SGST; other states are IGST. Cancelled orders are excluded.',
        'columns' => [['Date'], ['Bill no.'], ['Order'], ['Customer'], ['Place of supply'], ['Taxable value', 1], ['Rate', 1], ['CGST', 1], ['SGST', 1], ['IGST', 1], ['Total tax', 1], ['Invoice value', 1]],
        'rows' => $rows,
        'foot' => $rows ? [rk_cell('Total'), rk_cell(''), rk_cell(count($rows) . ' orders', count($rows)), rk_cell(''), rk_cell(''), rk_money_cell($t['taxable']), rk_cell(''),
                           rk_money_cell($t['cgst']), rk_money_cell($t['sgst']), rk_money_cell($t['igst']), rk_money_cell($tax_total), rk_money_cell($t['total'])] : null,
    ];

    ksort($by_state);
    $rows = [];
    foreach ($by_state as $b) {
        $rows[] = [rk_cell($h($b['pos']), $b['pos']), rk_cell(rtrim(rtrim(number_format($b['rate'], 2), '0'), '.') . '%', $b['rate'], true), rk_int_cell($b['n']),
                   rk_money_cell($b['taxable']), rk_money_cell($b['cgst']), rk_money_cell($b['sgst']), rk_money_cell($b['igst']),
                   rk_money_cell($b['cgst'] + $b['sgst'] + $b['igst'])];
    }
    $tables[] = [
        'title' => 'State-wise summary (for GSTR-1, B2C)', 'sheet' => 'GSTR-1 state summary', 'note' => 'Taxable value and tax by place of supply and rate.',
        'columns' => [['Place of supply'], ['Rate', 1], ['Orders', 1], ['Taxable value', 1], ['CGST', 1], ['SGST', 1], ['IGST', 1], ['Total tax', 1]],
        'rows' => $rows,
        'foot' => $rows ? [rk_cell('Total'), rk_cell(''), rk_int_cell(array_sum(array_column($by_state, 'n'))), rk_money_cell($t['taxable']),
                           rk_money_cell($t['cgst']), rk_money_cell($t['sgst']), rk_money_cell($t['igst']), rk_money_cell($tax_total)] : null,
    ];
}

if ($type === 'customers') {
    $st = $pdo->prepare("
        SELECT c.`id`, c.`full_name`, c.`email`, c.`phone`, c.`city`, c.`status`, c.`created_at`,
               COUNT(o.`id`) AS orders,
               COALESCE(SUM(o.`status` = 'delivered'), 0) AS delivered,
               COALESCE(SUM(o.`status` IN ('placed','pending','confirmed','processing','ready_to_ship','shipped','other')), 0) AS open_orders,
               COALESCE(SUM(o.`status` IN ('cancelled','rto')), 0) AS cancelled,
               COALESCE(SUM(CASE WHEN o.`status` NOT IN ('cancelled','rto') THEN o.`total_amount` END), 0) AS spent,
               MAX(o.`created_at`) AS last_order,
               (SELECT COUNT(*) FROM `orders` lo WHERE lo.`customer_id` = c.`id`) AS lifetime
        FROM `customers` c
        LEFT JOIN `orders` o ON o.`customer_id` = c.`id` AND o.`created_at` BETWEEN :f AND :t
        GROUP BY c.`id`
        " . ($buyers_only ? 'HAVING orders > 0' : '') . "
        ORDER BY spent DESC, orders DESC, c.`created_at` DESC");
    $st->execute([':f' => $from_dt, ':t' => $to_dt]);
    $rows = [];
    $t = ['orders' => 0, 'delivered' => 0, 'open' => 0, 'cancelled' => 0, 'spent' => 0];
    $can_customers = rk_admin_can('customers');
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $c) {
        $t['orders'] += $c['orders']; $t['delivered'] += $c['delivered']; $t['open'] += $c['open_orders'];
        $t['cancelled'] += $c['cancelled']; $t['spent'] += $c['spent'];
        $name = $can_customers ? '<a href="customer-profile?id=' . (int)$c['id'] . '" style="color:inherit;"><strong>' . $h($c['full_name']) . '</strong></a>' : '<strong>' . $h($c['full_name']) . '</strong>';
        $rows[] = [
            rk_cell($name . '<span class="rk-sub">' . $h($c['email']) . '</span>', $c['full_name']),
            rk_cell($h($c['email']), $c['email']),
            rk_cell($h($c['phone']), $c['phone']),
            rk_cell($h($c['city'] ?: '-'), $c['city'] ?: ''),
            rk_cell(date('d M Y', strtotime($c['created_at'])), date('d-m-Y', strtotime($c['created_at']))),
            rk_int_cell($c['orders']), rk_int_cell($c['delivered']), rk_int_cell($c['open_orders']), rk_int_cell($c['cancelled']),
            rk_money_cell($c['spent']),
            rk_cell($c['last_order'] ? date('d M Y', strtotime($c['last_order'])) : '<span class="rk-muted">-</span>', $c['last_order'] ? date('d-m-Y', strtotime($c['last_order'])) : ''),
            rk_int_cell($c['lifetime']),
            rk_cell(rk_wa_button($c['phone'], 'Namaste ' . $c['full_name'] . ', greetings from Clothing Store!'), ''),
        ];
    }
    $tables[] = [
        'title' => 'Customer report', 'note' => 'Order counts and spend are for orders placed ' . $period_label . '. "All-time" counts every order ever placed. Spend excludes cancelled orders.',
        'columns' => [['Customer'], ['Email', 0, 'hide'], ['Phone'], ['City'], ['Joined'], ['Orders', 1], ['Delivered', 1], ['Open', 1], ['Cancelled', 1], ['Spent', 1], ['Last order'], ['All-time orders', 1], ['WhatsApp', 0, 'noexport']],
        'rows' => $rows,
        'foot' => $rows ? [rk_cell(count($rows) . ' customers', count($rows)), rk_cell(''), rk_cell(''), rk_cell(''), rk_cell(''), rk_int_cell($t['orders']), rk_int_cell($t['delivered']),
                           rk_int_cell($t['open']), rk_int_cell($t['cancelled']), rk_money_cell($t['spent']), rk_cell(''), rk_cell(''), rk_cell('')] : null,
    ];
}

if ($type === 'products') {
    $st = $pdo->prepare("
        SELECT i.`product_id`, i.`product_title`, MAX(i.`product_sku`) AS sku,
               SUM(i.`quantity`) AS qty, COUNT(DISTINCT o.`id`) AS orders,
               SUM(i.`total_price`) AS revenue, AVG(i.`unit_price`) AS avg_price
        FROM `order_items` i JOIN `orders` o ON o.`id` = i.`order_id`
        WHERE o.`status` <> 'cancelled' AND o.`created_at` BETWEEN :f AND :t
        GROUP BY i.`product_id`, i.`product_title` ORDER BY revenue DESC");
    $st->execute([':f' => $from_dt, ':t' => $to_dt]);
    $list = $st->fetchAll(PDO::FETCH_ASSOC);
    $total_rev = array_sum(array_column($list, 'revenue'));
    $rows = [];
    foreach ($list as $i => $p) {
        $share = $total_rev > 0 ? round($p['revenue'] / $total_rev * 100, 1) : 0;
        $rows[] = [rk_int_cell($i + 1), rk_cell('<strong>' . $h($p['product_title']) . '</strong>', $p['product_title']), rk_cell($h($p['sku']), $p['sku']),
                   rk_int_cell($p['qty']), rk_int_cell($p['orders']), rk_money_cell($p['avg_price']), rk_money_cell($p['revenue']),
                   rk_cell($share . '%', $share, true)];
    }
    $tables[] = [
        'title' => 'Product sales', 'note' => 'Products sold in orders placed ' . $period_label . ' (taxable value, cancelled orders excluded).',
        'columns' => [['#', 1], ['Product'], ['SKU'], ['Pieces sold', 1], ['Orders', 1], ['Avg. price', 1], ['Revenue', 1], ['Share', 1]],
        'rows' => $rows,
        'foot' => $rows ? [rk_cell(''), rk_cell(count($rows) . ' products', count($rows)), rk_cell(''), rk_int_cell(array_sum(array_column($list, 'qty'))), rk_cell(''), rk_cell(''),
                           rk_money_cell($total_rev), rk_cell('100%', 100, true)] : null,
    ];
}

if ($type === 'payments') {
    $st = $pdo->prepare("
        SELECT o.`payment_method` AS m, COUNT(*) AS n,
               SUM(o.`payment_status` = 'paid') AS paid, SUM(o.`payment_status` = 'pending') AS pending,
               SUM(o.`payment_status` IN ('refunded','failed')) AS refunded,
               COALESCE(SUM(CASE WHEN o.`status` <> 'cancelled' THEN o.`total_amount` END), 0) AS value,
               COALESCE(SUM(CASE WHEN o.`payment_status` = 'paid' THEN o.`total_amount` END), 0) AS received,
               COALESCE(SUM(CASE WHEN o.`payment_status` = 'pending' AND o.`status` <> 'cancelled' THEN o.`total_amount` END), 0) AS due
        FROM `orders` o WHERE o.`created_at` BETWEEN :f AND :t GROUP BY o.`payment_method` ORDER BY value DESC");
    $st->execute([':f' => $from_dt, ':t' => $to_dt]);
    $list = $st->fetchAll(PDO::FETCH_ASSOC);
    $rows = [];
    foreach ($list as $p) {
        $rows[] = [rk_cell('<strong>' . $h($p['m']) . '</strong>', $p['m']), rk_int_cell($p['n']), rk_int_cell($p['paid']), rk_int_cell($p['pending']),
                   rk_int_cell($p['refunded']), rk_money_cell($p['value']), rk_money_cell($p['received']), rk_money_cell($p['due'])];
    }
    $sumc = function ($k) use ($list) { return array_sum(array_column($list, $k)); };
    $tables[] = [
        'title' => 'Payments by method', 'note' => '"Still to collect" is pending payment on orders that are not cancelled.',
        'columns' => [['Payment method'], ['Orders', 1], ['Paid', 1], ['Pending', 1], ['Refunded / failed', 1], ['Order value', 1], ['Received', 1], ['Still to collect', 1]],
        'rows' => $rows,
        'foot' => $rows ? [rk_cell('Total'), rk_int_cell($sumc('n')), rk_int_cell($sumc('paid')), rk_int_cell($sumc('pending')), rk_int_cell($sumc('refunded')),
                           rk_money_cell($sumc('value')), rk_money_cell($sumc('received')), rk_money_cell($sumc('due'))] : null,
    ];
}

if ($type === 'locations') {
    $st = $pdo->prepare("
        SELECT o.`shipping_state` AS state, o.`shipping_city` AS city, COUNT(*) AS n,
               SUM(o.`status` = 'delivered') AS delivered, SUM(o.`status` = 'cancelled') AS cancelled,
               COALESCE(SUM(CASE WHEN o.`status` <> 'cancelled' THEN o.`total_amount` END), 0) AS value,
               COUNT(DISTINCT o.`customer_id`) AS buyers
        FROM `orders` o WHERE o.`created_at` BETWEEN :f AND :t
        GROUP BY o.`shipping_state`, o.`shipping_city` ORDER BY value DESC");
    $st->execute([':f' => $from_dt, ':t' => $to_dt]);
    $list = $st->fetchAll(PDO::FETCH_ASSOC);
    $rows = [];
    foreach ($list as $l) {
        $rows[] = [rk_cell($h($l['state']), $l['state']), rk_cell($h($l['city']), $l['city']), rk_int_cell($l['n']), rk_int_cell($l['buyers']),
                   rk_int_cell($l['delivered']), rk_int_cell($l['cancelled']), rk_money_cell($l['value'])];
    }
    $sumc = function ($k) use ($list) { return array_sum(array_column($list, $k)); };
    $tables[] = [
        'title' => 'Orders by location', 'note' => 'Where orders are shipped. Value excludes cancelled orders.',
        'columns' => [['State'], ['City'], ['Orders', 1], ['Customers', 1], ['Delivered', 1], ['Cancelled', 1], ['Order value', 1]],
        'rows' => $rows,
        'foot' => $rows ? [rk_cell('Total'), rk_cell(count($rows) . ' places', count($rows)), rk_int_cell($sumc('n')), rk_cell(''), rk_int_cell($sumc('delivered')),
                           rk_int_cell($sumc('cancelled')), rk_money_cell($sumc('value'))] : null,
    ];
}

/* --------------------------------------------------------------------------
   Page
   -------------------------------------------------------------------------- */
$admin_page      = 'reports';
$admin_title     = 'Reports & Bills';
$admin_extra_css = ['assets/css/admin-reports.css'];
$admin_extra_js  = [
    'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js',
    'assets/js/admin-reports.js',
];
$csrf_token = get_csrf_token();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';

$store_name = $settings['legal_name'] ?? 'Clothing Store';
?>

<main class="admin-main">
    <div class="admin-content">

        <div class="admin-page-header">
            <div class="admin-page-header__left">
                <div class="admin-breadcrumb-strip">
                    <a href="./" class="admin-back-link"><i class="bi bi-house"></i> Dashboard</a>
                    <span class="admin-breadcrumb-sep">/</span>
                    <span class="admin-breadcrumb-current">Reports &amp; Bills</span>
                </div>
                <h2 class="admin-page-header__title">Reports &amp; Bills</h2>
                <p class="admin-page-header__subtitle">Pick a report and a date range, then download it as Excel or PDF, or print it.</p>
            </div>
        </div>

        <?php if ($flash_msg !== ''): ?>
            <div class="admin-form-alert admin-form-alert--<?php echo $flash_type === 'error' ? 'error' : 'success'; ?>" role="alert">
                <div class="admin-form-alert__icon"><i class="bi bi-<?php echo $flash_type === 'error' ? 'exclamation-circle-fill' : 'check-circle-fill'; ?>"></i></div>
                <div class="admin-form-alert__content"><h4 class="admin-form-alert__title"><?php echo $h($flash_msg); ?></h4></div>
            </div>
        <?php endif; ?>

        <!-- FILTERS -->
        <form method="GET" action="reports" class="rk-filters">
            <input type="hidden" name="type" value="<?php echo $h($type); ?>">
            <?php if (!in_array($type, ['stock','low-stock'], true)): ?>
            <div class="rk-filters__field">
                <label class="admin-form-label" for="rFrom">From</label>
                <input type="date" id="rFrom" name="from" class="admin-form-input" value="<?php echo $h($from); ?>" max="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="rk-filters__field">
                <label class="admin-form-label" for="rTo">To</label>
                <input type="date" id="rTo" name="to" class="admin-form-input" value="<?php echo $h($to); ?>" max="<?php echo date('Y-m-d'); ?>">
            </div>
            <?php if (in_array($type, ['orders', 'gst'], true)): ?>
                <div class="rk-filters__field">
                    <label class="admin-form-label" for="rStatus">Orders</label>
                    <select id="rStatus" name="status" class="admin-form-select">
                        <?php foreach ($status_options as $k => $label): if ($type === 'gst' && in_array($k, ['cancelled'], true)) { continue; } ?>
                            <option value="<?php echo $h($k); ?>" <?php echo $status === $k ? 'selected' : ''; ?>><?php echo $h($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <?php if ($type === 'customers'): ?>
                <div class="rk-filters__field" style="min-width: 0;">
                    <label class="admin-form-label">&nbsp;</label>
                    <label class="rk-check"><input type="checkbox" name="buyers" value="1" <?php echo $buyers_only ? 'checked' : ''; ?>> Only customers who ordered</label>
                </div>
            <?php endif; ?>
            <button type="submit" class="admin-btn admin-btn--primary"><i class="bi bi-funnel"></i> <span>Show report</span></button>
            <div class="rk-quick" aria-label="Quick date ranges">
                <?php foreach ($quick as $label => $r): ?>
                    <a href="<?php echo $h($link(['from' => $r[0], 'to' => $r[1]])); ?>" class="<?php echo $from === $r[0] && $to === $r[1] ? 'is-active' : ''; ?>"><?php echo $h($label); ?></a>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
                <span class="rk-muted">Current inventory snapshot · <?php echo $h(date('d M Y H:i')); ?></span>
            <?php endif; ?>
            <span class="rk-filters__spacer"></span>
            <div class="rk-export">
                <button type="button" class="admin-btn rk-export__excel" data-rk-export="xlsx"><i class="bi bi-file-earmark-excel"></i> Excel</button>
                <button type="button" class="admin-btn rk-export__pdf" data-rk-export="pdf"><i class="bi bi-file-earmark-pdf"></i> PDF</button>
                <button type="button" class="admin-btn admin-btn--secondary" data-rk-export="print"><i class="bi bi-printer"></i> Print</button>
            </div>
        </form>

        <!-- PERIOD SUMMARY -->
        <?php if (!in_array($type, ['stock','low-stock'], true)): ?>
        <div class="admin-metrics-grid rk-metrics">
            <div class="admin-metric-card"><span class="admin-metric-card__label">Orders</span><div class="admin-metric-card__value"><?php echo number_format((int)$S['orders']); ?></div><span class="admin-metric-card__sub"><?php echo $h($period_label); ?></span></div>
            <div class="admin-metric-card"><span class="admin-metric-card__label">Sales</span><div class="admin-metric-card__value"><?php echo $rs0($S['gross']); ?></div><span class="admin-metric-card__sub">Incl. GST, not cancelled</span></div>
            <div class="admin-metric-card"><span class="admin-metric-card__label">Successful</span><div class="admin-metric-card__value"><?php echo number_format((int)$S['delivered']); ?></div><span class="admin-metric-card__sub admin-metric-card__sub--gold"><?php echo $rs0($S['delivered_value']); ?> delivered</span></div>
            <div class="admin-metric-card"><span class="admin-metric-card__label">Pending</span><div class="admin-metric-card__value"><?php echo number_format((int)$S['open_orders']); ?></div><span class="admin-metric-card__sub">Placed, pending, confirmed</span></div>
            <div class="admin-metric-card"><span class="admin-metric-card__label">Shipped</span><div class="admin-metric-card__value"><?php echo number_format((int)$S['shipped']); ?></div><span class="admin-metric-card__sub">On the way</span></div>
            <div class="admin-metric-card"><span class="admin-metric-card__label">Cancelled</span><div class="admin-metric-card__value"><?php echo number_format((int)$S['cancelled']); ?></div><span class="admin-metric-card__sub" style="color: var(--tone-urgent-fg);"><?php echo $rs0($S['cancelled_value']); ?></span></div>
            <div class="admin-metric-card"><span class="admin-metric-card__label">GST collected</span><div class="admin-metric-card__value"><?php echo $rs0($S['gst']); ?></div><span class="admin-metric-card__sub">Not cancelled</span></div>
            <div class="admin-metric-card"><span class="admin-metric-card__label">Avg. order</span><div class="admin-metric-card__value"><?php echo $rs0($aov); ?></div><span class="admin-metric-card__sub"><?php echo number_format($new_customers); ?> new customers</span></div>
        </div>

        <?php endif; ?>
        <?php if ($type === 'gst' && !$seller_state): ?>
            <div class="admin-form-alert admin-form-alert--error" role="alert">
                <div class="admin-form-alert__icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
                <div class="admin-form-alert__content"><h4 class="admin-form-alert__title">Set your state in Invoice &amp; GST settings so CGST/SGST and IGST are split correctly.</h4></div>
            </div>
        <?php endif; ?>

        <?php if ($chart && count($chart['labels']) > 1): ?>
            <div class="admin-table-card rk-report-card rk-chart-card rk-noexport">
                <h3 class="rk-report-card__title" style="margin-bottom: 10px;">Sales trend</h3>
                <div class="rk-chart-wrap"><canvas id="rkSalesChart" aria-label="Daily sales chart" role="img"></canvas></div>
                <script type="application/json" id="rkChartData"><?php echo json_encode($chart, JSON_HEX_TAG); ?></script>
            </div>
        <?php endif; ?>

        <!-- REPORT TABLES -->
        <div id="rkReport"
             data-store="<?php echo $h($store_name); ?>"
             data-title="<?php echo $h($types[$type][0]); ?>"
             data-period="<?php echo $h($period_label); ?>"
             data-file="<?php echo $h('rk-' . $type . '-report_' . $from . '_to_' . $to); ?>">
            <?php foreach ($tables as $ti => $tbl): ?>
                <div class="admin-table-card rk-report-card">
                    <div class="rk-report-card__head">
                        <div>
                            <h3 class="rk-report-card__title"><?php echo $h($tbl['title']); ?></h3>
                            <?php if (!empty($tbl['note'])): ?><p class="rk-report-card__note"><?php echo $h($tbl['note']); ?></p><?php endif; ?>
                        </div>
                        <?php if ($type === 'bills' && !empty($tbl['missing']) && $can_orders): ?>
                            <form method="POST" action="<?php echo $h($link(['type' => 'bills'])); ?>" class="rk-noexport" data-confirm-message="Generate bills for all <?php echo (int)$tbl['missing']; ?> delivered orders without one?">
                                <input type="hidden" name="csrf_token" value="<?php echo $h($csrf_token); ?>">
                                <input type="hidden" name="action" value="generate_all">
                                <button type="submit" class="admin-btn admin-btn--primary"><i class="bi bi-receipt-cutoff"></i> <span>Generate <?php echo (int)$tbl['missing']; ?> missing bill<?php echo $tbl['missing'] > 1 ? 's' : ''; ?></span></button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <?php if (!$tbl['rows']): ?>
                        <div class="admin-table-empty">
                            <div class="admin-table-empty__icon"><i class="bi bi-inbox"></i></div>
                            <h4 class="admin-table-empty__title"><?php echo $h($tbl['empty_title'] ?? 'Nothing in this period'); ?></h4>
                            <p class="admin-table-empty__desc"><?php echo $h($tbl['empty_note'] ?? 'Try a wider date range or another status.'); ?></p>
                        </div>
                    <?php else: ?>
                        <div class="admin-table-responsive">
                            <table class="admin-table rk-report-table js-report-table" data-sheet="<?php echo $h(mb_substr($tbl['sheet'] ?? $tbl['title'], 0, 31)); ?>">
                                <thead>
                                    <tr>
                                        <?php foreach ($tbl['columns'] as $col):
                                            $cls = trim((!empty($col[1]) ? 'rk-num ' : '') . (($col[2] ?? '') === 'noexport' ? 'rk-noexport ' : '') . (($col[2] ?? '') === 'hide' ? 'rk-export-only' : '')); ?>
                                            <th class="<?php echo $cls; ?>"><?php echo $h($col[0]); ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tbl['rows'] as $row): ?>
                                        <tr>
                                            <?php foreach ($row as $ci => $cell):
                                                $col = $tbl['columns'][$ci];
                                                $cls = trim(($cell['num'] ? 'rk-num ' : '') . (($col[2] ?? '') === 'noexport' ? 'rk-noexport ' : '') . (($col[2] ?? '') === 'hide' ? 'rk-export-only' : '')); ?>
                                                <td class="<?php echo $cls; ?>" data-x="<?php echo $h(is_float($cell['value']) || is_int($cell['value']) ? $cell['value'] : (string)$cell['value']); ?>"<?php echo is_float($cell['value']) || is_int($cell['value']) ? ' data-n="1"' : ''; ?>><?php echo $cell['html']; ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <?php if (!empty($tbl['foot'])): ?>
                                    <tfoot>
                                        <tr>
                                            <?php foreach ($tbl['foot'] as $ci => $cell):
                                                $col = $tbl['columns'][$ci];
                                                $cls = trim(($cell['num'] ? 'rk-num ' : '') . (($col[2] ?? '') === 'noexport' ? 'rk-noexport ' : '') . (($col[2] ?? '') === 'hide' ? 'rk-export-only' : '')); ?>
                                                <td class="<?php echo $cls; ?>" data-x="<?php echo $h(is_float($cell['value']) || is_int($cell['value']) ? $cell['value'] : (string)$cell['value']); ?>"<?php echo is_float($cell['value']) || is_int($cell['value']) ? ' data-n="1"' : ''; ?>><?php echo $cell['html']; ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    </tfoot>
                                <?php endif; ?>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
