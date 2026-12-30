<?php
require_once __DIR__ . '/auth.php';
if (!studio_admin_logged_in()) { http_response_code(401); exit; }
require_once __DIR__ . '/../api/storage.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$dir = studio_storage_dir();
$data = [];
if ($dir !== false && is_file($dir . '/live-activity.json')) {
    $file = fopen($dir . '/live-activity.json', 'r');
    if ($file) {
        if (flock($file, LOCK_SH)) { $data = json_decode(stream_get_contents($file), true) ?: []; flock($file, LOCK_UN); }
        fclose($file);
    }
}
$siteFile = studio_site_data_file();
$site = $siteFile && is_file($siteFile) ? json_decode((string)file_get_contents($siteFile), true) : [];
$photos = [];
foreach (($site['photos'] ?? []) as $photo) if (isset($photo['id'])) $photos[(string)$photo['id']] = $photo['title'] ?? $photo['id'];
$categories = array_values($site['categories'] ?? []);
$pages = ['portfolio'=>'Portfolio homepage','cart'=>'Cart','presets'=>'Presets & Actions'];
$areas = ['home'=>'Home','collections'=>'Collections','portfolio'=>'Portfolio','stories'=>'Stories','reviews'=>'Testimonials','instagram'=>'Instagram Journal','about'=>'About','cart'=>'Cart','presets'=>'Presets & Actions'];
$actions = ['instagram'=>'Opened Instagram','cart_add'=>'Added to cart','cart_remove'=>'Removed from cart','checkout'=>'Opened payment link'];
$now = time(); $count = 0; $byArea = []; $map = [];
foreach (($data['active'] ?? []) as $tab => $item) {
    if (($item['seen'] ?? 0) < $now - 25) continue;
    $count++;
    $map[] = [
        'tab'=>(string)$tab,
        'area'=>$item['area'] ?? 'home',
        'device'=>$item['device'] ?? 'desktop',
        'progress'=>(int)($item['progress'] ?? 0),
        'point'=>$item['point'] ?? null,
        'page'=>$item['page'] ?? 'portfolio',
        'photo'=>$item['photo'] ?? '',
        'photoTitle'=>$photos[$item['photo'] ?? ''] ?? '',
        'category'=>(int)($item['category'] ?? -1)
    ];
    $name = $areas[$item['area'] ?? ''] ?? 'Website';
    $byArea[$name] = ($byArea[$name] ?? 0) + 1;
}
$events = [];
foreach (array_reverse($data['events'] ?? []) as $item) {
    if (($item['time'] ?? 0) < $now - 600) continue;
    $type = $item['type'] ?? ''; $key = $item['key'] ?? ''; $page = $item['page'] ?? '';
    if ($type === 'enter') $label = 'Opened ' . ($pages[$page] ?? 'website');
    elseif ($type === 'section') $label = 'Viewed ' . ($areas[$key] ?? 'section');
    elseif ($type === 'photo') $label = 'Opened photo: ' . ($photos[$key] ?? $key);
    elseif ($type === 'photo_menu') $label = 'Opened photo context menu: ' . ($photos[$key] ?? $key);
    elseif ($type === 'collection') $label = 'Selected collection: ' . ($categories[(int)$key] ?? ('Collection ' . $key));
    elseif ($type === 'action') $label = $actions[$key] ?? 'Visitor action';
    else continue;
    $events[] = ['time'=>(int)$item['time'], 'label'=>$label];
    if (count($events) >= 30) break;
}
echo json_encode(['active'=>$count,'areas'=>$byArea,'events'=>$events,'map'=>$map,'lastSignal'=>($data['lastSignal'] ?? null),'updated'=>$now], JSON_UNESCAPED_UNICODE);
