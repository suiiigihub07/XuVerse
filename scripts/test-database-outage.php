<?php
// Serve the site with MySQL refused, then with MySQL hanging. Public pages must
// still render; pages that need the database must fail closed with a 503.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../includes/content.php';

function check($condition, $name) {
    if (!$condition) { throw new RuntimeException('FAIL: ' . $name); }
    echo 'PASS: ' . $name . PHP_EOL;
}

function free_port() {
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int)substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    return $port;
}

function fetch($url, $cookie = '', $method = 'GET') {
    $started = microtime(true);
    $context = stream_context_create(['http' => ['method' => $method, 'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 15,
        'header' => $cookie === '' ? '' : 'Cookie: ' . $cookie]]);
    $body = @file_get_contents($url, false, $context);
    $status = preg_match('#^HTTP/\S+ (\d{3})#', $http_response_header[0] ?? '', $match) ? (int)$match[1] : 0;
    return ['status' => $status, 'body' => (string)$body, 'seconds' => microtime(true) - $started];
}

// A public page is only complete once its footer has rendered.
function is_complete($response, $status = 200) {
    return $response['status'] === $status && str_contains($response['body'], '<main id="main-content"')
        && str_contains($response['body'], '</html>');
}

$root = dirname(__DIR__);
$sessions = sys_get_temp_dir() . '/xuverse-outage-' . bin2hex(random_bytes(6));
mkdir($sessions, 0700);
file_put_contents($sessions . '/sess_outageadmin', 'user_id|i:1;name|s:12:"Outage Admin";role|s:5:"admin";csrf_token|s:5:"token";');
$cookie = 'PHPSESSID=outageadmin';

$pages = ['index.php', 'about.php', 'projects.php', 'articles.php', 'media.php', 'contact.php', 'resume.php'];
foreach (['articles' => 'article.php', 'projects' => 'project.php', 'published' => 'photo.php'] as $collection => $script) {
    $entry = xuverse_published($collection)[0] ?? null;
    if ($entry) { $pages[] = $script . '?slug=' . $entry['slug']; }
}
foreach (xuverse_published('media') as $item) {
    $page = $item['type'] === 'video' ? 'video.php' : 'photo.php';
    $pages[$item['type']] = $page . '?slug=' . $item['slug'];
}

// Windows serves /ADMIN/ from admin/, so the spelling of the address must not matter.
foreach (['/admin/website/index.php', '/ADMIN/website/index.php', '/xuverse/Admin/projects/index.php'] as $script) {
    $code = '$_SERVER["SCRIPT_NAME"] = ' . var_export($script, true) . '; require ' . var_export($root . '/includes/db.php', true) . '; echo "NOT BLOCKED";';
    $output = shell_exec('XUVERSE_DB_HOST=127.0.0.1 ' . escapeshellarg(PHP_BINARY) . ' -d mysqli.default_port=' . free_port() . ' -r ' . escapeshellarg($code) . ' 2>/dev/null');
    check(str_contains((string)$output, 'temporarily unavailable'), "Database required for $script");
}

$server = null;
$hanging = null;
try {
    foreach (['refused', 'hanging'] as $outage) {
        $databasePort = free_port();
        // Accepts connections in its backlog but never sends the MySQL greeting.
        if ($outage === 'hanging') { $hanging = stream_socket_server('tcp://127.0.0.1:' . $databasePort); }
        $port = free_port();
        $server = proc_open([PHP_BINARY, '-d', 'mysqli.default_port=' . $databasePort, '-d', 'session.save_path=' . $sessions,
            '-d', 'session.name=PHPSESSID', '-S', '127.0.0.1:' . $port, '-t', $root],
            [['file', '/dev/null', 'r'], ['file', $sessions . '/server.log', 'a'], ['file', $sessions . '/server.log', 'a']], $pipes, $root,
            ['XUVERSE_CONFIG_FILE' => $sessions . '/none.php', 'XUVERSE_PRODUCTION' => '0', 'XUVERSE_DB_HOST' => '127.0.0.1',
                'XUVERSE_DB_USER' => 'nobody', 'XUVERSE_DB_PASSWORD' => 'nobody', 'XUVERSE_DB_NAME' => 'nothing'] + getenv());
        for ($i = 0; $i < 50 && !($probe = @fsockopen('127.0.0.1', $port)); $i++) { usleep(100000); }
        if (!$probe) { throw new RuntimeException('The PHP test server did not start.'); }
        fclose($probe);
        $base = 'http://127.0.0.1:' . $port . '/';

        foreach ($pages as $page) {
            $response = fetch($base . $page);
            check(is_complete($response) && $response['seconds'] < 2, "MySQL $outage: visitor sees $page");
        }
        check(is_complete(fetch($base . '404.php'), 404), "MySQL $outage: missing page still answers 404");
        if (is_file($root . '/vendor/autoload.php')) {
            $response = fetch($base . 'resume-download.php');
            check($response['status'] === 200 && str_starts_with($response['body'], '%PDF'), "MySQL $outage: résumé PDF downloads");
        } else {
            echo 'SKIP: résumé PDF needs Composer packages' . PHP_EOL;
        }

        $response = fetch($base . 'about.php', $cookie);
        check(is_complete($response) && str_contains($response['body'], 'Outage Admin') && $response['seconds'] < 10,
            "MySQL $outage: signed-in owner still sees public pages");

        $response = fetch($base . 'contact.php', $cookie, 'POST');
        check(str_contains($response['body'], 'Your session expired'), "MySQL $outage: contact form still rejects a missing CSRF token");

        // A hanging server holds these until the host's own limit, so only the refused case is asserted.
        if ($outage === 'refused') {
            foreach (['admin/dashboard.php', 'admin/website/index.php', 'admin/projects/index.php', 'admin/settings/password.php', 'upload_avatar.php', 'login.php'] as $page) {
                $response = fetch($base . $page, $cookie);
                check($response['status'] === 503 && !str_contains($response['body'], '<main'), "MySQL refused: $page fails closed");
            }
            check(fetch($base . 'admin/dashboard.php')['status'] === 302, 'MySQL refused: signed-out dashboard still redirects to login');
        }
        proc_terminate($server); proc_close($server); $server = null;
    }
} finally {
    if ($server) { proc_terminate($server); proc_close($server); }
    if ($hanging) { fclose($hanging); }
    array_map('unlink', glob($sessions . '/*'));
    rmdir($sessions);
}
echo "Database outage checks complete.\n";
