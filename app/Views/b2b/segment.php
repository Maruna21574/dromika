<div class="container b2b">
  <nav class="breadcrumbs"><a href="/">Domov</a> <?= icon('chevron-right') ?><a href="/pre-podniky">Pre podniky</a> <?= icon('chevron-right') ?><span><?= e($s[0]) ?></span></nav>
  <section class="seg-hero">
    <span class="seg-ic big"><?= icon($s[1], 40) ?></span>
    <div><h1><?= e($s[0]) ?></h1><p class="lead"><?= e($s[2]) ?></p><p><?= e($s[3]) ?></p>
      <div class="bh-cta"><a class="btn btn--lg" href="#dopyt">Vyžiadať cenovú ponuku</a><a class="btn btn--lg btn--ghost" href="/pre-podniky">Iný typ prevádzky</a></div></div>
  </section>

  <?php if ($sections):
    // jeden spoločný zoznam: produkty zo sekcií striedavo, každý len raz
    $items = [];
    for ($n = 0; $n < 8; $n++) foreach ($sections as $i => $sec) if (isset($sec['products'][$n])) { $x = $sec['products'][$n]; $items[$x['id']] ??= ['p' => $x, 'secs' => []]; $items[$x['id']]['secs'][] = $i; }
    $brands = [];
    foreach ($items as $it) if ($it['p']['brand'] !== '') $brands[$it['p']['brand']] = ($brands[$it['p']['brand']] ?? 0) + 1;
    arsort($brands);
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
      <div class="seg-bubbles" role="group" aria-label="Kategórie">
        <button type="button" class="active" data-sec="">Všetko</button>
        <?php foreach ($sections as $i => $sec): ?><button type="button" data-sec="<?= $i ?>"><?= e($sec['title']) ?></button><?php endforeach; ?>
      </div>
      <div class="toolbar"><button type="button" class="btn btn--ghost btn--sm filter-btn" data-open-filters><?= icon('filter', 18) ?> Hľadať a značky</button></div>
      <div class="products products--3">
        <?php $b2bNet = true; foreach ($items as $it): $p = $it['p']; ?><div class="seg-item" data-secs="<?= implode(' ', $it['secs']) ?>"><?php include __DIR__ . '/../shop/_card.php'; ?></div><?php endforeach; ?>
      </div>
      <div class="empty" data-seg-empty hidden><h3>Nič sme nenašli</h3><p class="muted">Skúste iné slovo alebo zrušte značku.</p></div>
      <div class="seg-foot">
        <button type="button" class="btn btn--ghost" data-seg-more>Zobraziť ďalšie</button>
        <?php foreach ($sections as $i => $sec): if ($sec['cat']): ?><a class="link-arrow" data-cat="<?= $i ?>" href="/kategoria/<?= e($sec['cat']) ?>" hidden>Celá kategória <?= icon('arrow-right', 18) ?></a><?php endif; endforeach; ?>
      </div>
    </div>
  </div>
  <?php else: ?><div class="empty"><h3>Sortiment pripravujeme</h3><p class="muted">Napíšte nám a pripravíme ponuku na mieru.</p></div><?php endif; ?>

  <?php include __DIR__ . '/_form.php'; ?>
</div>
