<?php /** @var array $s */ ?>
<div class="page-head"><div><h1>Settings</h1><p>Workspace details used on quotes, invoices and emails.</p></div></div>

<?php $logo = company_logo_url(); $uploaded = (bool) setting('company_logo'); ?>
<div class="card mb-4">
  <div class="card-body">
    <div class="form-section" style="padding:0">
      <div class="form-section-head"><h3>Logo</h3><p>Shown on quotes, invoices and reminder emails. PNG, JPG or WebP, up to 512 KB. A transparent PNG about 400 × 120 px works best.</p></div>
      <div class="logo-setting">
        <div class="logo-preview<?= $logo ? '' : ' is-empty' ?>">
          <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="Current logo"><?php else: ?><span class="brand-mark">N</span><span class="xs subtle">Default mark</span><?php endif ?>
        </div>
        <form method="post" action="<?= e(url('/settings/logo')) ?>" enctype="multipart/form-data" class="grow" data-logo-form>
          <?= csrf_field() ?>
          <label class="dropzone" data-dropzone>
            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="sr-only" data-logo-input>
            <span class="dropzone-icon"><?= icon('arrow-up') ?></span>
            <span><strong><?= $logo ? 'Replace logo' : 'Upload your logo' ?></strong> — drop an image here or <span class="link">browse</span></span>
            <span class="xs subtle">PNG, JPG or WebP · max 512 KB</span>
          </label>
        </form>
        <?php if ($uploaded): ?>
          <form method="post" action="<?= e(url('/settings/logo/delete')) ?>" data-confirm="Quotes, invoices and emails will go back to the default mark." data-confirm-title="Remove logo?" data-confirm-button="Remove">
            <?= csrf_field() ?><button class="btn btn-danger-ghost btn-sm" type="submit"><?= icon('trash') ?>Remove</button>
          </form>
        <?php endif ?>
      </div>
    </div>
  </div>
</div>

<form method="post" action="<?= e(url('/settings')) ?>" class="card" novalidate>
  <?= csrf_field() ?>
  <div class="card-body">
    <div class="form-section">
      <div class="form-section-head"><h3>Business profile</h3><p>Printed on every quote and invoice.</p></div>
      <div class="form-grid">
        <?= component('input', ['name' => 'company_name', 'label' => 'Business name', 'value' => $s['company_name'], 'required' => true, 'span' => true]) ?>
        <?= component('input', ['name' => 'company_email', 'label' => 'Email', 'type' => 'email', 'icon' => 'mail', 'value' => $s['company_email']]) ?>
        <?= component('input', ['name' => 'company_phone', 'label' => 'Phone', 'type' => 'tel', 'icon' => 'phone', 'value' => $s['company_phone']]) ?>
        <?= component('input', ['name' => 'company_address', 'label' => 'Address', 'icon' => 'map-pin', 'value' => $s['company_address'], 'span' => true]) ?>
      </div>
    </div>
    <div class="form-section">
      <div class="form-section-head"><h3>Billing</h3><p>Defaults for new quotes and invoices.</p></div>
      <div class="form-grid">
        <?= component('select', ['name' => 'currency', 'label' => 'Currency', 'value' => $s['currency'], 'options' => ['KES' => ['label' => 'KES — Kenyan shilling', 'meta' => 'KSh'], 'UGX' => 'UGX — Ugandan shilling', 'TZS' => 'TZS — Tanzanian shilling', 'RWF' => 'RWF — Rwandan franc', 'USD' => 'USD — US dollar', 'EUR' => 'EUR — Euro', 'GBP' => 'GBP — British pound']]) ?>
        <?= component('input', ['name' => 'default_tax_rate', 'label' => 'Default VAT rate', 'type' => 'number', 'step' => '0.01', 'min' => 0, 'max' => 100, 'suffix' => '%', 'value' => $s['default_tax_rate'], 'help' => 'Kenya standard VAT is 16%.']) ?>
        <?= component('input', ['name' => 'quote_prefix', 'label' => 'Quote number prefix', 'value' => $s['quote_prefix'], 'maxlength' => 6, 'help' => 'e.g. QT → QT-' . date('Y') . '-0001']) ?>
        <?= component('input', ['name' => 'invoice_prefix', 'label' => 'Invoice number prefix', 'value' => $s['invoice_prefix'], 'maxlength' => 6, 'help' => 'e.g. INV → INV-' . date('Y') . '-0001']) ?>
      </div>
    </div>
    <div class="form-section">
      <div class="form-section-head"><h3>Automation</h3><p>Controls the hourly reminder job.</p></div>
      <div>
        <div class="setting-row">
          <?= component('switch', ['name' => 'reminders_enabled', 'checked' => $s['reminders_enabled'] === '1', 'label' => 'Overdue task reminders', 'desc' => 'Email assignees once when a task passes its due time.']) ?>
          <a class="btn btn-ghost btn-sm" href="<?= e(url('/automation')) ?>">Open automation<?= icon('arrow-right') ?></a>
        </div>
        <div class="setting-row">
          <div class="switch-label">Mail driver <small>Set in <span class="mono">app/config/config.php</span> — never stored in the database.</small></div>
          <span class="badge badge-info"><?= e(config('mail.driver', 'log')) ?></span>
        </div>
      </div>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit"><?= icon('check') ?>Save settings</button></div>
  </div>
</form>

<script type="module">
  // Custom file picker: click to browse or drag & drop; uploads as soon as a file is chosen.
  const form = document.querySelector('[data-logo-form]');
  const input = form.querySelector('[data-logo-input]');
  const zone = form.querySelector('[data-dropzone]');
  const send = () => { if (input.files.length) { zone.classList.add('is-uploading'); form.submit(); } };
  input.addEventListener('change', send);
  ['dragenter', 'dragover'].forEach((t) => zone.addEventListener(t, (e) => { e.preventDefault(); zone.classList.add('is-over'); }));
  ['dragleave', 'drop'].forEach((t) => zone.addEventListener(t, () => zone.classList.remove('is-over')));
  zone.addEventListener('drop', (e) => { e.preventDefault(); input.files = e.dataTransfer.files; send(); });
</script>
