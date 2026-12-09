<dialog class="req-dlg" id="req-dlg">
  <form method="post" action="/poziadavka-na-tovar"><?= csrf_field() ?>
    <button class="req-x" type="button" data-req-close aria-label="Zavrieť"><?= icon('close', 20) ?></button>
    <h2>Zoženieme to pre vás</h2>
    <p class="muted">Napíšte, aký tovar hľadáte (značka, názov, veľkosť balenia). Ozveme sa s cenou a dostupnosťou a pridáme ho do vašej objednávky.</p>
    <div style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
    <div class="field"><label for="rq-p">Čo hľadáte?</label><textarea class="input" id="rq-p" name="product" rows="3" required minlength="3" placeholder="Napr. Ariel Platinum kapsuly 40 ks"></textarea></div>
    <div class="grid-2">
      <div class="field"><label for="rq-q">Koľko kusov <small class="muted">(nepovinné)</small></label><input class="input" id="rq-q" name="qty" placeholder="napr. 2 ks"></div>
      <div class="field"><label for="rq-n">Meno <small class="muted">(nepovinné)</small></label><input class="input" id="rq-n" name="name" value="<?= e(trim(($me['first_name'] ?? '') . ' ' . ($me['last_name'] ?? ''))) ?>" autocomplete="name"></div>
    </div>
    <div class="grid-2">
      <div class="field"><label for="rq-e">E-mail</label><input class="input" id="rq-e" type="email" name="email" value="<?= e($me['email'] ?? '') ?>" autocomplete="email" required></div>
      <div class="field"><label for="rq-t">Telefón <small class="muted">(nepovinné)</small></label><input class="input" id="rq-t" type="tel" name="phone" value="<?= e($me['phone'] ?? '') ?>" autocomplete="tel"></div>
    </div>
    <label class="check" style="margin-bottom:18px"><input type="checkbox" name="consent" value="1" required> <span>Súhlasím so spracovaním údajov na účel vybavenia požiadavky podľa <a href="/ochrana-osobnych-udajov" target="_blank">zásad ochrany osobných údajov</a>.</span></label>
    <button class="btn btn--lg btn--block" type="submit"><?= icon('mail', 18) ?> Odoslať požiadavku</button>
  </form>
</dialog>
<script>
(() => {
  const d = document.getElementById('req-dlg'); if (!d) return;
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-request]');
    if (b) { document.getElementById('rq-p').value = b.dataset.request || ''; d.showModal(); document.getElementById('rq-p').focus(); return; }
    if (e.target.closest('[data-req-close]') || e.target === d) d.close();
  });
})();
</script>
