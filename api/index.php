<?php
declare(strict_types=1);

ini_set('display_errors', '0');

$root = dirname(__DIR__);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($path) ? $path : '';
$routes = require $root . '/deploy/routes.php';

if (PHP_SAPI === 'cli-server' && preg_match('~^/(?:css/[a-z0-9.-]+\.css|js/[a-z0-9.-]+\.js|assets/(?:[a-z0-9/-]+\.(?:css|woff2|webp|svg))|logonamura\.png)$~iD', $path)
    && is_file(($_SERVER['DOCUMENT_ROOT'] ?? '') . $path)) {
    return false;
}

if ($path === '/' || $path === '/api/index.php') {
    // The Vercel rewrite carries the original page separately when the runtime receives its destination URI.
    $requested = $_GET['__controlpo_page'] ?? null;
    if ($path === '/api/index.php' && !is_string($requested)) {
        http_response_code(404);
        exit('Not found.');
    }
    $path = is_string($requested) ? '/' . $requested : '/login.php';
}
unset($_GET['__controlpo_page'], $_REQUEST['__controlpo_page']);

$file = $routes[$path] ?? null;
if ($file === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Not found.');
}

$initialBufferLevel = ob_get_level();
ob_start();
try {
    header('Content-Type: text/html; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');
    $_SERVER['SCRIPT_NAME'] = $path;
    $_SERVER['PHP_SELF'] = $path;
    $_SERVER['SCRIPT_FILENAME'] = $root . '/' . $file;
    chdir($root);
    require $root . '/' . $file;
    ob_end_flush();
} catch (Throwable $error) {
    error_log('ControlPO runtime error on ' . $file . ' (' . $error::class . ')');
    while (ob_get_level() > $initialBufferLevel) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        header_remove('Content-Disposition');
        header_remove('Content-Length');
        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: no-store');
        http_response_code(503);
        echo 'The application is temporarily unavailable.';
    }
}
