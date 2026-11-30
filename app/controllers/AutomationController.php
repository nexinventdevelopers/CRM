<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\HttpException;
use App\Services\ReminderService;

final class AutomationController extends Controller
{
    public function index(): void
    {
        $service = new ReminderService();
        $this->view('automation/index', [
            'title'    => 'Automation',
            'pending'  => $service->pendingTasks(),
            'invoices' => DB::all("SELECT d.id, d.number, d.due_date, d.total, d.currency, co.name AS company_name FROM documents d LEFT JOIN companies co ON co.id = d.company_id WHERE d.type = 'invoice' AND d.status = 'sent' AND d.due_date < CURDATE()"),
            'emails'   => DB::all('SELECT id, task_id, to_email, subject, driver, status, error, created_at FROM email_log ORDER BY created_at DESC, id DESC LIMIT 15'),
            'lastRun'  => setting('reminders_last_run_at'),
            'summary'  => json_decode((string) setting('reminders_last_run_summary', ''), true),
            'enabled'  => setting('reminders_enabled', '1') === '1',
            'driver'   => config('mail.driver', 'log'),
            'root'     => APP_ROOT,
            'phpBin'   => PHP_BINARY ?: 'php',
        ]);
    }

    /** "Run now" — same code path as the scheduled CLI job. */
    public function run(): void
    {
        $dryRun = $this->input('dry_run') === '1';
        $log = [];
        $s = (new ReminderService())->run($dryRun, function (string $line) use (&$log) { $log[] = $line; }, 'web');
        if ($s['skipped']) {
            toast($s['skipped'], 'warning');
        } elseif ($dryRun) {
            toast(sprintf('Dry run: %d email(s) would be sent for %d task(s); %d invoice(s) would be flagged.', count(array_filter($log, fn($l) => str_contains($l, 'would email'))), $s['tasks'], $s['invoices_flagged']), 'info');
        } else {
            toast(sprintf('Done: %d email(s) sent, %d failed, %d invoice(s) flagged overdue.', $s['emails_sent'], $s['emails_failed'], $s['invoices_flagged']), $s['emails_failed'] ? 'warning' : 'success');
        }
        redirect('/automation');
    }

    /** Raw HTML of a logged email, shown inside an iframe. */
    public function preview(int $id): void
    {
        $body = DB::value('SELECT body FROM email_log WHERE id = ?', [$id]) ?? throw new HttpException(404);
        header('Content-Type: text/html; charset=utf-8');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src data:; frame-ancestors 'self'");
        echo $body;
    }
}
