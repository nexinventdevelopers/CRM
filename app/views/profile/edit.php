<?php /** @var array $user */ $protected = \App\Controllers\UserController::isProtected((int) $user['id']); ?>
<div class="page-head"><div><h1>My profile</h1><p>Your name and password.</p></div></div>
<form method="post" action="<?= e(url('/profile')) ?>" class="card" novalidate style="max-width:880px">
  <?= csrf_field() ?>
  <div class="card-body">
    <div class="form-section">
      <div class="form-section-head"><h3>Account</h3><p>Signed in as <?= e($user['email']) ?> · <?= e(ucfirst($user['role'])) ?></p></div>
      <div class="form-grid">
        <?= component('input', ['name' => 'name', 'label' => 'Full name', 'value' => $user['name'], 'required' => true]) ?>
        <?= component('input', ['name' => 'email_display', 'label' => 'Email', 'value' => $user['email'], 'readonly' => true, 'icon' => 'mail', 'help' => 'Ask an admin to change your email.']) ?>
      </div>
    </div>
    <div class="form-section">
      <div class="form-section-head"><h3>Change password</h3><p><?= $protected ? 'Disabled for demo accounts.' : 'Leave blank to keep your current password.' ?></p></div>
      <div class="form-grid">
        <?= component('input', ['name' => 'current_password', 'label' => 'Current password', 'type' => 'password', 'icon' => 'lock', 'autocomplete' => 'current-password', 'disabled' => $protected]) ?>
        <?= component('input', ['name' => 'new_password', 'label' => 'New password', 'type' => 'password', 'icon' => 'lock', 'autocomplete' => 'new-password', 'help' => 'At least 8 characters.', 'disabled' => $protected]) ?>
      </div>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit"><?= icon('check') ?>Save</button></div>
  </div>
</form>
