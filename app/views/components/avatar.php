<?php /** @var array $p name, size (sm|lg), square */ ?>
<span class="avatar tone-<?= avatar_tone($p['name'] ?? '') ?><?= !empty($p['size']) ? ' avatar-' . e($p['size']) : '' ?><?= !empty($p['square']) ? ' avatar-square' : '' ?>" title="<?= e($p['name'] ?? '') ?>"><?= e(initials($p['name'] ?? '')) ?></span>
