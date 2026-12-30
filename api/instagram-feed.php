<?php
// Read the Instagram feed for the Studio Journal.
require_once __DIR__ . '/storage.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$dir = studio_storage_dir();
$token = getenv('INSTAGRAM_ACCESS_TOKEN') ?: '';
if (!$token && $dir !== false && is_file($dir . '/instagram-token.txt')) {
    $token = trim((string)file_get_contents($dir . '/instagram-token.txt'));
}
if (!$token || preg_match('/[\r\n]/', $token)) {
    echo json_encode(['connected' => false, 'posts' => []]);
    exit;
}
$cache = $dir !== false ? $dir . '/instagram-feed.json' : false;
if ($cache && is_file($cache) && time() - filemtime($cache) < 900) {
    $saved = json_decode((string)file_get_contents($cache), true);
    if (is_array($saved) && isset($saved['posts'])) {
        echo json_encode($saved);
        exit;
    }
}
$url = 'https://graph.instagram.com/me/media?fields=id,caption,media_type,media_url,thumbnail_url,permalink&limit=6';
$context = stream_context_create(['http' => [
    'method' => 'GET',
    'header' => "Authorization: Bearer " . $token . "\r\n",
    'timeout' => 12,
    'ignore_errors' => true
]]);
$raw = @file_get_contents($url, false, $context);
$data = $raw !== false ? json_decode($raw, true) : null;
if (!is_array($data) || !isset($data['data']) || !is_array($data['data'])) {
    echo json_encode(['connected' => false, 'posts' => []]);
    exit;
}
$posts = [];
foreach ($data['data'] as $post) {
    $image = ($post['media_type'] ?? '') === 'VIDEO' ? ($post['thumbnail_url'] ?? '') : ($post['media_url'] ?? '');
    $link = $post['permalink'] ?? '';
    if (!$image || !preg_match('~^https://(?:www\.)?instagram\.com/~i', $link)) continue;
    $posts[] = ['image' => $image, 'caption' => (string)($post['caption'] ?? 'Instagram post'), 'url' => $link];
}
$result = ['connected' => true, 'posts' => $posts];
if ($cache) @file_put_contents($cache, json_encode($result), LOCK_EX);
echo json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
