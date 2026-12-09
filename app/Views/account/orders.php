<div class="container page"><h1>Moje objednávky</h1>
<div class="acc"><?php include __DIR__ . '/_nav.php'; ?>
<div class="card card--flush">
  <?php if (!$orders): ?><p class="muted" style="padding:28px;margin:0">Zatiaľ nemáte žiadne objednávky.</p><?php else: ?>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Č. objednávky</th><th>Dátum</th><th>Stav</th><th>Platba</th><th class="num">Suma</th><th class="num">Body</th><th></th></tr></thead><tbody>
  <?php foreach ($orders as $o): ?><tr><td><b><?= e($o['number']) ?></b></td><td><?= dt($o['created_at']) ?></td><td><?= status_badge($o['status']) ?></td><td><?= status_badge($o['payment_status'], 'pay') ?></td><td class="num"><b><?= money($o['total']) ?></b></td><td class="num">+<?= (int)$o['points_earned'] ?></td><td class="num"><a class="link" href="/ucet/objednavky/<?= e($o['number']) ?>">Detail</a></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
  <?php if ($pg['pages'] > 1): ?><div class="pager" style="margin:18px"><?php for ($i = 1; $i <= $pg['pages']; $i++): ?><?= $i == $pg['page'] ? '<span class="cur">' . $i . '</span>' : '<a href="?page=' . $i . '">' . $i . '</a>' ?><?php endfor; ?></div><?php endif; ?>
</div></div></div>
