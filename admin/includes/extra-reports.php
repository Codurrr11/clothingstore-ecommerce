<?php
// Included by reports.php; uses the same cells for screen, Excel, PDF and print.
if (!isset($pdo, $tables, $type)) { http_response_code(404); exit; }
if ($type === 'categories') {
    $st = $pdo->prepare("SELECT COALESCE(c.name, 'Uncategorised / removed product') AS category,
        SUM(i.quantity) AS qty, COUNT(DISTINCT o.id) AS orders, SUM(i.total_price) AS revenue
        FROM order_items i JOIN orders o ON o.id=i.order_id
        LEFT JOIN products p ON p.id=i.product_id LEFT JOIN categories c ON c.id=p.category_id
        WHERE o.status <> 'cancelled' AND o.created_at BETWEEN :f AND :t
        GROUP BY c.id,c.name ORDER BY revenue DESC");
    $st->execute([':f'=>$from_dt, ':t'=>$to_dt]); $list=$st->fetchAll(PDO::FETCH_ASSOC);
    $revenue=array_sum(array_column($list,'revenue')); $rows=[];
    foreach ($list as $r) $rows[]=[rk_cell($h($r['category'])),rk_int_cell($r['qty']),rk_int_cell($r['orders']),rk_money_cell($r['revenue']),rk_cell(($revenue ? round($r['revenue']/$revenue*100,1) : 0).'%', $revenue ? round($r['revenue']/$revenue*100,1) : 0,true)];
    $tables[]=['title'=>'Category Wise Sales','note'=>'Item revenue before order tax; cancelled orders excluded. Uses the current product category. Removed products are grouped separately. Orders containing multiple categories count in each category.','columns'=>[['Category'],['Pieces sold',1],['Orders',1],['Revenue',1],['Share',1]],'rows'=>$rows,'foot'=>$rows ? [rk_cell('Total'),rk_int_cell(array_sum(array_column($list,'qty'))),rk_cell(''),rk_money_cell($revenue),rk_cell('100%',100,true)] : null];
}
if (in_array($type,['stock','low-stock'],true)) {
    $where=$type==='low-stock' ? "WHERE p.stock_status='out_of_stock' OR (p.stock_quantity IS NOT NULL AND p.stock_quantity <= p.low_stock_threshold)" : '';
    $list=$pdo->query("SELECT p.id,p.title,p.sku,p.stock_status,p.stock_quantity,p.low_stock_threshold,
        COALESCE(p.sale_price,p.price) AS selling_price, COALESCE(c.name,'Uncategorised') AS category
        FROM products p LEFT JOIN categories c ON c.id=p.category_id $where
        ORDER BY (p.stock_status='out_of_stock') DESC,p.stock_quantity IS NULL,p.stock_quantity,p.title")->fetchAll(PDO::FETCH_ASSOC);
    $rows=[]; $pieces=0; $value=0;
    foreach ($list as $r) {
        $tracked=$r['stock_quantity']!==null;
        $label=$r['stock_status']==='out_of_stock' ? 'Out of stock' : ($tracked && $r['stock_quantity'] <= $r['low_stock_threshold'] ? 'Low stock' : 'In stock');
        $title=$h($r['title']);
        if(rk_admin_can_page('product-form')) $title='<a href="product-form?id='.(int)$r['id'].'">'.$title.'</a>';
        $qty=$tracked ? rk_int_cell($r['stock_quantity']) : rk_cell('Not recorded');
        $valuation=$tracked ? $r['stock_quantity']*$r['selling_price'] : null;
        $pieces += $tracked ? $r['stock_quantity'] : 0; $value += $valuation ?? 0;
        $rows[]=[rk_cell($title,$r['title']),rk_cell($h($r['sku'])),rk_cell($h($r['category'])),rk_cell($label),$qty,rk_int_cell($r['low_stock_threshold']),rk_money_cell($r['selling_price']),$tracked ? rk_money_cell($valuation) : rk_cell('Not recorded')];
    }
    $tables[]=['title'=>$types[$type][0],'note'=>'Current snapshot, independent of the date range. Quantities are manually maintained in Edit Product and are not automatically reduced by checkout. Unknown quantities are excluded from totals. Low stock includes sold-out products and recorded quantities at or below their alert threshold. Value uses the current selling price, not purchase cost.','columns'=>[['Product'],['SKU'],['Category'],['Availability'],['Pieces on hand',1],['Alert threshold',1],['Selling price',1],['Stock value',1]],'rows'=>$rows,'foot'=>$rows ? [rk_cell('Recorded totals'),rk_cell(''),rk_cell(''),rk_cell(''),rk_int_cell($pieces),rk_cell(''),rk_cell(''),rk_money_cell($value)] : null,'empty_title'=>$type==='low-stock' ? 'No recorded low-stock products' : 'No products in the catalogue','empty_note'=>'No sold-out products or recorded quantities below their threshold. Products without quantities cannot be checked for low stock.'];
}
if (in_array($type,['shipping','wallet','preorders'],true)) {
    $condition=$type==='wallet' ? " AND LOWER(o.payment_method) LIKE '%wallet%'" : ($type==='preorders' ? ' AND o.is_preorder=1' : '');
    $st=$pdo->prepare("SELECT o.* FROM orders o WHERE o.created_at BETWEEN :f AND :t $condition ORDER BY o.created_at DESC,o.id DESC");
    $st->execute([':f'=>$from_dt,':t'=>$to_dt]); $list=$st->fetchAll(PDO::FETCH_ASSOC); $rows=[]; $total=0;
    foreach ($list as $r) {
        $number=$h($r['order_number']);
        if($can_orders) $number='<a href="order-details?id='.(int)$r['id'].'">'.$number.'</a>';
        $common=[rk_cell($number,$r['order_number']),rk_cell(date('d M Y',strtotime($r['created_at']))),rk_cell($h($r['customer_name'])),rk_cell($h(ucfirst($r['status'])))];
        if($type==='shipping') {
            $charge=$r['shipping_charge'];
            if($charge!==null && $r['status']!=='cancelled') $total+=$charge;
            $rows[]=array_merge($common,[rk_cell($h($r['shipping_state'])), $charge===null ? rk_cell('Not recorded') : rk_money_cell($charge),rk_cell($h(ucfirst($r['payment_status'])))]);
        } else {
            if($r['status']!=='cancelled') $total+=$r['total_amount'];
            $rows[]=array_merge($common,[rk_cell($h($r['payment_method'])),rk_cell($h(ucfirst($r['payment_status']))),rk_money_cell($r['total_amount'])]);
        }
    }
    $notes=[
        'shipping'=>'Shipping fees charged to customers, not courier costs. Cancelled orders are excluded from the total. Older orders without a separately saved shipping charge show Not recorded. New checkout orders record free shipping as zero.',
        'wallet'=>'Orders whose recorded payment method contains “wallet”. This is a wallet-payment summary; customer balances and the credit/debit ledger are available under Customer Wallets. Cancelled orders are excluded from order value.',
        'preorders'=>'Orders explicitly marked as pre-orders in Order Details. Pending payment or pending fulfilment alone does not classify an order as a pre-order. Cancelled orders are excluded from order value.',
    ];
    $columns=[['Order'],['Date'],['Customer'],['Status']];
    $columns=array_merge($columns,$type==='shipping' ? [['State'],['Shipping charge',1],['Payment status']] : [['Payment method'],['Payment status'],['Order value',1]]);
    $foot=[rk_cell($type==='shipping' ? 'Recorded total (not cancelled)' : 'Total (not cancelled)'),rk_cell(''),rk_cell(''),rk_cell(''),rk_cell(''),$type==='shipping' ? rk_money_cell($total) : rk_cell(''),$type==='shipping' ? rk_cell('') : rk_money_cell($total)];
    $tables[]=['title'=>$types[$type][0],'note'=>$notes[$type],'columns'=>$columns,'rows'=>$rows,'foot'=>$rows ? $foot : null,'empty_title'=>$type==='wallet' ? 'No wallet payments recorded' : ($type==='preorders' ? 'No pre-orders in this period' : 'No orders in this period'),'empty_note'=>$type==='preorders' ? 'Mark an order as a pre-order in Order Details, or choose a wider date range.' : 'Choose a wider date range to check more orders.'];
}
