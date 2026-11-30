<?php
/**
 * "Log interaction" modal. @var array $link  e.g. ['contact_id' => 3, 'company_id' => 1, 'lead_id' => null]
 * @var array|null $contactOptions  optional contact picker (company / lead pages)
 */
?>
<dialog class="modal" id="log-interaction" aria-labelledby="log-interaction-title">
  <form method="post" action="<?= e(url('/interactions')) ?>" novalidate>
    <?= csrf_field() ?>
    <?php foreach ($link as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach ?>
    <div class="modal-head">
      <div><h2 id="log-interaction-title">Log an interaction</h2><p>Record a call, meeting, email or note.</p></div>
      <button type="button" class="btn btn-ghost btn-icon" data-modal-close aria-label="Close"><?= icon('x') ?></button>
    </div>
    <div class="modal-body stack">
      <?= component('radio-group', ['name' => 'type', 'variant' => 'segmented', 'block' => true, 'value' => 'call', 'options' => array_map(fn($t) => ['label' => $t['label'], 'icon' => $t['icon']], \App\Models\Interaction::TYPES)]) ?>
      <?= component('input', ['name' => 'subject', 'label' => 'Subject', 'required' => true, 'maxlength' => 150, 'placeholder' => 'e.g. Discovery call with the MD']) ?>
      <?php if (!empty($contactOptions)): ?>
        <?= component('select', ['name' => 'contact_id', 'label' => 'Contact', 'placeholder' => 'Select a contact', 'options' => $contactOptions, 'clearable' => true, 'value' => $link['contact_id'] ?? '']) ?>
      <?php endif ?>
      <div class="form-grid">
        <?= component('date', ['name' => 'occurred_at', 'label' => 'When', 'time' => true, 'required' => true, 'value' => date('Y-m-d H:') . (date('i') < 30 ? '00' : '30')]) ?>
        <?= component('input', ['name' => 'duration_minutes', 'label' => 'Duration', 'type' => 'number', 'min' => 0, 'max' => 600, 'suffix' => 'min', 'optional' => true, 'inputmode' => 'numeric']) ?>
      </div>
      <?= component('textarea', ['name' => 'body', 'label' => 'Notes', 'rows' => 4, 'maxlength' => 2000, 'counter' => true, 'placeholder' => 'What was discussed? Any next steps?']) ?>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn" data-modal-close>Cancel</button>
      <button type="submit" class="btn btn-primary"><?= icon('check') ?>Save interaction</button>
    </div>
  </form>
</dialog>
