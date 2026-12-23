<?php
require_once 'includes/content.php';

$copy = xuverse_content('copy');
$site = xuverse_content('site');
$projects = xuverse_published('projects');
// This site is one of the projects, and visitors are already looking at it, so it comes last.
usort($projects, fn ($a, $b) => ($a['slug'] === 'xuverse') <=> ($b['slug'] === 'xuverse'));
$articles = xuverse_published('articles');
usort($articles, fn ($a, $b) => ($b['slug'] === $site['featured_article']) <=> ($a['slug'] === $site['featured_article']));
$media = xuverse_published('media');

$links = xuverse_content('links');

/** One entry of the carousel. $focus is the part of the picture to keep when it is cropped to a card, in percent. */
$work = fn ($item, $image, $kind, $path, $focus = 50) => [
    'title' => $item['title'], 'image' => $image, 'kind' => $kind, 'url' => xuverse_url($path . '/' . $item['slug']), 'focus' => $focus,
];

$groups = ['projects' => [], 'photos' => [], 'film' => [], 'cards' => []];
foreach ($projects as $project) {
    if (!empty($project['image'])) $groups['projects'][] = $work($project, $project['image'], $project['status'] ?? '', 'projects', 58);
}
foreach ($media as $item) {
    if (($item['type'] ?? '') === 'video' && !empty($item['poster'])) $groups['film'][] = $work($item, $item['poster'], xuverse_site_label('home_video_label', 'Video'), 'videos');
    if (($item['type'] ?? '') === 'photograph' && !empty($item['image'])) $groups['photos'][] = $work($item, $item['image'], 'Photograph', 'photos', 22);
}
foreach (xuverse_published('published') as $post) {
    if (!empty($post['cards'][0])) $groups['cards'][] = $work($post, $post['cards'][0], 'Card news', 'photos', 0);
}

// The sharpest stills go first.
$sharpness = fn ($item) => (@getimagesize(__DIR__ . '/' . $item['image']) ?: [0])[0];
usort($groups['film'], fn ($a, $b) => $sharpness($b) <=> $sharpness($a));

// Take one from each group in turn, so neighbouring cards are different kinds of work.
$works = [];
for ($round = 0; $round < max(array_map('count', $groups)); $round++) {
    foreach ($groups as $group) {
        if (isset($group[$round])) $works[] = $group[$round];
    }
    if ($round === 0) $groups = array_reverse($groups);
}
$essays = array_map(fn ($article) => ['title' => $article['title'], 'url' => xuverse_url('articles/' . $article['slug'])], $articles);

$pages = ['projects' => 'Projects', 'articles' => 'Writing', 'media' => 'Media', 'about' => 'About', 'resume' => 'Résumé', 'contact' => 'Contact'];
$socials = ['github' => 'GitHub', 'linkedin' => 'LinkedIn', 'instagram' => 'Instagram', 'youtube' => 'YouTube'];

xuverse_public_start($site['home_title'], $copy['hero_intro']);
?>

<div class="stage" data-stage>
    <h1 class="visually-hidden"><?= e($copy['name']) ?>. <?= e($copy['hero_headline']) ?></h1>

    <a class="corner is-name" href="<?= e(xuverse_url('')) ?>"><?= e($copy['name']) ?></a>
    <a class="corner is-profile" href="<?= e(xuverse_url('about')) ?>" data-profile-open>Profile</a>
    <nav class="corner is-views" aria-label="Views"><a href="#featured" data-view="featured" aria-current="true">Featured</a> <span aria-hidden="true">/</span> <a href="#full" data-view="full">Full</a></nav>
    <a class="corner is-contact" href="<?= e(xuverse_url('contact')) ?>">Contact</a>

    <section id="featured" class="view-featured" aria-label="Featured work">
        <canvas class="stage-canvas" aria-hidden="true" hidden></canvas>
        <ul class="works">
            <?php foreach ($works as $i => $item): ?>
            <li>
                <a class="work" href="<?= e($item['url']) ?>" data-work data-focus="<?= (int)$item['focus'] ?>"<?= $item['focus'] === 58 ? ' data-from-left' : '' ?>>
                    <img class="focus-<?= (int)$item['focus'] ?>" src="<?= e(xuverse_asset($item['image'])) ?>" <?= xuverse_image_attributes($item['image']) ?> <?= xuverse_responsive_image_attributes($item['image'], '(max-width: 760px) 92vw, 1200px') ?> alt="" <?= $i < 3 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
                    <span class="work-title"><?= e($item['title']) ?></span>
                    <span class="work-kind"><?= e($item['kind']) ?></span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section id="full" class="view-full" aria-label="Everything, by name">
        <ul>
            <?php foreach (array_merge($works, $essays) as $item): ?>
            <li><a href="<?= e($item['url']) ?>"><?= e($item['title']) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </section>

    <dialog class="profile" data-profile aria-label="Profile">
        <form method="dialog"><button class="corner is-profile">Close</button></form>
        <div class="profile-body">
            <p class="profile-text"><?= e($copy['hero_headline']) ?> <?= e($copy['about']) ?></p>
            <?php if (!empty($copy['current_focus'])): ?><p class="profile-now"><?= e($copy['current_focus']) ?></p><?php endif; ?>
            <ul class="profile-links">
                <?php foreach ($pages as $path => $label): ?><li><a href="<?= e(xuverse_url($path)) ?>"><?= e($label) ?></a></li><?php endforeach; ?>
            </ul>
            <ul class="profile-links is-quiet">
                <?php foreach ($socials as $key => $label): if (empty($links[$key])) continue; ?><li><a href="<?= e($links[$key]) ?>"><?= e($label) ?></a></li><?php endforeach; ?>
                <?php if (!empty($links['email'])): ?><li><a href="<?= e($links['email']) ?>">Email</a></li><?php endif; ?>
            </ul>
        </div>
    </dialog>
</div>

<?php include 'includes/footer.php'; ?>
