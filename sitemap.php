<?php
require_once __DIR__ . '/api/photo-pages.php';
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
<url><loc>https://rajeshsriramphotography.com/</loc></url>
<?php foreach (studio_search_photos() as $id => $photo):
    $image = studio_public_image_url($photo['image'] ?? '');
    if (is_string($image) && strpos($image, '/api/photo.php?') === 0) $image = 'https://rajeshsriramphotography.com' . $image;
?>
<url><loc><?= studio_search_escape(studio_search_photo_url((string)$id)) ?></loc>
<?php if (is_string($image) && preg_match('~^https?://~i', $image)): ?><image:image><image:loc><?= studio_search_escape($image) ?></image:loc></image:image><?php endif; ?>
</url>
<?php endforeach; ?>
</urlset>
