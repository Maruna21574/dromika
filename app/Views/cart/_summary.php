<?php /** @var array $lines @var array $q */ ?>
<h3>Vaša objednávka</h3>
<div class="mini-list">
<?php foreach ($lines as $l): $p = $l['product']; ?>
  <div class="mini"><span class="m-img"><img src="<?= e(product_img($p['image'])) ?>" alt=""><em><?= (int)$l['qty'] ?></em></span><span class="m-n"><?= e($p['name']) ?></span><b><?= money($l['total']) ?></b></div>
<?php endforeach; ?>
<?php if (!empty($q['gift'])): ?><div class="mini"><span class="m-img"><img src="<?= e(product_img($q['gift']['image'])) ?>" alt=""><em>1</em></span><span class="m-n"><?= e($q['gift']['name']) ?><small>Darček zadarmo</small></span><b><?= money(0) ?></b></div><?php endif; ?>
</div>
<?php if (!$q['free_shipping'] && $q['missing_for_free'] > 0): $pct = min(100, round($q['subtotal'] / $q['free_from'] * 100)); ?>
  <div class="ship-meter"><div class="sm-top"><span>Do dopravy zadarmo chýba</span><b><?= money($q['missing_for_free']) ?></b></div><div class="bar"><i style="width:<?= $pct ?>%"></i></div><div class="sm-ends"><span><?= money($q['subtotal']) ?></span><span><?= money($q['free_from']) ?></span></div></div>
<?php endif; ?>
<div class="rows">
  <div class="row"><span>Medzisúčet</span><span><?= money($q['subtotal']) ?></span></div>
  <?php if ($q['discount'] > 0): ?><div class="row disc"><span>Zľava (<?= e($q['reward_label']) ?>)</span><span>−<?= money($q['discount']) ?></span></div><?php endif; ?>
  <div class="row"><span>Doprava</span><span><?= $q['shipping'] > 0 ? money($q['shipping']) : '<b class="free">Zadarmo</b>' ?></span></div>
  <?php if ($q['fee'] > 0): ?><div class="row"><span>Poplatok za dobierku</span><span><?= money($q['fee']) ?></span></div><?php endif; ?>
  <div class="row total"><span>Na úhradu</span><span><?= money($q['total']) ?></span></div>
</div>
<?php if ($q['points'] > 0 && Auth::check()): ?><div class="earn"><?= icon('award', 20) ?><span>Získate <b><?= (int)$q['points'] ?> bodov</b></span></div>
<?php elseif ($q['points'] > 0): ?><div class="earn"><?= icon('award', 20) ?><span>Prihláste sa alebo si vytvorte účet a získajte <b><?= (int)$q['points'] ?> bodov</b></span></div><?php endif; ?>
