<?php
require_once 'includes/content.php';

$copy = xuverse_content('copy');
$site = xuverse_content('site');
$projects = xuverse_published('projects');
usort($projects, fn ($a, $b) => ($b['slug'] === $site['featured_project']) <=> ($a['slug'] === $site['featured_project']));
$articles = xuverse_published('articles');
usort($articles, fn ($a, $b) => ($b['slug'] === $site['featured_article']) <=> ($a['slug'] === $site['featured_article']));
$portrait = $site['portrait'];
$portraitSizes = '(max-width: 600px) 52vw, (min-width: 1730px) 14vw, 280px';
$busanNow = new DateTimeImmutable('now', new DateTimeZone('Asia/Seoul'));

// One strip for everything visual: videos first, then photographs, then published card sets.
$frames = [];
foreach (xuverse_published('media') as $item) {
    $isVideo = ($item['type'] ?? '') === 'video';
    $image = $isVideo ? ($item['poster'] ?? '') : ($item['image'] ?? '');
    if ($image === '') continue;
    $frames[] = ['title' => $item['title'], 'image' => $image, 'kind' => $isVideo ? 'Video' : 'Photograph',
        'url' => ($isVideo ? 'videos/' : 'photos/') . $item['slug'], 'tall' => !$isVideo, 'video' => $isVideo, 'order' => $isVideo ? 0 : 1];
}
foreach (xuverse_published('published') as $post) {
    if (empty($post['cards'][0])) continue;
    $frames[] = ['title' => $post['title'], 'image' => $post['cards'][0], 'kind' => 'Card news',
        'url' => 'photos/' . $post['slug'], 'tall' => true, 'video' => false, 'order' => 2];
}
usort($frames, fn ($a, $b) => $a['order'] <=> $b['order']);

xuverse_public_start($site['home_title'], $copy['hero_intro']);
?>

<section class="hero" aria-labelledby="home-title">
    <div class="wrap">
        <p class="hero-meta">
            <span><?= e($site['headline']) ?></span>
            <span class="clock"><?= e(explode(',', $copy['location'])[0]) ?> <time data-clock datetime="<?= e($busanNow->format(DATE_ATOM)) ?>"><?= e($busanNow->format('H:i')) ?></time> KST</span>
        </p>
        <h1 id="home-title" class="hero-name"><?php foreach (preg_split('/\s+/', trim($copy['name'])) as $i => $word): ?><?= $i ? ' ' : '' ?><span class="w"><?= e($word) ?></span><?php endforeach; ?></h1>
        <div class="hero-foot">
            <div class="hero-copy">
                <p class="hero-line"><?= e($copy['hero_headline']) ?></p>
                <div class="hero-actions">
                    <a class="xu-primary" href="#selected-work"><?= e($copy['hero_work_action']) ?></a>
                    <a class="xu-link" href="<?= e(xuverse_url('about')) ?>"><?= e($copy['hero_about_action']) ?></a>
                </div>
            </div>
            <figure class="hero-portrait frame xu-image-reveal">
                <picture>
                    <?= xuverse_avif_source($portrait, $portraitSizes) ?>
                    <img src="<?= e(xuverse_asset($portrait)) ?>" <?= xuverse_image_attributes($portrait) ?> <?= xuverse_responsive_image_attributes($portrait, $portraitSizes) ?> alt="<?= e($site['portrait_alt']) ?>" fetchpriority="high" decoding="async">
                </picture>
            </figure>
        </div>
    </div>
</section>

<?php if ($projects): ?>
<section id="selected-work" class="index-section" aria-labelledby="work-title">
    <div class="wrap">
        <header class="index-head">
            <h2 id="work-title"><?= e($site['featured_heading']) ?><sup><?= count($projects) ?></sup></h2>
            <a class="xu-link" href="<?= e(xuverse_url('projects')) ?>"><?= e(xuverse_site_label('home_all_projects', 'All projects')) ?></a>
        </header>
        <ul class="rows">
            <?php foreach ($projects as $project): ?>
            <li>
                <a class="row row-work" data-morph href="<?= e(xuverse_url('projects/' . $project['slug'])) ?>">
                    <?php if (!empty($project['image'])): ?>
                    <span class="row-thumb frame"><img src="<?= e(xuverse_asset($project['image'])) ?>" <?= xuverse_image_attributes($project['image']) ?> <?= xuverse_responsive_image_attributes($project['image'], '(max-width: 760px) 120px, (min-width: 1730px) 14vw, 270px') ?> alt="" loading="lazy" decoding="async"></span>
                    <?php endif; ?>
                    <span class="row-title"><?= e($project['title']) ?></span>
                    <span class="row-desc"><?= e(($project['home_summary'] ?? '') ?: $project['summary']) ?></span>
                    <span class="row-meta"><?= e($project['status'] ?? '') ?></span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<?php if ($articles): ?>
<section class="index-section" aria-labelledby="home-writing-title">
    <div class="wrap">
        <header class="index-head">
            <h2 id="home-writing-title"><?= e(xuverse_site_label('home_writing_title', 'Writing')) ?><sup><?= count($articles) ?></sup></h2>
            <a class="xu-link" href="<?= e(xuverse_url('articles')) ?>"><?= e(xuverse_site_label('home_all_articles', 'All writing')) ?></a>
        </header>
        <ul class="rows">
            <?php foreach ($articles as $article): ?>
            <li>
                <a class="row row-writing" href="<?= e(xuverse_url('articles/' . $article['slug'])) ?>">
                    <span class="row-title"><?= e($article['title']) ?></span>
                    <span class="row-desc"><?= e($article['subtitle'] ?? '') ?></span>
                    <span class="row-meta"><?= e($article['category'] ?? $article['type'] ?? '') ?></span>
                    <span class="row-date"><?= !empty($article['reading_time_minutes']) ? e($article['reading_time_minutes'] . ' min') : e($article['date_display'] ?? '') ?></span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<?php if ($frames): ?>
<section class="index-section" aria-labelledby="home-media-title">
    <div class="wrap">
        <header class="index-head">
            <h2 id="home-media-title"><?= e(xuverse_site_label('home_media_title', 'Photo & film')) ?><sup><?= count($frames) ?></sup></h2>
            <div class="sheet-head-actions">
                <a class="xu-link" href="<?= e(xuverse_url('media')) ?>"><?= e(xuverse_site_label('home_explore_media', 'All media')) ?></a>
            <div class="sheet-controls" data-sheet-controls hidden>
                <button type="button" data-sheet-step="-1" aria-label="Scroll back"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
                <button type="button" data-sheet-step="1" aria-label="Scroll forward"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
            </div>
            </div>
        </header>
    </div>
    <ul class="sheet" data-sheet tabindex="0" aria-label="<?= e(xuverse_site_label('home_media_title', 'Photo & film')) ?>">
            <?php foreach ($frames as $frame): ?>
            <li<?= $frame['tall'] ? ' class="is-tall"' : '' ?>>
                <a class="sheet-link" href="<?= e(xuverse_url($frame['url'])) ?>">
                    <div class="frame xu-image-reveal">
                        <div><img src="<?= e(xuverse_asset($frame['image'])) ?>" <?= xuverse_image_attributes($frame['image']) ?> <?= xuverse_responsive_image_attributes($frame['image'], $frame['tall'] ? '(max-width: 860px) 176px, 256px' : '(max-width: 760px) 256px, (min-width: 1730px) 21vw, 416px') ?> alt="" loading="lazy" decoding="async"><?php if ($frame['video']): ?><span class="play-mark" aria-hidden="true"></span><?php endif; ?></div>
                    </div>
                    <div class="sheet-copy"><h3><?= e($frame['title']) ?></h3><span><?= e($frame['kind']) ?></span></div>
                </a>
            </li>
            <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<section class="index-section statement" aria-labelledby="home-about-title">
    <div class="wrap statement-grid">
        <?php $hasFocus = !empty($copy['current_focus']); // The About page opens with the longer statement, so Home says what is happening now. ?>
        <h2 id="home-about-title"><?= e($hasFocus ? xuverse_site_label('about_focus_title', 'Right now') : xuverse_site_label('about_title', 'About')) ?></h2>
        <div>
            <p class="statement-text"><?= e($hasFocus ? $copy['current_focus'] : $copy['about']) ?></p>
            <a class="xu-link" href="<?= e(xuverse_url('about')) ?>"><?= e($copy['hero_about_action']) ?></a>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
