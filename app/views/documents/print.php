<?php /** @var array $doc, $items */ ?>
<div class="no-print row-between" style="max-width:860px;margin:0 auto 16px">
  <a class="btn btn-ghost" href="<?= e(url('/documents/' . $doc['id'])) ?>"><?= icon('arrow-left') ?>Back</a>
  <button class="btn btn-primary" type="button" onclick="window.print()"><?= icon('printer') ?>Print or save as PDF</button>
</div>
<?= partial('documents/paper', ['doc' => $doc, 'items' => $items]) ?>
