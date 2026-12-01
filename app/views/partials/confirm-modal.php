<dialog class="modal modal-sm" id="confirm-modal" aria-labelledby="confirm-title">
  <div class="modal-head">
    <span class="modal-icon is-danger"><?= icon('alert') ?></span>
    <div>
      <h2 id="confirm-title" data-confirm-title>Are you sure?</h2>
      <p data-confirm-message></p>
    </div>
  </div>
  <div class="modal-body" style="padding-top:0"></div>
  <div class="modal-foot">
    <button type="button" class="btn" data-modal-close>Cancel</button>
    <button type="button" class="btn btn-danger" data-confirm-ok>Delete</button>
  </div>
</dialog>
