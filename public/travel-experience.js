(()=>{'use strict';
const root=document.querySelector('.journey-v2'),gallery=root?.querySelector('.j-gallery'),photos=gallery?[...gallery.querySelectorAll('[data-gallery-photo]')]:[];
if(gallery&&photos.length&&typeof HTMLDialogElement!=='undefined'&&typeof HTMLDialogElement.prototype.showModal==='function'){
 const dialog=document.createElement('dialog');dialog.className='onb-photo-dialog';dialog.setAttribute('aria-label','Destination photo gallery');
 const controls=document.createElement('div');controls.className='photo-controls';
 const button=(label)=>{const b=document.createElement('button');b.type='button';b.textContent=label;return b};
 const prev=button('← Previous'),next=button('Next →'),close=button('Close'),count=document.createElement('span');count.setAttribute('aria-live','polite');const img=document.createElement('img');img.alt='Destination inspiration';
 controls.append(prev,count,next,close);dialog.append(controls,img);document.body.append(dialog);
 let i=0,opener=null;const show=n=>{i=(n+photos.length)%photos.length;const original=photos[i].querySelector('img');img.src=photos[i].href;img.alt=original?.alt||'Destination inspiration';count.textContent=(i+1)+' / '+photos.length;prev.disabled=next.disabled=photos.length<2;};
 const open=(n,target)=>{opener=target;show(n);dialog.showModal();close.focus();};
 gallery.querySelector('[data-gallery-open]')?.addEventListener('click',e=>open(Math.max(0,photos.findIndex(a=>!a.hidden)),e.currentTarget));
 photos.forEach((a,n)=>a.addEventListener('click',e=>{if(e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;e.preventDefault();open(n,a)}));
 prev.addEventListener('click',()=>show(i-1));next.addEventListener('click',()=>show(i+1));close.addEventListener('click',()=>dialog.close());
 dialog.addEventListener('keydown',e=>{if(e.key==='ArrowLeft'){e.preventDefault();show(i-1)}if(e.key==='ArrowRight'){e.preventDefault();show(i+1)}});
 dialog.addEventListener('close',()=>opener?.focus());dialog.addEventListener('click',e=>{if(e.target===dialog)dialog.close()});
}else if(gallery){const btn=gallery.querySelector('[data-gallery-open]');if(btn)btn.hidden=true;}
for(const img of document.querySelectorAll('.onb-destination-card img,.onb-thumb img,.onb-hero-photo img')){if(img.complete)continue;const parent=img.parentElement;parent.classList.add('onb-image-pending');const done=()=>parent.classList.remove('onb-image-pending');img.addEventListener('load',done,{once:true});img.addEventListener('error',done,{once:true});}
})();