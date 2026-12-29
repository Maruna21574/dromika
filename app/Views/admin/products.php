<div class="adm-head"><h1>Produkty</h1><div class="acts"><a class="btn btn--sm" href="/admin/produkty/novy"><?= icon('plus', 16) ?> Nový produkt</a></div></div>
<div class="tabs"><a href="/admin/produkty" class="<?= $f === '' ? 'active' : '' ?>">Všetky</a><a href="/admin/produkty?f=low" class="<?= $f === 'low' ? 'active' : '' ?>">Nízky sklad</a><a href="/admin/produkty?f=sale" class="<?= $f === 'sale' ? 'active' : '' ?>">V akcii</a><a href="/admin/produkty?f=inactive" class="<?= $f === 'inactive' ? 'active' : '' ?>">Neaktívne</a></div>
<form class="filter-bar" method="post" action="/admin/produkty/ceny" style="background:#f4f7fc;padding:14px 16px;border-radius:14px;margin-bottom:14px" onsubmit="return confirm('Prepočítať predajné ceny všetkých produktov s nákupnou cenou?')"><?= csrf_field() ?>
  <b style="margin-right:8px">Hromadná prirážka</b>
  <select class="input" name="cat"><option value="0">Všetky kategórie</option><?php foreach ($cats as $c): if ($c['parent_id']) continue; ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select>
  <input class="input" name="markup" value="40" inputmode="decimal" style="max-width:90px" aria-label="Prirážka %"> <span class="muted">% z nákupnej ceny</span>
  <button class="btn btn--sm btn--ghost" type="submit">Prepočítať predajné ceny</button></form>
<form class="filter-bar" method="get"><input type="hidden" name="f" value="<?= e($f) ?>">
  <input class="input grow" name="q" value="<?= e($q) ?>" placeholder="Hľadať podľa názvu, EAN (čiarový kód), značky, SKU…" autofocus>
  <select class="input" name="cat"><option value="0">Všetky kategórie</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $cat == $c['id'] ? 'selected' : '' ?>><?= $c['parent_id'] ? '— ' : '' ?><?= e($c['name']) ?></option><?php endforeach; ?></select>
  <button class="btn btn--sm">Hľadať</button></form>
<?php if ($products): ?><form id="bulk-del" class="filter-bar" method="post" action="/admin/produkty/zmazat"><?= csrf_field() ?>
  <label class="check"><input type="checkbox" id="pick-all"> <span>Označiť všetky na stránke</span></label>
  <button class="btn btn--sm btn--danger" type="submit" id="bulk-btn" disabled><?= icon('trash', 16) ?> Vymazať vybrané (<span id="pick-n">0</span>)</button></form><?php endif; ?>
<div class="panel"><div class="tbl-wrap"><table class="tbl"><thead><tr><th></th><th>Produkt</th><th>EAN</th><th>Kategória</th><th class="num">Nákupná</th><th class="num">Predajná</th><th class="num">Zisk</th><th>Sklad</th><th>Stav</th><th></th></tr></thead><tbody>
<?php foreach ($products as $p): ?><tr>
  <td><img class="pimg" src="<?= e(product_img($p['image'])) ?>" alt=""></td>
  <td><input type="checkbox" name="ids[]" value="<?= (int)$p['id'] ?>" form="bulk-del" data-pick aria-label="Vybrať produkt" style="float:left;width:18px;height:18px;margin:2px 10px 0 0"><a href="/admin/produkty/<?= (int)$p['id'] ?>"><b><?= e(mb_strimwidth($p['name'], 0, 60, '…')) ?></b></a><br><small class="muted"><?= e($p['brand']) ?></small></td>
  <td><span class="ean"><?= e($p['ean']) ?></span></td><td><?= e($p['category_name'] ?? '—') ?></td>
  <?php $pi = profit_info((float)$p['price'], $p['cost_price'] !== null ? (float)$p['cost_price'] : null, (float)$p['vat_rate']); ?>
  <td class="num"><?= $p['cost_price'] !== null ? money($p['cost_price']) . '<br><small class="muted">bez DPH</small>' : '<span class="muted">–</span>' ?></td>
  <td class="num"><b><?= money($p['price']) ?></b><?= $p['old_price'] ? '<br><small class="muted" style="text-decoration:line-through">' . money($p['old_price']) . '</small>' : '' ?></td>
  <td class="num"><?php if ($pi): ?><b style="color:<?= $pi[1] > 0 ? '#14653f' : '#c0392b' ?>"><?= money($pi[1]) ?></b><br><small class="muted"><?= number_format($pi[2], 1, ',', '') ?> % marža · +<?= number_format($pi[3], 0, ',', '') ?> %</small><?php else: ?><span class="muted">–</span><?php endif; ?></td>
  <td><form class="inline-stock <?= $p['stock'] <= 5 ? 'low' : '' ?>" data-stock="<?= (int)$p['id'] ?>"><input type="number" min="0" value="<?= (int)$p['stock'] ?>" aria-label="Sklad"><button type="submit">OK</button></form></td>
  <td><?= $p['is_active'] ? '<span class="badge badge--paid">Aktívny</span>' : '<span class="badge">Skrytý</span>' ?></td>
  <td class="num"><a class="btn btn--ghost btn--sm" href="/admin/produkty/<?= (int)$p['id'] ?>"><?= icon('edit', 15) ?></a></td></tr><?php endforeach; ?>
<?php if (!$products): ?><tr><td colspan="10" class="muted" style="padding:30px;text-align:center">Žiadne produkty.</td></tr><?php endif; ?></tbody></table></div></div>
<?php if ($pg['pages'] > 1): ?><div class="pager"><?php $cur = $pg['page']; for ($i = 1; $i <= $pg['pages']; $i++): if ($i != 1 && $i != $pg['pages'] && abs($i - $cur) > 2) { if (abs($i - $cur) == 3) echo '<span class="gap">…</span>'; continue; } echo $i == $cur ? '<span class="cur">' . $i . '</span>' : '<a href="' . e(qs(['page' => $i])) . '">' . $i . '</a>'; endfor; ?></div><?php endif; ?>
