(()=>{'use strict';
const fmt=new Intl.NumberFormat('en-CA',{style:'currency',currency:'CAD',currencyDisplay:'narrowSymbol'});
const money=c=>'CAD '+fmt.format(c/100);
const num=(el,max)=>{if(!el||!el.validity.valid||el.value==='')return null;const n=Number(el.value);return Number.isInteger(n)&&n>=0&&n<=max?n:null};
const write=(root,attr,value)=>{const node=root.querySelector('['+attr+']');if(node)node.textContent=String(value)};
for(const root of document.querySelectorAll('[data-loyalty-calculator]')){try{
const tiers=JSON.parse(root.dataset.tiers);const spend=root.querySelector('[name=spend]'),level=root.querySelector('[name=level]');
const render=()=>{const s=num(spend,1000000),n=num(level,10000);if(s===null||n===null)return;let t=tiers[0];for(const row of tiers)if(n>=row[0])t=row;write(root,'data-loyalty-tier',t[1]);write(root,'data-loyalty-credit',money(Math.floor(s*100*t[2]/100)));write(root,'data-loyalty-rate',t[2]+'% earning rate');root.querySelector('[data-loyalty-bar]').value=t[2]};
root.addEventListener('input',render);
}catch(e){/* Server calculator remains available. */}}
for(const root of document.querySelectorAll('[data-partner-calculator]')){try{
const r=JSON.parse(root.dataset.rules),tiers=JSON.parse(root.dataset.commission),input=root.querySelector('[name=estimate]');
const render=()=>{const n=num(input,10000);if(n===null)return;let total=0,prev=0;for(const [upper,rate] of tiers){total+=Math.max(0,Math.min(n,upper)-prev)*rate*100;prev=upper}
let rank='New Partner',credit=0,discount=0;for(const [s,label,pct,c] of r.milestones){if(n>=s){rank=label;credit=c;discount=pct}}
const last=r.milestones[r.milestones.length-1];if(n>=last[0])credit=last[3]+Math.floor((n-last[0])/r.repeat_sales)*r.repeat_credit;
write(root,'data-partner-rank',rank);write(root,'data-partner-cash',money(total));write(root,'data-partner-credits',money(credit));write(root,'data-partner-discount',discount+'%');write(root,'data-partner-trips',Math.floor(n/r.trip_every));write(root,'data-partner-progress',(r.trip_every-n%r.trip_every)+' sales until next complimentary trip');root.querySelector('[data-partner-bar]').value=n%r.trip_every};
root.addEventListener('input',render);
}catch(e){/* Server calculator remains available. */}}
const page=new URLSearchParams(location.search).get('page');if(page==='passport_info'||page==='earn_with_us'){document.querySelectorAll('header nav a').forEach(a=>{if(new URL(a.href,location.href).searchParams.get('page')===page)a.setAttribute('aria-current','page')})}
})();