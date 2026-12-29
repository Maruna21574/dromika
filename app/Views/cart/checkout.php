<?php
$err = fn($k) => isset($errors[$k]) ? '<div class="err">' . e($errors[$k]) . '</div>' : '';
$cls = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
$pk = trim((string)setting('packeta_api_key', ''));
$n = 0; $step = function () use (&$n) { return ++$n; };
?>
<div class="container page co-page">
  <div class="co-head"><h1>Pokladňa</h1>
    <ol class="co-steps"><li class="done"><i><?= icon('check', 14) ?></i> Košík</li><li class="on"><i>2</i> Doručenie a platba</li><li><i>3</i> Dokončenie</li></ol></div>

  <form method="post" action="/pokladna" id="checkout-form" novalidate>
    <?= csrf_field() ?>
    <div class="cart-layout">
      <div class="co-main">
        <?php if (!Auth::check()): ?>
          <div class="co-login"><span><?= icon('user', 20) ?> Máte účet? Prihláste sa a získajte body za nákup.</span><a class="btn btn--ghost btn--sm" href="/prihlasenie">Prihlásiť sa</a></div>
        <?php endif; ?>

        <section class="co-card">
          <h2><i><?= $step() ?></i> Kontaktné údaje</h2>
          <div class="grid-2">
            <div class="field"><label for="first_name">Meno</label><input class="input<?= $cls('first_name') ?>" id="first_name" name="first_name" value="<?= e($f['first_name']) ?>" autocomplete="given-name" required><?= $err('first_name') ?></div>
            <div class="field"><label for="last_name">Priezvisko</label><input class="input<?= $cls('last_name') ?>" id="last_name" name="last_name" value="<?= e($f['last_name']) ?>" autocomplete="family-name" required><?= $err('last_name') ?></div>
            <div class="field"><label for="email">E-mail</label><input class="input<?= $cls('email') ?>" id="email" type="email" name="email" value="<?= e($f['email'] ?: (Auth::user()['email'] ?? '')) ?>" autocomplete="email" required><?= $err('email') ?></div>
            <div class="field"><label for="phone">Telefón</label><input class="input<?= $cls('phone') ?>" id="phone" type="tel" name="phone" value="<?= e($f['phone']) ?>" placeholder="+421 900 000 000" autocomplete="tel" required><?= $err('phone') ?></div>
          </div>
        </section>

        <section class="co-card">
          <h2><i><?= $step() ?></i> Doprava</h2>
          <div class="tiles">
            <?php $ic = ['courier' => 'truck', 'packeta' => 'pin']; foreach (Pricing::SHIPPING as $k => $s): $price = Pricing::shippingPrice($k); ?>
              <label class="tile"><input type="radio" name="shipping" value="<?= $k ?>" <?= $f['shipping'] === $k ? 'checked' : '' ?>>
                <span class="t-ic"><?= icon($ic[$k] ?? 'box', 26) ?></span>
                <span class="t-t"><b><?= e($s['label']) ?></b><small><?= e($s['desc']) ?></small></span>
                <span class="t-p" data-ship="<?= $k ?>"><?= $q['free_shipping'] ? 'Zadarmo' : money($price) ?></span></label>
            <?php endforeach; ?>
          </div>

          <div class="ship-pane" id="pane-courier"><div class="pane-t" id="addr-title">Adresa doručenia</div>
            <div class="field"><label for="street">Ulica a číslo domu</label><input class="input<?= $cls('street') ?>" id="street" name="street" value="<?= e($f['street']) ?>" autocomplete="street-address"><?= $err('street') ?></div>
            <div class="grid-2">
              <div class="field"><label for="city">Mesto</label><input class="input<?= $cls('city') ?>" id="city" name="city" value="<?= e($f['city']) ?>" autocomplete="address-level2"><?= $err('city') ?></div>
              <div class="field"><label for="zip">PSČ</label><input class="input<?= $cls('zip') ?>" id="zip" name="zip" value="<?= e($f['zip']) ?>" placeholder="811 01" autocomplete="postal-code"><?= $err('zip') ?></div>
            </div>
          </div>

          <div class="ship-pane" id="pickup-box" <?= $f['shipping'] === 'packeta' ? '' : 'hidden' ?>>
            <div class="pp-box<?= $f['pickup_point'] ? ' has' : '' ?><?= $err('pickup_point') ? ' bad' : '' ?>" id="pp-box">
              <span class="pp-logo"><?= icon('pin', 24) ?></span>
              <div class="pp-txt"><b id="pp-title"><?= $f['pickup_point'] ? e($f['pickup_point']) : 'Výdajné miesto Zásielkovne' ?></b><small id="pp-sub"><?= $f['pickup_point'] ? 'Zvolené výdajné miesto' : 'Vyberte si výdajné miesto alebo Z-BOX na mape' ?></small></div>
              <?php if ($pk): ?><button class="btn btn--sm" type="button" id="pp-pick"><?= $f['pickup_point'] ? 'Zmeniť' : 'Vybrať na mape' ?></button><?php endif; ?>
            </div>
            <input type="hidden" name="pickup_point" id="pickup_point" value="<?= e($f['pickup_point']) ?>">
            <?php if (!$pk): ?><div class="field" style="margin-top:12px"><label for="pickup_manual">Výdajné miesto (mesto, ulica alebo ID)</label><input class="input" id="pickup_manual" value="<?= e($f['pickup_point']) ?>" placeholder="napr. Z-BOX Bratislava, Obchodná 10"><div class="hint">Mapa výdajných miest sa zobrazí po zadaní API kľúča Zásielkovne v administrácii.</div></div><?php endif; ?>
            <?= $err('pickup_point') ?>
          </div>

          <details class="co-firm"<?= $f['company'] || $f['payment'] === 'invoice' || isset($errors['company']) || isset($errors['ico']) ? ' open' : '' ?>>
            <summary>Nakupujem na firmu (IČO, DIČ)</summary>
            <div class="field"><label for="company">Obchodné meno</label><input class="input<?= $cls('company') ?>" id="company" name="company" value="<?= e($f['company']) ?>"><?= $err('company') ?></div>
            <div class="grid-3">
              <div class="field"><label>IČO</label><input class="input<?= $cls('ico') ?>" name="ico" value="<?= e($f['ico']) ?>"><?= $err('ico') ?></div>
              <div class="field"><label>DIČ</label><input class="input" name="dic" value="<?= e($f['dic']) ?>"></div>
              <div class="field"><label>IČ DPH</label><input class="input" name="ic_dph" value="<?= e($f['ic_dph']) ?>"></div>
            </div>
          </details>
        </section>

        <section class="co-card">
          <h2><i><?= $step() ?></i> Platba</h2>
          <div class="tiles">
            <?php $pi = ['gopay' => 'card', 'stripe' => 'card', 'cod' => 'receipt', 'invoice' => 'receipt'];
            $logo = ['applepay' => 'applepay', 'gpay' => 'googlepay'];
            // vypnuté brány skryjeme; ak nie je zapnutá žiadna, ukážeme neaktívnu „Platbu online“
            $methods = Pricing::onlineAvailable() ? array_filter(Pricing::PAYMENT, [Pricing::class, 'available'], ARRAY_FILTER_USE_KEY) : ['gopay' => ['label' => 'Platba online', 'desc' => ''], 'cod' => Pricing::PAYMENT['cod']] + (Pricing::invoiceEnabled() ? ['invoice' => Pricing::PAYMENT['invoice']] : []);
            if (Pricing::available('stripe')) {
                $methods['stripe']['desc'] = 'Visa, Mastercard a ďalšie karty';
                $methods = Pricing::WALLETS + $methods; // peňaženky ako prvé
            }
            foreach ($methods as $k => $s): $wallet = isset(Pricing::WALLETS[$k]); $off = !$wallet && !Pricing::available($k); ?>
              <label class="tile<?= $off ? ' is-off' : '' ?>" data-pay="<?= $k ?>"><input type="radio" name="payment" value="<?= $k ?>" <?= $f['payment'] === $k ? 'checked' : '' ?><?= $off ? ' disabled' : '' ?>>
                <span class="t-ic"><?php if ($wallet): ?><img src="<?= asset('img/pay/' . $logo[$k] . '-mark.svg') ?>" alt="" width="34" height="34"><?php else: ?><?= icon($pi[$k] ?? 'card', 26) ?><?php endif; ?></span>
                <span class="t-t"><b><?= e($s['label']) ?></b><small><?= $off ? 'Pripravujeme platobnú bránu' : e($s['desc']) ?></small></span>
                <span class="t-p"><?= $off ? '' : ($k === 'cod' && (float)setting('cod_fee') > 0 ? '+' . money(setting('cod_fee')) : 'Zadarmo') ?></span></label>
            <?php endforeach; ?>
          </div>
        </section>

        <?php if (Auth::check() && $vouchers): ?>
        <section class="co-card">
          <h2><i><?= $step() ?></i> Vernostná odmena</h2>
          <div class="tiles">
            <label class="tile"><input type="radio" name="reward" value="" <?= $f['reward'] === '' ? 'checked' : '' ?>><span class="t-ic"><?= icon('close', 22) ?></span><span class="t-t"><b>Bez odmeny</b><small>Poukaz si ponechám na neskôr</small></span></label>
            <?php foreach ($vouchers as $v): ?>
              <label class="tile"><input type="radio" name="reward" value="<?= (int)$v['id'] ?>" <?= $f['reward'] == $v['id'] ? 'checked' : '' ?>><span class="t-ic"><?= icon('gift', 24) ?></span><span class="t-t"><b><?= e($v['name']) ?></b><small>Poukaz <?= e($v['code']) ?></small></span></label>
            <?php endforeach; ?>
          </div>
        </section>
        <?php endif; ?>

        <section class="co-card">
          <h2><i><?= $step() ?></i> Dokončenie</h2>
          <div class="field"><label for="note">Poznámka k objednávke (nepovinné)</label><textarea class="input" id="note" name="note" maxlength="500"><?= e($f['note']) ?></textarea></div>
          <?php if (!Auth::check()): ?>
            <label class="check box"><input type="checkbox" name="create_account" value="1" id="create-account"> <span><b>Vytvoriť účet a zbierať body</b><small>Zadajte heslo – body, faktúry a históriu objednávok nájdete v účte.</small></span></label>
            <div class="field" id="pw-box" hidden><label for="password">Heslo (min. 8 znakov)</label><input class="input<?= $cls('password') ?>" type="password" id="password" name="password" autocomplete="new-password"><?= $err('password') ?></div>
          <?php endif; ?>
          <?php if (empty(Auth::user()['marketing_consent'])): ?>
            <label class="check box"><input type="checkbox" name="marketing" value="1" <?= !empty($f['marketing']) ? 'checked' : '' ?>> <span><b>Chcem dostávať zľavy a novinky e-mailom</b><small>Nepovinné. Odhlásiť sa môžete kedykoľvek.</small></span></label>
          <?php endif; ?>
          <label class="check box"><input type="checkbox" name="terms" value="1"> <span>Súhlasím s <a href="/obchodne-podmienky" target="_blank">obchodnými podmienkami</a> a beriem na vedomie <a href="/ochrana-osobnych-udajov" target="_blank">zásady ochrany osobných údajov</a>.</span></label>
          <?= $err('terms') ?>
        </section>
      </div>

      <aside class="sum-panel" id="summary"><?= View::partial('cart/_summary', ['lines' => $lines, 'q' => $q]) ?></aside>
    </div>
    <div class="co-submit">
      <button class="btn btn--lg" type="submit" id="pay-btn">Objednať s povinnosťou platby</button>
    </div>
  </form>
</div>
