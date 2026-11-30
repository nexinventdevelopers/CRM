<?php
/** @var array $pipeline, $outstanding, $taskCounts, $myTasks, $byStage, $months, $topDeals, $activity */
$user = auth_user();
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$trend = $wonLast > 0 ? round(($wonThis - $wonLast) / $wonLast * 100) : ($wonThis > 0 ? 100 : 0);
?>
<div class="page-head">
  <div>
    <h1><?= e($greeting) ?>, <?= e(explode(' ', $user['name'])[0]) ?></h1>
    <p>Here’s what’s happening with your pipeline today, <?= e(date('l j F')) ?>.</p>
  </div>
  <div class="page-actions">
    <a class="btn" href="<?= e(url('/tasks', ['view' => 'mine'])) ?>"><?= icon('check-square') ?>My tasks</a>
    <a class="btn btn-primary" href="<?= e(url('/leads')) ?>"><?= icon('kanban') ?>Open pipeline</a>
  </div>
</div>

<?php if ((int) $taskCounts['overdue'] > 0): ?>
  <div class="callout callout-warning mb-4">
    <?= icon('alert') ?>
    <span>You have <strong><?= (int) $taskCounts['overdue'] ?> overdue follow-up<?= (int) $taskCounts['overdue'] > 1 ? 's' : '' ?></strong>. Reminder emails go out automatically every hour. <a href="<?= e(url('/tasks', ['view' => 'overdue'])) ?>" class="strong">Review now →</a></span>
  </div>
<?php endif ?>

<div class="grid-4 mb-4">
  <div class="card stat">
    <div class="stat-top"><span class="stat-label">Open pipeline</span><span class="stat-icon"><?= icon('target') ?></span></div>
    <div class="stat-value"><?= e(money_short($pipeline['value'])) ?></div>
    <div class="stat-foot"><?= (int) $pipeline['deals'] ?> active deals</div>
  </div>
  <div class="card stat">
    <div class="stat-top"><span class="stat-label">Won this month</span><span class="stat-icon is-success"><?= icon('trophy') ?></span></div>
    <div class="stat-value"><?= e(money_short($wonThis)) ?></div>
    <div class="stat-foot">
      <span class="trend <?= $trend > 0 ? 'is-up' : ($trend < 0 ? 'is-down' : 'is-flat') ?>"><?= icon($trend >= 0 ? 'arrow-up' : 'arrow-down') ?><?= abs($trend) ?>%</span>
      vs <?= e(money_short($wonLast)) ?> last month
    </div>
  </div>
  <div class="card stat">
    <div class="stat-top"><span class="stat-label">Win rate · 90 days</span><span class="stat-icon is-warning"><?= icon('percent') ?></span></div>
    <div class="stat-value"><?= (int) $winRate ?>%</div>
    <div class="progress" aria-hidden="true"><span style="width:<?= (int) $winRate ?>%"></span></div>
    <div class="stat-foot"><?= $won ?> won · <?= $lost ?> lost</div>
  </div>
  <div class="card stat">
    <div class="stat-top"><span class="stat-label">Collected this month</span><span class="stat-icon"><?= icon('wallet') ?></span></div>
    <div class="stat-value"><?= e(money_short($paidThisMonth)) ?></div>
    <div class="stat-foot"><?= e(money_short($outstanding['total'])) ?> outstanding<?php if ((int) $outstanding['overdue']): ?> · <span class="text-danger strong"><?= (int) $outstanding['overdue'] ?> overdue</span><?php endif ?></div>
  </div>
</div>

<div class="grid mb-4" style="grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr)">
  <div class="card">
    <div class="card-head">
      <div><h3>Pipeline by stage</h3><p>Deal value in each stage</p></div>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/leads')) ?>">View board<?= icon('arrow-right') ?></a>
    </div>
    <div class="card-body"><div style="height:260px"><canvas id="chart-stages" aria-label="Pipeline value by stage" role="img"></canvas></div></div>
  </div>
  <div class="card">
    <div class="card-head"><div><h3>Deal flow</h3><p>New vs won, last 6 months</p></div></div>
    <div class="card-body"><div style="height:260px"><canvas id="chart-flow" aria-label="Leads created and won per month" role="img"></canvas></div></div>
  </div>
</div>

<div class="grid" style="grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr) minmax(0, .9fr)">
  <div class="card">
    <div class="card-head">
      <div><h3>My follow-ups</h3><p><?= (int) $taskCounts['today'] ?> due later today</p></div>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/tasks/create')) ?>"><?= icon('plus') ?>Add</a>
    </div>
    <?php if ($myTasks): ?>
      <ul class="task-list">
        <?php foreach ($myTasks as $task) echo partial('partials/task-item', ['task' => $task]); ?>
      </ul>
      <div class="card-foot"><a class="small strong" href="<?= e(url('/tasks', ['view' => 'mine'])) ?>">All my tasks →</a></div>
    <?php else: ?>
      <?= component('empty', ['icon' => 'check-circle', 'title' => 'You’re all caught up', 'text' => 'No open follow-ups assigned to you.', 'small' => true]) ?>
    <?php endif ?>
  </div>

  <div class="card">
    <div class="card-head"><div><h3>Biggest open deals</h3><p>Ranked by value</p></div></div>
    <div class="table-wrap">
      <table class="table table-compact">
        <tbody>
        <?php foreach ($topDeals as $d): ?>
          <tr>
            <td>
              <a class="link-plain strong small" href="<?= e(url('/leads/' . $d['id'])) ?>"><?= e(str_limit($d['title'], 38)) ?></a>
              <div class="xs subtle"><?= e($d['company'] ?? '—') ?></div>
            </td>
            <td><span class="badge stage-pill" style="--stage: <?= e($d['color']) ?>"><?= e($d['stage']) ?></span></td>
            <td class="text-right strong num nowrap"><?= e(money_short($d['value'])) ?></td>
          </tr>
        <?php endforeach ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><div><h3>Recent activity</h3><p>Across the team</p></div></div>
    <div class="card-body" style="padding-top:var(--sp-2);padding-bottom:var(--sp-2)">
      <ul class="feed">
        <?php foreach ($activity as $a): ?>
          <li class="feed-item">
            <?= component('avatar', ['name' => $a['user_name'] ?? 'System', 'size' => 'sm']) ?>
            <div>
              <p><strong><?= e($a['user_name'] ?? 'System') ?></strong> <?= e($a['description']) ?></p>
              <span class="xs subtle"><?= e(time_ago($a['created_at'])) ?></span>
            </div>
          </li>
        <?php endforeach ?>
      </ul>
    </div>
  </div>
</div>

<script type="application/json" id="dashboard-data"><?= json_encode(['stages' => $byStage, 'months' => $months, 'currency' => setting('currency', 'KES')], JSON_HEX_TAG) ?></script>
