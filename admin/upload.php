<?php
require_once __DIR__ . '/auth.php';
require_once dirname(__DIR__) . '/api/storage.php';
studio_require_admin();
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['photo'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Choose an image to upload.']);
    exit;
}
$photo = $_FILES['photo'];
if ($photo['error'] !== UPLOAD_ERR_OK || $photo['size'] > 20 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(['error' => 'Upload failed or the image is larger than 20 MB.']);
    exit;
}
$info = @getimagesize($photo['tmp_name']);
$mime = $info['mime'] ?? '';
$extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
if (!isset($extensions[$mime])) {
    http_response_code(415);
    echo json_encode(['error' => 'Use a JPG, PNG, WEBP, or GIF image.']);
    exit;
}
$folder = studio_photos_dir();
if ($folder === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not create the photo folder.']);
    exit;
}
$name = 'photo-' . bin2hex(random_bytes(8)) . '.' . $extensions[$mime];
if (!move_uploaded_file($photo['tmp_name'], $folder . '/' . $name)) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not store the uploaded image.']);
    exit;
}
echo json_encode(['ok' => true, 'url' => '/api/photo.php?name=' . rawurlencode($name)]);
