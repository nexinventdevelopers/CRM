<?php /** @var array $contact, $interactions, $tasks, $leads, $documents */
$name = $contact['first_name'] . ' ' . $contact['last_name'];
$openTasks = array_filter($tasks, fn($t) => $t['status'] === 'open');
?>
<div class="breadcrumb"><a href="<?= e(url('/contacts')) ?>">Contacts</a><?= icon('chevron-right') ?><span><?= e($name) ?></span></div>

<div class="detail">
  <aside class="card">
    <div class="card-body profile">
      <?= component('avatar', ['name' => $name, 'size' => 'lg']) ?>
      <div>
        <h2><?= e($name) ?></h2>
        <p class="muted small"><?= e($contact['job_title'] ?? '') ?><?php if ($contact['company_name']): ?> at <a href="<?= e(url('/companies/' . $contact['company_id'])) ?>"><?= e($contact['company_name']) ?></a><?php endif ?></p>
      </div>
      <div class="row-sm wrap">
        <button class="btn btn-primary btn-sm" data-modal-open="log-interaction"><?= icon('plus') ?>Log activity</button>
        <a class="btn btn-sm" href="<?= e(url('/tasks/create', ['contact_id' => $contact['id']])) ?>"><?= icon('check-square') ?>Add task</a>
        <?php if (can_modify($contact['owner_id'])): ?>
          <?= component('row-actions', ['edit' => url('/contacts/' . $contact['id'] . '/edit'), 'delete' => url('/contacts/' . $contact['id'] . '/delete'), 'delete_label' => 'Delete ' . $name . '?', 'confirm' => 'Their interaction history will also be removed.']) ?>
        <?php endif ?>
      </div>
    </div>
    <hr style="margin:0">
    <div class="card-body kv">
      <div class="kv-item"><?= icon('mail') ?><div><div class="kv-label">Email</div><?= $contact['email'] ? '<a class="kv-value" href="mailto:' . e($contact['email']) . '">' . e($contact['email']) . '</a>' : '—' ?></div></div>
      <div class="kv-item"><?= icon('phone') ?><div><div class="kv-label">Phone</div><?= $contact['phone'] ? '<a class="kv-value" href="tel:' . e(preg_replace('/\s+/', '', $contact['phone'])) . '">' . e($contact['phone']) . '</a>' : '—' ?></div></div>
      <div class="kv-item"><?= icon('building') ?><div><div class="kv-label">Company</div><div class="kv-value"><?= e($contact['company_name'] ?? '—') ?></div></div></div>
      <div class="kv-item"><?= icon('user') ?><div><div class="kv-label">Owner</div><div class="kv-value"><?= e($contact['owner_name'] ?? 'Unassigned') ?></div></div></div>
      <div class="kv-item"><?= icon('clock') ?><div><div class="kv-label">Last contacted</div><div class="kv-value"><?= e($interactions ? time_ago($interactions[0]['occurred_at']) : 'Never') ?></div></div></div>
    </div>
  </aside>

  <div class="card" data-tabs>
    <div class="tabs" role="tablist">
      <button class="tab" role="tab" aria-controls="tab-activity" aria-selected="true"><?= icon('activity', 'icon-sm') ?>Activity <span class="count"><?= count($interactions) ?></span></button>
      <button class="tab" role="tab" aria-controls="tab-tasks"><?= icon('check-square', 'icon-sm') ?>Tasks <span class="count"><?= count($openTasks) ?></span></button>
      <button class="tab" role="tab" aria-controls="tab-deals"><?= icon('target', 'icon-sm') ?>Deals <span class="count"><?= count($leads) ?></span></button>
      <button class="tab" role="tab" aria-controls="tab-docs"><?= icon('file-text', 'icon-sm') ?>Documents <span class="count"><?= count($documents) ?></span></button>
    </div>
    <div class="tab-panel card-body" id="tab-activity" role="tabpanel"><?= partial('partials/timeline', ['interactions' => $interactions]) ?></div>
    <div class="tab-panel" id="tab-tasks" role="tabpanel" hidden>
      <?php if ($tasks): ?><ul class="task-list"><?php foreach ($tasks as $t) echo partial('partials/task-item', ['task' => $t, 'showAssignee' => true]); ?></ul>
      <?php else: ?><?= component('empty', ['icon' => 'check-square', 'title' => 'No follow-ups', 'small' => true, 'action_url' => url('/tasks/create', ['contact_id' => $contact['id']]), 'action_label' => 'Add task']) ?><?php endif ?>
    </div>
    <div class="tab-panel" id="tab-deals" role="tabpanel" hidden><?= partial('partials/deals-table', ['leads' => $leads]) ?></div>
    <div class="tab-panel" id="tab-docs" role="tabpanel" hidden><?= partial('partials/documents-table', ['documents' => $documents]) ?></div>
  </div>
</div>

<?= partial('partials/interaction-modal', ['link' => ['contact_id' => $contact['id'], 'company_id' => $contact['company_id'], 'lead_id' => '']]) ?>
