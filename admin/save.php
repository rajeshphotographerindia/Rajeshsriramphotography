<?php
require_once __DIR__ . '/auth.php';
require_once dirname(__DIR__) . '/api/storage.php';
studio_require_admin();
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'POST required.']);
    exit;
}
$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload) || !is_array($payload['photos'] ?? null) || !is_array($payload['hero'] ?? null) || !is_array($payload['categories'] ?? null)) {
    http_response_code(400);
    echo json_encode(['error' => 'Hero, category, and photo data are required.']);
    exit;
}
$categories = [];
foreach ($payload['categories'] as $category) {
    if (!is_string($category)) continue;
    $category = trim($category);
    if ($category === '' || strlen($category) > 120) continue;
    $key = strtolower($category);
    if (!isset($categories[$key])) $categories[$key] = $category;
}
$categories = array_values($categories);
if (!$categories || count($categories) > 50 || count($payload['photos']) > 300) {
    http_response_code(400);
    echo json_encode(['error' => 'Use 1 to 50 collections and no more than 300 photographs.']);
    exit;
}
$file = studio_site_data_file();
if ($file === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not access private Studio storage. Check the hosting account folder permissions.']);
    exit;
}
$existing = is_file($file) ? json_decode(file_get_contents($file), true) : [];
$out = is_array($existing) ? $existing : [];
$out['hero'] = $payload['hero'];
$out['photos'] = array_values($payload['photos']);
$out['categories'] = $categories;
if (is_array($payload['brand'] ?? null)) $out['brand'] = array_merge(is_array($out['brand'] ?? null) ? $out['brand'] : [], $payload['brand']);
$json = json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
if ($json === false || file_put_contents($file, $json . PHP_EOL, LOCK_EX) === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not save site data. Check folder write permissions.']);
    exit;
}
echo json_encode(['ok' => true]);
