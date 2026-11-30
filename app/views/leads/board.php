<?php /** @var array $columns, $filters */
$openValue = 0; $openCount = 0;
foreach ($columns as $c) if (!$c['is_closed']) { $openCount += count($c['leads']); $openValue += array_sum(array_column($c['leads'], 'value')); }
?>
<div class="page-head">
  <div><h1>Pipeline</h1><p><?= $openCount ?> open deals worth <strong><?= e(money($openValue)) ?></strong>. Drag cards between stages to update them.</p></div>
  <div class="page-actions">
    <form method="get" class="row-sm wrap" data-autosubmit>
      <div class="input-wrap" style="width:220px"><?= icon('search') ?><input class="input" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Filter deals…" aria-label="Filter deals"></div>
      <?= component('radio-group', ['name' => 'owner', 'variant' => 'segmented', 'value' => $filters['owner'], 'options' => ['' => 'All deals', 'mine' => 'My deals']]) ?>
    </form>
    <a class="btn btn-primary" href="<?= e(url('/leads/create')) ?>"><?= icon('plus') ?>New deal</a>
  </div>
</div>

<div class="board" data-board data-move-url="<?= e(url('/leads/__ID__/move')) ?>" data-currency="<?= e(setting('currency', 'KES')) ?>">
  <?php foreach ($columns as $col): $total = array_sum(array_column($col['leads'], 'value')); ?>
    <section class="column" style="--stage: <?= e($col['color']) ?>" aria-label="<?= e($col['name']) ?> stage">
      <header class="column-head">
        <div class="row-between">
          <span class="column-title"><span class="swatch"></span><?= e($col['name']) ?><span class="column-count" data-count><?= count($col['leads']) ?></span></span>
          <a class="btn btn-ghost btn-icon btn-sm" href="<?= e(url('/leads/create', ['stage_id' => $col['id']])) ?>" aria-label="Add deal to <?= e($col['name']) ?>"><?= icon('plus') ?></a>
        </div>
        <span class="column-total" data-total><?= e(money($total)) ?></span>
        <span class="column-bar"></span>
      </header>
      <div class="column-body" data-stage="<?= (int) $col['id'] ?>" data-closed="<?= (int) $col['is_closed'] ?>" data-won="<?= (int) $col['is_won'] ?>" data-name="<?= e($col['name']) ?>">
        <div class="column-empty">Drop deals here</div>
        <?php foreach ($col['leads'] as $l):
          $late = !$l['is_closed'] && $l['expected_close_date'] && strtotime($l['expected_close_date']) < strtotime('today');
          $locked = !can_modify($l['owner_id']); ?>
          <article class="deal<?= $locked ? ' is-locked' : '' ?>" data-id="<?= (int) $l['id'] ?>" data-value="<?= e($l['value']) ?>" tabindex="0" aria-label="<?= e($l['title']) ?>, <?= e(money($l['value'])) ?>">
            <a class="deal-title" href="<?= e(url('/leads/' . $l['id'])) ?>"><?= e($l['title']) ?></a>
            <?php if ($l['company_name']): ?><div class="deal-company"><?= icon('building') ?><?= e($l['company_name']) ?></div><?php endif ?>
            <?php if ($l['lost_reason']): ?><div class="deal-lost"><?= e($l['lost_reason']) ?></div><?php endif ?>
            <div class="deal-foot">
              <span class="deal-value"><?= e(money_short($l['value'])) ?></span>
              <span class="row-sm" style="gap:6px">
                <?php if ($l['is_closed'] && $l['closed_at']): ?>
                  <span class="deal-date"><?= icon('check', 'icon-sm') ?><?= e(fmt_date($l['closed_at'], 'j M')) ?></span>
                <?php elseif ($l['expected_close_date']): ?>
                  <span class="deal-date<?= $late ? ' is-late' : '' ?>" title="Expected close"><?= icon('calendar') ?><?= e(fmt_date($l['expected_close_date'], 'j M')) ?></span>
                <?php endif ?>
                <?= component('avatar', ['name' => $l['owner_name'] ?? '?', 'size' => 'sm']) ?>
              </span>
            </div>
          </article>
        <?php endforeach ?>
      </div>
    </section>
  <?php endforeach ?>
</div>

<?= partial('partials/lost-modal') ?>
