<?php
if(!function_exists('q')){http_response_code(404);exit;}
function directMarketingSetup():void{
 launchSetup();
 q("CREATE TABLE IF NOT EXISTS onb_direct_marketing(id BIGINT AUTO_INCREMENT PRIMARY KEY,request_key CHAR(32) NOT NULL UNIQUE,actor_id INT NOT NULL,user_id INT NOT NULL,recipient VARCHAR(254) NOT NULL,subject VARCHAR(150) NOT NULL,body TEXT NOT NULL,consent_at DATETIME NOT NULL,unsubscribe_hash CHAR(64) NOT NULL UNIQUE,status VARCHAR(16) NOT NULL DEFAULT 'sending',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX(user_id,created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function directMarketingAction($action,$u,bool $admin):void{
 global $c,$db;directMarketingSetup();
 if($action==='direct_unsubscribe'){
 $key=p('key');if(!preg_match('/^[a-f0-9]{64}$/D',$key))throw new RuntimeException('Invalid unsubscribe link.');
 $id=q('SELECT user_id FROM onb_direct_marketing WHERE unsubscribe_hash=?',[hash('sha256',$key)])->fetchColumn();if(!$id)throw new RuntimeException('Invalid unsubscribe link.');
 q('INSERT INTO onb_newsletter(user_id,subscribed) VALUES(?,0) ON DUPLICATE KEY UPDATE subscribed=0',[$id]);go('page=marketing_unsubscribe&done=1');
 }
 if(!$admin||!$u||$action!=='direct_send')throw new RuntimeException('Administrator access required.');securitySetup($db);
 $subject=p('subject');$body=p('body');$address=p('address');$key=p('request_key');$id=(int)p('recipient');
 if(!$subject||strlen($subject)>150||preg_match('/[\r\n]/',$subject)||!$body||strlen($body)>10000||strlen($address)<10||strlen($address)>300||p('confirm')!=='yes'||!preg_match('/^[a-f0-9]{32}$/D',$key)||!hash_equals($_SESSION['direct_marketing_key']??'',$key))throw new RuntimeException('Complete the message, valid business mailing address and confirmation.');
 if((int)q("SELECT COUNT(*) FROM onb_direct_marketing WHERE actor_id=? AND created_at>NOW()-INTERVAL 1 HOUR",[$u['id']])->fetchColumn()>=30)throw new RuntimeException('Hourly individual-send limit reached.');
 $theme=p('theme')?:'offer';$heading=p('heading');$trip=(int)p('promo_trip');$url='https://ournextboarding.com/?page=trips&utm_source=onb_email';$image='';
 if($trip){$t=q('SELECT * FROM trips WHERE id=? AND published=1',[$trip])->fetch(PDO::FETCH_ASSOC);if(!$t)throw new RuntimeException('Select a published tour.');$url='https://ournextboarding.com/?page=trip&id='.$trip.'&utm_source=onb_email';if(p('include_image')==='yes')$image=experienceImage(tripImage($t),720);}
 $promo=onbPromoDesign(['theme'=>$theme,'heading'=>$heading,'url'=>$url,'image'=>$image]);
 $raw=bin2hex(random_bytes(32));$db->beginTransaction();try{
 $target=q("SELECT u.id,u.email,n.changed_at FROM users u JOIN onb_newsletter n ON n.user_id=u.id AND n.subscribed=1 JOIN onb_email_verification v ON v.user_id=u.id AND v.verified_at IS NOT NULL WHERE u.id=? AND u.role='traveller' FOR UPDATE",[$id])->fetch(PDO::FETCH_ASSOC);
 if(!$target||!filter_var($target['email'],FILTER_VALIDATE_EMAIL))throw new RuntimeException('Recipient must be a verified customer opted in to travel offers.');
 $full=$body."\n\nOur Next Boarding\n".$address."\ninfo@ournextboarding.com\n\nUnsubscribe from travel offers: https://ournextboarding.com/?page=marketing_unsubscribe&key=".$raw;
 q('INSERT INTO onb_direct_marketing(request_key,actor_id,user_id,recipient,subject,body,consent_at,unsubscribe_hash) VALUES(?,?,?,?,?,?,?,?)',[$key,$u['id'],$id,$target['email'],$subject,$body."\n\n".$address."\n\nDesign: ".json_encode($promo,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE),$target['changed_at'],hash('sha256',$raw)]);$sendId=(int)$db->lastInsertId();$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 unset($_SESSION['direct_marketing_key']);
 // Recheck consent before submission, and do not automatically retry an ambiguous send.
 $ok=false;$status='suppressed';if(q('SELECT subscribed FROM onb_newsletter WHERE user_id=?',[$id])->fetchColumn()){$status='failed';try{$ok=onbMail($c,$target['email'],$subject,$full,'info@ournextboarding.com','https://ournextboarding.com/?page=marketing_unsubscribe&key='.$raw,'Unsubscribe',$promo);}catch(Throwable $e){error_log('Direct marketing submission failed');}if($ok)$status='submitted';}
 q('UPDATE onb_direct_marketing SET status=? WHERE id=?',[$status,$sendId]);$_SESSION['direct_marketing_notice']=$status==='submitted'?'Email submitted to mail transport.':($status==='suppressed'?'Send cancelled: recipient opted out.':'Email submission failed. Review transport settings before sending again.');go('page=marketingcentre');
}
function directMarketingView(bool $admin):void{
 global $c;if(!$admin)return;directMarketingSetup();securitySetup($GLOBALS['db']);$_SESSION['direct_marketing_key']=bin2hex(random_bytes(16));
 echo '<section class="onb-email-compose"><h2>Send a promotional email</h2><p>Send an individual branded offer to a verified customer who has opted in. An unsubscribe link is included automatically.</p>';
 if(isset($_SESSION['direct_marketing_notice'])){echo '<p role="status">'.h($_SESSION['direct_marketing_notice']).'</p>';unset($_SESSION['direct_marketing_notice']);}
 $recipients=q("SELECT u.id,u.name,u.email FROM users u JOIN onb_newsletter n ON n.user_id=u.id AND n.subscribed=1 JOIN onb_email_verification v ON v.user_id=u.id AND v.verified_at IS NOT NULL WHERE u.role='traveller' ORDER BY u.name,u.id")->fetchAll(PDO::FETCH_ASSOC);
 if(!$recipients)echo '<p>No verified, opted-in customers yet. You can preview designs; sending requires an eligible recipient.</p>';
 form('direct_send');echo '<input type="hidden" name="request_key" value="'.h($_SESSION['direct_marketing_key']).'"><label>Recipient<select name="recipient" required><option value="">Select customer</option>';foreach($recipients as $r)echo '<option value="'.(int)$r['id'].'">'.h($r['name'].' · '.$r['email']).'</option>';echo '</select></label>';
 echo '<div class="onb-designer"><div class="onb-designer-fields"><h3>Email designer</h3><label>Template<select name="theme"><option value="offer">Travel offer</option><option value="departure">Upcoming departure</option><option value="newsletter">Travel inspiration</option></select></label>';field('subject','Email subject');echo '<label>Hero heading<input name="heading" maxlength="150" placeholder="Discover Japan this spring"></label><label>Featured tour<select name="promo_trip"><option value="0">All tours</option>';foreach(q('SELECT * FROM trips WHERE published=1 ORDER BY title') as $t){$img=experienceImage(tripImage($t),720);$safe='';try{$safe=onbPromoDesign(['image'=>$img])['image'];}catch(RuntimeException $e){}echo '<option data-image="'.h($safe).'" value="'.(int)$t['id'].'">'.h($t['title']).'</option>';}echo '</select></label><label><input type="checkbox" name="include_image" value="yes"> Include featured tour image</label>';area('body','Offer details');echo '</div><div class="onb-email-preview" aria-label="Email design preview"><span class="preview-brand">OUR NEXT BOARDING</span><div class="preview-hero"><small data-preview-theme>EXCLUSIVE TRAVEL OFFER</small><h3 data-preview-heading>Your offer heading</h3></div><img data-preview-image alt="Destination inspiration" hidden><div class="preview-copy"><h3 data-preview-subject>Email subject</h3><p data-preview-body>Your offer details appear here.</p><span class="preview-cta">Explore the offer</span><small>Sender information and unsubscribe link included in the email.</small></div></div></div>';field('address','Business mailing address',(string)($c['mail_address']??''));echo '<label><input type="checkbox" name="confirm" value="yes" required> I confirm the message and sender details are accurate and ready to send.</label><button'.(!$recipients?' disabled':'').'>Send email</button></form></section>';
 echo '<section><h2>Individual email history</h2>';foreach(q('SELECT recipient,subject,status,created_at FROM onb_direct_marketing ORDER BY id DESC LIMIT 100') as $r)echo '<article><strong>'.h($r['subject']).'</strong><p>'.h($r['recipient'].' · '.$r['status'].' · '.$r['created_at']).'</p></article>';echo '</section>';
}
function directMarketingUnsubscribe():void{
 header('Cache-Control: no-store, private');echo '<h1>Email preferences</h1>';if(($_GET['done']??'')==='1'){echo '<p>You have unsubscribed from promotional travel emails.</p>';return;}
 $key=$_GET['key']??'';if(!is_string($key)||!preg_match('/^[a-f0-9]{64}$/D',$key)){echo '<p>Invalid unsubscribe link.</p>';return;}
 echo '<p>Stop receiving promotional travel emails. Booking-related communications are unaffected.</p>';form('direct_unsubscribe');echo '<input type="hidden" name="key" value="'.h($key).'"><button>Unsubscribe</button></form>';
}
