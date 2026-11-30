<dialog class="modal modal-sm" id="lost-modal" aria-labelledby="lost-title">
  <form method="dialog">
    <div class="modal-head">
      <span class="modal-icon is-danger"><?= icon('flag') ?></span>
      <div><h2 id="lost-title">Mark deal as lost</h2><p>Capturing why helps you win the next one.</p></div>
    </div>
    <div class="modal-body stack">
      <?= component('radio-group', ['name' => 'lost_preset', 'variant' => 'list', 'value' => 'Went with a cheaper vendor', 'options' => array_combine($r = ['Went with a cheaper vendor', 'Budget frozen', 'Project postponed', 'No response from client'], $r)]) ?>
      <?= component('input', ['name' => 'lost_other', 'label' => 'Other reason', 'optional' => true, 'maxlength' => 255, 'placeholder' => 'Type a different reason']) ?>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn" value="cancel" data-lost-cancel>Cancel</button>
      <button type="submit" class="btn btn-danger" value="ok">Mark as lost</button>
    </div>
  </form>
</dialog>
