<?php
$base = $baseUrl;
$h1 = $q !== '' ? 'Výsledky pre „' . $q . '“' : ($category ? $category['name'] : 'Všetky produkty');
$activeFilters = count($brands) + ($min !== null ? 1 : 0) + ($max !== null ? 1 : 0) + ($avail ? 1 : 0) + ($sale ? 1 : 0) + ($top ? 1 : 0) + count(array_merge(...array_values($tags)));
$cnt = $facets['counts'];
?>
<div class="container page">
  <nav class="breadcrumbs" aria-label="Omrvinková navigácia">
    <a href="/">Domov</a> <?= icon('chevron-right') ?>
    <?php if ($parent): ?><a href="/kategoria/<?= e($parent['slug']) ?>"><?= e($parent['name']) ?></a> <?= icon('chevron-right') ?><?php endif; ?>
    <?php if ($category || $q !== ''): ?><a href="/produkty">Produkty</a> <?= icon('chevron-right') ?><span><?= e($h1) ?></span><?php else: ?><span>Produkty</span><?php endif; ?>
  </nav>

  <div class="listing-head">
    <h1><?= e($h1) ?></h1>
    <?php if ($category && $siblings): ?>
      <div class="subcats">
        <?php $pid = $category['parent_id'] ?: $category['id']; ?>
        <a href="/kategoria/<?= e(($parent['slug'] ?? $category['slug'])) ?>" class="<?= !$category['parent_id'] ? 'active' : '' ?>">Všetko</a>
        <?php foreach ($siblings as $s): ?><a href="/kategoria/<?= e($s['slug']) ?>" class="<?= $s['id'] == $category['id'] ? 'active' : '' ?>"><?= e($s['name']) ?></a><?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="listing">
    <aside class="filters" id="filters" aria-label="Filtre">
      <div class="f-mobile-head"><span>Filtre</span><button type="button" data-close-filters aria-label="Zavrieť"><?= icon('close', 22) ?></button></div>
      <form id="filter-form" method="get" action="<?= e($base) ?>">
        <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
        <input type="hidden" name="sort" value="<?= e($sort) ?>">
        <?php if ($sale): ?><input type="hidden" name="sale" value="1"><?php endif; ?>

        <details class="f-group f-cats" open>
          <summary class="f-title">Kategórie</summary>
          <div class="f-body">
          <a href="/produkty<?= $q !== '' ? '?q=' . urlencode($q) : '' ?>" class="<?= !$category ? 'active' : '' ?>">Všetky produkty</a>
          <?php foreach ($navTree as $c): $open = $category && ($category['id'] == $c['id'] || $category['parent_id'] == $c['id']); ?>
            <a href="/kategoria/<?= e($c['slug']) ?>" class="<?= $category && $category['id'] == $c['id'] ? 'active' : '' ?>"><?= e($c['name']) ?> <small><?= (int)$c['total'] ?></small></a>
            <?php if ($open): foreach ($c['children'] as $s): ?>
              <a href="/kategoria/<?= e($s['slug']) ?>" class="sub <?= $category['id'] == $s['id'] ? 'active' : '' ?>"><?= e($s['name']) ?> <small><?= (int)$s['cnt'] ?></small></a>
            <?php endforeach; endif; ?>
          <?php endforeach; ?>
          </div>
        </details>

        <details class="f-group" open>
          <summary class="f-title">Cena</summary>
          <div class="f-body">
          <?php $pLo = (int)floor($facets['price']['lo']); $pHi = (int)ceil($facets['price']['hi']); if ($pHi > $pLo): ?>
          <div class="f-range" data-lo="<?= $pLo ?>" data-hi="<?= $pHi ?>">
            <div class="fr-track"><i class="fr-fill"></i></div>
            <?php $tOf = fn($v) => (int)round(1000 * sqrt(max(0, min(1, ($v - $pLo) / ($pHi - $pLo))))); ?>
            <input type="range" class="fr-a" min="0" max="1000" step="1" value="<?= $min !== null ? $tOf($min) : 0 ?>" aria-label="Minimálna cena">
            <input type="range" class="fr-b" min="0" max="1000" step="1" value="<?= $max !== null ? $tOf($max) : 1000 ?>" aria-label="Maximálna cena">
          </div>
          <div class="fr-val"><span class="fr-lo"></span><span class="fr-hi"></span></div>
          <?php endif; ?>
          <div class="price-row">
            <input class="input" type="number" step="0.01" min="0" name="min" value="<?= $min !== null ? e($min) : '' ?>" placeholder="<?= (int)$facets['price']['lo'] ?> €" aria-label="Cena od">
            <span>–</span>
            <input class="input" type="number" step="0.01" min="0" name="max" value="<?= $max !== null ? e($max) : '' ?>" placeholder="<?= (int)$facets['price']['hi'] ?> €" aria-label="Cena do">
          </div>
          <div class="f-pills">
            <?php foreach ([['do 3 €', '', 3], ['3 – 7 €', 3, 7], ['7 – 15 €', 7, 15], ['nad 15 €', 15, '']] as [$l, $from, $to]): ?>
              <button type="button" data-price="<?= $from ?>:<?= $to ?>" class="<?= (string)$min === (string)$from && (string)$max === (string)$to ? 'on' : '' ?>"><?= $l ?></button>
            <?php endforeach; ?>
          </div>
          </div>
        </details>

        <?php foreach ([['feat', 'Vlastnosti'], ['scent', 'Vôňa']] as [$key, $title]): ?>
        <?php $opts = array_filter(ShopController::TAGS[$key], fn($k) => $cnt[$key . '_' . $k] > 0 || in_array($k, $tags[$key], true), ARRAY_FILTER_USE_KEY); ?>
        <?php if ($opts): ?>
        <details class="f-group"<?= $tags[$key] ? ' open' : '' ?>>
          <summary class="f-title"><?= $title ?><?php if ($tags[$key]): ?><em class="f-n"><?= count($tags[$key]) ?></em><?php endif; ?></summary>
          <div class="f-body">
            <?php foreach ($opts as $k => [$label]): ?>
              <label class="f-opt"><input type="checkbox" name="<?= $key ?>[]" value="<?= $k ?>" <?= in_array($k, $tags[$key], true) ? 'checked' : '' ?>> <?= e($label) ?> <small><?= (int)$cnt[$key . '_' . $k] ?></small></label>
            <?php endforeach; ?>
          </div>
        </details>
        <?php endif; ?>
        <?php endforeach; ?>

        <?php if ($facets['brands']): ?>
        <details class="f-group"<?= $brands ? ' open' : '' ?>>
          <summary class="f-title">Značka<?php if ($brands): ?><em class="f-n"><?= count($brands) ?></em><?php endif; ?></summary>
          <div class="f-body">
          <input class="input f-search" type="search" placeholder="Hľadať značku…" aria-label="Hľadať značku">
          <div class="f-brands">
            <?php foreach ($facets['brands'] as $b): ?>
              <label class="f-opt"><input type="checkbox" name="brand[]" value="<?= e($b['brand']) ?>" <?= in_array($b['brand'], $brands, true) ? 'checked' : '' ?>> <?= e($b['brand']) ?> <small><?= (int)$b['n'] ?></small></label>
            <?php endforeach; ?>
          </div>
          </div>
        </details>
        <?php endif; ?>

        <div class="f-actions">
          <button class="btn btn--sm" type="submit">Použiť filtre</button>
          <?php if ($activeFilters): ?><a class="btn btn--sm btn--ghost" href="<?= e($base . ($q !== '' ? '?q=' . urlencode($q) : '')) ?>">Zrušiť</a><?php endif; ?>
        </div>
      </form>
    </aside>
    <div class="drawer-bg" id="filters-bg"></div>

    <div id="results"><?php include __DIR__ . '/_results.php'; ?></div>
  </div>
  <?php if (!empty($seo) && $seo['n']): $nm = $category['name']; ?>
  <section class="seo-text">
    <h2><?= e($nm) ?> online – drogéria Dromika</h2>
    <p>V kategórii <b><?= e($nm) ?></b> nájdete <?= (int)$seo['n'] ?> produktov od <?= money($seo['lo']) ?><?= $seo['brands'] ? ' od overených značiek ako ' . e(implode(', ', $seo['brands'])) : '' ?>. <?= $seo['subs'] ? 'Vyberte si z podkategórií: ' . e(implode(', ', $seo['subs'])) . '.' : '' ?></p>
    <p>Objednávky nad <?= money(setting('free_shipping_from')) ?> doručujeme zadarmo, expedujeme ten istý pracovný deň a za každý nákup získavate body vo vernostnom programe. Tovar môžete vrátiť do 14 dní. Nenašli ste, čo hľadáte? <a href="/kontakt">Napíšte nám</a> a zaobstaráme to.</p>
  </section>
  <?php endif; ?>
</div>
