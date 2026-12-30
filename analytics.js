(()=>{
 const page=location.pathname.endsWith('cart.html')?'cart':location.pathname.endsWith('digital-products.html')?'presets':(location.pathname.endsWith('/')||location.pathname.endsWith('index.html'))?'portfolio':'';
 if(!page||navigator.doNotTrack==='1'||window.doNotTrack==='1')return;
 function track(type,key,seconds){
  const body=JSON.stringify({type,key,seconds});
  try{
   if(navigator.sendBeacon&&navigator.sendBeacon('api/analytics-event.php',new Blob([body],{type:'application/json'})))return;
   fetch('api/analytics-event.php',{method:'POST',headers:{'Content-Type':'application/json'},body,keepalive:true}).catch(()=>{});
  }catch(_){}
 }
 window.StudioAnalytics={track};
 track('pageview',page);
 let first=true;
 try{first=!sessionStorage.getItem('studio_visit_seen');sessionStorage.setItem('studio_visit_seen','1')}catch(_){}
 if(first){
  let host='';try{host=new URL(document.referrer).hostname.toLowerCase()}catch(_){}
  const source=!host?'direct':/(^|\.)instagram\.com$/.test(host)?'instagram':/(^|\.)(google\.[a-z.]+|bing\.com|duckduckgo\.com|yahoo\.[a-z.]+)$/.test(host)?'search':'other';
  track('visit',source);
 }
 document.addEventListener('click',e=>{
  const link=e.target.closest?.('a');
  if(!link)return;
  try{const host=new URL(link.href,location.href).hostname;if(host==='instagram.com'||host.endsWith('.instagram.com'))track('action','instagram')}catch(_){}
  if(link.hasAttribute('data-analytics-checkout'))track('action','checkout');
 });
 let active=document.hidden?0:Date.now(),elapsed=0,sent=false;
 function pause(){if(active){elapsed+=Date.now()-active;active=0}}
 document.addEventListener('visibilitychange',()=>{if(document.hidden)pause();else if(!sent&&!active)active=Date.now()});
 window.addEventListener('pagehide',()=>{if(sent)return;pause();sent=true;track('time',page,Math.round(elapsed/1000))});
 if(page==='portfolio'&&'IntersectionObserver' in window){
  const seen=new Set();
  const observer=new IntersectionObserver(entries=>entries.forEach(entry=>{
   if(entry.isIntersecting&&!seen.has(entry.target.id)){seen.add(entry.target.id);track('section',entry.target.id);observer.unobserve(entry.target)}
  }),{rootMargin:'-15% 0px -45% 0px'});
  ['collections','portfolio','stories','reviews','instagram','about'].forEach(id=>{const el=document.getElementById(id);if(el&&!el.classList.contains('hidden'))observer.observe(el)});
 }
})();
