<?php
if(!function_exists('q')){http_response_code(404);exit;}
function routeSetup():void{
 q("CREATE TABLE IF NOT EXISTS onb_itinerary_routes(trip_id INT PRIMARY KEY,stops TEXT NOT NULL,updated_by INT NOT NULL,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function routeParse(string $raw):array{
 if(strlen($raw)>10000)throw new RuntimeException('Route is too long.');$out=[];
 foreach(preg_split('/\R/u',trim($raw)) as $line){if(trim($line)==='')continue;$parts=array_map('trim',explode('|',$line));if(count($parts)!==3||!$parts[0]||strlen($parts[0])>100||!is_numeric($parts[1])||!is_numeric($parts[2]))throw new RuntimeException('Use one stop per line: name | latitude | longitude.');
 $lat=(float)$parts[1];$lon=(float)$parts[2];if(!is_finite($lat)||!is_finite($lon)||abs($lat)>85||abs($lon)>180)throw new RuntimeException('Invalid map coordinates.');$out[]=['name'=>$parts[0],'lat'=>$lat,'lon'=>$lon];}
 if(count($out)>30)throw new RuntimeException('Maximum 30 stops.');return $out;
}
function routeKnown(string $itinerary):array{
 // Only explicitly named destinations; do not infer a city from a country name.
 $known=['Osaka'=>[34.6937,135.5023],'Kyoto'=>[35.0116,135.7681],'Mount Fuji'=>[35.3606,138.7274],'Tokyo'=>[35.6762,139.6503],'Hong Kong'=>[22.3193,114.1694],'Cebu'=>[10.3157,123.8854],'Rome'=>[41.9028,12.4964],'Vatican City'=>[41.9029,12.4534],'Florence'=>[43.7696,11.2558],'Venice'=>[45.4408,12.3155],'Marrakech'=>[31.6295,-7.9811],'Casablanca'=>[33.5731,-7.5898],'Reykjavik'=>[64.1466,-21.9426],'Seoul'=>[37.5665,126.9780],'Busan'=>[35.1796,129.0756]];
 $out=[];foreach(preg_split('/\R/u',$itinerary) as $line){$title=explode('|',$line,2)[0];$matches=[];foreach($known as $name=>$xy){if(preg_match('/(?<!\p{L})'.preg_quote($name,'/').'(?!\p{L})/iu',$title,$m,PREG_OFFSET_CAPTURE))$matches[]=[$m[0][1],$name,$xy];}usort($matches,fn($a,$b)=>$a[0]<=>$b[0]);foreach($matches as [,$name,$xy]){if(($out[count($out)-1]['name']??null)===$name)continue;$out[]=['name'=>$name,'lat'=>$xy[0],'lon'=>$xy[1]];if(count($out)>=30)return $out;}}
 return $out;
}
function routeStops(array $trip):array{
 try{$raw=q('SELECT stops FROM onb_itinerary_routes WHERE trip_id=?',[$trip['id']])->fetchColumn();if($raw!==false)return json_decode($raw,true,512,JSON_THROW_ON_ERROR);}catch(PDOException $e){}return routeKnown($trip['itinerary']??'');
}
function routeSave($u,bool $admin):void{
 if(!$admin||!$u)throw new RuntimeException('Administrator access required.');routeSetup();$id=(int)p('id');if(!q('SELECT id FROM trips WHERE id=?',[$id])->fetchColumn())throw new RuntimeException('Trip unavailable.');
 $stops=routeParse(p('stops'));q('INSERT INTO onb_itinerary_routes(trip_id,stops,updated_by) VALUES(?,?,?) ON DUPLICATE KEY UPDATE stops=VALUES(stops),updated_by=VALUES(updated_by)',[$id,json_encode($stops,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$u['id']]);go('page=admin');
}
function routeAdmin(array $t):void{
 $rows=[];foreach(routeStops($t) as $s)$rows[]=$s['name'].' | '.$s['lat'].' | '.$s['lon'];echo '<h3>Interactive itinerary map</h3><p>Confirm the stops and their coordinates in travel order. Empty list hides the map. Suggested stops are recognized from itinerary headings and may be incomplete.</p>';form('route_save');echo '<input type="hidden" name="id" value="'.(int)$t['id'].'">';area('stops','Stop name | latitude | longitude',implode("\n",$rows));echo '<button>Save route</button></form>';
}
function routeProject(array $stops):array{
 if(!$stops)return [];$lons=[];$prev=null;foreach($stops as $s){$lon=(float)$s['lon'];if($prev!==null){while($lon-$prev>180)$lon-=360;while($lon-$prev< -180)$lon+=360;}$lons[]=$lon;$prev=$lon;}
 $lat=array_column($stops,'lat');$mid=(min($lat)+max($lat))/2;$factor=max(.08,cos(deg2rad($mid)));$dx=max(.1,(max($lons)-min($lons))*$factor);$dy=max(.1,max($lat)-min($lat));$scale=min(570/$dx,260/$dy);$out=[];foreach($stops as $i=>$s){$out[]=['x'=>round(320+($lons[$i]-(min($lons)+max($lons))/2)*$factor*$scale,2),'y'=>round(160-($s['lat']-$mid)*$scale,2)]+$s;}return $out;
}
function routeRender(array $trip):void{
 $stops=routeProject(routeStops($trip));if(!$stops)return;
 echo '<section id="j-route" class="onb-route" data-route><h2>Explore your route</h2><p>Destination overview. Lines show the sequence of stops, not actual flight or road routes.</p><div class="onb-route-frame"><svg viewBox="0 0 640 320" role="img" aria-label="Geographic schematic showing itinerary stop sequence"><defs><pattern id="route-grid" width="40" height="40" patternUnits="userSpaceOnUse"><path d="M40 0H0V40" fill="none" stroke="#d7e2d9" stroke-width="1"/></pattern></defs><rect width="640" height="320" rx="14" fill="#edf3ee"/><rect width="640" height="320" fill="url(#route-grid)"/><polyline fill="none" stroke="#567e65" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="6 6" points="';foreach($stops as $s)echo $s['x'].','.$s['y'].' ';echo '"/>';
 foreach($stops as $i=>$s){echo '<g class="onb-route-marker" data-route-marker="'.$i.'" transform="translate('.$s['x'].' '.$s['y'].')"><circle r="13" fill="#173b30" stroke="#fff" stroke-width="2"/><text y="4" text-anchor="middle" fill="white" font-size="11" font-family="sans-serif">'.($i+1).'</text></g>';}
 echo '</svg></div><ol class="onb-route-stops">';foreach($stops as $i=>$s){$url='https://www.openstreetmap.org/?mlat='.$s['lat'].'&mlon='.$s['lon'].'#map=10/'.$s['lat'].'/'.$s['lon'];echo '<li><button type="button" data-route-stop="'.$i.'" aria-pressed="false"><span>'.($i+1).'</span> '.h($s['name']).'</button><a href="'.h($url).'" target="_blank" rel="noopener noreferrer">View map ↗</a></li>';}echo '</ol><small>Suggested destination locations are approximate. Confirm the final itinerary before travel.</small></section>';
}
function insightSetup():void{
 static $ready=false;if($ready)return;q("CREATE TABLE IF NOT EXISTS onb_web_daily(day DATE NOT NULL,page VARCHAR(30) NOT NULL,trip_id INT NOT NULL DEFAULT 0,source VARCHAR(20) NOT NULL,device VARCHAR(12) NOT NULL,views BIGINT UNSIGNED NOT NULL DEFAULT 0,session_entries BIGINT UNSIGNED NOT NULL DEFAULT 0,sticky_arrivals BIGINT UNSIGNED NOT NULL DEFAULT 0,PRIMARY KEY(day,page,trip_id,source,device)) ENGINE=InnoDB");$ready=true;
}
function insightSource():string{
 if(isset($_GET['utm_source'])&&is_string($_GET['utm_source'])){$v=strtolower($_GET['utm_source']);if(in_array($v,['email','newsletter','onb_email'],true))return 'email';if(in_array($v,['facebook','instagram','tiktok','social'],true))return 'social';return 'campaign';}
 if(isset($_GET['ref'])||isset($_GET['invite']))return 'referral';
 $host=strtolower((string)parse_url($_SERVER['HTTP_REFERER']??'',PHP_URL_HOST));if(!$host||$host==='ournextboarding.com'||$host==='www.ournextboarding.com')return 'direct';if(preg_match('/(^|\.)(google\.[a-z.]+|bing\.com|duckduckgo\.com)$/D',$host))return 'search';if(preg_match('/(^|\.)(facebook\.com|instagram\.com|tiktok\.com|reddit\.com)$/D',$host))return 'social';return 'other';
}
function insightRecord(string $page,bool $admin):void{
 if($admin||($_SERVER['REQUEST_METHOD']??'')!=='GET'||!in_array($page,['home','trips','trip','plan_trip','flights','hotels','departures','contact','about','faq'],true)||($_SERVER['HTTP_DNT']??'')==='1'||($_SERVER['HTTP_SEC_GPC']??'')==='1')return;
 $ua=(string)($_SERVER['HTTP_USER_AGENT']??'');if(!$ua||preg_match('/bot|crawler|spider|preview|headless/i',$ua))return;$device=preg_match('/mobile|android|iphone|ipad/i',$ua)?'mobile':'desktop';
 $id=0;if(in_array($page,['trip','plan_trip'],true)){$id=max(0,(int)($_GET['id']??0));if($id&&!q('SELECT id FROM trips WHERE published=1 AND id=?',[$id])->fetchColumn())return;if($page==='trip'&&!$id)return;}
 $day=date('Y-m-d');$now=time();$new=($_SESSION['onb_web_day']??'')!==$day||$now-(int)($_SESSION['onb_web_last']??0)>1800;$source=$new?insightSource():($_SESSION['onb_web_source']??'direct');$sticky=$page==='plan_trip'&&($_GET['via']??'')==='sticky'?1:0;
 try{insightSetup();q("INSERT INTO onb_web_daily(day,page,trip_id,source,device,views,session_entries,sticky_arrivals) VALUES(?,?,?,?,?,1,?,?) ON DUPLICATE KEY UPDATE views=views+1,session_entries=session_entries+VALUES(session_entries),sticky_arrivals=sticky_arrivals+VALUES(sticky_arrivals)",[$day,$page,$id,$source,$device,$new?1:0,$sticky]);$_SESSION['onb_web_day']=$day;$_SESSION['onb_web_last']=$now;$_SESSION['onb_web_source']=$source;}catch(Throwable $e){error_log('ONB aggregate analytics unavailable');}
}
function insightView(bool $admin):void{
 if(!$admin)return;insightSetup();$days=(int)($_GET['days']??30);if(!in_array($days,[7,30,90],true))$days=30;$from=date('Y-m-d',strtotime('-'.($days-1).' days'));
 $tot=q('SELECT COALESCE(SUM(views),0) views,COALESCE(SUM(session_entries),0) sessions,COALESCE(SUM(sticky_arrivals),0) sticky FROM onb_web_daily WHERE day>=?',[$from])->fetch(PDO::FETCH_ASSOC);
 echo '<section class="onb-insights"><h2>Website analytics</h2><p>Aggregate activity since tracking was deployed. Sessions are approximate, not unique people; bots may remain. Admin views and privacy signals are excluded.</p><form method="get"><input type="hidden" name="page" value="analytics"><label>Reporting period<select name="days">';foreach([7,30,90] as $n)echo '<option value="'.$n.'"'.($n===$days?' selected':'').'>Last '.$n.' days</option>';echo '</select></label><button>Apply</button></form><div class="metrics">';
 foreach(['Page views'=>$tot['views'],'Session starts'=>$tot['sessions'],'Mobile booking-button arrivals'=>$tot['sticky'],'Enquiries created (all sources)'=>q('SELECT COUNT(*) FROM enquiries WHERE created_at>=?',[$from])->fetchColumn()] as $name=>$value)echo '<article><span>'.h($name).'</span><strong>'.h($value).'</strong></article>';echo '</div>';
 echo '<h3>Daily activity</h3>';$rows=q('SELECT day,SUM(views) n,SUM(session_entries) sessions FROM onb_web_daily WHERE day>=? GROUP BY day ORDER BY day',[$from])->fetchAll(PDO::FETCH_ASSOC);$max=max(1,...array_map(fn($r)=>(int)$r['n'],$rows));foreach($rows as $r)echo '<div class="insight-row"><span>'.h($r['day']).'</span><progress max="'.$max.'" value="'.(int)$r['n'].'"></progress><strong>'.(int)$r['n'].'</strong></div>';if(!$rows)echo '<p>No recorded traffic yet.</p>';
 foreach(['page'=>'Most viewed pages','source'=>'Session entry sources','device'=>'Device categories'] as $col=>$title){$metric=$col==='source'?'session_entries':'views';echo '<h3>'.h($title).'</h3>';foreach(q("SELECT $col label,SUM($metric) n FROM onb_web_daily WHERE day>=? GROUP BY $col ORDER BY n DESC LIMIT 20",[$from]) as $r)echo '<div class="insight-row"><span>'.h($r['label']).'</span><strong>'.(int)$r['n'].'</strong></div>';}
 echo '<h3>Popular tours</h3>';foreach(q("SELECT t.title,SUM(w.views) n FROM onb_web_daily w JOIN trips t ON t.id=w.trip_id WHERE w.day>=? AND w.page='trip' GROUP BY t.id,t.title ORDER BY n DESC LIMIT 20",[$from]) as $r)echo '<div class="insight-row"><span>'.h($r['title']).'</span><strong>'.(int)$r['n'].'</strong></div>';
 echo '<p>Enquiries are independent business totals, not attributed conversions. Referrer restrictions and session expiry can affect source estimates.</p></section>';
}
