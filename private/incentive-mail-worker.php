<?php
// CLI only. Use the existing private configuration and branded mailer.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$c=require __DIR__.'/config.php';require __DIR__.'/mailer.php';
$db=new PDO($c['dsn'],$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
function q($sql,$args=[]){global $db;$s=$db->prepare($sql);$s->execute($args);return $s;}
require __DIR__.'/../public/incentives-module.php';
incentiveSetup();
if(!q("SELECT GET_LOCK('onb_incentive_mail',0)")->fetchColumn())exit;
try{
 foreach(q("SELECT n.id,n.subject,n.body,u.email FROM onb_incentive_notifications n JOIN users u ON u.id=n.user_id JOIN onb_email_verification v ON v.user_id=u.id AND v.verified_at IS NOT NULL WHERE n.mail_status='pending' ORDER BY n.id LIMIT 100") as $n){
  if(!q("UPDATE onb_incentive_notifications SET mail_status='sending',attempts=attempts+1,attempted_at=NOW() WHERE id=? AND mail_status='pending'",[$n['id']])->rowCount())continue;
  $ok=false;try{$ok=onbMail($c,$n['email'],$n['subject'],$n['body']."\n\nView your account: https://ournextboarding.com/?page=portal");}catch(Throwable $e){error_log('ONB incentive notification submission failed: '.$n['id']);}
  q("UPDATE onb_incentive_notifications SET mail_status=? WHERE id=? AND mail_status='sending'",[$ok?'submitted':'failed',$n['id']]);
 }
}finally{q("SELECT RELEASE_LOCK('onb_incentive_mail')");}
