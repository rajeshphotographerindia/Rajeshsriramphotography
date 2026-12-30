<?php
require_once __DIR__ . '/storage.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
$input = json_decode((string)file_get_contents('php://input', false, null, 0, 4096), true);
$type = (string)($input['type'] ?? '');
$key = (string)($input['key'] ?? '');
$allowed = [
    'pageview' => ['portfolio', 'cart', 'presets'],
    'visit' => ['direct', 'instagram', 'search', 'other'],
    'section' => ['collections', 'portfolio', 'stories', 'reviews', 'instagram', 'about'],
    'action' => ['instagram', 'cart_add', 'cart_remove', 'checkout'],
    'time' => ['portfolio', 'cart', 'presets']
];
$valid = isset($allowed[$type]) && in_array($key, $allowed[$type], true);
if ($type === 'photo') $valid = (bool)preg_match('/^[A-Za-z0-9_-]{1,80}$/', $key);
if ($type === 'collection') $valid = (bool)preg_match('/^[0-9]{1,3}$/', $key);
if (!$valid) { http_response_code(400); exit; }
$dir = studio_storage_dir();
if ($dir === false) { http_response_code(503); exit; }
$dir .= DIRECTORY_SEPARATOR . 'analytics';
if (!is_dir($dir)) @mkdir($dir, 0700, true);
date_default_timezone_set('Asia/Kolkata');
$file = @fopen($dir . DIRECTORY_SEPARATOR . date('Y-m-d') . '.json', 'c+');
if (!$file || !flock($file, LOCK_EX)) { if ($file) fclose($file); http_response_code(503); exit; }
$record = json_decode(stream_get_contents($file), true);
if (!is_array($record)) $record = [];
if ($type === 'time') {
    $seconds = max(0, min(1800, (int)($input['seconds'] ?? 0)));
    $record['seconds'][$key] = ($record['seconds'][$key] ?? 0) + $seconds;
    $record['timed'][$key] = ($record['timed'][$key] ?? 0) + 1;
} else {
    $record[$type][$key] = ($record[$type][$key] ?? 0) + 1;
}
rewind($file);
ftruncate($file, 0);
fwrite($file, json_encode($record));
fflush($file);
flock($file, LOCK_UN);
fclose($file);
echo '{"ok":true}';
