<div class="container page">
  <div style="max-width:640px;margin:20px auto">
    <div style="text-align:center;margin-bottom:18px">
      <h2 style="margin-bottom:6px">Platba kartou</h2>
      <p class="muted">Objednávka č. <b><?= e($o['number']) ?></b> · <b><?= money($o['total']) ?></b></p>
    </div>
    <div class="card" id="stripe-checkout" style="padding:8px;min-height:420px"><p class="muted" id="stripe-wait" style="text-align:center;padding:40px 10px">Načítavame platobný formulár…</p></div>
    <p class="small muted" style="text-align:center;margin-top:14px"><?= icon('lock', 14) ?> Údaje o karte zadávate do zabezpečeného formulára Stripe, naše servery ich nevidia.<br><a href="<?= e($thanks) ?>">Zaplatiť neskôr</a></p>
  </div>
</div>
<script src="<?= Stripe::JS_URL ?>"></script>
<script>
(async () => {
  const box = document.getElementById('stripe-checkout'), wait = document.getElementById('stripe-wait');
  try {
    const stripe = Stripe(<?= json_encode(Stripe::publishableKey(), JSON_HEX_TAG) ?>);
    const checkout = await stripe.createEmbeddedCheckoutPage({ fetchClientSecret: async () => <?= json_encode($clientSecret, JSON_HEX_TAG) ?> });
    wait.remove();
    checkout.mount(box);
  } catch (e) {
    console.error(e);
    wait.textContent = 'Platobný formulár sa nepodarilo načítať. Obnovte stránku alebo to skúste neskôr.';
  }
})();
</script>
