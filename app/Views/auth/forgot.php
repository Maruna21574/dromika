<div class="container page"><div class="card" style="max-width:480px;margin:20px auto">
  <h2>Zabudnuté heslo</h2><p class="muted">Zadajte e-mail, na ktorý vám pošleme odkaz na nastavenie nového hesla.</p>
  <form method="post"><?= csrf_field() ?><div class="field"><label for="email">E-mail</label><input class="input" id="email" type="email" name="email" required autofocus></div>
  <button class="btn btn--block" type="submit">Odoslať odkaz</button></form>
  <p class="small" style="text-align:center;margin:16px 0 0"><a href="/prihlasenie">Späť na prihlásenie</a></p>
</div></div>
