<?php
// Studio content and uploaded originals live beside public_html, so a Git pull
// can replace the website files without replacing the photographer's data.
function studio_storage_home() {
    return dirname(__DIR__, 2);
}

function studio_storage_dir() {
    $dir = studio_storage_home() . DIRECTORY_SEPARATOR . '.studio-data';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    return is_dir($dir) && is_writable($dir) ? $dir : false;
}

function studio_legacy_roots() {
    $home = studio_storage_home();
    $roots = [dirname(__DIR__)];
    $backups = glob($home . DIRECTORY_SEPARATOR . 'public_html.pre-git-*', GLOB_ONLYDIR) ?: [];
    usort($backups, function ($a, $b) { return (int)@filemtime($b) - (int)@filemtime($a); });
    foreach ($backups as $backup) $roots[] = $backup;
    return $roots;
}

function studio_site_data_file() {
    $dir = studio_storage_dir();
    if ($dir === false) return false;
    $file = $dir . DIRECTORY_SEPARATOR . 'site-data.json';
    if (!is_file($file)) {
        foreach (studio_legacy_roots() as $root) {
            $legacy = $root . DIRECTORY_SEPARATOR . 'DATA' . DIRECTORY_SEPARATOR . 'site-data.json';
            if (is_file($legacy) && @copy($legacy, $file)) break;
        }
    }
    return $file;
}

function studio_likes_file() {
    $dir = studio_storage_dir();
    if ($dir === false) return false;
    $file = $dir . DIRECTORY_SEPARATOR . 'photo-likes.json';
    if (!is_file($file)) {
        foreach (studio_legacy_roots() as $root) {
            $legacy = $root . DIRECTORY_SEPARATOR . 'DATA' . DIRECTORY_SEPARATOR . 'photo-likes.json';
            if (is_file($legacy) && @copy($legacy, $file)) break;
        }
    }
    return $file;
}

function studio_photos_dir() {
    $dir = studio_storage_dir();
    if ($dir === false) return false;
    $photos = $dir . DIRECTORY_SEPARATOR . 'PHOTOGRAPHS';
    if (!is_dir($photos)) @mkdir($photos, 0700, true);
    return is_dir($photos) && is_writable($photos) ? $photos : false;
}

function studio_photo_path($name) {
    if (!is_string($name) || !preg_match('/^[A-Za-z0-9_.-]{1,180}$/', $name) || strpos($name, '..') !== false) return false;
    $photos = studio_photos_dir();
    if ($photos === false) return false;
    $stored = $photos . DIRECTORY_SEPARATOR . $name;
    if (is_file($stored)) return $stored;
    foreach (studio_legacy_roots() as $root) {
        $legacy = $root . DIRECTORY_SEPARATOR . 'DATA' . DIRECTORY_SEPARATOR . 'PHOTOGRAPHS' . DIRECTORY_SEPARATOR . $name;
        if (is_file($legacy) && @copy($legacy, $stored)) return $stored;
    }
    return false;
}

function studio_public_image_url($value) {
    if (!is_string($value)) return $value;
    if (preg_match('~^(?:\.\./)?DATA/PHOTOGRAPHS/([^/]+)$~', $value, $match)) {
        return '/api/photo.php?name=' . rawurlencode($match[1]);
    }
    return $value;
}

function studio_public_site_data($data) {
    if (isset($data['hero']['image'])) $data['hero']['image'] = studio_public_image_url($data['hero']['image']);
    if (isset($data['about']['portrait'])) $data['about']['portrait'] = studio_public_image_url($data['about']['portrait']);
    foreach (['photos', 'instagram', 'stories', 'featuredTiles'] as $list) {
        if (!isset($data[$list]) || !is_array($data[$list])) continue;
        foreach ($data[$list] as &$item) {
            if (is_array($item) && isset($item['image'])) $item['image'] = studio_public_image_url($item['image']);
        }
        unset($item);
    }
    return $data;
}
