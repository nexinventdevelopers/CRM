<?php
/** @var array $p  result of Database::paginate() */
if (($p['total'] ?? 0) === 0) return;
$page = $p['page']; $pages = $p['pages'];
$from = ($page - 1) * $p['perPage'] + 1;
$to = min($p['total'], $page * $p['perPage']);
$window = array_unique(array_filter([1, $page - 1, $page, $page + 1, $pages], fn($n) => $n >= 1 && $n <= $pages));
sort($window);
?>
<nav class="pagination" aria-label="Pagination">
  <span class="pagination-info">Showing <strong><?= $from ?>–<?= $to ?></strong> of <strong><?= $p['total'] ?></strong></span>
  <?php if ($pages > 1): ?>
  <div class="pagination-pages">
    <a class="page-link<?= $page <= 1 ? ' is-disabled' : '' ?>" href="<?= e(query_with(['page' => $page - 1])) ?>" aria-label="Previous page"><?= icon('chevron-left') ?></a>
    <?php $prev = 0; foreach ($window as $n): ?>
      <?php if ($n - $prev > 1): ?><span class="page-link is-disabled">…</span><?php endif; $prev = $n; ?>
      <a class="page-link<?= $n === $page ? ' is-current' : '' ?>" href="<?= e(query_with(['page' => $n])) ?>"<?= $n === $page ? ' aria-current="page"' : '' ?>><?= $n ?></a>
    <?php endforeach ?>
    <a class="page-link<?= $page >= $pages ? ' is-disabled' : '' ?>" href="<?= e(query_with(['page' => $page + 1])) ?>" aria-label="Next page"><?= icon('chevron-right') ?></a>
  </div>
  <?php endif ?>
</nav>
