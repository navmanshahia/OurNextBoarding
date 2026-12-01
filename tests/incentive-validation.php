<?php
declare(strict_types=1);
function q($sql,$args=[]){throw new LogicException('No database expected');}
require __DIR__.'/../public/incentives-module.php';
function check($v,$msg){if(!$v)throw new RuntimeException($msg);}
$r=incentiveValidate(incentiveDefaults());
foreach([[0,0],[1,2],[2,2],[3,3],[5,4],[10,5],[25,5]] as [$n,$rate])check(incentiveTier($n,$r)['rate']===$rate,'tier '.$n);
check(incentiveCredit(350000,3)===10500,'loyalty credits');
check(incentiveCredit(12345,3)===370,'integer cents');
check(incentiveBonus('fixed',7500,10000,10000)===7500,'fixed booster');
check(incentiveBonus('percent',50,10000,15000)===7500,'percent booster');
check(incentiveBonus('percent',100,10000,30000)===10000,'cap');
check(incentiveRoom(350000,200000,20000,10000,30000,50000)===40000,'contribution');
check(incentiveRoom(100000,90000,10000,0,10000,0)===0,'negative contribution');
check(incentiveMaxMilestone($r)===50000,'conservative milestone reserve');
try{$bad=$r;$bad['tiers'][1][2]=21;incentiveValidate($bad);throw new LogicException('invalid rate accepted');}catch(RuntimeException $e){}
echo "Incentive calculations passed\n";
