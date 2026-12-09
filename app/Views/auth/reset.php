<div class="container page"><div class="card" style="max-width:480px;margin:20px auto">
  <h2>Nové heslo</h2>
  <form method="post"><?= csrf_field() ?>
    <div class="field"><label for="pw">Nové heslo</label><input class="input" id="pw" type="password" name="password" minlength="8" required autofocus></div>
    <div class="field"><label for="pw2">Nové heslo znova</label><input class="input" id="pw2" type="password" name="password2" minlength="8" required></div>
    <button class="btn btn--block" type="submit">Uložiť heslo</button></form>
</div></div>
