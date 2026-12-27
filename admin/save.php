<?php
require_once __DIR__ . '/auth.php';
studio_require_admin();
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'POST required.']);
    exit;
}
$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload) || !is_array($payload['photos'] ?? null) || !is_array($payload['hero'] ?? null)) {
    http_response_code(400);
    echo json_encode(['error' => 'Hero and photo data are required.']);
    exit;
}
if (count($payload['photos']) > 300) {
    http_response_code(400);
    echo json_encode(['error' => 'Too many photos.']);
    exit;
}
$out = ['hero' => $payload['hero'], 'photos' => array_values($payload['photos'])];
$file = dirname(__DIR__) . '/DATA/site-data.json';
$json = json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
if ($json === false || file_put_contents($file, $json . PHP_EOL, LOCK_EX) === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not save site data. Check folder write permissions.']);
    exit;
}
echo json_encode(['ok' => true]);
