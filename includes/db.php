<?php

require_once __DIR__ . '/functions.php';

if (xuverse_is_production() && session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.cookie_secure', '1');
}

// These pages take everything they show from content/, so visitors never wait on
// MySQL. Any script not listed here, including all of admin/, requires it.
// The admin/ test ignores case because Windows serves /ADMIN/ from the same folder.
function xuverse_database_optional()
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    return stripos($script, '/admin/') === false && in_array(basename($script), [
        'index.php', 'about.php', 'projects.php', 'project.php', 'articles.php', 'article.php',
        'media.php', 'gallery.php', 'photo.php', 'video.php', 'published.php',
        'resume.php', 'resume-download.php', 'contact.php', '404.php'
    ], true);
}

function xuverse_database_connect($timeout = null)
{
    $production = xuverse_is_production();
    $dbHost = xuverse_config('DB_HOST', 'localhost');
    $dbUser = xuverse_config('DB_USER', $production ? null : 'root');
    $dbPassword = xuverse_config('DB_PASSWORD', $production ? null : '');
    $dbName = xuverse_config('DB_NAME', $production ? null : 'xuverse');
    if ($production && (!$dbUser || !$dbName || $dbPassword === null || $dbPassword === '')) {
        throw new RuntimeException('Production database configuration is incomplete.');
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $connection = mysqli_init();
    if ($timeout !== null) {
        $connection->options(MYSQLI_OPT_CONNECT_TIMEOUT, $timeout);
        $connection->options(MYSQLI_OPT_READ_TIMEOUT, $timeout);
    }
    $connection->real_connect($dbHost, $dbUser, $dbPassword, $dbName);
    $connection->set_charset('utf8mb4');
    return $connection;
}

if (xuverse_database_optional()) {
    $conn = null;
    return;
}

try {
    $conn = xuverse_database_connect();
} catch (Throwable $error) {
    // Do not log connection arguments, SQL data or credentials.
    error_log('XuVerse database unavailable (' . get_class($error) . ').');
    http_response_code(503);
    exit('XuVerse is temporarily unavailable. Please try again shortly.');
}

// Revalidate privileges on each protected request, including an existing session.
if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['user_id'])) {
    $authorization = $conn->prepare('SELECT role FROM users WHERE id=?');
    $authorization->bind_param('i', $_SESSION['user_id']);
    $authorization->execute();
    $role = $authorization->get_result()->fetch_assoc()['role'] ?? '';
    if ($role !== 'admin') {
        $_SESSION = [];
        http_response_code(403);
        exit('Administrator access is required.');
    }
}

if (
    session_status() === PHP_SESSION_ACTIVE
    && !empty($_SESSION['user_id'])
    && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
    && !xuverse_verify_csrf()
) {
    http_response_code(403);
    exit('Your session could not be verified. Refresh the page and try again.');
}

// Public editorial records have one source; legacy rows stay private and untouched.
$script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
if (preg_match('#/admin/(articles|projects|media|experience|education|skills|highlights)/#', $script)
    || preg_match('#/admin/settings/(index|edit|create|delete)\.php$#', $script)) {
    if (!empty($_SESSION['user_id'])) {
        require_once __DIR__ . '/content.php';
        $pageTitle = 'Versioned public content | XuVerse';
        $robots = xuverse_noindex();
        header('Cache-Control: no-store');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') { http_response_code(405); }
        include __DIR__ . '/header.php';
        include __DIR__ . '/navbar.php';
        preg_match('#/admin/([a-z]+)/#', $script, $area);
        $section = ['articles'=>'articles','projects'=>'projects','media'=>'media','experience'=>'profile','education'=>'profile','skills'=>'profile','highlights'=>'published','settings'=>'site'][$area[1] ?? ''] ?? 'site';
        echo '<section class="section container"><h1>Public content is versioned</h1><p>Historical database records remain private. The Website content editor now manages the text, images and records visitors see.</p><p><a class="btn" href="' . e(xuverse_url('admin/website/index.php') . '?collection=' . $section) . '">Open Website content editor</a></p><p><a href="' . e(xuverse_url('admin/dashboard.php')) . '">Back to dashboard</a></p></section>';
        include __DIR__ . '/footer.php';
        exit;
    }
}
