<?php /** @var array $contact, $companies, $users */
$editing = !empty($contact['id']);
$action = $editing ? url('/contacts/' . $contact['id']) : url('/contacts');
?>
<div class="breadcrumb"><a href="<?= e(url('/contacts')) ?>">Contacts</a><?= icon('chevron-right') ?><span><?= $editing ? e($contact['first_name'] . ' ' . $contact['last_name']) : 'New' ?></span></div>
<div class="page-head"><div><h1><?= $editing ? 'Edit contact' : 'New contact' ?></h1><p>People you deal with at your client companies.</p></div></div>

<form method="post" action="<?= e($action) ?>" class="card" novalidate>
  <?= csrf_field() ?>
  <div class="card-body">
    <div class="form-section">
      <div class="form-section-head"><h3>Person</h3><p>Name and role.</p></div>
      <div class="form-grid">
        <?= component('input', ['name' => 'first_name', 'label' => 'First name', 'value' => $contact['first_name'] ?? '', 'required' => true, 'maxlength' => 80, 'autofocus' => !$editing]) ?>
        <?= component('input', ['name' => 'last_name', 'label' => 'Last name', 'value' => $contact['last_name'] ?? '', 'required' => true, 'maxlength' => 80]) ?>
        <?= component('input', ['name' => 'job_title', 'label' => 'Job title', 'value' => $contact['job_title'] ?? '', 'icon' => 'briefcase', 'placeholder' => 'e.g. Operations Manager']) ?>
        <?= component('select', ['name' => 'company_id', 'label' => 'Company', 'value' => $contact['company_id'] ?? '', 'placeholder' => 'No company', 'options' => $companies, 'searchable' => true, 'clearable' => true, 'help' => 'Search by company name.']) ?>
      </div>
    </div>
    <div class="form-section">
      <div class="form-section-head"><h3>Contact details</h3><p>How to reach them.</p></div>
      <div class="form-grid">
        <?= component('input', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'icon' => 'mail', 'value' => $contact['email'] ?? '', 'placeholder' => 'name@company.co.ke']) ?>
        <?= component('input', ['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'icon' => 'phone', 'value' => $contact['phone'] ?? '', 'placeholder' => '+254 7XX XXX XXX', 'help' => 'Include the country code.']) ?>
      </div>
    </div>
    <?php if (is_admin()): ?>
    <div class="form-section">
      <div class="form-section-head"><h3>Ownership</h3><p>Who manages this relationship.</p></div>
      <div class="form-grid"><?= component('select', ['name' => 'owner_id', 'label' => 'Owner', 'value' => $contact['owner_id'] ?? '', 'options' => $users]) ?></div>
    </div>
    <?php endif ?>
    <div class="form-actions">
      <a class="btn btn-ghost" href="<?= e($editing ? url('/contacts/' . $contact['id']) : url('/contacts')) ?>">Cancel</a>
      <button class="btn btn-primary" type="submit"><?= icon('check') ?><?= $editing ? 'Save changes' : 'Create contact' ?></button>
    </div>
  </div>
</form>
