<?php
require_once __DIR__ . '/api/photo-pages.php';
$id = (string)($_GET['id'] ?? '');
$photos = studio_search_photos();
if (!isset($photos[$id])) {
    http_response_code(404);
    echo '<!doctype html><html lang="en"><title>Photo not found</title><p>Photo not found. <a href="/">Return to the portfolio</a></p></html>';
    exit;
}
$p = $photos[$id];
$title = trim((string)($p['title'] ?? 'Photograph'));
$location = trim((string)($p['location'] ?? ''));
$category = trim((string)($p['category'] ?? ''));
$description = trim((string)($p['description'] ?? ''));
$summary = $description !== '' ? $description : trim($title . ($location ? ' in ' . $location : '') . ' — ' . $category . ' photography by Rajesh Sriram.');
$image = studio_public_image_url($p['image'] ?? '');
if (is_string($image) && strpos($image, '/api/photo.php?') === 0) $image = 'https://rajeshsriramphotography.com' . $image;
if (!is_string($image) || !preg_match('~^https?://~i', $image)) $image = '';
$url = studio_search_photo_url($id);
$schema = ['@context'=>'https://schema.org','@type'=>'ImageObject','name'=>$title,'description'=>$summary,'url'=>$url,'creator'=>['@type'=>'Person','name'=>'Rajesh Sriram']];
if ($image) $schema['contentUrl'] = $image;
$e = 'studio_search_escape';
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $e($title) ?> | Rajesh Sriram Photography</title>
<meta name="description" content="<?= $e(function_exists('mb_substr') ? mb_substr($summary, 0, 160, 'UTF-8') : $summary) ?>">
<link rel="canonical" href="<?= $e($url) ?>">
<meta property="og:type" content="article"><meta property="og:title" content="<?= $e($title) ?> | Rajesh Sriram Photography">
<meta property="og:description" content="<?= $e($summary) ?>"><meta property="og:url" content="<?= $e($url) ?>">
<?php if ($image): ?><meta property="og:image" content="<?= $e($image) ?>"><?php endif; ?>
<script type="application/ld+json"><?= json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<link rel="stylesheet" href="/photo-share.css?v=2"><script src="/photo-share.js?v=5" defer></script><style>body{margin:0;background:#111;color:#f3eee7;font:16px/1.6 system-ui,sans-serif}a{color:#d3b48a}header,main{max-width:1100px;margin:auto;padding:24px}header{border-bottom:1px solid #333}main img{width:100%;max-height:75vh;object-fit:contain;background:#090909}h1{font:normal clamp(2rem,5vw,4rem) Georgia,serif;margin-bottom:8px}.meta{color:#c5a77d}p{max-width:75ch}</style>
</head><body><header><a href="/">Rajesh Sriram Photography</a> · <a href="/#portfolio">Portfolio</a></header>
<main><div class="meta"><?= $e($category) ?><?= $location ? ' · ' . $e($location) : '' ?></div>
<h1><?= $e($title) ?></h1>
<?php if ($image): ?><img src="<?= $e($image) ?>" alt="<?= $e($title . ($location ? ' — ' . $location : '')) ?>"><?php endif; ?>
<p><?= $e($summary) ?></p><details class="photo-share" data-photo-share data-share-url="<?= $e($url) ?>" data-share-title="<?= $e($title) ?>" data-share-image="<?= $e($image) ?>"></details><p><a href="/#portfolio">Explore more photographs</a></p></main></body></html>
