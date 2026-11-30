<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;
use App\Core\View;

/**
 * The automation behind the "overdue follow-up" emails.
 *
 * Each run:
 *   1. Flags sent invoices that are past their due date as "overdue".
 *   2. Finds open tasks that are past due and haven't been reminded yet.
 *   3. Sends each assignee ONE email listing their overdue tasks.
 *   4. Stamps tasks.reminder_sent_at so nobody is emailed twice for the same task.
 *
 * Called by cron/send_reminders.php (scheduler) and the "Run now" button.
 */
final class ReminderService
{
    /** @param callable(string):void|null $out progress output (CLI) */
    public function run(bool $dryRun = false, ?callable $out = null, string $trigger = 'cli'): array
    {
        $out ??= fn(string $line) => null;
        $started = microtime(true);
        $summary = ['trigger' => $trigger, 'dry_run' => $dryRun, 'invoices_flagged' => 0, 'tasks' => 0, 'emails_sent' => 0, 'emails_failed' => 0, 'skipped' => null];

        if (setting('reminders_enabled', '1') !== '1') {
            $summary['skipped'] = 'Reminders are turned off in Settings.';
            $out('Reminders are disabled in Settings — nothing to do.');
            return $this->finish($summary, $started, $dryRun);
        }

        $lock = fopen(APP_ROOT . '/storage/cache/reminders.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            $summary['skipped'] = 'Another run is already in progress.';
            $out('Another run is in progress — exiting.');
            return $summary;
        }

        try {
            // 1. Overdue invoices
            $overdueInvoices = DB::all("SELECT id, number FROM documents WHERE type = 'invoice' AND status = 'sent' AND due_date < CURDATE()");
            $summary['invoices_flagged'] = count($overdueInvoices);
            foreach ($overdueInvoices as $inv) {
                $out(($dryRun ? '[dry-run] would flag' : 'Flagged') . " invoice {$inv['number']} as overdue");
                if (!$dryRun) {
                    DB::update('documents', ['status' => 'overdue'], (int) $inv['id']);
                    ActivityLogger::log('overdue', 'document', (int) $inv['id'], "flagged invoice {$inv['number']} as overdue", null);
                }
            }

            // 2. Overdue tasks grouped by assignee
            $tasks = $this->pendingTasks();
            $summary['tasks'] = count($tasks);
            $byUser = [];
            foreach ($tasks as $t) {
                $byUser[$t['assigned_to']][] = $t;
            }
            if (!$tasks) {
                $out('No overdue tasks waiting for a reminder.');
            }

            // 3. One email per assignee
            foreach ($byUser as $userTasks) {
                $user = ['name' => $userTasks[0]['assignee_name'], 'email' => $userTasks[0]['assignee_email']];
                $count = count($userTasks);
                $subject = $count === 1
                    ? 'Overdue follow-up: ' . $userTasks[0]['title']
                    : "You have $count overdue follow-ups";
                $out(($dryRun ? '[dry-run] would email ' : 'Emailing ') . "{$user['email']} about $count task(s)");
                if ($dryRun) {
                    continue;
                }

                $html = View::render('emails/task_reminder', ['user' => $user, 'tasks' => $userTasks], null);
                $result = Mailer::send($user['email'], $subject, $html, $count === 1 ? (int) $userTasks[0]['id'] : null);

                if ($result['status'] === 'sent') {
                    $summary['emails_sent']++;
                    $ids = array_map(fn($t) => (int) $t['id'], $userTasks);
                    DB::run('UPDATE tasks SET reminder_sent_at = NOW() WHERE id IN (' . implode(',', $ids) . ')');
                } else {
                    $summary['emails_failed']++;
                    $out("  ✗ failed: {$result['error']}");
                }
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }

        return $this->finish($summary, $started, $dryRun);
    }

    /** Tasks that the next run would remind about. */
    public function pendingTasks(): array
    {
        return DB::all(
            "SELECT t.*, u.name AS assignee_name, u.email AS assignee_email, l.title AS lead_title,
                    CONCAT_WS(' ', c.first_name, c.last_name) AS contact_name
             FROM tasks t
             JOIN users u ON u.id = t.assigned_to AND u.is_active = 1
             LEFT JOIN leads l ON l.id = t.lead_id
             LEFT JOIN contacts c ON c.id = t.contact_id
             WHERE t.status = 'open' AND t.due_at < NOW() AND t.reminder_sent_at IS NULL
             ORDER BY t.assigned_to, t.due_at"
        );
    }

    private function finish(array $summary, float $started, bool $dryRun): array
    {
        $summary['duration_ms'] = (int) round((microtime(true) - $started) * 1000);
        $summary['ran_at'] = date('Y-m-d H:i:s');
        if (!$dryRun) {
            save_setting('reminders_last_run_at', $summary['ran_at']);
            save_setting('reminders_last_run_summary', json_encode($summary));
        }
        return $summary;
    }
}
