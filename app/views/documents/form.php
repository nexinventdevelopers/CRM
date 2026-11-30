<?php /** @var array $doc, $items, $companies, $contacts, $leads */
$editing = !empty($doc['id']);
$type = $doc['type'];
$action = $editing ? url('/documents/' . $doc['id']) : url('/documents');
$currency = $doc['currency'] ?? setting('currency', 'KES');
// Rebuild line items from old input after a validation error
if (is_array(old('item_description'))) {
    $items = [];
    foreach (old('item_description') as $i => $d) $items[] = ['description' => $d, 'quantity' => old('item_quantity')[$i] ?? 1, 'unit_price' => old('item_price')[$i] ?? 0];
}
$itemsError = field_error('items');
?>
<div class="breadcrumb"><a href="<?= e(url('/documents', ['type' => $type])) ?>"><?= $type === 'quote' ? 'Quotes' : 'Invoices' ?></a><?= icon('chevron-right') ?><span><?= $editing ? e($doc['number']) : 'New' ?></span></div>
<div class="page-head">
  <div><h1><?= $editing ? 'Edit ' . e($doc['number']) : 'New ' . $type ?></h1><p>Totals are calculated as you type and re-checked on the server.</p></div>
</div>

<form method="post" action="<?= e($action) ?>" novalidate data-document-form data-currency="<?= e($currency) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="type" value="<?= e($type) ?>">
  <div class="stack">
    <div class="card">
      <div class="card-head"><h3>Client &amp; dates</h3><?php if ($editing): ?><span class="badge badge-<?= status_tone($doc['status']) ?>"><?= e(ucfirst($doc['status'])) ?></span><?php endif ?></div>
      <div class="card-body">
        <div class="grid-3">
          <?= component('select', ['name' => 'company_id', 'label' => 'Bill to', 'value' => $doc['company_id'] ?? '', 'placeholder' => 'Select company', 'options' => $companies, 'searchable' => true, 'required' => true]) ?>
          <?= component('select', ['name' => 'contact_id', 'label' => 'Attention', 'value' => $doc['contact_id'] ?? '', 'placeholder' => 'Select contact', 'options' => $contacts, 'searchable' => true, 'clearable' => true, 'optional' => true]) ?>
          <?= component('select', ['name' => 'lead_id', 'label' => 'Related deal', 'value' => $doc['lead_id'] ?? '', 'placeholder' => 'None', 'options' => $leads, 'searchable' => true, 'clearable' => true, 'optional' => true]) ?>
          <?= component('date', ['name' => 'issue_date', 'label' => 'Issue date', 'value' => $doc['issue_date'] ?? date('Y-m-d'), 'required' => true]) ?>
          <?= component('date', ['name' => 'due_date', 'label' => $type === 'quote' ? 'Valid until' : 'Due date', 'value' => $doc['due_date'] ?? '']) ?>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h3>Line items</h3><span class="small subtle row-sm" style="gap:4px">Drag <?= icon('grip', 'icon-sm') ?> to reorder</span></div>
      <div class="card-body">
        <?php if ($itemsError): ?><div class="callout callout-danger mb-4"><?= icon('alert-circle') ?><?= e($itemsError) ?></div><?php endif ?>
        <table class="line-items">
          <thead><tr><th></th><th>Description</th><th class="col-qty">Qty</th><th class="col-price">Unit price (<?= e($currency) ?>)</th><th class="col-total">Amount</th><th class="col-remove"></th></tr></thead>
          <tbody data-lines>
            <?php foreach ($items as $item): ?><?= partial('documents/line', ['item' => $item]) ?><?php endforeach ?>
          </tbody>
        </table>
        <button type="button" class="btn btn-secondary btn-sm mt-4" data-add-line><?= icon('plus') ?>Add line</button>

        <div class="totals">
          <div class="totals-row"><span>Subtotal</span><strong class="num" data-subtotal>—</strong></div>
          <div class="totals-row">
            <span class="row-sm">VAT
              <span class="input-group"><input class="input input-sm text-right" type="number" name="tax_rate" min="0" max="100" step="0.01" value="<?= e(old('tax_rate', $doc['tax_rate'] ?? 16)) ?>" aria-label="VAT rate" data-tax-rate><span class="input-addon">%</span></span>
            </span>
            <strong class="num" data-tax>—</strong>
          </div>
          <div class="totals-row is-grand"><span>Total</span><span class="num" data-total>—</span></div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <?= component('textarea', ['name' => 'notes', 'label' => 'Notes & payment terms', 'value' => $doc['notes'] ?? '', 'rows' => 3, 'maxlength' => 2000, 'counter' => true, 'help' => 'Shown at the bottom of the document.']) ?>
        <div class="form-actions">
          <a class="btn btn-ghost" href="<?= e($editing ? url('/documents/' . $doc['id']) : url('/documents', ['type' => $type])) ?>">Cancel</a>
          <button class="btn btn-primary" type="submit"><?= icon('check') ?><?= $editing ? 'Save changes' : 'Create ' . $type ?></button>
        </div>
      </div>
    </div>
  </div>
</form>

<template id="line-template"><?= partial('documents/line', ['item' => ['description' => '', 'quantity' => 1, 'unit_price' => '']]) ?></template>
<script defer src="<?= e(asset('vendor/sortable.min.js')) ?>"></script>
<script type="module" src="<?= e(asset('js/pages/document-editor.js')) ?>"></script>
