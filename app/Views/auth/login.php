<div class="container page">
  <div class="auth">
    <div class="a-side">
      <h2>Váš účet Dromika</h2>
      <ul><li><?= icon('award', 22) ?><span>Body za každý nákup a odmeny zadarmo</span></li><li><?= icon('receipt', 22) ?><span>História objednávok a faktúry na jednom mieste</span></li><li><?= icon('truck', 22) ?><span>Rýchlejšia pokladňa s uloženou adresou</span></li></ul>
    </div>
    <div class="a-form">
      <h2>Prihlásenie</h2>
      <form method="post" action="/prihlasenie"><?= csrf_field() ?>
        <div class="field"><label for="email">E-mail</label><input class="input" id="email" type="text" inputmode="email" autocapitalize="none" name="email" value="<?= e(old('email')) ?>" autocomplete="email" required autofocus></div>
        <div class="field"><label for="password">Heslo</label><input class="input" id="password" type="password" name="password" autocomplete="current-password" required></div>
        <p class="small"><a href="/zabudnute-heslo">Zabudli ste heslo?</a></p>
        <button class="btn btn--lg btn--block" type="submit">Prihlásiť sa</button>
      </form>
      <p class="small muted" style="margin:20px 0 0;text-align:center">Nemáte účet? <a href="/registracia"><b>Zaregistrujte sa zadarmo</b></a></p>
    </div>
  </div>
  <?php include __DIR__ . '/_extra.php'; ?>
</div>
