<?php
if(!function_exists('q')){http_response_code(404);exit;}
function invoiceDesignSetup():void{
 static $ready=false;if($ready)return;q("CREATE TABLE IF NOT EXISTS onb_invoice_designs(id INT AUTO_INCREMENT PRIMARY KEY,document_kind VARCHAR(12) NOT NULL,document_id INT NOT NULL,theme VARCHAR(16) NOT NULL,issuer VARCHAR(150) NOT NULL,address VARCHAR(500) NOT NULL,note VARCHAR(1000) NOT NULL,actor_id INT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX(document_kind,document_id,id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");$ready=true;
}
function invoiceDesignValidate(array $d):array{
 foreach(['theme','issuer','address','note'] as $k)if(!is_string($d[$k]??null))throw new RuntimeException('Invalid design.');
 if(!in_array($d['theme'],['signature','classic','minimal'],true)||trim($d['issuer'])===''||strlen($d['issuer'])>150||strlen($d['address'])>500||strlen($d['note'])>1000)throw new RuntimeException('Invalid invoice design.');
 return $d;
}
function invoiceCents($v):int{
 $s=(string)$v;if(!preg_match('/^(-?)(\d{1,12})(?:\.(\d{1,2}))?$/D',$s,$m))throw new RuntimeException('Invalid recorded amount.');return ($m[1]==='-'?-1:1)*((int)$m[2]*100+(int)str_pad($m[3]??'',2,'0'));
}
function invoiceSummary(int $total,array $entries):array{
 $paid=0;$refund=0;$pending=0;foreach($entries as $e){if($e['type']==='payment')$paid+=(int)$e['amount'];elseif($e['type']==='refund')$refund+=(int)$e['amount'];elseif($e['type']==='pending')$pending+=(int)$e['amount'];}
 $net=$paid-$refund;return ['total'=>$total,'paid'=>$paid,'refund'=>$refund,'net'=>$net,'pending'=>$pending,'balance'=>max(0,$total-$net),'overpaid'=>max(0,$net-$total)];
}
function invoiceRecord(string $kind,int $id,int $uid,bool $admin):?array{
 if(!in_array($kind,['invoice','booking'],true)||$id<1)return null;
 if($kind==='invoice'){
 $r=q('SELECT i.*,u.name,u.email,t.title FROM pay_invoices i JOIN users u ON u.id=i.user_id JOIN trips t ON t.id=i.trip_id WHERE i.id=?'.($admin?'':' AND i.user_id=?'),$admin?[$id]:[$id,$uid])->fetch(PDO::FETCH_ASSOC);if(!$r)return null;
 $entries=[];foreach(q('SELECT amount,status,created_at,verified_at FROM pay_entries WHERE invoice_id=? ORDER BY id',[$id]) as $e)if($e['status']!=='rejected')$entries[]=['type'=>$e['status']==='verified'?'payment':'pending','amount'=>(int)$e['amount'],'date'=>$e['verified_at']??$e['created_at']];
 return ['kind'=>$kind,'id'=>$id,'user_id'=>(int)$r['user_id'],'ref'=>$r['ref'],'name'=>$r['name'],'email'=>$r['email'],'title'=>$r['title'],'created'=>$r['created_at'],'due'=>$r['due_date'],'stage'=>'','entries'=>$entries,'summary'=>invoiceSummary((int)$r['total'],$entries)];
 }
 // The booking ledger is separate from payment-centre invoices. Do not combine balances.
 $r=q('SELECT b.*,u.name,u.email,t.title FROM onb_bookings b JOIN users u ON u.id=b.user_id JOIN trips t ON t.id=b.trip_id WHERE b.id=?'.($admin?'':' AND b.user_id=?'),$admin?[$id]:[$id,$uid])->fetch(PDO::FETCH_ASSOC);if(!$r)return null;
 $entries=[];foreach(q("SELECT amount,kind,created_at FROM onb_booking_money WHERE booking_id=? ORDER BY id",[$id]) as $e)$entries[]=['type'=>$e['kind'],'amount'=>invoiceCents($e['amount']),'date'=>$e['created_at']];
 return ['kind'=>$kind,'id'=>$id,'user_id'=>(int)$r['user_id'],'ref'=>$r['ref'],'name'=>$r['name'],'email'=>$r['email'],'title'=>$r['title'],'created'=>$r['created_at'],'due'=>null,'stage'=>$r['stage'],'entries'=>$entries,'summary'=>invoiceSummary(invoiceCents($r['price']),$entries)];
}
function invoiceDesignLoad(array $r,array $c):array{
 invoiceDesignSetup();$d=q('SELECT theme,issuer,address,note FROM onb_invoice_designs WHERE document_kind=? AND document_id=? ORDER BY id DESC LIMIT 1',[$r['kind'],$r['id']])->fetch(PDO::FETCH_ASSOC);
 return $d?:['theme'=>'signature','issuer'=>'Our Next Boarding','address'=>(string)($c['mail_address']??''),'note'=>''];
}
function invoiceDesignSave(array $r,int $actor,array $d):void{
 invoiceDesignSetup();$d=invoiceDesignValidate($d);q('INSERT INTO onb_invoice_designs(document_kind,document_id,theme,issuer,address,note,actor_id) VALUES(?,?,?,?,?,?,?)',[$r['kind'],$r['id'],$d['theme'],$d['issuer'],$d['address'],$d['note'],$actor]);
}
function invoiceDocument(array $r,array $d,bool $admin):void{
 $s=$r['summary'];$label=$r['kind']==='invoice'?'Invoice':'Booking statement';$status=$r['stage']==='cancelled'?'Cancelled':($r['kind']==='booking'&&$r['stage']==='quote'?'Quotation stage':($s['balance']===0?'Paid':($s['net']>0?'Partially paid':'Outstanding')));
 echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'.h($label.' '.$r['ref']).'</title><link rel="stylesheet" href="invoice-design.css?v=1"><script defer src="invoice-design.js?v=1"></script></head><body class="invoice-page"><div class="invoice-toolbar"><a href="'.($r['kind']==='booking'?'index.php?page=bookings':'payments.php').'">← Back to '.($r['kind']==='booking'?'bookings':'payments').'</a><button type="button" data-invoice-print>Print / Save PDF</button></div><main class="invoice-layout">';
 if($admin){echo '<aside class="invoice-editor"><h2>Document designer</h2><p>Preview and save the appearance. Financial amounts and customer details are read-only from the original record.</p>';form('invoice_design');echo '<input type="hidden" name="kind" value="'.h($r['kind']).'"><input type="hidden" name="id" value="'.(int)$r['id'].'"><label>Template<select name="theme">';foreach(['signature'=>'Signature forest green','classic'=>'Classic ivory','minimal'=>'Minimal black & white'] as $k=>$v)echo '<option value="'.$k.'"'.($d['theme']===$k?' selected':'').'>'.h($v).'</option>';echo '</select></label><label>Issuer display name<input name="issuer" required maxlength="150" value="'.h($d['issuer']).'"></label><label>Business address<textarea name="address" maxlength="500">'.h($d['address']).'</textarea></label><label>Additional note (no changes to payment terms)<textarea name="note" maxlength="1000">'.h($d['note']).'</textarea></label><button>Save design</button></form></aside>';}
 echo '<article class="invoice-paper theme-'.h($d['theme']).'" data-invoice-paper><header class="invoice-head"><div>';if(is_file(__DIR__.'/brand-logo.webp'))echo '<img src="brand-logo.webp" width="150" height="100" alt="Our Next Boarding">';echo '<strong data-invoice-issuer>'.h($d['issuer']).'</strong><p data-invoice-address>'.h($d['address']).'</p><small>info@ournextboarding.com · ournextboarding.com</small></div><div><span>'.h(strtoupper($label)).'</span><h1>'.h($r['ref']).'</h1><span class="invoice-status">'.h($status).'</span></div></header><section class="invoice-parties"><div><small>BILL TO</small><h2>'.h($r['name']).'</h2><p>'.h($r['email']).'</p></div><div><small>RECORD DATE</small><p>'.h(substr($r['created'],0,10)).'</p><small>DUE DATE</small><p>'.h($r['due']??'See booking terms').'</p></div></section><table><thead><tr><th>Description</th><th>Amount (CAD)</th></tr></thead><tbody><tr><td>'.h($r['title']).'<small>Recorded '.($r['kind']==='invoice'?'invoice amount':'booking price').'</small></td><td>'.money($s['total']).'</td></tr></tbody></table><section class="invoice-totals">';
 foreach(['Recorded total'=>'total','Verified payments'=>'paid','Refunds recorded'=>'refund','Net paid'=>'net','Pending reported payments'=>'pending','Outstanding balance'=>'balance','Overpayment / credit'=>'overpaid'] as $label=>$key){if($r['stage']==='cancelled'&&$key==='balance')continue;if(in_array($key,['refund','pending','overpaid'],true)&&$s[$key]===0)continue;echo '<div'.($key==='balance'?' class="invoice-balance"':'').'><span>'.h($label).'</span><strong>'.money($s[$key]).'</strong></div>';}echo '</section>';
 if($r['entries']){echo '<h2>Payment history</h2><table><thead><tr><th>Date</th><th>Type</th><th>Amount (CAD)</th></tr></thead><tbody>';foreach($r['entries'] as $e)echo '<tr><td>'.h(substr($e['date'],0,10)).'</td><td>'.h(ucfirst($e['type'])).'</td><td>'.money($e['amount']).'</td></tr>';echo '</tbody></table>';}
 echo '<section class="invoice-note"><h2>Additional information</h2><p data-invoice-note>'.h($d['note']).'</p><p>'.($r['kind']==='booking'?'Booking statement only. Not a separate invoice or tax invoice. Cancellation and refund terms remain applicable.':'Payment-centre invoice. Taxes are not itemized in the source record; this document does not assert a GST/HST registration or tax breakdown.').'</p><small>Generated from current records. Payment instructions are available through the authenticated payment centre if enabled. Do not pay from an unverified copy.</small></section></article></main></body></html>';
}
