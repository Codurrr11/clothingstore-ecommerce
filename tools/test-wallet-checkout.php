<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../admin/includes/db.php';require __DIR__.'/../includes/wallet.php';
$p=new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME,DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);$db='rk_wallet_test_'.bin2hex(random_bytes(6));$source=DB_NAME;
function check_wallet($x,$msg){if(!$x)throw new RuntimeException($msg);echo "PASS $msg\n";}
try{
 $p->exec("CREATE DATABASE `$db`");
 foreach($p->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t){if(!preg_match('/^[a-zA-Z0-9_]+$/',$t))throw new RuntimeException('Invalid table');$p->exec("CREATE TABLE `$db`.`$t` LIKE `$source`.`$t`");}
 $p->exec("INSERT INTO `$db`.rk_meta SELECT * FROM `$source`.rk_meta");
 $p->exec("INSERT INTO `$db`.cashfree_settings(id) VALUES(1)");
 $p->exec("INSERT INTO `$db`.customers(id,full_name,email,phone,password,status) VALUES(1,'Wallet Test','test@example.invalid','9999999999','unused','active')");
 $p->exec("INSERT INTO `$db`.products(id,title,sku,slug,price,sale_price,stock_status,gst_percent) VALUES(1,'Wallet Test Saree','WT-1','wallet-test-saree',100,NULL,'in_stock',5)");
 $p->exec("INSERT INTO `$db`.customer_cart(customer_id,product_id,quantity) VALUES(1,1,1)");
 $p->exec("INSERT INTO `$db`.wallet_accounts(customer_id,balance_paise) VALUES(1,20000)");
 $run=function($mode)use($db){$pipes=[];$proc=proc_open([PHP_BINARY,'-d','SMTP=127.0.0.1','-d','smtp_port=1',__DIR__.'/wallet-checkout-worker.php',$db,$mode],[1=>['pipe','w'],2=>['pipe','w']],$pipes,dirname(__DIR__));$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);foreach($pipes as $pipe)fclose($pipe);proc_close($proc);$data=json_decode($out,true);if(!$data)throw new RuntimeException('Invalid checkout response: '.substr($out.$err,0,500));return $data;};
 $r=$run('full');check_wallet(!empty($r['success']),'Full-wallet checkout endpoint succeeds');
 $o=$p->query("SELECT * FROM `$db`.orders")->fetch(PDO::FETCH_ASSOC);check_wallet($o['payment_status']==='paid'&&$o['status']==='confirmed'&&(int)$o['wallet_paid_paise']===10500,'Full wallet order paid/confirmed with exact debit');
 check_wallet((int)$p->query("SELECT balance_paise FROM `$db`.wallet_accounts WHERE customer_id=1")->fetchColumn()===9500,'Excess wallet balance remains');
 $r=$run('full');check_wallet(!empty($r['success'])&&(int)$p->query("SELECT COUNT(*) FROM `$db`.orders")->fetchColumn()===1,'Replayed checkout creates no duplicate order');
 check_wallet((int)$p->query("SELECT COUNT(*) FROM `$db`.wallet_ledger")->fetchColumn()===1,'Replayed checkout creates no duplicate debit');
 $p->exec("INSERT INTO `$db`.customer_cart(customer_id,product_id,quantity) VALUES(1,1,1)");
 $r=$run('unavailable');check_wallet(empty($r['success']),'Partial wallet requires available gateway');
 check_wallet((int)$p->query("SELECT balance_paise FROM `$db`.wallet_accounts WHERE customer_id=1")->fetchColumn()===9500,'Unavailable gateway does not debit wallet');
 check_wallet((int)$p->query("SELECT COUNT(*) FROM `$db`.orders")->fetchColumn()===1,'Unavailable gateway creates no unpaid duplicate');
}finally{if(preg_match('/^rk_wallet_test_[a-f0-9]{12}$/',$db))$p->exec("DROP DATABASE `$db`");}
echo "Isolated checkout test database removed. No customer balances or gateway charges changed.\n";
