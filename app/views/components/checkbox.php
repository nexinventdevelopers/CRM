<?php
/** @var array $p name, label, checked, desc, value */
$old = old($p['name'], null);
$checked = $old !== null ? (string) $old !== '0' : !empty($p['checked']);
?>
<label class="choice">
  <input type="hidden" name="<?= e($p['name']) ?>" value="0">
  <input type="checkbox" class="check-input" name="<?= e($p['name']) ?>" value="<?= e($p['value'] ?? '1') ?>"<?= $checked ? ' checked' : '' ?>>
  <span><?= e($p['label']) ?><?php if (!empty($p['desc'])): ?><small><?= e($p['desc']) ?></small><?php endif ?></span>
</label>
