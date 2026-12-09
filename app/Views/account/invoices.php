<div class="container page"><h1>Faktúry</h1>
<div class="acc"><?php include __DIR__ . '/_nav.php'; ?>
<div class="card card--flush">
  <?php if (!$orders): ?><p class="muted" style="padding:28px;margin:0">Faktúry sa zobrazia po spracovaní a úhrade objednávky.</p><?php else: ?>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Č. faktúry</th><th>Objednávka</th><th>Vystavená</th><th>Splatnosť</th><th>Stav</th><th class="num">Suma</th><th></th></tr></thead><tbody>
  <?php foreach ($orders as $o): ?><tr><td><b><?= e($o['invoice_number']) ?></b></td><td><a href="/ucet/objednavky/<?= e($o['number']) ?>"><?= e($o['number']) ?></a></td><td><?= d($o['invoice_issued_at']) ?></td><td><?= d($o['invoice_due_at']) ?></td><td><?= status_badge($o['payment_status'], 'pay') ?></td><td class="num"><b><?= money($o['total']) ?></b></td><td class="num"><a class="btn btn--ghost btn--sm" href="/ucet/objednavky/<?= e($o['number']) ?>/faktura" target="_blank"><?= icon('download', 16) ?> Zobraziť / PDF</a></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
</div></div></div>
