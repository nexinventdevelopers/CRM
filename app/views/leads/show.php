<?php /** @var array $lead, $stages, $interactions, $tasks, $documents */
$openTasks = array_filter($tasks, fn($t) => $t['status'] === 'open');
$current = array_search((int) $lead['stage_id'], array_map('intval', array_column($stages, 'id')), true);
$canEdit = can_modify($lead['owner_id']);
?>
<div class="breadcrumb"><a href="<?= e(url('/leads')) ?>">Pipeline</a><?= icon('chevron-right') ?><span><?= e(str_limit($lead['title'], 60)) ?></span></div>

<div class="page-head">
  <div>
    <div class="row-sm mb-2"><span class="badge stage-pill" style="--stage: <?= e($lead['color']) ?>"><span class="dot"></span><?= e($lead['stage']) ?></span>
      <?php if ($lead['lost_reason']): ?><span class="badge badge-danger"><?= e($lead['lost_reason']) ?></span><?php endif ?></div>
    <h1><?= e($lead['title']) ?></h1>
    <p><?= e(money($lead['value'])) ?><?= $lead['company_name'] ? ' · ' . e($lead['company_name']) : '' ?></p>
  </div>
  <div class="page-actions">
    <a class="btn" href="<?= e(url('/documents/create', ['type' => 'quote', 'lead_id' => $lead['id']])) ?>"><?= icon('file-text') ?>Create quote</a>
    <button class="btn btn-primary" data-modal-open="log-interaction"><?= icon('plus') ?>Log activity</button>
    <?php if ($canEdit): ?><?= component('row-actions', ['edit' => url('/leads/' . $lead['id'] . '/edit'), 'delete' => url('/leads/' . $lead['id'] . '/delete'), 'delete_label' => 'Delete this deal?', 'confirm' => 'Tasks and interactions linked to it will be kept.']) ?><?php endif ?>
  </div>
</div>

<div class="card mb-4">
  <div class="stepper" role="list" aria-label="Deal stage">
    <?php foreach ($stages as $i => $s): $state = $i < $current ? 'is-done' : ($i === $current ? 'is-current' : ''); ?>
      <?php if ($canEdit && $i !== $current): ?>
        <button type="button" class="step <?= $state ?>" style="--stage: <?= e($s['color']) ?>" role="listitem" data-move-stage="<?= (int) $s['id'] ?>" data-lost="<?= (int) ($s['is_closed'] && !$s['is_won']) ?>"><span class="step-dot"><?= $i < $current ? icon('check') : $i + 1 ?></span><?= e($s['name']) ?></button>
      <?php else: ?>
        <span class="step <?= $state ?>" style="--stage: <?= e($s['color']) ?>" role="listitem" <?= $i === $current ? 'aria-current="step"' : '' ?>><span class="step-dot"><?= $i < $current ? icon('check') : $i + 1 ?></span><?= e($s['name']) ?></span>
      <?php endif ?>
    <?php endforeach ?>
  </div>
</div>

<div class="detail">
  <aside class="card">
    <div class="card-head"><h3>Details</h3></div>
    <div class="card-body kv">
      <div class="kv-item"><?= icon('wallet') ?><div><div class="kv-label">Value</div><div class="kv-value strong num"><?= e(money($lead['value'], null, true)) ?></div></div></div>
      <div class="kv-item"><?= icon('building') ?><div><div class="kv-label">Company</div><div class="kv-value"><?= $lead['company_id'] ? '<a href="' . e(url('/companies/' . $lead['company_id'])) . '">' . e($lead['company_name']) . '</a>' : '—' ?></div></div></div>
      <div class="kv-item"><?= icon('user') ?><div><div class="kv-label">Contact</div><div class="kv-value"><?= $lead['contact_id'] ? '<a href="' . e(url('/contacts/' . $lead['contact_id'])) . '">' . e($lead['contact_name']) . '</a>' : '—' ?></div></div></div>
      <div class="kv-item"><?= icon('calendar') ?><div><div class="kv-label"><?= $lead['is_closed'] ? 'Closed' : 'Expected close' ?></div><div class="kv-value"><?= e(fmt_date($lead['is_closed'] ? $lead['closed_at'] : $lead['expected_close_date'])) ?></div></div></div>
      <div class="kv-item"><?= icon('tag') ?><div><div class="kv-label">Source</div><div class="kv-value"><?= e(\App\Controllers\LeadController::SOURCES[$lead['source']] ?? $lead['source']) ?></div></div></div>
      <div class="kv-item"><?= icon('shield') ?><div><div class="kv-label">Owner</div><div class="kv-value"><?= e($lead['owner_name'] ?? 'Unassigned') ?></div></div></div>
      <div class="kv-item"><?= icon('clock') ?><div><div class="kv-label">Created</div><div class="kv-value"><?= e(fmt_date($lead['created_at'])) ?> · <?= e(time_ago($lead['created_at'])) ?></div></div></div>
    </div>
  </aside>

  <div class="card" data-tabs>
    <div class="tabs" role="tablist">
      <button class="tab" role="tab" aria-controls="tab-activity" aria-selected="true"><?= icon('activity', 'icon-sm') ?>Activity <span class="count"><?= count($interactions) ?></span></button>
      <button class="tab" role="tab" aria-controls="tab-tasks"><?= icon('check-square', 'icon-sm') ?>Tasks <span class="count"><?= count($openTasks) ?></span></button>
      <button class="tab" role="tab" aria-controls="tab-docs"><?= icon('file-text', 'icon-sm') ?>Quotes &amp; invoices <span class="count"><?= count($documents) ?></span></button>
    </div>
    <div class="tab-panel card-body" id="tab-activity" role="tabpanel"><?= partial('partials/timeline', ['interactions' => $interactions, 'showContact' => true, 'hideLead' => true]) ?></div>
    <div class="tab-panel" id="tab-tasks" role="tabpanel" hidden>
      <?php if ($tasks): ?><ul class="task-list"><?php foreach ($tasks as $t) echo partial('partials/task-item', ['task' => $t + ['lead_title' => null], 'showAssignee' => true]); ?></ul><?php endif ?>
      <div class="card-foot"><a class="small strong" href="<?= e(url('/tasks/create', ['lead_id' => $lead['id'], 'contact_id' => $lead['contact_id']])) ?>">+ Add a follow-up task</a></div>
    </div>
    <div class="tab-panel" id="tab-docs" role="tabpanel" hidden><?= partial('partials/documents-table', ['documents' => $documents]) ?></div>
  </div>
</div>

<?= partial('partials/lost-modal') ?>
<?= partial('partials/interaction-modal', ['link' => ['lead_id' => $lead['id'], 'contact_id' => $lead['contact_id'], 'company_id' => $lead['company_id']]]) ?>
<script type="module">
  import { api } from '<?= e(asset('js/util.js')) ?>';
  import { toast } from '<?= e(asset('js/components/toast.js')) ?>';
  import { askLostReason } from '<?= e(asset('js/components/lost-reason.js')) ?>';
  document.querySelectorAll('[data-move-stage]').forEach((b) => b.addEventListener('click', async () => {
    const data = { stage_id: b.dataset.moveStage };
    if (b.dataset.lost === '1') {
      const reason = await askLostReason();
      if (reason === null) return;
      data.lost_reason = reason;
    }
    b.classList.add('is-loading');
    try { await api('<?= e(url('/leads/' . $lead['id'] . '/move')) ?>', { method: 'POST', data }); location.reload(); }
    catch (e) { toast(e.message, 'error'); b.classList.remove('is-loading'); }
  }));
</script>
