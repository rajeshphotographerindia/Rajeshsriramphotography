(()=>{
 const select=document.getElementById('previewVisitor'),frame=document.getElementById('visitorPreviewFrame'),status=document.getElementById('visitorPreviewStatus');
 if(!select||!frame)return;
 const panel=document.getElementById('visitorPreviewPanel'),expand=document.getElementById('visitorPreviewExpand');
 function setExpanded(open){
  panel.classList.toggle('is-expanded',open);
  document.body.classList.toggle('preview-expanded',open);
  expand.textContent=open?'Exit full view':'Expand to full view';
  expand.setAttribute('aria-pressed',String(open));
 }
 expand.addEventListener('click',()=>setExpanded(!panel.classList.contains('is-expanded')));
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&panel.classList.contains('is-expanded')){setExpanded(false);expand.focus()}});
 let visitors=[],selected='',loaded=false;
 const pages={portfolio:'Portfolio website',cart:'Cart',presets:'Presets & Actions'};
 function display(){
  const visitor=visitors.find(v=>v.tab===selected);
  expand.disabled=!visitor||visitor.page!=='portfolio';
  if(expand.disabled)setExpanded(false);
  if(!visitor){frame.hidden=true;status.textContent='No active visitor selected.';return}
  if(visitor.page!=='portfolio'){
   frame.hidden=true;status.textContent=(pages[visitor.page]||'Website')+' is open. Private cart contents are not shared.';return;
  }
  frame.hidden=false;status.textContent=visitor.photoTitle?'Currently viewing photo: '+visitor.photoTitle:'Following website section: '+(visitor.area||'home')+'. No photo is open.';
  if(!frame.getAttribute('src')){loaded=false;frame.src='../index.html?studio_preview=1';return}
  if(loaded)frame.contentWindow.postMessage({type:'STUDIO_VISITOR_VIEW',view:{area:visitor.area,progress:visitor.progress,photo:visitor.photo,category:visitor.category}},location.origin);
 }
 function update(items){
  visitors=Array.isArray(items)?items:[];
  const old=selected;
  select.replaceChildren();
  visitors.forEach((v,i)=>{const option=document.createElement('option');option.value=v.tab;option.textContent='Visitor '+(i+1)+' · '+(pages[v.page]||'Website');select.append(option)});
  selected=visitors.some(v=>v.tab===old)?old:(visitors[0]?.tab||'');
  select.value=selected;select.disabled=!visitors.length;display();
 }
 select.onchange=()=>{selected=select.value;display()};
 frame.addEventListener('load',()=>{loaded=true;display()});
 window.StudioVisitorPreview={update};
})();
