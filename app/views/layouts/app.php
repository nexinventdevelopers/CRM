<?php
/** Main application shell. @var string $content */
$user = auth_user();
$overdue = (int) \App\Core\Database::value("SELECT COUNT(*) FROM tasks WHERE status = 'open' AND due_at < NOW() AND assigned_to = ?", [$user['id']]);
$toastData = \App\Core\Session::getFlash('toast');
// Quotes vs Invoices highlight: query string on lists, the document's own type on detail pages
$docType = $_GET['type'] ?? ($doc['type'] ?? ($type ?? 'quote'));
?>
<!doctype html>
<html lang="en">
<head><?= partial('layouts/head', ['title' => $title ?? null]) ?></head>
<body<?= $toastData ? ' data-toast="' . e(json_encode($toastData)) . '"' : '' ?>>
<a class="sr-only" href="#main">Skip to content</a>
<div class="app">
  <aside class="sidebar" aria-label="Main navigation">
    <a class="brand" href="<?= e(url('/')) ?>">
      <span class="brand-mark">N</span>
      <span class="brand-name">Nexinvent<small>CRM · Demo</small></span>
    </a>
    <nav class="nav">
      <a class="nav-link <?= nav_active('/') ?>" href="<?= e(url('/')) ?>"><?= icon('dashboard') ?>Dashboard</a>
      <a class="nav-link <?= nav_active('/leads') ?>" href="<?= e(url('/leads')) ?>"><?= icon('kanban') ?>Pipeline</a>
      <a class="nav-link <?= nav_active('/tasks') ?>" href="<?= e(url('/tasks')) ?>"><?= icon('check-square') ?>Tasks
        <span class="nav-count" data-overdue-count <?= $overdue ? '' : 'hidden' ?> title="Overdue tasks"><?= $overdue ?></span></a>

      <div class="nav-section">Relationships</div>
      <a class="nav-link <?= nav_active('/contacts') ?>" href="<?= e(url('/contacts')) ?>"><?= icon('users') ?>Contacts</a>
      <a class="nav-link <?= nav_active('/companies') ?>" href="<?= e(url('/companies')) ?>"><?= icon('building') ?>Companies</a>
      <a class="nav-link <?= nav_active('/interactions') ?>" href="<?= e(url('/interactions')) ?>"><?= icon('message') ?>Interactions</a>

      <div class="nav-section">Sales</div>
      <a class="nav-link <?= $docType !== 'invoice' ? nav_active('/documents') : '' ?>" href="<?= e(url('/documents', ['type' => 'quote'])) ?>"><?= icon('file-text') ?>Quotes</a>
      <a class="nav-link <?= $docType === 'invoice' ? nav_active('/documents') : '' ?>" href="<?= e(url('/documents', ['type' => 'invoice'])) ?>"><?= icon('receipt') ?>Invoices</a>

      <?php if (is_admin()): ?>
        <div class="nav-section">Admin</div>
        <a class="nav-link <?= nav_active('/users') ?>" href="<?= e(url('/users')) ?>"><?= icon('shield') ?>Users</a>
        <a class="nav-link <?= nav_active('/automation') ?>" href="<?= e(url('/automation')) ?>"><?= icon('zap') ?>Automation</a>
        <a class="nav-link <?= nav_active('/settings') ?>" href="<?= e(url('/settings')) ?>"><?= icon('settings') ?>Settings</a>
        <a class="nav-link <?= nav_active('/styleguide') ?>" href="<?= e(url('/styleguide')) ?>"><?= icon('palette') ?>Design system</a>
      <?php endif ?>
    </nav>
    <div class="sidebar-foot">
      <?php if (demo_mode()): ?>
        <div class="demo-pill"><?= icon('sparkles', 'icon-sm') ?><span>Demo workspace — sample data resets nightly.</span></div>
      <?php endif ?>
    </div>
  </aside>

  <div class="main">
    <header class="topbar">
      <button class="btn btn-ghost btn-icon menu-toggle" type="button" data-nav-toggle aria-label="Open menu"><?= icon('menu') ?></button>
      <div class="topbar-search">
        <div class="input-wrap has-trailing">
          <?= icon('search') ?>
          <input class="input" type="search" placeholder="Search contacts, companies, deals…" aria-label="Search" data-global-search autocomplete="off">
          <span class="input-trailing hide-sm"><span class="kbd">Ctrl K</span></span>
        </div>
        <div class="search-results" role="listbox"></div>
      </div>

      <div class="row-sm ml-auto">
        <div class="dropdown" data-dropdown>
          <button class="btn btn-primary" type="button" data-dropdown-trigger><?= icon('plus') ?><span class="hide-sm">New</span></button>
          <div class="dropdown-menu" role="menu">
            <div class="dropdown-label">Create</div>
            <a class="dropdown-item" role="menuitem" href="<?= e(url('/leads/create')) ?>"><?= icon('target') ?>Deal</a>
            <a class="dropdown-item" role="menuitem" href="<?= e(url('/contacts/create')) ?>"><?= icon('user-plus') ?>Contact</a>
            <a class="dropdown-item" role="menuitem" href="<?= e(url('/companies/create')) ?>"><?= icon('building') ?>Company</a>
            <a class="dropdown-item" role="menuitem" href="<?= e(url('/tasks/create')) ?>"><?= icon('check-square') ?>Task</a>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item" role="menuitem" href="<?= e(url('/documents/create', ['type' => 'quote'])) ?>"><?= icon('file-text') ?>Quote</a>
            <a class="dropdown-item" role="menuitem" href="<?= e(url('/documents/create', ['type' => 'invoice'])) ?>"><?= icon('receipt') ?>Invoice</a>
          </div>
        </div>

        <button class="btn btn-ghost btn-icon" type="button" data-theme-toggle aria-label="Toggle dark mode" data-tooltip="Theme"><?= icon('moon', 'show-light') ?><?= icon('sun', 'show-dark') ?></button>

        <div class="dropdown" data-dropdown>
          <button class="btn btn-ghost" type="button" data-dropdown-trigger style="padding:0 6px">
            <?= component('avatar', ['name' => $user['name'], 'size' => 'sm']) ?>
            <span class="hide-sm strong small"><?= e(explode(' ', $user['name'])[0]) ?></span>
            <?= icon('chevron-down', 'icon-sm') ?>
          </button>
          <div class="dropdown-menu" role="menu">
            <div class="dropdown-header">
              <strong><?= e($user['name']) ?></strong>
              <span><?= e($user['email']) ?> · <?= e(ucfirst($user['role'])) ?></span>
            </div>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item" role="menuitem" href="<?= e(url('/profile')) ?>"><?= icon('user') ?>My profile</a>
            <a class="dropdown-item" role="menuitem" href="<?= e(url('/tasks', ['view' => 'mine'])) ?>"><?= icon('check-square') ?>My tasks</a>
            <div class="dropdown-divider"></div>
            <form method="post" action="<?= e(url('/logout')) ?>">
              <?= csrf_field() ?>
              <button class="dropdown-item" role="menuitem" type="submit"><?= icon('log-out') ?>Sign out</button>
            </form>
          </div>
        </div>
      </div>
    </header>

    <main class="content" id="main">
      <?= $content ?>
    </main>
  </div>
</div>

<?= partial('partials/confirm-modal') ?>
<script type="module" src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach ($scripts ?? [] as $script): ?>
  <script <?= str_ends_with($script, '.min.js') ? 'defer' : 'type="module"' ?> src="<?= e(asset($script)) ?>"></script>
<?php endforeach ?>
</body>
</html>
