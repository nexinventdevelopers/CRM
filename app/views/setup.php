<?php
/**
 * First-run setup screen. Must not touch the database (it may not exist yet).
 * @var array $setup  state: no_connection | no_tables, error, created_db
 */
$db = config('db');
$state = $setup['state'];
$debug = (bool) config('app.debug');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Set up · Nexinvent CRM</title>
<meta name="robots" content="noindex">
<meta name="icon-sprite" content="<?= e(asset('icons/sprite.svg')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script>try{var t=localStorage.getItem('crm-theme')||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light');document.documentElement.dataset.theme=t}catch(e){}</script>
</head>
<body>
<main style="min-height:100vh;display:grid;place-items:center;padding:24px 16px">
  <div class="stack-lg" style="width:100%;max-width:620px">
    <div class="brand" style="padding:0">
      <span class="brand-mark">N</span>
      <span class="brand-name">Nexinvent<small>CRM · Setup</small></span>
    </div>

    <?php if ($state === 'no_tables'): ?>
      <div>
        <h1>Almost there</h1>
        <p class="muted mt-2">Connected to MySQL<?= $setup['created_db'] ? ' and created the <strong class="mono">' . e($db['name']) . '</strong> database' : '' ?>. The database is empty — load the tables and sample data to start.</p>
      </div>
      <?php if ($setup['error']): ?><div class="callout callout-danger"><?= icon('alert-circle') ?><span><?= e($setup['error']) ?></span></div><?php endif ?>
      <form method="post" action="<?= e(url('/setup')) ?>" class="card">
        <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
        <div class="card-body stack">
          <div class="kv">
            <div class="kv-item"><?= icon('layers') ?><div><div class="kv-label">Creates</div><div class="kv-value">13 tables — users, companies, contacts, leads, tasks, quotes & invoices…</div></div></div>
            <div class="kv-item"><?= icon('sparkles') ?><div><div class="kv-label">Loads sample data</div><div class="kv-value">15 companies, 40 contacts, 30 deals, tasks, interactions and 8 quotes/invoices</div></div></div>
            <div class="kv-item"><?= icon('user') ?><div><div class="kv-label">Demo logins</div><div class="kv-value"><span class="mono">admin@nexinvent.test</span> · password <span class="mono">demo1234</span></div></div></div>
          </div>
          <button class="btn btn-primary btn-lg btn-block" type="submit" onclick="this.classList.add('is-loading')"><?= icon('play') ?>Install sample data</button>
        </div>
      </form>
    <?php else: ?>
      <div>
        <h1>Can’t reach the database</h1>
        <p class="muted mt-2">The CRM needs MySQL or MariaDB running. Everything else is ready.</p>
      </div>
      <div class="callout callout-danger"><?= icon('alert-circle') ?><span><?= $debug ? e($setup['error']) : 'Database connection failed. Check the settings below.' ?></span></div>

      <div class="card">
        <div class="card-head"><h3>Connection being used</h3><span class="badge badge-muted"><?= e($GLOBALS['__config_file'] ?? '') ?></span></div>
        <div class="card-body">
          <table class="table table-compact"><tbody>
            <tr><td class="muted">Host</td><td class="mono"><?= e($db['host']) ?>:<?= (int) ($db['port'] ?? 3306) ?></td></tr>
            <tr><td class="muted">Database</td><td class="mono"><?= e($db['name']) ?> <span class="xs subtle">(created automatically if missing)</span></td></tr>
            <tr><td class="muted">User</td><td class="mono"><?= e($db['user']) ?></td></tr>
            <tr><td class="muted">Password</td><td class="mono"><?= $db['pass'] === '' ? '<span class="subtle">(empty)</span>' : '••••••' ?></td></tr>
          </tbody></table>
        </div>
      </div>

      <div class="card">
        <div class="card-head"><h3>How to fix</h3></div>
        <div class="card-body stack">
          <ol class="stack-sm" style="margin:0;padding-left:18px">
            <li><strong>Start MySQL.</strong> Herd: open Herd → <em>Services</em> → add/start <em>MySQL</em> (Herd Pro), or run MySQL with <em>DBngin</em>. XAMPP/Laragon: start MySQL in the control panel.</li>
            <li><strong>Different user or password?</strong> Create <span class="mono">app/config/config.php</span> with just what differs:</li>
          </ol>
          <?= partial('partials/code', ['code' => "<?php\nreturn [\n    'db' => [\n        'user' => 'root',\n        'pass' => 'your-password',\n        // 'port' => 3306,  'name' => 'crm',\n    ],\n];"]) ?>
          <p class="small muted">Then refresh this page — the database and tables are set up from here.</p>
          <a class="btn btn-primary" href="<?= e(url('/')) ?>"><?= icon('refresh') ?>Try again</a>
        </div>
      </div>
    <?php endif ?>
  </div>
</main>
<script type="module" src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
