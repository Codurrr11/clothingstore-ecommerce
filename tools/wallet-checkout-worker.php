<?php
if(PHP_SAPI!=='cli'||!preg_match('/^rk_wallet_test_[a-f0-9]{12}$/',$argv[1]??''))exit(1);
define('DB_NAME',$argv[1]);$_SERVER['REQUEST_METHOD']='POST';$_SERVER['SERVER_NAME']='localhost';$_SERVER['REMOTE_ADDR']='127.0.0.1';
session_id('wallettest'.bin2hex(random_bytes(8)));session_start();
$nonce=str_repeat($argv[2]==='full'?'a':'b',32);$_SESSION=['customer_logged_in'=>true,'customer_id'=>1,'customer_csrf_token'=>'test-csrf','checkout_nonces'=>[$nonce]];
$_POST=['csrf_token'=>'test-csrf','checkout_nonce'=>$nonce,'use_wallet'=>'1','payment'=>'cod','name'=>'Wallet Test','phone'=>'9999999999','email'=>'test@example.invalid','address'=>'Test street','city'=>'Hyderabad','state'=>'Telangana','pin'=>'500001'];
if($argv[2]==='unavailable')$_POST['payment']='upi';
require __DIR__.'/../ajax-order.php';
