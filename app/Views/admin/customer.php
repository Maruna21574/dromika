<div class="adm-head"><div><a class="small" href="/admin/zakaznici">← Zákazníci</a><h1><?= e($u['first_name'] . ' ' . $u['last_name']) ?></h1></div></div>
<div class="two"><div>
  <div class="panel"><div class="p-h"><h3>Objednávky</h3></div><div class="tbl-wrap"><table class="tbl"><tbody>
    <?php foreach ($orders as $o): ?><tr><td><a href="/admin/objednavky/<?= (int)$o['id'] ?>"><b><?= e($o['number']) ?></b></a></td><td><?= dt($o['created_at']) ?></td><td><?= status_badge($o['status']) ?></td><td class="num"><b><?= money($o['total']) ?></b></td></tr><?php endforeach; ?>
    <?php if (!$orders): ?><tr><td class="muted">Žiadne objednávky.</td></tr><?php endif; ?></tbody></table></div></div>
  <div class="panel"><div class="p-h"><h3>História bodov</h3></div><div class="tbl-wrap"><table class="tbl"><tbody>
    <?php foreach ($ledger as $l): ?><tr><td><?= dt($l['created_at']) ?></td><td><?= e($l['reason']) ?></td><td class="num"><b style="color:<?= $l['delta'] > 0 ? '#12805c' : '#c8342f' ?>"><?= $l['delta'] > 0 ? '+' : '' ?><?= (int)$l['delta'] ?></b></td></tr><?php endforeach; ?>
    <?php if (!$ledger): ?><tr><td class="muted">Žiadne pohyby.</td></tr><?php endif; ?></tbody></table></div></div>
</div><div>
  <div class="panel"><div class="p-h"><h3>Údaje</h3></div><div class="p-b"><dl class="kv"><dt>E-mail</dt><dd><?= e($u['email']) ?></dd><dt>Telefón</dt><dd><?= e($u['phone'] ?: '—') ?></dd><dt>Adresa</dt><dd><?= e(trim($u['street'] . ', ' . $u['zip'] . ' ' . $u['city'], ', ') ?: '—') ?></dd><?php if ($u['company']): ?><dt>Firma</dt><dd><?= e($u['company']) ?><br>IČO <?= e($u['ico']) ?></dd><?php endif; ?><dt>Registrácia</dt><dd><?= dt($u['created_at']) ?></dd><dt>Posledné prihlásenie</dt><dd><?= dt($u['last_login_at']) ?></dd><dt>Body</dt><dd><b style="font-size:1.2rem"><?= num($u['points']) ?></b> (celkovo <?= num($u['points_lifetime']) ?>)</dd></dl></div></div>
  <div class="panel"><div class="p-h"><h3>Upraviť body</h3></div><div class="p-b"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="points">
    <div class="field"><label>Zmena (+ / −)</label><input class="input" type="number" name="delta" placeholder="napr. 50 alebo -20" required></div>
    <div class="field"><label>Dôvod</label><input class="input" name="reason" placeholder="napr. Kompenzácia"></div><button class="btn btn--sm btn--block">Uložiť</button></form></div></div>
</div></div>
