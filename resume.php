<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/resume-data.php';

$resume = xuverse_resume_data($conn);
$settings = $resume['settings'];
$pageTitle = 'Résumé | ' . $resume['name'];
$pageDescription = xuverse_excerpt($resume['summary'], 155);
$canonicalUrl = xuverse_base_url() . '/resume';

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<section class="personal-cv xu-tone-dark" aria-labelledby="cv-name">
    <div class="container personal-cv-container">
        <header class="personal-cv-header reveal">
            <div>
                <p class="personal-cv-label"><?= e(xuverse_site_label('resume_label', 'Résumé')) ?></p>
                <h1 id="cv-name"><?= e($resume['name']) ?></h1>
                <p class="personal-cv-headline"><?= e($resume['headline']) ?></p>
                <p class="personal-cv-summary"><?= e($resume['summary']) ?></p>
                <ul class="personal-cv-links">
                    <li><?= e($resume['location']) ?></li>
                    <?php if ($resume['email'] !== ''): ?>
                    <li><a href="mailto:<?= e($resume['email']) ?>"><?= e($resume['email']) ?></a></li>
                    <?php endif; ?>
                    <?php foreach (['github_url' => 'GitHub', 'linkedin_url' => 'LinkedIn'] as $key => $label): ?>
                        <?php if (!empty($settings[$key])): ?>
                        <li><a href="<?= e($settings[$key]) ?>" target="_blank" rel="noopener noreferrer"><?= e($label) ?></a></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="personal-cv-controls">
                <a class="personal-cv-download" href="<?= e(xuverse_url('resume/download')) ?>" download><?= e(xuverse_site_label('resume_pdf_action', 'Download PDF')) ?></a>
                <button type="button" class="personal-cv-print" data-print-resume><?= e(xuverse_site_label('resume_print_action', 'Print')) ?></button>
            </div>
        </header>

        <div class="personal-cv-layout">
            <section class="personal-cv-section reveal" aria-labelledby="cv-education">
                <h2 id="cv-education"><?= e(xuverse_site_label('resume_education', 'Education')) ?></h2>
                <div>
                    <?php foreach ($resume['education'] as $entry): ?>
                    <article class="personal-cv-entry">
                        <div class="personal-cv-entry-title">
                            <h3><?= e($entry['institution']) ?></h3>
                            <p class="personal-cv-date"><?= e($entry['start_year']) ?> – <?= e($entry['end_year'] ?: 'Present') ?></p>
                        </div>
                        <p><?= e($entry['degree']) ?></p>
                        <p class="personal-cv-detail"><?= e(implode(', ', array_filter([$entry['location'], $entry['semester']]))) ?></p>
                    </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <?php if ($resume['projects']): ?>
            <section class="personal-cv-section reveal" aria-labelledby="cv-projects">
                <h2 id="cv-projects"><?= e(xuverse_content('site')['projects_page_heading']) ?></h2>
                <div>
                    <?php foreach ($resume['projects'] as $project): ?>
                    <article class="personal-cv-entry">
                        <div class="personal-cv-entry-title">
                            <h3><a href="<?= e($project['url']) ?>"><?= e($project['title']) ?></a></h3>
                            <p class="personal-cv-date"><?= e($project['status']) ?></p>
                        </div>
                        <p><?= e($project['summary']) ?></p>
                        <p class="personal-cv-detail"><?= e(implode(', ', $project['technology'])) ?></p>
                    </article>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <?php foreach ($resume['role_groups'] as $key => $group): ?>
                <?php if (!$group['entries']) continue; ?>
                <section class="personal-cv-section reveal" aria-labelledby="cv-<?= e($key) ?>">
                    <h2 id="cv-<?= e($key) ?>"><?= e($group['label']) ?></h2>
                    <div>
                    <?php foreach ($group['entries'] as $role): ?>
                        <article class="personal-cv-entry">
                            <div class="personal-cv-entry-title">
                                <h3><?= e($role['job_title']) ?></h3>
                                <p class="personal-cv-date"><?= e($role['dates']) ?></p>
                            </div>
                            <p class="personal-cv-detail"><?= e($role['company_name']) ?></p>
                            <?php if ($role['description'] !== ''): ?>
                            <p><?= e($role['description']) ?></p>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>

            <section class="personal-cv-section reveal" aria-labelledby="cv-areas">
                <h2 id="cv-areas"><?= e(xuverse_site_label('resume_skills', 'Skills & Areas')) ?></h2>
                <div class="personal-cv-skills">
                    <?php foreach ($resume['areas'] as $area): ?>
                    <div class="personal-cv-entry">
                        <h3><?= e($area['title']) ?></h3>
                        <p class="personal-cv-detail"><?= e(implode(', ', $area['items'])) ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="personal-cv-section reveal" aria-labelledby="cv-tools">
                <h2 id="cv-tools"><?= e(xuverse_site_label('resume_tools', 'Tools')) ?></h2>
                <p class="personal-cv-detail"><?= e(implode(', ', $resume['tools'])) ?></p>
            </section>

            <?php if ($resume['languages']): ?>
            <section class="personal-cv-section reveal" aria-labelledby="cv-languages">
                <h2 id="cv-languages"><?= e(xuverse_site_label('resume_languages', 'Languages')) ?></h2>
                <p class="personal-cv-detail"><?= e(implode(', ', $resume['languages'])) ?></p>
            </section>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
