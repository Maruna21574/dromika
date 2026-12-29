<?php $p = $prod ?? []; $v = fn($k, $d = '') => old($k, $p[$k] ?? $d); $isNew = empty($p['id']); ?>
<div class="adm-head"><div><a class="small" href="/admin/produkty">← Produkty</a><h1><?= $isNew ? 'Nový produkt' : 'Upraviť produkt' ?></h1></div>
  <?php if (!$isNew): ?><div class="acts"><a class="btn btn--sm btn--ghost" target="_blank" href="/produkt/<?= e($p['slug']) ?>"><?= icon('eye', 16) ?> Zobraziť v obchode</a></div><?php endif; ?></div>
<form method="post" action="/admin/produkty/ulozit" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($p['id'] ?? 0) ?>">
<div class="form-grid">
  <div>
    <div class="panel"><div class="p-h"><h3>Základné údaje</h3></div><div class="p-b">
      <div class="field"><label for="name">Názov produktu *</label><input class="input" id="name" name="name" value="<?= e($v('name')) ?>" required></div>
      <div class="grid-2">
        <div class="field"><label for="ean">EAN / čiarový kód * <span class="muted" style="font-weight:400">(unikátny)</span></label><input class="input" id="ean" name="ean" value="<?= e($v('ean')) ?>" inputmode="numeric" placeholder="napr. 4066447912067" required><div class="hint" id="ean-hint">Zadajte 8, 12, 13 alebo 14 číslic. Kód je možné načítať čítačkou.</div></div>
        <div class="field"><label for="brand">Značka</label><input class="input" id="brand" name="brand" value="<?= e($v('brand')) ?>"></div>
        <div class="field"><label for="category_id">Kategória</label><select class="input" id="category_id" name="category_id"><option value="">— bez kategórie —</option><?php $cp = ''; foreach ($cats as $c): if ($c['pname'] !== $cp) { if ($cp !== '') echo '</optgroup>'; echo '<optgroup label="' . e($c['pname']) . '">'; $cp = $c['pname']; } ?><option value="<?= (int)$c['id'] ?>" <?= $v('category_id') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; if ($cp !== '') echo '</optgroup>'; ?></select></div>
        <div class="field"><label for="sku">Interné SKU</label><input class="input" id="sku" name="sku" value="<?= e($v('sku')) ?>"></div>
      </div>
      <div class="field"><label for="unit_info">Balenie / jednotková cena</label><input class="input" id="unit_info" name="unit_info" value="<?= e($v('unit_info')) ?>" placeholder="napr. 80 PD (0,14 € za 1 PD)"></div>
      <div class="field"><label for="description">Popis produktu</label><textarea class="input" id="description" name="description" rows="8"><?= e($v('description')) ?></textarea><div class="hint">Prvé krátke riadky sa zobrazia ako odrážky, dlhší text ako odsek.</div></div>
      <div class="field"><label for="properties">Vlastnosti</label><textarea class="input" id="properties" name="properties" rows="3"><?= e($v('properties')) ?></textarea><div class="hint">Jedna vlastnosť na riadok (napr. „Vhodné pre citlivú pokožku“).</div></div>
      <div class="field"><label for="ingredients">Zloženie</label><textarea class="input" id="ingredients" name="ingredients" rows="3"><?= e($v('ingredients')) ?></textarea></div>
      <div class="field"><label for="storage">Skladovanie a upozornenia</label><textarea class="input" id="storage" name="storage" rows="3"><?= e($v('storage')) ?></textarea></div>
    </div></div>
    <div class="panel"><div class="p-h"><h3>Nákupná cena, prirážka a zisk</h3></div><div class="p-b"><div class="grid-3">
      <div class="field"><label for="cost_price">Nákupná cena bez DPH (€)</label><input class="input" id="cost_price" name="cost_price" value="<?= e(isset($p['cost_price']) && $p['cost_price'] !== null && !old('cost_price') ? number_format($p['cost_price'], 2, '.', '') : old('cost_price')) ?>" inputmode="decimal"><div class="hint">Cena od dodávateľa bez DPH.</div></div>
      <div class="field"><label for="markup">Prirážka (%)</label><input class="input" id="markup" inputmode="decimal" placeholder="napr. 40"><div class="hint">Zadajte 35, 40 alebo 45 a predajná cena sa dopočíta.</div></div>
      <div class="field"><label>Zisk</label><div class="profit-box" id="profit-box"><b id="pf-eur">–</b><span id="pf-pct">zadajte nákupnú cenu</span></div></div>
    </div></div></div>
    <div class="panel"><div class="p-h"><h3>Cena a sklad</h3></div><div class="p-b"><div class="grid-3">
      <div class="field"><label for="price">Cena s DPH (€) *</label><input class="input" id="price" name="price" value="<?= e(isset($p['price']) && !old('price') ? number_format($p['price'], 2, '.', '') : old('price')) ?>" inputmode="decimal" required></div>
      <div class="field"><label for="old_price">Pôvodná cena (€)</label><input class="input" id="old_price" name="old_price" value="<?= e(isset($p['old_price']) && $p['old_price'] && !old('old_price') ? number_format($p['old_price'], 2, '.', '') : old('old_price')) ?>" inputmode="decimal"><div class="hint">Vyplňte len pri akcii. Musí ísť o cenu, za ktorú ste produkt skutočne predávali.</div></div>
      <div class="field"><label for="vat_rate">Sadzba DPH</label><select class="input" id="vat_rate" name="vat_rate"><?php foreach ([23, 19, 5, 0] as $r): ?><option value="<?= $r ?>" <?= (float)$v('vat_rate', 23) == $r ? 'selected' : '' ?>><?= $r ?> %</option><?php endforeach; ?></select></div>
      <div class="field"><label for="stock">Počet na sklade (ks)</label><input class="input" id="stock" type="number" min="0" name="stock" value="<?= (int)$v('stock', 0) ?>"></div>
    </div></div></div>
  </div>
  <div>
    <div class="panel"><div class="p-h"><h3>Publikovanie</h3></div><div class="p-b">
      <label class="switch"><input type="checkbox" name="is_active" value="1" <?= ($isNew && !old('name')) || $v('is_active') ? 'checked' : '' ?>> Zobrazovať v obchode</label>
      <label class="switch"><input type="checkbox" name="is_featured" value="1" <?= $v('is_featured') ? 'checked' : '' ?>> Odporúčaný (domovská stránka)</label>
      <button class="btn btn--block" type="submit" style="margin-top:8px"><?= icon('check', 18) ?> Uložiť produkt</button>
    </div></div>
    <div class="panel"><div class="p-h"><h3>Obrázok</h3></div><div class="p-b"><div class="img-up">
      <?php if (!empty($p['image'])): ?><img src="<?= e(product_img($p['image'])) ?>" alt=""><?php endif; ?>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp"><div class="hint">JPG, PNG alebo WebP do 5 MB. Nový obrázok sa použije ako hlavný.</div>
      <?php if (!empty($p['image'])): ?><label class="check" style="justify-content:center;margin-top:8px"><input type="checkbox" name="remove_image" value="1"> <span class="small">Odstrániť aktuálny obrázok</span></label><?php endif; ?>
    </div></div></div>
    <?php if (!$isNew): ?><div class="panel"><div class="p-b"><button class="btn btn--sm btn--danger" type="submit" form="del-product"><?= icon('trash', 16) ?> Odstrániť produkt</button></div></div><?php endif; ?>
  </div>
</div></form>
<?php /* samostatný formulár – HTML neumožňuje vnorený <form> */ if (!$isNew): ?><form id="del-product" method="post" action="/admin/produkty/<?= (int)$p['id'] ?>/akcia" onsubmit="return confirm('Naozaj odstrániť produkt?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"></form><?php endif; ?>
<script>
(() => {
  const $ = id => document.getElementById(id), num = v => parseFloat(String(v).replace(',', '.')) || 0;
  const cost = $('cost_price'), mk = $('markup'), pr = $('price'), vat = $('vat_rate');
  const fmt = n => n.toLocaleString('sk-SK', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €';
  const show = () => {
    const c = num(cost.value), p = num(pr.value), v = num(vat.value), net = p / (1 + v / 100);
    if (c <= 0 || p <= 0) { $('pf-eur').textContent = '–'; $('pf-pct').textContent = 'zadajte nákupnú cenu'; return; }
    const prof = net - c; $('pf-eur').textContent = fmt(prof); $('pf-eur').style.color = prof > 0 ? '#14653f' : '#c0392b';
    $('pf-pct').textContent = 'marža ' + (prof / net * 100).toFixed(1).replace('.', ',') + ' % · prirážka ' + (prof / c * 100).toFixed(1).replace('.', ',') + ' %';
    if (document.activeElement !== mk) mk.value = (prof / c * 100).toFixed(1).replace('.', ',');
  };
  const fromMarkup = () => { const c = num(cost.value), m = num(mk.value); if (c > 0 && mk.value !== '') { pr.value = (c * (1 + m / 100) * (1 + num(vat.value) / 100)).toFixed(2); show(); } };
  mk.addEventListener('input', fromMarkup); cost.addEventListener('input', () => { if (mk.value !== '') fromMarkup(); else show(); }); pr.addEventListener('input', show); vat.addEventListener('change', show);
  show();
})();
</script>
