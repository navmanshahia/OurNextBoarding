<?php
declare(strict_types=1);
ini_set('display_errors','0');
session_set_cookie_params(['secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
if(isset($_SESSION['uid']))header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; img-src 'self' https:; style-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
if(!is_file(__DIR__.'/../private/config.php')){http_response_code(503);exit('Configuration required. See README.');}
try{$c=require __DIR__.'/../private/config.php';$db=new PDO($c['dsn'],$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);}catch(Throwable $e){http_response_code(503);exit('Service temporarily unavailable.');}
require_once __DIR__.'/../private/security.php';
securityGuard($db);
function q($sql,$args=[]){global $db;$s=$db->prepare($sql);$s->execute($args);return $s;}
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function p($k){return trim((string)($_POST[$k]??''));}
function go($page){header('Location: ?'.$page);exit;}
function token(){return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';}
function field($n,$label,$v='',$type='text'){echo '<label>'.h($label).'<input name="'.h($n).'" type="'.h($type).'" value="'.h($v).'" required></label>';}
function area($n,$label,$v=''){echo '<label>'.h($label).'<textarea name="'.h($n).'">'.h($v).'</textarea></label>';}
function form($action){echo '<form method="post">'.token().'<input type="hidden" name="action" value="'.h($action).'">';}
$_SESSION['csrf']??=bin2hex(random_bytes(32));
$u=isset($_SESSION['uid'])?q('SELECT id,name,email,role FROM users WHERE id=?',[$_SESSION['uid']])->fetch(PDO::FETCH_ASSOC):false;
$admin=$u&&$u['role']==='admin';
$error='';
require_once __DIR__.'/agent-module.php';
agentReferralCapture();
if(($_GET['page']??'')==='agent_statement')agentStatement($u,$admin);
require_once __DIR__.'/boarding-module.php';
require_once __DIR__.'/booking-module.php';
require_once __DIR__.'/network-module.php';
require_once __DIR__.'/launch-module.php';
require_once __DIR__.'/growth-module.php';
require_once __DIR__.'/departure-module.php';
require_once __DIR__.'/costing-module.php';
require_once __DIR__.'/premium-module.php';
require_once __DIR__.'/customer-rewards.php';
require_once __DIR__.'/business-module.php';
require_once __DIR__.'/nuitee-module.php';
require_once __DIR__.'/flight-checkout.php';
require_once __DIR__.'/travel-details.php';
require_once __DIR__.'/hotel-checkout.php';
require_once __DIR__.'/travel-premium.php';
require_once __DIR__.'/plan-module.php';
require_once __DIR__.'/privileges-module.php';
require_once __DIR__.'/incentives-module.php';
require_once __DIR__.'/experience-module.php';
require_once __DIR__.'/direct-marketing.php';
require_once __DIR__.'/journey-insights.php';
require_once __DIR__.'/personal-offers.php';
require_once __DIR__.'/travel-experience.php';
planQuoteLink($u,(bool)$admin);
if(($_GET['page']??'')==='travel_lookup')onbTravelLookup((bool)$admin);
$nuiteeSearch=null;
if(!isset($_SESSION['campaign_attribution'])&&(isset($_GET['utm_source'])||isset($_GET['utm_campaign']))){$_SESSION['campaign_attribution']=[substr(preg_replace('/[^a-zA-Z0-9 ._-]/','',(string)($_GET['utm_source']??'Direct')),0,80),substr(preg_replace('/[^a-zA-Z0-9 ._-]/','',(string)($_GET['utm_campaign']??'')),0,80)];}
if(($_GET['page']??'')==='finance_export')premiumExport($admin);
if(($_GET['page']??'')==='vault_download')growthDownload($u);
if(($_GET['page']??'')==='booking_document'){header('Location: payments.php?document=booking&id='.(int)($_GET['id']??0));exit;}
if($admin){$db->exec("CREATE TABLE IF NOT EXISTS trip_details(trip_id INT PRIMARY KEY,activities TEXT NOT NULL,optional_activities TEXT NOT NULL,exclusions TEXT NOT NULL,FOREIGN KEY(trip_id) REFERENCES trips(id))");}
function noticeDefaults(){return ['Booking and availability'=>'Enquiries do not confirm a reservation. Final availability and pricing must be confirmed.','Passports and visas'=>'Entry requirements depend on nationality and travel documents. Confirm requirements before departure.','Cancellation and refunds'=>'Cancellation and refund conditions for this journey have not yet been published. Request the written trip-specific terms before making any payment.','Travel insurance'=>'Consider suitable medical and cancellation coverage.','Itinerary changes'=>'Activities and timing may change due to weather, availability or operational requirements.'];}
function journeyNotices($id){try{$r=q('SELECT label,body FROM onb_notices WHERE trip_id=?',[$id])->fetchAll(PDO::FETCH_KEY_PAIR);return array_replace(noticeDefaults(),$r);}catch(PDOException $e){return noticeDefaults();}}
function tripImage($t){return $t['image']?: (stripos($t['route'],'Cebu')!==false?'https://images.unsplash.com/photo-1518509562904-e7ef99cdcc86?auto=format&fit=crop&w=1600&q=85':'https://images.unsplash.com/photo-1493976040374-85c8e12f0c0e?auto=format&fit=crop&w=1600&q=85');}
function tripDetails($id){try{return q('SELECT * FROM trip_details WHERE trip_id=?',[$id])->fetch(PDO::FETCH_ASSOC)?:[];}catch(PDOException $e){return [];}}
function renderTripDetails($id){$d=tripDetails($id);foreach(['activities'=>'Included activities','optional_activities'=>'Optional activities (not included unless stated)','exclusions'=>'What is not included'] as $k=>$label){echo '<section><h2>'.h($label).'</h2>'; $items=preg_split('/\r\n|\r|\n/',trim($d[$k]??''));if(empty($d[$k]))echo '<p>Details to be confirmed.</p>';else{echo '<ul>';foreach($items as $item)if(trim($item)!=='')echo '<li>'.h($item).'</li>';echo '</ul>';}echo '</section>';}}

if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
 if(!hash_equals($_SESSION['csrf'],p('csrf')))throw new RuntimeException('Please refresh and try again.');
 $action=p('action');
 if(str_starts_with($action,'offer_'))offerAction($action,$u,(bool)$admin);
 if($action==='companion_save')companionSave($u,(bool)$admin);
 if($action==='route_save')routeSave($u,(bool)$admin);
 if(str_starts_with($action,'direct_'))directMarketingAction($action,$u,(bool)$admin);
 if(str_starts_with($action,'inc_'))incentiveAction($action,$u,(bool)$admin);
 if(str_starts_with($action,'priv_'))privilegesAction($action,$u,(bool)$admin);
 if(str_starts_with($action,'plan_quote_'))planQuoteAction($action,$u,(bool)$admin);
 if(in_array($action,['nuitee_hotel_select','nuitee_hotel_prebook','nuitee_hotel_finalize'],true)){
 if(($_GET['page']??'')!=='hotel_checkout')throw new RuntimeException('Invalid hotel checkout page.');
 onbHotelCheckoutAction($action,(bool)$admin);
 }elseif(in_array($action,['nuitee_select','nuitee_prebook','nuitee_finalize','nuitee_recover_payment'],true)){
 if(($_GET['page']??'')!=='flight_checkout')throw new RuntimeException('Invalid checkout page.');
 onbFlightCheckoutAction($action,(bool)$admin);
 }elseif($action==='nuitee_search'){
 $kind=(string)($_GET['page']??'');if(!in_array($kind,['flights','hotels'],true))throw new RuntimeException('Invalid search page.');
 $nuiteeSearch=onbTravelSearch($kind,(bool)$admin);
 }else{
 if($action==='logout'){session_destroy();go('page=home');}
 if(in_array($action,['login','enquire','register'],true)){
 $ip=$_SERVER['REMOTE_ADDR']??'unknown';
 if(q('SELECT COUNT(*) FROM attempts WHERE ip=? AND created_at > NOW()-INTERVAL 15 MINUTE',[$ip])->fetchColumn()>=15)throw new RuntimeException('Too many requests. Try later.');
 q('INSERT INTO attempts(ip) VALUES(?)',[$ip]);
 }
 if($action==='login'){
 $a=q('SELECT * FROM users WHERE email=?',[strtolower(p('email'))])->fetch(PDO::FETCH_ASSOC);
 if(!$a||!password_verify(p('password'),$a['password']))throw new RuntimeException('Invalid credentials.');
 if($a['role']==='admin'){$code=(string)random_int(100000,999999);if(!securityMail($c,$a['email'],'Administrator sign-in code','Your code: '.$code.' (expires in 5 minutes)'))throw new RuntimeException('Administrator email service unavailable.');session_regenerate_id(true);$_SESSION['pending_factor']=['id'=>$a['id'],'stamp'=>hash('sha256',$a['password']),'digest'=>password_hash($code,PASSWORD_DEFAULT),'expires'=>time()+300,'tries'=>0];go('page=factor');}
 securitySetup($db);if(!q('SELECT verified_at FROM onb_email_verification WHERE user_id=?',[$a['id']])->fetchColumn()){securityVerifySend($db,$c,$a);go('page=verify_sent');}securityLogin($a);if(($_SESSION['reward_invite']['expires']??0)>time()&&!agentActive($a['id']))go('page=rewards');go(agentActive($a['id'])?'page=agents':'page=portal');
 }
 if($action==='security_factor'){$f=$_SESSION['pending_factor']??[];if(($f['expires']??0)<time()||($f['tries']??5)>=5){unset($_SESSION['pending_factor']);throw new RuntimeException('Sign in again.');}$_SESSION['pending_factor']['tries']++;if(!password_verify(p('code'),$f['digest']))throw new RuntimeException('Invalid code.');$a=q("SELECT * FROM users WHERE id=? AND role='admin'",[$f['id']])->fetch();if(!$a||!hash_equals($f['stamp'],hash('sha256',$a['password'])))throw new RuntimeException('Sign in again.');securityLogin($a);go('page=portal');}
 if($action==='security_verify'){securitySetup($db);if(!preg_match('/^[a-f0-9]{64}$/D',p('code')))throw new RuntimeException('Invalid link.');$s=q('UPDATE onb_email_verification SET verified_at=NOW(),digest=? WHERE digest=? AND expires_at>NOW() AND verified_at IS NULL',[bin2hex(random_bytes(32)),hash('sha256',p('code'))]);if(!$s->rowCount())throw new RuntimeException('Invalid or expired link.');go('page=login');}
 if($action==='register'){
 if(!filter_var(p('email'),FILTER_VALIDATE_EMAIL)||strlen(p('password'))<12||!p('name'))throw new RuntimeException('Valid email, name and 12-character password required.');
 q('INSERT INTO users(name,email,password) VALUES(?,?,?)',[p('name'),strtolower(p('email')),password_hash(p('password'),PASSWORD_DEFAULT)]);go('page=login');
 }
 if($action==='enquire'){
 $isPlan=($_POST['plan_request']??'')==='1';$planData=[];$planRef='';$planKey='';
 if($isPlan){$planKey=planText('request_key',64,true);if(!isset($_SESSION['plan_key'])||!hash_equals($_SESSION['plan_key'],$planKey))throw new RuntimeException('This request was already submitted or has expired. Please start again.');$planData=planPreferences();$planRef='ONB-Q-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(8)));$_POST['message']='Personalized travel request '.$planRef."\n".planSummary($planData);planSetup();}
 if(!filter_var(p('email'),FILTER_VALIDATE_EMAIL)||strlen(p('email'))>254||!p('name')||strlen(p('name'))>120||strlen(p('phone'))>60||!p('message')||strlen(p('message'))>5000)throw new RuntimeException('Please complete all fields.');
 $id=(int)p('trip_id');if($id&&!q('SELECT id FROM trips WHERE id=? AND published=1',[$id])->fetchColumn())throw new RuntimeException('Trip unavailable.');
 $offerId=$isPlan?(int)p('offer_id'):0;if($offerId){offerSetup();offerForRequest($u,$offerId,$id);if(strcasecmp(p('email'),$u['email'])!==0)throw new RuntimeException('Use your verified account email for this private offer.');}
 $message=p('message');if($offerId)$message='Private offer #'.$offerId."\n\n".$message;if(p('phone')!=='')$message="Phone: ".p('phone')."\n\n".$message;
 if(isset($_SESSION['agent_ref']))agentExtrasSetup();businessMailSetup();q("CREATE TABLE IF NOT EXISTS onb_campaign_leads(lead_id INT PRIMARY KEY,source VARCHAR(80) NOT NULL,campaign VARCHAR(80) NOT NULL) ENGINE=InnoDB");$db->beginTransaction();try{if($offerId)offerForRequest($u,$offerId,$id,true);q('INSERT INTO enquiries(trip_id,name,email,message) VALUES(?,?,?,?)',[$id?:null,p('name'),p('email'),$message]);$leadId=(int)$db->lastInsertId();if($offerId)q('UPDATE onb_private_offers SET lead_id=? WHERE id=? AND user_id=?',[$leadId,$offerId,$u['id']]);if($isPlan)q('INSERT INTO onb_plan_requests(lead_id,ref,request_key,preferences) VALUES(?,?,?,?)',[$leadId,$planRef,$planKey,json_encode($planData,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);agentAttribute($leadId,$id);$attribution=$_SESSION['campaign_attribution']??['Direct',''];q('INSERT INTO onb_campaign_leads VALUES(?,?,?)',[$leadId,$attribution[0],$attribution[1]]);if(p('followup_email')==='1')q('INSERT INTO onb_crm_reminders(lead_id) VALUES(?)',[$leadId]);$db->commit();}catch(Throwable $e){$db->rollBack();throw $e;}
 $adminMail=false;$customerMail=false;
 try{$journey=$id?q('SELECT title FROM trips WHERE id=?',[$id])->fetchColumn():'General / custom trip';$body="Enquiry #".$leadId."\nName: ".p('name')."\nEmail: ".p('email')."\nJourney: ".$journey."\n\n".$message;
 if(!($adminMail=onbMail($c,'info@ournextboarding.com',$isPlan?'New personalized travel request '.$planRef:'New Travel Enquiry – Our Next Boarding',$body,p('email'))))error_log('Enquiry notification failed: '.$leadId);
 }catch(Throwable $e){error_log('Enquiry notification failed: '.$leadId);}
 try{if(!($customerMail=onbMail($c,p('email'),$isPlan?'Travel request received '.$planRef:"We've received your travel enquiry!",($isPlan?"Your request reference: ".$planRef."\n\n":'')."Thank you for choosing Our Next Boarding!\n\nWe've received your travel enquiry, and our team will be in touch shortly to discuss your travel plans.\n\nWe look forward to helping you plan your next adventure.\n\nWarm regards,\nOur Next Boarding\ninfo@ournextboarding.com\nournextboarding.com",'info@ournextboarding.com')))error_log('Enquiry confirmation failed: '.$leadId);}catch(Throwable $e){error_log('Enquiry confirmation failed: '.$leadId);}
 if($isPlan){unset($_SESSION['plan_key']);$_SESSION['plan_receipt']=['ref'=>$planRef,'destination'=>$planData['destination']?:'Flexible destination','date'=>date('Y-m-d'),'mail'=>$customerMail];try{q('UPDATE onb_plan_requests SET customer_mail=?,admin_mail=? WHERE lead_id=?',[$customerMail?1:0,$adminMail?1:0,$leadId]);}catch(Throwable $e){error_log('Plan mail status update failed: '.$leadId);}go('page=plan_thanks');}
 go('page=thanks');
 }
 if($action==='crm_optout'){businessMailSetup();$raw=p('token');if(preg_match('/^[a-f0-9]{64}$/D',$raw))q('UPDATE onb_crm_reminders SET enabled=0 WHERE optout_hash=?',[hash('sha256',$raw)]);go('page=followup-optout&done=1');}
 if(str_starts_with($action,'biz_'))businessAction($action,$u,$admin);
 if(str_starts_with($action,'concierge_'))conciergeAction($action,$u,$admin);
 if(str_starts_with($action,'reward_'))rewardAction($action,$u,$admin);
 if(str_starts_with($action,'premium_'))premiumAction($action,$u,$admin);
 if(str_starts_with($action,'dep_'))departureAction($action,$u,$admin);
 if(str_starts_with($action,'growth_'))growthAction($action,$u,$admin);
 if(str_starts_with($action,'launch_'))launchAction($action,$u,$admin);
 if(str_starts_with($action,'network_'))networkAction($action,$u,$admin);
 if(in_array($action,['booking_cancel_request','booking_cancel_review'],true))bookingCancellationAction($action,$u,$admin);
 if(str_starts_with($action,'booking_'))bookingAction($action,$admin);
 if(str_starts_with($action,'agent_'))agentAction($action,$u,$admin);
 if(!$admin)throw new RuntimeException('Access denied.');
 if($action==='save_notices'){
$id=(int)p('id');if(!q('SELECT id FROM trips WHERE id=?',[$id])->fetchColumn())throw new RuntimeException('Invalid journey.');
$db->exec('CREATE TABLE IF NOT EXISTS onb_notices(trip_id INT NOT NULL,label VARCHAR(100) NOT NULL,body TEXT NOT NULL,PRIMARY KEY(trip_id,label))');
$db->beginTransaction();foreach(array_keys(noticeDefaults()) as $i=>$label){q('INSERT INTO onb_notices(trip_id,label,body) VALUES(?,?,?) ON DUPLICATE KEY UPDATE body=VALUES(body)',[$id,$label,p('notice_'.$i)]);}$db->commit();go('page=admin');
}
if($action==='itinerary_pdf'){
$id=(int)p('id');if(!q('SELECT id FROM trips WHERE id=?',[$id])->fetchColumn())throw new RuntimeException('Invalid journey.');
$dir=__DIR__.'/../private/itineraries';if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Cannot create PDF storage.');
$f=$_FILES['pdf']??[];if(($f['error']??1)!==UPLOAD_ERR_OK||$f['size']>15000000||$f['size']<5||!is_uploaded_file($f['tmp_name'])||file_get_contents($f['tmp_name'],false,null,0,5)!=='%PDF-')throw new RuntimeException('Upload a valid PDF under 15 MB.');
if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$id.'.pdf'))throw new RuntimeException('Unable to store PDF.');
go('page=admin');
}
if($action==='trip'){
 $data=[p('title'),p('route'),p('dates'),p('description'),p('itinerary'),p('inclusions'),max(0,(int)p('seats')),max(0,(float)p('price')),max(0,(float)p('cost')),p('image'),isset($_POST['published'])?1:0];
 if(!p('title'))throw new RuntimeException('Title required.');
 $db->beginTransaction();
 if((int)p('id')){ $data[]=(int)p('id');q('UPDATE trips SET title=?,route=?,dates=?,description=?,itinerary=?,inclusions=?,seats=?,price=?,cost=?,image=?,published=? WHERE id=?',$data);}
 else q('INSERT INTO trips(title,route,dates,description,itinerary,inclusions,seats,price,cost,image,published) VALUES(?,?,?,?,?,?,?,?,?,?,?)',$data);
 $tripId=(int)p('id')?: (int)$db->lastInsertId();
 q('INSERT INTO trip_details(trip_id,activities,optional_activities,exclusions) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE activities=VALUES(activities),optional_activities=VALUES(optional_activities),exclusions=VALUES(exclusions)',[$tripId,p('activities'),p('optional_activities'),p('exclusions')]);$db->commit();
 go('page=admin');
 }
 if($action==='lead'){if(!in_array(p('status'),['new','contacted','closed'],true))throw new RuntimeException('Invalid status');q('UPDATE enquiries SET status=? WHERE id=?',[p('status'),(int)p('id')]);go('page=admin');}
 if($action==='assign'){
 $uid=q("SELECT id FROM users WHERE email=? AND role='traveller'",[strtolower(p('email'))])->fetchColumn();if(!$uid)throw new RuntimeException('Traveller must register first.');
 q('INSERT INTO travellers(user_id,trip_id,status,payment,details) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status),payment=VALUES(payment),details=VALUES(details)',[$uid,(int)p('trip_id'),p('status'),p('payment'),p('details')]);go('page=admin');
 }
 throw new RuntimeException('Unknown action.');
 }
 }catch(PDOException $e){if($db->inTransaction())$db->rollBack();$error='Unable to save. Check the information or try again.';}catch(RuntimeException $e){$error=$e->getMessage();}
}
$page=is_string($_GET['page']??null)?$_GET['page']:'home';
if($page==='trip'){header('Referrer-Policy: strict-origin');header("Content-Security-Policy: default-src 'self'; script-src 'self' https://unpkg.com; img-src 'self' https: data:; style-src 'self' https://unpkg.com; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");}
// Account-only membership and referral pages. Preserve a valid invitation through authentication.
if($page==='rewards'&&isset($_GET['invite'])&&is_string($_GET['invite'])&&preg_match('/^[a-f0-9]{32}$/D',$_GET['invite']))$_SESSION['reward_invite']=['code'=>$_GET['invite'],'expires'=>time()+604800];
if(!$u&&in_array($page,['passport_info','passport','earn_with_us','partners','partner_privileges','boosters','rewards','my_offers','offer_admin','companion'],true)){header('Cache-Control: no-store, private');go('page=login');}
if(in_array($page,['plan_trip','plan_thanks','quotation','my_quotations','travel_quotations','partner_privileges','earn_with_us','passport','passport_info','boosters','incentive_admin','rewards','marketing_unsubscribe'],true))header('Cache-Control: no-store, private');
if(in_array($page,['flight_checkout','hotel_checkout'],true)){
header('Cache-Control: no-store, private');
header("Content-Security-Policy: default-src 'self'; script-src 'self' https://js.stripe.com https://payment-wrapper.liteapi.travel; frame-src https://js.stripe.com https://hooks.stripe.com https://payment-wrapper.liteapi.travel; connect-src 'self' https://api.stripe.com https://r.stripe.com https://m.stripe.com https://payment-wrapper.liteapi.travel; img-src 'self' https: data:; style-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
}
if($page==='itinerary-pdf'){
$id=(int)($_GET['id']??0);$file=__DIR__.'/../private/itineraries/'.$id.'.pdf';
if(!q('SELECT id FROM trips WHERE id=? AND published=1',[$id])->fetchColumn()||!is_file($file)){http_response_code(404);exit('Itinerary unavailable.');}
header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="Our-Next-Boarding-itinerary.pdf"');header('Content-Length: '.filesize($file));readfile($file);exit;
}
try{insightRecord($page,(bool)$admin);}catch(Throwable $e){error_log('ONB aggregate analytics unavailable');}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><?php $meta=experienceMeta($page,(bool)$u);?><title><?=h($meta['title'])?></title><meta name="description" content="<?=h($meta['description'])?>"><?php if($meta['index']):?><link rel="canonical" href="<?=h($meta['canonical'])?>"><meta property="og:title" content="<?=h($meta['title'])?>"><meta property="og:description" content="<?=h($meta['description'])?>"><?php else:?><meta name="robots" content="noindex, nofollow"><?php endif;?><link rel="stylesheet" href="style.css?v=20261126g"><script defer src="app.js?v=20261126h"></script><link rel="stylesheet" href="journey.css?v=1"><script defer src="journey.js?v=1"></script><link rel="stylesheet" href="discover.css?v=1"><script defer src="discover.js?v=1"></script><link rel="stylesheet" href="brand.css?v=1"><link rel="stylesheet" href="auth-premium.css?v=1"><link rel="stylesheet" href="boarding-ui.css?v=4"><link rel="stylesheet" href="plan.css?v=1"><link rel="stylesheet" href="privileges.css?v=2"><link rel="stylesheet" href="incentives.css?v=2"><link rel="stylesheet" href="member-experience.css?v=2"><script defer src="member-experience.js?v=1"></script><script defer src="plan.js?v=1"></script><?php if(in_array($page,onbPremiumPages(),true)):?><link rel="stylesheet" href="travel-premium.css?v=2"><script defer src="travel-premium.js?v=1"></script><?php endif;?><link rel="stylesheet" href="experience.css?v=2"><script defer src="experience.js?v=1"></script><link rel="stylesheet" href="journey-insights.css?v=2"><?php if($page==='trip'):?><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous"><script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="anonymous"></script><?php endif;?><script defer src="journey-insights.js?v=2"></script><link rel="stylesheet" href="personal-offers.css?v=1"><link rel="stylesheet" href="travel-experience.css?v=1"><script defer src="travel-experience.js?v=1"></script></head><body class="<?=($page==='admin'&&$admin)||(in_array($page,['portal','agents','analytics','concierge','bookings','partners','travelhub','growth','departures','costing','agentstudio','financecentre','marketingcentre','travelspace','rewards','business','my_quotations','travel_quotations','partner_privileges','passport','boosters','incentive_admin','my_offers','offer_admin','companion'],true)&&$u)?'workspace':(in_array($page,['login','register','portal'])?'auth':'public-site')?><?=in_array($page,onbPremiumPages(),true)?' onb-premium':''?>"><header><a class="onb-brand" href="?page=home" aria-label="Our Next Boarding home"><?php if(is_file(__DIR__."/brand-logo.webp")): ?><img src="brand-logo.webp" width="150" height="100" alt="Our Next Boarding"><?php else: ?>OUR NEXT BOARDING<?php endif; ?></a><?php experienceNav($u,(bool)$admin,$page);?></header><?php if($u&&in_array($page,['admin','portal','agents','analytics','concierge','bookings','partners','travelhub','growth','departures','costing','agentstudio','financecentre','marketingcentre','travelspace','rewards','business','my_quotations','travel_quotations','partner_privileges','passport','boosters','incentive_admin','my_offers','offer_admin','companion'],true)):?><?php experienceSidebar($u,(bool)$admin,$page);?><?php endif;?><div class="journey-progress" aria-hidden="true"></div><main>
<?php if($error):?><p class="notice" role="alert"><?=h($error)?></p><?php endif;?>
<?php if(in_array($page,['home','trips','saved'])): require __DIR__.'/discover.php'; ?>
<?php elseif($page==='passport_info'): incentivePublic($u); ?>
<?php elseif($page==='passport'): incentivePassport($u,(bool)$admin); ?>
<?php elseif($page==='boosters'): incentiveBoosterView($u,(bool)$admin); ?>
<?php elseif($page==='incentive_admin'): incentiveAdmin($u,(bool)$admin); ?>
<?php elseif($page==='earn_with_us'): privilegesPublic($u); ?>
<?php elseif($page==='partner_privileges'): privilegesView($u,(bool)$admin); ?>
<?php elseif($page==='plan_trip'): planForm($u); ?>
<?php elseif($page==='plan_thanks'): planReceipt(); ?>
<?php elseif($page==='travel_quotations'): planAdmin($u,(bool)$admin); ?>
<?php elseif($page==='my_quotations'): planMine($u); ?>
<?php elseif($page==='quotation'): planQuoteView($u,(bool)$admin); ?>
<?php elseif($page==='hotel_details'): onbHotelDetailsPage((bool)$admin); ?>
<?php elseif($page==='hotel_checkout'): onbHotelCheckoutView((bool)$admin); ?>
<?php elseif($page==='flight_checkout'): onbFlightCheckoutView((bool)$admin); ?>
<?php elseif(in_array($page,['flights','hotels'],true)): onbTravelView($page,(bool)$admin,$nuiteeSearch); ?>
<?php elseif($page==='trip'): $t=q('SELECT * FROM trips WHERE published=1 AND id=?',[(int)($_GET['id']??0)])->fetch();if(!$t){http_response_code(404);echo '<h2>Journey unavailable</h2>';}else{require __DIR__.'/journey-view.php';}
elseif($page==='contact'):?><h1>Where to next?</h1><?php form('enquire');field('name','Full name',$error?p('name'):'');field('email','Email',$error?p('email'):'','email');echo '<label>Phone number (optional)<input type="tel" name="phone" maxlength="60" value="'.h($error?p('phone'):'').'"></label>';?><label>Journey<select name="trip_id"><option value="0">General / custom trip</option><?php foreach(q('SELECT id,title FROM trips WHERE published=1') as $t):?><option value="<?=$t['id']?>" <?=((int)($_GET['id']??0)==$t['id'])?'selected':''?>><?=h($t['title'])?></option><?php endforeach;?></select></label><?php area('message','Tell us about your travel plans',$error?p('message'):substr((string)($_GET['travel_request']??''),0,1800));?><p>We use your contact details to respond to your enquiry. This is not a booking or payment.</p><p>Contact us at <a href="mailto:info@ournextboarding.com">info@ournextboarding.com</a>.</p><label><input type="checkbox" name="followup_email" value="1"> Email me one follow-up about this enquiry if it is still open.</label><button>Send enquiry</button></form>
<?php elseif($page==='thanks'):?><h2>Thank you for your interest.</h2><p>Your enquiry has been received.</p>
<?php elseif($page==='about'):?><h1>About Our Next Boarding</h1><p>We plan small-group tours and personalized travel itineraries. Our team helps travellers explore destinations, compare travel options and request itineraries suited to their dates and budget.</p><a class="btn" href="?page=trips">Explore tours</a> <a href="?page=contact">Contact our team</a><?php elseif($page==='faq'): require __DIR__.'/faq-content.php'; ?>
<?php elseif($page==='login'||$page==='register'||($page==='portal'&&!$u)): $reg=$page==='register';?><div class="auth-editorial"><div class="auth-story"><span>OUR NEXT BOARDING</span><h1>Your travel account.</h1><p>Manage your bookings, quotations and travel plans in one place.</p></div><div class="auth-panel"><h2><?=$reg?'Create an account':'Sign in'?></h2><p><?=$reg?'Register to manage your travel plans.':'Access your traveller account.'?></p><?php form($reg?'register':'login');if($reg)field('name','Full name');field('email','Email','','email');field('password','Password','','password');if($reg):?><small>Use at least 12 characters.</small><?php endif;?><button><?=$reg?'Create my account':'Sign in'?> →</button></form><?php if(!$reg):?><p><a href="?page=reset">Forgot password?</a></p><?php endif;?><p><?=$reg?'Already a member?':'New here?'?> <a href="?page=<?=$reg?'login':'register'?>"><?=$reg?'Sign in':'Create an account'?></a></p></div></div>
<?php elseif($page==='portal'&&$admin): businessDashboard($u,$admin); ?>
<?php elseif($page==='portal'):?><h2>Welcome, <?=h($u['name'])?></h2><p><a class="btn" href="?page=passport">My ONB Passport</a> <a class="btn" href="?page=earn_with_us">Earn With Us</a> <a class="btn" href="?page=my_quotations">My Quotations</a> <a href="?page=plan_trip">Plan a Trip</a></p><p><a href="?page=companion">Travel companion</a> · <a href="payments.php">Payments</a></p><?php foreach(q('SELECT t.id,t.title,t.dates,t.itinerary,t.inclusions,v.status,v.payment,v.details FROM travellers v JOIN trips t ON t.id=v.trip_id WHERE v.user_id=?',[$u['id']]) as $v):?><article><h3><?=h($v['title'])?></h3><p><?=h($v['status'])?> · <?=h($v['payment'])?></p><pre><?=h($v['itinerary'])?></pre><h3>What is included</h3><pre><?=h($v['inclusions'])?></pre><?php renderTripDetails($v['id']);?><pre><?=h($v['details'])?></pre></article><?php endforeach;?><?php form('logout');?><button>Sign out</button></form>
<?php elseif($page==='factor'):?><h1>Administrator verification</h1><?php form('security_factor');field('code','Email verification code');?><button>Verify</button></form><?php elseif($page==='verify_sent'):?><h1>Verify your email</h1><p>Check your inbox for the verification link.</p><?php elseif($page==='verify'):?><h1>Confirm your email</h1><?php form('security_verify');?><input type="hidden" name="code" value="<?=h($_GET['code']??'')?>"><button>Confirm email</button></form><?php elseif($page==='growth'): growthView($u,$admin); ?>
<?php elseif($page==='policies'): growthPolicies(); ?><section><h2>Website analytics</h2><p>We collect aggregate page counts, approximate session starts, broad traffic-source and device categories, and tour and quotation-page activity using the existing session. These analytics do not store full URLs, IP addresses, user identifiers or individual browsing histories. Browser Do Not Track and Global Privacy Control signals are respected by this analytics feature.</p></section>
<?php elseif($page==='travelhub'): launchView($u,$admin); ?>
<?php elseif($page==='reset_sent'):?><h1>Check your email</h1><p>If an eligible account exists and email is configured, a reset link will be sent.</p><?php elseif($page==='reset'):?><h1>Reset password</h1><?php if(isset($_GET['code'])):form('launch_reset');?><input type="hidden" name="code" value="<?=h($_GET['code'])?>"><?php field('password','New password (12 characters minimum)','','password');?><button>Reset password</button></form><?php else:form('launch_reset_request');field('email','Account email','','email');?><button>Request reset link</button></form><?php endif;?>
<?php elseif($page==='partners'): networkView($u,$admin); ?>
<?php elseif($page==='agentstudio'): premiumAgent($u,$admin); ?>
<?php elseif($page==='financecentre'): premiumFinance($u,$admin); ?>
<?php elseif($page==='my_offers'): offerCustomer($u,(bool)$admin); ?>
<?php elseif($page==='offer_admin'): offerAdmin($u,(bool)$admin); ?>
<?php elseif($page==='marketingcentre'): directMarketingView((bool)$admin); premiumMarketing($admin); ?>
<?php elseif($page==='marketing_unsubscribe'): directMarketingUnsubscribe(); ?>
<?php elseif($page==='rewards'): rewardView($u,$admin); ?>
<?php elseif($page==='destinations'||$page==='destination'): destinationView($page); ?>
<?php elseif($page==='companion'): companionView($u,(bool)$admin); ?>
<?php elseif($page==='travelspace'): premiumTravel($u,$admin); ?>
<?php elseif($page==='departures'): departureView($u,$admin); ?>
<?php elseif($page==='costing'): costingView($admin); ?>
<?php elseif($page==='bookings'): bookingView($u,$admin); ?>
<?php elseif($page==='followup-optout'): ?><h1>Enquiry follow-up preferences</h1><?php if(isset($_GET['done'])): ?><p>The opt-out request has been processed. Essential booking messages are unaffected.</p><?php else: form('crm_optout'); ?><input type="hidden" name="token" value="<?=h($_GET['token']??'')?>"><button>Turn off this enquiry reminder</button></form><?php endif; ?>
<?php elseif($page==='business'||$page==='analytics'): if($page==='analytics')insightView((bool)$admin); businessDashboard($u,$admin); ?>
<?php elseif($page==='concierge'): conciergeView($u,$admin); ?>
<?php elseif($page==='agents'): agentView($u,$admin); ?>
<?php elseif($page==='admin'&&$admin):?><span class="eyebrow">Management console</span><h1>Trip management</h1><p class="muted">Manage departures, enquiries and assigned travellers in one place.</p><div class="metrics"><?php foreach(['Total journeys'=>'SELECT COUNT(*) FROM trips','Published journeys'=>'SELECT COUNT(*) FROM trips WHERE published=1','New enquiries'=>"SELECT COUNT(*) FROM enquiries WHERE status='new'",'Traveller assignments'=>'SELECT COUNT(*) FROM travellers'] as $label=>$sql):?><article><span><?=h($label)?></span><strong><?=h(q($sql)->fetchColumn())?></strong></article><?php endforeach;?></div><h2>Trips</h2><?php $ts=q('SELECT * FROM trips ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);foreach(array_merge([[]],$ts) as $t):?><details><summary><?=h($t['title']??'Create a new trip')?></summary><?php form('trip');?><input type="hidden" name="id" value="<?=h($t['id']??0)?>"><?php foreach(['title'=>'Title','route'=>'Route','dates'=>'Dates','image'=>'Image URL','seats'=>'Seat capacity','price'=>'Internal price CAD','cost'=>'Estimated total cost CAD'] as $k=>$label) {if($k==='image'){echo '<label>Image URL<input name="image" value="'.h($t[$k]??'').'"></label>';}else field($k,$label,$t[$k]??(in_array($k,['seats','price','cost'])?0:''));}foreach(['description'=>'Overview','itinerary'=>'Day-by-day itinerary: one day per line. Format: Day 1 — Osaka | Arrival, activities, meals, overnight hotel. Repeat for each day.','inclusions'=>'What is included (one item per line)'] as $k=>$label)area($k,$label,$t[$k]??'');$d=empty($t['id'])?[]:tripDetails($t['id']);foreach(['activities'=>'Included activities (one per line)','optional_activities'=>'Optional activities and extra costs (one per line)','exclusions'=>'What is not included (one per line)'] as $k=>$label)area($k,$label,$d[$k]??'');?><label><input type="checkbox" name="published" <?=!empty($t['published'])?'checked':''?>> Publish</label><button>Save trip</button></form><?php if(!empty($t["id"])): routeAdmin($t); ?><h3>Before you go — booking notices</h3><?php form("save_notices");?><input type="hidden" name="id" value="<?=(int)$t["id"]?>"><?php $i=0;foreach(journeyNotices($t["id"]) as $label=>$body)area("notice_".$i++,$label==="Cancellation and refunds"?"Trip-specific cancellation & refund policy (deadlines, fees, deposit treatment and refund timelines)":$label,$body);?><button>Save booking notices</button></form><form method="post" enctype="multipart/form-data"><?=token()?><input type="hidden" name="action" value="itinerary_pdf"><input type="hidden" name="id" value="<?=(int)$t["id"]?>"><label>Upload or replace itinerary PDF (max 15 MB)<input type="file" name="pdf" accept="application/pdf,.pdf" required></label><button>Upload PDF</button><?php if(is_file(__DIR__."/../private/itineraries/".(int)$t["id"].".pdf")): ?><p>PDF uploaded.</p><?php endif; ?></form><?php endif; ?></details><?php endforeach;?>
<h2>Enquiries</h2><?php foreach(q('SELECT * FROM enquiries ORDER BY id DESC') as $e):?><article><strong><?=h($e['name'])?></strong><p><?=h($e['email'])?> · <?=h($e['status'])?></p><pre><?=h($e['message'])?></pre><?php form('lead');?><input type="hidden" name="id" value="<?=$e['id']?>"><select name="status"><?php foreach(['new','contacted','closed'] as $s):?><option <?=$s===$e['status']?'selected':''?>><?=$s?></option><?php endforeach;?></select><button>Update</button></form></article><?php endforeach;?>
<h2>Assign or update traveller</h2><?php form('assign');field('email','Registered traveller email','','email');?><label>Trip<select name="trip_id"><?php foreach($ts as $t):?><option value="<?=$t['id']?>"><?=h($t['title'])?></option><?php endforeach;?></select></label><?php field('status','Status','Enquiry');field('payment','Payment record','Not collected');area('details','Flight, hotel and packing details');?><button>Save traveller</button></form>
<h2>Traveller register</h2><?php foreach(q('SELECT u.name,u.email,t.title,v.status FROM travellers v JOIN users u ON u.id=v.user_id JOIN trips t ON t.id=v.trip_id') as $v):?><p><?=h(implode(' · ',$v))?></p><?php endforeach;?>
<?php else:http_response_code(404);?><h2>Page unavailable</h2><?php endif;?></main><footer><?php if(is_file(__DIR__."/brand-logo.webp")): ?><img class="onb-footer-logo" src="brand-logo.webp" width="180" height="120" alt="Our Next Boarding"><?php else: ?><strong>OUR NEXT BOARDING</strong><?php endif; ?><p>Group tours and personalized travel.</p><nav><a href="?page=trips">Journeys</a><a href="?page=destinations">Destinations</a><a href="?page=plan_trip">Plan a Trip</a><?php if($u):?><a href="?page=passport_info">ONB Passport</a><?php endif;?><a href="?page=flights">Flights</a><a href="?page=hotels">Hotels</a><a href="?page=faq">FAQ</a><a href="?page=contact">Contact</a></nav></footer></body></html>