<?php
require_once __DIR__ . '/storage.php';
function studio_search_photos() {
    $file = studio_site_data_file();
    $data = $file && is_file($file) ? json_decode((string)file_get_contents($file), true) : [];
    if (!is_array($data)) return [];
    $hidden = $data['hiddenCategories'] ?? [];
    $photos = [];
    foreach (($data['photos'] ?? []) as $photo) {
        if (!is_array($photo) || empty($photo['id']) || !preg_match('/^[A-Za-z0-9_-]{1,80}$/', (string)$photo['id'])) continue;
        if (($photo['showPortfolio'] ?? true) === false || ($photo['hidden'] ?? false) || in_array($photo['category'] ?? '', $hidden, true)) continue;
        $photos[(string)$photo['id']] = $photo;
    }
    return $photos;
}
function studio_search_photo_url($id) {
    return 'https://rajeshsriramphotography.com/photo.php?id=' . rawurlencode($id);
}
function studio_search_escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
