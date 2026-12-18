<?php
/**
 * RK ADMIN — WALLET: add or deduct store credit for one customer.
 * Balances and the full transaction history live on each customer's profile.
 */
require_once __DIR__.'/includes/auth.php';require_admin_login();
require_once __DIR__.'/../includes/wallet.php';
$p=get_db_connection();$error='';
if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
 try{
 if(!verify_csrf_token($_POST['csrf_token']??''))throw new RuntimeException('Session expired. Reload this page.');
 $cid=(int)($_POST['customer_id']??0);$raw=trim($_POST['amount']??'');$note=trim($_POST['note']??'');$key=$_POST['request_key']??'';
 $deduct=($_POST['direction']??'add')==='deduct';
 if($cid<=0)throw new RuntimeException('Search and select a customer first.');
 if(!preg_match('/^\d{1,7}(\.\d{1,2})?$/',$raw)||!preg_match('/^[a-f0-9]{32}$/',$key)||$note===''||strlen($note)>255)throw new RuntimeException('Enter a positive amount and a reason (up to 255 characters).');
 $amount=(int)round((float)$raw*100);if($amount<=0||$amount>100000000)throw new RuntimeException('Amount must be between Rs 0.01 and Rs 10,00,000.');
 $p->beginTransaction();$q=$p->prepare("SELECT id FROM customers WHERE id=? AND status='active' FOR UPDATE");$q->execute([$cid]);if(!$q->fetchColumn())throw new RuntimeException('Select an active customer.');
 // A deduction can take the balance down to zero, never below it
 if($deduct){$bal=rk_wallet_balance($p,$cid,true);if($amount>$bal)throw new RuntimeException('Cannot deduct Rs '.rk_wallet_money($amount).': the available balance is only Rs '.rk_wallet_money($bal).'.');}
 rk_wallet_move($p,$cid,$deduct?-$amount:$amount,$deduct?'admin_debit':'admin_credit','admin:'.$key,$note,null,(int)$_SESSION['admin_user_id']);$p->commit();
 header('Location: wallet?customer_id='.$cid.($deduct?'&debited=':'&credited=').(int)$amount);exit;
 }catch(Throwable $e){if($p->inTransaction())$p->rollBack();$error=$e instanceof RuntimeException?$e->getMessage():'Unable to update the wallet.';}
}
$cid=(int)($_POST['customer_id']??($_GET['customer_id']??0));
$customers=$p->query("SELECT c.id,c.full_name AS name,c.email,c.phone,COALESCE(w.balance_paise,0) balance_paise FROM customers c LEFT JOIN wallet_accounts w ON w.customer_id=c.id WHERE c.status='active' ORDER BY c.full_name")->fetchAll(PDO::FETCH_ASSOC);
$picker=array_map(function($c){return ['id'=>(int)$c['id'],'name'=>$c['name'],'email'=>$c['email'],'phone'=>(string)$c['phone'],'balance'=>rk_wallet_money((int)$c['balance_paise'])];},$customers);
$selected=null;foreach($picker as $c){if($c['id']===$cid)$selected=$c;}
$done=isset($_GET['credited'])?'credited':(isset($_GET['debited'])?'debited':'');
$admin_title='Customer Wallets';$admin_subtitle='Add or deduct store credit';$admin_page='wallet';include __DIR__.'/includes/header.php';
?>
<main class="admin-main"><div class="admin-content">
<div class="admin-page-header"><div class="admin-page-header__left">
<h2 class="admin-page-header__title">Customer Wallet</h2>
<p class="admin-page-header__subtitle">Add or deduct store credit. Each customer's balance and transactions are on their profile.</p>
</div></div>

<form method="post" class="admin-form-card rk-wallet-form" id="walletForm" autocomplete="off">
<div class="admin-form-card__body">
<input type="hidden" name="csrf_token" value="<?=htmlspecialchars(get_csrf_token())?>"><input type="hidden" name="request_key" value="<?=bin2hex(random_bytes(16))?>">
<input type="hidden" name="customer_id" id="walletCustomerId" value="<?=$selected?(int)$selected['id']:''?>">

<div class="admin-form-group rk-cust-picker">
 <label class="admin-form-label" for="walletCustomerSearch">Customer <span class="req">*</span></label>
 <div class="rk-cust-picker__selected" id="walletCustomerSelected"<?=$selected?'':' hidden'?>>
  <span class="rk-cust-picker__avatar" id="walletCustomerAvatar"><?=$selected?htmlspecialchars(mb_strtoupper(mb_substr($selected['name'],0,1))):''?></span>
  <span class="rk-cust-picker__info"><strong id="walletCustomerName"><?=$selected?htmlspecialchars($selected['name']):''?></strong><small id="walletCustomerMeta"><?=$selected?htmlspecialchars(trim($selected['phone'].' · '.$selected['email'],' ·')):''?></small></span>
  <span class="rk-cust-picker__bal">Balance<strong id="walletCustomerBalance">₹<?=$selected?$selected['balance']:'0.00'?></strong></span>
  <a class="rk-cust-picker__link" id="walletCustomerProfile" href="customer-profile?id=<?=$selected?(int)$selected['id']:0?>#wallet" title="Balance and transactions">History</a>
  <button type="button" class="rk-cust-picker__clear" id="walletCustomerClear" aria-label="Change customer">&times;</button>
 </div>
 <div class="rk-cust-picker__search" id="walletCustomerSearchWrap"<?=$selected?' hidden':''?>>
  <i class="bi bi-search" aria-hidden="true"></i>
  <input type="search" class="admin-form-input" id="walletCustomerSearch" placeholder="Search by name, mobile number or email" aria-autocomplete="list" aria-controls="walletCustomerList">
  <ul class="rk-cust-picker__list" id="walletCustomerList" role="listbox" hidden></ul>
 </div>
</div>

<div class="admin-form-group">
 <span class="admin-form-label">Action</span>
 <div class="rk-wallet-toggle" role="radiogroup" aria-label="Action">
  <label class="rk-wallet-toggle__opt rk-wallet-toggle__opt--add"><input type="radio" name="direction" value="add" <?=($_POST['direction']??'add')!=='deduct'?'checked':''?>><span><i class="bi bi-plus-circle"></i> Add funds</span></label>
  <label class="rk-wallet-toggle__opt rk-wallet-toggle__opt--deduct"><input type="radio" name="direction" value="deduct" <?=($_POST['direction']??'')==='deduct'?'checked':''?>><span><i class="bi bi-dash-circle"></i> Deduct funds</span></label>
 </div>
</div>

<div class="admin-form-grid-2">
 <div class="admin-form-group"><label class="admin-form-label" for="walletAmount">Amount (₹) <span class="req">*</span></label>
  <input class="admin-form-input" id="walletAmount" type="number" name="amount" min="0.01" max="1000000" step="0.01" required value="<?=$error?htmlspecialchars($_POST['amount']??''):''?>"></div>
 <div class="admin-form-group"><label class="admin-form-label" for="walletNote">Reason / reference <span class="req">*</span></label>
  <input class="admin-form-input" id="walletNote" name="note" maxlength="255" required placeholder="e.g. Store credit, correction, refund reference" value="<?=$error?htmlspecialchars($_POST['note']??''):''?>"></div>
</div>

<button class="admin-btn admin-btn--primary" id="walletSubmit"><?=($_POST['direction']??'')==='deduct'?'Deduct funds':'Add funds'?></button>
</div>
</form>
</div></main>

<script>
(function(){
 var customers=<?=json_encode($picker,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
 var f=document.getElementById('walletForm'),b=document.getElementById('walletSubmit');
 var idIn=document.getElementById('walletCustomerId'),search=document.getElementById('walletCustomerSearch'),list=document.getElementById('walletCustomerList');
 var wrap=document.getElementById('walletCustomerSearchWrap'),sel=document.getElementById('walletCustomerSelected'),active=-1,shown=[];
 var esc=function(s){return String(s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});};
 var digits=function(s){return String(s).replace(/\D/g,'');};

 // Name, email or any part of the mobile number (spaces and +91 ignored)
 function render(){
  var q=search.value.trim().toLowerCase(),qd=digits(q);
  shown=customers.filter(function(c){
   return !q||c.name.toLowerCase().indexOf(q)>-1||c.email.toLowerCase().indexOf(q)>-1||(qd.length>=3&&digits(c.phone).indexOf(qd)>-1);
  }).slice(0,30);
  active=shown.length?0:-1;
  list.innerHTML=shown.length?shown.map(function(c,i){
   return '<li role="option" data-i="'+i+'"'+(i===active?' class="is-active"':'')+'><span class="rk-cust-picker__avatar">'+esc(c.name.charAt(0).toUpperCase())+'</span>'+
    '<span class="rk-cust-picker__info"><strong>'+esc(c.name)+'</strong><small>'+esc([c.phone,c.email].filter(Boolean).join(' · '))+'</small></span>'+
    '<span class="rk-cust-picker__bal">₹'+esc(c.balance)+'</span></li>';
  }).join(''):'<li class="is-empty">No customer matches "'+esc(search.value)+'"</li>';
  list.hidden=false;
 }
 function choose(c){
  idIn.value=c.id;
  document.getElementById('walletCustomerAvatar').textContent=c.name.charAt(0).toUpperCase();
  document.getElementById('walletCustomerName').textContent=c.name;
  document.getElementById('walletCustomerMeta').textContent=[c.phone,c.email].filter(Boolean).join(' · ');
  document.getElementById('walletCustomerBalance').textContent='₹'+c.balance;
  document.getElementById('walletCustomerProfile').href='customer-profile?id='+c.id+'#wallet';
  sel.hidden=false;wrap.hidden=true;list.hidden=true;search.value='';
  document.getElementById('walletAmount').focus();
 }
 search.addEventListener('input',render);
 search.addEventListener('focus',render);
 search.addEventListener('keydown',function(e){
  if(list.hidden||!shown.length)return;
  if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();active=(active+(e.key==='ArrowDown'?1:shown.length-1))%shown.length;
   list.querySelectorAll('li').forEach(function(li,i){li.classList.toggle('is-active',i===active);if(i===active)li.scrollIntoView({block:'nearest'});});}
  else if(e.key==='Enter'){e.preventDefault();if(active>-1)choose(shown[active]);}
  else if(e.key==='Escape'){list.hidden=true;}
 });
 list.addEventListener('mousedown',function(e){var li=e.target.closest('li[data-i]');if(li){e.preventDefault();choose(shown[+li.getAttribute('data-i')]);}});
 search.addEventListener('blur',function(){setTimeout(function(){list.hidden=true;},120);});
 document.getElementById('walletCustomerClear').addEventListener('click',function(){idIn.value='';sel.hidden=true;wrap.hidden=false;search.focus();});

 // Button text follows the chosen action; a deduction asks for confirmation
 f.querySelectorAll('input[name=direction]').forEach(function(r){r.addEventListener('change',function(){b.textContent=f.direction.value==='deduct'?'Deduct funds':'Add funds';});});
 var ok=false;
 f.addEventListener('submit',function(e){
  if(!idIn.value){e.preventDefault();window.rkSwal({icon:'warning',title:'Select a customer',text:'Search by name, mobile number or email and pick the customer first.'});return;}
  if(f.direction.value!=='deduct'||ok)return;e.preventDefault();
  var name=document.getElementById('walletCustomerName').textContent;
  window.rkSwal({icon:'warning',tone:'danger',title:'Deduct funds?',text:'Rs '+f.amount.value+' will be deducted from '+name+'\'s wallet.',showCancelButton:true,confirmButtonText:'Yes, deduct',cancelButtonText:'Cancel'})
   .then(function(r){if(r.isConfirmed){ok=true;f.requestSubmit(b);}});
 });

 // Result of the last save, shown once the shared SweetAlert helper has loaded
 window.addEventListener('load',function(){
  <?php if($error):?>
  window.rkSwal({icon:'error',title:'Something went wrong',text:<?=json_encode($error,JSON_HEX_TAG|JSON_HEX_AMP)?>});
  <?php elseif($done && $selected):?>
  history.replaceState(null,'','wallet?customer_id=<?=(int)$selected['id']?>');
  window.rkSwal({icon:'success',title:<?=json_encode($done==='credited'?'Funds added':'Funds deducted')?>,
   text:<?=json_encode('Rs '.rk_wallet_money((int)($_GET[$done]??0)).($done==='credited'?' added to ':' deducted from ').$selected['name']."'s wallet. New balance: Rs ".$selected['balance'].'.',JSON_HEX_TAG|JSON_HEX_AMP)?>,
   showCancelButton:true,confirmButtonText:'View in profile',cancelButtonText:'Done'})
   .then(function(r){if(r.isConfirmed)location.href='customer-profile?id=<?=(int)$selected['id']?>#wallet';});
  <?php endif;?>
 });
}());
</script>
<?php include __DIR__.'/includes/footer.php';?>
