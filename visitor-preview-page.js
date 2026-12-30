(()=>{
 if(window.parent===window||new URLSearchParams(location.search).get('studio_preview')!=='1')return;
 let previous='';
 function apply(view){
  if(!view||!['home','collections','portfolio','stories','reviews','instagram','about'].includes(view.area))return;
  const signature=JSON.stringify([view.area,view.progress,view.photo,view.category]);
  if(signature===previous)return;
  const el=document.getElementById(view.area==='home'?'top':view.area);
  if(!el)return;
  if(typeof state!=='undefined'&&Array.isArray(state.site.categories)){
   const category=state.site.categories[Number(view.category)]||'All';
   if(state.portfolioCategory!==category){state.portfolioCategory=category;renderPortfolio()}
  }
  const rect=el.getBoundingClientRect();
  const progress=Math.max(0,Math.min(100,Number(view.progress)||0));
  window.scrollTo({top:Math.max(0,window.scrollY+rect.top+rect.height*progress/100-window.innerHeight*.35),behavior:'instant'});
  const modal=document.getElementById('lightboxModal');
  if(view.photo&&typeof getLightboxItems==='function'){
   const items=getLightboxItems();
   let index=items.findIndex(p=>String(p.id)===String(view.photo));
   if(index<0&&typeof state!=='undefined'&&state.portfolioCategory!=='All'){
    state.portfolioCategory='All';index=getLightboxItems().findIndex(p=>String(p.id)===String(view.photo));
   }
   if(index<0)return;
   if(modal.classList.contains('hidden')||String(getLightboxItems()[state.lightboxIndex]?.id)!==String(view.photo))openLightbox(index);
  }else if(modal&&!modal.classList.contains('hidden'))closeLightbox();
  previous=signature;
 }
 window.addEventListener('message',e=>{
  if(e.origin!==location.origin||e.source!==window.parent||e.data?.type!=='STUDIO_VISITOR_VIEW')return;
  apply(e.data.view);
 });
})();
