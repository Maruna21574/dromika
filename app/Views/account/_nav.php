<?php $accNav = ['dashboard' => ['/ucet', 'home', 'Prehľad'], 'orders' => ['/ucet/objednavky', 'package', 'Objednávky'], 'invoices' => ['/ucet/faktury', 'receipt', 'Faktúry'], 'points' => ['/ucet/body', 'award', 'Body a odmeny'], 'profile' => ['/ucet/profil', 'user', 'Profil a adresa']]; ?>
<nav class="acc-nav" aria-label="Zákaznícky účet">
  <div class="who"><?= avatar($me, 56) ?><b><?= e(trim(($me['first_name'] ?? '') . ' ' . ($me['last_name'] ?? ''))) ?></b><span><?= e($me['email']) ?></span></div>
  <?php foreach ($accNav as $k => [$href, $ic, $label]): ?><a href="<?= $href ?>" class="<?= ($tab ?? '') === $k ? 'active' : '' ?>"><?= icon($ic, 20) ?> <?= $label ?></a><?php endforeach; ?>
  <form method="post" action="/odhlasenie"><?= csrf_field() ?><button class="lnk" type="submit"><?= icon('logout', 20) ?> Odhlásiť sa</button></form>
</nav>
