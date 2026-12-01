<?php /** @var array $p icon, title, text, action_url, action_label, small */ ?>
<div class="empty<?= !empty($p['small']) ? ' empty-sm' : '' ?>">
  <div class="empty-icon"><?= icon($p['icon'] ?? 'inbox') ?></div>
  <h3><?= e($p['title']) ?></h3>
  <?php if (!empty($p['text'])): ?><p><?= e($p['text']) ?></p><?php endif ?>
  <?php if (!empty($p['action_url'])): ?>
    <a class="btn btn-primary btn-sm" href="<?= e($p['action_url']) ?>"><?= icon('plus') ?><?= e($p['action_label']) ?></a>
  <?php endif ?>
</div>
