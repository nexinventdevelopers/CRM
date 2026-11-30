<?php
/** Row "⋯" menu. @var array $p view, edit, delete (urls), delete_label, confirm, extra (html) */
?>
<div class="dropdown" data-dropdown>
  <button type="button" class="btn btn-ghost btn-icon btn-sm" data-dropdown-trigger aria-label="Actions"><?= icon('more') ?></button>
  <div class="dropdown-menu" role="menu">
    <?php if (!empty($p['view'])): ?><a class="dropdown-item" role="menuitem" href="<?= e($p['view']) ?>"><?= icon('eye') ?>View</a><?php endif ?>
    <?php if (!empty($p['edit'])): ?><a class="dropdown-item" role="menuitem" href="<?= e($p['edit']) ?>"><?= icon('edit') ?>Edit</a><?php endif ?>
    <?= $p['extra'] ?? '' ?>
    <?php if (!empty($p['delete'])): ?>
      <div class="dropdown-divider"></div>
      <form method="post" action="<?= e($p['delete']) ?>" data-confirm="<?= e($p['confirm'] ?? 'This cannot be undone.') ?>" data-confirm-title="<?= e($p['delete_label'] ?? 'Delete this record?') ?>">
        <?= csrf_field() ?>
        <button class="dropdown-item is-danger" role="menuitem" type="submit"><?= icon('trash') ?>Delete</button>
      </form>
    <?php endif ?>
  </div>
</div>
