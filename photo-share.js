(()=>{
 function set(container,url,title,imageUrl){
  if(!container)return;
  init(container);
  container.dataset.shareUrl=url;
  container.dataset.shareTitle=title||'Rajesh Sriram Photography';
  if(container.preparedImage!==imageUrl){
   container.preparedImage=imageUrl;
   container.dataset.shareImage=imageUrl||'';
   container.sharedFile=null;
   container.preparing=false;
   if(imageUrl&&typeof navigator.share==='function'&&typeof navigator.canShare==='function'){
    container.preparing=true;
    fetch(imageUrl).then(r=>{if(!r.ok)throw new Error();return r.blob()}).then(blob=>{
     if(!blob.type.startsWith('image/')||container.dataset.shareImage!==imageUrl)return;
     const ext=({'image/jpeg':'jpg','image/png':'png','image/webp':'webp','image/gif':'gif'})[blob.type]||'jpg';
     const file=new File([blob],'rajesh-sriram-photo.'+ext,{type:blob.type});
     if(navigator.canShare({files:[file]}))container.sharedFile=file;
    }).catch(()=>{}).finally(()=>{if(container.preparedImage===imageUrl)container.preparing=false});
   }
  }
  const encoded=encodeURIComponent(url),text=encodeURIComponent((title||'Photograph')+' — Rajesh Sriram Photography');
  container.querySelector('[data-share-whatsapp]').href='https://wa.me/?text='+text+'%20'+encoded;
  container.querySelector('[data-share-facebook]').href='https://www.facebook.com/sharer/sharer.php?u='+encoded;
  container.querySelector('[data-share-x]').href='https://twitter.com/intent/tweet?text='+text+'&url='+encoded;
  container.querySelector('[data-share-status]').textContent='';
 }
 function init(container){
  if(container.dataset.shareReady)return;
  container.dataset.shareReady='1';
  container.innerHTML='<summary>Share photo</summary><div class="share-options"><button type="button" data-share-native>Device share</button><button type="button" data-share-instagram>Instagram</button><a data-share-whatsapp target="_blank" rel="noopener noreferrer">WhatsApp</a><a data-share-facebook target="_blank" rel="noopener noreferrer">Facebook</a><a data-share-x target="_blank" rel="noopener noreferrer">X</a><button type="button" data-share-copy>Copy link</button><input data-share-fallback readonly hidden aria-label="Photo link"><span data-share-status role="status"></span></div>';
  const native=container.querySelector('[data-share-native]');
  native.hidden=typeof navigator.share!=='function';
  native.onclick=async()=>{try{await navigator.share({title:container.dataset.shareTitle,url:container.dataset.shareUrl})}catch(_){}};
  async function copyLink(instagram=false){
   const url=container.dataset.shareUrl,status=container.querySelector('[data-share-status]');
   try{await navigator.clipboard.writeText(url);status.textContent=instagram?'Link copied. Paste it into your Instagram Story link sticker or message.':'Link copied.'}
   catch(_){const field=container.querySelector('[data-share-fallback]');field.value=url;field.hidden=false;field.focus();field.select();status.textContent='Copy the selected link.'}
  }
  container.querySelector('[data-share-copy]').onclick=()=>copyLink();
  container.querySelector('[data-share-instagram]').onclick=async()=>{
   const status=container.querySelector('[data-share-status]'),file=container.sharedFile;
   if(container.preparing){status.textContent='Preparing photo. Tap Instagram again in a moment.';return}
   if(file){
    try{await navigator.share({files:[file]});return}
    catch(error){if(error.name==='AbortError')return}
   }
   status.textContent='Photo sharing is unavailable here. Use Copy link for an Instagram DM or Story link sticker. To post the photo, use your device share menu from a supported browser.';
  };
 }
 window.StudioPhotoShare={set};
 document.addEventListener('DOMContentLoaded',()=>document.querySelectorAll('[data-photo-share]').forEach(container=>{
  init(container);
  if(container.dataset.shareUrl)set(container,container.dataset.shareUrl,container.dataset.shareTitle,container.dataset.shareImage);
 }));
})();
