<div class="container page">
  <div class="card" style="max-width:520px;margin:30px auto;text-align:center">
    <span class="badge badge--pending" style="margin-bottom:14px">DEMO – testovacie prostredie</span>
    <h2>Simulácia platobnej brány</h2>
    <p class="muted">Žiadna platobná brána nie je zapnutá (Admin → Nastavenia). Takto bude vyzerať presmerovanie na bránu. Vyberte výsledok platby:</p>
    <p style="font-size:2rem;font-weight:800;color:#0b2455"><?= money($o['total']) ?></p>
    <form method="post" style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
      <?= csrf_field() ?><input type="hidden" name="t" value="<?= e($o['access_token']) ?>">
      <button class="btn btn--accent" name="result" value="pay">Simulovať úspešnú platbu</button>
      <button class="btn btn--ghost" name="result" value="fail">Simulovať zrušenú platbu</button>
    </form>
  </div>
</div>
