<div class="container page"><h1>Body a odmeny</h1>
<div class="acc"><?php include __DIR__ . '/_nav.php'; ?>
<div>
  <div class="loyal">
    <div class="pts"><small>Dostupné body</small><?= num($u['points']) ?></div>
    <div class="prog">
      <?php if ($next): $pct = min(100, round($u['points'] / $next['points_cost'] * 100)); ?><b>Ďalšia odmena: <?= e($next['name']) ?></b><div class="bar"><i style="width:<?= $pct ?>%"></i></div><p>Chýba vám <b><?= num($next['points_cost'] - $u['points']) ?> bodov</b>.</p>
      <?php else: ?><p>Môžete uplatniť všetky dostupné odmeny.</p><?php endif; ?>
      <p style="margin-top:6px">Za každé <b>1 €</b> nákupu získavate <b><?= e(setting('points_per_euro')) ?> bod</b>. Celkovo ste získali <b><?= num($u['points_lifetime']) ?></b> bodov.</p>
    </div>
  </div>

  <?php if ($vouchers): ?><div class="card"><h3>Vaše poukazy</h3><?php foreach ($vouchers as $v): ?>
    <div class="voucher"><div><b><?= e($v['name']) ?></b><small>Získané <?= d($v['created_at']) ?> · uplatníte v pokladni</small></div><code><?= e($v['code']) ?></code></div><?php endforeach; ?>
    <a class="btn btn--sm" href="/produkty">Nakupovať a uplatniť</a></div><?php endif; ?>

  <div class="card"><h3>Vymeniť body za odmenu</h3>
    <div class="reward-grid"><?php foreach ($rewards as $r): $can = $u['points'] >= $r['points_cost']; ?>
      <div class="reward <?= $can ? '' : 'locked' ?>"><div class="pc"><?= num($r['points_cost']) ?> <small>bodov</small></div><b><?= e($r['name']) ?></b><p><?= e($r['description'] ?: Loyalty::describe($r)) ?></p>
        <form method="post" action="/ucet/body/uplatnit"><?= csrf_field() ?><input type="hidden" name="reward_id" value="<?= (int)$r['id'] ?>"><button class="btn btn--sm btn--block <?= $can ? '' : 'btn--ghost' ?>" <?= $can ? '' : 'disabled' ?>><?= $can ? 'Vymeniť' : 'Chýba ' . num($r['points_cost'] - $u['points']) . ' b.' ?></button></form></div>
    <?php endforeach; ?></div>
  </div>

  <div class="card card--flush"><div style="padding:18px 22px;border-bottom:1px solid #e1e7f0"><h3 style="margin:0">História bodov</h3></div>
    <?php if (!$ledger): ?><p class="muted" style="padding:22px;margin:0">Zatiaľ žiadne pohyby.</p><?php else: ?><div class="tbl-wrap"><table class="tbl"><tbody>
    <?php foreach ($ledger as $l): ?><tr><td><?= dt($l['created_at']) ?></td><td><?= e($l['reason']) ?></td><td class="num"><b style="color:<?= $l['delta'] > 0 ? '#12805c' : '#c8342f' ?>"><?= $l['delta'] > 0 ? '+' : '' ?><?= (int)$l['delta'] ?></b></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
  </div>
</div></div></div>
