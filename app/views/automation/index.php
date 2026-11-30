<?php /** @var array $pending, $invoices, $emails @var ?string $lastRun @var ?array $summary @var bool $enabled @var string $driver, $root, $phpBin */
$isWin = DIRECTORY_SEPARATOR === '\\';
$users = count(array_unique(array_column($pending, 'assigned_to')));
?>
<div class="page-head">
  <div><h1>Automation</h1><p>Overdue follow-up reminders and invoice status checks, run every hour by a scheduler.</p></div>
  <div class="page-actions">
    <form method="post" action="<?= e(url('/automation/run')) ?>"><?= csrf_field() ?><input type="hidden" name="dry_run" value="1"><button class="btn" type="submit"><?= icon('eye') ?>Dry run</button></form>
    <form method="post" action="<?= e(url('/automation/run')) ?>" data-confirm="<?= $pending ? count($pending) . ' overdue task(s) → ' . $users . ' email(s) will be sent now.' : 'No reminders are waiting, but overdue invoices will still be checked.' ?>" data-confirm-title="Run reminders now?" data-confirm-button="Run now" data-confirm-tone="primary">
      <?= csrf_field() ?><button class="btn btn-primary" type="submit"><?= icon('play') ?>Run now</button>
    </form>
  </div>
</div>

<div class="grid-3 mb-4">
  <div class="card stat">
    <div class="stat-top"><span class="stat-label">Status</span><span class="stat-icon <?= $enabled ? 'is-success' : 'is-danger' ?>"><?= icon($enabled ? 'zap' : 'x') ?></span></div>
    <div class="stat-value" style="font-size:22px"><?= $enabled ? 'Active' : 'Paused' ?></div>
    <div class="stat-foot">Mail driver: <span class="badge badge-<?= $driver === 'smtp' ? 'success' : 'info' ?>"><?= e($driver) ?></span><?= $driver === 'log' ? ' · emails saved to storage/logs/mail' : '' ?></div>
  </div>
  <div class="card stat">
    <div class="stat-top"><span class="stat-label">Last run</span><span class="stat-icon"><?= icon('clock') ?></span></div>
    <div class="stat-value" style="font-size:22px"><?= $lastRun ? e(time_ago($lastRun)) : 'Never' ?></div>
    <div class="stat-foot"><?php if ($summary): ?><?= (int) $summary['emails_sent'] ?> sent · <?= (int) $summary['emails_failed'] ?> failed · via <?= e($summary['trigger'] === 'web' ? 'Run now' : 'scheduler') ?><?php else: ?>Run it manually or schedule it below<?php endif ?></div>
  </div>
  <div class="card stat">
    <div class="stat-top"><span class="stat-label">Waiting for next run</span><span class="stat-icon is-warning"><?= icon('bell') ?></span></div>
    <div class="stat-value" style="font-size:22px"><?= count($pending) ?> task<?= count($pending) === 1 ? '' : 's' ?></div>
    <div class="stat-foot"><?= $users ?> recipient<?= $users === 1 ? '' : 's' ?> · <?= count($invoices) ?> invoice<?= count($invoices) === 1 ? '' : 's' ?> to flag overdue</div>
  </div>
</div>

<div class="card mb-4">
  <div class="card-head"><div><h3>How it works</h3><p>The same <span class="mono">ReminderService</span> runs from the scheduler and from the “Run now” button.</p></div></div>
  <div class="card-body">
    <ol class="flow">
      <li><span class="flow-icon"><?= icon('clock') ?></span><strong>Every hour</strong><span>The scheduler runs <span class="mono">cron/send_reminders.php</span></span></li>
      <li><span class="flow-icon"><?= icon('receipt') ?></span><strong>Flag invoices</strong><span>Sent invoices past their due date become “overdue”</span></li>
      <li><span class="flow-icon"><?= icon('search') ?></span><strong>Find overdue tasks</strong><span>Open, past due, and not yet reminded</span></li>
      <li><span class="flow-icon"><?= icon('mail') ?></span><strong>Email assignees</strong><span>One digest per person, logged below</span></li>
      <li><span class="flow-icon"><?= icon('check') ?></span><strong>Mark as reminded</strong><span><span class="mono">reminder_sent_at</span> stops duplicates</span></li>
    </ol>
  </div>
</div>

<div class="grid mb-4" style="grid-template-columns:minmax(0,1fr) minmax(0,1fr)">
  <div class="card">
    <div class="card-head"><div><h3>Waiting for the next run</h3><p>Overdue tasks that haven’t been reminded yet</p></div></div>
    <?php if ($pending): ?>
      <table class="table table-compact"><tbody>
        <?php foreach ($pending as $t): ?>
          <tr>
            <td><span class="strong small"><?= e($t['title']) ?></span><div class="cell-sub">Due <?= e(fmt_datetime($t['due_at'])) ?></div></td>
            <td><span class="row-sm"><?= component('avatar', ['name' => $t['assignee_name'], 'size' => 'sm']) ?><span class="small"><?= e($t['assignee_email']) ?></span></span></td>
          </tr>
        <?php endforeach ?>
      </tbody></table>
    <?php else: ?>
      <?= component('empty', ['icon' => 'check-circle', 'title' => 'Nothing waiting', 'text' => 'Every overdue task has already been reminded.', 'small' => true]) ?>
    <?php endif ?>
  </div>

  <div class="card">
    <div class="card-head"><div><h3>Email log</h3><p>Last 15 messages</p></div></div>
    <?php if ($emails): ?>
      <table class="table table-compact"><tbody>
        <?php foreach ($emails as $m): ?>
          <tr>
            <td><span class="strong small"><?= e(str_limit($m['subject'], 46)) ?></span><div class="cell-sub"><?= e($m['to_email']) ?> · <?= e(time_ago($m['created_at'])) ?></div></td>
            <td><span class="badge badge-<?= $m['status'] === 'sent' ? 'success' : 'danger' ?>" <?= $m['error'] ? 'data-tooltip="' . e(str_limit($m['error'], 60)) . '"' : '' ?>><?= e($m['status']) ?></span></td>
            <td class="col-actions"><button class="btn btn-ghost btn-icon btn-sm" type="button" data-preview="<?= e(url('/automation/emails/' . $m['id'])) ?>" aria-label="Preview email"><?= icon('eye') ?></button></td>
          </tr>
        <?php endforeach ?>
      </tbody></table>
    <?php else: ?>
      <?= component('empty', ['icon' => 'inbox', 'title' => 'No emails yet', 'text' => 'Press “Run now” to send the first batch of reminders.', 'small' => true]) ?>
    <?php endif ?>
  </div>
</div>

<div class="card" data-tabs>
  <div class="card-head"><div><h3>Schedule it</h3><p>Pick how you want the job to run. Paths below are for this installation.</p></div></div>
  <div class="tabs" role="tablist">
    <button class="tab" role="tab" aria-controls="sch-manual" aria-selected="true"><?= icon('terminal', 'icon-sm') ?>Run manually</button>
    <button class="tab" role="tab" aria-controls="sch-windows"><?= icon('layers', 'icon-sm') ?>Windows</button>
    <button class="tab" role="tab" aria-controls="sch-unix"><?= icon('terminal', 'icon-sm') ?>macOS / Linux</button>
    <button class="tab" role="tab" aria-controls="sch-cpanel"><?= icon('globe', 'icon-sm') ?>cPanel (production)</button>
  </div>
  <div class="tab-panel card-body stack" id="sch-manual" role="tabpanel">
    <p class="muted small">From the project folder. <strong>--dry-run</strong> shows what would happen without sending anything.</p>
    <?= partial('partials/code', ['code' => "php cron/send_reminders.php --dry-run\nphp cron/send_reminders.php"]) ?>
    <p class="muted small">Windows + XAMPP when <span class="mono">php</span> isn’t on your PATH:</p>
    <?= partial('partials/code', ['code' => 'C:\\xampp\\php\\php.exe cron\\send_reminders.php']) ?>
  </div>
  <div class="tab-panel card-body stack" id="sch-windows" role="tabpanel" hidden>
    <p class="muted small">Right-click <span class="mono">scripts\schedule-windows.bat</span> → <strong>Run as administrator</strong>. It finds PHP (PATH, XAMPP, Laragon or WAMP) and registers an hourly Task Scheduler job. What it runs:</p>
    <?= partial('partials/code', ['code' => "schtasks /create /tn \"NexinventCRM\\SendReminders\" /sc hourly /f ^\n  /tr \"\\\"C:\\xampp\\php\\php.exe\\\" \\\"C:\\xampp\\htdocs\\crm\\cron\\send_reminders.php\\\" --quiet\"\n\nschtasks /run /tn \"NexinventCRM\\SendReminders\"      :: run it once now\nschtasks /delete /tn \"NexinventCRM\\SendReminders\" /f :: remove"]) ?>
  </div>
  <div class="tab-panel card-body stack" id="sch-unix" role="tabpanel" hidden>
    <p class="muted small">Run <span class="mono">scripts/schedule-unix.sh --install</span>, or add this line yourself with <span class="mono">crontab -e</span>:</p>
    <?= partial('partials/code', ['code' => "0 * * * * $phpBin $root/cron/send_reminders.php --quiet >> $root/storage/logs/cron.log 2>&1"]) ?>
  </div>
  <div class="tab-panel card-body stack" id="sch-cpanel" role="tabpanel" hidden>
    <p class="muted small">cPanel → <strong>Cron Jobs</strong> → Common settings: <em>Once Per Hour</em>. Replace <span class="mono">USERNAME</span> with your cPanel user.</p>
    <?= partial('partials/code', ['code' => "/usr/local/bin/php /home/USERNAME/crm/cron/send_reminders.php --quiet >> /home/USERNAME/crm/storage/logs/cron.log 2>&1"]) ?>
    <p class="muted small">Optional nightly demo reset (03:00):</p>
    <?= partial('partials/code', ['code' => "0 3 * * * /usr/local/bin/php /home/USERNAME/crm/cron/reset_demo.php"]) ?>
  </div>
</div>

<dialog class="modal modal-lg" id="email-preview" aria-label="Email preview">
  <div class="modal-head"><div><h2>Email preview</h2><p>Exactly what the recipient sees.</p></div><button type="button" class="btn btn-ghost btn-icon" data-modal-close aria-label="Close"><?= icon('x') ?></button></div>
  <div class="modal-body" style="padding:0"><iframe title="Email preview" style="width:100%;height:65vh;border:0;background:#f5f6f8;display:block" sandbox></iframe></div>
</dialog>
<script type="module">
  const dlg = document.getElementById('email-preview');
  document.querySelectorAll('[data-preview]').forEach((b) => b.addEventListener('click', () => {
    dlg.querySelector('iframe').src = b.dataset.preview;
    dlg.showModal();
  }));
</script>
