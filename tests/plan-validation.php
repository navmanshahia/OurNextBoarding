<?php
declare(strict_types=1);
function q($sql,$args=[]){throw new LogicException('Database access is not expected in these tests');}
require __DIR__.'/../public/plan-module.php';
function expect($v,$message){if(!$v)throw new RuntimeException($message);}
expect(planMoney('12.34')===1234,'cents conversion');
expect(planMoney('0.1')===10,'single decimal conversion');
try{planMoney('-2');throw new LogicException('negative money accepted');}catch(RuntimeException $e){}
try{planMoney('2.333');throw new LogicException('fractional cents accepted');}catch(RuntimeException $e){}
$_POST=['destination'=>'Japan','departure'=>'YVR','flexible_dates'=>'1','duration'=>'7','adults'=>'2','children'=>'0','group'=>'Couple','style'=>'Independent self-guided trip','currency'=>'CAD','budget_type'=>'Per traveller','min_budget'=>'1000','max_budget'=>'2000','comfort'=>'Comfort','services'=>['Flights','Hotels'],'phone'=>'555-0100','contact'=>'Email','privacy'=>'1'];
$d=planPreferences();expect($d['destination']==='Japan'&&$d['adults']===2&&count($d['services'])===2,'structured preferences');
$_POST['max_budget']='500';try{planPreferences();throw new LogicException('invalid budget accepted');}catch(RuntimeException $e){}
$_POST=['overview'=>'A trip','payment_schedule'=>'Deposit now','terms'=>'Subject to availability','item_name'=>['Flights','Hotel'],'item_qty'=>['2','3'],'item_price'=>['100.25','20.00'],'item_cost'=>['80.00','10.00'],'deposit'=>'50'];
[$d,$total,$deposit,$cost]=planQuoteData();expect($total===26050&&$deposit===5000&&$cost===19000,'quote totals');
echo "Plan validation and calculation checks passed\n";
