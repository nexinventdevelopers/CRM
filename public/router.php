<?php
/**
 * Router for PHP's built-in development server only:
 *   php -S localhost:8000 -t public public/router.php
 * Serves real files directly and sends everything else to index.php.
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && is_file(__DIR__ . $path)) {
    return false;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/index.php';
