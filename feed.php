<?php
require_once 'includes/content.php';
header('Content-Type: application/rss+xml; charset=utf-8');

$base = xuverse_base_url();
$copy = xuverse_content('copy');
$site = xuverse_content('site');
$articles = xuverse_published('articles');
usort($articles, static fn($a, $b) => strcmp($b['published_at'] ?? '', $a['published_at'] ?? ''));
$rssDate = static fn($iso) => $iso ? gmdate(DATE_RSS, strtotime($iso)) : '';

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
<title><?= e($site['site_title'] . ' — Writing') ?></title>
<link><?= e($base . '/articles') ?></link>
<atom:link href="<?= e($base . '/feed.xml') ?>" rel="self" type="application/rss+xml"/>
<description><?= e('Essays and research by ' . $copy['name'] . '.') ?></description>
<language>en</language>
<?php if ($articles): ?><lastBuildDate><?= e($rssDate($articles[0]['published_at'] ?? '')) ?></lastBuildDate><?php endif; ?>
<?php foreach ($articles as $article): $url = $base . '/articles/' . $article['slug']; ?>
<item>
<title><?= e($article['title']) ?></title>
<link><?= e($url) ?></link>
<guid isPermaLink="true"><?= e($url) ?></guid>
<description><?= e($article['summary']) ?></description>
<?php if (!empty($article['published_at'])): ?><pubDate><?= e($rssDate($article['published_at'])) ?></pubDate><?php endif; ?>
</item>
<?php endforeach; ?>
</channel>
</rss>
