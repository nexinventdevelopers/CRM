<?php
/**
 * Overdue follow-up reminders — run every hour by a scheduler.
 *
 *   php cron/send_reminders.php            send reminders
 *   php cron/send_reminders.php --dry-run  show what would happen, change nothing
 *   php cron/send_reminders.php --quiet    only print errors (good for cron)
 *
 * Local:  Windows Task Scheduler (scripts/schedule-windows.bat) or crontab (scripts/schedule-unix.sh)
 * cPanel: Cron Jobs → Once Per Hour →
 *         /usr/local/bin/php /home/USERNAME/crm/cron/send_reminders.php --quiet >> /home/USERNAME/crm/storage/logs/cron.log 2>&1
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\ReminderService;

$args = array_slice($argv, 1);
$dryRun = in_array('--dry-run', $args, true);
$quiet = in_array('--quiet', $args, true);
$print = function (string $line) use ($quiet): void {
    if (!$quiet) {
        echo '[' . date('Y-m-d H:i:s') . '] ' . $line . PHP_EOL;
    }
};

try {
    $print($dryRun ? 'Dry run — nothing will be sent or changed.' : 'Running overdue reminders…');
    $s = (new ReminderService())->run($dryRun, $print, 'cli');
    $line = sprintf(
        'Done in %dms · invoices flagged: %d · overdue tasks: %d · emails sent: %d · failed: %d%s',
        $s['duration_ms'] ?? 0, $s['invoices_flagged'], $s['tasks'], $s['emails_sent'], $s['emails_failed'],
        $s['skipped'] ? ' · skipped: ' . $s['skipped'] : ''
    );
    $print($line);
    file_put_contents(APP_ROOT . '/storage/logs/cron.log', '[' . date('Y-m-d H:i:s') . '] send_reminders' . ($dryRun ? ' (dry-run)' : '') . ': ' . $line . PHP_EOL, FILE_APPEND);
    exit($s['emails_failed'] > 0 ? 1 : 0);
} catch (\Throwable $e) {
    fwrite(STDERR, '[' . date('Y-m-d H:i:s') . '] ERROR: ' . $e->getMessage() . PHP_EOL);
    error_log((string) $e);
    exit(1);
}
