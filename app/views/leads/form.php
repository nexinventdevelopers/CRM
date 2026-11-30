<?php /** @var array $lead, $companies, $contacts, $stages, $users */
use App\Controllers\LeadController;
$editing = !empty($lead['id']);
$action = $editing ? url('/leads/' . $lead['id']) : url('/leads');
$sourceIcons = ['website' => 'globe', 'referral' => 'users', 'social' => 'message', 'cold_call' => 'phone', 'event' => 'calendar', 'other' => 'tag'];
$sourceOptions = [];
foreach (LeadController::SOURCES as $k => $v) $sourceOptions[$k] = ['label' => $v, 'icon' => $sourceIcons[$k]];
?>
<div class="breadcrumb"><a href="<?= e(url('/leads')) ?>">Pipeline</a><?= icon('chevron-right') ?><span><?= $editing ? e($lead['title']) : 'New deal' ?></span></div>
<div class="page-head"><div><h1><?= $editing ? 'Edit deal' : 'New deal' ?></h1><p>A sales opportunity moving through your pipeline.</p></div></div>

<form method="post" action="<?= e($action) ?>" class="card" novalidate>
  <?= csrf_field() ?>
  <div class="card-body">
    <div class="form-section">
      <div class="form-section-head"><h3>Deal</h3><p>What are you selling, and to whom?</p></div>
      <div class="form-grid">
        <?= component('input', ['name' => 'title', 'label' => 'Deal name', 'value' => $lead['title'] ?? '', 'required' => true, 'maxlength' => 150, 'span' => true, 'placeholder' => 'e.g. Website redesign – Savannah Logistics', 'autofocus' => !$editing]) ?>
        <?= component('select', ['name' => 'company_id', 'label' => 'Company', 'value' => $lead['company_id'] ?? '', 'placeholder' => 'Select company', 'options' => $companies, 'searchable' => true, 'clearable' => true]) ?>
        <?= component('select', ['name' => 'contact_id', 'label' => 'Main contact', 'value' => $lead['contact_id'] ?? '', 'placeholder' => 'Select contact', 'options' => $contacts, 'searchable' => true, 'clearable' => true, 'help' => 'The company is filled in from the contact if left empty.']) ?>
        <?= component('input', ['name' => 'value', 'label' => 'Deal value', 'type' => 'number', 'min' => 0, 'step' => '0.01', 'prefix' => setting('currency', 'KES'), 'value' => $lead['value'] ?? '', 'required' => true, 'inputmode' => 'decimal', 'placeholder' => '0']) ?>
        <?= component('date', ['name' => 'expected_close_date', 'label' => 'Expected close', 'value' => $lead['expected_close_date'] ?? '', 'optional' => true]) ?>
      </div>
    </div>
    <div class="form-section">
      <div class="form-section-head"><h3>Stage &amp; source</h3><p>Where the deal is now and how it found you.</p></div>
      <div class="stack">
        <div class="form-grid">
          <?= component('select', ['name' => 'stage_id', 'label' => 'Stage', 'value' => $lead['stage_id'] ?? 1, 'options' => $stages, 'required' => true]) ?>
          <?php if (is_admin()): ?><?= component('select', ['name' => 'owner_id', 'label' => 'Owner', 'value' => $lead['owner_id'] ?? '', 'options' => $users]) ?><?php endif ?>
        </div>
        <?= component('radio-group', ['name' => 'source', 'label' => 'Lead source', 'variant' => 'cards', 'compact' => true, 'value' => $lead['source'] ?? 'other',
            'options' => $sourceOptions]) ?>
        <?php if ($editing): ?><?= component('input', ['name' => 'lost_reason', 'label' => 'Lost reason', 'value' => $lead['lost_reason'] ?? '', 'optional' => true, 'maxlength' => 255, 'help' => 'Only shown when the deal is in the Lost stage.']) ?><?php endif ?>
      </div>
    </div>
    <div class="form-actions">
      <a class="btn btn-ghost" href="<?= e($editing ? url('/leads/' . $lead['id']) : url('/leads')) ?>">Cancel</a>
      <button class="btn btn-primary" type="submit"><?= icon('check') ?><?= $editing ? 'Save changes' : 'Create deal' ?></button>
    </div>
  </div>
</form>
