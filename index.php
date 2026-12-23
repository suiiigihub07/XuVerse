<?php
require_once 'includes/content.php';

$copy = xuverse_content('copy');
$site = xuverse_content('site');
$projects = xuverse_published('projects');
usort($projects, fn ($a, $b) => ($b['slug'] === $site['featured_project']) <=> ($a['slug'] === $site['featured_project']));
$articles = xuverse_published('articles');
usort($articles, fn ($a, $b) => ($b['slug'] === $site['featured_article']) <=> ($a['slug'] === $site['featured_article']));
$media = xuverse_published('media');
$busanNow = new DateTimeImmutable('now', new DateTimeZone('Asia/Seoul'));

// The opening picture is Suraj's own photograph; the profile portrait stands in if none is published.
$photographs = array_values(array_filter($media, fn ($item) => ($item['type'] ?? '') === 'photograph' && !empty($item['image'])));
$heroImage = $photographs[0]['image'] ?? $site['portrait'];
$heroAlt = $photographs ? ($photographs[0]['alt'] ?? '') : $site['portrait_alt'];
$heroSizes = '(max-width: 760px) 100vw, 50vw';

// One reel for everything made: software, then film, then published card sets.
$frames = [];
foreach ($projects as $project) {
    if (empty($project['image'])) continue;
    $frames[] = ['title' => $project['title'], 'note' => ($project['home_summary'] ?? '') ?: $project['summary'], 'kind' => $project['status'] ?? '',
        'image' => $project['image'], 'url' => 'projects/' . $project['slug'], 'group' => 'project', 'size' => 'is-large'];
}
foreach ($media as $item) {
    if (($item['type'] ?? '') !== 'video' || empty($item['poster'])) continue;
    $frames[] = ['title' => $item['title'], 'note' => $item['summary'] ?? '', 'kind' => xuverse_site_label('home_video_label', 'Video'),
        'image' => $item['poster'], 'url' => 'videos/' . $item['slug'], 'group' => 'film', 'size' => 'is-small'];
}
foreach (xuverse_published('published') as $post) {
    if (empty($post['cards'][0])) continue;
    $frames[] = ['title' => $post['title'], 'note' => $post['summary'] ?? '', 'kind' => 'Card news',
        'image' => $post['cards'][0], 'url' => 'photos/' . $post['slug'], 'group' => 'film', 'size' => 'is-large'];
}

/** The first real paragraph of an essay, cut at a whole word. */
$opening = function ($article) {
    foreach (preg_split('/\R{2,}/', xuverse_body($article)) as $paragraph) {
        if (strlen($paragraph) > 140 && !preg_match('/^\s*[#*|>!-]/', $paragraph)) return xuverse_excerpt($paragraph, 330);
    }
    return $article['summary'] ?? '';
};

/** Wraps each word so it can light up on scroll; the three ways of working link to their part of the page. */
$statement = function ($text) {
    $links = ['in code' => '#work', 'through a camera' => '#film', 'in writing' => '#writing'];
    $html = '';
    foreach (preg_split('/(' . implode('|', array_map('preg_quote', array_keys($links))) . ')/', $text, -1, PREG_SPLIT_DELIM_CAPTURE) as $part) {
        $words = preg_replace('/\S+/u', '<span class="lit">$0</span>', e($part));
        $html .= isset($links[$part]) ? '<a href="' . $links[$part] . '">' . $words . '</a>' : $words;
    }
    return $html;
};

xuverse_public_start($site['home_title'], $copy['hero_intro']);
?>

<section class="hero" data-lamp aria-labelledby="home-title">
    <figure class="hero-portrait">
        <img class="hero-print" src="<?= e(xuverse_asset($heroImage)) ?>" <?= xuverse_image_attributes($heroImage) ?> <?= xuverse_responsive_image_attributes($heroImage, $heroSizes) ?> alt="<?= e($heroAlt) ?>" fetchpriority="high" decoding="async">
        <img class="hero-true" src="<?= e(xuverse_asset($heroImage)) ?>" <?= xuverse_image_attributes($heroImage) ?> <?= xuverse_responsive_image_attributes($heroImage, $heroSizes) ?> alt="" decoding="async">
    </figure>
    <div class="wrap">
        <p class="hero-meta">
            <span><?= e($site['headline']) ?></span>
            <span class="clock"><?= e(explode(',', $copy['location'])[0]) ?> <time data-clock datetime="<?= e($busanNow->format(DATE_ATOM)) ?>"><?= e($busanNow->format('H:i')) ?></time> KST</span>
        </p>
        <div class="hero-copy">
            <p class="hero-line"><?= e($copy['hero_headline']) ?></p>
            <div class="hero-actions">
                <a class="xu-primary" href="#work"><?= e($copy['hero_work_action']) ?></a>
                <a class="xu-link" href="<?= e(xuverse_url('about')) ?>"><?= e($copy['hero_about_action']) ?></a>
            </div>
        </div>
        <h1 id="home-title" class="hero-name"><?php foreach (preg_split('/\s+/', trim($copy['name'])) as $i => $word): ?><?= $i ? ' ' : '' ?><span class="w"><span><?= e($word) ?></span></span><?php endforeach; ?></h1>
    </div>
</section>

<section class="manifesto" aria-labelledby="home-about-title">
    <div class="wrap">
        <h2 id="home-about-title" class="visually-hidden"><?= e(xuverse_site_label('about_title', 'About')) ?></h2>
        <p class="manifesto-text" data-light><?= $statement($copy['about']) ?></p>
        <?php if (!empty($copy['current_focus'])): ?>
        <p class="manifesto-now"><strong><?= e(xuverse_site_label('about_focus_title', 'Right now')) ?></strong> <?= e($copy['current_focus']) ?></p>
        <?php endif; ?>
    </div>
</section>

<?php if ($frames): ?>
<section id="work" class="reel" data-reel aria-labelledby="work-title">
    <div class="reel-pin">
        <header class="wrap reel-head">
            <h2 id="work-title"><?= e($site['featured_heading']) ?>, <?= e(mb_strtolower(xuverse_site_label('home_media_title', 'Photo & film'))) ?></h2>
            <p><a class="xu-link" href="<?= e(xuverse_url('projects')) ?>"><?= e(xuverse_site_label('home_all_projects', 'All projects')) ?></a> <a class="xu-link" href="<?= e(xuverse_url('media')) ?>"><?= e(xuverse_site_label('home_explore_media', 'All media')) ?></a></p>
        </header>
        <div class="reel-window" data-reel-window>
            <ul class="reel-track">
                <?php $seenFilm = false; foreach ($frames as $i => $frame): ?>
                <li class="reel-frame <?= e($frame['size']) ?>"<?php if ($frame['group'] === 'film' && !$seenFilm): $seenFilm = true; ?> id="film"<?php endif; ?>>
                    <a href="<?= e(xuverse_url($frame['url'])) ?>" data-morph>
                        <span class="reel-picture frame"><img src="<?= e(xuverse_asset($frame['image'])) ?>" <?= xuverse_image_attributes($frame['image']) ?> <?= xuverse_responsive_image_attributes($frame['image'], $frame['size'] === 'is-small' ? '(max-width: 760px) 78vw, 46vw' : '(max-width: 760px) 78vw, 56vw') ?> alt="" loading="lazy" decoding="async"></span>
                        <span class="reel-caption"><span class="reel-number" aria-hidden="true"><?= $i + 1 ?></span><span class="reel-title"><?= e($frame['title']) ?></span><span class="reel-note"><?= e($frame['note']) ?></span><span class="reel-kind"><?= e($frame['kind']) ?></span></span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="reel-progress" aria-hidden="true"></div>
    </div>
</section>
<?php endif; ?>

<?php if ($articles): ?>
<section id="writing" class="essays" aria-labelledby="home-writing-title">
    <div class="wrap">
        <header class="essays-head">
            <h2 id="home-writing-title"><?= e(xuverse_site_label('home_writing_title', 'Writing')) ?></h2>
            <a class="xu-link" href="<?= e(xuverse_url('articles')) ?>"><?= e(xuverse_site_label('home_all_articles', 'All writing')) ?></a>
        </header>
        <ul class="essays-list" data-essays>
            <?php foreach ($articles as $i => $article): ?>
            <li<?= $i === 0 ? ' class="is-open"' : '' ?>>
                <a href="<?= e(xuverse_url('articles/' . $article['slug'])) ?>">
                    <span class="essay-title"><?= e($article['title']) ?></span>
                    <span class="essay-meta"><?= e($article['category'] ?? $article['type'] ?? '') ?><?php if (!empty($article['reading_time_minutes'])): ?>, <?= e($article['reading_time_minutes'] . ' min') ?><?php endif; ?></span>
                </a>
                <p class="essay-opening"><?= e($opening($article)) ?></p>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
