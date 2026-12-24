<?php

(static function ($admin) {
    // Public pages use one design-system stylesheet; the admin keeps its own stack.
    $styles = $admin ? ['media-gallery.css', 'rounded.css', 'refinements.css'] : ['site.css'];
    $scripts = $admin ? [] : ['media-gallery.js', 'site.js'];
    if (!$admin && basename($_SERVER['SCRIPT_NAME'] ?? '') === 'index.php') {
        $styles[] = 'home.css';
        $scripts[] = 'home.js';
    }
    $assetUrl = static function ($path) {
        $separator = defined('XUVERSE_RELEASE_ID') && XUVERSE_RELEASE_ID ? '&' : '?';
        return xuverse_url($path) . $separator . 'v=' . substr(hash_file('sha256', dirname(__DIR__) . '/' . $path), 0, 12);
    };
    foreach ($styles as $stylesheet) {
        echo '<link rel="stylesheet" href="' . e($assetUrl('assets/css/' . $stylesheet)) . '">' . "\n";
    }
    foreach ($scripts as $script) {
        echo '<script src="' . e($assetUrl('assets/js/' . $script)) . '" defer></script>' . "\n";
    }
})($isAdminPage ?? false);
