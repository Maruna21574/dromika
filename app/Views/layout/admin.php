<!DOCTYPE html><html lang="sk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title><?= e($title ?? 'Administrácia') ?></title><link rel="icon" type="image/png" sizes="32x32" href="<?= asset('img/favicon-32.png') ?>"><link rel="stylesheet" href="<?= asset('css/app.css') ?>"></head>
<body class="admin"><div class="adm">
<aside class="adm-side">
  <a class="logo" href="/admin"><img src="<?= asset('img/dromika-logo-white.svg') ?>" alt="Dromika"><span class="badge-adm">Admin</span></a>
  <button type="button" class="adm-burger" aria-expanded="false"><?= icon('menu', 20) ?> Menu</button>
  <?php $nav = ['dashboard' => ['/admin', 'chart', 'Prehľad'], 'orders' => ['/admin/objednavky', 'receipt', 'Objednávky'], 'products' => ['/admin/produkty', 'package', 'Produkty'], 'categories' => ['/admin/kategorie', 'tag', 'Kategórie'], 'customers' => ['/admin/zakaznici', 'users', 'Zákazníci'], 'reviews' => ['/admin/hodnotenia', 'star', 'Hodnotenia'], 'newsletter' => ['/admin/newsletter', 'mail', 'Newsletter'], 'rewards' => ['/admin/odmeny', 'award', 'Vernostné odmeny'], 'settings' => ['/admin/nastavenia', 'settings', 'Nastavenia']];
  $pendingN = (int)DB::val("SELECT COUNT(*) FROM orders WHERE status IN ('pending','processing')"); ?>
  <nav><?php foreach ($nav as $k => [$href, $ic, $label]): ?><a href="<?= $href ?>" class="<?= ($adminNav ?? 'dashboard') === $k ? 'active' : '' ?>"><?= icon($ic, 20) ?> <?= $label ?><?= $k === 'orders' && $pendingN ? '<span class="n">' . $pendingN . '</span>' : '' ?></a><?php endforeach; ?></nav>
  <div class="bottom"><div class="sep"></div><nav><a href="/" target="_blank"><?= icon('eye', 20) ?> Zobraziť obchod</a></nav>
    <form method="post" action="/odhlasenie"><?= csrf_field() ?><nav><a href="#" onclick="this.closest('form').submit();return false"><?= icon('logout', 20) ?> Odhlásiť (<?= e($me['first_name']) ?>)</a></nav></form></div>
</aside>
<main class="adm-main">
<?php foreach (flashes() as [$t, $m]): ?><div class="alert alert--<?= e($t) ?>" role="alert"><?= e($m) ?></div><?php endforeach; ?>
<?= $content ?>
</main></div>
<script>window.DR = { csrf: <?= json_encode(csrf_token()) ?> };</script><script src="<?= asset('js/admin.js') ?>" defer></script>
</body></html>
