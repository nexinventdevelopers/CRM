<?php /** @var array $task, $users, $contacts, $leads */
$editing = !empty($task['id']);
$action = $editing ? url('/tasks/' . $task['id']) : url('/tasks');
?>
<div class="breadcrumb"><a href="<?= e(url('/tasks')) ?>">Tasks</a><?= icon('chevron-right') ?><span><?= $editing ? 'Edit' : 'New' ?></span></div>
<div class="page-head"><div><h1><?= $editing ? 'Edit task' : 'New task' ?></h1><p>If it isn’t done by the due time, the assignee gets an email reminder.</p></div></div>

<form method="post" action="<?= e($action) ?>" class="card" novalidate style="max-width:880px">
  <?= csrf_field() ?>
  <div class="card-body">
    <div class="form-grid">
      <?= component('input', ['name' => 'title', 'label' => 'What needs to happen?', 'value' => $task['title'] ?? '', 'required' => true, 'maxlength' => 150, 'span' => true, 'placeholder' => 'e.g. Call to follow up on proposal', 'autofocus' => !$editing]) ?>
      <?= component('date', ['name' => 'due_at', 'label' => 'Due', 'time' => true, 'required' => true, 'value' => $task['due_at'] ?? '']) ?>
      <?= component('select', ['name' => 'assigned_to', 'label' => 'Assign to', 'value' => $task['assigned_to'] ?? '', 'options' => $users, 'required' => true]) ?>
      <?= component('radio-group', ['name' => 'priority', 'label' => 'Priority', 'variant' => 'segmented', 'block' => true, 'span' => true, 'value' => $task['priority'] ?? 'medium',
          'options' => ['low' => ['label' => 'Low', 'tone' => 'neutral'], 'medium' => ['label' => 'Medium', 'tone' => 'warning'], 'high' => ['label' => 'High', 'tone' => 'danger']]]) ?>
      <?= component('select', ['name' => 'lead_id', 'label' => 'Related deal', 'value' => $task['lead_id'] ?? '', 'placeholder' => 'None', 'options' => $leads, 'searchable' => true, 'clearable' => true, 'optional' => true]) ?>
      <?= component('select', ['name' => 'contact_id', 'label' => 'Related contact', 'value' => $task['contact_id'] ?? '', 'placeholder' => 'None', 'options' => $contacts, 'searchable' => true, 'clearable' => true, 'optional' => true]) ?>
      <?= component('textarea', ['name' => 'description', 'label' => 'Notes', 'value' => $task['description'] ?? '', 'rows' => 4, 'maxlength' => 2000, 'counter' => true, 'span' => true, 'optional' => true]) ?>
    </div>
    <?php if ($editing && $task['reminder_sent_at']): ?>
      <div class="callout callout-info mt-4"><?= icon('mail') ?><span>A reminder was emailed on <?= e(fmt_datetime($task['reminder_sent_at'])) ?>. Moving the due date into the future re-arms the reminder.</span></div>
    <?php endif ?>
    <div class="form-actions">
      <a class="btn btn-ghost" href="<?= e(url('/tasks')) ?>">Cancel</a>
      <button class="btn btn-primary" type="submit"><?= icon('check') ?><?= $editing ? 'Save changes' : 'Create task' ?></button>
    </div>
  </div>
</form>
