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
