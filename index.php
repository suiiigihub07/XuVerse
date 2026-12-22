<?php
require_once 'includes/content.php';

$copy = xuverse_content('copy');
$site = xuverse_content('site');
$video = xuverse_find_public('media', $site['featured_video']);
$projects = xuverse_published('projects');
usort($projects, fn ($a, $b) => ($b['slug'] === $site['featured_project']) <=> ($a['slug'] === $site['featured_project']));
$articles = xuverse_published('articles');
usort($articles, fn ($a, $b) => ($b['slug'] === $site['featured_article']) <=> ($a['slug'] === $site['featured_article']));
$portrait = $site['portrait'];
$portraitSizes = '(max-width: 720px) 40vw, 260px';
$busanNow = new DateTimeImmutable('now', new DateTimeZone('Asia/Seoul'));

xuverse_public_start($site['home_title'], $copy['hero_intro']);
?>

<section class="hero" aria-labelledby="home-title">
    <div class="wrap">
        <p class="hero-meta">
            <span><?= e($site['headline']) ?></span>
            <span class="clock"><?= e(explode(',', $copy['location'])[0]) ?> <time data-clock datetime="<?= e($busanNow->format(DATE_ATOM)) ?>"><?= e($busanNow->format('H:i')) ?></time> KST</span>
        </p>
        <h1 id="home-title" class="hero-name"><?= e($copy['name']) ?></h1>
        <div class="hero-foot">
            <div class="hero-copy">
                <p class="hero-line"><?= e($copy['hero_headline']) ?></p>
                <div class="hero-actions">
                    <a class="xu-primary" href="#selected-work"><?= e($copy['hero_work_action']) ?></a>
                    <a class="xu-link" href="<?= e(xuverse_url('about')) ?>"><?= e($copy['hero_about_action']) ?></a>
                </div>
            </div>
            <figure class="hero-portrait">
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
            <h2 id="work-title"><?= e($site['featured_heading']) ?></h2>
            <a class="xu-link" href="<?= e(xuverse_url('projects')) ?>"><?= e(xuverse_site_label('home_all_projects', 'All projects')) ?></a>
        </header>
        <ul class="rows" data-preview-list>
            <?php foreach ($projects as $project): ?>
            <li>
                <a class="row row-work" href="<?= e(xuverse_url('projects/' . $project['slug'])) ?>"<?= !empty($project['image']) ? ' data-preview="' . e(xuverse_asset($project['image'])) . '"' : '' ?>>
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
            <h2 id="home-writing-title"><?= e(xuverse_site_label('home_writing_title', 'Writing & Research')) ?></h2>
            <a class="xu-link" href="<?= e(xuverse_url('articles')) ?>"><?= e(xuverse_site_label('home_all_articles', 'All articles')) ?></a>
        </header>
        <ul class="rows">
            <?php foreach ($articles as $article): ?>
            <li>
                <a class="row row-writing" href="<?= e(xuverse_url('articles/' . $article['slug'])) ?>">
                    <span class="row-title"><?= e($article['title']) ?></span>
                    <span class="row-desc"><?= e($article['subtitle'] ?? '') ?></span>
                    <span class="row-meta"><?= e($article['category'] ?? $article['type'] ?? '') ?></span>
                    <span class="row-date"><?= e($article['date_display'] ?? '') ?></span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<?php if ($video): ?>
<section class="index-section" aria-labelledby="home-media-title">
    <div class="wrap">
        <header class="index-head">
            <h2 id="home-media-title"><?= e(xuverse_site_label('home_media_title', 'Featured Media')) ?></h2>
            <a class="xu-link" href="<?= e(xuverse_url('media')) ?>"><?= e(xuverse_site_label('home_explore_media', 'Explore media')) ?></a>
        </header>
        <div class="feature-media">
            <?php if (!empty($video['poster'])): ?>
            <a class="feature-poster" href="<?= e(xuverse_url('videos/' . $video['slug'])) ?>" aria-label="<?= e(xuverse_site_label('home_watch_video', 'Watch') . ' ' . $video['title']) ?>">
                <img src="<?= e(xuverse_asset($video['poster'])) ?>" <?= xuverse_image_attributes($video['poster']) ?> alt="" loading="lazy" decoding="async">
                <span class="play-mark" aria-hidden="true"></span>
            </a>
            <?php endif; ?>
            <div class="feature-copy">
                <h3><a href="<?= e(xuverse_url('videos/' . $video['slug'])) ?>"><?= e($video['title']) ?></a></h3>
                <?php if (!empty($video['summary'])): ?><p><?= e($video['summary']) ?></p><?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="index-section statement" aria-labelledby="home-about-title">
    <div class="wrap statement-grid">
        <h2 id="home-about-title"><?= e(xuverse_site_label('about_title', 'About')) ?></h2>
        <div>
            <p class="statement-text"><?= e($copy['about']) ?></p>
            <a class="xu-link" href="<?= e(xuverse_url('about')) ?>"><?= e($copy['hero_about_action']) ?></a>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
