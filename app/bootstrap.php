<?php
declare(strict_types=1);

/**
 * Shared bootstrap for the web front controller and CLI scripts.
 */

define('APP_ROOT', dirname(__DIR__));
define('APP_START', microtime(true));

// Simple autoloader: App\Core\Router -> app/core/Router.php
spl_autoload_register(function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $parts = explode('\\', substr($class, 4));
    $parts[0] = strtolower($parts[0]);
    $file = APP_ROOT . '/app/' . implode('/', $parts) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

if (is_file(APP_ROOT . '/vendor/autoload.php')) {
    require APP_ROOT . '/vendor/autoload.php';
}

require APP_ROOT . '/app/core/helpers.php';

$configFile = APP_ROOT . '/app/config/config.php';
if (!is_file($configFile)) {
    $msg = 'Missing app/config/config.php — copy app/config/config.example.php to app/config/config.php and set your database credentials.';
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $msg . PHP_EOL);
        exit(1);
    }
    http_response_code(500);
    exit('<p style="font-family:sans-serif;padding:2rem">' . htmlspecialchars($msg) . '</p>');
}
$GLOBALS['__config'] = require $configFile;

date_default_timezone_set(config('app.timezone', 'Africa/Nairobi'));

error_reporting(E_ALL);
ini_set('display_errors', config('app.debug') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/storage/logs/app.log');
