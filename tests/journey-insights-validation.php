<?php
function q($sql,$args=[]){throw new LogicException('No database needed');}
require __DIR__.'/../public/journey-insights.php';
require __DIR__.'/../private/mailer.php';
function expect($v,$m){if(!$v)throw new RuntimeException($m);}
$s=routeKnown("Osaka and Kyoto\nMount Fuji region\nTokyo\nHong Kong stopover");expect(array_column($s,'name')===['Osaka','Kyoto','Mount Fuji','Tokyo','Hong Kong'],'Ordered known route');
expect(routeKnown('Japan only')===[],'No inferred city');
$p=routeProject(routeParse("Tokyo | 35.67 | 139.65\nVancouver | 49.28 | -123.12"));foreach($p as $v)expect($v['x']>=0&&$v['x']<=640&&$v['y']>=0&&$v['y']<=320,'Projection bounds');
try{routeParse('Bad | 100 | 1');throw new LogicException('Invalid coordinate accepted');}catch(RuntimeException $e){}
$promo=onbPromoDesign(['theme'=>'offer','heading'=>'<script>x</script>','url'=>'https://ournextboarding.com/?page=trip&id=2&utm_source=onb_email','image'=>'https://images.unsplash.com/photo-test?w=720']);expect(str_contains(onbPromoHtml($promo),'&lt;script&gt;'),'Escaped heading');
try{onbPromoDesign(['url'=>'https://evil.example/']);throw new LogicException('Invalid link accepted');}catch(RuntimeException $e){}
$_GET=['utm_source'=>'onb_email'];expect(insightSource()==='email','Email attribution');$_GET=['ref'=>'secret'];expect(insightSource()==='referral','Coarse referral source');
echo "Route and email design checks passed\n";
