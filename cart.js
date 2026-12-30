const Store=(()=>{
 const key='rajesh_cart_v1';
 const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const money=(n,c='INR')=>{try{return new Intl.NumberFormat(c==='INR'?'en-IN':'en-US',{style:'currency',currency:c}).format(Number(n)||0)}catch(_){return String(Number(n)||0)}};
 const link=s=>{try{const u=new URL(s);return u.protocol==='https:'?u.href:''}catch(_){return ''}};
 const instagram=s=>{try{const u=new URL(s);if(u.protocol==='https:'&&['instagram.com','www.instagram.com'].includes(u.hostname))return u.href}catch(_){}return 'https://www.instagram.com/rajeshsriramphotography'};
 function items(){try{const a=JSON.parse(localStorage.getItem(key)||'[]');return Array.isArray(a)?a.filter(x=>x&&['product','print'].includes(x.type)&&typeof x.id==='string'):[]}catch(_){return []}}
 function count(){document.querySelectorAll('[data-cart-count]').forEach(el=>el.textContent='('+items().length+')')}
 function save(a){try{localStorage.setItem(key,JSON.stringify(a))}catch(_){return false}count();return true}
 function add(type,id){const a=items();if(a.some(x=>x.type===type&&x.id===id))return true;a.push({type,id});const ok=save(a);if(ok)window.StudioAnalytics?.track("action","cart_add");return ok}
 function remove(value){const ok=save(items().filter(x=>x.type+':'+x.id!==value));if(ok)window.StudioAnalytics?.track('action','cart_remove');return ok}
 async function loadData(){const r=await fetch('api/site.php',{cache:'no-store'});if(!r.ok)throw new Error('Store unavailable');const d=await r.json();if(d.error)throw new Error(d.error);return d}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',count);else count();
 window.addEventListener('storage',count);
 return {esc,money,link,instagram,items,add,remove,loadData};
})();
