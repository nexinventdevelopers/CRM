<?php
$sections = ['foundations' => 'Foundations', 'buttons' => 'Buttons', 'inputs' => 'Text inputs', 'selects' => 'Selects', 'dates' => 'Date pickers', 'choices' => 'Radios & checkboxes', 'switches' => 'Switches', 'menus' => 'Menus & overlays', 'display' => 'Data display', 'feedback' => 'Feedback'];
$swatches = [['--accent', 'Accent'], ['--success', 'Success'], ['--warning', 'Warning'], ['--danger', 'Danger'], ['--info', 'Info'], ['--text', 'Text'], ['--text-muted', 'Muted'], ['--border-strong', 'Border'], ['--surface-sunken', 'Sunken'], ['--bg', 'Background']];
$demoOptions = ['nbo' => ['label' => 'Nairobi', 'meta' => 'HQ'], 'msa' => 'Mombasa', 'ksm' => 'Kisumu', 'nak' => 'Nakuru', 'eld' => 'Eldoret', 'thk' => 'Thika', 'mks' => 'Machakos', 'nyr' => 'Nyeri', 'mru' => 'Meru', 'kit' => 'Kitale', 'mal' => 'Malindi', 'gar' => 'Garissa'];
?>
<div class="page-head">
  <div><h1>Design system</h1><p>Every component is hand-built — no Bootstrap or Tailwind. Native controls stay underneath for accessibility and no-JS fallback.</p></div>
  <div class="page-actions"><button class="btn" data-theme-toggle><?= icon('moon', 'show-light') ?><?= icon('sun', 'show-dark') ?>Toggle theme</button></div>
</div>

<div class="sg">
  <nav class="sg-nav card" aria-label="Sections">
    <?php foreach ($sections as $id => $label): ?><a href="#<?= $id ?>"><?= e($label) ?></a><?php endforeach ?>
  </nav>

  <div class="stack-lg">
    <section id="foundations" class="card"><div class="card-head"><h3>Foundations</h3><span class="small subtle">public/assets/css/tokens.css</span></div>
      <div class="card-body stack-lg">
        <div class="sg-swatches">
          <?php foreach ($swatches as [$var, $name]): ?>
            <div class="sg-swatch"><span style="background:var(<?= $var ?>)"></span><strong class="small"><?= $name ?></strong><span class="xs subtle mono"><?= $var ?></span></div>
          <?php endforeach ?>
        </div>
        <div class="stack-sm">
          <span style="font-size:var(--text-2xl);font-weight:700;letter-spacing:-.02em">Display 32 · Close more deals</span>
          <h1>Heading 24 · Pipeline overview</h1>
          <h2>Heading 20 · Deals this month</h2>
          <h3>Heading 16 · Contact details</h3>
          <p>Body 14 · Inter with tabular numbers for money: <span class="num strong">KES 1,250,000.00</span></p>
          <p class="small muted">Small 13 · Secondary text and helpers</p>
          <p class="xs subtle">Caption 12 · Timestamps and metadata</p>
        </div>
      </div>
    </section>

    <section id="buttons" class="card"><div class="card-head"><h3>Buttons</h3></div>
      <div class="card-body stack">
        <div class="row wrap">
          <button class="btn btn-primary"><?= icon('plus') ?>Primary</button>
          <button class="btn">Default</button>
          <button class="btn btn-secondary">Secondary</button>
          <button class="btn btn-ghost">Ghost</button>
          <button class="btn btn-success"><?= icon('check') ?>Success</button>
          <button class="btn btn-danger"><?= icon('trash') ?>Danger</button>
          <button class="btn btn-danger-ghost">Danger ghost</button>
        </div>
        <div class="row wrap">
          <button class="btn btn-primary btn-sm">Small</button>
          <button class="btn btn-primary">Medium</button>
          <button class="btn btn-primary btn-lg">Large</button>
          <button class="btn btn-icon" aria-label="Edit" data-tooltip="Icon button"><?= icon('edit') ?></button>
          <button class="btn btn-primary is-loading">Saving</button>
          <button class="btn" disabled>Disabled</button>
          <span class="btn-group"><button class="btn btn-sm">Day</button><button class="btn btn-sm">Week</button><button class="btn btn-sm">Month</button></span>
          <span class="kbd">Ctrl K</span>
        </div>
      </div>
    </section>

    <section id="inputs" class="card"><div class="card-head"><h3>Text inputs</h3></div>
      <div class="card-body"><div class="form-grid">
        <?= component('input', ['name' => 'sg_text', 'label' => 'Default', 'placeholder' => 'Type something…']) ?>
        <?= component('input', ['name' => 'sg_icon', 'label' => 'With icon', 'icon' => 'mail', 'placeholder' => 'you@company.co.ke', 'required' => true]) ?>
        <?= component('input', ['name' => 'sg_prefix', 'label' => 'Prefix & suffix', 'prefix' => 'KES', 'type' => 'number', 'placeholder' => '0', 'help' => 'Add-ons for units and currencies.']) ?>
        <?= component('input', ['name' => 'sg_suffix', 'label' => 'Suffix', 'suffix' => '%', 'value' => '16', 'optional' => true]) ?>
        <?= component('input', ['name' => 'sg_error', 'label' => 'Error state', 'value' => 'not-an-email', 'error' => 'Enter a valid email address.']) ?>
        <?= component('input', ['name' => 'sg_disabled', 'label' => 'Disabled', 'value' => 'Read only value', 'disabled' => true]) ?>
        <?= component('textarea', ['name' => 'sg_textarea', 'label' => 'Textarea with counter', 'maxlength' => 140, 'counter' => true, 'span' => true, 'placeholder' => 'Notes from the meeting…']) ?>
      </div></div>
    </section>

    <section id="selects" class="card"><div class="card-head"><h3>Selects</h3><span class="small subtle">Keyboard: ↑ ↓ Home End Enter Esc, type to jump</span></div>
      <div class="card-body"><div class="form-grid">
        <?= component('select', ['name' => 'sg_select', 'label' => 'Single', 'placeholder' => 'Choose a priority', 'options' => ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High']]) ?>
        <?= component('select', ['name' => 'sg_search', 'label' => 'Searchable + clearable', 'placeholder' => 'Choose a town', 'value' => 'nbo', 'options' => $demoOptions, 'searchable' => true, 'clearable' => true]) ?>
        <?= component('select', ['name' => 'sg_color', 'label' => 'With colour swatches', 'value' => '3', 'options' => \App\Models\Stage::options()]) ?>
        <?= component('select', ['name' => 'sg_group', 'label' => 'Grouped', 'grouped' => true, 'placeholder' => 'Pick a service', 'options' => ['Build' => ['web' => 'Website', 'app' => 'Mobile app', 'erp' => 'ERP integration'], 'Run' => ['host' => 'Hosting', 'seo' => 'SEO retainer']]]) ?>
        <?= component('select', ['name' => 'sg_multi[]', 'label' => 'Multi-select with chips', 'multiple' => true, 'value' => ['msa', 'ksm'], 'options' => array_slice($demoOptions, 0, 6, true), 'span' => true]) ?>
        <?= component('select', ['name' => 'sg_sm', 'label' => 'Small', 'size' => 'sm', 'value' => 'b', 'options' => ['a' => 'Option A', 'b' => 'Option B']]) ?>
        <?= component('select', ['name' => 'sg_dis', 'label' => 'Disabled', 'disabled' => true, 'value' => 'a', 'options' => ['a' => 'Not editable']]) ?>
      </div></div>
    </section>

    <section id="dates" class="card"><div class="card-head"><h3>Date pickers</h3><span class="small subtle">Arrows move days · PageUp/PageDown months · Esc closes</span></div>
      <div class="card-body"><div class="form-grid">
        <?= component('date', ['name' => 'sg_date', 'label' => 'Date', 'value' => date('Y-m-d', strtotime('+3 days'))]) ?>
        <?= component('date', ['name' => 'sg_datetime', 'label' => 'Date & time', 'time' => true, 'value' => date('Y-m-d 10:30', strtotime('+1 day')), 'required' => true]) ?>
      </div></div>
    </section>

    <section id="choices" class="card"><div class="card-head"><h3>Radios &amp; checkboxes</h3></div>
      <div class="card-body stack-lg">
        <div class="grid-2">
          <?= component('radio-group', ['name' => 'sg_radio', 'label' => 'Radio list', 'value' => 'email', 'options' => ['email' => ['label' => 'Email', 'desc' => 'Send a digest once per run'], 'sms' => ['label' => 'SMS', 'desc' => 'Requires an SMS gateway'], 'none' => 'Don’t notify']]) ?>
          <div class="field"><span class="field-label">Checkboxes</span>
            <div class="choice-list">
              <?= component('checkbox', ['name' => 'sg_c1', 'label' => 'Include VAT', 'checked' => true]) ?>
              <?= component('checkbox', ['name' => 'sg_c2', 'label' => 'Send copy to me', 'desc' => 'CC the account owner']) ?>
              <label class="choice"><input type="checkbox" class="check-input" id="sg-indeterminate"><span>Indeterminate (select-all)</span></label>
              <label class="choice"><input type="checkbox" class="check-input" disabled checked><span class="subtle">Disabled</span></label>
            </div>
          </div>
        </div>
        <?= component('radio-group', ['name' => 'sg_seg', 'label' => 'Segmented control', 'variant' => 'segmented', 'value' => 'meeting', 'options' => array_map(fn($t) => ['label' => $t['label'], 'icon' => $t['icon']], \App\Models\Interaction::TYPES)]) ?>
        <?= component('radio-group', ['name' => 'sg_prio', 'label' => 'Segmented with tones', 'variant' => 'segmented', 'value' => 'high', 'options' => ['low' => ['label' => 'Low', 'tone' => 'neutral'], 'medium' => ['label' => 'Medium', 'tone' => 'warning'], 'high' => ['label' => 'High', 'tone' => 'danger']]]) ?>
        <?= component('radio-group', ['name' => 'sg_cards', 'label' => 'Radio cards', 'variant' => 'cards', 'value' => 'invoice', 'options' => ['quote' => ['label' => 'Quote', 'icon' => 'file-text', 'desc' => 'A proposal the client can accept'], 'invoice' => ['label' => 'Invoice', 'icon' => 'receipt', 'desc' => 'A bill for work delivered']]]) ?>
      </div>
    </section>

    <section id="switches" class="card"><div class="card-head"><h3>Switches</h3></div>
      <div class="card-body">
        <div class="setting-row"><?= component('switch', ['name' => 'sg_s1', 'checked' => true, 'label' => 'Overdue reminders', 'desc' => 'Email assignees when tasks pass their due time']) ?></div>
        <div class="setting-row"><?= component('switch', ['name' => 'sg_s2', 'label' => 'Weekly summary']) ?></div>
        <div class="setting-row"><?= component('switch', ['name' => 'sg_s3', 'checked' => true, 'disabled' => true, 'label' => 'Disabled']) ?></div>
      </div>
    </section>

    <section id="menus" class="card"><div class="card-head"><h3>Menus &amp; overlays</h3></div>
      <div class="card-body row wrap">
        <div class="dropdown" data-dropdown>
          <button class="btn" data-dropdown-trigger>Actions<?= icon('chevron-down', 'icon-sm') ?></button>
          <div class="dropdown-menu align-left" role="menu">
            <div class="dropdown-label">Deal</div>
            <button class="dropdown-item" role="menuitem"><?= icon('edit') ?>Edit<span class="kbd">E</span></button>
            <button class="dropdown-item" role="menuitem"><?= icon('copy') ?>Duplicate</button>
            <button class="dropdown-item" role="menuitem"><?= icon('file-text') ?>Create quote</button>
            <div class="dropdown-divider"></div>
            <button class="dropdown-item is-danger" role="menuitem"><?= icon('trash') ?>Delete</button>
          </div>
        </div>
        <button class="btn" data-modal-open="sg-modal"><?= icon('layers') ?>Open modal</button>
        <form data-confirm="This is the shared confirm dialog used for every delete." data-confirm-title="Delete this record?" onsubmit="event.preventDefault(); if (this.dataset.confirmed) { window.CRM.toast('Confirmed — nothing was deleted.', 'info'); delete this.dataset.confirmed; }"><button class="btn btn-danger-ghost" type="submit"><?= icon('trash') ?>Confirm dialog</button></form>
        <button class="btn" type="button" onclick="CRM.toast('Deal moved to Proposal.', 'success')">Success toast</button>
        <button class="btn" type="button" onclick="CRM.toast('Could not reach the server.', 'error')">Error toast</button>
        <button class="btn" type="button" onclick="CRM.toast('3 reminders are waiting.', 'warning')">Warning toast</button>
        <span class="btn btn-ghost" data-tooltip="Tooltips are CSS-only" tabindex="0"><?= icon('info') ?>Tooltip</span>
      </div>
    </section>

    <section id="display" class="card"><div class="card-head"><h3>Data display</h3></div>
      <div class="card-body stack-lg">
        <div class="row wrap">
          <span class="badge">Neutral</span><span class="badge badge-accent">Accent</span><span class="badge badge-success"><span class="dot"></span>Paid</span>
          <span class="badge badge-warning"><span class="dot"></span>Medium</span><span class="badge badge-danger"><span class="dot"></span>Overdue</span><span class="badge badge-info">Sent</span>
          <span class="badge badge-muted">Muted</span><span class="badge badge-outline">Outline</span>
          <?php foreach (\App\Models\Stage::all() as $s): ?><span class="badge stage-pill" style="--stage: <?= e($s['color']) ?>"><span class="dot"></span><?= e($s['name']) ?></span><?php endforeach ?>
        </div>
        <div class="row wrap">
          <?php foreach (['Amina Odhiambo', 'Brian Kiprotich', 'Grace Wanjiku', 'Kevin Otieno', 'Faith Mutua', 'Halima Hassan'] as $n): ?><?= component('avatar', ['name' => $n]) ?><?php endforeach ?>
          <?= component('avatar', ['name' => 'Savannah Logistics', 'size' => 'lg', 'square' => true]) ?>
        </div>
        <div data-tabs>
          <div class="tabs" role="tablist">
            <button class="tab" role="tab" aria-controls="sg-t1" aria-selected="true">Overview <span class="count">3</span></button>
            <button class="tab" role="tab" aria-controls="sg-t2">Activity <span class="count">12</span></button>
            <button class="tab" role="tab" aria-controls="sg-t3">Files</button>
          </div>
          <div class="tab-panel" id="sg-t1" role="tabpanel" style="padding-top:16px"><p class="muted small">Tabs support ← → Home End and remember the active tab in the URL.</p></div>
          <div class="tab-panel" id="sg-t2" role="tabpanel" hidden style="padding-top:16px"><p class="muted small">Second panel.</p></div>
          <div class="tab-panel" id="sg-t3" role="tabpanel" hidden style="padding-top:16px"><p class="muted small">Third panel.</p></div>
        </div>
        <div class="card"><table class="table table-compact">
          <thead><tr><th class="col-check"><input type="checkbox" class="check-input" data-select-all aria-label="Select all"></th><th>Deal</th><th>Stage</th><th class="text-right">Value</th></tr></thead>
          <tbody>
            <tr><td class="col-check"><input type="checkbox" class="check-input" aria-label="Select"></td><td class="strong">Website redesign</td><td><span class="badge stage-pill" style="--stage:#f59e0b">Proposal</span></td><td class="text-right num">KES 450,000</td></tr>
            <tr><td class="col-check"><input type="checkbox" class="check-input" aria-label="Select"></td><td class="strong">M-Pesa integration</td><td><span class="badge stage-pill" style="--stage:#10b981">Won</span></td><td class="text-right num">KES 180,000</td></tr>
          </tbody></table></div>
        <div class="grid-3">
          <div class="card stat"><div class="stat-top"><span class="stat-label">Stat card</span><span class="stat-icon"><?= icon('target') ?></span></div><div class="stat-value">KES 4.2M</div><div class="stat-foot"><span class="trend is-up"><?= icon('arrow-up') ?>12%</span> vs last month</div></div>
          <div class="card stat"><span class="stat-label">Progress</span><span class="stat-value">64%</span><div class="progress"><span style="width:64%"></span></div></div>
          <div class="card stat"><span class="stat-label">Skeleton</span><div class="skeleton" style="height:22px;width:70%"></div><div class="skeleton" style="height:12px;width:45%"></div></div>
        </div>
        <?= partial('partials/code', ['code' => "<?= component('select', [\n    'name' => 'company_id', 'label' => 'Company',\n    'options' => \$companies, 'searchable' => true, 'clearable' => true,\n]) ?>"]) ?>
      </div>
    </section>

    <section id="feedback" class="card"><div class="card-head"><h3>Feedback</h3></div>
      <div class="card-body stack">
        <div class="callout callout-info"><?= icon('info') ?><span><strong>Info.</strong> Reminder emails go out every hour.</span></div>
        <div class="callout callout-success"><?= icon('check-circle') ?><span><strong>Success.</strong> Invoice INV-<?= date('Y') ?>-0007 marked as paid.</span></div>
        <div class="callout callout-warning"><?= icon('alert') ?><span><strong>Warning.</strong> 4 follow-ups are overdue.</span></div>
        <div class="callout callout-danger"><?= icon('alert-circle') ?><span><strong>Error.</strong> SMTP connection refused.</span></div>
        <div class="card"><?= component('empty', ['icon' => 'inbox', 'title' => 'Empty state', 'text' => 'Shown when a list has nothing in it, with a clear next action.', 'action_url' => '#', 'action_label' => 'Create something', 'small' => true]) ?></div>
        <div class="card"><?= component('pagination', ['total' => 86, 'page' => 3, 'pages' => 6, 'perPage' => 15]) ?></div>
      </div>
    </section>
  </div>
</div>

<dialog class="modal" id="sg-modal" aria-labelledby="sg-modal-title">
  <div class="modal-head"><div><h2 id="sg-modal-title">Modal dialog</h2><p>Built on the native &lt;dialog&gt; element: focus trap, Esc and backdrop click.</p></div><button type="button" class="btn btn-ghost btn-icon" data-modal-close aria-label="Close"><?= icon('x') ?></button></div>
  <div class="modal-body stack">
    <?= component('input', ['name' => 'sg_m_name', 'label' => 'Name', 'placeholder' => 'Components work inside modals too']) ?>
    <?= component('select', ['name' => 'sg_m_sel', 'label' => 'Select', 'options' => $demoOptions, 'value' => 'msa']) ?>
    <?= component('date', ['name' => 'sg_m_date', 'label' => 'Date', 'value' => date('Y-m-d')]) ?>
  </div>
  <div class="modal-foot"><button class="btn" data-modal-close>Cancel</button><button class="btn btn-primary" data-modal-close>Save</button></div>
</dialog>
<script type="module">document.getElementById('sg-indeterminate').indeterminate = true;</script>
