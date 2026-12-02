<?php
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function expect($b,$m){if(!$b)throw new RuntimeException($m);}
require __DIR__.'/../public/experience-module.php';
ob_start();experienceNav(false,false,'home');$nav=ob_get_clean();
foreach(['Referral Rewards','ONB Passport','Earn With Us'] as $word)expect(!str_contains($nav,$word),'Guest menu contains '.$word);
expect(str_contains($nav,'Sign In'),'Guest sign-in missing');
function agentActive($id){return false;}
function form($action){echo '<form method="post">';}
ob_start();experienceNav(['id'=>123],false,'home');$nav=ob_get_clean();
foreach(['Referral Rewards','ONB Passport','Earn With Us','My quotations','Sign out'] as $word)expect(str_contains($nav,$word),'Account menu missing '.$word);
expect(str_contains(experienceImage('https://images.unsplash.com/photo-123abc?w=1600',480),'w=480'),'Image width');
expect(experienceImage('https://example.com/x.jpg?signature=abc',480)==='https://example.com/x.jpg?signature=abc','Preserve external URL');
expect(experienceShort('Hello world',6)==='Hello…','Truncation');
expect(experienceMeta('home',false)['index']===true,'Public metadata');
expect(experienceMeta('rewards',false)['index']===false,'Private metadata');
echo "Customer experience checks passed\n";
