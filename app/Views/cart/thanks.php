<?php
$paid = $o['payment_status'] === 'paid'; $failed = $o['payment_status'] === 'failed'; $cod = $o['payment_method'] === 'cod';
$invoice = $o['payment_method'] === 'invoice';
$unpaid = $failed || (!$paid && !Pricing::offline($o['payment_method']));
// obrázky k položkám (produkt mohol byť medzitým zmazaný)
$ids = array_values(array_filter(array_map('intval', array_column($items, 'product_id'))));
$imgs = $ids ? array_column(DB::all('SELECT id, image FROM products WHERE id IN (' . implode(',', $ids) . ')'), 'image', 'id') : [];
$steps = ['Prijatá', Pricing::offline($o['payment_method']) ? 'Pripravujeme' : 'Uhradená', 'Odoslaná', 'Doručená'];
$done = ['pending' => 1, 'processing' => 2, 'shipped' => 3, 'completed' => 4][$o['status']] ?? 1;
if ($unpaid) $done = 1; elseif ($paid) $done = max($done, 2);
?>
<div class="container page">
  <div class="ty">
    <header class="ty-hero<?= $unpaid ? ' warn' : '' ?>">
      <?php if (!$unpaid): ?><span class="ty-confetti" aria-hidden="true"><?php for ($i = 0; $i < 28; $i++): ?><i style="--x:<?= ($i * 37) % 100 ?>%;--d:<?= ($i % 9) * 0.14 ?>s;--r:<?= ($i * 67) % 360 ?>deg;--c:<?= ['#f85156', '#8fb0ff', '#ffd166', '#7be0ae', '#fff'][$i % 5] ?>"></i><?php endfor; ?></span><?php endif; ?>
      <span class="ty-mark"><?= icon($unpaid ? 'info' : 'check', 30) ?></span>
      <div class="ty-head">
        <?php if ($unpaid): ?>
          <h1><?= $failed ? 'Platba nebola dokončená' : 'Čakáme na potvrdenie platby' ?></h1>
          <p>Objednávka je vytvorená, ale zatiaľ nie je uhradená. Platbu môžete dokončiť kedykoľvek.</p>
        <?php else: ?>
          <h1>Ďakujeme za objednávku!</h1>
          <p>Potvrdenie sme poslali na <b><?= e($o['email']) ?></b>.</p>
        <?php endif; ?>
      </div>
      <div class="ty-num"><small>Číslo objednávky</small><b><?= e($o['number']) ?></b></div>
    </header>

    <?php if (Signup::pending()): ?><p style="margin:16px 0 0"><a class="btn btn--block" href="/overenie">Dokončiť vytvorenie účtu – zadať kód z e-mailu</a></p><?php endif; ?>

    <?php if ($o['status'] !== 'cancelled'): ?>
    <ol class="ty-steps">
      <?php foreach ($steps as $i => $label): ?><li class="<?= $i < $done ? 'done' : '' ?>"><?= e($label) ?></li><?php endforeach; ?>
    </ol>
    <?php endif; ?>

    <div class="ty-grid">
      <section class="ty-box">
        <h2>Vaša objednávka</h2>
        <ul class="ty-items">
          <?php foreach ($items as $it): ?>
          <li>
            <span class="ty-img"><?php if (!empty($imgs[$it['product_id']])): ?><img src="<?= e(product_img($imgs[$it['product_id']])) ?>" alt=""><?php else: ?><?= icon('box', 22) ?><?php endif; ?></span>
            <span class="ty-name"><?= e($it['name']) ?><small><?= (int)$it['qty'] ?> ks<?= $it['is_gift'] ? ' · darček' : '' ?></small></span>
            <b><?= $it['is_gift'] ? 'Zadarmo' : money($it['unit_price'] * $it['qty']) ?></b>
          </li>
          <?php endforeach; ?>
        </ul>
        <dl class="ty-sum">
          <?php if ($o['discount'] > 0): ?><div><dt>Zľava</dt><dd>−<?= money($o['discount']) ?></dd></div><?php endif; ?>
          <div><dt>Doprava</dt><dd><?= $o['shipping_price'] > 0 ? money($o['shipping_price']) : 'Zadarmo' ?></dd></div>
          <?php if ($o['payment_fee'] > 0): ?><div><dt>Dobierka</dt><dd><?= money($o['payment_fee']) ?></dd></div><?php endif; ?>
          <div class="total"><dt>Spolu s DPH</dt><dd><?= money($o['total']) ?></dd></div>
        </dl>
      </section>

      <aside class="ty-box ty-side">
        <?php if ($unpaid && !Pricing::offline($o['payment_method'])): ?><a class="btn btn--lg btn--block" href="/platba/znova/<?= e($o['number']) ?>?t=<?= e($o['access_token']) ?>"><?= icon('card', 20) ?> Zaplatiť teraz</a><?php endif; ?>
        <div><small>Doručenie</small><b><?= e($o['shipping_label']) ?></b>
          <?php if ($o['pickup_point']): ?><span><?= e($o['pickup_point']) ?></span>
          <?php else: ?><span><?= e(trim($o['first_name'] . ' ' . $o['last_name'])) ?><br><?= e($o['street']) ?><br><?= e(trim($o['zip'] . ' ' . $o['city'])) ?></span><?php endif; ?></div>
        <div><small>Platba</small><b><?= e(Pricing::customerLabel($o['payment_method'])) ?></b><span><?= $paid ? 'Uhradené' : ($cod ? 'Zaplatíte pri prevzatí' : ($invoice ? 'Uhraďte prevodom do ' . d($o['invoice_due_at']) : 'Zatiaľ neuhradené')) ?></span>
          <?php if ($invoice && !$paid): ?><span>IBAN: <?= e(Pricing::iban()) ?><br>Variabilný symbol: <?= e($o['number']) ?><br>Suma: <?= money($o['total']) ?></span><?php endif; ?></div>
        <?php if ($o['user_id'] && $o['points_earned'] > 0): ?><div><small>Vernostný program</small><b>+<?= (int)$o['points_earned'] ?> bodov</b><span>Pripíšeme ich po úhrade.</span></div><?php endif; ?>
        <div class="ty-actions">
          <a class="btn<?= $unpaid ? ' btn--ghost' : '' ?> btn--block" href="/produkty">Pokračovať v nákupe</a>
          <?php if (Auth::check()): ?><a class="btn btn--ghost btn--block" href="/ucet/objednavky/<?= e($o['number']) ?>">Detail objednávky</a><?php endif; ?>
          <?php if ($o['invoice_number']): ?><a class="btn btn--ghost btn--block" href="/faktura/<?= e($o['number']) ?>/<?= e($o['access_token']) ?>" target="_blank"><?= icon('receipt', 18) ?> Faktúra</a><?php endif; ?>
        </div>
      </aside>
    </div>

    <?php if (!$unpaid && !in_array($o['status'], ['completed', 'cancelled'], true)): ?>
    <section class="ty-box ty-next">
      <h2>Čo bude ďalej</h2>
      <ol>
        <li><b>Potvrdenie e-mailom</b><span>Nájdete v ňom zhrnutie objednávky. Ak neprišiel, pozrite aj spam.</span></li>
        <li><b>Zabalíme a odošleme</b><span>O odoslaní vám dáme vedieť. Doručenie trvá 1–3 pracovné dni.</span></li>
        <li><b>Máte 14 dní na vrátenie</b><span>Ak niečo nesedí, <a href="/odstupenie-od-zmluvy">odstúpte od zmluvy</a> alebo nám zavolajte.</span></li>
      </ol>
    </section>
    <?php endif; ?>
    <?= View::partial('partials/seller') ?>
  </div>
</div>
