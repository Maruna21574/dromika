<div class="adm-head"><div><a class="small" href="/admin/objednavky">← Objednávky</a><h1>Objednávka <?= e($o['number']) ?> <?= status_badge($o['status']) ?> <?= status_badge($o['payment_status'], 'pay') ?></h1></div>
  <div class="acts"><?php if ($o['invoice_number']): ?><a class="btn btn--sm" target="_blank" href="/admin/objednavky/<?= (int)$o['id'] ?>/faktura"><?= icon('receipt', 16) ?> Faktúra <?= e($o['invoice_number']) ?></a>
  <?php else: ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="invoice"><button class="btn btn--sm"><?= icon('receipt', 16) ?> Vygenerovať faktúru</button></form><?php endif; ?></div></div>
<div class="two">
<div>
  <div class="panel"><div class="p-h"><h3>Položky</h3></div><div class="tbl-wrap"><table class="tbl o-items"><thead><tr><th></th><th>Produkt / EAN</th><th class="num">Cena</th><th class="num">Ks</th><th class="num">Spolu</th></tr></thead><tbody>
  <?php foreach ($items as $it): $prod = $it['product_id'] ? DB::one('SELECT slug, image FROM products WHERE id = ?', [$it['product_id']]) : null; ?><tr><td class="o-img"><img class="pimg" src="<?= e(product_img($prod['image'] ?? '')) ?>" alt=""></td><td class="o-name"><?php if ($prod): ?><a href="/produkt/<?= e($prod['slug']) ?>" target="_blank"><?= e($it['name']) ?></a><?php else: ?><?= e($it['name']) ?><?php endif; ?><br><span class="ean"><?= e($it['ean']) ?></span></td><td class="num"><?= money($it['unit_price']) ?></td><td class="num"><?= (int)$it['qty'] ?></td><td class="num"><b><?= money($it['unit_price'] * $it['qty']) ?></b></td></tr><?php endforeach; ?>
  <tr><td colspan="4" class="num">Medzisúčet</td><td class="num"><?= money($o['subtotal']) ?></td></tr>
  <?php if ($o['discount'] > 0): ?><tr><td colspan="4" class="num">Zľava</td><td class="num">−<?= money($o['discount']) ?></td></tr><?php endif; ?>
  <tr><td colspan="4" class="num">Doprava – <?= e($o['shipping_label']) ?></td><td class="num"><?= money($o['shipping_price']) ?></td></tr>
  <?php if ($o['payment_fee'] > 0): ?><tr><td colspan="4" class="num">Dobierka</td><td class="num"><?= money($o['payment_fee']) ?></td></tr><?php endif; ?>
  <tr class="o-total"><td colspan="4" class="num"><b>Celkom</b></td><td class="num"><b style="font-size:1.1rem"><?= money($o['total']) ?></b></td></tr>
  <?php $cg = 0; $ng = 0; $known = true; foreach ($items as $it) { if ($it['cost'] === null) { $known = false; continue; } $net = $it['unit_price'] / (1 + $it['vat_rate'] / 100); $ng += $net * $it['qty']; $cg += ($net - $it['cost']) * $it['qty']; } $cg -= $o['discount'] / 1.23; ?>
  <?php if ($ng > 0): ?><tr><td colspan="4" class="num" style="color:#14653f"><b>Zisk z tovaru (bez DPH, po zľavách)</b></td><td class="num"><b style="color:<?= $cg > 0 ? '#14653f' : '#c0392b' ?>"><?= money($cg) ?></b><br><small class="muted"><?= number_format($cg / $ng * 100, 1, ',', '') ?> % marža</small></td></tr><?php endif; ?></tbody></table></div></div>
  <div class="panel"><div class="p-h"><h3>Zákazník a doručenie</h3></div><div class="p-b"><div class="addr">
    <div><h4>Doručenie</h4><address><b><?= e($o['first_name'] . ' ' . $o['last_name']) ?></b><br><?= e($o['street']) ?><br><?= e($o['zip'] . ' ' . $o['city']) ?><br><?= e($o['phone']) ?><br><a href="mailto:<?= e($o['email']) ?>"><?= e($o['email']) ?></a><?= $o['pickup_point'] ? '<br><b>Výdajné miesto:</b> ' . e($o['pickup_point']) : '' ?></address></div>
    <div><h4>Fakturačné údaje</h4><address><?php if ($o['company']): ?><b><?= e($o['company']) ?></b><br>IČO <?= e($o['ico']) ?> · DIČ <?= e($o['dic']) ?><br>IČ DPH <?= e($o['ic_dph']) ?><?php else: ?>Ako doručenie (súkromná osoba)<?php endif; ?></address></div>
  </div><?php if ($o['note']): ?><p style="margin-top:14px"><b>Poznámka zákazníka:</b> <?= e($o['note']) ?></p><?php endif; ?></div></div>
</div>
<div>
  <?php if ($o['shipping_method'] === 'packeta'): $pid = Packeta::packetId((string)$o['tracking_number']); ?>
  <div class="panel"><div class="p-h"><h3>Packeta</h3></div><div class="p-b">
    <?php if ($pid): ?>
      <p style="margin-bottom:14px">Zásielka <b><?= e($o['tracking_number']) ?></b> je vytvorená.</p>
      <a class="btn btn--sm btn--block" target="_blank" href="/admin/objednavky/<?= (int)$o['id'] ?>/stitok"><?= icon('receipt', 16) ?> Stiahnuť štítok (PDF)</a>
    <?php elseif ($o['tracking_number'] !== ''): ?>
      <p class="muted">Objednávka už má ručne zadané číslo zásielky.</p>
    <?php elseif (!Packeta::configured()): ?>
      <p class="muted">Pre odosielanie vyplňte API heslo v <a href="/admin/nastavenia">Nastaveniach</a>.</p>
    <?php else: ?>
      <p style="margin-bottom:12px"><?= e($o['pickup_point']) ?><br><b>Dobierka: <?= $o['payment_method'] === 'cod' && $o['payment_status'] !== 'paid' ? money($o['total']) : 'nie' ?></b></p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="packeta">
        <div class="grid-2"><div class="field"><label>ID výdajného miesta</label><input class="input" name="point_id" value="<?= e(Packeta::pointId((string)$o['pickup_point'])) ?>" required></div>
        <div class="field"><label>Hmotnosť (kg)</label><input class="input" name="weight" inputmode="decimal" value="<?= e(setting('packeta_weight')) ?>" required></div></div>
        <button class="btn btn--accent btn--block" onclick="return confirm('Vytvoriť zásielku v Packete?')"><?= icon('package', 16) ?> Odoslať do Packety</button></form>
    <?php endif; ?>
  </div></div>
  <?php endif; ?>
  <div class="panel"><div class="p-h"><h3>Spracovanie</h3></div><div class="p-b">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status"><div class="field"><label>Stav objednávky</label><select class="input" name="status"><?php foreach (ORDER_STATUS as $k => $l): ?><option value="<?= $k ?>" <?= $o['status'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div><button class="btn btn--sm btn--block">Zmeniť stav</button></form>
    <hr style="border:0;border-top:1px solid #e1e7f0;margin:18px 0">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="tracking"><div class="field"><label>Číslo zásielky</label><input class="input" name="tracking" value="<?= e($o['tracking_number']) ?>" placeholder="Sledovacie číslo"></div><button class="btn btn--sm btn--ghost btn--block">Uložiť</button></form>
    <hr style="border:0;border-top:1px solid #e1e7f0;margin:18px 0">
    <dl class="kv"><dt>Platba</dt><dd><?= Pricing::methodName($o['payment_method']) ?> <?= status_badge($o['payment_status'], 'pay') ?></dd><?php if ($o['gopay_id']): ?><dt>GoPay ID</dt><dd><?= e($o['gopay_id']) ?></dd><?php endif; ?><?php if (!empty($o['stripe_id'])): ?><dt>Stripe ID</dt><dd style="word-break:break-all"><?= e($o['stripe_id']) ?></dd><?php endif; ?><dt>Zaplatené</dt><dd><?= dt($o['paid_at']) ?></dd><dt>Vytvorená</dt><dd><?= dt($o['created_at']) ?></dd><dt>Body zákazníka</dt><dd><?= (int)$o['points_earned'] ?> <?= $o['points_awarded'] ? '(pripísané)' : '(nepripísané)' ?></dd><?php if ($customer): ?><dt>Účet</dt><dd><a href="/admin/zakaznici/<?= (int)$customer['id'] ?>"><?= e($customer['email']) ?></a></dd><?php else: ?><dt>Účet</dt><dd class="muted">Hosť</dd><?php endif; ?></dl>
    <div style="display:flex;gap:8px;margin-top:16px;flex-wrap:wrap">
      <?php if ($o['payment_status'] !== 'paid'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="paid"><button class="btn btn--sm btn--accent" onclick="return confirm('Označiť objednávku ako zaplatenú? Pripíšu sa body a vystaví faktúra.')">Označiť ako zaplatenú</button></form>
      <?php else: ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="unpaid"><button class="btn btn--sm btn--ghost" onclick="return confirm('Označiť ako nezaplatenú?')">Označiť ako nezaplatenú</button></form><?php endif; ?></div>
  </div></div>
</div></div>
