<?php
declare(strict_types=1);
$dsn=getenv('ONB_TEST_DSN');if(!$dsn||!str_contains($dsn,'dbname=onb_incentive_test'))throw new RuntimeException('Use isolated test database only.');
$db=new PDO($dsn,getenv('ONB_TEST_USER')?:'root',getenv('ONB_TEST_PASSWORD')?:'', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
function q($sql,$args=[]){global $db;$s=$db->prepare($sql);$s->execute($args);return $s;}
function p($key){return trim((string)($_POST[$key]??''));}
function go($page){throw new LogicException('redirect:'.$page);}
function assertOnb($v,$msg){if(!$v)throw new RuntimeException($msg);}
foreach(explode(';',file_get_contents(__DIR__.'/../schema.sql')) as $sql)if(trim($sql)!=='')$db->exec($sql);
foreach(['agent-module','booking-module','growth-module','departure-module','customer-rewards','plan-module','privileges-module','incentives-module'] as $m)require __DIR__.'/../public/'.$m.'.php';
require __DIR__.'/../private/security.php';
agentSetup();agentExtrasSetup();bookingSetup();bookingPolicySetup();growthSetup();departureSetup();depCheckoutSetup();rewardSetup();privilegesSetup();incentiveSetup();securitySetup($db);
q("INSERT INTO users(id,email,name,password,role) VALUES(1,'admin@example.test','Test Admin','fixture','admin'),(2,'guest@example.test','Test Customer','fixture','traveller'),(3,'partner@example.test','Test Partner','fixture','traveller')");
q("INSERT INTO onb_email_verification(user_id,digest,expires_at,verified_at) VALUES(2,?,DATE_ADD(NOW(),INTERVAL 1 DAY),NOW())",[str_repeat('a',64)]);
q("INSERT INTO onb_agents(user_id,code) VALUES(3,'1234567890123456')");
$r=incentiveDefaults();$r['review_days']=0;q('INSERT INTO onb_passport_policies(rules,created_by) VALUES(?,1)',[json_encode($r)]);
q("INSERT INTO onb_incentive_packages(trip_id,loyalty_enabled,booster_enabled,cost_cents,floor_cents,other_cents,eligible_cents,countries) VALUES(1,1,1,200000,20000,10000,350000,'[\"Japan\"]')");
q("INSERT INTO onb_booster_campaigns(title,description,trip_id,mode,bonus,cap_cents,budget_cents,slots,min_cents,starts,ends,status) VALUES('Test','Fixture',1,'fixed',7500,10000,7500,1,350000,DATE_SUB(NOW(),INTERVAL 1 DAY),DATE_ADD(NOW(),INTERVAL 1 DAY),'active')");
function makeBooking(int $id,?int $agent):void{q("INSERT INTO onb_bookings(id,ref,trip_id,user_id,agent_id,stage,price) VALUES(?,?,1,2,?,'accepted',3500)",[$id,'TEST-'.$id,$agent]);}
function confirmFixture(int $id):void{global $db;$db->beginTransaction();$b=q('SELECT * FROM onb_bookings WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);incentiveConfirm($b);q("UPDATE onb_bookings SET stage='confirmed' WHERE id=?",[$id]);$db->commit();}
function completeFixture(int $id):void{global $db;$db->beginTransaction();q("INSERT INTO onb_booking_money(booking_id,kind,amount,reference) VALUES(?,'payment',3500,'fixture')",[$id]);incentiveComplete($id);q("UPDATE onb_bookings SET stage='completed' WHERE id=?",[$id]);$db->commit();}
function qualifyFixture(int $id):void{global $db;$db->beginTransaction();try{incentiveQualify($id,1);$db->commit();}catch(Throwable $e){$db->rollBack();throw $e;}}
makeBooking(1,3);confirmFixture(1);
assertOnb((int)q('SELECT reserved_cents FROM onb_booster_awards WHERE booking_id=1')->fetchColumn()===7500,'reservation');
assertOnb((int)q('SELECT rate FROM onb_passport_bookings WHERE booking_id=1')->fetchColumn()===0,'initial rate');
makeBooking(2,3);confirmFixture(2);assertOnb(!q('SELECT booking_id FROM onb_booster_awards WHERE booking_id=2')->fetchColumn(),'capacity');
completeFixture(1);qualifyFixture(1);
assertOnb(incentiveTripCount(2)===1&&incentiveWallet(2)['available']===5000,'first milestone');
try{qualifyFixture(1);throw new LogicException('duplicate qualification');}catch(RuntimeException $e){}
q("INSERT INTO onb_agent_leads(id,agent_id,trip_id,name,email,stage,notes) VALUES(10,3,1,'Test Customer','guest@example.test','won','fixture')");
q('INSERT INTO onb_booking_agent_link VALUES(1,10)');$old=q('SELECT * FROM onb_agent_leads WHERE id=10')->fetch(PDO::FETCH_ASSOC);$_POST=[];agentVerify($old,'won','approved','');
assertOnb(privilegesCents(q('SELECT commission FROM onb_agent_leads WHERE id=10')->fetchColumn())===17500,'combined commission');
makeBooking(3,null);confirmFixture(3);assertOnb((int)q('SELECT rate FROM onb_passport_bookings WHERE booking_id=3')->fetchColumn()===2,'prospective silver rate');completeFixture(3);qualifyFixture(3);
assertOnb(incentiveWallet(2)['available']===12000,'loyalty issuance');
assertOnb((int)q('SELECT COUNT(DISTINCT country) FROM onb_passport_stamps WHERE user_id=2')->fetchColumn()===1,'unique country count');
q("INSERT INTO onb_bookings(id,ref,trip_id,user_id,stage,price) VALUES(4,'TEST-4',1,2,'quote',3500)");
$customer=['id'=>2,'role'=>'traveller','email'=>'guest@example.test','name'=>'Test Customer'];$admin=['id'=>1,'role'=>'admin','email'=>'admin@example.test'];
function runAction($action,$user,$admin,$post){$_POST=$post;try{incentiveAction($action,$user,$admin);}catch(LogicException $e){if(!str_starts_with($e->getMessage(),'redirect:'))throw $e;}}
runAction('inc_reserve',$customer,false,['booking_id'=>'4','amount'=>'50']);
assertOnb(incentiveWallet(2)['reserved']===5000&&incentiveWallet(2)['available']===7000,'credit reservation');
runAction('inc_redemption',$admin,true,['booking_id'=>'4','decision'=>'apply','review'=>'yes']);
assertOnb(privilegesCents(q('SELECT price FROM onb_bookings WHERE id=4')->fetchColumn())===345000,'applied quote');
runAction('inc_redemption',$admin,true,['booking_id'=>'4','decision'=>'release','review'=>'yes']);
assertOnb(incentiveWallet(2)['available']===12000&&privilegesCents(q('SELECT price FROM onb_bookings WHERE id=4')->fetchColumn())===350000,'release');
runAction('inc_reverse',$admin,true,['booking_id'=>'3','reason'=>'Fixture cancellation reconciliation']);
assertOnb(incentiveWallet(2)['available']===5000&&incentiveTripCount(2)===1,'reconciliation');
echo "Isolated incentive database fixture passed\n";
