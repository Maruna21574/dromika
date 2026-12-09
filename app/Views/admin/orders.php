<div class="adm-head"><h1>Objednávky</h1></div>
<div class="tabs"><a href="/admin/objednavky" class="<?= $st === '' ? 'active' : '' ?>">Všetky</a>
<?php foreach (ORDER_STATUS as $k => $l): ?><a href="/admin/objednavky?status=<?= $k ?>" class="<?= $st === $k ? 'active' : '' ?>"><?= e($l) ?><small><?= (int)($counts[$k] ?? 0) ?></small></a><?php endforeach; ?></div>
<form class="filter-bar" method="get"><input type="hidden" name="status" value="<?= e($st) ?>">
  <input class="input grow" name="q" value="<?= e($q) ?>" placeholder="Hľadať: č. objednávky, e-mail, priezvisko, č. faktúry…">
  <select class="input" name="pay"><option value="">Všetky platby</option><?php foreach (PAY_STATUS as $k => $l): ?><option value="<?= $k ?>" <?= $pay === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
  <button class="btn btn--sm">Filtrovať</button></form>
<div class="panel"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Č. objednávky</th><th>Dátum</th><th>Zákazník</th><th>Stav</th><th>Platba</th><th>Faktúra</th><th class="num">Suma</th></tr></thead><tbody>
<?php foreach ($orders as $o): ?><tr><td><a href="/admin/objednavky/<?= (int)$o['id'] ?>"><b><?= e($o['number']) ?></b></a></td><td><?= dt($o['created_at']) ?></td><td><?= e($o['first_name'] . ' ' . $o['last_name']) ?><br><small class="muted"><?= e($o['email']) ?></small></td><td><?= status_badge($o['status']) ?></td><td><?= status_badge($o['payment_status'], 'pay') ?><br><small class="muted"><?= $o['payment_method'] === 'cod' ? 'Dobierka' : 'GoPay' ?></small></td><td><?= $o['invoice_number'] ? e($o['invoice_number']) : '<span class="muted">—</span>' ?></td><td class="num"><b><?= money($o['total']) ?></b></td></tr><?php endforeach; ?>
<?php if (!$orders): ?><tr><td colspan="7" class="muted" style="padding:30px;text-align:center">Žiadne objednávky.</td></tr><?php endif; ?></tbody></table></div></div>
<?php if ($pg['pages'] > 1): ?><div class="pager"><?php for ($i = 1; $i <= $pg['pages']; $i++): ?><?= $i == $pg['page'] ? '<span class="cur">' . $i . '</span>' : '<a href="' . e(qs(['page' => $i])) . '">' . $i . '</a>' ?><?php endfor; ?></div><?php endif; ?>
