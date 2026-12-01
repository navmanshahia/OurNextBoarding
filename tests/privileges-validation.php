<?php
declare(strict_types=1);
function q($sql,$args=[]){throw new LogicException('No database expected');}
require __DIR__.'/../public/privileges-module.php';
function verify($v,$msg){if(!$v)throw new RuntimeException($msg);}
$r=privilegesValidate(privilegesDefaults());
foreach([[0,0,0,0],[5,5000,5,0],[10,15000,10,0],[20,35000,15,0],[35,60000,20,0],[49,60000,20,0],[50,100000,20,1],[99,100000,20,1],[100,200000,25,2],[150,300000,25,3],[200,400000,30,4],[250,500000,30,5]] as [$n,$c,$pct,$trips]){$t=privilegesTarget($n,$r);verify($t['credit']===$c&&$t['discount']===$pct&&$t['trips']===$trips,'milestone '.$n);}
verify(privilegesTarget(10,$r)['credit']-privilegesTarget(5,$r)['credit']===10000,'increment');
$p=['retail_cents'=>200000,'cost_cents'=>150000,'floor_cents'=>170000,'allow_discount'=>1,'allow_credit'=>1,'allow_trip'=>1];$t=privilegesTarget(50,$r);
verify(privilegesPersonalPrice($p,$r,$t,'discount')===[30000,170000],'margin floor');
verify(privilegesPersonalPrice($p,$r,$t,'credit',100000)===[30000,170000],'credit cap');
verify(privilegesPersonalPrice($p,$r,$t,'trip')===[200000,0],'complimentary capped');
$p['cost_cents']=250000;try{privilegesPersonalPrice($p,$r,$t,'trip');throw new LogicException('over-cap cost accepted');}catch(RuntimeException $e){}
echo "Partner privilege calculation checks passed\n";
