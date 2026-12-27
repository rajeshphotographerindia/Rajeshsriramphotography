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
if (is_array($payload['about'] ?? null)) $out['about'] = array_merge(is_array($out['about'] ?? null) ? $out['about'] : [], $payload['about']);
if (isset($payload['featuredTiles'])) {
    if (!is_array($payload['featuredTiles']) || count($payload['featuredTiles']) > 20) { http_response_code(400); echo json_encode(['error' => 'Use no more than 20 homepage cards.']); exit; }
    $tiles = [];
    foreach ($payload['featuredTiles'] as $tile) {
        if (!is_array($tile)) continue;
        $id = (string)($tile['id'] ?? ''); $eyebrow = trim((string)($tile['eyebrow'] ?? '')); $title = trim((string)($tile['title'] ?? ''));
        $image = trim((string)($tile['image'] ?? '')); $href = trim((string)($tile['href'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9_-]{1,80}$/', $id) || $title === '' || strlen($title) > 120 || strlen($eyebrow) > 80 || $image === '') continue;
        if (!preg_match('~^(?:https?://|/api/photo\.php\?name=)[^\s<>"\']+$~i', $image)) continue;
        $external = parse_url($href);
        $safeExternal = is_array($external) && isset($external['scheme'], $external['host']) && strtolower($external['scheme']) === 'https';
        $safeLocal = preg_match('/^(?:#[A-Za-z0-9_-]+|[A-Za-z0-9][A-Za-z0-9._\/?=&%-]*)$/', $href) === 1;
        if (!$safeExternal && !$safeLocal) continue;
        $tiles[] = ['id'=>$id,'eyebrow'=>$eyebrow,'title'=>$title,'image'=>$image,'href'=>$href,'visible'=>!empty($tile['visible'])];
    }
    if (count($tiles) !== count($payload['featuredTiles'])) { http_response_code(400); echo json_encode(['error' => 'Check each homepage card title, image, and link.']); exit; }
    $out['featuredTiles'] = $tiles;
}
if (isset($payload['hiddenCategories']) && is_array($payload['hiddenCategories'])) {
    $out['hiddenCategories'] = array_values(array_unique(array_filter($payload['hiddenCategories'], function ($name) use ($categories) { return is_string($name) && in_array($name, $categories, true); })));
}
if (isset($payload['stories'])) {
    if (!is_array($payload['stories']) || count($payload['stories']) > 200) { http_response_code(400); echo json_encode(['error' => 'Use no more than 200 stories.']); exit; }
    $stories = [];
    foreach ($payload['stories'] as $story) {
        if (!is_array($story)) continue;
        $id = (string)($story['id'] ?? ''); $type = (string)($story['type'] ?? 'article'); $title = trim((string)($story['title'] ?? ''));
        $videoUrl = trim((string)($story['videoUrl'] ?? '')); $image = trim((string)($story['image'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9_-]{1,80}$/', $id) || !in_array($type, ['video', 'article'], true) || $title === '' || strlen($title) > 140) continue;
        if ($videoUrl !== '') { $u = parse_url($videoUrl); if (!$u || !isset($u['scheme'], $u['host']) || strtolower($u['scheme']) !== 'https') continue; }
        if ($type === 'video' && $videoUrl === '') continue;
        if ($image !== '' && !preg_match('~^(?:https?://|/api/photo\.php\?name=)[^\s<>"\']+$~i', $image)) continue;
        $excerpt = trim((string)($story['excerpt'] ?? '')); $body = trim((string)($story['body'] ?? '')); $location = trim((string)($story['location'] ?? ''));
        if (strlen($excerpt) > 800 || strlen($body) > 30000 || strlen($location) > 120) continue;
        $stories[] = ['id'=>$id,'type'=>$type,'title'=>$title,'videoUrl'=>$videoUrl,'image'=>$image,'excerpt'=>$excerpt,'body'=>$body,'location'=>$location,'visible'=>!empty($story['visible'])];
    }
    $out['stories'] = $stories;
}
if (isset($payload['instagram'])) {
    if (!is_array($payload['instagram']) || count($payload['instagram']) !== 6) {
        http_response_code(400);
        echo json_encode(['error' => 'The homepage Instagram gallery needs six items.']);
        exit;
    }
    $instagram = [];
    foreach ($payload['instagram'] as $item) {
        if (!is_array($item)) continue;
        $image = trim((string)($item['image'] ?? ''));
        $caption = trim((string)($item['caption'] ?? ''));
        $url = trim((string)($item['url'] ?? ''));
        $parts = $url !== '' ? parse_url($url) : false;
        $host = is_array($parts) ? strtolower((string)($parts['host'] ?? '')) : '';
        if ($image === '' || strlen($caption) > 160 || $parts === false || !isset($parts['scheme']) || strtolower($parts['scheme']) !== 'https' || !($host === 'instagram.com' || substr($host, -14) === '.instagram.com')) continue;
        if (!preg_match('~^(?:https?://|/api/photo\.php\?name=)[^\s<>"\']+$~i', $image)) continue;
        $instagram[] = ['image' => $image, 'caption' => $caption, 'url' => $url];
    }
    if (count($instagram) !== 6) {
        http_response_code(400);
        echo json_encode(['error' => 'Each Instagram tile needs an image and a valid Instagram post link.']);
        exit;
    }
    $out['instagram'] = $instagram;
}
if (isset($payload['testimonials'])) {
    if (!is_array($payload['testimonials']) || count($payload['testimonials']) < 1 || count($payload['testimonials']) > 20) {
        http_response_code(400);
        echo json_encode(['error' => 'Keep between 1 and 20 testimonials.']);
        exit;
    }
    $out['testimonials'] = array_values(array_filter($payload['testimonials'], 'is_array'));
}
if (isset($payload['products'])) {
    if (!is_array($payload['products']) || count($payload['products']) > 200) {
        http_response_code(400);
        echo json_encode(['error' => 'Use no more than 200 shop products.']);
        exit;
    }
    $products = [];
    foreach ($payload['products'] as $product) {
        if (!is_array($product)) continue;
        $id = (string)($product['id'] ?? '');
        $title = trim((string)($product['title'] ?? ''));
        $type = trim((string)($product['type'] ?? 'Digital Download'));
        $price = $product['price'] ?? null;
        $currency = (string)($product['currency'] ?? 'INR');
        $checkout = trim((string)($product['checkoutUrl'] ?? ''));
        $image = trim((string)($product['image'] ?? ''));
        if (!preg_match('/^[A-Za-z0-9_-]{1,80}$/', $id) || $title === '' || strlen($title) > 120 || strlen($type) > 80 || !is_numeric($price) || (float)$price < 0 || !in_array($currency, ['INR', 'USD'], true)) continue;
        $checkoutParts = $checkout !== '' ? parse_url($checkout) : false;
        if ($checkout !== '' && ($checkoutParts === false || !isset($checkoutParts['scheme'], $checkoutParts['host']) || !in_array(strtolower($checkoutParts['scheme']), ['http', 'https'], true))) continue;
        if ($image !== '' && !preg_match('~^(?:https?://|/api/photo\.php\?name=)[^\s<>"\']+$~i', $image)) continue;
        $description = trim((string)($product['description'] ?? ''));
        if (strlen($description) > 6000) continue;
        $products[] = [
            'id' => $id,
            'title' => $title,
            'type' => $type,
            'description' => $description,
            'price' => (float)$price,
            'currency' => $currency,
            'checkoutUrl' => $checkout,
            'image' => $image,
            'active' => !empty($product['active'])
        ];
    }
    $out['products'] = $products;
}
$json = json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
if ($json === false || file_put_contents($file, $json . PHP_EOL, LOCK_EX) === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Could not save site data. Check folder write permissions.']);
    exit;
}
echo json_encode(['ok' => true]);
