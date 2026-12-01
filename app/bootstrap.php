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

// Config: config.example.php holds working defaults (root user, no password, database "crm" on
// 127.0.0.1 — what Herd, XAMPP, Laragon and MAMP use). app/config/config.php is OPTIONAL and only
// needs the values you want to change; it is merged over the defaults.
$config = require APP_ROOT . '/app/config/config.example.php';
$localConfig = APP_ROOT . '/app/config/config.php';
if (is_file($localConfig)) {
    $overrides = require $localConfig;
    if (is_array($overrides)) {
        $config = array_replace_recursive($config, $overrides);
    }
}
$GLOBALS['__config'] = $config;
$GLOBALS['__config_file'] = is_file($localConfig) ? 'app/config/config.php' : 'built-in defaults (app/config/config.example.php)';

date_default_timezone_set(config('app.timezone', 'Africa/Nairobi'));

error_reporting(E_ALL);
ini_set('display_errors', config('app.debug') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/storage/logs/app.log');
