(()=>{
 function set(container,url,title){
  if(!container)return;
  init(container);
  container.dataset.shareUrl=url;
  container.dataset.shareTitle=title||'Rajesh Sriram Photography';
  const encoded=encodeURIComponent(url),text=encodeURIComponent((title||'Photograph')+' — Rajesh Sriram Photography');
  container.querySelector('[data-share-whatsapp]').href='https://wa.me/?text='+text+'%20'+encoded;
  container.querySelector('[data-share-facebook]').href='https://www.facebook.com/sharer/sharer.php?u='+encoded;
  container.querySelector('[data-share-x]').href='https://twitter.com/intent/tweet?text='+text+'&url='+encoded;
  container.querySelector('[data-share-status]').textContent='';
 }
 function init(container){
  if(container.dataset.shareReady)return;
  container.dataset.shareReady='1';
  container.innerHTML='<summary>Share photo</summary><div class="share-options"><button type="button" data-share-native>Device share</button><a data-share-instagram href="https://www.instagram.com/" target="_blank" rel="noopener noreferrer">Instagram</a><a data-share-whatsapp target="_blank" rel="noopener noreferrer">WhatsApp</a><a data-share-facebook target="_blank" rel="noopener noreferrer">Facebook</a><a data-share-x target="_blank" rel="noopener noreferrer">X</a><button type="button" data-share-copy>Copy link</button><input data-share-fallback readonly hidden aria-label="Photo link"><span data-share-status role="status"></span></div>';
  const native=container.querySelector('[data-share-native]');
  native.hidden=typeof navigator.share!=='function';
  native.onclick=async()=>{try{await navigator.share({title:container.dataset.shareTitle,url:container.dataset.shareUrl})}catch(_){}};
  async function copyLink(instagram=false){
   const url=container.dataset.shareUrl,status=container.querySelector('[data-share-status]');
   try{await navigator.clipboard.writeText(url);status.textContent=instagram?'Link copied. Paste it into your Instagram Story link sticker or message.':'Link copied.'}
   catch(_){const field=container.querySelector('[data-share-fallback]');field.value=url;field.hidden=false;field.focus();field.select();status.textContent='Copy the selected link.'}
  }
  container.querySelector('[data-share-copy]').onclick=()=>copyLink();
  container.querySelector('[data-share-instagram]').onclick=()=>copyLink(true);
 }
 window.StudioPhotoShare={set};
 document.addEventListener('DOMContentLoaded',()=>document.querySelectorAll('[data-photo-share]').forEach(container=>{
  init(container);
  if(container.dataset.shareUrl)set(container,container.dataset.shareUrl,container.dataset.shareTitle);
 }));
})();
