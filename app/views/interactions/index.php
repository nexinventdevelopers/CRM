<?php /** @var array $result, $filters, $counts, $users */
$total = array_sum($counts);
$tabs = ['' => ['label' => 'All', 'icon' => 'activity', 'n' => $total]];
foreach (\App\Models\Interaction::TYPES as $k => $t) $tabs[$k] = ['label' => $t['label'] . 's', 'icon' => $t['icon'], 'n' => $counts[$k] ?? 0];
?>
<div class="page-head">
  <div><h1>Interactions</h1><p>Every call, meeting, email and note across the team.</p></div>
  <div class="page-actions"><button class="btn btn-primary" data-modal-open="log-interaction"><?= icon('plus') ?>Log interaction</button></div>
</div>

<div class="card">
  <div class="row-between" style="padding:0 var(--sp-4);border-bottom:1px solid var(--border);flex-wrap:wrap">
    <nav class="tabs" style="border:0" aria-label="Filter by type">
      <?php foreach ($tabs as $k => $t): ?>
        <a class="tab <?= $filters['type'] === (string) $k ? 'is-active' : '' ?>" href="<?= e(query_with(['type' => $k, 'page' => null])) ?>"><?= icon($t['icon'], 'icon-sm') ?><?= e($t['label']) ?> <span class="count"><?= $t['n'] ?></span></a>
      <?php endforeach ?>
    </nav>
    <form method="get" data-autosubmit style="width:200px;padding:8px 0">
      <input type="hidden" name="type" value="<?= e($filters['type']) ?>">
      <?= component('select', ['name' => 'user', 'bare' => true, 'size' => 'sm', 'placeholder' => 'Everyone', 'value' => $filters['user'], 'options' => $users, 'clearable' => true]) ?>
    </form>
  </div>
  <div class="card-body">
    <?= partial('partials/timeline', ['interactions' => $result['items'], 'showContact' => true]) ?>
  </div>
  <?= component('pagination', $result) ?>
</div>

<?= partial('partials/interaction-modal', ['link' => [], 'contactOptions' => \App\Models\Contact::options()]) ?>
