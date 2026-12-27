<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
$file = dirname(__DIR__) . '/DATA/photo-likes.json';
$data = is_file($file) ? json_decode(file_get_contents($file), true) : [];
echo json_encode(is_array($data) && is_array($data['counts'] ?? null) ? $data['counts'] : new stdClass());
