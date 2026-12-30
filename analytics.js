(()=>{
 if(window.parent!==window && new URLSearchParams(location.search).get('studio_preview')==='1')return;



 const page=location.pathname.endsWith('cart.html')?'cart':location.pathname.endsWith('digital-products.html')?'presets':(location.pathname.endsWith('/')||location.pathname.endsWith('index.html'))?'portfolio':'';
 if(!page||navigator.doNotTrack==='1'||window.doNotTrack==='1')return;
 let tab='',area=page==='portfolio'?'home':page,openPhoto='',openCategory=-1;
 let device=matchMedia('(pointer: coarse)').matches?'mobile':'desktop',pointer=null;
 const validAreas=['home','collections','portfolio','stories','reviews','instagram','about','cart','presets'];
 const clampPercent=n=>Math.max(0,Math.min(100,Math.round(n/5)*5));
 function sectionElement(name){return document.getElementById(name==='home'?'top':name)}
 function progressFor(name){
  const el=sectionElement(name);
  if(!el){const max=document.documentElement.scrollHeight-innerHeight;return max>0?clampPercent(scrollY/max*100):0}
  const r=el.getBoundingClientRect();return clampPercent((innerHeight*.35-r.top)/Math.max(r.height,1)*100);
 }
 function mapPosition(){
  let position={device,progress:progressFor(area)};
  if(device!=='desktop'||!pointer||Date.now()-pointer.time>12000)return position;
  const target=document.elementFromPoint(pointer.x,pointer.y);
  const section=target?.closest('section[id]');
  let pointArea=section?.id==='top'?'home':section?.id;
  if(!validAreas.includes(pointArea))pointArea=area;
  const el=sectionElement(pointArea);
  const r=el?el.getBoundingClientRect():{left:0,top:0,width:innerWidth,height:innerHeight};
  return {...position,pointArea,x:clampPercent((pointer.x-r.left)/Math.max(r.width,1)*100),y:clampPercent((pointer.y-r.top)/Math.max(r.height,1)*100)};
 }
 document.addEventListener('pointermove',e=>{
  if(e.pointerType==='mouse'||e.pointerType==='pen'){device='desktop';pointer={x:e.clientX,y:e.clientY,time:Date.now()}}
  else if(e.pointerType==='touch'){device='mobile';pointer=null}
 },{passive:true});
 document.addEventListener('pointerleave',()=>{pointer=null},{passive:true});
 try{const bytes=new Uint8Array(16);crypto.getRandomValues(bytes);tab=Array.from(bytes,b=>b.toString(16).padStart(2,'0')).join('')}catch(_){}
 function send(url,data){
  const body=JSON.stringify(data);
  try{
   if(navigator.sendBeacon&&navigator.sendBeacon(url,new Blob([body],{type:'application/json'})))return;
   fetch(url,{method:'POST',headers:{'Content-Type':'application/json'},body,keepalive:true}).catch(()=>{

 });
  }catch(_){}
 }
 function live(type,key=''){
  if(!tab||(!['leave'].includes(type)&&document.hidden))return;
  const data={tab,page,area,type,key,photo:openPhoto,category:openCategory,...mapPosition()};
  if(type==='leave'){send('api/live-event.php',data);return}
  fetch('api/live-event.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data),keepalive:true,cache:'no-store'}).catch(()=>{

 });
 }
 function track(type,key,seconds){
  send('api/analytics-event.php',{type,key,seconds});
  if(['section','photo','photo_menu','collection','action'].includes(type))live(type,key);
 }
 async function testLive(){
  if(!tab)return 'Browser could not start a live tab marker.';
  try{
   const r=await fetch('api/live-event.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({tab,page,area,type:'heartbeat',key:'',...mapPosition()}),cache:'no-store'});
   if(!r.ok)return 'Live signal failed (HTTP '+r.status+').';
   const data=await r.json();return data.ok?'Live signal sent successfully.':'Live signal was not confirmed.';
  }catch(_){return 'Live signal could not reach the server.'}
 }
 window.StudioAnalytics={track,testLive,setPhoto(id){openPhoto=String(id||'');live('heartbeat')},setCategory(index){openCategory=index;live('heartbeat')}};
 track('pageview',page);
 let first=true;
 try{first=!sessionStorage.getItem('studio_visit_seen');sessionStorage.setItem('studio_visit_seen','1')}catch(_){}
 if(first){
  let host='';try{host=new URL(document.referrer).hostname.toLowerCase()}catch(_){}
  const source=!host?'direct':/(^|\.)instagram\.com$/.test(host)?'instagram':/(^|\.)(google\.[a-z.]+|bing\.com|duckduckgo\.com|yahoo\.[a-z.]+)$/.test(host)?'search':'other';
  track('visit',source);
 }
 live('enter');
 document.addEventListener('contextmenu',e=>{
  const image=e.target.closest?.('img');
  if(!image)return;
  const card=image.closest('[data-portfolio-idx]');
  const id=image.id==='lightboxImg'?openPhoto:card&&typeof getLightboxItems==='function'?getLightboxItems()[Number(card.dataset.portfolioIdx)]?.id:'';
  if(id)live('photo_menu',String(id));
 });
 setInterval(()=>live('heartbeat'),4000);
 document.addEventListener('click',e=>{
  const link=e.target.closest?.('a');if(!link)return;
  try{const host=new URL(link.href,location.href).hostname;if(host==='instagram.com'||host.endsWith('.instagram.com'))track('action','instagram')}catch(_){}
  if(link.hasAttribute('data-analytics-checkout'))track('action','checkout');
 });
 let active=document.hidden?0:Date.now(),elapsed=0,sent=false;
 function pause(){if(active){elapsed+=Date.now()-active;active=0}}
 document.addEventListener('visibilitychange',()=>{
  if(document.hidden){pause();live('leave')}
  else{if(!sent&&!active)active=Date.now();live('enter')}
 });
 window.addEventListener('pagehide',()=>{live('leave');if(sent)return;pause();sent=true;track('time',page,Math.round(elapsed/1000))});
 window.addEventListener('pageshow',e=>{if(e.persisted){sent=false;elapsed=0;active=document.hidden?0:Date.now();live('enter')}});
 if(page==='portfolio'&&'IntersectionObserver' in window){
  const seen=new Set();
  const observer=new IntersectionObserver(entries=>entries.forEach(entry=>{
   if(entry.isIntersecting&&!seen.has(entry.target.id)){seen.add(entry.target.id);track('section',entry.target.id)}
  }),{rootMargin:'-15% 0px -45% 0px'});
  ['collections','portfolio','stories','reviews','instagram','about'].forEach(id=>{const el=document.getElementById(id);if(el&&!el.classList.contains('hidden'))observer.observe(el)});
  const areaObserver=new IntersectionObserver(entries=>{
   const visible=entries.filter(e=>e.isIntersecting).sort((a,b)=>Math.abs(a.boundingClientRect.top)-Math.abs(b.boundingClientRect.top));
   if(visible.length){const next=visible[0].target.id==='top'?'home':visible[0].target.id;if(next!==area){area=next;live('heartbeat')}}
  },{rootMargin:'-20% 0px -65% 0px'});
  ['top','collections','portfolio','stories','reviews','instagram','about'].forEach(id=>{const el=document.getElementById(id);if(el)areaObserver.observe(el)});
 }
})();
