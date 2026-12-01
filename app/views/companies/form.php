<?php /** @var array $company, $users */
$editing = !empty($company['id']);
$action = $editing ? url('/companies/' . $company['id']) : url('/companies');
$industries = array_combine(\App\Models\Company::INDUSTRIES, \App\Models\Company::INDUSTRIES);
if (!empty($company['industry']) && !isset($industries[$company['industry']])) $industries[$company['industry']] = $company['industry'];
?>
<div class="breadcrumb"><a href="<?= e(url('/companies')) ?>">Companies</a><?= icon('chevron-right') ?><span><?= $editing ? e($company['name']) : 'New' ?></span></div>
<div class="page-head"><div><h1><?= $editing ? 'Edit company' : 'New company' ?></h1><p>Basic details used across contacts, deals and invoices.</p></div></div>

<form method="post" action="<?= e($action) ?>" class="card" novalidate>
  <?= csrf_field() ?>
  <div class="card-body">
    <div class="form-section">
      <div class="form-section-head"><h3>Company</h3><p>How this organisation appears in the CRM.</p></div>
      <div class="form-grid">
        <?= component('input', ['name' => 'name', 'label' => 'Company name', 'value' => $company['name'] ?? '', 'required' => true, 'maxlength' => 150, 'span' => true, 'placeholder' => 'e.g. Savannah Logistics Ltd', 'autofocus' => !$editing]) ?>
        <?= component('select', ['name' => 'industry', 'label' => 'Industry', 'value' => $company['industry'] ?? '', 'placeholder' => 'Select industry', 'options' => $industries, 'searchable' => true, 'clearable' => true]) ?>
        <?= component('input', ['name' => 'website', 'label' => 'Website', 'type' => 'url', 'icon' => 'globe', 'value' => $company['website'] ?? '', 'placeholder' => 'https://', 'optional' => true]) ?>
      </div>
    </div>
    <div class="form-section">
      <div class="form-section-head"><h3>Contact details</h3><p>Main office phone, email and address.</p></div>
      <div class="form-grid">
        <?= component('input', ['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'icon' => 'phone', 'value' => $company['phone'] ?? '', 'placeholder' => '+254 7XX XXX XXX']) ?>
        <?= component('input', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'icon' => 'mail', 'value' => $company['email'] ?? '', 'placeholder' => 'info@company.co.ke']) ?>
        <?= component('input', ['name' => 'address', 'label' => 'Street address', 'value' => $company['address'] ?? '', 'span' => true, 'icon' => 'map-pin']) ?>
        <?= component('input', ['name' => 'city', 'label' => 'City / town', 'value' => $company['city'] ?? '']) ?>
        <?= component('select', ['name' => 'country', 'label' => 'Country', 'value' => $company['country'] ?? 'Kenya', 'options' => array_combine($c = ['Kenya', 'Uganda', 'Tanzania', 'Rwanda', 'Ethiopia', 'South Sudan', 'Other'], $c)]) ?>
      </div>
    </div>
    <?php if (is_admin()): ?>
    <div class="form-section">
      <div class="form-section-head"><h3>Ownership</h3><p>The account manager responsible for this company.</p></div>
      <div class="form-grid">
        <?= component('select', ['name' => 'owner_id', 'label' => 'Account owner', 'value' => $company['owner_id'] ?? '', 'options' => $users]) ?>
      </div>
    </div>
    <?php endif ?>
    <div class="form-actions">
      <a class="btn btn-ghost" href="<?= e($editing ? url('/companies/' . $company['id']) : url('/companies')) ?>">Cancel</a>
      <button class="btn btn-primary" type="submit"><?= icon('check') ?><?= $editing ? 'Save changes' : 'Create company' ?></button>
    </div>
  </div>
</form>
