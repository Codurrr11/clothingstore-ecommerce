<?php
require_once __DIR__.'/includes/auth.php';require_customer_login('wallet');require_once __DIR__.'/includes/wallet.php';
$p=get_db_connection();$cid=(int)$_SESSION['customer_id'];$balance=rk_wallet_balance($p,$cid);
$q=$p->prepare('SELECT l.*,o.order_number FROM wallet_ledger l LEFT JOIN orders o ON o.id=l.order_id WHERE l.customer_id=? ORDER BY l.id DESC LIMIT 200');$q->execute([$cid]);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
$page_title='My Wallet | Clothing Store';$page_robots='noindex,nofollow';include __DIR__.'/includes/header.php';
?>
<main class="site-main"><section style="max-width:1000px;margin:40px auto;padding:24px">
<a href="profile">My account</a><h1>My wallet</h1><div style="background:#faf2e5;padding:28px;border-radius:16px;margin:20px 0"><p>Available store credit</p><strong style="font-size:36px">&#8377; <?=rk_wallet_money($balance)?></strong><p>Use your wallet at checkout. If it covers the full total, your order is paid immediately. Pay any remaining amount securely through Cashfree.</p><a href="shop" class="btn btn-dark">Shop sarees</a></div>
<h2>Transaction history</h2><?php if(!$rows):?><p>No wallet transactions yet. Store credit added by the admin will appear here.</p><?php else:?><div style="overflow:auto"><table class="table"><thead><tr><th>Date</th><th>Details</th><th>Credit / debit</th><th>Balance after</th><th>Order</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=htmlspecialchars($r['created_at'])?></td><td><?=htmlspecialchars($r['note'])?></td><td style="color:<?=(int)$r['amount_paise']<0?'#b91c1c':'#047857'?>;white-space:nowrap"><?=(int)$r['amount_paise']<0?'&minus;':'+'?> &#8377; <?=rk_wallet_money(abs((int)$r['amount_paise']))?></td><td>&#8377; <?=rk_wallet_money((int)$r['balance_paise'])?></td><td><?=htmlspecialchars($r['order_number']??'—')?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section></main>
<?php include __DIR__.'/includes/footer.php';?>
