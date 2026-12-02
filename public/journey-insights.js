(()=>{'use strict';
for(const root of document.querySelectorAll('[data-route]')){
 const canvas=root.querySelector('[data-route-map]'),status=root.querySelector('[data-map-status]'),reset=root.querySelector('[data-map-reset]'),buttons=[...root.querySelectorAll('[data-route-stop]')];
 const fail=()=>{root.classList.add('map-unavailable');status.hidden=false;status.replaceChildren();const title=document.createElement('strong');title.textContent='Explore the destinations';const p=document.createElement('p');p.textContent='The interactive map is temporarily unavailable. Open any destination map from the itinerary list.';status.append(title,p);reset.hidden=true;};
 let initialized=false;
 const init=()=>{if(initialized)return;initialized=true;if(!window.L){fail();return;}let map;
 try{
 const stops=JSON.parse(root.dataset.stops);if(!Array.isArray(stops)||!stops.length||stops.some(s=>typeof s.name!=='string'||!Number.isFinite(s.lat)||!Number.isFinite(s.lon)))throw Error('Invalid route');
 const reduce=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
 const points=[];let prev=null;for(const s of stops){let lon=s.lon;if(prev!==null){while(lon-prev>180)lon-=360;while(lon-prev< -180)lon+=360;}points.push([s.lat,lon]);prev=lon;}
 map=L.map(canvas,{scrollWheelZoom:false,zoomControl:true,attributionControl:true,zoomAnimation:!reduce,fadeAnimation:!reduce,markerZoomAnimation:!reduce,maxZoom:18,minZoom:2});
 const bounds=L.latLngBounds(points);const overview=()=>{map.closePopup();map.fitBounds(bounds,{padding:[42,42],maxZoom:10,animate:!reduce});buttons.forEach(b=>b.setAttribute('aria-pressed','false'));markers.forEach((m,i)=>m.setIcon(icon(i,false)));};
 const tiles=L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:18,attribution:'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',referrerPolicy:'strict-origin'});
 let loaded=false,timeout;
 tiles.on('tileload',()=>{loaded=true;clearTimeout(timeout);status.hidden=true;root.classList.remove('map-unavailable');reset.hidden=false;});
 tiles.on('load',()=>{if(!loaded){clearTimeout(timeout);fail();}});
 const icon=(i,active)=>L.divIcon({className:'onb-map-pin'+(active?' is-selected':''),html:String(i+1),iconSize:[32,32],iconAnchor:[16,16],popupAnchor:[0,-17]});
 if(points.length>1){L.polyline(points,{color:'#fff',weight:7,opacity:.88,interactive:false}).addTo(map);L.polyline(points,{color:'#245943',weight:3.5,opacity:.95,dashArray:'8 8',interactive:false}).addTo(map);}
 const markers=points.map((p,i)=>{const marker=L.marker(p,{icon:icon(i,false),title:stops[i].name,alt:'Stop '+(i+1)+': '+stops[i].name,keyboard:true}).addTo(map);const label=document.createElement('div');label.className='onb-map-popup';const n=document.createElement('small');n.textContent='STOP '+String(i+1).padStart(2,'0');const name=document.createElement('strong');name.textContent=stops[i].name;label.append(n,name);marker.bindPopup(label);return marker;});
 const select=(i,zoom)=>{buttons.forEach((b,j)=>b.setAttribute('aria-pressed',String(j===i)));markers.forEach((m,j)=>{m.setIcon(icon(j,j===i));m.setZIndexOffset(j===i?1000:0);});if(zoom)map.setView(points[i],Math.max(map.getZoom(),11),{animate:!reduce});markers[i].openPopup();};
 buttons.forEach((b,i)=>b.addEventListener('click',()=>select(i,true)));markers.forEach((m,i)=>m.on('click',()=>select(i,false)));reset.addEventListener('click',overview);overview();tiles.addTo(map);
 timeout=setTimeout(()=>{if(!loaded)fail();},12000);
 if('ResizeObserver'in window)new ResizeObserver(()=>map.invalidateSize({pan:false})).observe(canvas);
 }catch(e){if(map)map.remove();fail();}
 };
 if('IntersectionObserver'in window){const observer=new IntersectionObserver(entries=>{if(entries.some(e=>e.isIntersecting)){observer.disconnect();init();}},{rootMargin:'180px'});observer.observe(root);}else init();
}
const designer=document.querySelector('.onb-designer');if(!designer)return;const form=designer.closest('form');if(!form)return;const field=n=>form.elements.namedItem(n);const show=(selector,value)=>{const el=designer.querySelector(selector);if(el)el.textContent=value};const labels={offer:'EXCLUSIVE TRAVEL OFFER',departure:'UPCOMING DEPARTURES',newsletter:'TRAVEL INSPIRATION'};
const refresh=()=>{show('[data-preview-theme]',labels[field('theme').value]||labels.offer);show('[data-preview-heading]',field('heading').value||'Your offer heading');show('[data-preview-subject]',field('subject').value||'Email subject');show('[data-preview-body]',field('body').value||'Your offer details appear here.');const image=designer.querySelector('[data-preview-image]');const url=field('promo_trip').selectedOptions[0]?.dataset.image||'';if(field('include_image').checked&&url){if(image.getAttribute('src')!==url)image.src=url;image.hidden=false}else{image.hidden=true;image.removeAttribute('src')}};form.addEventListener('input',refresh);form.addEventListener('change',refresh);refresh();
})();