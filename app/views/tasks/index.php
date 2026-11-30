<?php /** @var string $view @var array $groups, $counts, $users @var string $assignee */
$tabs = ['mine' => ['My tasks', 'user'], 'overdue' => ['Overdue', 'alert-circle'], 'upcoming' => ['Upcoming', 'calendar'], 'all' => ['All open', 'layers'], 'done' => ['Completed', 'check-circle']];
$tones = ['Overdue' => 'danger', 'Today' => 'warning', 'Tomorrow' => 'info', 'This week' => 'accent', 'Later' => 'muted', 'Completed' => 'success'];
?>
<div class="page-head">
  <div><h1>Tasks</h1><p>Follow-ups and reminders. Overdue tasks trigger an email to the assignee.</p></div>
  <div class="page-actions"><a class="btn btn-primary" href="<?= e(url('/tasks/create')) ?>"><?= icon('plus') ?>New task</a></div>
</div>

<div class="card">
  <div class="row-between" style="padding:0 var(--sp-4);border-bottom:1px solid var(--border);flex-wrap:wrap">
    <nav class="tabs" style="border:0" aria-label="Task views">
      <?php foreach ($tabs as $k => [$label, $ic]): ?>
        <a class="tab <?= $view === $k ? 'is-active' : '' ?>" href="<?= e(url('/tasks', ['view' => $k, 'assignee' => $assignee])) ?>"><?= icon($ic, 'icon-sm') ?><?= $label ?> <span class="count"><?= (int) $counts[$k] ?></span></a>
      <?php endforeach ?>
    </nav>
    <?php if ($view !== 'mine'): ?>
    <form method="get" data-autosubmit style="width:200px;padding:8px 0">
      <input type="hidden" name="view" value="<?= e($view) ?>">
      <?= component('select', ['name' => 'assignee', 'bare' => true, 'size' => 'sm', 'placeholder' => 'Anyone', 'value' => $assignee, 'options' => $users, 'clearable' => true]) ?>
    </form>
    <?php endif ?>
  </div>

  <?php if (!$groups): ?>
    <?= component('empty', ['icon' => 'check-circle', 'title' => $view === 'done' ? 'Nothing completed yet' : 'Nothing to do here', 'text' => $view === 'overdue' ? 'No overdue follow-ups — great job.' : 'Create a task to remind yourself to follow up.', 'action_url' => url('/tasks/create'), 'action_label' => 'New task']) ?>
  <?php else: foreach ($groups as $group => $tasks): ?>
    <div class="task-group-head"><span class="badge badge-<?= $tones[$group] ?? 'muted' ?>"><?= e($group) ?></span><span class="xs subtle"><?= count($tasks) ?> task<?= count($tasks) > 1 ? 's' : '' ?></span></div>
    <ul class="task-list">
      <?php foreach ($tasks as $t) echo partial('partials/task-item', ['task' => $t, 'showAssignee' => $view !== 'mine']); ?>
    </ul>
  <?php endforeach; endif ?>
</div>
