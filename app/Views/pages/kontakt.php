<?php
$f = ['name' => '', 'email' => '', 'phone' => '', 'topic' => '', 'order' => '', 'message' => ''];
foreach ($f as $k => $_) $f[$k] = old($k, $me[$k] ?? '');
if ($me) { $f['name'] = old('name', trim(($me['first_name'] ?? '') . ' ' . ($me['last_name'] ?? ''))); $f['email'] = old('email', $me['email']); $f['phone'] = old('phone', $me['phone'] ?? ''); }
clear_old();
$tel = preg_replace('/[^+0-9]/', '', (string)setting('company_phone'));
?>
<div class="container page">
  <nav class="breadcrumbs"><a href="/">Domov</a> <?= icon('chevron-right') ?><span>Kontakt</span></nav>

  <section class="ct-hero">
    <div>
      <span class="kicker">Zákaznícka podpora</span>
      <h1>Sme tu každý deň, <em>od 7:00 do 22:00.</em></h1>
      <p>Zavolajte, napíšte alebo vyplňte formulár. Odpovedáme rýchlo a po slovensky, aj cez víkend.</p>
    </div>
    <div class="ct-now" id="ct-now" data-open="1"><i></i><div><b id="ct-now-t">Práve máme otvorené</b><span>Denne 7:00–22:00</span></div></div>
  </section>

  <section class="ct-cards">
    <a href="tel:<?= e($tel) ?>"><span><?= icon('phone', 24) ?></span><small>Zavolajte nám</small><b><?= e(setting('company_phone')) ?></b><em>Denne 7:00–22:00</em></a>
    <a href="mailto:<?= e(setting('company_email')) ?>"><span><?= icon('mail', 24) ?></span><small>Napíšte e-mail</small><b><?= e(setting('company_email')) ?></b><em>Odpoveď spravidla do 1 pracovného dňa</em></a>
    <a href="/rychla-objednavka"><span><?= icon('cart', 24) ?></span><small>Objednajte rýchlo</small><b>Rýchla objednávka</b><em>Celý zoznam naraz, bez hľadania</em></a>
    <a href="/ucet/objednavky"><span><?= icon('package', 24) ?></span><small>Sledujte zásielku</small><b>Moje objednávky</b><em>Stav a faktúry v zákazníckom účte</em></a>
  </section>

  <section class="ct-grid" id="formular">
    <form class="ct-form" method="post" action="/kontakt/sprava"><?= csrf_field() ?>
      <h2>Napíšte nám</h2>
      <p class="muted">Vyplňte formulár a ozveme sa vám na uvedený e-mail.</p>
      <div style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
      <div class="grid-2">
        <div class="field"><label for="c-name">Meno a priezvisko</label><input class="input" id="c-name" name="name" value="<?= e($f['name']) ?>" autocomplete="name" required></div>
        <div class="field"><label for="c-email">E-mail</label><input class="input" id="c-email" type="email" name="email" value="<?= e($f['email']) ?>" autocomplete="email" required></div>
        <div class="field"><label for="c-phone">Telefón <small class="muted">(nepovinné)</small></label><input class="input" id="c-phone" type="tel" name="phone" value="<?= e($f['phone']) ?>" autocomplete="tel"></div>
        <div class="field"><label for="c-topic">Téma</label><select class="input" id="c-topic" name="topic"><?php foreach (ContactController::TOPICS as $t): ?><option <?= $f['topic'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="field"><label for="c-order">Číslo objednávky <small class="muted">(ak sa správa týka objednávky)</small></label><input class="input" id="c-order" name="order" value="<?= e($f['order']) ?>" placeholder="napr. DR-2026-000123"></div>
      <div class="field"><label for="c-msg">Vaša správa</label><textarea class="input" id="c-msg" name="message" rows="6" required minlength="10"><?= e($f['message']) ?></textarea></div>
      <label class="check" style="margin-bottom:18px"><input type="checkbox" name="consent" value="1" required> <span>Súhlasím so spracovaním osobných údajov na účel vybavenia mojej správy podľa <a href="/ochrana-osobnych-udajov" target="_blank">zásad ochrany osobných údajov</a>.</span></label>
      <button class="btn btn--lg" type="submit"><?= icon('mail', 18) ?> Odoslať správu</button>
    </form>

    <aside class="ct-side">
      <div class="ct-box">
        <h3>Prevádzkovateľ a prevádzka</h3>
        <p><b><?= e(setting('company_name')) ?></b><br><?= e(setting('company_street')) ?><br><?= e(setting('company_zip')) ?> <?= e(setting('company_city')) ?>, Slovenská republika (miesto podnikania)<br><b>Prevádzka:</b> <?= e(setting('shop_street')) ?>, <?= e(setting('shop_zip')) ?> <?= e(setting('shop_city')) ?></p>
        <dl>
          <div><dt>IČO</dt><dd><?= e(setting('company_ico')) ?></dd></div>
          <div><dt>DIČ</dt><dd><?= e(setting('company_dic')) ?></dd></div>
          <?php if (setting('company_icdph')): ?><div><dt>IČ DPH</dt><dd><?= e(setting('company_icdph')) ?></dd></div><?php endif; ?>
          <?php if (setting('company_register')): ?><div><dt>Registrácia</dt><dd><?= e(setting('company_register')) ?></dd></div><?php endif; ?>
          <?php if (setting('company_iban') && !str_contains(setting('company_iban'), '0000 0000')): ?><div><dt>IBAN</dt><dd><?= e(setting('company_iban')) ?></dd></div><?php endif; ?>
        </dl>
      </div>
      <div class="ct-box">
        <h3>Otváracie hodiny podpory</h3>
        <table class="hours"><?php foreach (['Pondelok', 'Utorok', 'Streda', 'Štvrtok', 'Piatok', 'Sobota', 'Nedeľa'] as $d): ?><tr><td><?= $d ?></td><td>7:00–22:00</td></tr><?php endforeach; ?></table>
        <p class="muted small" style="margin:12px 0 0">Internetový obchod je otvorený nonstop. Osobný odber nie je možný.</p>
      </div>
    </aside>
  </section>

  <section class="section">
    <div class="sec-head"><div><h2>Čo sa nás <em class="serif">najčastejšie pýtate</em></h2></div></div>
    <div class="lp-faq" style="max-width:none">
      <details><summary>Kedy dostanem objednávku?<?= icon('plus', 20) ?></summary><p>Objednávky prijaté do 14:00 expedujeme ten istý pracovný deň. Doručenie trvá 1–3 pracovné dni. Podrobnosti sú na stránke <a href="/doprava-a-platba">Doprava a platba</a>.</p></details>
      <details><summary>Ako môžem vrátiť tovar?<?= icon('plus', 20) ?></summary><p>Do 14 dní od prevzatia môžete odstúpiť od zmluvy bez udania dôvodu. Postup a formulár nájdete v časti <a href="/odstupenie-od-zmluvy">Odstúpenie od zmluvy</a>.</p></details>
      <details><summary>Tovar dorazil poškodený alebo vadný. Čo teraz?<?= icon('plus', 20) ?></summary><p>Napíšte nám cez formulár s fotografiou a číslom objednávky. Reklamáciu vybavíme podľa <a href="/reklamacie">reklamačného poriadku</a> do 30 dní, spravidla oveľa skôr.</p></details>
      <details><summary>Nakupujem na firmu. Dostanem faktúru na IČO?<?= icon('plus', 20) ?></summary><p>Áno. V pokladni zadajte firemné údaje. Pre pravidelné odbery pripravíme individuálnu ponuku v sekcii <a href="/pre-podniky">Pre podniky</a>.</p></details>
    </div>
  </section>

  <p class="muted small" style="max-width:860px;margin-top:36px">Spotrebiteľ sa môže pri nevyriešenom spore obrátiť na Slovenskú obchodnú inšpekciu (<a href="https://www.soi.sk" rel="noopener" target="_blank">www.soi.sk</a>), Prievozská 32, 827 99 Bratislava 27. Dozor nad ochranou osobných údajov vykonáva Úrad na ochranu osobných údajov SR (<a href="https://dataprotection.gov.sk" rel="noopener" target="_blank">dataprotection.gov.sk</a>).</p>
</div>
<script>
(() => { const h = new Date().getHours(), o = h >= 7 && h < 22, n = document.getElementById('ct-now'); n.dataset.open = o ? '1' : '0'; document.getElementById('ct-now-t').textContent = o ? 'Práve máme otvorené' : 'Teraz máme zatvorené, ozveme sa ráno'; })();
</script>
