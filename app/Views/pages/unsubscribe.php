<div class="container page" style="max-width:560px;text-align:center;padding-top:60px;padding-bottom:80px">
<?php if ($done): ?>
  <h1>Odhlásené</h1><p>Novinky a ponuky vám už posielať nebudeme. E-maily k objednávkam budú chodiť ďalej.</p><p><a class="btn" href="/">Späť do obchodu</a></p>
<?php elseif ($valid): ?>
  <h1>Odhlásiť odber noviniek?</h1><p>Po potvrdení vám už nebudeme posielať novinky a zľavy.</p>
  <form method="post"><button class="btn btn--lg">Odhlásiť odber</button></form>
<?php else: ?>
  <h1>Odkaz nie je platný</h1><p>Odber si môžete vypnúť aj po prihlásení v časti <a href="/ucet/profil">Profil a adresa</a>.</p>
<?php endif; ?>
</div>
