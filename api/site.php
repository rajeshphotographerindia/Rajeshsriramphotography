<?php
require_once __DIR__ . '/storage.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
$file = studio_site_data_file();
if ($file === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Private Studio storage is unavailable. Check the hosting account folder permissions.']);
    exit;
}
if (!is_file($file)) {
    echo json_encode(['empty' => true]);
    exit;
}
$data = json_decode(file_get_contents($file), true);
if (!is_array($data)) {
    http_response_code(500);
    echo json_encode(['error' => 'Site data could not be read.']);
    exit;
}
echo json_encode(studio_public_site_data($data), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
