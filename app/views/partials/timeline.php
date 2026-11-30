<?php /** @var array $interactions */ ?>
<?php if (!$interactions): ?>
  <?= component('empty', ['icon' => 'message', 'title' => 'No interactions yet', 'text' => 'Log calls, meetings, emails and notes to build a history.', 'small' => true]) ?>
<?php else: ?>
<ol class="timeline">
  <?php foreach ($interactions as $i): ?>
    <li class="timeline-item">
      <span class="timeline-icon type-<?= e($i['type']) ?>"><?= icon(interaction_icon($i['type'])) ?></span>
      <div>
        <div class="timeline-head">
          <strong><?= e($i['subject']) ?></strong>
          <span class="badge badge-muted"><?= e(ucfirst($i['type'])) ?><?= $i['duration_minutes'] ? ' · ' . (int) $i['duration_minutes'] . ' min' : '' ?></span>
          <?php if (can_modify($i['user_id'])): ?>
            <form class="ml-auto" method="post" action="<?= e(url('/interactions/' . $i['id'] . '/delete')) ?>" data-confirm="This entry will be removed from the history." data-confirm-title="Delete interaction?">
              <?= csrf_field() ?><button class="btn btn-ghost btn-icon btn-sm" aria-label="Delete interaction"><?= icon('trash') ?></button>
            </form>
          <?php endif ?>
        </div>
        <div class="timeline-meta">
          <?= e($i['user_name'] ?? 'Someone') ?> · <?= e(fmt_datetime($i['occurred_at'])) ?>
          <?php if (!empty($showContact) && $i['first_name']): ?> · with <a href="<?= e(url('/contacts/' . $i['contact_id'])) ?>"><?= e($i['first_name'] . ' ' . $i['last_name']) ?></a><?php endif ?>
          <?php if (!empty($i['lead_title']) && empty($hideLead)): ?> · <a href="<?= e(url('/leads/' . $i['lead_id'])) ?>"><?= e(str_limit($i['lead_title'], 40)) ?></a><?php endif ?>
        </div>
        <?php if ($i['body']): ?><div class="timeline-body"><?= e($i['body']) ?></div><?php endif ?>
      </div>
    </li>
  <?php endforeach ?>
</ol>
<?php endif ?>
