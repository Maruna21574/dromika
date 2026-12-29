<?php $nItems = array_sum(array_column($lines, 'qty')); ?>
<div class="container page cart-page">
  <?php if (!$lines): ?>
    <div class="cart-empty">
      <div class="ce-ic"><?= icon('cart', 44) ?></div>
      <h1>Váš košík je prázdny</h1>
      <p>Pridajte si produkty a pokračujte k objednávke. Za každý nákup získate body.</p>
      <a class="btn btn--lg" href="/produkty">Prejsť do obchodu <?= icon('arrow-right', 18) ?></a>
    </div>
  <?php else: ?>
  <div class="co-head"><h1>Košík</h1><span class="co-count"><?= (int)$nItems ?> <?= $nItems === 1 ? 'kus' : ($nItems < 5 ? 'kusy' : 'kusov') ?></span>
    <ol class="co-steps"><li class="on"><i>1</i> Košík</li><li><i>2</i> Doručenie a platba</li><li><i>3</i> Dokončenie</li></ol></div>

  <div class="cart-layout">
    <form method="post" action="/kosik/upravit" id="cart-form" class="cl-list">
      <?= csrf_field() ?>
      <?php foreach ($lines as $l): $p = $l['product']; ?>
        <article class="cl">
          <a class="cl-img" href="/produkt/<?= e($p['slug']) ?>"><img src="<?= e(product_img($p['image'])) ?>" alt="" loading="lazy"></a>
          <div class="cl-main">
            <?php if ($p['brand']): ?><span class="cl-brand"><?= e($p['brand']) ?></span><?php endif; ?>
            <a class="cl-name" href="/produkt/<?= e($p['slug']) ?>"><?= e($p['name']) ?></a>
            <span class="cl-meta"><?= money($p['price']) ?> / ks<?= $p['stock'] <= 5 ? ' · <b class="warn">posledné ' . (int)$p['stock'] . ' ks</b>' : '' ?></span>
          </div>
          <div class="qty-sm"><button type="button" data-step="-1" aria-label="Menej"><?= icon('minus', 16) ?></button><input type="number" name="qty[<?= (int)$p['id'] ?>]" value="<?= (int)$l['qty'] ?>" min="0" max="<?= (int)$p['stock'] ?>" aria-label="Množstvo"><button type="button" data-step="1" aria-label="Viac"><?= icon('plus', 16) ?></button></div>
          <div class="cl-sum"><?= money($l['total']) ?></div>
          <button type="submit" class="cl-rm" formaction="/kosik/odobrat" name="product_id" value="<?= (int)$p['id'] ?>" aria-label="Odstrániť <?= e($p['name']) ?>"><?= icon('close', 18) ?></button>
        </article>
      <?php endforeach; ?>
      <section class="cx" id="extra">
        <div class="cx-h"><span class="cx-ic"><?= icon('plus', 22) ?></span><div><b>Nenašli ste u nás všetko, čo potrebujete?</b><span>Napíšte, čo ešte potrebujete a koľko kusov. Zoženieme to a doručíme vám to spolu s touto objednávkou. Cenu potvrdíme e-mailom.</span></div></div>
        <?php foreach (($_SESSION['cart_extra'] ?? []) as $i => $x): ?>
          <div class="cx-row"><span><?= icon('check', 16) ?> <b><?= e($x['text']) ?></b></span><em><?= e($x['qty']) ?></em><button type="submit" formaction="/kosik/poziadavka" name="remove" value="<?= (int)$i ?>" aria-label="Odstrániť">×</button></div>
        <?php endforeach; ?>
        <div class="cx-new" id="cx-new">
          <div class="cx-line"><input class="input" name="extra_text[]" placeholder="Čo potrebujete? (napr. Ariel kapsuly 40 ks)" maxlength="160"><input class="input qty" name="extra_qty[]" placeholder="Koľko? (2 ks)" maxlength="30"></div>
        </div>
        <div class="cx-act"><button type="button" class="btn btn--ghost btn--sm" id="cx-more"><?= icon('plus', 16) ?> Pridať ďalší tovar</button><button type="submit" class="btn btn--sm" formaction="/kosik/poziadavka">Pridať k objednávke</button></div>
      </section>
      <a class="link back" href="/produkty"><?= icon('chevron-left', 16) ?> Pokračovať v nákupe</a>
      <?= View::partial('partials/seller') ?>
    </form>

    <aside class="sum-panel">
      <h3>Súhrn objednávky</h3>
      <?php if ($q['free_shipping'] || $q['subtotal'] >= $q['free_from']): ?>
        <div class="ship-meter done"><div class="sm-top"><span>Dopravu máte zadarmo</span><b><?= icon('check', 18) ?></b></div><div class="bar"><i style="width:100%"></i></div></div>
      <?php else: $pct = min(100, round($q['subtotal'] / $q['free_from'] * 100)); ?>
        <div class="ship-meter"><div class="sm-top"><span>Do dopravy zadarmo chýba</span><b><?= money($q['missing_for_free']) ?></b></div><div class="bar"><i style="width:<?= $pct ?>%"></i></div><div class="sm-ends"><span><?= money($q['subtotal']) ?></span><span><?= money($q['free_from']) ?></span></div></div>
      <?php endif; ?>
      <div class="row"><span>Medzisúčet</span><span><?= money($q['subtotal']) ?></span></div>
      <div class="row"><span>Doprava</span><span class="muted">od <?= money(min(Pricing::shippingPrice('courier'), Pricing::shippingPrice('packeta'))) ?></span></div>
      <div class="row total"><span>Spolu s DPH</span><span><?= money($q['subtotal']) ?></span></div>
      <?php if ($q['points'] > 0): ?><div class="earn"><?= icon('award', 20) ?><span>Za nákup získate <b><?= (int)$q['points'] ?> bodov</b><?= Auth::check() ? '' : ' (po prihlásení)' ?></span></div><?php endif; ?>
      <a class="btn btn--light btn--lg btn--block go" href="/pokladna">Pokračovať k pokladni <?= icon('arrow-right', 18) ?></a>
      <?= pay_logos() ?>
      <ul class="trust"><li><?= icon('lock', 16) ?> <?= Pricing::onlineAvailable() ? 'Bezpečná platba cez ' . Pricing::providerNames() : 'Platba dobierkou' ?></li><li><?= icon('refresh', 16) ?> 14 dní na vrátenie</li><li><?= icon('truck', 16) ?> Doručenie do 1–3 pracovných dní</li></ul>
    </aside>
  </div>
  <?php endif; ?>
  <script>document.getElementById('cx-more')&&document.getElementById('cx-more').addEventListener('click',()=>{const n=document.getElementById('cx-new'),c=n.firstElementChild.cloneNode(true);c.querySelectorAll('input').forEach(i=>i.value='');n.appendChild(c);c.querySelector('input').focus();});</script>

  <?php if ($suggest): ?>
  <section class="rec">
    <div class="sec-head"><div><h2><?= $lines ? 'K nákupu sa hodí' : 'Odporúčame' ?></h2><p>Produkty, ktoré zákazníci pridávajú k podobným objednávkam.</p></div>
      <div class="sl-arrows"><button type="button" data-sl-prev aria-label="Späť"><?= icon('chevron-left', 20) ?></button><button type="button" data-sl-next aria-label="Ďalej"><?= icon('chevron-right', 20) ?></button></div></div>
    <div class="slider" data-slider><?php foreach ($suggest as $p): ?><div class="sl-item"><?php include __DIR__ . '/../shop/_card.php'; ?></div><?php endforeach; ?></div>
  </section>
  <?php endif; ?>
</div>
