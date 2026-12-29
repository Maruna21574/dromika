<?php
$flow = ['pending' => 'Prijatá', 'processing' => 'Spracováva sa', 'shipped' => 'Odoslaná', 'completed' => 'Doručená'];
$keys = array_keys($flow); $curIdx = array_search($o['status'], $keys);
if ($o['status'] === 'pending' && $o['payment_status'] === 'paid') $curIdx = 1;
?>
<div class="container page"><nav class="breadcrumbs"><a href="/ucet">Môj účet</a> <?= icon('chevron-right') ?><a href="/ucet/objednavky">Objednávky</a> <?= icon('chevron-right') ?><span><?= e($o['number']) ?></span></nav>
<h1>Objednávka č. <?= e($o['number']) ?> <?= status_badge($o['status']) ?></h1>
<div class="acc"><?php include __DIR__ . '/_nav.php'; ?>
<div>
  <div class="card">
    <div class="timeline <?= $o['status'] === 'cancelled' ? 'cancelled' : '' ?>">
      <?php foreach ($keys as $i => $k): $cls = $o['status'] === 'cancelled' ? '' : ($curIdx !== false && $i < $curIdx ? 'done' : ($i === $curIdx ? 'cur' : '')); ?><div class="st <?= $cls ?>"><?= e($flow[$k]) ?></div><?php endforeach; ?>
    </div>
    <div class="addr">
      <div><h4>Doručovacia adresa</h4><address><?= e($o['first_name'] . ' ' . $o['last_name']) ?><br><?= e($o['street']) ?><br><?= e($o['zip'] . ' ' . $o['city']) ?><br><?= e($o['phone']) ?></address></div>
      <div><h4>Doprava a platba</h4><address><?= e($o['shipping_label']) ?><?= $o['pickup_point'] ? '<br>' . e($o['pickup_point']) : '' ?><br><?= $o['payment_method'] === 'cod' ? 'Dobierka' : 'Platba online (' . Pricing::methodName($o['payment_method']) . ')' ?> · <?= status_badge($o['payment_status'], 'pay') ?><?= $o['tracking_number'] ? '<br>Č. zásielky: <b>' . e($o['tracking_number']) . '</b>' : '' ?></address></div>
    </div>
  </div>
  <div class="card card--flush o-card"><div class="tbl-wrap"><table class="tbl o-items"><thead><tr><th></th><th>Produkt</th><th class="num">Cena</th><th class="num">Ks</th><th class="num">Spolu</th></tr></thead><tbody>
    <?php foreach ($items as $it): $prod = $it['product_id'] ? DB::one('SELECT slug, image FROM products WHERE id = ?', [$it['product_id']]) : null; $url = $prod ? '/produkt/' . $prod['slug'] : null; ?>
      <tr><td class="o-img"><?= $url ? '<a href="' . e($url) . '">' : '' ?><img class="pimg" src="<?= e(product_img($prod['image'] ?? '')) ?>" alt=""><?= $url ? '</a>' : '' ?></td><td class="o-name"><?= $url ? '<a href="' . e($url) . '">' . e($it['name']) . '</a>' : e($it['name']) ?><small class="muted">EAN <?= e($it['ean']) ?></small></td><td class="num"><?= money($it['unit_price']) ?></td><td class="num"><?= (int)$it['qty'] ?></td><td class="num"><b><?= money($it['unit_price'] * $it['qty']) ?></b></td></tr>
    <?php endforeach; ?>
    <tr><td colspan="4" class="num">Doprava</td><td class="num"><?= money($o['shipping_price']) ?></td></tr>
    <?php if ($o['payment_fee'] > 0): ?><tr><td colspan="4" class="num">Dobierka</td><td class="num"><?= money($o['payment_fee']) ?></td></tr><?php endif; ?>
    <?php if ($o['discount'] > 0): ?><tr><td colspan="4" class="num">Zľava</td><td class="num">−<?= money($o['discount']) ?></td></tr><?php endif; ?>
    <tr class="o-total"><td colspan="4" class="num"><b>Spolu</b></td><td class="num"><b style="font-size:1.1rem"><?= money($o['total']) ?></b></td></tr>
  </tbody></table></div></div>
  <div style="display:flex;gap:12px;flex-wrap:wrap">
    <?php if ($o['invoice_number']): ?><a class="btn" href="/ucet/objednavky/<?= e($o['number']) ?>/faktura" target="_blank"><?= icon('receipt', 18) ?> Zobraziť faktúru <?= e($o['invoice_number']) ?></a><?php endif; ?>
    <?php if ($o['payment_method'] !== 'cod' && $o['payment_status'] !== 'paid' && $o['status'] !== 'cancelled'): ?><a class="btn btn--accent" href="/platba/znova/<?= e($o['number']) ?>"><?= icon('card', 18) ?> Zaplatiť</a><?php endif; ?>
    <?php if ($o['points_earned'] > 0): ?><span class="badge" style="align-self:center;background:#fffaf0;color:#7a5a0a"><?= $o['points_awarded'] ? 'Pripísané' : 'Po úhrade získate' ?> <?= (int)$o['points_earned'] ?> bodov</span><?php endif; ?>
  </div>
</div></div></div>
