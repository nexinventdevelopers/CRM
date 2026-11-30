<?php /** @var array $company, $contacts, $leads, $documents, $interactions, $contactOptions */
$open = array_filter($leads, fn($l) => !in_array($l['stage'], ['Won', 'Lost'], true));
$wonValue = array_sum(array_map(fn($l) => $l['stage'] === 'Won' ? (float) $l['value'] : 0, $leads));
?>
<div class="breadcrumb"><a href="<?= e(url('/companies')) ?>">Companies</a><?= icon('chevron-right') ?><span><?= e($company['name']) ?></span></div>

<div class="detail">
  <aside class="card">
    <div class="card-body profile">
      <?= component('avatar', ['name' => $company['name'], 'size' => 'lg', 'square' => true]) ?>
      <div>
        <h2><?= e($company['name']) ?></h2>
        <p class="muted small"><?= e(implode(' · ', array_filter([$company['industry'], $company['city']]))) ?></p>
      </div>
      <div class="row-sm wrap">
        <button class="btn btn-primary btn-sm" data-modal-open="log-interaction"><?= icon('plus') ?>Log activity</button>
        <a class="btn btn-sm" href="<?= e(url('/leads/create', ['company_id' => $company['id']])) ?>"><?= icon('target') ?>New deal</a>
        <?php if (can_modify($company['owner_id'])): ?>
          <?= component('row-actions', ['edit' => url('/companies/' . $company['id'] . '/edit'), 'delete' => url('/companies/' . $company['id'] . '/delete'), 'delete_label' => 'Delete ' . $company['name'] . '?', 'confirm' => 'Contacts will be kept but unlinked.']) ?>
        <?php endif ?>
      </div>
    </div>
    <hr style="margin:0">
    <div class="card-body kv">
      <?php if ($company['phone']): ?><div class="kv-item"><?= icon('phone') ?><div><div class="kv-label">Phone</div><a class="kv-value" href="tel:<?= e(preg_replace('/\s+/', '', $company['phone'])) ?>"><?= e($company['phone']) ?></a></div></div><?php endif ?>
      <?php if ($company['email']): ?><div class="kv-item"><?= icon('mail') ?><div><div class="kv-label">Email</div><a class="kv-value" href="mailto:<?= e($company['email']) ?>"><?= e($company['email']) ?></a></div></div><?php endif ?>
      <?php if ($company['website']): ?><div class="kv-item"><?= icon('globe') ?><div><div class="kv-label">Website</div><a class="kv-value" href="<?= e($company['website']) ?>" target="_blank" rel="noopener noreferrer"><?= e(preg_replace('#^https?://#', '', $company['website'])) ?></a></div></div><?php endif ?>
      <div class="kv-item"><?= icon('map-pin') ?><div><div class="kv-label">Address</div><div class="kv-value"><?= e(implode(', ', array_filter([$company['address'], $company['city'], $company['country']])) ?: '—') ?></div></div></div>
      <div class="kv-item"><?= icon('user') ?><div><div class="kv-label">Account owner</div><div class="kv-value"><?= e($company['owner_name'] ?? 'Unassigned') ?></div></div></div>
      <div class="kv-item"><?= icon('calendar') ?><div><div class="kv-label">Customer since</div><div class="kv-value"><?= e(fmt_date($company['created_at'])) ?></div></div></div>
    </div>
  </aside>

  <div class="stack">
    <div class="grid-3">
      <div class="card stat"><span class="stat-label">Open deals</span><span class="stat-value"><?= e(money_short(array_sum(array_column($open, 'value')))) ?></span><span class="stat-foot"><?= count($open) ?> in progress</span></div>
      <div class="card stat"><span class="stat-label">Won to date</span><span class="stat-value"><?= e(money_short($wonValue)) ?></span><span class="stat-foot"><?= count(array_filter($leads, fn($l) => $l['stage'] === 'Won')) ?> deals won</span></div>
      <div class="card stat"><span class="stat-label">Last interaction</span><span class="stat-value" style="font-size:20px"><?= e($interactions ? time_ago($interactions[0]['occurred_at']) : 'Never') ?></span><span class="stat-foot"><?= count($interactions) ?> logged in total</span></div>
    </div>

    <div class="card" data-tabs>
      <div class="tabs" role="tablist">
        <button class="tab" role="tab" aria-controls="tab-activity" aria-selected="true"><?= icon('activity', 'icon-sm') ?>Activity <span class="count"><?= count($interactions) ?></span></button>
        <button class="tab" role="tab" aria-controls="tab-contacts"><?= icon('users', 'icon-sm') ?>People <span class="count"><?= count($contacts) ?></span></button>
        <button class="tab" role="tab" aria-controls="tab-deals"><?= icon('target', 'icon-sm') ?>Deals <span class="count"><?= count($leads) ?></span></button>
        <button class="tab" role="tab" aria-controls="tab-docs"><?= icon('file-text', 'icon-sm') ?>Quotes &amp; invoices <span class="count"><?= count($documents) ?></span></button>
      </div>
      <div class="tab-panel card-body" id="tab-activity" role="tabpanel"><?= partial('partials/timeline', ['interactions' => $interactions, 'showContact' => true]) ?></div>
      <div class="tab-panel" id="tab-contacts" role="tabpanel" hidden>
        <?php if ($contacts): ?>
        <table class="table table-compact"><tbody>
          <?php foreach ($contacts as $c): ?>
            <tr>
              <td><div class="cell-main"><?= component('avatar', ['name' => $c['first_name'] . ' ' . $c['last_name']]) ?><div><a href="<?= e(url('/contacts/' . $c['id'])) ?>"><?= e($c['first_name'] . ' ' . $c['last_name']) ?></a><div class="cell-sub"><?= e($c['job_title'] ?? '') ?></div></div></div></td>
              <td class="small muted hide-sm"><?= e($c['email'] ?? '') ?></td>
              <td class="small muted nowrap"><?= e($c['phone'] ?? '') ?></td>
            </tr>
          <?php endforeach ?>
        </tbody></table>
        <?php else: ?><?= component('empty', ['icon' => 'users', 'title' => 'No people yet', 'small' => true, 'action_url' => url('/contacts/create', ['company_id' => $company['id']]), 'action_label' => 'Add contact']) ?><?php endif ?>
        <div class="card-foot"><a class="small strong" href="<?= e(url('/contacts/create', ['company_id' => $company['id']])) ?>">+ Add a person at <?= e($company['name']) ?></a></div>
      </div>
      <div class="tab-panel" id="tab-deals" role="tabpanel" hidden>
        <?= partial('partials/deals-table', ['leads' => $leads]) ?>
      </div>
      <div class="tab-panel" id="tab-docs" role="tabpanel" hidden>
        <?= partial('partials/documents-table', ['documents' => $documents]) ?>
      </div>
    </div>
  </div>
</div>

<?= partial('partials/interaction-modal', ['link' => ['company_id' => $company['id']], 'contactOptions' => $contactOptions]) ?>
