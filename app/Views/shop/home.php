<?php
$hp = $heroProducts;
$hpA = array_slice($hp, 0, 3); $hpB = array_slice($hp, 3, 3) ?: $hpA;
$imgOf = array_column($catImages, 'img', 'id');
$tops = array_values($navTree);
// rozloženie mozaiky: [span-w, span-h]
$layout = [[2, 2]];
$pts = $rewards ? array_slice($rewards, 0, 3) : [];
?>
<?php $showIntro = false; /* úvodná animácia je vypnutá; zapnete ju zmenou na true */ if ($showIntro) include __DIR__ . '/../partials/portal.php'; ?>
<section class="hero2"><div class="container">
  <div class="hslides" data-hero data-theme="navy">

    <!-- 1. značkový plagát -->
    <article class="slide slide--navy is-active" data-theme="navy">
      <span class="watermark"></span>
      <div class="s-copy">
        <span class="kicker">Online drogéria</span>
        <h1>Domov.<br>Čistota.<br><em class="serif">Starostlivosť.</em></h1>
        <p class="lead">Všetko pre váš každodenný život – overené značky, rýchle doručenie a body za každý nákup.</p>
        <div class="cta"><a class="btn btn--light btn--lg" href="/produkty">Začať nakupovať <?= icon('arrow-right', 18) ?></a><a class="btn btn--lg btn--ghost" style="color:#fff;border-color:rgba(255,255,255,.35)" href="/vernostny-program">Ako fungujú body</a></div>
      </div>
      <div class="s-art">
        <?php foreach ($hpA as $i => $p): ?>
          <a class="float f<?= $i + 1 ?>" href="/produkt/<?= e($p['slug']) ?>"><div class="im"><img src="<?= e(product_img($p['image'])) ?>" alt=""></div><b><?= e($p['name']) ?></b><span><?= money($p['price']) ?></span></a>
        <?php endforeach; ?>
      </div>
    </article>

    <!-- 1b. novinky – produkty -->
    <?php $npg = array_slice($newest ?: $hp, 0, 4); if (count($npg) >= 3): ?>
    <article class="slide slide--blush" data-theme="sky">
      <div class="s-copy">
        <span class="kicker">Novinky v obchode</span>
        <h2 class="big">Čerstvo<br>na <em class="serif">regáli.</em></h2>
        <p class="lead">Nové produkty od overených značiek – od čistenia domácnosti až po starostlivosť o telo. Pozrite, čo sme práve pridali.</p>
        <div class="cta"><a class="btn btn--lg" href="/produkty?sort=new">Pozrieť novinky <?= icon('arrow-right', 18) ?></a></div>
      </div>
      <div class="s-art"><div class="pgrid">
        <?php foreach ($npg as $p): ?>
          <a class="pg" href="/produkt/<?= e($p['slug']) ?>"><span class="pg-im"><img src="<?= e(product_img($p['image'])) ?>" alt="" loading="lazy"></span><b><?= e($p['name']) ?></b><span class="pg-pr"><?= money($p['price']) ?></span></a>
        <?php endforeach; ?>
      </div></div>
    </article>
    <?php endif; ?>
    <!-- 2. vernostný program -->
    <article class="slide slide--sky" data-theme="sky">
      <div class="s-copy">
        <span class="kicker">Vernostný program</span>
        <h2 class="big">1 € = <em class="serif">1 bod.</em></h2>
        <p class="lead">Nakupujte, zbierajte body a vymieňajte ich za zľavy, dopravu zadarmo alebo darček. Registrácia je zdarma.</p>
        <div class="cta"><a class="btn btn--lg" href="<?= $me ? '/ucet/body' : '/registracia' ?>"><?= $me ? 'Moje body' : 'Vytvoriť účet zadarmo' ?></a></div>
      </div>
      <div class="s-art"><div class="tickets">
        <?php foreach ($pts as $r): ?><div class="tk"><div class="pt"><?= num($r['points_cost']) ?><small>bodov</small></div><div class="nm"><?= e($r['name']) ?></div></div><?php endforeach; ?>
      </div></div>
    </article>

    <!-- 3. doprava -->
    <article class="slide slide--cream" data-theme="cream">
      <div class="s-copy">
        <span class="kicker">Doprava</span>
        <h2 class="big">Zadarmo<br>od <?= (int)setting('free_shipping_from') ?> €<em class="serif" style="display:block">až k dverám.</em></h2>
        <p class="lead">Kuriérom alebo na výdajné miesto Zásielkovne. Doručenie do 1–3 pracovných dní, vrátenie do 14 dní.</p>
        <div class="cta"><a class="btn btn--lg" href="/produkty">Prejsť do obchodu <?= icon('arrow-right', 18) ?></a></div>
      </div>
      <div class="s-art"><div class="ship-art">
        <div class="sa-card">
          <span class="sa-ic"><?= icon('truck', 34) ?></span>
          <small>Doprava</small>
          <b>ZADARMO</b>
          <div class="sa-bar"><i></i></div>
          <div class="sa-scale"><span>0 €</span><span>od <?= (int)setting('free_shipping_from') ?> €</span></div>
          <div class="sa-rows"><div><span>Kuriér</span><b><?= money(Pricing::shippingPrice('courier')) ?></b></div><div><span>Žilinský kraj</span><b><?= money(Pricing::shippingPrice('zilina')) ?></b></div><div><span>Zásielkovňa</span><b><?= money(Pricing::shippingPrice('packeta')) ?></b></div></div>
        </div>
        <span class="sa-chip c1"><?= icon('clock', 16) ?> Doručenie 1–3 dni</span>
        <span class="sa-chip c2"><?= icon('refresh', 16) ?> 14 dní na vrátenie</span>
        <span class="sa-chip c3"><?= icon('shield', 16) ?> Bezpečná platba</span>
      </div></div>
    </article>

    <div class="hctl">
      <div class="dots"><button type="button" class="on" aria-label="Slide 1"></button><button type="button" aria-label="Slide 2"></button><button type="button" aria-label="Slide 3"></button><?php if (count(array_slice($newest ?: $hp, 0, 4)) >= 3): ?><button type="button" aria-label="Slide 4"></button><?php endif; ?></div>
      <div class="arrows"><button type="button" data-prev aria-label="Predošlý"><?= icon('chevron-left', 20) ?></button><button type="button" data-next aria-label="Ďalší"><?= icon('chevron-right', 20) ?></button></div>
    </div>
  </div>
</div></section>
<?php ob_start(); ?><div class="perks">
  <div><span><?= icon('truck', 24) ?></span><b>Doprava zadarmo</b><small>od <?= money(setting('free_shipping_from')) ?>, kuriér alebo Zásielkovňa</small></div>
  <div><span><?= icon('shield', 24) ?></span><b>Bezpečná platba</b><small><?= Pricing::onlineAvailable() ? 'karta, Apple Pay, Google Pay alebo dobierka' : 'dobierka, online platbu pripravujeme' ?></small></div>
  <div><span><?= icon('refresh', 24) ?></span><b>14 dní na vrátenie</b><small>bez udania dôvodu</small></div>
  <div><span><?= icon('award', 24) ?></span><b>Body za každý nákup</b><small>1 € = 1 bod, ktorý sa vám vráti</small></div>
</div><?php $perksHtml = ob_get_clean(); ?>
<section class="container perks-d"><?= $perksHtml ?></section>

<div class="container">
  <section class="section" style="padding-top:70px">
    <div class="sec-head"><div><h2>Nakupujte <em class="serif">podľa potreby</em></h2><p>Základný sortiment pre domácnosť a starostlivosť o seba.</p></div><a class="link-arrow" href="/produkty">Všetky produkty <?= icon('arrow-right', 18) ?></a></div>
    <div class="bento">
      <?php foreach ($tops as $i => $c): [$w, $h] = $layout[$i] ?? [1, 1]; $im = $imgOf[$c['id']] ?? ''; ?>
        <a class="bt c<?= $i ?> <?= $w > 1 ? 'w2' : '' ?> <?= $h > 1 ? 'h2' : '' ?>" href="/kategoria/<?= e($c['slug']) ?>">
          <div><b><?= e($c['name']) ?></b><small><?= (int)$c['total'] ?> produktov</small></div>
          <?php if ($im): ?><img src="<?= e(product_img($im)) ?>" alt="" loading="lazy"><?php else: ?><span class="big-ic"><?= icon($c['icon'] ?: 'box', 120) ?></span><?php endif; ?>
          <span class="go"><?= icon('arrow-right', 20) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if ($sale): ?>
  <section class="section">
    <div class="sec-head"><div><h2>Akciové <em class="serif">ponuky</em></h2><p>Zvýhodnené ceny na vybrané produkty.</p></div><a class="link-arrow" href="/produkty?sale=1">Všetky akcie <?= icon('arrow-right', 18) ?></a></div>
    <div class="products"><?php foreach ($sale as $p) include __DIR__ . '/_card.php'; ?></div>
  </section>
  <?php endif; ?>

  <section class="section">
    <div class="sec-head"><div><h2>Obľúbené u <em class="serif">zákazníkov</em></h2><p>Produkty, ktoré sa v našom obchode kupujú najčastejšie.</p></div><a class="link-arrow" href="/produkty">Zobraziť všetko <?= icon('arrow-right', 18) ?></a></div>
    <div class="products"><?php foreach ($featured as $p) include __DIR__ . '/_card.php'; ?></div>
  </section>

  <section class="section">
    <div class="loyalty">
      <div class="l-top">
        <h2>Nakupujte.<br>Zbierajte. <em class="serif">Vyberajte si.</em></h2>
        <div><p>Za každé 1 € nákupu získavate bod. Body vymeníte za odmeny – a čím viac nakupujete, tým väčšia je odmena.</p>
          <a class="btn btn--light btn--lg" href="<?= $me ? '/ucet/body' : '/registracia' ?>"><?= $me ? 'Moje body a odmeny' : 'Vytvoriť účet zadarmo' ?></a></div>
      </div>
      <div class="steps3">
        <div class="st"><div class="n">1</div><b>Nakúpite</b><span>Registrovaný zákazník získava body za každú uhradenú objednávku.</span></div>
        <div class="st"><div class="n">2</div><b>Získate body</b><span>Body vidíte v účte spolu s históriou objednávok a faktúrami.</span></div>
        <div class="st"><div class="n">3</div><b>Uplatníte odmenu</b><span>Zľava, doprava zdarma alebo darček – poukaz použijete v pokladni.</span></div>
      </div>
      <div class="rail">
        <?php foreach (array_slice($rewards, 0, 5) as $r): ?><div class="nd"><b><?= num($r['points_cost']) ?></b><small><?= e($r['name']) ?></small></div><?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="section">
    <div class="sec-head"><div><h2>Čerstvo <em class="serif">v ponuke</em></h2></div><a class="link-arrow" href="/produkty?sort=new">Všetky novinky <?= icon('arrow-right', 18) ?></a></div>
    <div class="products"><?php foreach (array_slice($newest, 0, 4) as $p) include __DIR__ . '/_card.php'; ?></div>
  </section>

  <section class="section perks-m"><?= $perksHtml ?></section>
  <section class="section">
    <div class="sec-head"><div><h2>Značky, <em class="serif">ktorým dôverujete</em></h2></div></div>
    <div class="brand-wall"><?php foreach ($brands as $b): ?><a href="/produkty?brand[]=<?= urlencode($b['brand']) ?>"><?= e($b['brand']) ?></a><?php endforeach; ?></div>
  </section>
  <section class="section recent" id="recent" hidden>
    <div class="sec-head"><div><h2>Naposledy ste si <em class="serif">pozerali</em></h2><p>Vráťte sa k produktom, ktoré vás zaujali.</p></div><button type="button" class="recent-clear" id="recent-clear">Vymazať</button></div>
    <div class="recent-row" id="recent-row"></div>
  </section>
</div>
