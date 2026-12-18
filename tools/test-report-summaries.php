<?php
// Local integration checks; fixture changes are always rolled back.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../admin/includes/auth.php';
require __DIR__.'/../admin/includes/report-cells.php';
$pdo=get_db_connection();
function check_report($ok,$message) { if(!$ok) throw new RuntimeException($message); }
function build_report($pdo,$type) {
    $tables=[]; $types=[$type=>[$type]]; $from_dt='2000-01-01 00:00:00'; $to_dt='2100-01-01 23:59:59'; $can_orders=false;
    $h=fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');
    require __DIR__.'/../admin/includes/extra-reports.php';
    foreach($tables as $table) {
        foreach($table['rows'] as $row) check_report(count($row)===count($table['columns']), 'Row/column mismatch: '.$type);
        if($table['foot']) check_report(count($table['foot'])===count($table['columns']), 'Footer mismatch: '.$type);
    }
    return $tables[0];
}
$products=$pdo->query('SELECT id,sku FROM products ORDER BY id LIMIT 3')->fetchAll(PDO::FETCH_ASSOC);
$orders=$pdo->query('SELECT id,order_number FROM orders ORDER BY id LIMIT 2')->fetchAll(PDO::FETCH_ASSOC);
check_report(count($products)===3 && count($orders)===2,'Need three products and two orders for local checks');
$pdo->beginTransaction();
try {
    $update=$pdo->prepare('UPDATE products SET stock_quantity=?,low_stock_threshold=5,stock_status=? WHERE id=?');
    $update->execute([2,'in_stock',$products[0]['id']]);
    $update->execute([null,'in_stock',$products[1]['id']]);
    $update->execute([0,'out_of_stock',$products[2]['id']]);
    $low=build_report($pdo,'low-stock'); $skus=array_column(array_column($low['rows'],1),'value');
    check_report(in_array($products[0]['sku'],$skus,true),'Low quantity missing');
    check_report(!in_array($products[1]['sku'],$skus,true),'Unknown quantity falsely low');
    check_report(in_array($products[2]['sku'],$skus,true),'Sold-out missing');
    $pdo->prepare("UPDATE orders SET is_preorder=1,payment_method='Wallet',payment_status='paid',shipping_charge=123.45,status='confirmed' WHERE id=?")->execute([$orders[0]['id']]);
    $pdo->prepare("UPDATE orders SET is_preorder=0,payment_method='Wallet',shipping_charge=999.00,status='cancelled' WHERE id=?")->execute([$orders[1]['id']]);
    $pre=build_report($pdo,'preorders'); $numbers=array_column(array_column($pre['rows'],0),'value');
    check_report(in_array($orders[0]['order_number'],$numbers,true),'Explicit pre-order missing');
    check_report(!in_array($orders[1]['order_number'],$numbers,true),'Normal order treated as pre-order');
    $wallet=build_report($pdo,'wallet');
    check_report(in_array($orders[0]['order_number'],array_column(array_column($wallet['rows'],0),'value'),true),'Wallet payment missing');
    $expected=(float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE LOWER(payment_method) LIKE '%wallet%' AND status<>'cancelled' AND created_at BETWEEN '2000-01-01' AND '2100-01-01'")->fetchColumn();
    check_report(abs($wallet['foot'][6]['value']-$expected)<0.001,'Wallet order value includes cancellations');
    $expected=(float)$pdo->query("SELECT COALESCE(SUM(shipping_charge),0) FROM orders WHERE status<>'cancelled' AND created_at BETWEEN '2000-01-01' AND '2100-01-01'")->fetchColumn();
    $shipping=build_report($pdo,'shipping'); check_report(abs($shipping['foot'][5]['value']-$expected)<0.001,'Cancelled shipping included');
    $category=build_report($pdo,'categories');
    $expected=(float)$pdo->query("SELECT COALESCE(SUM(i.total_price),0) FROM order_items i JOIN orders o ON o.id=i.order_id WHERE o.status<>'cancelled' AND o.created_at BETWEEN '2000-01-01' AND '2100-01-01'")->fetchColumn();
    check_report(abs(($category['foot'][3]['value'] ?? 0)-$expected)<0.001,'Category totals differ from item revenue');
    build_report($pdo,'stock');
    echo "PASS: six reports; low/unknown/sold-out stock; explicit pre-orders; wallet filtering; cancelled shipping excluded; category totals; export column counts. Fixtures rolled back.\n";
} finally { $pdo->rollBack(); }
