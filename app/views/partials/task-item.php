<?php
/** One task row. @var array $task  @var bool $showAssignee */
$done = $task['status'] === 'done';
$due = due_label($task['due_at'], $task['status']);
$canEdit = can_modify($task['assigned_to']) || can_modify($task['created_by']);
?>
<li class="task<?= $done ? ' is-done' : '' ?>">
  <input type="checkbox" class="check-input" aria-label="Mark “<?= e($task['title']) ?>” as done"
         data-task-toggle="<?= e(url('/tasks/' . $task['id'] . '/toggle')) ?>"<?= $done ? ' checked' : '' ?><?= $canEdit ? '' : ' disabled' ?>>
  <div class="grow">
    <div class="task-title"><?= e($task['title']) ?></div>
    <div class="task-meta">
      <span class="badge badge-<?= e($due['tone'] === 'muted' ? 'muted' : $due['tone']) ?>"><?= icon('clock', 'icon-sm') ?><?= e($due['label']) ?></span>
      <span class="badge badge-<?= priority_tone($task['priority']) ?>"><span class="dot"></span><?= e(ucfirst($task['priority'])) ?></span>
      <?php if (!empty($task['lead_title'])): ?><a class="row-sm" style="gap:4px" href="<?= e(url('/leads/' . $task['lead_id'])) ?>"><?= icon('target', 'icon-sm') ?><?= e(str_limit($task['lead_title'], 40)) ?></a><?php endif ?>
      <?php if (!empty($showAssignee) && !empty($task['assignee_name'])): ?><span class="row-sm"><?= component('avatar', ['name' => $task['assignee_name'], 'size' => 'sm']) ?><?= e($task['assignee_name']) ?></span><?php endif ?>
      <?php if (!empty($task['reminder_sent_at'])): ?><span data-tooltip="Reminder emailed <?= e(fmt_datetime($task['reminder_sent_at'])) ?>"><?= icon('mail', 'icon-sm') ?></span><?php endif ?>
    </div>
  </div>
  <?php if ($canEdit): ?>
    <div class="task-actions">
      <a class="btn btn-ghost btn-icon btn-sm" href="<?= e(url('/tasks/' . $task['id'] . '/edit')) ?>" aria-label="Edit task"><?= icon('edit') ?></a>
      <form method="post" action="<?= e(url('/tasks/' . $task['id'] . '/delete')) ?>" data-confirm="“<?= e($task['title']) ?>” will be removed." data-confirm-title="Delete task?">
        <?= csrf_field() ?><button class="btn btn-danger-ghost btn-icon btn-sm" aria-label="Delete task"><?= icon('trash') ?></button>
      </form>
    </div>
  <?php endif ?>
</li>
