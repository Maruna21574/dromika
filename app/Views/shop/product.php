<?php
$out = (int)$prod['stock'] <= 0;
$off = ($prod['old_price'] && $prod['old_price'] > $prod['price']) ? (int)round((1 - $prod['price'] / $prod['old_price']) * 100) : 0;
$ld = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $prod['name'], 'gtin' => $prod['ean'], 'sku' => $prod['sku'] ?: $prod['ean'],
  'image' => array_map(fn($i) => abs_url(product_img($i)), $images ?: [$prod['image']]),
  'offers' => ['@type' => 'Offer', 'priceCurrency' => 'EUR', 'price' => number_format($prod['price'], 2, '.', ''), 'availability' => $out ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock', 'url' => abs_url('/produkt/' . $prod['slug']),
    'priceValidUntil' => date('Y-12-31'), 'itemCondition' => 'https://schema.org/NewCondition',
    'seller' => ['@type' => 'Organization', 'name' => 'Dromika'],
    'shippingDetails' => ['@type' => 'OfferShippingDetails',
      'shippingRate' => ['@type' => 'MonetaryAmount', 'value' => number_format($prod['price'] >= (float)setting('free_shipping_from') ? 0 : min(Pricing::shippingPrice('courier'), Pricing::shippingPrice('packeta')), 2, '.', ''), 'currency' => 'EUR'],
      'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'SK'],
      'deliveryTime' => ['@type' => 'ShippingDeliveryTime', 'handlingTime' => ['@type' => 'QuantitativeValue', 'minValue' => 0, 'maxValue' => 1, 'unitCode' => 'DAY'], 'transitTime' => ['@type' => 'QuantitativeValue', 'minValue' => 1, 'maxValue' => 3, 'unitCode' => 'DAY']]],
    'hasMerchantReturnPolicy' => ['@type' => 'MerchantReturnPolicy', 'applicableCountry' => 'SK', 'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow', 'merchantReturnDays' => 14, 'returnMethod' => 'https://schema.org/ReturnByMail', 'returnFees' => 'https://schema.org/ReturnFeesCustomerResponsibility', 'merchantReturnLink' => abs_url('/odstupenie-od-zmluvy')]]];
$ld['mpn'] = $prod['sku'] ?: $prod['ean'];
$rt = rating_of((int)$prod['id']);
$revs = DB::all("SELECT * FROM reviews WHERE product_id = ? AND status = 'approved' ORDER BY created_at DESC LIMIT 30", [$prod['id']]);
$canRate = false; $mine = null;
if (Auth::check()) { $canRate = (bool)DB::val("SELECT 1 FROM orders o JOIN order_items i ON i.order_id = o.id WHERE o.user_id = ? AND i.product_id = ? AND i.is_gift = 0 AND o.status <> 'cancelled' LIMIT 1", [Auth::id(), $prod['id']]); $mine = DB::one('SELECT * FROM reviews WHERE product_id = ? AND user_id = ?', [$prod['id'], Auth::id()]); }
if ($rt) { $ld['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $rt['avg'], 'reviewCount' => $rt['n']]; $ld['review'] = array_map(fn($r) => ['@type' => 'Review', 'author' => ['@type' => 'Person', 'name' => $r['author']], 'datePublished' => substr($r['created_at'], 0, 10), 'reviewBody' => $r['body'], 'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (int)$r['rating'], 'bestRating' => 5]], array_slice($revs, 0, 5)); }
if ($prod['brand']) $ld['brand'] = ['@type' => 'Brand', 'name' => $prod['brand']];
if (trim((string)$prod['description'])) $ld['description'] = mb_substr(preg_replace('/\s+/u', ' ', $prod['description']), 0, 500);
$props = lines_list($prod['properties']);
$descHtml = render_description($prod['description']);
?>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php $bc = [['Domov', '/']]; if ($parent) $bc[] = [$parent['name'], '/kategoria/' . $parent['slug']]; $bc[] = [$prod['name'], '/produkt/' . $prod['slug']]; ?>
<script type="application/ld+json"><?= json_encode(["@context" => "https://schema.org", "@type" => "BreadcrumbList", "itemListElement" => array_map(fn($b, $i) => ["@type" => "ListItem", "position" => $i + 1, "name" => $b[0], "item" => abs_url($b[1])], $bc, array_keys($bc))], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>

<div class="container pd">
  <nav class="breadcrumbs"><a href="/">Domov</a> <?= icon('chevron-right') ?>
    <?php if ($parent): ?><a href="/kategoria/<?= e($parent['slug']) ?>"><?= e($parent['name']) ?></a> <?= icon('chevron-right') ?><?php endif; ?>
    <?php if ($prod['category_slug']): ?><a href="/kategoria/<?= e($prod['category_slug']) ?>"><?= e($prod['category_name']) ?></a><?php endif; ?></nav>

  <div class="pd-grid">
    <!-- galéria -->
    <div class="pd-gallery">
      <?php if (count($images) > 1): ?>
      <div class="pd-thumbs"><?php foreach ($images as $k => $im): ?><button type="button" class="<?= $k === 0 ? 'on' : '' ?>" data-img="<?= e(product_img($im)) ?>" aria-label="Obrázok <?= $k + 1 ?>"><img src="<?= e(product_img($im)) ?>" alt=""></button><?php endforeach; ?></div>
      <?php endif; ?>
      <div class="pd-stage">
        <?php if ($out): ?><span class="tag tag--out">Vypredané</span><?php elseif ($off): ?><span class="tag">−<?= $off ?> %</span><?php endif; ?>
        <div class="pd-act">
          <button type="button" class="pd-act-b wish-btn" data-wish="<?= (int)$prod['id'] ?>" aria-label="Pridať do nákupného zoznamu" aria-pressed="false" title="Pridať do nákupného zoznamu"><?= icon('heart', 22) ?></button>
          <div class="share-w"><button type="button" class="pd-act-b" id="share-btn" aria-label="Zdieľať produkt" aria-haspopup="true" title="Zdieľať"><?= icon('share', 21) ?></button>
            <div class="share-menu" id="share-menu" hidden>
              <?php $su = urlencode(abs_url('/produkt/' . $prod['slug'])); $st = urlencode($prod['name']); ?>
              <a href="https://wa.me/?text=<?= $st ?>%20<?= $su ?>" target="_blank" rel="noopener">WhatsApp</a>
              <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $su ?>" target="_blank" rel="noopener">Facebook</a>
              <a href="mailto:?subject=<?= $st ?>&body=<?= $su ?>">E-mail</a>
              <button type="button" id="share-copy">Kopírovať odkaz</button>
            </div></div>
        </div>
        <img id="main-img" src="<?= e(product_img($images[0] ?? $prod['image'])) ?>" alt="<?= e($prod['name']) ?>" width="640" height="640">
      </div>
    </div>

    <!-- informácie -->
    <div class="pd-info">
      <?php if ($prod['brand']): ?><a class="pd-brand" href="/produkty?brand[]=<?= urlencode($prod['brand']) ?>"><?= e($prod['brand']) ?> <?= icon('arrow-right', 14) ?></a><?php endif; ?>
      <h1><?= e($prod['name']) ?></h1>
      <?php if ($rt): ?><a class="pd-rate" href="#hodnotenia"><?= stars($rt['avg']) ?> <b><?= number_format($rt['avg'], 1, ',', '') ?></b> <span>(<?= $rt['n'] ?> <?= $rt['n'] === 1 ? 'hodnotenie' : ($rt['n'] < 5 ? 'hodnotenia' : 'hodnotení') ?>)</span></a><?php else: ?><a class="pd-rate norate" href="#hodnotenia"><?= stars(0) ?> <span>Zatiaľ bez hodnotenia – buďte prvý, kto ohodnotí</span></a><?php endif; ?>
      <div class="pd-chips">
        <?php if ($prod['unit_info']): ?><span><?= icon('box', 16) ?> <?= e($prod['unit_info']) ?></span><?php endif; ?>
        <span><?= icon('barcode', 16) ?> EAN <?= e($prod['ean']) ?></span>
      </div>

      <?php $ex = trim(preg_split("/\n\s*\n/u", trim((string)$prod['description']))[0] ?? ''); if (mb_strlen($ex) > 40): ?>
      <p class="pd-lead"><?= e(mb_strlen($ex) > 230 ? rtrim(mb_substr($ex, 0, 230), " ,.;") . '…' : $ex) ?> <a href="#popis">Viac o produkte</a></p>
      <?php endif; ?>
      <?php if ($variants && ($variants['variants'] || $variants['sizes'])): ?>
      <div class="pd-opts">
        <?php if ($variants['variants']): ?><div class="pdo"><div class="pdo-t">Varianta: <b><?= e($variants['current']['variant']) ?></b> <span class="muted">· <?= count($variants['variants']) ?> možností</span></div>
          <?php $vl = $variants['variants']; ?>
          <div class="vscroll" data-vscroll><button type="button" class="vs-btn prev" aria-label="Predchádzajúce" hidden><?= icon('chevron-left', 18) ?></button>
            <div class="vs-track"><?php foreach ($vl as $v): ?><a class="vt <?= $v['on'] ? 'on' : '' ?> <?= $v['stock'] <= 0 ? 'na' : '' ?>" href="/produkt/<?= e($v['slug']) ?>" <?= $v['on'] ? 'aria-current="true"' : '' ?>><span class="vt-img"><?php if ($v['image']): ?><img src="<?= e(product_img($v['image'])) ?>" alt="" loading="lazy"><?php endif; ?></span><span class="vt-l"><?= e($v['label']) ?></span></a><?php endforeach; ?></div>
            <button type="button" class="vs-btn next" aria-label="Ďalšie" hidden><?= icon('chevron-right', 18) ?></button></div>
        </div><?php endif; ?>
        <?php if ($variants['sizes']): ?><div class="pdo"><div class="pdo-t">Balenie: <b><?= e($variants['current']['size']) ?></b></div>
          <div class="pdo-list"><?php foreach ($variants['sizes'] as $s): ?><a class="chip chip--size <?= $s['on'] ? 'on' : '' ?> <?= $s['stock'] <= 0 ? 'na' : '' ?>" href="/produkt/<?= e($s['slug']) ?>"><b><?= e($s['label']) ?></b><small><?= money($s['price']) ?></small></a><?php endforeach; ?></div></div><?php endif; ?>
      </div>
      <?php endif; ?>

      <div class="pd-price">
        <div class="now"><?= money($prod['price']) ?></div>
        <?php if ($off): ?><div class="was"><s><?= money($prod['old_price']) ?></s><b>Ušetríte <?= money($prod['old_price'] - $prod['price']) ?></b></div><?php endif; ?>
        <div class="vat">vrátane DPH <?= rtrim(rtrim(number_format($prod['vat_rate'], 1), '0'), '.') ?> %</div>
      </div>

      <div class="pd-avail <?= $out ? 'out' : '' ?>">
        <?php if ($out): ?><i></i><div><b>Momentálne nie je skladom</b><span>Skúste podobné produkty nižšie.</span></div>
        <?php else: ?><i></i><div><b>Skladom<?= $prod['stock'] <= 5 ? ' – posledné ' . (int)$prod['stock'] . ' ks' : '' ?></b><span>Doručenie <?= e(delivery_estimate()) ?></span></div><?php endif; ?>
      </div>

      <form method="post" action="/kosik/pridat" data-add class="pd-buy" id="buy">
        <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$prod['id'] ?>">
        <div class="stepper"><button type="button" data-qty="-1" aria-label="Menej"><?= icon('minus', 18) ?></button><input type="number" name="qty" value="1" min="1" max="<?= max(1, (int)$prod['stock']) ?>" aria-label="Množstvo"><button type="button" data-qty="1" aria-label="Viac"><?= icon('plus', 18) ?></button></div>
        <button class="btn btn--lg buy-btn" type="submit" <?= $out ? 'disabled' : '' ?>><?= icon('cart', 20) ?> Pridať do košíka</button>
      </form>

      <?php if (!$out && $points > 0): ?>
      <a class="pd-points" href="/vernostny-program"><span class="pp-ic"><?= icon('award', 22) ?></span><span><b>+<?= (int)$points ?> bodov</b> za tento produkt<small>Body vymeníte za zľavy, dopravu zdarma alebo darček</small></span><?= icon('chevron-right', 18) ?></a>
      <?php endif; ?>

      <?= pay_logos(["gopay","visa","mastercard","applepay","googlepay"], "pay-logos pd-pay") ?>
      <div class="pd-assure">
        <div><?= icon('truck', 22) ?><b>Doprava od <?= money(min(Pricing::shippingPrice('courier'), Pricing::shippingPrice('packeta'))) ?></b><span>zadarmo nad <?= money(setting('free_shipping_from')) ?></span></div>
        <div><?= icon('shield', 22) ?><b>Bezpečná platba</b><span>karta, Apple Pay, Google Pay</span></div>
        <div><?= icon('refresh', 22) ?><b>14 dní na vrátenie</b><span>bez udania dôvodu</span></div>
      </div>

    </div>
  </div>

  <section class="pd-tabs" id="popis" data-tabs>
    <div class="pt-nav" role="tablist">
      <button type="button" role="tab" class="on" data-tab="popis">Popis a parametre</button>
      <button type="button" role="tab" data-tab="hodnotenia">Hodnotenia<?php if ($rt): ?> <small><?= (int)$rt['n'] ?></small><?php endif; ?></button>
      <button type="button" role="tab" data-tab="doprava">Doprava a vrátenie</button>
    </div>

    <div class="pt-panel pt-desc on" data-panel="popis">
      <div class="pt-text">
        <?php if ($descHtml): ?><div class="prose-sm"><?= $descHtml ?></div><?php endif; ?>
        <?php if ($props): ?><h3>Vlastnosti</h3><ul class="checks"><?php foreach ($props as $l): ?><li><?= icon('check', 18) ?><span><?= e($l) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
        <?php if (trim((string)$prod['ingredients'])): ?><h3>Zloženie</h3><p><?= nl2br(e($prod['ingredients'])) ?></p><?php endif; ?>
        <?php if (trim((string)$prod['storage'])): ?><h3>Skladovanie a upozornenia</h3><p><?= nl2br(e($prod['storage'])) ?></p><?php endif; ?>
        <?php if (!$descHtml && !$props): ?><p class="muted">Popis k tomuto produktu zatiaľ nemáme.</p><?php endif; ?>
      </div>
      <aside class="pt-specs">
        <h3>Parametre</h3>
        <dl>
          <div><dt>Značka</dt><dd><?= e($prod['brand'] ?: '—') ?></dd></div>
          <div><dt>Kategória</dt><dd><?= e($prod['category_name'] ?? '—') ?></dd></div>
          <?php if ($prod['unit_info']): ?><div><dt>Balenie</dt><dd><?= e($prod['unit_info']) ?></dd></div><?php endif; ?>
          <div><dt>EAN</dt><dd><?= e($prod['ean']) ?></dd></div>
          <?php if ($prod['sku']): ?><div><dt>Kód produktu</dt><dd><?= e($prod['sku']) ?></dd></div><?php endif; ?>
        </dl>
      </aside>
    </div>

    <div class="pt-panel pd-reviews" data-panel="hodnotenia" id="hodnotenia">
      <?php if ($rt): ?>
        <div class="rv-sum"><b><?= number_format($rt['avg'], 1, ',', '') ?></b><div><?= stars($rt['avg']) ?><small><?= $rt['n'] ?> overených nákupov</small></div></div>
        <?php foreach ($revs as $r): ?><article class="rv"><div class="rv-h"><?= stars((float)$r['rating']) ?> <b><?= e($r['author']) ?></b> <small>· overený nákup · <?= e(date('j. n. Y', strtotime($r['created_at']))) ?></small></div><?php if ($r['title']): ?><h3><?= e($r['title']) ?></h3><?php endif; ?><p><?= nl2br(e($r['body'])) ?></p></article><?php endforeach; ?>
      <?php else: ?>
        <div class="rv-empty"><span class="rv-stars" aria-hidden="true">★★★★★</span><h3>Zatiaľ bez hodnotenia</h3><p>Hodnotiť môžu zákazníci, ktorí si produkt u nás objednali.</p>
          <?php if (!Auth::check()): ?><a class="btn btn--sm" href="/prihlasenie">Prihlásiť sa a ohodnotiť</a><?php endif; ?></div>
      <?php endif; ?>
      <?php if ($canRate): ?>
    <form class="rv-form" method="post" action="/produkt/<?= e($prod['slug']) ?>/hodnotenie"><?= csrf_field() ?>
      <h3><?= $mine ? 'Upraviť vaše hodnotenie' : 'Ohodnoťte tento produkt' ?></h3>
      <div class="rv-pick" role="radiogroup" aria-label="Hodnotenie"><?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" id="rt<?= $i ?>" name="rating" value="<?= $i ?>" <?= ($mine['rating'] ?? 0) == $i ? 'checked' : '' ?> required><label for="rt<?= $i ?>" title="<?= $i ?> z 5">★</label><?php endfor; ?></div>
      <div class="field"><input class="input" name="title" maxlength="120" placeholder="Nadpis (nepovinné)" value="<?= e($mine['title'] ?? '') ?>"></div>
      <div class="field"><textarea class="input" name="body" rows="4" required minlength="5" maxlength="1500" placeholder="Ako ste s produktom spokojní?"><?= e($mine['body'] ?? '') ?></textarea></div>
      <button class="btn" type="submit">Odoslať hodnotenie</button>
    </form>
      <?php elseif ($rt && !Auth::check()): ?><p class="muted small"><a href="/prihlasenie">Prihláste sa</a> a ohodnoťte produkt, ktorý ste si u nás kúpili.</p><?php endif; ?>
    </div>

    <div class="pt-panel" data-panel="doprava">
      <div class="pt-ship">
        <div><?= icon('truck', 22) ?><b>Kuriér na adresu</b><span><?= money(setting('ship_courier')) ?></span></div>
        <div><?= icon('truck', 22) ?><b>Kuriér – Žilinský kraj</b><span><?= money(setting('ship_zilina')) ?></span></div>
        <div><?= icon('package', 22) ?><b>Zásielkovňa</b><span><?= money(setting('ship_packeta')) ?></span></div>
        <div><?= icon('refresh', 22) ?><b>Vrátenie do 14 dní</b><span>bez udania dôvodu</span></div>
      </div>
      <p>Nad <b><?= money(setting('free_shipping_from')) ?></b> je doprava zadarmo. Vrátiť nemožno rozbalený hygienický tovar. <a href="/doprava-a-platba">Viac informácií</a></p>
    </div>
  </section>

  <?php if ($related): ?>
  <section class="section" style="padding-top:80px">
    <div class="sec-head"><div><h2>Mohlo by sa <em class="serif">hodiť</em></h2><p>Podobné produkty z rovnakej kategórie.</p></div></div>
    <div class="products"><?php foreach ($related as $p) include __DIR__ . '/_card.php'; ?></div>
  </section>
  <?php endif; ?>
  <section class="section recent" id="recent" hidden data-cur='<?= e(json_encode(["slug" => $prod["slug"], "name" => $prod["name"], "brand" => $prod["brand"], "price" => money($prod["price"]), "img" => product_img($images[0] ?? $prod["image"])], JSON_UNESCAPED_UNICODE)) ?>'>
    <div class="sec-head"><div><h2>Naposledy ste si <em class="serif">pozerali</em></h2></div><button type="button" class="recent-clear" id="recent-clear">Vymazať</button></div>
    <div class="recent-row" id="recent-row"></div>
  </section>
</div>

