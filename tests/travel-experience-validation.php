<?php
function q($sql,$args=[]){throw new LogicException('No database needed');}
require __DIR__.'/../public/travel-experience.php';
function expect($v,$msg){if(!$v)throw new RuntimeException($msg);}
$g=destinationGuides();
expect(count($g)===6,'guide count');
expect(destinationMatch(['title'=>'Cherry blossom','route'=>'Tokyo to Kyoto'],$g['japan']),'explicit route match');
expect(!destinationMatch(['title'=>'Italian inspiration','route'=>'Vancouver'],$g['italy']),'no substring match');
expect(destinationMatch(['title'=>'Rome & Vatican','route'=>'Rome'],$g['italy']),'Italy route');
expect(destinationCover([['image'=>'javascript:alert(1)']])===null,'no unsafe image URL');
expect(destinationCover([['image'=>'https://example.test/a.jpg']])==='https://example.test/a.jpg','explicit image');
expect(companionCountdown('2027-03-28','2027-03-01')===27,'countdown');
expect(companionCountdown('2027-03-28','2027-03-28')===0,'departure day');
expect(companionCountdown('2027-03-28','2027-03-29')===-1,'past departure');
expect(companionCountdown('2027-02-29','2027-02-01')===null,'invalid date');
expect(companionCountdown(null,'2027-03-01')===null,'unknown date');
echo "Travel experience checks passed\n";
