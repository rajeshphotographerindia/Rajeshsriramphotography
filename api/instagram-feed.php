<?php
require_once __DIR__ . '/storage.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function feed_result($connected, $posts = [], $status = '') {
    echo json_encode(['connected' => $connected, 'posts' => $posts, 'status' => $status], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
$dir = studio_storage_dir();
$token = getenv('INSTAGRAM_ACCESS_TOKEN') ?: '';
if (!$token) {
    if ($dir === false) feed_result(false, [], 'storage_unavailable');
    $file = $dir . '/instagram-token.txt';
    if (!is_file($file)) feed_result(false, [], 'token_file_missing');
    $token = trim((string)@file_get_contents($file));
}
$token = trim($token, " \t\n\r\0\x0B\xEF\xBB\xBF");
if (!$token || preg_match('/[\r\n]/', $token)) feed_result(false, [], 'token_file_empty_or_invalid');
$cache = $dir !== false ? $dir . '/instagram-feed.json' : false;
if ($cache && is_file($cache) && time() - filemtime($cache) < 900) {
    $saved = json_decode((string)file_get_contents($cache), true);
    if (is_array($saved) && isset($saved['posts'])) feed_result(true, $saved['posts'], 'connected');
}
$account = getenv('INSTAGRAM_ACCOUNT_ID') ?: '';
if (!$account && $dir !== false && is_file($dir . '/instagram-account-id.txt')) {
    $account = trim((string)@file_get_contents($dir . '/instagram-account-id.txt'));
}
if ($account && !preg_match('/^[0-9]+$/', $account)) feed_result(false, [], 'instagram_account_id_invalid');
$host = $account ? 'https://graph.facebook.com/v27.0/' . $account . '/media' : 'https://graph.instagram.com/me/media';
$url = $host . '?fields=id,caption,media_type,media_url,thumbnail_url,permalink&limit=6';
$raw = false;
$http = 0;
if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token]]);
    $raw = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
} elseif (ini_get('allow_url_fopen')) {
    $context = stream_context_create(['http' => ['method' => 'GET', 'header' => "Authorization: Bearer " . $token . "\r\n", 'timeout' => 12, 'ignore_errors' => true]]);
    $raw = @file_get_contents($url, false, $context);
}
$data = $raw !== false ? json_decode($raw, true) : null;
if (!is_array($data)) feed_result(false, [], 'instagram_connection_unavailable');
if (isset($data['error'])) {
    $error = $data['error'];
    echo json_encode([
        'connected' => false,
        'posts' => [],
        'status' => 'instagram_request_rejected',
        'instagram_code' => isset($error['code']) ? (int)$error['code'] : null,
        'instagram_subcode' => isset($error['error_subcode']) ? (int)$error['error_subcode'] : null
    ]);
    exit;
}
if (!isset($data['data']) || !is_array($data['data'])) feed_result(false, [], 'instagram_response_unavailable');
$posts = [];
foreach ($data['data'] as $post) {
    $image = ($post['media_type'] ?? '') === 'VIDEO' ? ($post['thumbnail_url'] ?? '') : ($post['media_url'] ?? '');
    $link = $post['permalink'] ?? '';
    if (!$image || !preg_match('~^https://(?:www\.)?instagram\.com/~i', $link)) continue;
    $posts[] = ['image' => $image, 'caption' => (string)($post['caption'] ?? 'Instagram post'), 'url' => $link];
}
if ($cache) @file_put_contents($cache, json_encode(['posts' => $posts]), LOCK_EX);
feed_result(true, $posts, 'connected');
