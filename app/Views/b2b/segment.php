<div class="container b2b">
  <nav class="breadcrumbs"><a href="/">Domov</a> <?= icon('chevron-right') ?><a href="/pre-podniky">Pre podniky</a> <?= icon('chevron-right') ?><span><?= e($s[0]) ?></span></nav>
  <section class="seg-hero">
    <span class="seg-ic big"><?= icon($s[1], 40) ?></span>
    <div><h1><?= e($s[0]) ?></h1><p class="lead"><?= e($s[2]) ?></p><p><?= e($s[3]) ?></p>
      <div class="bh-cta"><a class="btn btn--lg" href="#dopyt">Vyžiadať cenovú ponuku</a><a class="btn btn--lg btn--ghost" href="/pre-podniky">Iný typ prevádzky</a></div></div>
  </section>

  <?php if ($sections):
    $brands = [];
    foreach ($sections as $sec) foreach ($sec['products'] as $x) if ($x['brand'] !== '') $brands[$x['brand']][$x['id']] = 1;
    $brands = array_map('count', $brands); arsort($brands);
  ?>
  <div class="listing seg-listing" data-seg>
    <aside class="filters" id="filters" aria-label="Filtre">
      <div class="f-mobile-head"><span>Filtre</span><button type="button" data-close-filters aria-label="Zavrieť"><?= icon('close', 22) ?></button></div>
      <div class="f-head"><?= icon('filter', 18) ?> Filtre</div>
      <div class="f-body">
        <div class="f-group f-cats">
          <div class="f-title">Čo potrebujete</div>
          <button type="button" class="active" data-sec="" data-close-filters>Všetko</button>
          <?php foreach ($sections as $i => $sec): ?><button type="button" data-sec="<?= $i ?>" data-close-filters><?= e($sec['title']) ?> <small><?= count($sec['products']) ?></small></button><?php endforeach; ?>
        </div>
        <div class="f-group">
          <div class="f-title">Hľadať</div>
          <input class="input f-search" type="search" data-seg-q placeholder="Názov produktu…" aria-label="Hľadať produkt">
        </div>
        <div class="f-group">
          <div class="f-title">Značka</div>
          <div class="f-brands">
            <?php foreach ($brands as $b => $n): ?><label class="f-opt"><input type="checkbox" value="<?= e($b) ?>"> <?= e($b) ?> <small><?= $n ?></small></label><?php endforeach; ?>
          </div>
        </div>
      </div>
    </aside>
    <div class="drawer-bg" id="filters-bg"></div>

    <div class="seg-results">
      <div class="toolbar"><button type="button" class="btn btn--ghost btn--sm filter-btn" data-open-filters><?= icon('filter', 18) ?> Filtre</button></div>
      <?php foreach ($sections as $i => $sec): ?>
      <section class="seg-sec" data-sec="<?= $i ?>">
        <div class="seg-sec-head">
          <h2><?= e($sec['title']) ?></h2>
          <?php if ($sec['cat']): ?><a class="link-arrow" href="/kategoria/<?= e($sec['cat']) ?>">Celá kategória <?= icon('arrow-right', 18) ?></a><?php endif; ?>
        </div>
        <div class="products products--3"><?php $b2bNet = true; foreach ($sec['products'] as $p) include __DIR__ . '/../shop/_card.php'; ?></div>
        <?php if (count($sec['products']) > 3): ?><button type="button" class="btn btn--ghost seg-more" data-more="<?= $i ?>">Zobraziť všetky (<?= count($sec['products']) ?>)</button><?php endif; ?>
      </section>
      <?php endforeach; ?>
      <div class="empty" data-seg-empty hidden><h3>Nič sme nenašli</h3><p class="muted">Skúste iné slovo alebo zrušte značku.</p></div>
    </div>
  </div>
  <?php else: ?><div class="empty"><h3>Sortiment pripravujeme</h3><p class="muted">Napíšte nám a pripravíme ponuku na mieru.</p></div><?php endif; ?>

  <?php include __DIR__ . '/_form.php'; ?>
</div>
