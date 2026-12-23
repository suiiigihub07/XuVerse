<?php
require_once __DIR__ . '/includes/content.php';

$copy = xuverse_content('copy');
$site = xuverse_content('site');
$profile = xuverse_content('profile');
$skills = xuverse_content('skills');
$portrait = $site['portrait'];
$portraitSizes = '(max-width: 860px) 320px, (min-width: 1730px) 26vw, 420px';
$intro = $copy['about'];
$story = array_filter(array_map('trim', preg_split('/\n\s*\n/', $copy['about_story'] ?? '')));
$education = $profile['education'];
$leading = array_values(array_filter($profile['roles'], fn ($role) => ($role['category'] ?? '') === 'leadership'));

// Facts come straight from the résumé data so this page never drifts from it.
$facts = [
    'Studying' => $education['program'] . ', ' . $education['institution'] . '. ' . $education['start'] . ' to ' . $education['end'],
    'Based in' => $copy['location'],
];
if ($leading) {
    $facts['Roles'] = implode('; ', array_map(fn ($role) => $role['title'] . ', ' . $role['organisation'], $leading));
}
if (!empty($skills['Language'])) {
    $facts['Languages'] = implode(', ', $skills['Language']);
}

xuverse_public_start(xuverse_site_label('about_title', 'About'), $intro, 'about');
?>

<section class="personal-page" aria-labelledby="about-title">
    <div class="wrap about-grid">
        <div class="about-main">
            <h1 class="about-statement" id="about-title"><?= e($intro) ?></h1>
            <?php if ($story): ?>
            <div class="about-story">
                <?php foreach ($story as $paragraph): ?><p><?= e($paragraph) ?></p><?php endforeach; ?>
            </div>
            <?php endif; ?>
            <dl class="about-facts">
                <?php foreach ($facts as $label => $value): ?>
                <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
                <?php endforeach; ?>
            </dl>
            <div class="personal-actions">
                <a class="xu-primary" href="<?= e(xuverse_url('resume')) ?>"><?= e($site['about_resume_action']) ?></a>
                <a class="xu-link" href="<?= e(xuverse_url('contact')) ?>"><?= e(xuverse_site_label('about_connect_action', 'Write to me')) ?></a>
            </div>
        </div>
        <aside class="about-side">
            <figure class="personal-portrait">
                <div class="frame xu-image-reveal"><picture>
                    <?= xuverse_avif_source($portrait, $portraitSizes) ?>
                    <img src="<?= e(xuverse_asset($portrait)) ?>"
                        <?= xuverse_image_attributes($portrait) ?>
                        <?= xuverse_responsive_image_attributes($portrait, $portraitSizes) ?>
                        alt="<?= e($site['portrait_alt']) ?>" loading="eager" fetchpriority="high" decoding="async">
                </picture></div>
                <figcaption><?= e($copy['name']) ?>, <?= e($copy['location']) ?></figcaption>
            </figure>
        </aside>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
