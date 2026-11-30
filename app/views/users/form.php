<?php /** @var array $user */
$editing = !empty($user['id']);
$protected = $editing && \App\Controllers\UserController::isProtected((int) $user['id']);
$self = $editing && (int) $user['id'] === auth_user()['id'];
?>
<div class="breadcrumb"><a href="<?= e(url('/users')) ?>">Users</a><?= icon('chevron-right') ?><span><?= $editing ? e($user['name']) : 'New' ?></span></div>
<div class="page-head"><div><h1><?= $editing ? 'Edit user' : 'Add user' ?></h1><p>Give a team member access to the CRM.</p></div></div>

<?php if ($protected): ?><div class="callout callout-warning mb-4" style="max-width:880px"><?= icon('lock') ?><span>This is a <strong>demo account</strong>. Only the name can be changed so visitors can always sign in.</span></div><?php endif ?>

<form method="post" action="<?= e($editing ? url('/users/' . $user['id']) : url('/users')) ?>" class="card" novalidate style="max-width:880px">
  <?= csrf_field() ?>
  <div class="card-body stack-lg">
    <div class="form-grid">
      <?= component('input', ['name' => 'name', 'label' => 'Full name', 'value' => $user['name'] ?? '', 'required' => true, 'autofocus' => !$editing]) ?>
      <?= component('input', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'icon' => 'mail', 'value' => $user['email'] ?? '', 'required' => true, 'readonly' => $protected, 'autocomplete' => 'off']) ?>
    </div>
    <?= component('radio-group', ['name' => 'role', 'label' => 'Role', 'variant' => 'cards', 'value' => $user['role'] ?? 'staff', 'options' => [
        'staff' => ['label' => 'Staff', 'icon' => 'user', 'desc' => 'Works deals and contacts; edits only their own records.'],
        'admin' => ['label' => 'Admin', 'icon' => 'shield', 'desc' => 'Full access, including users, settings and automation.'],
    ], 'help' => $self ? 'You can’t remove your own admin role.' : null]) ?>
    <div class="form-grid">
      <?= component('input', ['name' => 'password', 'label' => $editing ? 'New password' : 'Password', 'type' => 'password', 'icon' => 'lock', 'required' => !$editing, 'optional' => $editing, 'disabled' => $protected, 'autocomplete' => 'new-password', 'help' => $editing ? 'Leave blank to keep the current password.' : 'At least 8 characters.']) ?>
      <div class="field"><span class="field-label">Access</span><?= component('switch', ['name' => 'is_active', 'checked' => (bool) ($user['is_active'] ?? 1), 'label' => 'Account active', 'desc' => 'Deactivated users can’t sign in.', 'disabled' => $protected || $self]) ?></div>
    </div>
    <div class="form-actions" style="margin-top:0">
      <a class="btn btn-ghost" href="<?= e(url('/users')) ?>">Cancel</a>
      <button class="btn btn-primary" type="submit"><?= icon('check') ?><?= $editing ? 'Save changes' : 'Create user' ?></button>
    </div>
  </div>
</form>
