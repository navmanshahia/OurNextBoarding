<?php
declare(strict_types=1);
if(!function_exists('q')){http_response_code(404);exit;}
function planSetup():void{
 q("CREATE TABLE IF NOT EXISTS onb_plan_requests (lead_id INT PRIMARY KEY,ref VARCHAR(40) NOT NULL UNIQUE,request_key CHAR(64) NOT NULL UNIQUE,preferences TEXT NOT NULL,customer_mail TINYINT NOT NULL DEFAULT 0,admin_mail TINYINT NOT NULL DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(lead_id) REFERENCES enquiries(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 q("CREATE TABLE IF NOT EXISTS onb_plan_quotes (id INT AUTO_INCREMENT PRIMARY KEY,lead_id INT NOT NULL,version INT NOT NULL,details TEXT NOT NULL,total_cents BIGINT NOT NULL,deposit_cents BIGINT NOT NULL,expires DATE NOT NULL,status VARCHAR(24) NOT NULL DEFAULT 'draft',token_hash CHAR(64) NULL UNIQUE,mail_ok TINYINT NOT NULL DEFAULT 0,viewed_at DATETIME NULL,response TEXT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE(lead_id,version), FOREIGN KEY(lead_id) REFERENCES onb_plan_requests(lead_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function planServices():array{return ['Flights','Hotels','Airport transfers','Car rentals','Local transportation','Sightseeing','Activities','Visa assistance','International eSIM','Travel insurance assistance'];}
function planText(string $k,int $max,bool $required=false):string{
 $raw=$_POST[$k]??'';if(!is_string($raw))throw new RuntimeException('Invalid form field.');
 $v=trim($raw);if(!preg_match('//u',$v)||strlen($v)>$max||($required&&$v===''))throw new RuntimeException('Please check '.str_replace('_',' ',$k).'.');return $v;
}
function planChoice(string $k,array $choices):string{$v=planText($k,100,true);if(!in_array($v,$choices,true))throw new RuntimeException('Invalid '.str_replace('_',' ',$k).'.');return $v;}
function planInt(string $k,int $min,int $max):int{$v=filter_var(planText($k,12,true),FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]);if($v===false)throw new RuntimeException('Invalid '.str_replace('_',' ',$k).'.');return $v;}
function planDate(string $k,bool $required=false):string{$v=planText($k,10,$required);if($v!==''&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v)||!checkdate((int)substr($v,5,2),(int)substr($v,8,2),(int)substr($v,0,4))))throw new RuntimeException('Invalid date.');return $v;}
function planMoney(string $v):int{if(!preg_match('/^\d{1,7}(?:\.\d{1,2})?$/D',$v))throw new RuntimeException('Use non-negative CAD amounts with up to two decimal places.');$a=explode('.',$v);return (int)$a[0]*100+(int)str_pad($a[1]??'',2,'0');}
function planAmount(int $c):string{return 'CAD $'.number_format($c/100,2);}
function planPreferences():array{
 $d=[];$d['destination']=planText('destination',300);$d['flexible_destination']=planText('flexible_destination',1)==='1';
 if(!$d['flexible_destination']&&$d['destination']==='')throw new RuntimeException('Enter a destination or choose flexible destination.');
 $d['departure']=planText('departure',120,true);$d['start']=planDate('start');$d['end']=planDate('end');$d['flexible_dates']=planText('flexible_dates',1)==='1';
 if(!$d['flexible_dates']&&(!$d['start']||!$d['end']))throw new RuntimeException('Enter both travel dates or select flexible dates.');
 if(($d['start']&&$d['start']<date('Y-m-d'))||($d['end']&&$d['end']<date('Y-m-d'))||($d['start']&&$d['end']&&$d['end']<$d['start']))throw new RuntimeException('Enter valid future travel dates.');
 $d['duration']=planInt('duration',1,365);$d['adults']=planInt('adults',1,99);$d['children']=planInt('children',0,99);
 $d['group']=planChoice('group',['Solo','Couple','Family','Friends','Private group']);$d['style']=planChoice('style',['Guided group tour','Independent self-guided trip']);
 $d['currency']=planChoice('currency',['CAD','USD','EUR','GBP']);$d['budget_type']=planChoice('budget_type',['Per traveller','Total group']);
 $d['min_budget']=planInt('min_budget',0,10000000);$d['max_budget']=planInt('max_budget',1,10000000);
 if($d['max_budget']<$d['min_budget'])throw new RuntimeException('Maximum budget must be at least the minimum.');
 $d['comfort']=planChoice('comfort',['Budget','Comfort','Premium','Luxury']);
 $s=$_POST['services']??[];if(!is_array($s)||count($s)>count(planServices()))throw new RuntimeException('Invalid services.');foreach($s as $v)if(!is_string($v)||!in_array($v,planServices(),true))throw new RuntimeException('Invalid service.');$d['services']=array_values(array_unique($s));
 foreach(['accommodation','meals','requirements','notes'] as $k)$d[$k]=planText($k,500);
 $d['phone']=planText('phone',60,true);$d['contact']=planChoice('contact',['Email','Phone']);
 if(planText('privacy',1)!=='1')throw new RuntimeException('Privacy acknowledgement is required.');
 $d['marketing']=planText('marketing',1)==='1';return $d;
}
function planSummary(array $d):string{
 $lines=[];foreach($d as $k=>$v){if($k==='marketing')continue;$lines[]=ucfirst(str_replace('_',' ',$k)).': '.(is_array($v)?implode(', ',$v):(is_bool($v)?($v?'Yes':'No'):$v));}return implode("\n",$lines);
}
function planSelect(string $k,string $label,array $opts):void{
 echo '<label>'.h($label).'<select name="'.h($k).'">';foreach($opts as $v)echo '<option'.((isset($_POST[$k])&&$_POST[$k]===$v)?' selected':'').'>'.h($v).'</option>';echo '</select></label>';
}
function planField(string $k,string $label,string $default='',string $type='text',bool $required=true,string $attrs=''):void{
 $v=$_POST[$k]??$default;if(!is_string($v))$v=$default;
 echo '<label>'.h($label).'<input name="'.h($k).'" type="'.h($type).'" value="'.h($v).'" '.($required?'required ':'').$attrs.'></label>';
}
function planCheck(string $k,string $label):void{echo '<label class="plan-check"><input type="checkbox" name="'.h($k).'" value="1" '.(($_POST[$k]??'')==='1'?'checked':'').'> '.h($label).'</label>';}
function planHero():void{echo '<section class="plan-hero"><h2>Personalized travel planning</h2><p>Request an itinerary tailored to your destination, dates and budget.</p><p><a class="btn" href="?page=plan_trip">Request a quote</a> <a href="?page=trips">Browse tours</a></p><small>Free personalized quotation. No booking commitment.</small></section>';}
function planForm($u):void{
 $_SESSION['plan_key']??=bin2hex(random_bytes(32));$trip=(int)($_GET['id']??$_POST['trip_id']??0);$t=$trip?q('SELECT id,title,route FROM trips WHERE id=? AND published=1',[$trip])->fetch(PDO::FETCH_ASSOC):false;
 $offerId=(int)($_GET['offer_id']??$_POST['offer_id']??0);$offer=null;if($offerId){try{offerSetup();$offer=offerForRequest($u,$offerId,$trip);}catch(RuntimeException $e){echo '<p>'.h($e->getMessage()).' <a href="?page=my_offers">My offers</a></p>';return;}}
 echo '<section class="plan-wrap"><h1>Plan a Trip</h1><p>Request a personalized quotation. No account or payment required.</p>';
 form('enquire');if($offer){echo '<p>Requesting your private offer: '.h($offer['title']).'</p><input type="hidden" name="offer_id" value="'.$offerId.'">';}echo '<input type="hidden" name="plan_request" value="1"><input type="hidden" name="request_key" value="'.h($_SESSION['plan_key']).'"><input type="hidden" name="trip_id" value="'.(int)($t['id']??0).'"><div data-plan-wizard><p data-plan-progress aria-live="polite"></p>';
 echo '<fieldset><legend>1. Destination</legend>';planField('destination','Preferred destination(s)',$t['route']??(is_string($_GET['destination']??null)?substr($_GET['destination'],0,120):''),'text',false,'maxlength="300"');planCheck('flexible_destination','I am open to destination ideas');planField('departure','Departure city or airport','','text',true,'maxlength="120"');planField('start','Preferred departure','','date',false);planField('end','Preferred return','','date',false);planCheck('flexible_dates','My travel dates are flexible');planField('duration','Trip duration (days)','7','number',true,'min="1" max="365"');echo '</fieldset>';
 echo '<fieldset><legend>2. Travellers</legend>';planField('adults','Adults','2','number',true,'min="1" max="99"');planField('children','Children','0','number',true,'min="0" max="99"');planSelect('group','Travelling as',['Solo','Couple','Family','Friends','Private group']);planSelect('style','Travel style',['Guided group tour','Independent self-guided trip']);echo '</fieldset>';
 echo '<fieldset><legend>3. Budget</legend>';planSelect('currency','Currency',['CAD','USD','EUR','GBP']);planSelect('budget_type','Budget applies to',['Per traveller','Total group']);planField('min_budget','Minimum budget','1000','number',true,'min="0" max="10000000"');planField('max_budget','Maximum budget','2500','number',true,'min="1" max="10000000"');planSelect('comfort','Comfort level',['Budget','Comfort','Premium','Luxury']);echo '</fieldset>';
 echo '<fieldset><legend>4. Travel preferences</legend><div class="plan-services">';foreach(planServices() as $s)echo '<label class="plan-check"><input type="checkbox" name="services[]" value="'.h($s).'" '.(is_array($_POST['services']??null)&&in_array($s,$_POST['services'],true)?'checked':'').'> '.h($s).'</label>';echo '</div>';
 foreach(['accommodation'=>'Accommodation preferences','meals'=>'Meal preferences','requirements'=>'Special requirements','notes'=>'Additional notes'] as $k=>$label){$v=$_POST[$k]??'';echo '<label>'.h($label).'<textarea name="'.h($k).'" maxlength="500">'.h(is_string($v)?$v:'').'</textarea></label>';}echo '</fieldset>';
 echo '<fieldset><legend>5. Contact information</legend>';planField('name','Full name',$u['name']??'','text',true,'maxlength="120"');planField('email','Email',$u['email']??'','email',true,'maxlength="254"');planField('phone','Phone','','tel',true,'maxlength="60"');planSelect('contact','Preferred contact method',['Email','Phone']);planCheck('privacy','I understand my information will be used to respond to my request.');echo '<p><a href="?page=policies">Privacy and travel policies</a></p>';planCheck('marketing','I would like optional travel marketing emails.');echo '</fieldset><fieldset><legend>6. Review your request</legend><div data-plan-review></div><p>Submitting this form requests a quotation only. No booking or payment is made.</p><button type="submit">Request my quotation</button></fieldset><div class="plan-controls" hidden><button type="button" data-plan-prev>Back</button><button type="button" data-plan-next>Continue</button></div></div></form></section>';
}
function planReceipt():void{
 $r=$_SESSION['plan_receipt']??null;if(!$r){echo '<h1>Plan a Trip</h1><p>No recent request in this session.</p><a href="?page=plan_trip">Start a request</a>';return;}
 echo '<section class="plan-wrap"><span class="eyebrow">REQUEST RECEIVED</span><h1>Your next adventure is taking shape.</h1><p>Reference: <strong>'.h($r['ref']).'</strong></p><p>'.h($r['destination']).' · '.h($r['date']).'</p><p>Our team will review your request and contact you with a personalized offer.</p><p>'.($r['mail']?'Your confirmation email has been submitted.':'Your request was saved, but the confirmation email could not be sent. Keep your reference and contact info@ournextboarding.com if needed.').'</p><a class="btn" href="?page=trips">Explore journeys</a></section>';
}
function planVerified($u):bool{
 if(!$u||$u['role']!=='traveller')return false;
 try{return (bool)q('SELECT verified_at FROM onb_email_verification WHERE user_id=?',[$u['id']])->fetchColumn();}catch(PDOException $e){return false;}
}
function planQuoteAccess($u,bool $admin,int $id):array{
 $r=q('SELECT z.*,e.name,e.email,p.ref,p.preferences FROM onb_plan_quotes z JOIN onb_plan_requests p ON p.lead_id=z.lead_id JOIN enquiries e ON e.id=p.lead_id WHERE z.id=?',[$id])->fetch(PDO::FETCH_ASSOC);
 if(!$r)throw new RuntimeException('Quotation unavailable.');
 if($admin)return $r;
 if($r['status']==='draft')throw new RuntimeException('Quotation unavailable.');
 $owner=planVerified($u)&&strtolower($u['email'])===strtolower($r['email']);
 $grant=$_SESSION['plan_grants'][$id]??'';
 if(!$owner&&(!is_string($grant)||!$r['token_hash']||!hash_equals($r['token_hash'],$grant)||$r['expires']<date('Y-m-d')))throw new RuntimeException('Quotation unavailable or link expired.');
 return $r;
}
function planQuoteLink($u,bool $admin):void{
 if(($_GET['page']??'')!=='quotation'||!isset($_GET['key']))return;
 header('Cache-Control: no-store, private');$raw=$_GET['key'];$id=(int)($_GET['id']??0);
 if(!is_string($raw)||!preg_match('/^[a-f0-9]{64}$/D',$raw)){http_response_code(404);exit('Quotation unavailable.');}
 planSetup();$digest=hash('sha256',$raw);$r=q("SELECT id,token_hash FROM onb_plan_quotes WHERE id=? AND token_hash=? AND expires>=CURRENT_DATE AND status NOT IN ('draft','superseded')",[$id,$digest])->fetch(PDO::FETCH_ASSOC);
 if(!$r){http_response_code(404);exit('Quotation unavailable or link expired.');}
 $_SESSION['plan_grants'][$id]=$digest;go('page=quotation&id='.$id);
}
function planQuoteData():array{
 $d=[];foreach(['overview','itinerary','accommodation','flights','inclusions','exclusions','payment_schedule','terms'] as $k)$d[$k]=planText($k,8000,in_array($k,['overview','terms','payment_schedule'],true));
 $d['items']=[];$total=0;$cost=0;
 $names=$_POST['item_name']??[];$prices=$_POST['item_price']??[];$costs=$_POST['item_cost']??[];$qty=$_POST['item_qty']??[];
 if(!is_array($names)||!is_array($prices)||!is_array($costs)||!is_array($qty)||count($names)>30)throw new RuntimeException('Invalid quote items.');
 foreach($names as $i=>$name){if(!is_string($name))throw new RuntimeException('Invalid item.');$name=trim($name);if($name==='')continue;
 if(strlen($name)>200||!is_string($prices[$i]??null)||!is_string($costs[$i]??null)||!is_string($qty[$i]??null)||!preg_match('/^[1-9]\d{0,2}$/D',$qty[$i]))throw new RuntimeException('Check quote items.');
 $n=(int)$qty[$i];$sell=planMoney($prices[$i]);$buy=planMoney($costs[$i]);$total+=$sell*$n;$cost+=$buy*$n;if(!preg_match('//u',$name))throw new RuntimeException('Invalid item text.');$d['items'][]=['name'=>$name,'qty'=>$n,'sell'=>$sell,'cost'=>$buy];}
 if(!$d['items']||$total<=0||$total>99999999999)throw new RuntimeException('Enter at least one priced item and a valid total.');
 $deposit=planMoney(planText('deposit',12,true));if($deposit>$total)throw new RuntimeException('Deposit cannot exceed total.');
 return [$d,$total,$deposit,$cost];
}
function planQuoteAction(string $action,$u,bool $admin):void{
 global $db,$c;planSetup();
 if($action==='plan_quote_save'){
 if(!$admin)throw new RuntimeException('Access denied.');
 $lead=(int)planText('lead_id',12,true);$id=(int)planText('quote_id',12,true);$expires=planDate('expires',true);if($expires<date('Y-m-d'))throw new RuntimeException('Select a future expiry date.');
 [$d,$total,$deposit]=planQuoteData();$json=json_encode($d,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
 $db->beginTransaction();try{
 if(!q('SELECT lead_id FROM onb_plan_requests WHERE lead_id=? FOR UPDATE',[$lead])->fetchColumn())throw new RuntimeException('Request unavailable.');
 if($id){$s=q("UPDATE onb_plan_quotes SET details=?,total_cents=?,deposit_cents=?,expires=? WHERE id=? AND lead_id=? AND status='draft'",[$json,$total,$deposit,$expires,$id,$lead]);if(!$s->rowCount()&&!q("SELECT id FROM onb_plan_quotes WHERE id=? AND lead_id=? AND status='draft'",[$id,$lead])->fetchColumn())throw new RuntimeException('Only drafts can be edited.');}
 else{$v=1+(int)q('SELECT COALESCE(MAX(version),0) FROM onb_plan_quotes WHERE lead_id=?',[$lead])->fetchColumn();q('INSERT INTO onb_plan_quotes(lead_id,version,details,total_cents,deposit_cents,expires) VALUES(?,?,?,?,?,?)',[$lead,$v,$json,$total,$deposit,$expires]);$id=(int)$db->lastInsertId();}
 $db->commit();}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}go('page=travel_quotations&lead='.$lead.'&edit='.$id);
 }
 if($action==='plan_quote_send'){
 if(!$admin)throw new RuntimeException('Access denied.');
 q("CREATE TABLE IF NOT EXISTS onb_crm (lead_id INT PRIMARY KEY,stage VARCHAR(30) NOT NULL DEFAULT 'new',followup DATE NULL,notes TEXT NOT NULL) ENGINE=InnoDB");
 $id=(int)planText('quote_id',12,true);$r=planQuoteAccess($u,true,$id);$raw=bin2hex(random_bytes(32));$digest=hash('sha256',$raw);
 $db->beginTransaction();try{
 q('SELECT lead_id FROM onb_plan_requests WHERE lead_id=? FOR UPDATE',[$r['lead_id']]);
 $r=planQuoteAccess($u,true,$id);
 if(!in_array($r['status'],['draft','sent'],true)||$r['expires']<date('Y-m-d')||q("SELECT 1 FROM onb_plan_quotes WHERE lead_id=? AND status='accepted' LIMIT 1",[$r['lead_id']])->fetchColumn())throw new RuntimeException('This quotation cannot be sent.');
 if(q("SELECT 1 FROM onb_plan_quotes WHERE lead_id=? AND version>? AND status<>'draft' LIMIT 1",[$r['lead_id'],$r['version']])->fetchColumn())throw new RuntimeException('A newer quotation has already been sent.');
 q("UPDATE onb_plan_quotes SET status='superseded',token_hash=NULL WHERE lead_id=? AND id<>? AND status IN ('sent','changes_requested')",[$r['lead_id'],$id]);
 q("UPDATE onb_plan_quotes SET status='sent',token_hash=?,mail_ok=0 WHERE id=?",[$digest,$id]);q("INSERT INTO onb_crm(lead_id,stage,notes) VALUES(?,'quote sent','') ON DUPLICATE KEY UPDATE stage=VALUES(stage)",[$r['lead_id']]);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 $link='https://ournextboarding.com/?page=quotation&id='.$id.'&key='.$raw;$ok=false;try{$ok=onbMail($c,$r['email'],'Your Our Next Boarding quotation','Hello '.$r['name'].",\nYour personalized travel quotation is ready.\nValid until ".$r['expires'].".\nOur Next Boarding",'info@ournextboarding.com',$link,'View Your Quotation');}catch(Throwable $e){error_log('Plan quote email failed: '.$id);}
 q('UPDATE onb_plan_quotes SET mail_ok=? WHERE id=? AND token_hash=?',[$ok?1:0,$id,$digest]);go('page=travel_quotations&lead='.$r['lead_id']);
 }
 if($action==='plan_quote_response'){
 if($admin)throw new RuntimeException('Customer access required.');
 $id=(int)planText('quote_id',12,true);$r=planQuoteAccess($u,false,$id);$status=planChoice('decision',['accepted','declined','changes_requested']);$note=planText('response',2000,$status==='changes_requested');
 if($status==='accepted'&&planText('confirm',1)!=='1')throw new RuntimeException('Confirm that you have reviewed the terms.');
 $db->beginTransaction();try{q('SELECT lead_id FROM onb_plan_requests WHERE lead_id=? FOR UPDATE',[$r['lead_id']]);$r=planQuoteAccess($u,false,$id);
 $s=q("UPDATE onb_plan_quotes SET status=?,response=? WHERE id=? AND status='sent' AND expires>=CURRENT_DATE",[$status,$note,$id]);if(!$s->rowCount())throw new RuntimeException('This quotation is no longer open.');
 $db->commit();}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 try{onbMail($c,'info@ournextboarding.com','Travel quotation response',$r['ref'].' / version '.$r['version'].': '.$status,$r['email']);}catch(Throwable $e){error_log('Plan response notification failed: '.$id);}go('page=quotation&id='.$id);
 }
 throw new RuntimeException('Unknown quotation action.');
}
function planAdmin($u,bool $admin):void{
 if(!$admin){http_response_code(403);echo '<h1>Access denied</h1>';return;}planSetup();
 echo '<h1>Travel Quotations</h1><p>Personalized inquiries and offers. <a href="crm.php">Customer CRM</a></p><div class="metrics">';foreach(['Travel requests'=>'SELECT COUNT(*) FROM onb_plan_requests','Drafts'=>"SELECT COUNT(*) FROM onb_plan_quotes WHERE status='draft'",'Open offers'=>"SELECT COUNT(*) FROM onb_plan_quotes WHERE status='sent' AND expires>=CURRENT_DATE",'Accepted'=>"SELECT COUNT(*) FROM onb_plan_quotes WHERE status='accepted'",'Changes requested'=>"SELECT COUNT(*) FROM onb_plan_quotes WHERE status='changes_requested'",'Expired offers'=>"SELECT COUNT(*) FROM onb_plan_quotes WHERE status='sent' AND expires<CURRENT_DATE"] as $label=>$sql)echo '<article><span>'.h($label).'</span><strong>'.(int)q($sql)->fetchColumn().'</strong></article>';echo '</div>';
 $lead=(int)($_GET['lead']??0);if(!$lead){$offset=max(0,min(10000,(int)($_GET['offset']??0)));$search=trim((string)($_GET['search']??''));$search=substr($search,0,120);
 echo '<form method="get"><input type="hidden" name="page" value="travel_quotations"><label>Search<input name="search" value="'.h($search).'"></label><button>Search</button></form>';
 $like='%'.$search.'%';$rows=q('SELECT p.*,e.name,e.email FROM onb_plan_requests p JOIN enquiries e ON e.id=p.lead_id WHERE p.ref LIKE ? OR e.name LIKE ? OR e.email LIKE ? ORDER BY p.lead_id DESC LIMIT 30 OFFSET '.$offset,[$like,$like,$like])->fetchAll(PDO::FETCH_ASSOC);
 foreach($rows as $r)echo '<article><strong>'.h($r['ref'].' · '.$r['name']).'</strong><p>'.h($r['email'].' · '.$r['created_at']).'</p><a href="?page=travel_quotations&amp;lead='.(int)$r['lead_id'].'">Open request</a></article>';
 if(!$rows)echo '<p>No matching travel requests.</p>';if($offset)echo '<a href="?page=travel_quotations&amp;offset='.max(0,$offset-30).'&amp;search='.h(rawurlencode($search)).'">Previous</a> ';if(count($rows)===30)echo '<a href="?page=travel_quotations&amp;offset='.($offset+30).'&amp;search='.h(rawurlencode($search)).'">Next</a>';return;}
 $r=q('SELECT p.*,e.name,e.email FROM onb_plan_requests p JOIN enquiries e ON e.id=p.lead_id WHERE p.lead_id=?',[$lead])->fetch(PDO::FETCH_ASSOC);if(!$r){echo '<p>Request unavailable.</p>';return;}
 echo '<a href="?page=travel_quotations">All requests</a><h2>'.h($r['ref'].' · '.$r['name']).'</h2><p>'.h($r['email']).'</p><pre>'.h(planSummary(json_decode($r['preferences'],true))).'</pre><p>Customer email: '.($r['customer_mail']?'sent':'not sent').' · Admin notification: '.($r['admin_mail']?'sent':'not sent').'</p>';
 $quotes=q('SELECT * FROM onb_plan_quotes WHERE lead_id=? ORDER BY version DESC',[$lead])->fetchAll(PDO::FETCH_ASSOC);
 foreach($quotes as $z){$id=(int)$z['id'];echo '<article><strong>Version '.(int)$z['version'].' · '.h($z['status']).' · '.h(planAmount((int)$z['total_cents'])).'</strong><p>Expires '.h($z['expires']).' · Email '.($z['mail_ok']?'sent':'not sent').($z['viewed_at']?' · Viewed '.h($z['viewed_at']):'').'</p><a href="?page=quotation&amp;id='.$id.'">Preview</a> ';if($z['response'])echo '<p>'.h($z['response']).'</p>';if($z['status']==='draft')echo '<a href="?page=travel_quotations&amp;lead='.$lead.'&amp;edit='.$id.'">Edit</a> ';if(in_array($z['status'],['draft','sent'],true)){form('plan_quote_send');echo '<input type="hidden" name="quote_id" value="'.$id.'"><button>'.($z['status']==='sent'?'Resend (replace old link)':'Send quotation').'</button></form>';}echo '</article>';}
 $edit=(int)($_GET['edit']??0);$z=$edit?q("SELECT * FROM onb_plan_quotes WHERE id=? AND lead_id=? AND status='draft'",[$edit,$lead])->fetch(PDO::FETCH_ASSOC):false;
 $d=$z?json_decode($z['details'],true):($quotes?json_decode($quotes[0]['details'],true):[]);$edit=$z?(int)$z['id']:0;
 echo '<h2>'.($edit?'Edit draft':'Create quotation / revision').'</h2>';form('plan_quote_save');echo '<input type="hidden" name="lead_id" value="'.$lead.'"><input type="hidden" name="quote_id" value="'.$edit.'"><p>All quote amounts are in CAD. Enter final selling prices including any applicable tax or fees. Internal costs are not shown to customers.</p>';
 foreach(['overview','itinerary','accommodation','flights','inclusions','exclusions','payment_schedule','terms'] as $k)area($k,ucfirst(str_replace('_',' ',$k)),$d[$k]??'');
 echo '<div class="plan-items" data-plan-items>';foreach(array_merge($d['items']??[],[['name'=>'','qty'=>1,'sell'=>0,'cost'=>0]]) as $i)planItem($i);echo '</div><button type="button" data-plan-add>Add item</button><p data-plan-total></p>';
 field('deposit','Deposit CAD',$z?number_format($z['deposit_cents']/100,2,'.',''):'0','text');field('expires','Valid through',$z['expires']??date('Y-m-d',strtotime('+7 days')),'date');echo '<button>Save draft</button></form>';
}
function planItem(array $i):void{
 echo '<div class="plan-item"><label>Service<input name="item_name[]" maxlength="200" value="'.h($i['name']).'"></label><label>Quantity<input type="number" name="item_qty[]" min="1" max="999" value="'.(int)$i['qty'].'"></label><label>Unit selling price CAD<input name="item_price[]" inputmode="decimal" value="'.h(number_format($i['sell']/100,2,'.','')).'"></label><label>Unit cost CAD<input name="item_cost[]" inputmode="decimal" value="'.h(number_format($i['cost']/100,2,'.','')).'"></label><button type="button" data-plan-remove>Remove</button></div>';
}
function planQuoteView($u,bool $admin):void{
 planSetup();try{$r=planQuoteAccess($u,$admin,(int)($_GET['id']??0));}catch(RuntimeException $e){http_response_code(404);echo '<h1>Quotation unavailable</h1><p>Contact our travel team for help.</p>';return;}
 if(!$admin)q('UPDATE onb_plan_quotes SET viewed_at=COALESCE(viewed_at,NOW()) WHERE id=?',[$r['id']]);$d=json_decode($r['details'],true);$p=json_decode($r['preferences'],true);$id=(int)$r['id'];$total=(int)$r['total_cents'];$count=(int)$p['adults']+(int)$p['children'];
 echo '<article class="plan-wrap plan-quote"><span class="eyebrow">OUR NEXT BOARDING / PERSONALIZED OFFER</span><h1>'.h($p['destination']?:'Your personalized journey').'</h1><p>'.h($r['name'].' · '.$r['ref'].' / v'.$r['version']).'</p><p>'.h($p['start'].' – '.$p['end'].' · '.$count.' travellers').'</p><p>Valid through '.h($r['expires']).' · '.h($r['status']).'</p>';
 foreach(['overview','itinerary','accommodation','flights','inclusions','exclusions','payment_schedule','terms'] as $k)if(!empty($d[$k]))echo '<h2>'.h(ucfirst(str_replace('_',' ',$k))).'</h2><p>'.nl2br(h($d[$k])).'</p>';
 echo '<h2>Included services</h2>';foreach($d['items'] as $i)echo '<p>'.h($i['name']).' × '.(int)$i['qty'].' — '.h(planAmount($i['sell']*$i['qty'])).'</p>';
 echo '<h2>'.h(planAmount($total)).'</h2><p>Approx. '.h(planAmount((int)round($total/max(1,$count)))).' per traveller · Deposit '.h(planAmount((int)$r['deposit_cents'])).' · Balance '.h(planAmount($total-(int)$r['deposit_cents'])).'</p><button type="button" data-plan-print>Print / Save PDF</button><p><a href="mailto:info@ournextboarding.com">Contact travel advisor</a></p>';
 if(!$admin&&$r['status']==='sent'&&$r['expires']>=date('Y-m-d')){form('plan_quote_response');echo '<input type="hidden" name="quote_id" value="'.$id.'">';planSelect('decision','Your decision',['accepted','declined','changes_requested']);area('response','Notes / requested changes');planCheck('confirm','I have reviewed the quotation and terms (required to accept).');echo '<p>Acceptance is not confirmation of supplier availability or a booking.</p><button>Submit decision</button></form>';}
 if($admin)echo '<p><a href="?page=travel_quotations&amp;lead='.(int)$r['lead_id'].'">Back to request</a></p>';echo '</article>';
}
function planMine($u):void{
 echo '<h1>My Quotations</h1><p><a class="btn" href="?page=plan_trip">Request a new quotation</a></p>';
 if(!planVerified($u)){echo '<p><a href="?page=login">Sign in with your verified email</a> to see your travel requests.</p>';return;}planSetup();
 $rows=q('SELECT p.lead_id,p.ref,p.preferences,p.created_at FROM onb_plan_requests p JOIN enquiries e ON e.id=p.lead_id WHERE e.email=? ORDER BY p.lead_id DESC',[$u['email']])->fetchAll(PDO::FETCH_ASSOC);
 foreach($rows as $r){$p=json_decode($r['preferences'],true);echo '<article><h3>'.h($p['destination']?:'Flexible destination').'</h3><p>'.h($r['ref'].' · '.$r['created_at']).'</p>';$zs=q("SELECT id,version,status,total_cents,expires FROM onb_plan_quotes WHERE lead_id=? AND status<>'draft' ORDER BY version DESC",[$r['lead_id']])->fetchAll(PDO::FETCH_ASSOC);if(!$zs)echo '<p>Awaiting your quotation.</p>';foreach($zs as $z)echo '<p><a href="?page=quotation&amp;id='.(int)$z['id'].'">Version '.(int)$z['version'].' · '.h(planAmount((int)$z['total_cents'])).'</a> · '.h($z['status']).' · Valid through '.h($z['expires']).'</p>';echo '</article>';}if(!$rows)echo '<p>No travel requests yet.</p>';
}
