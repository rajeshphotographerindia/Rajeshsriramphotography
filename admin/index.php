<?php
require_once __DIR__ . '/auth.php';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['studio_password'])) {
    if (!$studioSessionStarted) {
        $loginError = 'The server could not start a sign-in session. Please contact your hosting support.';
    } elseif (STUDIO_ADMIN_PASSWORD !== '' && hash_equals(STUDIO_ADMIN_PASSWORD, (string)$_POST['studio_password'])) {
        if (session_regenerate_id(true)) {
            $_SESSION['studio_admin'] = true;
            $_SESSION['studio_csrf'] = bin2hex(random_bytes(32));
            session_write_close();
            header('Location: index.php');
            exit;
        }
        $loginError = 'The server could not save your sign-in session. Please contact your hosting support.';
    }
    if ($loginError === '') {
        $loginError = STUDIO_ADMIN_PASSWORD === '' ? 'Create admin/config.php on the server and set your password there.' : 'That password did not match.';
    }
}
if (isset($_POST['studio_logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php');
    exit;
}
if (!studio_admin_logged_in()) {
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Studio Sign In</title><style>body{margin:0;background:#101010;color:#f3f0e8;font:15px system-ui;min-height:100vh;display:grid;place-items:center}.card{width:min(380px,calc(100% - 40px));padding:28px;background:#1b1b1b;border:1px solid #383838;border-radius:16px}h1{font:500 27px Georgia,serif;margin:0 0 8px}p{color:#aaa;font-size:13px}input,button{width:100%;box-sizing:border-box;padding:12px;border-radius:10px;margin-top:12px}input{background:#111;border:1px solid #444;color:#fff}button{border:0;background:#c8a97e;color:#17130d;font-weight:700;cursor:pointer}.error{color:#f99}</style></head><body><form class="card" method="post"><h1>Private Studio</h1><p>Sign in to manage your photography.</p><?php if ($loginError !== ''): ?><p class="error"><?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?><label for="studio_password">Studio password</label><input id="studio_password" name="studio_password" type="password" autocomplete="current-password" required><button type="submit">Sign in</button></form></body></html><?php
    exit;
}
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Studio Photo Manager</title>
  <style>
    :root{color-scheme:dark;--bg:#101010;--card:#1b1b1b;--edge:#333;--ink:#f3f0e8;--muted:#aaa;--gold:#c8a97e}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.5 system-ui,sans-serif}main{max-width:980px;margin:auto;padding:28px 18px 60px}header{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:28px}h1,h2,p{margin-top:0}h1{font:500 28px Georgia,serif;margin-bottom:4px}h2{font-size:18px;margin-bottom:16px}.muted{color:var(--muted);font-size:13px}.card{background:var(--card);border:1px solid var(--edge);border-radius:16px;padding:20px;margin:18px 0}.row{display:grid;grid-template-columns:140px 1fr;gap:16px;align-items:center;border-top:1px solid var(--edge);padding:14px 0}.row:first-of-type{border-top:0}.preview{width:140px;height:100px;object-fit:cover;border-radius:10px;background:#292929}.fields{display:grid;grid-template-columns:1fr 1fr;gap:10px}.fields input,.fields select{width:100%;background:#111;border:1px solid #444;border-radius:9px;color:var(--ink);padding:10px}.actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}button,.button{border:0;border-radius:999px;padding:10px 16px;background:var(--gold);color:#16120c;font-weight:650;cursor:pointer}.secondary{background:transparent;color:var(--ink);border:1px solid #555}.danger{background:transparent;color:#f99;border:1px solid #744}.top-actions{display:flex;gap:8px}.status{min-height:22px;color:var(--gold);font-size:13px}.new-photo{display:flex;gap:10px;flex-wrap:wrap;align-items:center}.new-photo input[type=text]{min-width:190px;flex:1;background:#111;border:1px solid #444;border-radius:9px;color:var(--ink);padding:10px}a{color:var(--gold)}@media(max-width:620px){header{align-items:flex-start;flex-direction:column}.row{grid-template-columns:1fr}.preview{width:100%;height:180px}.fields{grid-template-columns:1fr}}
  </style>
</head>
<body>
<main>
  <header><div><h1>Studio Photo Manager</h1><p class="muted">Upload photos and assign them to a homepage collection.</p></div><div class="top-actions"><a class="button secondary" href="../index.html" target="_blank" rel="noopener">View site</a><button id="save">Save changes</button><form method="post"><button class="secondary" type="submit" name="studio_logout" value="1">Lock</button></form></div></header>
  <section class="card"><h2>Homepage hero</h2><p class="muted">Choose a photo already in your photo folder, or upload a new one.</p><div class="new-photo"><select id="heroSelect" aria-label="Hero photograph"></select><label class="button secondary">Upload hero <input id="heroUpload" type="file" accept="image/*" hidden></label></div></section>
  <section class="card"><h2>Portfolio photographs</h2><div id="photos"></div><div class="actions"><button id="add" class="secondary">Add photograph</button></div></section>
  <p id="status" class="status" role="status"></p>
</main>
<script>
const categories=['Street & Heritage','Landscapes','Architecture'];
const defaultPhotos=[
 {id:'p1',title:'Dawn at Mylapore Tank',location:'Mylapore, Chennai',category:categories[0],baseINR:2400,baseUSD:35,digitalINR:900,digitalUSD:14,image:'https://images.unsplash.com/photo-1582510003544-4d00b7f74220?auto=format&fit=crop&w=1200&q=85',camera:'',lens:'',settings:'',description:'',sellPrint:true,sellDigital:true,showPortfolio:true},
 {id:'p2',title:'Mist Over the Western Ghats',location:'Valparai, Tamil Nadu',category:categories[1],baseINR:2800,baseUSD:40,digitalINR:1100,digitalUSD:16,image:'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=1200&q=85',camera:'',lens:'',settings:'',description:'',sellPrint:true,sellDigital:true,showPortfolio:true},
 {id:'p3',title:'Shadows of Chettinad',location:'Karaikudi, Tamil Nadu',category:categories[2],baseINR:2600,baseUSD:38,digitalINR:1000,digitalUSD:15,image:'https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=1200&q=85',camera:'',lens:'',settings:'',description:'',sellPrint:true,sellDigital:true,showPortfolio:true}
];
let photos=structuredClone(defaultPhotos),hero='DATA/PHOTOGRAPHS/_DSC5792-hero.jpg';
const el=id=>document.getElementById(id), esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])), previewSrc=s=>String(s||'').startsWith('DATA/')?'../'+s:s;
function render(){el('photos').innerHTML=photos.map((p,i)=>`<article class="row"><img class="preview" src="${esc(previewSrc(p.image))}" alt=""><div><div class="fields"><input data-i="${i}" data-k="title" aria-label="Photo title" placeholder="Photo title" value="${esc(p.title)}"><input data-i="${i}" data-k="location" aria-label="Location" placeholder="Location" value="${esc(p.location)}"><select data-i="${i}" data-k="category" aria-label="Collection">${categories.map(c=>`<option ${p.category===c?'selected':''}>${esc(c)}</option>`).join('')}</select><input data-i="${i}" data-k="image" aria-label="Image path or URL" placeholder="Image path or URL" value="${esc(p.image)}"></div><div class="actions"><label class="button secondary">Replace image <input data-replace="${i}" type="file" accept="image/*" hidden></label><button class="danger" data-delete="${i}">Remove</button></div></div></article>`).join('');
el('heroSelect').innerHTML=photos.map(p=>`<option value="${esc(p.image)}" ${hero===p.image?'selected':''}>${esc(p.title||p.image)}</option>`).join('')+`<option value="${esc(hero)}" ${photos.some(p=>p.image===hero)?'':'selected'}>${esc(hero)}</option>`;
el('photos').querySelectorAll('[data-i]').forEach(x=>x.addEventListener('input',()=>{photos[+x.dataset.i][x.dataset.k]=x.value;if(x.dataset.k==='image'){const row=x.closest('.row');if(row)row.querySelector('.preview').src=previewSrc(x.value)}}));
el('photos').querySelectorAll('[data-delete]').forEach(x=>x.onclick=()=>{photos.splice(+x.dataset.delete,1);render()});
el('photos').querySelectorAll('[data-replace]').forEach(x=>x.onchange=async()=>{try{if(x.files[0]){const url=await upload(x.files[0]);if(url){photos[+x.dataset.replace].image=url;render();el('status').textContent='Photo uploaded. Save changes to publish it.'}}}catch(err){el('status').textContent=err.message}});
}
async function upload(file){const f=new FormData();f.append('photo',file);const r=await fetch('upload.php',{method:'POST',headers:{'X-Studio-CSRF':<?= json_encode($_SESSION['studio_csrf']) ?>},body:f});const d=await r.json();if(!r.ok)throw Error(d.error||'Upload failed');return d.url}
el('heroSelect').onchange=e=>hero=e.target.value;
el('heroUpload').onchange=async e=>{try{if(e.target.files[0])hero=await upload(e.target.files[0]);render();el('status').textContent='Hero image uploaded. Save changes to publish it.'}catch(err){el('status').textContent=err.message}};
el('add').onclick=()=>{photos.push({id:'p'+Date.now(),title:'New photograph',location:'',category:categories[0],image:'',baseINR:2400,baseUSD:35,digitalINR:900,digitalUSD:14,sellPrint:true,sellDigital:true,showPortfolio:true});render()};
el('save').onclick=async()=>{try{if(photos.some(p=>!String(p.image||'').trim()))throw Error('Choose or upload an image for every photograph before saving.');if(!String(hero||'').trim())throw Error('Choose a hero photograph before saving.');el('status').textContent='Saving…';const r=await fetch('save.php',{method:'POST',headers:{'Content-Type':'application/json','X-Studio-CSRF':<?= json_encode($_SESSION['studio_csrf']) ?>},body:JSON.stringify({hero:{image:hero},photos})});const d=await r.json();if(!r.ok)throw Error(d.error||'Save failed');el('status').textContent='Saved. The homepage will use these photos.'}catch(err){el('status').textContent=err.message}};
async function load(){try{const r=await fetch('../api/site.php',{cache:'no-store'});if(r.ok){const d=await r.json();if(d.hero?.image)hero=d.hero.image;if(Array.isArray(d.photos)&&d.photos.length)photos=d.photos}}catch(_){}render()}
load();
</script>
</body>
</html>
