<div class="container page"><h1>Môj účet</h1>
<div class="acc"><?php include __DIR__ . '/_nav.php'; ?>
<div>
  <div class="loyal">
    <div class="pts"><small>Vaše body</small><?= num($u['points']) ?></div>
    <div class="prog">
      <?php if ($next): $cost = (int)$next['points_cost']; $pct = min(100, round($u['points'] / $cost * 100)); ?>
        <b><?= e($next['name']) ?></b>
        <div class="bar"><i style="width:<?= $pct ?>%"></i></div>
        <p>Do ďalšej odmeny vám chýba <b><?= num($cost - $u['points']) ?> bodov</b> (<?= num($u['points']) ?> / <?= num($cost) ?>).</p>
      <?php else: ?><b>Gratulujeme!</b><p>Dosiahli ste najvyššiu odmenu. Vymeňte body na stránke Body a odmeny.</p><?php endif; ?>
      <a class="btn btn--light btn--sm" style="margin-top:12px" href="/ucet/body">Body a odmeny</a>
    </div>
  </div>
  <div class="kpis">
    <div class="kpi"><div class="l">Objednávky</div><div class="v"><?= (int)$stats['n'] ?></div></div>
    <div class="kpi"><div class="l">Celkovo nakúpené</div><div class="v"><?= money($stats['spent']) ?></div></div>
    <div class="kpi"><div class="l">Dostupné poukazy</div><div class="v"><?= count($vouchers) ?></div><div class="s"><a href="/ucet/body">Zobraziť</a></div></div>
  </div>
  <div class="card card--flush">
    <div style="display:flex;justify-content:space-between;padding:18px 22px;border-bottom:1px solid #e1e7f0"><h3 style="margin:0">Posledné objednávky</h3><a class="link" href="/ucet/objednavky">Všetky</a></div>
    <?php if (!$orders): ?><p class="muted" style="padding:22px;margin:0">Zatiaľ nemáte žiadne objednávky. <a href="/produkty">Začnite nakupovať</a>.</p><?php else: ?>
    <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Č. objednávky</th><th>Dátum</th><th>Stav</th><th class="num">Suma</th><th></th></tr></thead><tbody>
      <?php foreach ($orders as $o): ?><tr><td><b><?= e($o['number']) ?></b></td><td><?= dt($o['created_at']) ?></td><td><?= status_badge($o['status']) ?></td><td class="num"><b><?= money($o['total']) ?></b></td><td class="num"><a class="link" href="/ucet/objednavky/<?= e($o['number']) ?>">Detail</a></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </div>
</div></div></div>
