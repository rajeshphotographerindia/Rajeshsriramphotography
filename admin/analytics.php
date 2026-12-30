<?php
require_once __DIR__ . '/auth.php';
if (!studio_admin_logged_in()) { header('Location: index.php'); exit; }
require_once __DIR__ . '/../api/storage.php';
header('Cache-Control: no-store');
date_default_timezone_set('Asia/Kolkata');
$days = (($_GET['range'] ?? '') === '7') ? 7 : 30;
$dir = studio_storage_dir();
$siteFile = studio_site_data_file();
$site = $siteFile && is_file($siteFile) ? json_decode((string)file_get_contents($siteFile), true) : [];
if (!is_array($site)) $site = [];
$photos = [];
foreach (($site['photos'] ?? []) as $photo) if (isset($photo['id'])) $photos[(string)$photo['id']] = $photo['title'] ?? $photo['id'];
$categories = array_values($site['categories'] ?? []);
$totals = []; $daily = [];
for ($i = $days - 1; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $path = $dir !== false ? $dir . '/analytics/' . $date . '.json' : '';
    $record = $path && is_file($path) ? json_decode((string)file_get_contents($path), true) : [];
    if (!is_array($record)) $record = [];
    $daily[$date] = array_sum($record['pageview'] ?? []);
    foreach ($record as $type => $values) {
        if (!is_array($values)) continue;
        foreach ($values as $key => $count) $totals[$type][$key] = ($totals[$type][$key] ?? 0) + (int)$count;
    }
}
function ae($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function tally($totals, $type) { return array_sum($totals[$type] ?? []); }
function report_rows($values, $labels = []) {
    arsort($values);
    if (!$values) { echo '<p class="muted">No activity recorded yet.</p>'; return; }
    foreach (array_slice($values, 0, 12, true) as $key => $count) {
        echo '<div class="metric-row"><span>' . ae($labels[$key] ?? $key) . '</span><strong>' . number_format($count) . '</strong></div>';
    }
}
$views = tally($totals, 'pageview'); $visits = tally($totals, 'visit');
$timed = tally($totals, 'timed'); $seconds = tally($totals, 'seconds');
$avg = $timed ? round($seconds / $timed) : 0;
$max = max(1, max($daily));
$pages = ['portfolio'=>'Portfolio homepage','cart'=>'Cart','presets'=>'Presets & Actions'];
$sections = ['collections'=>'Collections','portfolio'=>'Portfolio','stories'=>'Stories','reviews'=>'Testimonials','instagram'=>'Instagram Journal','about'=>'About'];
$actions = ['instagram'=>'Instagram links opened','cart_add'=>'Added to cart','cart_remove'=>'Removed from cart','checkout'=>'Payment links opened'];
$sources = ['direct'=>'Direct / unknown','instagram'=>'Instagram','search'=>'Search engines','other'=>'Other websites'];
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Studio Analytics</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#101010;color:#f5f3ed;font:14px/1.5 system-ui,sans-serif}main{max-width:1200px;margin:auto;padding:30px 20px 65px}a{color:#c8a97e;text-decoration:none}a:hover{text-decoration:underline}.top,.ranges,.metric-row{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}h1,h2{font-family:Georgia,serif;font-weight:500}h1{font-size:clamp(32px,5vw,52px);margin:10px 0}h2{font-size:23px;margin:0 0 12px}.eyebrow{color:#c8a97e;text-transform:uppercase;letter-spacing:.2em;font-size:10px}.muted{color:#aaa69d}.ranges a{border:1px solid #444;border-radius:24px;padding:7px 14px}.ranges a.active{background:#c8a97e;color:#17130d}.stats,.reports{display:grid;gap:16px;margin:22px 0}.stats{grid-template-columns:repeat(4,1fr)}.reports{grid-template-columns:repeat(2,minmax(0,1fr))}.card{background:#191919;border:1px solid #333;border-radius:14px;padding:20px}.number{font:500 32px Georgia,serif;margin:6px 0;color:#e3c592}.metric-row{padding:9px 0;border-bottom:1px solid #303030}.metric-row:last-child{border:0}.chart{display:flex;align-items:end;gap:4px;height:150px;padding-top:10px}.bar{flex:1;min-width:2px;background:#c8a97e;border-radius:4px 4px 0 0;min-height:2px}.chart-labels{display:flex;justify-content:space-between;color:#aaa69d;font-size:11px;margin-top:8px}.wide{grid-column:1/-1}@media(max-width:700px){.stats{grid-template-columns:repeat(2,1fr)}.reports{grid-template-columns:1fr}.card{padding:15px}}
 .live-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}.live-dot{display:inline-block;width:9px;height:9px;border-radius:50%;background:#8fc8a1;margin-right:7px}.live-grid{display:grid;grid-template-columns:1fr 2fr;gap:18px;margin-top:16px}.live-grid .card{background:#151515}.live-grid h3{margin:0 0 8px;font:500 18px Georgia,serif}.live-grid .metric-row{font-size:13px}@media(max-width:700px){.live-grid{grid-template-columns:1fr}}
 .map-list{display:grid;gap:7px;margin-top:14px}.map-row{display:grid;grid-template-columns:110px 1fr;align-items:center;gap:10px}.map-label{font-size:12px;color:#c8b28d}.map-track{position:relative;height:48px;border:1px solid #38342c;border-radius:6px;background:repeating-linear-gradient(90deg,#211e19 0,#211e19 calc(25% - 1px),#38342c 25%);overflow:hidden}.map-marker{position:absolute;width:11px;height:11px;border-radius:50%;background:#e1bc80;border:1px solid #fff0c7;box-shadow:0 0 9px #d4a361;transform:translate(-50%,-50%);transition:left .7s ease,top .7s ease}.map-marker.mobile{background:#8fbada;border-color:#c9e7ff;border-radius:2px;box-shadow:0 0 7px #6da6d0;transform:translate(-50%,-50%) rotate(45deg)}.map-marker.section{background:transparent;border:2px dashed #aaa69d;box-shadow:none}.map-legend{display:flex;gap:14px;flex-wrap:wrap;font-size:11px;color:#aaa69d;margin:8px 0}.map-legend span:before{content:'●';color:#e1bc80;margin-right:5px}.map-legend .mobile:before{content:'◆';color:#8fbada}.map-legend .section:before{content:'○';color:#aaa69d}.map-details{margin-top:20px}.map-details summary{cursor:pointer;font:500 19px Georgia,serif;color:#e3c592}.map-empty{font-size:12px;color:#aaa69d}@media(max-width:500px){.map-row{grid-template-columns:78px 1fr}.map-track{height:42px}}@media(prefers-reduced-motion:reduce){.map-marker{transition:none}}
.test-live{border:1px solid #796344;border-radius:20px;padding:7px 14px;background:#292218;color:#e3c592;cursor:pointer;font:inherit;font-size:12px}.test-live:disabled{opacity:.6}</style></head><body><main><div class="top"><a href="index.php">← Studio dashboard</a><div class="ranges"><a class="<?= $days===7?'active':'' ?>" href="?range=7">7 days</a><a class="<?= $days===30?'active':'' ?>" href="?range=30">30 days</a></div></div>
<p class="eyebrow">Studio insights</p><h1>Website analytics</h1><p class="muted">Activity recorded over the last <?= $days ?> days · India time. Reports begin after this feature is published.</p>
<section class="card" aria-label="Live visitor activity">
 <div class="live-head"><h2><span class="live-dot"></span>Live activity</h2><span id="liveStatus" class="muted">Connecting…</span></div>
 <div class="live-head"><button id="testLive" type="button" class="test-live">Test live connection</button><a href="../?live_test=1" target="_blank" rel="noopener">Test visitor page ↗</a><span id="testLiveResult" class="muted" role="status"></span></div>
 <div class="muted">Active browser tabs</div><div class="number" id="liveCount">—</div>
 <div class="live-grid">
  <div class="card"><h3>Currently viewing</h3><div id="liveAreas"></div></div>
  <div class="card"><h3>Recent activity</h3><div id="liveEvents"></div></div>
 </div>
 <details class="map-details" open>
  <summary>Live Visitor Map</summary>
  <p class="muted">A simplified map of website sections. Positions are approximate and update every 4 seconds.</p>
  <div class="map-legend"><span>Desktop cursor</span><span class="mobile">Mobile scroll</span><span class="section">Section only</span></div>
  <div id="visitorMap" class="map-list"></div>
  <p id="mapStatus" class="map-empty">Waiting for activity…</p>
 </details>
 <details class="map-details" open>
  <summary>Live page preview</summary>
  <p class="muted">Choose an active visitor to follow the website section and open photograph. The layout is recreated in this preview and may differ from their screen.</p>
  <label for="previewVisitor">Active visitor</label>
  <select id="previewVisitor" disabled style="margin:8px;padding:8px;background:#222;color:#eee;border:1px solid #555;border-radius:6px"></select>
  <p id="visitorPreviewStatus" class="muted">No active visitor selected.</p>
  <div id="visitorPreviewPanel">
   <div class="preview-controls"><span>Live preview</span><button type="button" id="visitorPreviewExpand" aria-pressed="false">Expand to full view</button></div>
   <iframe id="visitorPreviewFrame" title="Live website page preview" tabindex="-1" hidden style="width:100%;height:440px;border:1px solid #514431;border-radius:9px;background:#101010;pointer-events:none"></iframe>
  </div>
  <style>
   .preview-controls{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:8px 0;color:#d7c5aa}
   #visitorPreviewPanel.is-expanded{position:fixed;inset:0;z-index:9999;background:#101010;padding:14px;display:flex;flex-direction:column}
   #visitorPreviewPanel.is-expanded iframe{flex:1;min-height:0;height:auto!important;border-radius:4px}
   body.preview-expanded{overflow:hidden}
  </style>
 </details>
 <p class="muted">Refreshes every 4 seconds. Active tabs are approximate and expire after 25 seconds without an update. Recent activity covers the last 10 minutes.</p>
</section>
<section class="stats">
<div class="card"><div class="muted">Page views</div><div class="number"><?= number_format($views) ?></div></div>
<div class="card"><div class="muted">Visits (approx.)</div><div class="number"><?= number_format($visits) ?></div></div>
<div class="card"><div class="muted">Avg. visible time</div><div class="number"><?= floor($avg/60) ?>m <?= $avg%60 ?>s</div></div>
<div class="card"><div class="muted">Photo opens</div><div class="number"><?= number_format(tally($totals,'photo')) ?></div></div>
</section>
<section class="card"><h2>Daily page views</h2><div class="chart" role="img" aria-label="Daily page views chart"><?php foreach ($daily as $date=>$count): ?><div class="bar" title="<?= ae($date . ': ' . $count) ?>" style="height:<?= round($count/$max*100) ?>%"></div><?php endforeach; ?></div><div class="chart-labels"><span><?= ae(array_key_first($daily)) ?></span><span><?= ae(array_key_last($daily)) ?></span></div></section>
<section class="reports">
<div class="card"><h2>Pages viewed</h2><?php report_rows($totals['pageview'] ?? [], $pages); ?></div>
<div class="card"><h2>Visit sources</h2><?php report_rows($totals['visit'] ?? [], $sources); ?></div>
<div class="card"><h2>Popular photos</h2><?php report_rows($totals['photo'] ?? [], $photos); ?></div>
<div class="card"><h2>Collections selected</h2><?php report_rows($totals['collection'] ?? [], $categories); ?></div>
<div class="card"><h2>Sections reached</h2><?php report_rows($totals['section'] ?? [], $sections); ?></div>
<div class="card"><h2>Visitor actions</h2><?php report_rows($totals['action'] ?? [], $actions); ?></div>
</section><p class="muted">Counts are approximate. Visits use a browser-tab marker. Visible time uses pages that report their duration. Payment link clicks do not confirm a purchase. This report does not identify individual visitors.</p>
</main><script src="visitor-preview.js?v=2"></script><script src="live-dashboard.js?v=5"></script></body></html>
