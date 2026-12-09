<?php
$chips = [];
foreach ($brands as $b) $chips[] = [$b, qs(['brand' => array_values(array_diff($brands, [$b])), 'page' => null])];
if ($min !== null) $chips[] = ['od ' . money($min), qs(['min' => null, 'page' => null])];
if ($max !== null) $chips[] = ['do ' . money($max), qs(['max' => null, 'page' => null])];
if ($avail) $chips[] = ['Skladom', qs(['avail' => null, 'page' => null])];
if ($sale) $chips[] = ['V akcii', qs(['sale' => null, 'page' => null])];
if ($top) $chips[] = ['Obľúbené', qs(['top' => null, 'page' => null])];
foreach ($tags as $g => $sel) foreach ($sel as $k) $chips[] = [ShopController::TAGS[$g][$k][0], qs([$g => array_values(array_diff($sel, [$k])), 'page' => null])];
$pageUrl = fn(int $n) => $baseUrl . qs(['page' => $n > 1 ? $n : null]);
?>
<div class="toolbar">
  <div class="count"><b><?= num($pg['total']) ?></b> <?= $pg['total'] === 1 ? 'produkt' : ($pg['total'] >= 2 && $pg['total'] <= 4 ? 'produkty' : 'produktov') ?></div>
  <div class="t-r">
    <button type="button" class="btn btn--ghost btn--sm filter-btn" data-open-filters><?= icon('filter', 18) ?> Filtre</button>
    <select class="input" id="sort-select" aria-label="Zoradiť">
      <?php foreach ($sorts as $k => [$label]): ?><option value="<?= e($baseUrl . qs(['sort' => $k === 'relevance' ? null : $k, 'page' => null])) ?>" <?= $sort === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
    </select>
  </div>
</div>
<?php if ($chips): ?><div class="chips"><?php foreach ($chips as [$l, $href]): ?><a class="chip" href="<?= e($baseUrl . $href) ?>"><?= e($l) ?> <?= icon('close') ?></a><?php endforeach; ?></div><?php endif; ?>

<?php if (!$products): ?>
  <div class="empty"><?= icon('search') ?><h3>Nenašli sme žiadne produkty</h3><p class="muted">Skúste upraviť filtre alebo hľadaný výraz.</p><div class="empty-act"><button class="btn" type="button" data-request="<?= e((string)($_GET['q'] ?? '')) ?>">Napíšte nám, čo hľadáte</button><a class="btn btn--ghost" href="/produkty">Zobraziť všetky produkty</a></div><p class="muted small" style="margin-top:14px">Tovar, ktorý nemáme v ponuke, vám radi zoženieme a pošleme v objednávke.</p></div>
<?php else: ?>
  <div class="products products--3"><?php foreach ($products as $p) include __DIR__ . '/_card.php'; ?></div>
  <?php if ($pg['pages'] > 1): $cur = $pg['page']; ?>
  <nav class="pager" aria-label="Stránkovanie">
    <?php if ($cur > 1): ?><a href="<?= e($pageUrl($cur - 1)) ?>" aria-label="Predošlá"><?= icon('chevron-left') ?></a><?php endif; ?>
    <?php $shown = []; for ($i = 1; $i <= $pg['pages']; $i++) { if ($i == 1 || $i == $pg['pages'] || abs($i - $cur) <= 1) $shown[] = $i; }
    $prev = 0; foreach ($shown as $i) { if ($prev && $i - $prev > 1) echo '<span class="gap">…</span>'; echo $i == $cur ? '<span class="cur">' . $i . '</span>' : '<a href="' . e($pageUrl($i)) . '">' . $i . '</a>'; $prev = $i; } ?>
    <?php if ($cur < $pg['pages']): ?><a href="<?= e($pageUrl($cur + 1)) ?>" aria-label="Ďalšia"><?= icon('chevron-right') ?></a><?php endif; ?>
  </nav>
  <?php endif; ?>
<?php endif; ?>
