<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../admin/includes/db.php';require __DIR__.'/../includes/wallet.php';require __DIR__.'/../includes/inventory.php';require __DIR__.'/../includes/cashfree.php';
$p=new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME,DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
function ok($x,$m){if(!$x)throw new RuntimeException($m);echo "PASS $m\n";}
$cid=(int)$p->query("SELECT id FROM customers WHERE status='active' ORDER BY id LIMIT 1")->fetchColumn();if(!$cid)throw new RuntimeException('No active customer for rollback test');
$p->beginTransaction();
try{
 $initial=rk_wallet_balance($p,$cid,true);$prefix='test:'.bin2hex(random_bytes(10));
 rk_wallet_move($p,$cid,50000,'admin_credit',$prefix.'credit','Rollback test');ok(rk_wallet_balance($p,$cid)===$initial+50000,'Admin credit and balance');
 rk_wallet_move($p,$cid,50000,'admin_credit',$prefix.'credit','Rollback test');ok(rk_wallet_balance($p,$cid)===$initial+50000,'Duplicate credit is idempotent');
 $blocked=false;try{rk_wallet_move($p,$cid,-($initial+50001),'order_payment',$prefix.'overdraft','Rollback test');}catch(RuntimeException $e){$blocked=true;}ok($blocked,'Overdraft rejected');
 $p->prepare("INSERT INTO orders(order_number,customer_id,customer_name,customer_email,customer_phone,shipping_street,shipping_city,shipping_state,shipping_pincode,payment_method,payment_status,subtotal,tax_amount,total_amount,status,wallet_paid_paise) VALUES(?,?,'Rollback Test','wallet-test@example.invalid','9999999999','Test','Test','Telangana','500001','Wallet','paid',100,5,105,'confirmed',10500)")->execute(['WT'.bin2hex(random_bytes(6)),$cid]);$oid=(int)$p->lastInsertId();
 rk_wallet_move($p,$cid,-10500,'order_payment','order:'.$oid,'Rollback test',$oid);$after=rk_wallet_balance($p,$cid);ok($after===$initial+39500,'Order debit');
 rk_set_order_status($p,$oid,'cancelled');ok(rk_wallet_balance($p,$cid)===$initial+50000,'Cancellation returns wallet funds');
 rk_set_order_status($p,$oid,'cancelled');ok(rk_wallet_balance($p,$cid)===$initial+50000,'Repeated cancellation cannot refund twice');
 $blocked=false;try{rk_set_order_status($p,$oid,'confirmed');}catch(RkStockException $e){$blocked=true;}ok($blocked,'Refunded wallet order cannot be reopened');
 $s=$p->prepare('SELECT payment_status FROM orders WHERE id=?');$s->execute([$oid]);ok($s->fetchColumn()==='refunded','Full wallet cancellation marks refunded');
 $local=['order_number'=>'TEST-SPLIT','total_amount'=>'105.00','wallet_paid_paise'=>4000];$remote=['order_id'=>'TEST-SPLIT','order_currency'=>'INR','order_amount'=>65];ok(rk_cf_matches($local,$remote),'Gateway verifies only remaining amount');$remote['order_amount']=105;ok(!rk_cf_matches($local,$remote),'Gateway rejects full-total charge for split order');
 $p->rollBack();ok(rk_wallet_balance($p,$cid)===$initial,'All test financial movements rolled back');
}catch(Throwable $e){if($p->inTransaction())$p->rollBack();throw $e;}
