<!DOCTYPE html>
<html lang="sk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Dromika – drogéria online') ?></title>
<meta name="description" content="<?= e($metaDesc ?? 'Dromika – moderná online drogéria. Domov. Čistota. Starostlivosť.') ?>">
<?php if (setting('gsc_verification')): ?><meta name="google-site-verification" content="<?= e(setting('gsc_verification')) ?>">
<?php endif; if (setting('bing_verification')): ?><meta name="msvalidate.01" content="<?= e(setting('bing_verification')) ?>">
<?php endif; ?><meta name="format-detection" content="telephone=yes">
<meta name="theme-color" content="#0b2455">
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex, follow"><?php endif; ?>
<link rel="canonical" href="<?= e(abs_url(strtok($_SERVER['REQUEST_URI'], '?'))) ?>">
<meta property="og:title" content="<?= e($title ?? 'Dromika') ?>">
<meta property="og:description" content="<?= e($metaDesc ?? 'Domov. Čistota. Starostlivosť.') ?>">
<meta property="og:type" content="<?= !empty($ogType) ? e($ogType) : 'website' ?>">
<meta property="og:site_name" content="Dromika"><meta property="og:locale" content="sk_SK"><meta property="og:url" content="<?= e(abs_url(strtok($_SERVER['REQUEST_URI'], '?'))) ?>">
<meta name="twitter:card" content="summary_large_image">
<script type="application/ld+json"><?= json_encode(["@context" => "https://schema.org", "@graph" => [
  ["@type" => "Organization", "@id" => abs_url("/#org"), "name" => "Dromika", "url" => abs_url("/"), "logo" => abs_url(asset("img/dromika-logo-navy.png")), "email" => setting("company_email"), "telephone" => setting("company_phone"),
   "taxID" => setting("company_dic"), "vatID" => setting("company_icdph") ?: null, "identifier" => setting("company_ico"),
   "address" => ["@type" => "PostalAddress", "streetAddress" => setting("company_street"), "postalCode" => setting("company_zip"), "addressLocality" => setting("company_city"), "addressCountry" => "SK"],
   "contactPoint" => [["@type" => "ContactPoint", "contactType" => "customer service", "telephone" => setting("company_phone"), "email" => setting("company_email"), "availableLanguage" => "sk", "hoursAvailable" => ["@type" => "OpeningHoursSpecification", "dayOfWeek" => ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"], "opens" => "07:00", "closes" => "22:00"]]]],
  ["@type" => "WebSite", "@id" => abs_url("/#web"), "url" => abs_url("/"), "name" => "Dromika", "inLanguage" => "sk", "publisher" => ["@id" => abs_url("/#org")],
   "potentialAction" => ["@type" => "SearchAction", "target" => abs_url("/hladat") . "?q={search_term_string}", "query-input" => "required name=search_term_string"]]
]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR) ?></script>
<?php $ogImg = $ogImage ?? og_image(); ?>
<meta property="og:image" content="<?= e($ogImg) ?>">
<meta property="og:image:type" content="image/jpeg"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">
<meta property="og:image:alt" content="<?= e($title ?? 'Dromika – drogéria online') ?>">
<meta name="twitter:image" content="<?= e($ogImg) ?>">
<meta name="theme-color" content="#0b2455">
<link rel="icon" type="image/png" sizes="32x32" href="<?= asset('img/favicon-32.png') ?>"><link rel="icon" type="image/png" sizes="192x192" href="<?= asset('img/favicon-192.png') ?>"><link rel="shortcut icon" href="/favicon.ico">
<link rel="apple-touch-icon" href="<?= asset('img/apple-touch-icon.png') ?>">
<link rel="preload" href="<?= asset('fonts/inter-latin.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<?= $head ?? '' ?>
</head>
<body>
<a href="#main" class="skip">Preskočiť na obsah</a>

<div class="topbar"><div class="container">
  <div class="tb-l">
    <span><i class="dot"></i> Doprava zadarmo od <?= money(setting('free_shipping_from')) ?></span>
    <span><i class="dot"></i> 14 dní na vrátenie tovaru</span>
    <span><i class="dot"></i> Body za každý nákup</span>
  </div>
  <div class="tb-r">
    <a class="tb-x" href="/rychla-objednavka">Rýchla objednávka</a><a class="tb-x" href="/pre-podniky">Pre podniky</a><a class="tb-x" href="/vernostny-program">Odmeny</a><a href="/doprava-a-platba">Doprava a platba</a><a href="/kontakt">Kontakt</a>
    <a href="tel:<?= e(preg_replace('/\s+/', '', setting('company_phone'))) ?>"><?= e(setting('company_phone')) ?></a>
  </div>
</div></div>

<header class="header" id="header">
  <div class="container hd-main">
    <button class="act burger" type="button" data-open="#menu" aria-label="Menu"><?= icon('menu', 24) ?></button>
    <a class="logo" href="/" aria-label="Dromika – domov"><img src="<?= asset('img/dromika-logo-navy.svg') ?>" alt="Dromika" width="160" height="48"></a>
    <form class="search" action="/hladat" method="get" role="search" autocomplete="off">
      <span class="s-ic"><?= icon('search', 20) ?></span>
      <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Hľadajte produkt, značku alebo EAN…" aria-label="Hľadať" data-suggest>
      <div class="suggest" id="suggest"></div>
    </form>
    <div class="actions">
      <?php if ($me): ?>
        <a class="act" href="<?= $me['role'] === 'admin' ? '/admin' : '/ucet' ?>"><?= !empty($me['avatar']) ? avatar($me, 26) : icon('user') ?><span class="lbl"><?= $me['role'] === 'admin' ? 'Administrácia' : e($me['first_name'] ?: 'Môj účet') ?></span></a>
      <?php else: ?>
        <a class="act" href="/prihlasenie"><?= icon('user') ?><span class="lbl">Prihlásiť sa</span></a>
      <?php endif; ?>
      <a class="act wish-link" href="/nakupny-zoznam" aria-label="Nákupný zoznam"><?= icon('heart') ?><span class="wish-n" data-wish-count hidden>0</span></a>
      <a class="act cart-pill" href="/kosik" id="cart-link"><?= icon('cart') ?><span class="lbl">Košík</span><span class="count" id="cart-count"><?= (int)$cartCount ?></span></a>
    </div>
  </div>
  <nav class="catnav hd-nav" aria-label="Kategórie"><div class="container">
    <?php foreach ($navTree as $c): ?>
      <div class="cn-item">
        <a class="cn-link" href="/kategoria/<?= e($c['slug']) ?>"><?= e($c['name']) ?> <?= $c['children'] ? icon('chevron-down') : '' ?></a>
        <?php if ($c['children']): ?>
        <div class="mega"><div class="container">
          <div class="mg-head"><h4><?= e($c['name']) ?></h4><a href="/kategoria/<?= e($c['slug']) ?>">Zobraziť všetko <?= icon('arrow-right', 16) ?></a></div>
          <div class="mg-grid">
          <?php foreach ($c['children'] as $s): ?><a class="mg-tile" href="/kategoria/<?= e($s['slug']) ?>"><span class="im"><?php if ($s['img']): ?><img src="<?= e(product_img($s['img'])) ?>" alt="" loading="lazy"><?php else: ?><?= icon($s['icon'] ?: 'box', 40) ?><?php endif; ?></span><b><?= e($s['name']) ?></b><small><?= (int)$s['cnt'] ?> produktov</small></a><?php endforeach; ?>
          </div>
        </div></div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    <div class="cn-end"><a href="/pre-podniky" class="b2b-link"><?= icon('package') ?> Pre podniky</a><a href="/vernostny-program"><?= icon('award') ?> Odmeny</a></div>
  </div></nav>
</header>
<div class="search-m"><form action="/hladat" method="get" autocomplete="off"><span class="s-ic"><?= icon('search', 20) ?></span><input type="search" name="q" placeholder="Hľadať produkt…" aria-label="Hľadať" data-suggest><div class="suggest"></div></form></div>
<div class="drawer-bg" id="drawer-bg"></div>
<aside class="drawer" id="menu" aria-label="Menu">
  <div class="d-head"><img src="<?= asset('img/dromika-logo-navy.svg') ?>" alt="Dromika"><button type="button" data-close aria-label="Zavrieť"><?= icon('close', 24) ?></button></div>
  <?php foreach ($navTree as $c): ?>
    <details><summary><span class="dthumb"><?php if ($c['img']): ?><img src="<?= e(product_img($c['img'])) ?>" alt=""><?php else: ?><?= icon($c['icon'] ?: 'box', 22) ?><?php endif; ?></span><span class="dn"><?= e($c['name']) ?><small><?= (int)$c['total'] ?> produktov</small></span><?= icon('chevron-down', 18) ?></summary>
      <div class="dsub"><?php foreach ($c['children'] as $s): ?><a href="/kategoria/<?= e($s['slug']) ?>"><span class="dthumb sm"><?php if ($s['img']): ?><img src="<?= e(product_img($s['img'])) ?>" alt=""><?php endif; ?></span><?= e($s['name']) ?><small><?= (int)$s['cnt'] ?></small></a><?php endforeach; ?>
      <a class="all" href="/kategoria/<?= e($c['slug']) ?>">Zobraziť všetko <?= icon('arrow-right', 16) ?></a></div></details>
  <?php endforeach; ?>
  <a class="d-link" href="/rychla-objednavka">Rýchla objednávka</a><a class="d-link" href="/pre-podniky">Pre podniky</a><a class="d-link" href="/vernostny-program">Vernostný program</a><a class="d-link" href="/doprava-a-platba">Doprava a platba</a>
  <a class="d-link" href="/kontakt">Kontakt</a><a class="d-link" href="<?= $me ? '/ucet' : '/prihlasenie' ?>"><?= $me ? 'Môj účet' : 'Prihlásenie / Registrácia' ?></a>
</aside>

<main id="main">
<?php $fl = flashes(); if ($fl): ?><div class="container flashes"><?php foreach ($fl as [$t, $m]): ?><div class="alert alert--<?= e($t) ?>" role="alert"><?= e($m) ?></div><?php endforeach; ?></div><?php endif; ?>
<?= $content ?>
</main>
<?php // výzvu na požiadavku tovaru ukazujeme len tam, kde zákazník tovar hľadá
if (preg_match('#^/($|\?|produkty|kategoria/|hladat)#', $_SERVER['REQUEST_URI'] ?? '')) include __DIR__ . '/../partials/request.php'; ?>

<section class="trustband" aria-label="Prečo nakupovať v Dromike"><div class="container">
  <div><?= icon('shield', 26) ?><b>Bezpečný nákup</b><span><?= Pricing::onlineAvailable() ? 'Šifrované spojenie, platby spracúva ' . Pricing::providerNames() . '. Údaje o karte nevidíme.' : 'Šifrované spojenie, platíte pohodlne pri prevzatí.' ?></span></div>
  <div><?= icon('refresh', 26) ?><b>14 dní na vrátenie</b><span>Odstúpenie od zmluvy bez udania dôvodu.</span></div>
  <div><?= icon('truck', 26) ?><b>Rýchle doručenie</b><span>Expedícia ten istý deň, doprava zadarmo od <?= money(setting('free_shipping_from')) ?>.</span></div>
  <div><?= icon('phone', 26) ?><b>Podpora každý deň</b><span><a href="tel:<?= e(preg_replace('/\s+/', '', setting('company_phone'))) ?>"><?= e(setting('company_phone')) ?></a> · 7:00–22:00</span></div>
  <div><?= icon('award', 26) ?><b>Overený predajca</b><span>Registrovaný podnikateľ, IČO <?= e(setting('company_ico')) ?>, Martin.</span></div>
</div></section>
<footer class="footer">
  <div class="container">
    <div class="f-hero"><h2>Domov. Čistota.<br><em class="serif">Starostlivosť.</em></h2><a class="btn btn--light btn--lg" href="/produkty">Prejsť do obchodu <?= icon('arrow-right', 18) ?></a></div>
    <div class="f-top">
      <div>
        <a class="f-logo" href="/"><img src="<?= asset('img/dromika-logo-white.svg') ?>" alt="Dromika" width="147" height="44"></a>
        <p class="f-about">Domov. Čistota. Starostlivosť.<br>Všetko pre váš každodenný život – z jedného miesta, s rýchlym doručením a vernostnými odmenami.</p>
        <div class="socials"><a href="<?= e(setting('social_facebook') ?: SOCIAL_FACEBOOK) ?>" target="_blank" rel="noopener" aria-label="Facebook"><img src="<?= asset('img/social-facebook.svg') ?>" alt="" width="22" height="22"></a><a href="<?= e(setting('social_instagram') ?: SOCIAL_INSTAGRAM) ?>" target="_blank" rel="noopener" aria-label="Instagram"><img src="<?= asset('img/social-instagram.svg') ?>" alt="" width="22" height="22"></a></div>
        <div class="pay-title">Bezpečné platby</div><?= pay_logos() ?><div class="pay-title">Doručenie</div><?= pay_logos(['packeta'], 'pay-logos ship') ?>
      </div>
      <div><h4>Nákup</h4><ul>
        <li><a href="/produkty">Všetky produkty</a></li><li><a href="/rychla-objednavka">Rýchla objednávka</a></li><li><a href="/doprava-a-platba">Doprava a platba</a></li><li><a href="/reklamacie">Reklamácie</a></li><li><a href="/odstupenie-od-zmluvy">Odstúpenie od zmluvy</a></li><li><a href="/vernostny-program">Vernostný program</a></li></ul></div>
      <div><h4>Spoločnosť</h4><ul>
        <li><a href="/o-nas">O nás</a></li><li><a href="/kontakt">Kontakt</a></li><li><a href="/obchodne-podmienky">Obchodné podmienky</a></li><li><a href="/ochrana-osobnych-udajov">Ochrana osobných údajov</a></li><li><a href="/cookies">Cookies</a></li></ul></div>
      <div class="f-contact"><h4>Kontakt</h4>
        <div><?= icon('phone', 18) ?> <?= e(setting('company_phone')) ?></div>
        <div><?= icon('mail', 18) ?> <a href="mailto:<?= e(setting('company_email')) ?>" style="color:#fff"><?= e(setting('company_email')) ?></a></div>
        <div><?= icon('clock', 18) ?> <?= e(setting('shop_open_hours')) ?></div>
      </div>
    </div>
    <div class="f-bottom"><span>© <?= date('Y') ?> <?= e(setting('company_name')) ?> · IČO <?= e(setting('company_ico')) ?> · DIČ <?= e(setting('company_dic')) ?><?= setting('company_icdph') ? ' · IČ DPH ' . e(setting('company_icdph')) : '' ?></span><span><a href="/obchodne-podmienky" style="color:inherit">Obchodné podmienky</a> · <a href="/ochrana-osobnych-udajov" style="color:inherit">Ochrana údajov</a> · <a href="/cookies" style="color:inherit">Cookies</a></span></div>
  </div>
</footer>

<div class="cookie" id="cookie" role="dialog" aria-label="Cookies">
  <p>Používame iba nevyhnutné cookies potrebné na fungovanie košíka, prihlásenia a platby. Viac v <a href="/cookies">zásadách cookies</a> a <a href="/ochrana-osobnych-udajov">ochrane osobných údajov</a>.</p>
  <button class="btn btn--sm" type="button" id="cookie-ok">Rozumiem</button>
</div>
<?php include __DIR__ . '/../partials/request_dialog.php'; ?>
<?php include __DIR__ . '/../partials/quick_widget.php'; ?>
<div class="toasts" id="toasts" aria-live="polite"></div>
<script>window.DR = { csrf: <?= json_encode(csrf_token()) ?> };</script>
<?php if (trim((string)setting('packeta_api_key', ''))): ?><script>window.PACKETA_KEY = <?= json_encode(trim((string)setting('packeta_api_key'))) ?>;</script><?php endif; ?>
<?php if (trim((string)setting('mapy_api_key', ''))): ?><script>window.MAPY_KEY = <?= json_encode(trim((string)setting('mapy_api_key'))) ?>;</script><script src="<?= asset('js/address.js') ?>" defer></script><?php endif; ?>
<script src="<?= asset('js/app.js') ?>" defer></script>
<script src="<?= asset('js/wish.js') ?>" defer></script>
<script src="<?= asset('js/recent.js') ?>" defer></script>
<?php /* chatbot zatiaľ vypnutý (assets/js/chat.js) */ ?>
<?php if (isset($_GET['__ovf'])): ?><script src="/assets/js/_ovf.js"></script><?php endif; ?>
</body>
</html>
