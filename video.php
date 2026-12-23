<?php
require_once __DIR__ . '/includes/content.php';
require_once __DIR__ . '/includes/media-gallery.php';
$video = xuverse_find_public('media', $_GET['slug'] ?? '', (int)($_GET['id'] ?? 0));
if (!$video || $video['type'] !== 'video') {
    http_response_code(404);
    require '404.php';
    exit;
}
if (empty($_GET['slug'])) {
    header('Location: ' . xuverse_url('videos/' . $video['slug']), true, 301);
    exit;
}
$embedUrl = xuverse_youtube_embed($video['url']);
$videoId = basename(parse_url($embedUrl, PHP_URL_PATH) ?? '');
$pageImage = $video['poster'] ?? ('https://i.ytimg.com/vi/' . $videoId . '/hqdefault.jpg');
$schemaData = [
    '@type' => 'VideoObject',
    'name' => $video['title'],
    'description' => $video['summary'],
    'thumbnailUrl' => [xuverse_absolute_url($pageImage)],
    'contentUrl' => $video['url'],
    'embedUrl' => $embedUrl
];
xuverse_public_start($video['title'], $video['summary'], 'videos/' . $video['slug']);
?>

<section class="xw-media-detail xw-video-detail xu-tone-dark media-detail-section">
<div class="container">
<article class="media-detail">
<header class="xw-media-detail-head reveal">
<h1><?= e($video['title']) ?></h1>
</header>
<div class="reveal">
<?php xuverse_inline_video($video, $video['url'], '(max-width: 1376px) 92vw, (min-width: 1730px) 74vw, 1280px'); ?>
</div>
<div class="media-detail-info reveal">
<div class="prose"><?= xuverse_markdown(!empty($video['description']) ? $video['description'] : $video['summary']) ?></div>
<?php if (!empty($video['credit_note'])): ?>
<p class="media-credit"><?= e($video['credit_note']) ?></p>
<?php endif; ?>
<div class="xw-media-actions">
<a href="<?= e($video['url']) ?>" target="_blank" rel="noopener noreferrer" class="xw-media-action"><?= e(xuverse_site_label('media_youtube_action', 'Watch on YouTube')) ?></a>
<a href="<?= e(xuverse_url('media#videos')) ?>" class="xw-media-link"><?= e(xuverse_site_label('media_all_videos_action', 'All videos')) ?></a>
</div>
</div>
</article>
</div>
</section>

<?php include 'includes/footer.php'; ?>
