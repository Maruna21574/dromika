<div class="auth-extra">
  <a href="/produkty"><?= icon('cart', 24) ?><span><b>Nakúpite aj bez účtu</b><small>Vyberte si tovar a objednajte ako hosť.</small></span></a>
  <a href="/pre-podniky"><?= icon('box', 24) ?><span><b>Nakupujete na firmu?</b><small>Veľké balenia a cenová ponuka pre prevádzky.</small></span></a>
  <a href="tel:<?= e(preg_replace('/\s+/', '', setting('company_phone'))) ?>"><?= icon('phone', 24) ?><span><b>Potrebujete pomoc?</b><small><?= e(setting('company_phone')) ?> · <?= e(setting('shop_open_hours')) ?></small></span></a>
</div>
