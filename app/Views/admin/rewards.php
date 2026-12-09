<div class="adm-head"><h1>Vernostné odmeny</h1><p class="muted mb-0">Zákazníci za body získavajú poukazy. 1 € nákupu = <?= e(setting('points_per_euro')) ?> bod (nastavuje sa v Nastaveniach).</p></div>
<div class="two"><div class="panel"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Odmena</th><th>Typ</th><th class="num">Body</th><th class="num">Vydané</th><th></th></tr></thead><tbody>
<?php $types = ['fixed' => 'Zľava v €', 'percent' => 'Zľava v %', 'free_shipping' => 'Doprava zdarma', 'free_product' => 'Darček']; foreach ($rewards as $r): ?>
<tr style="<?= $r['is_active'] ? '' : 'opacity:.5' ?>"><td><b><?= e($r['name']) ?></b><br><small class="muted"><?= e(Loyalty::describe($r)) ?></small></td><td><?= e($types[$r['type']]) ?></td><td class="num"><b><?= num($r['points_cost']) ?></b></td><td class="num"><?= (int)$r['issued'] ?></td>
<td class="num"><button class="btn btn--ghost btn--sm" type="button" data-edit-reward='<?= e(json_encode($r)) ?>'><?= icon('edit', 15) ?></button></td></tr><?php endforeach; ?></tbody></table></div></div>
<div class="panel" style="position:sticky;top:20px"><div class="p-h"><h3 id="rw-title">Nová odmena</h3></div><div class="p-b"><form method="post" id="rw-form"><?= csrf_field() ?><input type="hidden" name="id" value="0">
  <div class="field"><label>Názov</label><input class="input" name="name" required></div>
  <div class="field"><label>Typ odmeny</label><select class="input" name="type" id="rw-type"><?php foreach ($types as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div class="field" id="rw-value"><label>Hodnota (€ alebo %)</label><input class="input" name="value" inputmode="decimal" value="0"></div>
  <div class="field" id="rw-product" hidden><label>Darčekový produkt</label><select class="input" name="product_id"><option value="">—</option><?php foreach ($giftProducts as $g): ?><option value="<?= (int)$g['id'] ?>"><?= e(mb_strimwidth($g['name'], 0, 60, '…')) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label>Cena v bodoch</label><input class="input" type="number" name="points_cost" min="1" required></div>
  <label class="switch"><input type="checkbox" name="is_active" value="1" checked> Aktívna</label>
  <button class="btn btn--block">Uložiť odmenu</button></form>
  <form method="post" id="rw-del" hidden onsubmit="return confirm('Deaktivovať odmenu?')"><?= csrf_field() ?><input type="hidden" name="id"><input type="hidden" name="action" value="delete"><button class="btn btn--danger btn--sm" style="margin-top:12px">Deaktivovať</button></form></div></div></div>
