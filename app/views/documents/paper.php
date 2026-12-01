<?php /** The printable document. @var array $doc, $items */
$isQuote = $doc['type'] === 'quote';
$pastDue = !$isQuote && in_array($doc['status'], ['sent', 'overdue'], true) && $doc['due_date'] && $doc['due_date'] < date('Y-m-d');
?>
<article class="paper">
  <header class="paper-head">
    <div class="paper-brand<?= company_logo_url() ? ' has-logo' : '' ?>">
      <?php if ($logo = company_logo_url()): ?>
        <img class="paper-logo" src="<?= e($logo) ?>" alt="<?= e(setting('company_name', 'Company')) ?> logo">
      <?php else: ?>
        <span class="brand-mark">N</span>
      <?php endif ?>
      <div>
        <strong><?= e(setting('company_name', 'Nexinvent Solutions')) ?></strong>
        <span><?= e(setting('company_address', '')) ?><br><?= e(setting('company_email', '')) ?> · <?= e(setting('company_phone', '')) ?></span>
      </div>
    </div>
    <div class="paper-title">
      <h1><?= $isQuote ? 'Quotation' : 'Invoice' ?></h1>
      <div class="mono"><?= e($doc['number']) ?></div>
      <?php if ($doc['status'] === 'paid'): ?><div class="paper-stamp is-paid">Paid</div>
      <?php elseif ($pastDue): ?><div class="paper-stamp is-overdue">Overdue</div><?php endif ?>
    </div>
  </header>

  <section class="paper-meta">
    <div>
      <div class="paper-label"><?= $isQuote ? 'Prepared for' : 'Bill to' ?></div>
      <strong><?= e($doc['company_name'] ?? '—') ?></strong>
      <div style="color:var(--p-muted);font-size:13px;margin-top:4px">
        <?php if ($doc['contact_name']): ?>Attn: <?= e($doc['contact_name']) ?><br><?php endif ?>
        <?= e(implode(', ', array_filter([$doc['company_address'], $doc['company_city']]))) ?><br>
        <?= e($doc['contact_email'] ?: $doc['company_email']) ?>
      </div>
    </div>
    <dl class="paper-dates">
      <dt>Issue date</dt><dd><?= e(fmt_date($doc['issue_date'])) ?></dd>
      <dt><?= $isQuote ? 'Valid until' : 'Due date' ?></dt><dd><?= e(fmt_date($doc['due_date'])) ?></dd>
      <?php if ($doc['converted_from_number']): ?><dt>Quote ref.</dt><dd class="mono"><?= e($doc['converted_from_number']) ?></dd><?php endif ?>
      <dt>Amount</dt><dd><?= e(money($doc['total'], $doc['currency'], true)) ?></dd>
    </dl>
  </section>

  <table class="paper-table">
    <thead><tr><th style="width:44px">#</th><th>Description</th><th class="r">Qty</th><th class="r">Unit price</th><th class="r">Amount</th></tr></thead>
    <tbody>
      <?php foreach ($items as $i => $it): ?>
        <tr><td><?= $i + 1 ?></td><td><?= e($it['description']) ?></td><td class="r"><?= e(rtrim(rtrim(number_format((float) $it['quantity'], 2), '0'), '.')) ?></td><td class="r"><?= e(number_format((float) $it['unit_price'], 2)) ?></td><td class="r"><?= e(number_format((float) $it['line_total'], 2)) ?></td></tr>
      <?php endforeach ?>
    </tbody>
  </table>

  <div class="paper-totals">
    <div><span>Subtotal</span><span><?= e(money($doc['subtotal'], $doc['currency'], true)) ?></span></div>
    <div><span>VAT (<?= e(rtrim(rtrim($doc['tax_rate'], '0'), '.')) ?>%)</span><span><?= e(money($doc['tax_amount'], $doc['currency'], true)) ?></span></div>
    <div class="grand"><span>Total</span><span><?= e(money($doc['total'], $doc['currency'], true)) ?></span></div>
  </div>

  <?php if ($doc['notes']): ?><div class="paper-notes"><div class="paper-label">Notes</div><?= e($doc['notes']) ?></div><?php endif ?>
</article>
