<?php
require_once __DIR__ . '/includes/content.php';

$legacyId = (int)($_GET['id'] ?? 0);
$mediaAliases = [
    7 => 'videos/global-college-2026',
    8 => 'videos/promotional-competition',
    9 => 'videos/daam-introduction',
    10 => 'media#anchor-eco-delta',
];
if (isset($mediaAliases[$legacyId])) {
    header('Location: ' . xuverse_url($mediaAliases[$legacyId]), true, 301);
    exit;
}

$project = xuverse_find_public('projects', $_GET['slug'] ?? '', $legacyId);
if (!$project) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$path = 'projects/' . $project['slug'];
if (empty($_GET['slug'])) {
    header('Location: ' . xuverse_url($path), true, 301);
    exit;
}

$image = $project['image'] ?? '';
$hasFacts = !empty($project['role']) || !empty($project['technology']) || !empty($project['status']);
// The next project in the list, wrapping round, so a reader never hits a dead end.
$allProjects = xuverse_published('projects');
$position = (int)array_search($project['slug'], array_column($allProjects, 'slug'), true);
$nextProject = count($allProjects) > 1 ? $allProjects[($position + 1) % count($allProjects)] : null;
xuverse_public_start($project['title'], $project['summary'], $path);
?>
<div class="xw-shell xu-tone-dark">
<article class="xw-page xw-container xw-project-page">
    <header class="xw-reading-head reveal">
        <h1><?= e($project['title']) ?></h1>
        <p class="xw-reading-lead"><?= e($project['summary']) ?></p>
    </header>

    <?php if ($image): ?>
    <figure class="xw-project-evidence reveal">
        <div class="project-hero">
            <img src="<?= e(xuverse_asset($image)) ?>" <?= xuverse_image_attributes($image) ?> <?= xuverse_responsive_image_attributes($image, '(max-width: 1376px) 92vw, (min-width: 1730px) 74vw, 1280px') ?> alt="<?= e($project['image_alt'] ?? '') ?>" fetchpriority="high" decoding="async">
        </div>
        <?php if (!empty($project['image_caption'])): ?>
        <figcaption><?= e($project['image_caption']) ?></figcaption>
        <?php endif; ?>
    </figure>
    <?php endif; ?>

    <div class="xw-project-main<?= $hasFacts ? ' xw-project-with-facts' : '' ?> reveal">
        <div class="xw-project-story">
            <section>
                <h2><?= e(xuverse_site_label('project_overview_heading', 'Overview')) ?></h2>
                <?php foreach (preg_split('/\R\s*\R/', trim($project['description'])) as $paragraph): ?><p><?= e($paragraph) ?></p><?php endforeach; ?>
            </section>
            <section>
                <h2><?= e(xuverse_site_label('project_learning_heading', 'What I learned')) ?></h2>
                <p><?= e($project['learning']) ?></p>
            </section>
        </div>

        <?php if ($hasFacts): ?>
        <dl class="xw-project-facts">
            <?php if (!empty($project['status']) && !str_starts_with(($project['role'] ?? '') . ':', $project['status'] . ':')): ?>
            <div><dt>Type</dt><dd><?= e($project['status']) ?></dd></div>
            <?php endif; ?>
            <?php if (!empty($project['role'])): ?>
            <div><dt><?= e(xuverse_site_label('project_role_label', 'Role')) ?></dt><dd><?= e($project['role']) ?></dd></div>
            <?php endif; ?>
            <?php if (!empty($project['technology'])): ?>
            <div><dt><?= e(xuverse_site_label('project_technology_label', 'Technology')) ?></dt><dd><?= e(implode(', ', $project['technology'])) ?></dd></div>
            <?php endif; ?>
        </dl>
        <?php endif; ?>
    </div>

    <?php if (!empty($project['repository']) || !empty($project['live'])): ?>
    <footer class="xw-project-footer reveal">
        <div class="xw-project-actions">
            <?php foreach (['repository' => xuverse_site_label('project_repository_action', 'GitHub'), 'live' => xuverse_site_label('project_live_action', 'Live site')] as $key => $label): ?>
            <?php if (!empty($project[$key])): ?>
            <a class="xw-control" href="<?= e($project[$key]) ?>" rel="noopener noreferrer"><?= e($label) ?></a>
            <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </footer>
    <?php endif; ?>

    <?php if ($nextProject): ?>
    <nav class="next-item" aria-label="Next project">
        <a data-morph href="<?= e(xuverse_url('projects/' . $nextProject['slug'])) ?>">
            <span class="next-copy">
                <span class="next-label">Next project</span>
                <span class="next-title"><?= e($nextProject['title']) ?></span>
            </span>
            <?php if (!empty($nextProject['image'])): ?>
            <span class="next-image frame"><img src="<?= e(xuverse_asset($nextProject['image'])) ?>" <?= xuverse_image_attributes($nextProject['image']) ?> <?= xuverse_responsive_image_attributes($nextProject['image'], '(max-width: 600px) 120px, 300px') ?> alt="" loading="lazy" decoding="async"></span>
            <?php endif; ?>
        </a>
    </nav>
    <?php endif; ?>
</article>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
