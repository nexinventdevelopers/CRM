<?php
/** @var array $p name, label, checked, desc, disabled */
?>
<label class="switch">
  <input type="hidden" name="<?= e($p['name']) ?>" value="0">
  <input type="checkbox" role="switch" name="<?= e($p['name']) ?>" value="1"<?= !empty($p['checked']) ? ' checked' : '' ?><?= !empty($p['disabled']) ? ' disabled' : '' ?>>
  <span class="switch-track"></span>
  <?php if (!empty($p['label'])): ?>
    <span class="switch-label"><?= e($p['label']) ?><?php if (!empty($p['desc'])): ?><small><?= e($p['desc']) ?></small><?php endif ?></span>
  <?php endif ?>
</label>
