<div class="container page">
  <div class="auth">
    <div class="a-side">
      <h2>Vytvorte si účet a získajte viac</h2>
      <ul>
        <li><?= icon('award', 22) ?><span><b>Body za každý nákup</b> – <?= e(setting('points_per_euro')) ?> bod za každé 1 € vašej objednávky</span></li>
        <?php foreach (array_slice($rewards, 0, 3) as $r): ?><li><?= icon('gift', 22) ?><span><?= e(Loyalty::describe($r)) ?> <b>za <?= num($r['points_cost']) ?> bodov</b></span></li><?php endforeach; ?>
      </ul>
    </div>
    <div class="a-form">
      <h2>Registrácia</h2>
      <form method="post" action="/registracia"><?= csrf_field() ?>
        <div class="grid-2">
          <div class="field"><label for="fn">Meno</label><input class="input" id="fn" name="first_name" value="<?= e(old('first_name')) ?>" autocomplete="given-name" required></div>
          <div class="field"><label for="ln">Priezvisko</label><input class="input" id="ln" name="last_name" value="<?= e(old('last_name')) ?>" autocomplete="family-name" required></div>
        </div>
        <div class="field"><label for="email">E-mail</label><input class="input" id="email" type="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" required></div>
        <div class="grid-2">
          <div class="field"><label for="pw">Heslo</label><input class="input" id="pw" type="password" name="password" minlength="8" autocomplete="new-password" required><div class="hint">Minimálne 8 znakov</div></div>
          <div class="field"><label for="pw2">Heslo znova</label><input class="input" id="pw2" type="password" name="password2" minlength="8" autocomplete="new-password" required></div>
        </div>
        <label class="check" style="margin-bottom:10px"><input type="checkbox" name="terms" value="1" required> <span>Súhlasím s <a href="/obchodne-podmienky" target="_blank">obchodnými podmienkami</a> a <a href="/ochrana-osobnych-udajov" target="_blank">ochranou osobných údajov</a>.</span></label>
        <label class="check" style="margin-bottom:18px"><input type="checkbox" name="marketing" value="1"> <span>Chcem dostávať novinky a ponuky e-mailom (nepovinné).</span></label>
        <button class="btn btn--lg btn--block" type="submit">Vytvoriť účet</button>
      </form>
      <p class="small muted" style="margin:20px 0 0;text-align:center">Už máte účet? <a href="/prihlasenie"><b>Prihláste sa</b></a></p>
    </div>
  </div>
  <?php include __DIR__ . '/_extra.php'; ?>
</div>
