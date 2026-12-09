<section class="b2b-form" id="dopyt">
  <div class="bf-side">
    <span class="kicker">Cenová ponuka</span>
    <h2>Dohodnite si podmienky pre vašu prevádzku</h2>
    <p>Napíšte nám, čo potrebujete. Pripravíme cenovú ponuku s množstevnými zľavami a pravidelným dodávaním.</p>
    <ul>
      <li><?= icon('check', 18) ?> Odpoveď do 1 pracovného dňa</li>
      <li><?= icon('check', 18) ?> Faktúra na IČO, platba na faktúru</li>
      <li><?= icon('check', 18) ?> Veľké balenia a pravidelné dodávky</li>
      <li><?= icon('check', 18) ?> Osobný kontakt, ktorý pozná vaše potreby</li>
    </ul>
    <div class="bf-contact"><?= icon('phone', 18) ?> <?= e(setting('company_phone')) ?> &nbsp; <?= icon('mail', 18) ?> <?= e(setting('company_email')) ?></div>
  </div>
  <form method="post" action="/pre-podniky/dopyt" class="bf-form">
    <?= csrf_field() ?>
    <div class="grid-2">
      <div class="field"><label>Názov firmy *</label><input class="input" name="company" value="<?= e($f['company']) ?>" required></div>
      <div class="field"><label>IČO</label><input class="input" name="ico" value="<?= e($f['ico']) ?>"></div>
    </div>
    <div class="field"><label>Typ prevádzky</label>
      <select class="input" name="segment"><option value="">Vyberte…</option><?php foreach (require ROOT . '/app/segments.php' as $sg): ?><option <?= $f['segment'] === $sg[0] ? 'selected' : '' ?>><?= e($sg[0]) ?></option><?php endforeach; ?><option <?= $f['segment'] === 'Iné' ? 'selected' : '' ?>>Iné</option></select></div>
    <div class="grid-2">
      <div class="field"><label>Kontaktná osoba *</label><input class="input" name="name" value="<?= e($f['name']) ?>" required></div>
      <div class="field"><label>Telefón *</label><input class="input" type="tel" name="phone" value="<?= e($f['phone']) ?>" required></div>
    </div>
    <div class="field"><label>E-mail *</label><input class="input" type="email" name="email" value="<?= e($f['email']) ?>" required></div>
    <div class="field"><label>Čo potrebujete?</label><textarea class="input" name="message" placeholder="Napr. mesačná spotreba, zoznam produktov, frekvencia dodávok…"><?= e($f['message']) ?></textarea></div>
    <button class="btn btn--lg btn--block" type="submit">Odoslať dopyt <?= icon('arrow-right', 18) ?></button>
  </form>
</section>
