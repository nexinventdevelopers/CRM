<?php /** @var array $users */ ?>
<div class="page-head">
  <div><h1>Users</h1><p>Team members and what they can access.</p></div>
  <div class="page-actions"><a class="btn btn-primary" href="<?= e(url('/users/create')) ?>"><?= icon('user-plus') ?>Add user</a></div>
</div>
<div class="callout callout-info mb-4"><?= icon('shield') ?><span><strong>Admins</strong> manage users, settings and automation, and can edit every record. <strong>Staff</strong> can view everything but only edit records they own.</span></div>
<div class="card">
  <div class="table-wrap">
    <table class="table table-responsive">
      <thead><tr><th>Name</th><th>Role</th><th>Status</th><th class="text-right">Open deals</th><th class="text-right">Open tasks</th><th>Last sign-in</th><th class="col-actions"><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): $protected = \App\Controllers\UserController::isProtected((int) $u['id']); $self = (int) $u['id'] === auth_user()['id']; ?>
        <tr>
          <td><div class="cell-main"><?= component('avatar', ['name' => $u['name']]) ?><div><span class="strong"><?= e($u['name']) ?></span><?= $self ? ' <span class="badge badge-muted">You</span>' : '' ?><div class="cell-sub"><?= e($u['email']) ?></div></div></div></td>
          <td data-label="Role"><span class="badge <?= $u['role'] === 'admin' ? 'badge-accent' : 'badge-outline' ?>"><?= $u['role'] === 'admin' ? icon('shield', 'icon-sm') : '' ?><?= e(ucfirst($u['role'])) ?></span></td>
          <td data-label="Status"><span class="badge badge-<?= $u['is_active'] ? 'success' : 'muted' ?>"><span class="dot"></span><?= $u['is_active'] ? 'Active' : 'Deactivated' ?></span></td>
          <td data-label="Open deals" class="text-right num"><?= (int) $u['open_deals'] ?></td>
          <td data-label="Open tasks" class="text-right num"><?= (int) $u['open_tasks'] ?></td>
          <td data-label="Last sign-in" class="small muted"><?= $u['last_login_at'] ? e(time_ago($u['last_login_at'])) : 'Never' ?></td>
          <td class="col-actions">
            <?php
              $extra = '';
              if (!$self && !$protected) {
                  $extra = '<form method="post" action="' . e(url('/users/' . $u['id'] . '/toggle')) . '">' . csrf_field()
                      . '<button class="dropdown-item" role="menuitem" type="submit">' . icon($u['is_active'] ? 'lock' : 'check-circle') . ($u['is_active'] ? 'Deactivate' : 'Reactivate') . '</button></form>';
              }
            ?>
            <?= component('row-actions', ['edit' => url('/users/' . $u['id'] . '/edit'), 'extra' => $extra]) ?>
          </td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table>
  </div>
</div>
