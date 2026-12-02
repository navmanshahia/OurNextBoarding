<?php
// SMTP is opt-in; existing mail transport remains the default.
function onbPromoDesign(array $d):array{
 $theme=$d['theme']??'offer';if(!in_array($theme,['offer','departure','newsletter'],true))throw new RuntimeException('Invalid email template.');
 $heading=trim((string)($d['heading']??''));if(strlen($heading)>150)throw new RuntimeException('Email heading is too long.');
 $url=(string)($d['url']??'');if($url&&!preg_match('~^https://ournextboarding\.com/\?page=(?:trip&id=[1-9][0-9]*|plan_trip|trips|departures|my_offers)&utm_source=onb_email$~D',$url))throw new RuntimeException('Invalid promotional link.');
 $image=(string)($d['image']??'');$p=parse_url($image);if($image&&(!$p||($p['scheme']??'')!=='https'||!in_array($p['host']??'',['images.unsplash.com','ournextboarding.com','www.ournextboarding.com'],true)||isset($p['user'])||isset($p['port'])||strlen($image)>1000))throw new RuntimeException('Unsupported promotional image.');
 return ['theme'=>$theme,'heading'=>$heading,'url'=>$url,'image'=>$image];
}
function onbPromoHtml(array $d):string{
 $d=onbPromoDesign($d);$e=fn($s)=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');$labels=['offer'=>'EXCLUSIVE TRAVEL OFFER','departure'=>'UPCOMING DEPARTURES','newsletter'=>'TRAVEL INSPIRATION'];
 $html='<div style="background:#e9e2d3;padding:20px;color:#193e32"><small style="letter-spacing:2px">'.$labels[$d['theme']].'</small>'.($d['heading']?'<h2 style="font-family:Georgia,serif;font-size:28px">'.$e($d['heading']).'</h2>':'').'</div>';
 if($d['image'])$html.='<img src="'.$e($d['image']).'" alt="Destination inspiration" width="544" style="display:block;width:100%;max-width:544px;height:auto">';
 return $html;
}

function onbMail(array $c,string $to,string $subject,string $body,?string $replyTo=null,?string $ctaUrl=null,?string $ctaLabel=null,?array $promo=null):bool {
 if(!filter_var($to,FILTER_VALIDATE_EMAIL)||!filter_var($c['mail_from']??'',FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$subject))return false;
 if($replyTo!==null&&!filter_var($replyTo,FILTER_VALIDATE_EMAIL))return false;
 $from=$c['mail_from'];
 $button='';if($ctaUrl!==null){if(!preg_match('~^https://ournextboarding\.com/\?page=quotation&id=[1-9][0-9]*&key=[a-f0-9]{64}$~D',$ctaUrl)&&!preg_match('~^https://ournextboarding\.com/\?page=marketing_unsubscribe&key=[a-f0-9]{64}$~D',$ctaUrl))return false;$button='<p><a style="display:inline-block;padding:14px 22px;background:#193e32;color:#ffffff;text-decoration:none" href="'.htmlspecialchars($ctaUrl,ENT_QUOTES,'UTF-8').'">'.htmlspecialchars($ctaLabel??'View quotation',ENT_QUOTES,'UTF-8').'</a></p>';}
 $promoHeader='';$promoButton='';if($promo!==null){try{$promo=onbPromoDesign($promo);$promoHeader=onbPromoHtml($promo);if($promo['url'])$promoButton='<p><a style="display:inline-block;padding:14px 22px;background:#193e32;color:#ffffff;text-decoration:none" href="'.htmlspecialchars($promo['url'],ENT_QUOTES,'UTF-8').'">Explore the offer</a></p>';}catch(RuntimeException $e){return false;}}
 $html='<html><body style="background:#f5f3ed;font-family:Arial;padding:24px"><div style="max-width:600px;margin:auto;background:white;padding:28px"><div style="background:#193e32;color:white;padding:24px;letter-spacing:3px">OUR NEXT BOARDING</div>'.$promoHeader.'<h2 style="color:#193e32">'.htmlspecialchars($subject,ENT_QUOTES,'UTF-8').'</h2><p style="line-height:1.7">'.nl2br(htmlspecialchars($body,ENT_QUOTES,'UTF-8')).'</p>'.$promoButton.$button.'<hr><small>Extraordinary Destinations. Unforgettable Journeys.</small></div></body></html>';
 if(empty($c['smtp_enabled']))return mail($to,$subject,$html,"From: Our Next Boarding <".$from.">\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8".($replyTo!==null?"\r\nReply-To: ".$replyTo:""),'-f'.$from);
 try {
 require_once __DIR__.'/../vendor/autoload.php';
 $m=new \PHPMailer\PHPMailer\PHPMailer(true);
 $m->isSMTP();$m->Host=$c['smtp_host'];$m->Port=(int)($c['smtp_port']??465);$m->SMTPAuth=true;$m->Username=$c['smtp_user'];$m->Password=$c['smtp_password'];$m->SMTPSecure=$m->Port===465?'ssl':'tls';$m->Timeout=15;$m->CharSet='UTF-8';$m->setFrom($from,'Our Next Boarding');$m->addAddress($to);if($replyTo!==null)$m->addReplyTo($replyTo);$m->Subject=$subject;$m->isHTML(true);$m->Body=$html;$m->AltBody=($promo!==null?($promo['heading']."\n\n"):'').$body.($promo!==null&&$promo['url']?"\n\n".$promo['url']:'').($ctaUrl!==null?"\n\n".$ctaUrl:'');return $m->send();
 }catch(Throwable $e){error_log('Our Next Boarding SMTP submission failed');return false;}
}
