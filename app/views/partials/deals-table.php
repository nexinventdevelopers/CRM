<?php /** @var array $leads */ ?>
<?php if (!$leads): ?>
  <?= component('empty', ['icon' => 'target', 'title' => 'No deals yet', 'small' => true]) ?>
<?php else: ?>
<table class="table table-compact"><tbody>
  <?php foreach ($leads as $l): ?>
    <tr>
      <td><a class="link-plain strong" href="<?= e(url('/leads/' . $l['id'])) ?>"><?= e($l['title']) ?></a>
        <div class="cell-sub"><?= $l['expected_close_date'] ? 'Expected ' . e(fmt_date($l['expected_close_date'])) : ($l['closed_at'] ? 'Closed ' . e(fmt_date($l['closed_at'])) : '') ?></div></td>
      <td><span class="badge stage-pill" style="--stage: <?= e($l['color']) ?>"><span class="dot"></span><?= e($l['stage']) ?></span></td>
      <td class="text-right strong num"><?= e(money($l['value'])) ?></td>
    </tr>
  <?php endforeach ?>
</tbody></table>
<?php endif ?>
