<div class="container page"><div class="card" style="max-width:480px;margin:20px auto;text-align:center">
  <h2>Overte svoj e-mail</h2><p class="muted">Poslali sme 6-miestny kód na <b><?= e($email) ?></b>. Ak ho nevidíte, pozrite aj spam.</p>
  <form method="post" action="/overenie"><?= csrf_field() ?><div class="field"><label for="code">Overovací kód</label><input class="input" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" pattern="[0-9 ]{6,7}" required autofocus style="text-align:center;font-size:28px;letter-spacing:10px;font-weight:800"></div>
  <button class="btn btn--block" type="submit">Potvrdiť</button></form>
  <form method="post" action="/overenie/znova" style="margin-top:14px"><?= csrf_field() ?><button class="btn btn--ghost btn--block" type="submit">Poslať nový kód</button></form>
  <p class="small" style="margin:16px 0 0"><a href="/registracia">Zadal som nesprávny e-mail</a></p>
</div></div>
