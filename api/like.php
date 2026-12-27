<?php
require_once __DIR__ . '/storage.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'POST required.']);
    exit;
}
$payload = json_decode(file_get_contents('php://input'), true);
$photoId = is_array($payload) ? (string)($payload['photoId'] ?? '') : '';
$action = is_array($payload) ? (string)($payload['action'] ?? '') : '';
if (!preg_match('/^[A-Za-z0-9_-]{1,80}$/', $photoId) || !in_array($action, ['like', 'unlike'], true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid like request.']);
    exit;
}
$file = studio_likes_file();
if ($file === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not access private Studio storage.']);
    exit;
}
$handle = @fopen($file, 'c+');
if (!$handle || !flock($handle, LOCK_EX)) {
    if ($handle) fclose($handle);
    http_response_code(500);
    echo json_encode(['error' => 'Could not save the like count.']);
    exit;
}
$raw = stream_get_contents($handle);
$data = json_decode($raw ?: '{}', true);
if (!is_array($data)) $data = [];
if (!is_array($data['counts'] ?? null)) $data['counts'] = [];
$count = max(0, (int)($data['counts'][$photoId] ?? 0) + ($action === 'like' ? 1 : -1));
$data['counts'][$photoId] = $count;
$json = json_encode($data, JSON_UNESCAPED_SLASHES);
rewind($handle);
ftruncate($handle, 0);
$written = $json !== false ? fwrite($handle, $json) : false;
fflush($handle);
flock($handle, LOCK_UN);
fclose($handle);
if ($written === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not save the like count.']);
    exit;
}
echo json_encode(['count' => $count]);
