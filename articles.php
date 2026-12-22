<?php
require_once __DIR__ . '/includes/content.php';

$copy = xuverse_content('copy');
$site = xuverse_content('site');
$articles = xuverse_published('articles');
$featuredSlug = $site['featured_article'] ?? '';
if (!in_array($featuredSlug, array_column($articles, 'slug'), true)) {
    $featuredSlug = $articles[0]['slug'] ?? '';
}
usort($articles, static fn($a, $b) => ($b['slug'] === $featuredSlug) <=> ($a['slug'] === $featuredSlug));
xuverse_public_start($site['articles_page_heading'], $copy['articles_intro'], 'articles');
?>
<section class="page">
    <div class="wrap">
        <header class="page-head">
            <h1><?= e($site['articles_page_heading']) ?></h1>
            <p><?= e($copy['articles_intro']) ?></p>
        </header>
        <?php if (count($articles) > 6): // A short list is quicker to read than to search. ?>
        <div class="collection-tools" data-collection-tools hidden>
            <div class="search">
                <label for="content-search"><?= e(xuverse_site_label('work_search_articles', 'Search articles')) ?></label>
                <div class="search-fields">
                    <input type="search" id="content-search" aria-controls="content-results">
                    <button type="button" class="xw-control" data-clear-search><?= e(xuverse_site_label('work_search_clear', 'Clear')) ?></button>
                </div>
            </div>
            <p class="collection-count" role="status" aria-live="polite"></p>
        </div>
        <p class="collection-empty" data-collection-empty hidden><?= e(xuverse_site_label('work_search_empty', 'No matches. Try another word.')) ?></p>
        <?php endif; ?>
        <div class="entry-list" id="content-results" data-collection>
            <?php foreach ($articles as $item):
                $isFeatured = $item['slug'] === $featuredSlug;
                $isResearch = !empty($item['study_type']);
                $category = $item['category'] ?? $item['type'] ?? '';
                $dateTime = ($item['date_precision'] ?? 'year') === 'year' ? '' : ($item['written_date'] ?? '');
                $searchTerms = array_merge([$item['subtitle'] ?? '', $item['status'] ?? '', $item['summary']], $item['tags'] ?? []);
            ?>
            <article class="entry<?= $isFeatured ? ' entry-feature' : '' ?>" data-search="<?= e(implode(' ', $searchTerms)) ?>">
                <div class="entry-meta">
                    <?php if ($category): ?><p><?= e($category) ?></p><?php endif; ?>
                    <?php if (!empty($item['date_display'])): ?>
                    <p><time<?= $dateTime === '' ? '' : ' datetime="' . e($dateTime) . '"' ?>><?= e($item['date_display']) ?></time></p>
                    <?php endif; ?>
                    <?php if (!empty($item['reading_time_minutes'])): ?><p><?= e($item['reading_time_minutes']) ?> min read</p><?php endif; ?>
                </div>
                <div class="entry-copy">
                    <h2><a href="<?= e(xuverse_url('articles/' . $item['slug'])) ?>"><?= e($item['title']) ?></a></h2>
                    <p><?= e($isFeatured ? $item['summary'] : (($item['subtitle'] ?? '') ?: $item['summary'])) ?></p>
                    <?php if ($isResearch && !empty($item['status'])): ?>
                    <p class="entry-status"><?= e($item['status']) ?></p>
                    <?php endif; ?>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
