(()=>{
 const count=document.getElementById('liveCount'),areas=document.getElementById('liveAreas'),events=document.getElementById('liveEvents'),status=document.getElementById('liveStatus');
 const map=document.getElementById('visitorMap'),mapStatus=document.getElementById('mapStatus');
 if(!count)return;
 const names={home:'Home',collections:'Collections',portfolio:'Portfolio',stories:'Stories',reviews:'Testimonials',instagram:'Instagram',about:'About',cart:'Cart',presets:'Presets'};
 const tracks=new Map(),markers=new Map();
 if(map)Object.entries(names).forEach(([key,label])=>{
  const row=document.createElement('div');row.className='map-row';
  const name=document.createElement('span');name.className='map-label';name.textContent=label;
  const track=document.createElement('div');track.className='map-track';track.setAttribute('aria-label',label+' section');
  row.append(name,track);map.append(row);tracks.set(key,track);
 });
 function renderMap(items){
  if(!map)return;
  const present=new Set();
  (Array.isArray(items)?items:[]).forEach(item=>{
   const point=item.point, mobile=item.device==='mobile';
   const area=(!mobile&&point&&tracks.has(point.area))?point.area:item.area;
   const track=tracks.get(area);if(!track||!item.tab)return;
   present.add(item.tab);
   let marker=markers.get(item.tab);
   if(!marker){marker=document.createElement('span');marker.setAttribute('aria-hidden','true');markers.set(item.tab,marker)}
   if(marker.parentElement!==track)track.append(marker);
   const sectionOnly=!mobile&&!point;
   marker.className='map-marker'+(mobile?' mobile':sectionOnly?' section':'');
   const x=mobile||sectionOnly?50:point.x, y=mobile||sectionOnly?item.progress:point.y;
   marker.style.left='clamp(6px, '+Math.max(0,Math.min(100,Number(x)||0))+'%, calc(100% - 6px))';
   marker.style.top='clamp(6px, '+Math.max(0,Math.min(100,Number(y)||0))+'%, calc(100% - 6px))';
  });
  for(const [id,marker] of markers)if(!present.has(id)){marker.remove();markers.delete(id)}
  if(mapStatus)mapStatus.textContent=present.size?present.size+' active tab'+(present.size===1?'':'s')+' shown.':'No active tabs to show.';
 }
 function row(parent,label,value){
  const item=document.createElement('div');item.className='metric-row';
  const name=document.createElement('span');name.textContent=label;item.append(name);
  if(value!==undefined){const n=document.createElement('strong');n.textContent=value;item.append(n)}
  parent.append(item);
 }
 let busy=false;
 async function refresh(){
  if(document.hidden||busy)return;
  busy=true;
  try{
   const response=await fetch('live-data.php',{cache:'no-store'});
   if(!response.ok)throw new Error();
   const data=await response.json();
   count.textContent=String(data.active||0);areas.replaceChildren();events.replaceChildren();
   renderMap(data.map);
   const entries=Object.entries(data.areas||{}).sort((a,b)=>b[1]-a[1]);
   if(entries.length)entries.forEach(([name,n])=>row(areas,name,n));else row(areas,'No active visitors right now.');
   if(data.events?.length)data.events.forEach(e=>{
    const time=new Intl.DateTimeFormat('en-IN',{timeZone:'Asia/Kolkata',hour:'2-digit',minute:'2-digit',second:'2-digit'}).format(new Date(e.time*1000));
    row(events,e.label,time);
   });else row(events,'No recent activity yet.');
   if(!data.active){
    const last=data.lastSignal?new Intl.DateTimeFormat('en-IN',{timeZone:'Asia/Kolkata',hour:'2-digit',minute:'2-digit',second:'2-digit'}).format(new Date(data.lastSignal*1000)):'none yet';
    status.textContent='No active tabs · Last visitor signal: '+last;return;
   }
   status.textContent='Updated '+new Intl.DateTimeFormat('en-IN',{timeZone:'Asia/Kolkata',hour:'2-digit',minute:'2-digit',second:'2-digit'}).format(new Date())+' IST';
  }catch(_){status.textContent='Live activity could not refresh. Retrying automatically.'}
  finally{busy=false}
 }
 refresh();setInterval(refresh,4000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)refresh()});
})();
