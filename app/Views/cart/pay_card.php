<div class="container page">
  <div class="pay">
    <div class="pay-head">
      <h1>Dokončite platbu</h1>
      <p>Objednávka č. <b><?= e($o['number']) ?></b> je prijatá, ostáva ju zaplatiť<?= $via ? ' cez ' . e(Pricing::WALLETS[$via]['label']) : '' ?>.</p>
    </div>
    <div class="pay-grid">
      <section class="pay-box">
        <div id="pay-express"></div>
        <?php if ($via): ?><p class="pay-wait" id="pay-wait">Načítavame platbu…</p><?php else: ?>
        <div class="pay-or" id="pay-or" hidden>alebo zaplaťte kartou</div>
        <div id="pay-element"><p class="pay-wait" id="pay-wait">Načítavame platbu…</p></div>
        <?php endif; ?>
        <div class="pay-error" id="pay-error" role="alert"></div>
        <?php if ($via): ?><a class="pay-later" href="<?= e('/platba/karta/' . $o['number'] . '?t=' . $o['access_token']) ?>">Zaplatiť radšej kartou</a>
        <?php else: ?><button type="button" class="btn btn--lg pay-btn" id="pay-submit" disabled><?= icon('lock', 18) ?> Zaplatiť <?= money($o['total']) ?></button><?php endif; ?>
        <p class="pay-note"><?= icon('shield', 14) ?> Šifrované spojenie. Údaje o karte nevidíme ani neukladáme.<a class="pay-later" href="<?= e($thanks) ?>">Zaplatiť neskôr</a></p>
      </section>
      <aside class="pay-box pay-sum">
        <h3>Vaša objednávka</h3>
        <ul>
          <?php foreach ($items as $it): ?>
            <li><img src="<?= e(product_img($it['image'])) ?>" alt="" width="52" height="52" loading="lazy">
              <span><?= e($it['name']) ?><small><?= (int)$it['qty'] ?> ks</small></span>
              <b><?= money($it['unit_price'] * $it['qty']) ?></b></li>
          <?php endforeach; ?>
        </ul>
        <dl>
          <dt><?= e($o['shipping_label']) ?></dt><dd><?= $o['shipping_price'] > 0 ? money($o['shipping_price']) : 'Zadarmo' ?></dd>
          <?php if ($o['discount'] > 0): ?><dt>Zľava</dt><dd>−<?= money($o['discount']) ?></dd><?php endif; ?>
        </dl>
        <div class="pay-total"><span>Spolu s DPH</span><b><?= money($o['total']) ?></b></div>
      </aside>
    </div>
  </div>
</div>
<script src="<?= Stripe::JS_URL ?>"></script>
<script>
(async () => {
  const $ = id => document.getElementById(id);
  const btn = $('pay-submit'), error = $('pay-error'), wait = $('pay-wait');
  const fail = msg => { error.textContent = msg; };
  const broken = e => { console.error(e); wait.remove(); fail('Platbu sa nepodarilo načítať. Obnovte stránku alebo to skúste neskôr.'<?= Auth::isAdmin() ? ' + " (" + (e && e.message) + ")"' : '' ?>); };
  const via = <?= json_encode($via, JSON_HEX_TAG) ?>, cardUrl = <?= json_encode('/platba/karta/' . $o['number'] . '?t=' . $o['access_token'], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) ?>;
  try {
    const stripe = Stripe(<?= json_encode(Stripe::publishableKey(), JSON_HEX_TAG) ?>, { locale: 'sk' });
    const checkout = stripe.initCheckoutElementsSdk({
      clientSecret: <?= json_encode($clientSecret, JSON_HEX_TAG) ?>,
      elementsOptions: {
        appearance: {
          theme: 'stripe',
          variables: { colorPrimary: '#0b2455', colorText: '#16233f', colorTextSecondary: '#5d6b86', colorDanger: '#c8342f', borderRadius: '10px', fontFamily: 'Inter, system-ui, sans-serif', fontSizeBase: '15px' },
          rules: { '.Input': { borderColor: '#e1e7f0', boxShadow: 'none', padding: '13px 14px' }, '.Input:focus': { borderColor: '#0b2455', boxShadow: '0 0 0 3px #e6ecf8' }, '.AccordionItem': { borderColor: '#e1e7f0', boxShadow: 'none' } }
        },
        fonts: [{ family: 'Inter', src: 'url(' + location.origin + '/assets/fonts/inter-latin.woff2)', weight: '100 900' }]
      }
    });

    // veľké tlačidlá Apple Pay / Google Pay; peňaženky potom vo formulári neopakujeme
    const express = checkout.createExpressCheckoutElement({
      buttonHeight: 48,
      paymentMethods: { applePay: !via || via === 'applepay' ? 'always' : 'never', googlePay: !via || via === 'gpay' ? 'always' : 'never', link: 'never', paypal: 'never', amazonPay: 'never', klarna: 'never' }
    });
    const payment = via ? null : checkout.createPaymentElement({ layout: { type: 'accordion', defaultCollapsed: false, radios: 'always', spacedAccordionItems: true }, wallets: { applePay: 'never', googlePay: 'never' } });
    express.on('ready', e => {
      if (!via) { if (e.availablePaymentMethods) $('pay-or').hidden = false; return; }
      // peňaženka na tomto zariadení nie je – ponúkneme platbu kartou
      if (e.availablePaymentMethods) wait.remove(); else location.replace(cardUrl);
    });
    express.mount('#pay-express');
    if (payment) { payment.on('ready', () => wait.remove()); payment.mount('#pay-element'); }

    const loaded = await checkout.loadActions();
    if (loaded.type !== 'success') throw loaded.error;
    const actions = loaded.actions;
    // sumu zobrazujeme z údajov Stripe, aby sa vždy zhodovala s tým, čo sa zaúčtuje
    const label = btn ? btn.lastChild : {}, total = actions.getSession().total.total.amount;
    label.textContent = ' Zaplatiť ' + total;
    if (btn) btn.disabled = false;

    const confirm = async options => {
      fail(''); if (btn) btn.disabled = true; label.textContent = ' Spracúvame platbu…';
      let result;
      try { result = await actions.confirm(options); }
      catch (e) { console.error(e); result = { type: 'error', error: { message: 'Platbu sa nepodarilo dokončiť. Skúste to znova.' } }; }
      // pri úspechu Stripe presmeruje späť do obchodu
      if (result.type === 'error') { fail(result.error.message); if (btn) btn.disabled = false; label.textContent = ' Zaplatiť ' + total; }
      return result;
    };
    if (btn) btn.addEventListener('click', () => confirm());
    express.on('confirm', async event => {
      const result = await confirm({ expressCheckoutConfirmEvent: event });
      if (result.type === 'error') event.paymentFailed({ reason: 'fail' });
    });
  } catch (e) { broken(e); }
})();
</script>
