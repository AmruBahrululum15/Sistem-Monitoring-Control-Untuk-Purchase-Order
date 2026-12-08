<?php
declare(strict_types=1);

ini_set('display_errors', '0');

$root = dirname(__DIR__);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($path) ? $path : '';
$file = 'router';
$initialBufferLevel = ob_get_level();

if ($path === '/_health/php' || ($path === '/api/index.php' && ($_GET['__controlpo_page'] ?? null) === '__health')) {
    header('Cache-Control: no-store');
    http_response_code(204);
    exit;
}

if (PHP_SAPI === 'cli-server' && preg_match('~^/(?:css/[a-z0-9.-]+\.css|js/[a-z0-9.-]+\.js|assets/(?:[a-z0-9/-]+\.(?:css|woff2|webp|svg))|logonamura\.png)$~iD', $path)
    && is_file(($_SERVER['DOCUMENT_ROOT'] ?? '') . $path)) {
    return false;
}

ob_start();
try {
    if ($path === '/') {
        $path = '/login.php';
    } elseif ($path === '/api/index.php') {
        $requested = $_GET['__controlpo_page'] ?? null;
        $path = is_string($requested) ? '/' . $requested : '';
    }
    unset($_GET['__controlpo_page'], $_REQUEST['__controlpo_page']);

    $routesFile = $root . '/deploy/routes.php';
    if (!is_file($routesFile)) {
        throw new RuntimeException('Missing route manifest');
    }
    $routes = require $routesFile;
    if (!isset($routes[$path])) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Not found.');
    }
    $file = $routes[$path];
    if (!is_file($root . '/' . $file)) {
        throw new RuntimeException('Missing application entry point');
    }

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
    $diagnostic = match (true) {
        $error instanceof AuthConfigurationException => $error->getMessage(),
        $error instanceof mysqli_sql_exception => match ($error->getCode()) {
            1044, 1045 => 'Database authorization failed.',
            1049 => 'Configured database does not exist.',
            1146 => 'A required table is missing. Check schema and auth migration.',
            2002, 2003 => 'Cannot reach the database host and port.',
            2026 => 'Database TLS handshake failed.',
            2006, 2013 => 'Database connection interrupted.',
            default => 'Database error code ' . $error->getCode() . '.',
        },
        default => $error::class . ' at ' . basename($error->getFile()) . ':' . $error->getLine(),
    };
    error_log('ControlPO runtime error on ' . $file . ': ' . $diagnostic);
    while (ob_get_level() > $initialBufferLevel) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        header_remove('Content-Disposition');
        header_remove('Content-Length');
        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: no-store');
        http_response_code(503);
        header('X-ControlPO-Status: application-unavailable');
        echo 'The application is temporarily unavailable.';
    }
}
