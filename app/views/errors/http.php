<?php /** @var int $status @var string $message */ ?>
<div style="min-height:<?= auth_user() ? '60vh' : '100vh' ?>;display:grid;place-items:center;padding:24px">
  <div class="empty">
    <div class="empty-icon"><?= icon($status === 404 ? 'search' : ($status === 403 ? 'lock' : 'alert')) ?></div>
    <p class="mono subtle">Error <?= (int) $status ?></p>
    <h3><?= e(match ($status) { 403 => 'Access denied', 404 => 'Page not found', 419 => 'Session expired', default => 'Something went wrong' }) ?></h3>
    <p><?= e($message) ?></p>
    <a class="btn btn-secondary btn-sm" href="<?= e(url('/')) ?>"><?= icon('arrow-left') ?>Back to dashboard</a>
  </div>
</div>
