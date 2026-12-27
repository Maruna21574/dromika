<?php /** @var array $p */
$out = (int)$p['stock'] <= 0;
$off = ($p['old_price'] && $p['old_price'] > $p['price']) ? (int)round((1 - $p['price'] / $p['old_price']) * 100) : 0;
?>
<?php $rt = rating_of((int)$p['id']); ?>
<article class="pcard">
  <div class="p-media">
    <?php if ($out): ?><span class="tag tag--out">Vypredané</span><?php elseif ($off): ?><span class="tag">−<?= $off ?> %</span><?php endif; ?>
    <a class="p-img" href="/produkt/<?= e($p['slug']) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e(product_img($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy" width="300" height="300"></a>
    <button type="button" class="wish-btn" data-wish="<?= (int)$p['id'] ?>" aria-label="Pridať do nákupného zoznamu" aria-pressed="false"><?= icon('heart', 20) ?></button>
    <form method="post" action="/kosik/pridat" data-add class="add-form">
      <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
      <button class="add" type="submit" aria-label="Pridať do košíka: <?= e($p['name']) ?>" <?= $out ? 'disabled' : '' ?>><?= icon('cart', 22) ?></button>
    </form>
  </div>
  <div class="p-body">
    <?php if ($p['brand']): ?><span class="p-brand"><?= e($p['brand']) ?></span><?php endif; ?>
    <a class="p-name" href="/produkt/<?= e($p['slug']) ?>"><?= e($p['name']) ?></a>
    <?php if ($rt): ?><span class="p-rate"><?= stars($rt['avg']) ?> <small><?= number_format($rt['avg'], 1, ',', '') ?> (<?= $rt['n'] ?>)</small></span><?php endif; ?>
    <div class="p-price"><span class="price"><?= money($p['price']) ?></span><?php if ($off): ?><span class="old"><?= money($p['old_price']) ?></span><?php endif; ?></div>
    <?php if (!empty($b2bNet)): ?><span class="p-net"><?= money(round($p['price'] / (1 + $p['vat_rate'] / 100), 2)) ?> bez DPH</span><?php endif; ?>
    <span class="p-unit"><?= e(unit_label($p['unit_info'], $p['name'])) ?: '&nbsp;' ?></span>
    <?php if ($out): ?><span class="stock stock--out">Momentálne nedostupné</span><?php endif; ?>
  </div>
</article>