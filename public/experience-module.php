<?php
if(!function_exists('h')){http_response_code(404);exit;}
function experienceLinks(array $links):void{foreach($links as $href=>$label)echo '<a href="'.h($href).'">'.h($label).'</a>';}
function experienceGroup(string $label,array $links,string $page,bool $sidebar=false):void{
 $open=false;foreach($links as $href=>$v){parse_str((string)parse_url($href,PHP_URL_QUERY),$query);if(($query['page']??null)===$page)$open=true;}
 echo '<details class="'.($sidebar?'onb-side-group':'onb-nav-group').'"'.($sidebar&&$open?' open':'').'><summary>'.h($label).'<span class="onb-chevron" aria-hidden="true"></span></summary><div class="onb-menu-links">';experienceLinks($links);echo '</div></details>';
}
function experienceNav($u,bool $admin,string $page):void{
 echo '<nav class="onb-main-nav" aria-label="Main navigation">';
 experienceGroup('Tours',['?page=trips'=>'Explore tours','?page=destinations'=>'Destination guides','?page=departures'=>'Upcoming departures','?page=saved'=>'Saved journeys'],$page);
 experienceLinks(['?page=flights'=>'Flights','?page=hotels'=>'Hotels','?page=plan_trip'=>'Plan a Trip']);
 experienceGroup('About',['?page=about'=>'About us','?page=faq'=>'FAQ','?page=policies'=>'Travel policies','?page=contact'=>'Contact us'],$page);
 if(!$u)echo '<a class="onb-account" href="?page=login">Sign In</a>';
 else{
 $links=['?page=portal'=>$admin?'Admin dashboard':'My account','?page=bookings'=>$admin?'Bookings & finance':'My bookings'];
 if($admin)$links+=['?page=business'=>'Business centre','?page=marketingcentre'=>'Marketing centre','?page=offer_admin'=>'Personalized offers','?page=travelhub'=>'Email marketing','?page=incentive_admin'=>'Rewards & incentives'];
 else{$links+=['?page=my_quotations'=>'My quotations','?page=my_offers'=>'My travel offers','?page=passport'=>'ONB Passport','?page=passport_info'=>'Membership benefits','?page=rewards'=>'Referral Rewards','?page=earn_with_us'=>'Earn With Us','?page=partners'=>'Partner centre','?page=companion'=>'Travel companion','?page=travelspace'=>'Travel space','?page=concierge'=>'Support','?page=travelhub'=>'Email preferences'];if(agentActive($u['id']))$links+=['?page=partner_privileges'=>'Partner Privileges','?page=boosters'=>'Boosted Opportunities','?page=agents'=>'Agent workspace'];}
 echo '<details class="onb-nav-group onb-account-group"><summary>My Account<span class="onb-chevron" aria-hidden="true"></span></summary><div class="onb-menu-links">';experienceLinks($links);form('logout');echo '<button class="onb-nav-signout">Sign out</button></form></div></details>';
 }echo '</nav>';
}
function experienceSidebar($u,bool $admin,string $page):void{
 echo '<aside class="side onb-side" aria-label="Account navigation"><small>WORKSPACE</small>';
 experienceLinks(['?page=portal'=>$admin?'Dashboard':'My journeys']);
 if($admin){
 $groups=['Business'=>['?page=business'=>'Business command centre','operations.php'=>'Business overview','?page=analytics'=>'Business analytics','crm.php'=>'Customer CRM'],'Travel operations'=>['?page=admin'=>'Trip management','?page=departures'=>'Departure management','?page=costing'=>'Profitability planner','?page=travel_quotations'=>'Travel quotations','?page=bookings'=>'Bookings & finance','payments.php'=>'Payments & invoice designer','?page=financecentre'=>'Finance centre'],'Marketing & rewards'=>['?page=marketingcentre'=>'Marketing centre','?page=offer_admin'=>'Personalized offers','?page=travelhub'=>'Communications & marketing','?page=growth'=>'Discounts & marketing','?page=rewards'=>'Customer rewards','?page=incentive_admin'=>'Rewards & incentives'],'Partners & support'=>['?page=agents'=>'Agent management','?page=agentstudio'=>'Agent studio','?page=partner_privileges'=>'Partner Privileges','?page=partners'=>'Partner centre','?page=concierge'=>'Concierge inbox']];
 }else{
 $groups=['My travel'=>['?page=bookings'=>'My bookings','?page=my_quotations'=>'My quotations','?page=my_offers'=>'My travel offers','?page=plan_trip'=>'Plan a Trip','?page=companion'=>'Travel companion','?page=travelspace'=>'Travel space','?page=growth'=>'Document vault','operations.php'=>'Packing & operations','payments.php'=>'My payments & invoices'],'Rewards'=>['?page=passport'=>'My ONB Passport','?page=rewards'=>'Referral Rewards','?page=earn_with_us'=>'Earn With Us','?page=partners'=>'Partner centre'],'Support'=>['?page=concierge'=>'Boarding Concierge','?page=travelhub'=>'Travel hub & email preferences']];
 if(agentActive($u['id']))$groups['Partner workspace']=['?page=partner_privileges'=>'Partner earnings & privileges','?page=boosters'=>'Boosted Opportunities','?page=agents'=>'Agent workspace','?page=agentstudio'=>'Agent studio'];
 }
 foreach($groups as $label=>$links)experienceGroup($label,$links,$page,true);experienceLinks(['?page=home'=>'View website']);echo '</aside>';
}
function experienceShort(string $s,int $limit):string{
 $s=trim(preg_replace('/\s+/u',' ',strip_tags($s))??'');if(preg_match('/^.{0,'.($limit-1).'}$/us',$s))return $s;
 if(preg_match('/^.{1,'.($limit-1).'}/us',$s,$m))return rtrim($m[0]).'…';return '';
}
function experienceImage(string $url,int $width):string{
 $parts=parse_url($url);if(!$parts||($parts['scheme']??'')!=='https'||($parts['host']??'')!=='images.unsplash.com'||isset($parts['user'],$parts['port'])||!preg_match('~^/photo-[A-Za-z0-9-]+$~D',$parts['path']??''))return $url;
 parse_str($parts['query']??'',$query);$query['auto']='format';$query['fit']='crop';$query['w']=$width;$query['q']=80;return 'https://images.unsplash.com'.$parts['path'].'?'.http_build_query($query);
}
function experienceImageAttrs(string $url,bool $hero=false):string{
 $width=$hero?1440:720;$src=experienceImage($url,$width);$out=' src="'.h($src).'" decoding="async" '.($hero?'fetchpriority="high"':'loading="lazy"');
 if($src!==$url||experienceImage($url,480)!==$url){$out.=' srcset="'.h(experienceImage($url,480).' 480w, '.experienceImage($url,720).' 720w, '.experienceImage($url,1080).' 1080w, '.experienceImage($url,1440).' 1440w').'" sizes="'.($hero?'(max-width: 760px) 100vw, 55vw':'(max-width: 600px) 100vw, (max-width: 1000px) 50vw, 33vw').'"';}
 return $out;
}
function experienceMeta(string $page,bool $signed):array{
 $titles=['home'=>'Group Tours & Personalized Travel','trips'=>'Explore Tours','plan_trip'=>'Plan a Trip','flights'=>'Search Flights','hotels'=>'Search Hotels','departures'=>'Upcoming Departures','about'=>'About Us','faq'=>'Frequently Asked Questions','policies'=>'Travel Policies','contact'=>'Contact Us','passport_info'=>'ONB Passport','passport'=>'My ONB Passport','earn_with_us'=>'Travel Partner Programme','rewards'=>'Referral Rewards','login'=>'Sign In','register'=>'Create Account','portal'=>'Traveller Portal','saved'=>'Saved Journeys','destinations'=>'Destination Guides','companion'=>'My Travel Companion'];
 $desc=['home'=>'Explore small-group tours, flights, hotels and personalized travel planning with Our Next Boarding.','trips'=>'Discover our published group tours, itineraries and upcoming departures. Request a personalized quote.','plan_trip'=>'Request a personalized travel itinerary based on your destination, dates and budget.','flights'=>'Search and compare flight options for your preferred travel dates.','hotels'=>'Find accommodation by destination and travel dates.','departures'=>'Explore upcoming departures and request a booking quotation.','about'=>'Learn about Our Next Boarding and our travel planning services.','faq'=>'Find answers about travel arrangements, reservations, payment, visas and more.','policies'=>'Review travel, privacy and booking policies.','contact'=>'Contact our travel team for itinerary, booking or general enquiries.','destinations'=>'Explore destination guides, seasonal travel ideas and published tours with Our Next Boarding.'];
 $indexable=['home','trips','trip','destinations','destination','plan_trip','flights','hotels','departures','about','faq','policies','contact'];
 $index=in_array($page,$indexable,true);$canonical='https://ournextboarding.com/'.($page==='home'?'':'?page='.rawurlencode($page));$title=$titles[$page]??'Travel Services';$description=$desc[$page]??'Our Next Boarding travel services.';
 if($page==='trip'){$id=(int)($_GET['id']??0);$t=q('SELECT title,description FROM trips WHERE id=? AND published=1',[$id])->fetch(PDO::FETCH_ASSOC);if($t){$title=$t['title'];$description=experienceShort($t['description'],155)?:'Explore the itinerary and request a quote for '.$t['title'].'.';$canonical.='&id='.$id;}else $index=false;}
 if($page==='destination'&&function_exists('destinationGuides')){$slug=is_string($_GET['country']??null)?$_GET['country']:'';$g=destinationGuides()[$slug]??null;if($g){$title='Discover '.$g['name'];$description=experienceShort($g['intro'],155);$canonical.='&country='.rawurlencode($slug);}else $index=false;}
 return ['title'=>$title.' | Our Next Boarding','description'=>$description,'canonical'=>$canonical,'index'=>$index&&!$signed];
}
