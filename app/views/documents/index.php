<?php /** @var string $type @var array $result, $filters, $summary */
$isQuote = $type === 'quote';
$statuses = \App\Models\Document::STATUSES[$type];
$sum = fn(array $keys) => array_sum(array_map(fn($k) => (float) ($summary[$k]['total'] ?? 0), $keys));
$cnt = fn(array $keys) => array_sum(array_map(fn($k) => (int) ($summary[$k]['n'] ?? 0), $keys));
$cards = $isQuote
    ? [['Draft', ['draft'], 'edit', ''], ['Awaiting response', ['sent'], 'send', 'is-warning'], ['Accepted', ['accepted'], 'check-circle', 'is-success'], ['Declined', ['declined'], 'x', 'is-danger']]
    : [['Draft', ['draft'], 'edit', ''], ['Outstanding', ['sent', 'overdue'], 'clock', 'is-warning'], ['Overdue', ['overdue'], 'alert', 'is-danger'], ['Paid', ['paid'], 'check-circle', 'is-success']];
?>
<div class="page-head">
  <div><h1><?= $isQuote ? 'Quotes' : 'Invoices' ?></h1><p><?= $isQuote ? 'Proposals sent to clients. Accepted quotes convert into invoices in one click.' : 'Bills sent to clients. Unpaid invoices past their due date are flagged automatically.' ?></p></div>
  <div class="page-actions"><a class="btn btn-primary" href="<?= e(url('/documents/create', ['type' => $type])) ?>"><?= icon('plus') ?>New <?= $type ?></a></div>
</div>

<div class="grid-4 mb-4">
  <?php foreach ($cards as [$label, $keys, $ic, $tone]): ?>
    <a class="card stat link-plain" href="<?= e(url('/documents', ['type' => $type, 'status' => count($keys) === 1 ? $keys[0] : null])) ?>">
      <div class="stat-top"><span class="stat-label"><?= e($label) ?></span><span class="stat-icon <?= $tone ?>"><?= icon($ic) ?></span></div>
      <div class="stat-value" style="font-size:22px"><?= e(money_short($sum($keys))) ?></div>
      <div class="stat-foot"><?= $cnt($keys) ?> <?= $type ?><?= $cnt($keys) === 1 ? '' : 's' ?></div>
    </a>
  <?php endforeach ?>
</div>

<div class="card">
  <form class="toolbar" method="get" data-autosubmit>
    <input type="hidden" name="type" value="<?= e($type) ?>">
    <div class="input-wrap"><?= icon('search') ?><input class="input" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search number or company" aria-label="Search"></div>
    <?= component('select', ['name' => 'status', 'bare' => true, 'placeholder' => 'All statuses', 'value' => $filters['status'], 'options' => array_combine($statuses, array_map('ucfirst', $statuses)), 'clearable' => true]) ?>
    <span class="toolbar-count"><?= (int) $result['total'] ?> <?= $type ?>s</span>
  </form>
  <?php if ($result['items']): ?>
  <div class="table-wrap">
    <table class="table table-responsive">
      <thead><tr><th>Number</th><th>Client</th><th>Issued</th><th><?= $isQuote ? 'Valid until' : 'Due' ?></th><th>Status</th><th class="text-right">Amount</th><th class="col-actions"><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
      <?php foreach ($result['items'] as $d):
        $pastDue = !$isQuote && $d['status'] === 'sent' && $d['due_date'] && $d['due_date'] < date('Y-m-d'); ?>
        <tr>
          <td><a class="mono strong link-plain" href="<?= e(url('/documents/' . $d['id'])) ?>"><?= e($d['number']) ?></a></td>
          <td data-label="Client"><?= e($d['company_name'] ?? '—') ?></td>
          <td data-label="Issued" class="muted small nowrap"><?= e(fmt_date($d['issue_date'])) ?></td>
          <td data-label="<?= $isQuote ? 'Valid until' : 'Due' ?>" class="small nowrap <?= $pastDue ? 'text-danger strong' : 'muted' ?>"><?= e(fmt_date($d['due_date'])) ?></td>
          <td data-label="Status"><span class="badge badge-<?= status_tone($pastDue ? 'overdue' : $d['status']) ?>"><span class="dot"></span><?= e(ucfirst($d['status'])) ?><?= $pastDue ? ' · past due' : '' ?></span></td>
          <td data-label="Amount" class="text-right strong num nowrap"><?= e(money($d['total'], $d['currency'], true)) ?></td>
          <td class="col-actions"><?= component('row-actions', [
              'view' => url('/documents/' . $d['id']),
              'edit' => can_modify($d['created_by']) && $d['status'] !== 'paid' ? url('/documents/' . $d['id'] . '/edit') : null,
              'extra' => '<a class="dropdown-item" role="menuitem" href="' . e(url('/documents/' . $d['id'] . '/print')) . '" target="_blank">' . icon('printer') . 'Print / PDF</a>',
              'delete' => can_modify($d['created_by']) && ($d['status'] !== 'paid' || is_admin()) ? url('/documents/' . $d['id'] . '/delete') : null,
              'delete_label' => 'Delete ' . $d['number'] . '?',
          ]) ?></td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table>
  </div>
  <?= component('pagination', $result) ?>
  <?php else: ?>
    <?= component('empty', ['icon' => $isQuote ? 'file-text' : 'receipt', 'title' => 'No ' . $type . 's here', 'text' => 'Nothing matches the current filters.', 'action_url' => url('/documents/create', ['type' => $type]), 'action_label' => 'New ' . $type]) ?>
  <?php endif ?>
</div>
