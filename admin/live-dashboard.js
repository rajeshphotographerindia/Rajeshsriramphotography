(()=>{
 const count=document.getElementById('liveCount'),areas=document.getElementById('liveAreas'),events=document.getElementById('liveEvents'),status=document.getElementById('liveStatus');
 if(!count)return;
 function row(parent,label,value){
  const item=document.createElement('div');item.className='metric-row';
  const name=document.createElement('span');name.textContent=label;item.append(name);
  if(value!==undefined){const n=document.createElement('strong');n.textContent=value;item.append(n)}
  parent.append(item);
 }
 async function refresh(){
  if(document.hidden)return;
  try{
   const response=await fetch('live-data.php',{cache:'no-store'});
   if(!response.ok)throw new Error();
   const data=await response.json();
   count.textContent=String(data.active||0);areas.replaceChildren();events.replaceChildren();
   const entries=Object.entries(data.areas||{}).sort((a,b)=>b[1]-a[1]);
   if(entries.length)entries.forEach(([name,n])=>row(areas,name,n));else row(areas,'No active visitors right now.');
   if(data.events?.length)data.events.forEach(e=>{
    const time=new Intl.DateTimeFormat('en-IN',{timeZone:'Asia/Kolkata',hour:'2-digit',minute:'2-digit',second:'2-digit'}).format(new Date(e.time*1000));
    row(events,e.label,time);
   });else row(events,'No recent activity yet.');
   status.textContent='Updated '+new Intl.DateTimeFormat('en-IN',{timeZone:'Asia/Kolkata',hour:'2-digit',minute:'2-digit',second:'2-digit'}).format(new Date())+' IST';
  }catch(_){status.textContent='Live activity could not refresh. Retrying automatically.'}
 }
 refresh();setInterval(refresh,15000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)refresh()});
})();
