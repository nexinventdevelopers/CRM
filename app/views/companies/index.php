<?php /** @var array $result, $filters, $industries */ ?>
<div class="page-head">
  <div><h1>Companies</h1><p>Organisations you sell to and work with.</p></div>
  <div class="page-actions"><a class="btn btn-primary" href="<?= e(url('/companies/create')) ?>"><?= icon('plus') ?>New company</a></div>
</div>

<div class="card">
  <form class="toolbar" method="get" data-autosubmit>
    <div class="input-wrap"><?= icon('search') ?><input class="input" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search name, city or email" aria-label="Search companies"></div>
    <?= component('select', ['name' => 'industry', 'bare' => true, 'placeholder' => 'All industries', 'value' => $filters['industry'], 'options' => array_combine(array_column($industries, 'industry'), array_column($industries, 'industry')), 'clearable' => true]) ?>
    <?= component('select', ['name' => 'owner', 'bare' => true, 'placeholder' => 'All owners', 'value' => $filters['owner'], 'options' => ['mine' => 'Owned by me'], 'clearable' => true]) ?>
    <?= component('select', ['name' => 'sort', 'bare' => true, 'value' => $filters['sort'], 'options' => ['name' => 'Sort: Name A–Z', 'newest' => 'Sort: Newest', 'value' => 'Sort: Open deal value', 'contacts' => 'Sort: Most contacts']]) ?>
    <span class="toolbar-count"><?= (int) $result['total'] ?> companies</span>
  </form>

  <?php if ($result['items']): ?>
  <div class="table-wrap">
    <table class="table table-responsive">
      <thead><tr>
        <th>Company</th><th>Industry</th><th>Location</th><th class="text-right">Contacts</th><th class="text-right">Open deals</th><th>Owner</th><th class="col-actions"><span class="sr-only">Actions</span></th>
      </tr></thead>
      <tbody>
      <?php foreach ($result['items'] as $c): ?>
        <tr>
          <td>
            <div class="cell-main">
              <?= component('avatar', ['name' => $c['name'], 'square' => true]) ?>
              <div class="grow"><a href="<?= e(url('/companies/' . $c['id'])) ?>"><?= e($c['name']) ?></a>
                <div class="cell-sub truncate"><?= e(preg_replace('#^https?://(www\.)?#', '', (string) $c['website']) ?: ($c['email'] ?? '')) ?></div></div>
            </div>
          </td>
          <td data-label="Industry"><?= $c['industry'] ? '<span class="badge badge-muted">' . e($c['industry']) . '</span>' : '—' ?></td>
          <td data-label="Location" class="muted"><?= e($c['city'] ?? '—') ?></td>
          <td data-label="Contacts" class="text-right num"><?= (int) $c['contacts_count'] ?></td>
          <td data-label="Open deals" class="text-right num strong"><?= (float) $c['open_value'] > 0 ? e(money_short($c['open_value'])) : '<span class="subtle">—</span>' ?></td>
          <td data-label="Owner"><?php if ($c['owner_name']): ?><span class="row-sm"><?= component('avatar', ['name' => $c['owner_name'], 'size' => 'sm']) ?><span class="small"><?= e($c['owner_name']) ?></span></span><?php endif ?></td>
          <td class="col-actions"><?= component('row-actions', [
              'view' => url('/companies/' . $c['id']),
              'edit' => can_modify($c['owner_id']) ? url('/companies/' . $c['id'] . '/edit') : null,
              'delete' => can_modify($c['owner_id']) ? url('/companies/' . $c['id'] . '/delete') : null,
              'delete_label' => 'Delete ' . $c['name'] . '?',
              'confirm' => 'Contacts will be kept but unlinked. Interactions logged against this company will be removed.',
          ]) ?></td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table>
  </div>
  <?= component('pagination', $result) ?>
  <?php else: ?>
    <?= component('empty', ['icon' => 'building', 'title' => 'No companies found', 'text' => $filters['q'] ? 'Try a different search term or clear the filters.' : 'Add your first company to start tracking relationships.', 'action_url' => url('/companies/create'), 'action_label' => 'New company']) ?>
  <?php endif ?>
</div>
