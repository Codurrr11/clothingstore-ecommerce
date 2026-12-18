<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/includes/cashfree.php';
function check($condition, $message) { if (!$condition) throw new RuntimeException($message); echo "PASS: $message\n"; }
$secret = 'test-only-not-a-real-key';
$raw = '{"amount":100.00}';
$ts = '1700000000123';
$sig = base64_encode(hash_hmac('sha256', $ts . $raw, $secret, true));
check(rk_cf_valid_signature($secret, $ts, $raw, $sig), 'Valid webhook accepted');
check(!rk_cf_valid_signature($secret, $ts, $raw . ' ', $sig), 'Tampered raw webhook rejected');
check(!rk_cf_valid_signature('', $ts, $raw, $sig), 'Missing secret rejected');
$encrypted = rk_cf_encrypt($secret);
check($encrypted !== $secret && rk_cf_decrypt($encrypted) === $secret, 'Credential encryption round trip');
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
// This test never opens the configured application database or MySQL.
$pdo->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY,order_number TEXT,customer_id INTEGER,customer_name TEXT,customer_email TEXT,customer_phone TEXT,shipping_street TEXT,shipping_city TEXT,shipping_state TEXT,shipping_pincode TEXT,total_amount NUMERIC,status TEXT,payment_method TEXT,payment_status TEXT DEFAULT "pending")');
$pdo->exec('CREATE TABLE cashfree_orders (order_id INTEGER PRIMARY KEY,attempt_key TEXT UNIQUE,mode TEXT,cart_snapshot TEXT,payment_session_id TEXT)');
$pdo->exec('CREATE TABLE customer_cart (id INTEGER PRIMARY KEY,customer_id INTEGER,product_id INTEGER,quantity INTEGER,color TEXT,blouse TEXT,updated_at TEXT DEFAULT "2026-01-01 00:00:00")');
$pdo->exec("INSERT INTO orders (id,order_number,customer_id,customer_name,customer_email,customer_phone,shipping_street,shipping_city,shipping_state,shipping_pincode,total_amount,status,payment_method) VALUES (1,'RK-CF-TEST',7,'Test','test@example.com','9999999999','Test','Test','Test','500001',105,'pending','Cashfree')");
$pdo->exec("INSERT INTO customer_cart (id,customer_id,product_id,quantity,color,blouse) VALUES (1,7,1,1,'Red','Test'),(2,7,2,2,'Blue','Test'),(3,7,3,1,'Green','Test')");
$snapshot = $pdo->query('SELECT * FROM customer_cart WHERE id IN (1,2)')->fetchAll(PDO::FETCH_ASSOC);
$pdo->prepare("INSERT INTO cashfree_orders (order_id,attempt_key,mode,cart_snapshot) VALUES (1,?,'sandbox',?)")->execute([str_repeat('a',64),json_encode($snapshot)]);
$pdo->exec('UPDATE customer_cart SET quantity=3 WHERE id=2');
$remote = ['order_id'=>'RK-CF-TEST','order_amount'=>105,'order_currency'=>'INR','order_status'=>'ACTIVE'];
check(!rk_cf_verify($pdo,1,static function () use ($remote) { return $remote; }), 'Unpaid gateway order stays pending');
check($pdo->query('SELECT COUNT(*) FROM customer_cart')->fetchColumn() == 3, 'Unpaid attempt keeps cart');
$remote['order_status']='PAID';
$remote['order_amount']=1;
$rejected=false;
try { rk_cf_verify($pdo,1,static function () use ($remote) { return $remote; }); } catch (RuntimeException $e) { $rejected=true; }
check($rejected && $pdo->query('SELECT payment_status FROM orders WHERE id=1')->fetchColumn()==='pending', 'Mismatched amount cannot mark order paid');
$remote['order_amount']=105;
check(rk_cf_verify($pdo,1,static function () use ($remote) { return $remote; }), 'Verified payment accepted');
check($pdo->query('SELECT payment_status FROM orders WHERE id=1')->fetchColumn()==='paid', 'Payment stored as paid');
check($pdo->query('SELECT status FROM orders WHERE id=1')->fetchColumn()==='confirmed', 'Paid pending order confirmed');
check($pdo->query('SELECT id FROM customer_cart ORDER BY id')->fetchAll(PDO::FETCH_COLUMN)===[2,3], 'Only unchanged purchased cart lines removed');
$pdo->exec("INSERT INTO customer_cart (id,customer_id,product_id,quantity) VALUES (1,7,1,1)");
rk_cf_verify($pdo,1,static function () use ($remote) { return $remote; });
check($pdo->query('SELECT COUNT(*) FROM customer_cart')->fetchColumn()==3, 'Duplicate success does not clear a new cart');
$remote['order_status']='ACTIVE';
rk_cf_verify($pdo,1,static function () use ($remote) { return $remote; });
check($pdo->query('SELECT payment_status FROM orders WHERE id=1')->fetchColumn()==='paid', 'Late unpaid event cannot downgrade paid state');
$duplicate=false;
try { $pdo->prepare("INSERT INTO cashfree_orders (order_id,attempt_key,mode,cart_snapshot) VALUES (2,?,'sandbox','[]')")->execute([str_repeat('a',64)]); } catch (PDOException $e) { $duplicate=true; }
check($duplicate, 'Duplicate checkout attempt blocked by unique key');
$remote['order_id']='ANOTHER-ORDER';
check(!rk_cf_matches(['order_number'=>'RK-CF-TEST','total_amount'=>105],$remote),'Wrong order identity rejected');
$remote['order_id']='RK-CF-TEST'; $remote['order_currency']='USD';
check(!rk_cf_matches(['order_number'=>'RK-CF-TEST','total_amount'=>105],$remote),'Wrong currency rejected');
echo "All Cashfree checks passed; no real gateway request or charge was made.\n";
