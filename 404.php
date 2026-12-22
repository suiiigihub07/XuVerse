<?php
require_once 'includes/content.php';

http_response_code(404);
xuverse_public_start('Page not found', 'This page could not be found.', null);
?>

<section class="xu-container xu-error reveal" aria-labelledby="error-title">
    <p class="xu-kicker">404</p>
    <h1 id="error-title">Page not found.</h1>
    <p>This address doesn’t lead to a page.</p>
    <?php $nav = xuverse_content('site'); ?>
    <nav class="xu-error-links" aria-label="Suggested pages">
        <a class="xu-link" href="<?= e(xuverse_url()) ?>">Back to home</a>
        <?php foreach (['projects', 'articles', 'media', 'contact'] as $key): ?>
        <a class="xu-link" href="<?= e(xuverse_url($key)) ?>"><?= e($nav['nav_' . $key]) ?></a>
        <?php endforeach; ?>
    </nav>
</section>

<?php include 'includes/footer.php'; ?>
