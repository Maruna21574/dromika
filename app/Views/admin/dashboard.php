<?php $max = max(1, max($days)); ?>
<div class="adm-head"><h1>Prehľad</h1><div class="acts"><a class="btn btn--sm" href="/admin/produkty/novy"><?= icon('plus', 16) ?> Nový produkt</a><a class="btn btn--sm btn--ghost" href="/admin/objednavky">Objednávky</a></div></div>
<div class="kpis4">
  <div class="kpi kpi--navy"><div class="l">Tržby (30 dní)</div><div class="v"><?= money($k['revenue30']) ?></div><div class="s">dnes <?= money($k['today']) ?></div></div>
  <div class="kpi"><div class="l">Objednávky (30 dní)</div><div class="v"><?= (int)$k['orders30'] ?></div><div class="s">priemer <?= money($k['avg']) ?></div></div>
  <div class="kpi"><div class="l">Zisk (30 dní)</div><div class="v"><?= money($k['profit30']) ?></div><div class="s">marža <?= $k['net30'] > 0 ? number_format($k['profit30'] / $k['net30'] * 100, 1, ',', ' ') : '0' ?> % z predaja bez DPH</div></div>
  <div class="kpi"><div class="l">Na vybavenie</div><div class="v"><?= (int)$k['toProcess'] ?></div><div class="s"><?= (int)$k['awaiting'] ?> čaká na platbu</div></div>
  <div class="kpi"><div class="l">Noví zákazníci (30 dní)</div><div class="v"><?= (int)$k['newCustomers'] ?></div></div>
</div>
<div class="two">
  <div>
    <div class="panel"><div class="p-h"><h3>Tržby za posledných 14 dní</h3></div>
      <div class="chart"><?php foreach ($days as $d => $v): ?><div class="col"><div class="b" style="height:<?= max(2, round($v / $max * 100)) ?>%" data-v="<?= e(money($v)) ?>"></div><span><?= date('j.n.', strtotime($d)) ?></span></div><?php endforeach; ?></div></div>
    <div class="panel"><div class="p-h"><h3>Posledné objednávky</h3><a class="link" href="/admin/objednavky">Všetky</a></div>
      <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Č.</th><th>Zákazník</th><th>Stav</th><th>Platba</th><th class="num">Suma</th></tr></thead><tbody>
      <?php foreach ($recent as $o): ?><tr><td><a href="/admin/objednavky/<?= (int)$o['id'] ?>"><b><?= e($o['number']) ?></b></a><br><small class="muted"><?= dt($o['created_at']) ?></small></td><td><?= e($o['first_name'] . ' ' . $o['last_name']) ?></td><td><?= status_badge($o['status']) ?></td><td><?= status_badge($o['payment_status'], 'pay') ?></td><td class="num"><b><?= money($o['total']) ?></b></td></tr><?php endforeach; ?>
      <?php if (!$recent): ?><tr><td colspan="5" class="muted">Zatiaľ žiadne objednávky.</td></tr><?php endif; ?></tbody></table></div></div>
  </div>
  <div>
    <div class="panel"><div class="p-h"><h3>Nízky sklad</h3><a class="link" href="/admin/produkty?f=low">Zobraziť</a></div>
      <div class="tbl-wrap"><table class="tbl"><tbody><?php foreach ($low as $p): ?><tr><td><a href="/admin/produkty/<?= (int)$p['id'] ?>"><?= e(mb_strimwidth($p['name'], 0, 46, '…')) ?></a><br><span class="ean"><?= e($p['ean']) ?></span></td><td class="num"><span class="badge <?= $p['stock'] <= 0 ? 'badge--cancelled' : 'badge--pending' ?>"><?= (int)$p['stock'] ?> ks</span></td></tr><?php endforeach; ?>
      <?php if (!$low): ?><tr><td class="muted">Sklad je v poriadku.</td></tr><?php endif; ?></tbody></table></div></div>
    <div class="panel"><div class="p-h"><h3>Najpredávanejšie (30 dní)</h3></div>
      <div class="tbl-wrap"><table class="tbl"><tbody><?php foreach ($top as $t): ?><tr><td><?= e(mb_strimwidth($t['name'], 0, 44, '…')) ?><br><span class="ean"><?= e($t['ean']) ?></span></td><td class="num"><b><?= (int)$t['q'] ?> ks</b></td></tr><?php endforeach; ?>
      <?php if (!$top): ?><tr><td class="muted">Zatiaľ bez predajov.</td></tr><?php endif; ?></tbody></table></div></div>
  </div>
</div>
