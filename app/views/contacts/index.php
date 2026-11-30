<?php /** @var array $result, $filters, $companies */ ?>
<div class="page-head">
  <div><h1>Contacts</h1><p>Everyone you talk to, and when you last spoke.</p></div>
  <div class="page-actions"><a class="btn btn-primary" href="<?= e(url('/contacts/create')) ?>"><?= icon('user-plus') ?>New contact</a></div>
</div>

<div class="card">
  <form class="toolbar" method="get" data-autosubmit>
    <div class="input-wrap"><?= icon('search') ?><input class="input" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search name, email, phone…" aria-label="Search contacts"></div>
    <?= component('select', ['name' => 'company', 'bare' => true, 'placeholder' => 'All companies', 'value' => $filters['company'], 'options' => $companies, 'searchable' => true, 'clearable' => true]) ?>
    <?= component('select', ['name' => 'owner', 'bare' => true, 'placeholder' => 'All owners', 'value' => $filters['owner'], 'options' => ['mine' => 'Owned by me'], 'clearable' => true]) ?>
    <?= component('select', ['name' => 'sort', 'bare' => true, 'value' => $filters['sort'], 'options' => ['name' => 'Sort: Name A–Z', 'newest' => 'Sort: Newest', 'activity' => 'Sort: Recent activity']]) ?>
    <span class="toolbar-count"><?= (int) $result['total'] ?> contacts</span>
  </form>

  <div class="toolbar" id="bulk-bar" hidden style="background:var(--accent-soft)">
    <span class="small strong"><span data-selected-count>0</span> selected</span>
    <span class="small muted">Bulk actions are disabled in this demo.</span>
  </div>

  <?php if ($result['items']): ?>
  <div class="table-wrap">
    <table class="table table-responsive">
      <thead><tr>
        <th class="col-check"><input type="checkbox" class="check-input" data-select-all="#bulk-bar" aria-label="Select all"></th>
        <th>Name</th><th>Company</th><th>Email</th><th>Phone</th><th>Last contacted</th><th class="col-actions"><span class="sr-only">Actions</span></th>
      </tr></thead>
      <tbody>
      <?php foreach ($result['items'] as $c): $name = $c['first_name'] . ' ' . $c['last_name']; ?>
        <tr>
          <td class="col-check"><input type="checkbox" class="check-input" aria-label="Select <?= e($name) ?>"></td>
          <td>
            <div class="cell-main">
              <?= component('avatar', ['name' => $name]) ?>
              <div class="grow"><a href="<?= e(url('/contacts/' . $c['id'])) ?>"><?= e($name) ?></a><div class="cell-sub"><?= e($c['job_title'] ?? '') ?></div></div>
            </div>
          </td>
          <td data-label="Company"><?= $c['company_name'] ? '<a class="link-plain" href="' . e(url('/companies/' . $c['company_id'])) . '">' . e($c['company_name']) . '</a>' : '<span class="subtle">—</span>' ?></td>
          <td data-label="Email" class="small"><?= $c['email'] ? '<a href="mailto:' . e($c['email']) . '">' . e($c['email']) . '</a>' : '—' ?></td>
          <td data-label="Phone" class="small muted nowrap"><?= e($c['phone'] ?? '—') ?></td>
          <td data-label="Last contacted" class="small muted nowrap"><?= $c['last_interaction'] ? e(time_ago($c['last_interaction'])) : '<span class="badge badge-muted">Never</span>' ?></td>
          <td class="col-actions"><?= component('row-actions', [
              'view' => url('/contacts/' . $c['id']),
              'edit' => can_modify($c['owner_id']) ? url('/contacts/' . $c['id'] . '/edit') : null,
              'delete' => can_modify($c['owner_id']) ? url('/contacts/' . $c['id'] . '/delete') : null,
              'delete_label' => 'Delete ' . $name . '?',
              'confirm' => 'Their interaction history will also be removed.',
          ]) ?></td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table>
  </div>
  <?= component('pagination', $result) ?>
  <?php else: ?>
    <?= component('empty', ['icon' => 'users', 'title' => 'No contacts found', 'text' => 'Try a different search or add someone new.', 'action_url' => url('/contacts/create'), 'action_label' => 'New contact']) ?>
  <?php endif ?>
</div>
