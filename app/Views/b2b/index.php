<div class="container b2b">
  <section class="b2b-hero">
    <div class="bh-copy">
      <span class="kicker">Dromika pre podniky</span>
      <h1>Hygiena a drogéria<br>pre vašu <em>prevádzku.</em></h1>
      <p>Vyberte si typ vašej prevádzky a ukážeme vám presne tie produkty, ktoré potrebuje. Faktúra na IČO, veľké balenia a doprava zadarmo od <?= money(setting('free_shipping_from')) ?>.</p>
      <div class="bh-cta"><a class="btn btn--light btn--lg" href="#segmenty">Vybrať typ prevádzky <?= icon('arrow-right', 18) ?></a><a class="btn btn--lg btn--ghost" style="color:#fff;border-color:rgba(255,255,255,.35)" href="#dopyt">Cenová ponuka</a></div>
    </div>
    <div class="bh-stats"><div><b>7</b><span>typov prevádzok</span></div><div><b>24 h</b><span>expedícia objednávky</span></div><div><b>IČO</b><span>faktúra na firmu</span></div></div>
  </section>

  <section class="section" id="segmenty" style="padding-top:70px">
    <div class="sec-head"><div><h2>Pre koho <em class="serif">nakupujeme</em></h2><p>Vyberte svoju prevádzku – zobrazíme odporúčaný sortiment.</p></div></div>
    <div class="seg-grid">
      <?php foreach ($segments as $slug => $s): ?>
        <a class="seg" href="/pre-podniky/<?= e($slug) ?>">
          <span class="seg-ic"><?= icon($s[1], 26) ?></span>
          <b><?= e($s[0]) ?></b><small><?= e($s[2]) ?></small>
          <?php if (!empty($imgs[$slug])): ?><img src="<?= e(product_img($imgs[$slug])) ?>" alt="" loading="lazy"><?php endif; ?>
          <span class="go"><?= icon('arrow-right', 20) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="section">
    <div class="b2b-ben">
      <div><?= icon('receipt', 28) ?><b>Faktúra na IČO</b><span>Daňový doklad automaticky ku každej objednávke, platba kartou alebo na faktúru.</span></div>
      <div><?= icon('package', 28) ?><b>Veľké balenia</b><span>Sortiment vhodný na pravidelnú spotrebu prevádzky, nielen pre domácnosť.</span></div>
      <div><?= icon('truck', 28) ?><b>Doprava zadarmo</b><span>Od <?= money(setting('free_shipping_from')) ?> doručíme kuriérom priamo do prevádzky.</span></div>
      <div><?= icon('award', 28) ?><b>Body za nákup</b><span>Aj firemné objednávky zbierajú body, ktoré vymeníte za zľavy a darčeky.</span></div>
    </div>
  </section>

  <?php include __DIR__ . '/_form.php'; ?>
</div>
