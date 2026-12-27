<?php
require_once __DIR__ . '/storage.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
$file = studio_likes_file();
$data = $file !== false && is_file($file) ? json_decode(file_get_contents($file), true) : [];
echo json_encode(is_array($data) && is_array($data['counts'] ?? null) ? $data['counts'] : new stdClass());
