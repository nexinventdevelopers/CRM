<?php
/**
 * Rebuild the database from database/schema.sql + database/seed.sql.
 *
 *   php cron/reset_demo.php          only runs when 'demo_mode' => true in config.php (nightly cron)
 *   php cron/reset_demo.php --force  always runs — also used as the first-time installer
 *
 * WARNING: deletes all CRM data.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

$force = in_array('--force', $argv, true);
if (!demo_mode() && !$force) {
    echo "demo_mode is off in app/config/config.php — refusing to reset. Use --force to override.\n";
    exit(1);
}

try {
    $start = microtime(true);
    Database::runFile(APP_ROOT . '/database/schema.sql');
    Database::runFile(APP_ROOT . '/database/seed.sql');
    foreach (glob(APP_ROOT . '/storage/logs/mail/*.html') ?: [] as $f) {
        @unlink($f);
    }
    $msg = sprintf('Database reset with sample data in %dms.', (microtime(true) - $start) * 1000);
    echo $msg . PHP_EOL;
    echo "Log in with admin@nexinvent.test / demo1234\n";
    file_put_contents(APP_ROOT . '/storage/logs/cron.log', '[' . date('Y-m-d H:i:s') . "] reset_demo: $msg" . PHP_EOL, FILE_APPEND);
} catch (\Throwable $e) {
    fwrite(STDERR, 'ERROR: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
