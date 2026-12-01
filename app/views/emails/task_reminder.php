<?php
/** Reminder email (inline styles for email clients). @var array $user, $tasks */
$count = count($tasks);
$first = explode(' ', $user['name'])[0];
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Overdue follow-ups</title></head>
<body style="margin:0;padding:0;background:#f5f6f8;font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#14171c">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f6f8;padding:32px 12px">
    <tr><td align="center">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #e1e4ea;border-radius:14px;overflow:hidden">
        <tr><td style="padding:24px 28px;border-bottom:1px solid #e1e4ea">
          <?php if ($logoSrc = company_logo_data_uri()): ?>
            <img src="<?= $logoSrc ?>" alt="<?= e(setting('company_name', 'Nexinvent')) ?>" height="40" style="display:block;height:40px;width:auto;max-width:220px;border:0;outline:none">
          <?php else: ?>
          <table role="presentation" cellpadding="0" cellspacing="0"><tr>
            <td style="width:36px;height:36px;border-radius:10px;background:#3a50d9;color:#fff;font-weight:700;font-size:16px;text-align:center;vertical-align:middle">N</td>
            <td style="padding-left:10px;font-weight:700;font-size:15px"><?= e(setting('company_name', 'Nexinvent')) ?> CRM</td>
          </tr></table>
          <?php endif ?>
        </td></tr>
        <tr><td style="padding:28px">
          <h1 style="margin:0 0 8px;font-size:20px;line-height:1.3">Hi <?= e($first) ?>, <?= $count === 1 ? 'a follow-up is' : "$count follow-ups are" ?> overdue</h1>
          <p style="margin:0 0 20px;color:#4b5363;font-size:14px;line-height:1.6">These tasks assigned to you have passed their due time. A quick update keeps deals moving.</p>
          <?php foreach ($tasks as $t): ?>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:10px;border:1px solid #e1e4ea;border-left:3px solid <?= $t['priority'] === 'high' ? '#dc3b3b' : ($t['priority'] === 'medium' ? '#d98a06' : '#98a1b0') ?>;border-radius:10px">
              <tr><td style="padding:12px 14px">
                <div style="font-weight:600;font-size:14px"><?= e($t['title']) ?></div>
                <div style="font-size:12px;color:#6a7384;margin-top:4px">
                  Due <?= e(fmt_datetime($t['due_at'])) ?> · <?= e(ucfirst($t['priority'])) ?> priority
                  <?php if ($t['lead_title']): ?><br>Deal: <?= e($t['lead_title']) ?><?php endif ?>
                  <?php if ($t['contact_name']): ?><br>Contact: <?= e($t['contact_name']) ?><?php endif ?>
                </div>
              </td></tr>
            </table>
          <?php endforeach ?>
          <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:20px"><tr><td style="border-radius:8px;background:#3a50d9">
            <a href="<?= e(absolute_url('/tasks?view=overdue')) ?>" style="display:inline-block;padding:11px 18px;color:#ffffff;font-weight:600;font-size:14px;text-decoration:none">Open my tasks →</a>
          </td></tr></table>
        </td></tr>
        <tr><td style="padding:16px 28px;background:#fbfcfd;border-top:1px solid #e1e4ea;font-size:12px;color:#98a1b0">
          You’re receiving this because tasks are assigned to you in <?= e(setting('company_name', 'Nexinvent')) ?> CRM. Each task is only reminded once.
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
