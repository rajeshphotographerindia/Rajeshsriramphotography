(()=>{
 function set(container,url,title,imageUrl){
  if(!container)return;
  init(container);
  container.dataset.shareUrl=url;
  container.dataset.shareTitle=title||'Rajesh Sriram Photography';
  container.storyImage=imageUrl||'';
  const encoded=encodeURIComponent(url),text=encodeURIComponent((title||'Photograph')+' — Rajesh Sriram Photography');
  container.querySelector('[data-share-whatsapp]').href='https://wa.me/?text='+text+'%20'+encoded;
  container.querySelector('[data-share-facebook]').href='https://www.facebook.com/sharer/sharer.php?u='+encoded;
  container.querySelector('[data-share-x]').href='https://twitter.com/intent/tweet?text='+text+'&url='+encoded;
  container.querySelector('[data-share-status]').textContent='';
 }
 function init(container){
  if(container.dataset.shareReady)return;
  container.dataset.shareReady='1';
  container.innerHTML='<summary>Share photo</summary><div class="share-options"><button type="button" data-share-native>Device share</button><button type="button" data-share-instagram>Instagram link</button><button type="button" data-share-story>Download Story card</button><a data-share-whatsapp target="_blank" rel="noopener noreferrer">WhatsApp</a><a data-share-facebook target="_blank" rel="noopener noreferrer">Facebook</a><a data-share-x target="_blank" rel="noopener noreferrer">X</a><button type="button" data-share-copy>Copy link</button><input data-share-fallback readonly hidden aria-label="Photo link"><span data-share-status role="status"></span></div>';
  const native=container.querySelector('[data-share-native]');
  native.hidden=typeof navigator.share!=='function';
  native.onclick=async()=>{try{await navigator.share({title:container.dataset.shareTitle,url:container.dataset.shareUrl})}catch(_){}};
  async function copyLink(instagram=false){
   const url=container.dataset.shareUrl,status=container.querySelector('[data-share-status]');
   try{await navigator.clipboard.writeText(url);status.textContent=instagram?'Website link copied. Paste it into an Instagram DM for a possible preview, or into a Story link sticker.':'Link copied.'}
   catch(_){const field=container.querySelector('[data-share-fallback]');field.value=url;field.hidden=false;field.focus();field.select();status.textContent='Copy the selected link.'}
  }
  container.querySelector('[data-share-copy]').onclick=()=>copyLink();
  container.querySelector('[data-share-instagram]').onclick=()=>copyLink(true);
  container.querySelector('[data-share-story]').onclick=async()=>{
   const status=container.querySelector('[data-share-status]'),button=container.querySelector('[data-share-story]');
   if(!container.storyImage){status.textContent='Story card unavailable for this photo.';return}
   button.disabled=true;status.textContent='Preparing Story card…';
   try{
    const img=new Image();img.crossOrigin='anonymous';
    await new Promise((resolve,reject)=>{img.onload=resolve;img.onerror=reject;img.src=container.storyImage});
    const canvas=document.createElement('canvas');canvas.width=1080;canvas.height=1920;
    const ctx=canvas.getContext('2d');
    ctx.fillStyle='#11100e';ctx.fillRect(0,0,1080,1920);
    ctx.fillStyle='#c8a97e';ctx.font='30px system-ui';ctx.textAlign='center';
    ctx.fillText('RAJESH SRIRAM PHOTOGRAPHY',540,180);
    const scale=Math.min(960/img.naturalWidth,1180/img.naturalHeight);
    const w=img.naturalWidth*scale,h=img.naturalHeight*scale;
    ctx.drawImage(img,(1080-w)/2,260+(1180-h)/2,w,h);
    ctx.fillStyle='#f5f0e7';ctx.font='54px Georgia';
    const words=String(container.dataset.shareTitle||'Photograph').split(/\s+/);
    let line='',lines=[];
    for(const word of words){const next=line?line+' '+word:word;if(line&&ctx.measureText(next).width>920){lines.push(line);line=word}else line=next}
    if(line)lines.push(line);
    lines.slice(0,3).forEach((text,i)=>ctx.fillText(text,540,1510+i*62,940));
    ctx.fillStyle='#c8a97e';ctx.font='28px system-ui';ctx.fillText('rajeshsriramphotography.com',540,1810);
    const blob=await new Promise(resolve=>canvas.toBlob(resolve,'image/png'));
    if(!blob)throw new Error();
    const objectUrl=URL.createObjectURL(blob),a=document.createElement('a');
    a.href=objectUrl;a.download='rajesh-sriram-story.png';a.click();
    setTimeout(()=>URL.revokeObjectURL(objectUrl),30000);
    status.textContent='Story card downloaded. Use Instagram link to copy the page URL, then add it with Instagram’s Link sticker.';
   }catch(_){status.textContent='This image could not be prepared for a Story card. You can still copy the website link.'}
   finally{button.disabled=false}
  };
 }
 window.StudioPhotoShare={set};
 document.addEventListener('DOMContentLoaded',()=>document.querySelectorAll('[data-photo-share]').forEach(container=>{
  init(container);
  if(container.dataset.shareUrl)set(container,container.dataset.shareUrl,container.dataset.shareTitle,container.dataset.shareImage);
 }));
})();
