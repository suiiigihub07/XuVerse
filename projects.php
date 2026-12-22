<?php
require_once __DIR__ . '/includes/content.php';

$copy = xuverse_content('copy');
$site = xuverse_content('site');
$projects = xuverse_published('projects');
$featuredSlug = $site['featured_project'] ?? '';
usort($projects, static fn($a, $b) => ($b['slug'] === $featuredSlug) <=> ($a['slug'] === $featuredSlug));
xuverse_public_start($site['projects_page_heading'], $copy['projects_intro'], 'projects');
?>
<section class="page">
    <div class="wrap">
        <header class="page-head">
            <h1><?= e($site['projects_page_heading']) ?></h1>
            <p><?= e($copy['projects_intro']) ?></p>
        </header>
        <?php if (count($projects) > 6): // A short list is quicker to read than to search. ?>
        <div class="collection-tools" data-collection-tools hidden>
            <div class="search">
                <label for="content-search"><?= e(xuverse_site_label('work_search_projects', 'Search projects')) ?></label>
                <div class="search-fields">
                    <input type="search" id="content-search" aria-controls="content-results">
                    <button type="button" class="xw-control" data-clear-search><?= e(xuverse_site_label('work_search_clear', 'Clear')) ?></button>
                </div>
            </div>
            <p class="collection-count" role="status" aria-live="polite"></p>
        </div>
        <p class="collection-empty" data-collection-empty hidden><?= e(xuverse_site_label('work_search_empty', 'No matches. Try another word.')) ?></p>
        <?php endif; ?>
        <div class="case-list" id="content-results" data-collection>
            <?php foreach ($projects as $index => $item):
                $image = $item['image'] ?? '';
                $category = ($item['category'] ?? '') ?: ($item['status'] ?? '');
                $summary = $item['summary'];
                $searchTerms = array_merge([$category, $item['status'] ?? '', $item['summary']], $item['technology'] ?? []);
            ?>
            <article class="case" data-search="<?= e(implode(' ', $searchTerms)) ?>">
                <div class="case-link" data-morph>
                    <?php if ($image): ?>
                    <figure class="case-image frame xu-image-reveal">
                        <img src="<?= e(xuverse_asset($image)) ?>" <?= xuverse_image_attributes($image) ?> <?= xuverse_responsive_image_attributes($image, '(max-width: 760px) 90vw, 46vw') ?> alt="<?= e($item['image_alt'] ?? '') ?>" <?= $index === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
                    </figure>
                    <?php endif; ?>
                    <div class="case-copy">
                        <h2><a href="<?= e(xuverse_url('projects/' . $item['slug'])) ?>"><?= e($item['title']) ?></a></h2>
                        <p class="case-summary"><?= e($summary) ?></p>
                        <dl class="case-facts">
                            <?php if ($category !== ''): ?><div><dt>Type</dt><dd><?= e($category) ?></dd></div><?php endif; ?>
                            <?php if (!empty($item['technology'])): ?><div><dt>Built with</dt><dd><?= e(implode(', ', $item['technology'])) ?></dd></div><?php endif; ?>
                        </dl>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
