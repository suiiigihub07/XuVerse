<?php
require_once __DIR__ . '/content.php';

$footerCopy = xuverse_content('copy');
$footerLinks = xuverse_content('links');
$isContactPage = basename($_SERVER['SCRIPT_NAME'] ?? '') === 'contact.php';
$footerSocials = [
    'github' => 'GitHub',
    'linkedin' => 'LinkedIn',
    'instagram' => 'Instagram',
    'youtube' => 'YouTube',
    'tiktok' => 'TikTok',
    'facebook' => 'Facebook',
];
?>

</main>
</div>

<?php if (!empty($isAdminPage)): ?>
<footer class="site-footer">
    <div class="container footer-core"><p class="footer-copy">&copy; <?= gmdate('Y') ?> <?= e(xuverse_content('site')['site_title']) ?></p></div>
</footer>
<?php else: ?>
<?php $footerNow = new DateTimeImmutable('now', new DateTimeZone('Asia/Seoul')); ?>
<footer class="site-footer<?= $isContactPage ? ' footer-compact' : '' ?>">
    <div class="wrap">
        <?php if (!$isContactPage): ?>
        <div class="footer-top">
            <h2 class="footer-title"><a href="<?= e(xuverse_url('contact')) ?>"><?= e($footerCopy['contact_heading']) ?></a></h2>
            <?php if (!empty($footerLinks['email'])): ?>
            <div class="footer-mail-row">
                <a class="footer-mail" href="<?= e($footerLinks['email']) ?>"><?= e(substr($footerLinks['email'], 7)) ?></a>
                <button type="button" class="footer-copy" data-copy-email="<?= e(substr($footerLinks['email'], 7)) ?>" hidden><?= e(xuverse_site_label('contact_copy_email', 'Copy address')) ?></button>
            </div>
            <p class="mail-status" role="status"></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <div class="footer-base">
            <p>&copy; <?= gmdate('Y') ?> <?= e($footerCopy['name']) ?></p>
            <nav class="footer-socials" aria-label="Social links">
                <?php foreach ($footerSocials as $key => $label): ?>
                    <?php if (!empty($footerLinks[$key])): ?>
                    <a href="<?= e($footerLinks[$key]) ?>"><?= e($label) ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
            <p class="clock">Busan <time data-clock datetime="<?= e($footerNow->format(DATE_ATOM)) ?>"><?= e($footerNow->format('H:i')) ?></time> KST</p>
        </div>
    </div>
</footer>
<?php endif; ?>

</body>
</html>
