<div class="container page"><h1>Profil a adresa</h1>
<div class="acc"><?php include __DIR__ . '/_nav.php'; ?>
<div>
  <form method="post" action="/ucet/fotka" enctype="multipart/form-data" class="card av-card"><?= csrf_field() ?>
    <?= avatar($u, 84) ?>
    <div><h3>Profilová fotka</h3><p class="muted" style="margin:0 0 12px">JPG, PNG alebo WEBP do 4 MB.</p>
      <label class="btn btn--ghost btn--sm" style="cursor:pointer">Vybrať fotku<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" hidden onchange="this.form.submit()"></label>
      <?php if ($u["avatar"]): ?><button class="btn btn--ghost btn--sm" name="remove" value="1" type="submit">Odstrániť</button><?php endif; ?></div>
  </form>
  <form method="post" action="/ucet/profil" class="card"><?= csrf_field() ?>
    <h3>Osobné údaje a doručovacia adresa</h3>
    <div class="grid-2"><div class="field"><label>Meno</label><input class="input" name="first_name" value="<?= e($u['first_name']) ?>" required></div><div class="field"><label>Priezvisko</label><input class="input" name="last_name" value="<?= e($u['last_name']) ?>" required></div>
      <div class="field"><label>E-mail</label><input class="input" value="<?= e($u['email']) ?>" disabled></div><div class="field"><label>Telefón</label><input class="input" name="phone" value="<?= e($u['phone']) ?>"></div></div>
    <div class="field"><label>Ulica a číslo</label><input class="input" name="street" value="<?= e($u['street']) ?>"></div>
    <div class="grid-2"><div class="field"><label>Mesto</label><input class="input" name="city" value="<?= e($u['city']) ?>"></div><div class="field"><label>PSČ</label><input class="input" name="zip" value="<?= e($u['zip']) ?>"></div></div>
    <h3 style="margin-top:8px">Firemné údaje (voliteľné, na faktúru)</h3>
    <div class="field"><label>Obchodné meno</label><input class="input" name="company" value="<?= e($u['company']) ?>"></div>
    <div class="grid-3"><div class="field"><label>IČO</label><input class="input" name="ico" value="<?= e($u['ico']) ?>"></div><div class="field"><label>DIČ</label><input class="input" name="dic" value="<?= e($u['dic']) ?>"></div><div class="field"><label>IČ DPH</label><input class="input" name="ic_dph" value="<?= e($u['ic_dph']) ?>"></div></div>
    <label class="check" style="margin-bottom:18px"><input type="checkbox" name="marketing" value="1" <?= $u['marketing_consent'] ? 'checked' : '' ?>> <span>Súhlasím so zasielaním noviniek a ponúk e-mailom.</span></label>
    <button class="btn" type="submit">Uložiť zmeny</button>
  </form>
  <form method="post" action="/ucet/heslo" class="card"><?= csrf_field() ?><h3>Zmena hesla</h3>
    <div class="grid-3"><div class="field"><label>Aktuálne heslo</label><input class="input" type="password" name="current" autocomplete="current-password" required></div><div class="field"><label>Nové heslo</label><input class="input" type="password" name="password" minlength="8" autocomplete="new-password" required></div><div class="field"><label>Nové heslo znova</label><input class="input" type="password" name="password2" minlength="8" autocomplete="new-password" required></div></div>
    <button class="btn btn--ghost" type="submit">Zmeniť heslo</button></form>
</div></div></div>
