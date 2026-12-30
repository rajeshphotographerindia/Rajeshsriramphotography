<?php
require_once __DIR__ . '/storage.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
$input = json_decode((string)file_get_contents('php://input', false, null, 0, 4096), true);
$id = (string)($input['tab'] ?? '');
$page = (string)($input['page'] ?? '');
$area = (string)($input['area'] ?? '');
$type = (string)($input['type'] ?? '');
$key = (string)($input['key'] ?? '');
$pages = ['portfolio','cart','presets'];
$areas = ['home','collections','portfolio','stories','reviews','instagram','about','cart','presets'];
$actions = ['instagram','cart_add','cart_remove','checkout'];
$valid = in_array($type, ['heartbeat','enter','leave'], true)
    || ($type === 'section' && in_array($key, $areas, true))
    || ($type === 'action' && in_array($key, $actions, true))
    || (in_array($type, ['photo','photo_menu'], true) && preg_match('/^[A-Za-z0-9_-]{1,80}$/', $key))
    || ($type === 'collection' && preg_match('/^[0-9]{1,3}$/', $key));
if (!preg_match('/^[a-f0-9]{32}$/', $id) || !in_array($page, $pages, true) || !in_array($area, $areas, true) || !$valid) {
    http_response_code(400); exit;
}
$dir = studio_storage_dir();
if ($dir === false) { http_response_code(503); exit; }
$file = @fopen($dir . '/live-activity.json', 'c+');
if (!$file || !flock($file, LOCK_EX)) { if ($file) fclose($file); http_response_code(503); exit; }
$data = json_decode(stream_get_contents($file), true);
if (!is_array($data)) $data = [];
$now = time();
$active = $data['active'] ?? [];
foreach ($active as $tab => $item) if (($item['seen'] ?? 0) < $now - 25) unset($active[$tab]);
$events = array_values(array_filter($data['events'] ?? [], function ($item) use ($now) { return ($item['time'] ?? 0) >= $now - 600; }));
if ($type === 'leave') unset($active[$id]);
else {
    $device = ($input['device'] ?? '') === 'mobile' ? 'mobile' : 'desktop';
    $pointArea = in_array(($input['pointArea'] ?? ''), $areas, true) ? $input['pointArea'] : $area;
    $percent = function ($value) { return max(0, min(100, (int)(round((float)$value / 5) * 5))); };
    $point = null;
    if ($device === 'desktop' && isset($input['x'], $input['y']) && is_numeric($input['x']) && is_numeric($input['y'])) {
        $point = ['area'=>$pointArea, 'x'=>$percent($input['x']), 'y'=>$percent($input['y'])];
    }
    $photo = (string)($input['photo'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_-]{1,80}$/', $photo)) $photo = '';
    $category = isset($input['category']) && is_numeric($input['category']) ? max(-1, min(999, (int)$input['category'])) : -1;
    $active[$id] = ['page'=>$page, 'area'=>$area, 'seen'=>$now, 'device'=>$device, 'progress'=>$percent($input['progress'] ?? 0), 'point'=>$point, 'photo'=>$photo, 'category'=>$category];
}
if (!in_array($type, ['heartbeat','leave'], true)) {
    $events[] = ['time'=>$now, 'type'=>$type, 'key'=>$key, 'page'=>$page];
    $events = array_slice($events, -50);
}
rewind($file); ftruncate($file, 0);
fwrite($file, json_encode(['active'=>$active, 'events'=>$events, 'lastSignal'=>$now]));
fflush($file); flock($file, LOCK_UN); fclose($file);
echo '{"ok":true}';
