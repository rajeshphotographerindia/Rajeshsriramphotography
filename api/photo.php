<?php
require_once __DIR__ . '/storage.php';
$name = (string)($_GET['name'] ?? '');
$file = studio_photo_path($name);
if ($file === false || !is_file($file)) {
    http_response_code(404);
    exit('Photo not found.');
}
$info = @getimagesize($file);
$mime = $info['mime'] ?? '';
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
    http_response_code(415);
    exit('Unsupported image.');
}
header('Content-Type: ' . $mime);
header('Content-Length: ' . (string)filesize($file));
header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');
readfile($file);
