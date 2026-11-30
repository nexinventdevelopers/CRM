<?php /** @var array $documents */ ?>
<?php if (!$documents): ?>
  <?= component('empty', ['icon' => 'file-text', 'title' => 'No quotes or invoices yet', 'small' => true]) ?>
<?php else: ?>
<table class="table table-compact"><tbody>
  <?php foreach ($documents as $d): ?>
    <tr>
      <td><a class="link-plain strong mono" href="<?= e(url('/documents/' . $d['id'])) ?>"><?= e($d['number']) ?></a><div class="cell-sub"><?= e(ucfirst($d['type'])) ?> · <?= e(fmt_date($d['issue_date'])) ?></div></td>
      <td><span class="badge badge-<?= status_tone($d['status']) ?>"><?= e(ucfirst($d['status'])) ?></span></td>
      <td class="text-right strong num"><?= e(money($d['total'], $d['currency'])) ?></td>
    </tr>
  <?php endforeach ?>
</tbody></table>
<?php endif ?>
