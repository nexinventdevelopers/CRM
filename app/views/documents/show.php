<?php /** @var array $doc, $items */
$isQuote = $doc['type'] === 'quote';
$canEdit = can_modify($doc['created_by']);
$statuses = \App\Models\Document::STATUSES[$doc['type']];
?>
<div class="breadcrumb"><a href="<?= e(url('/documents', ['type' => $doc['type']])) ?>"><?= $isQuote ? 'Quotes' : 'Invoices' ?></a><?= icon('chevron-right') ?><span class="mono"><?= e($doc['number']) ?></span></div>
<div class="page-head">
  <div>
    <div class="row-sm mb-2"><span class="badge badge-<?= status_tone($doc['status']) ?>"><span class="dot"></span><?= e(ucfirst($doc['status'])) ?></span></div>
    <h1 class="mono"><?= e($doc['number']) ?></h1>
    <p><?= e($doc['company_name'] ?? '') ?> · <?= e(money($doc['total'], $doc['currency'], true)) ?></p>
  </div>
  <div class="page-actions">
    <a class="btn" href="<?= e(url('/documents/' . $doc['id'] . '/print')) ?>" target="_blank"><?= icon('printer') ?>Print / PDF</a>
    <?php if ($isQuote && !$doc['converted_to_id'] && !in_array($doc['status'], ['declined', 'cancelled'], true)): ?>
      <form method="post" action="<?= e(url('/documents/' . $doc['id'] . '/convert')) ?>" data-confirm="A draft invoice with the same line items will be created and this quote marked as accepted." data-confirm-title="Convert to invoice?" data-confirm-button="Convert" data-confirm-tone="primary">
        <?= csrf_field() ?><button class="btn btn-primary" type="submit"><?= icon('repeat') ?>Convert to invoice</button>
      </form>
    <?php endif ?>
    <?php if ($canEdit): ?>
      <div class="dropdown" data-dropdown>
        <button class="btn" type="button" data-dropdown-trigger><?= icon('flag') ?>Status<?= icon('chevron-down', 'icon-sm') ?></button>
        <div class="dropdown-menu" role="menu">
          <div class="dropdown-label">Mark as</div>
          <?php foreach ($statuses as $s): if ($s === $doc['status']) continue; ?>
            <form method="post" action="<?= e(url('/documents/' . $doc['id'] . '/status')) ?>">
              <?= csrf_field() ?><input type="hidden" name="status" value="<?= e($s) ?>">
              <button class="dropdown-item" role="menuitem" type="submit"><span class="badge badge-<?= status_tone($s) ?>"><span class="dot"></span><?= e(ucfirst($s)) ?></span></button>
            </form>
          <?php endforeach ?>
        </div>
      </div>
      <?= component('row-actions', [
          'edit' => $doc['status'] !== 'paid' ? url('/documents/' . $doc['id'] . '/edit') : null,
          'delete' => $doc['status'] !== 'paid' || is_admin() ? url('/documents/' . $doc['id'] . '/delete') : null,
          'delete_label' => 'Delete ' . $doc['number'] . '?',
      ]) ?>
    <?php endif ?>
  </div>
</div>

<?php if ($doc['converted_to_id']): ?>
  <div class="callout callout-success mb-4"><?= icon('check-circle') ?><span>This quote was converted into an invoice. <a class="strong" href="<?= e(url('/documents/' . $doc['converted_to_id'])) ?>">Open invoice →</a></span></div>
<?php elseif ($doc['converted_from_id']): ?>
  <div class="callout callout-info mb-4"><?= icon('repeat') ?><span>Created from quote <a class="strong mono" href="<?= e(url('/documents/' . $doc['converted_from_id'])) ?>"><?= e($doc['converted_from_number']) ?></a>.</span></div>
<?php endif ?>

<div class="grid" style="grid-template-columns:minmax(0,1fr) 280px;align-items:start">
  <?= partial('documents/paper', ['doc' => $doc, 'items' => $items]) ?>
  <aside class="card">
    <div class="card-head"><h3>Summary</h3></div>
    <div class="card-body kv">
      <div class="kv-item"><?= icon('building') ?><div><div class="kv-label">Client</div><div class="kv-value"><?= $doc['company_id'] ? '<a href="' . e(url('/companies/' . $doc['company_id'])) . '">' . e($doc['company_name']) . '</a>' : '—' ?></div></div></div>
      <?php if ($doc['lead_id']): ?><div class="kv-item"><?= icon('target') ?><div><div class="kv-label">Deal</div><div class="kv-value"><a href="<?= e(url('/leads/' . $doc['lead_id'])) ?>"><?= e($doc['lead_title']) ?></a></div></div></div><?php endif ?>
      <div class="kv-item"><?= icon('user') ?><div><div class="kv-label">Created by</div><div class="kv-value"><?= e($doc['creator_name'] ?? '—') ?> · <?= e(fmt_date($doc['created_at'])) ?></div></div></div>
      <?php if ($doc['paid_at']): ?><div class="kv-item"><?= icon('check-circle') ?><div><div class="kv-label">Paid</div><div class="kv-value"><?= e(fmt_datetime($doc['paid_at'])) ?></div></div></div><?php endif ?>
      <div class="kv-item"><?= icon('hash') ?><div><div class="kv-label">Line items</div><div class="kv-value"><?= count($items) ?></div></div></div>
    </div>
  </aside>
</div>
