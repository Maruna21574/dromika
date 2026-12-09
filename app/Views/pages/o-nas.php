<?php
$stat = DB::one('SELECT COUNT(*) n, COUNT(DISTINCT brand) b FROM products WHERE is_active = 1');
$brands = DB::all("SELECT brand, COUNT(*) c FROM products WHERE is_active = 1 AND brand <> '' GROUP BY brand ORDER BY c DESC LIMIT 18");
$cats = DB::one('SELECT COUNT(*) n FROM categories WHERE is_active = 1 AND parent_id IS NULL')['n'] ?? 0;
?>
<div class="container page">
  <nav class="breadcrumbs"><a href="/">Domov</a> <?= icon('chevron-right') ?><span>O nás</span></nav>

  <section class="ab-hero">
    <div>
      <span class="kicker">O spoločnosti Dromika</span>
      <h1>Drogéria, ktorá šetrí váš čas aj peňaženku.</h1>
      <p>Dromika je slovenský internetový obchod s drogistickým tovarom. Ponúkame overené značky z každodennej domácnosti, férové ceny a doručenie, na ktoré sa môžete spoľahnúť. A za každý nákup vám pripíšeme body.</p>
      <div class="ab-cta"><a class="btn btn--light btn--lg" href="/produkty">Prejsť do obchodu <?= icon('arrow-right', 18) ?></a><a class="btn btn--lg btn--ghost" style="color:#fff;border-color:rgba(255,255,255,.35)" href="/kontakt">Kontaktujte nás</a></div>
    </div>
    <div class="ab-open"><?= icon('clock', 26) ?><small>Zákaznícka podpora</small><b>Denne 7:00–22:00</b><span>vrátane víkendov a sviatkov</span></div>
  </section>

  <section class="ab-stats">
    <div><b><?= num((int)$stat['n']) ?>+</b><span>produktov skladom a v ponuke</span></div>
    <div><b><?= num((int)$stat['b']) ?></b><span>overených značiek</span></div>
    <div><b>1–3 dni</b><span>doručenie po celom Slovensku</span></div>
    <div><b>14 dní</b><span>na vrátenie tovaru</span></div>
  </section>

  <section class="section ab-story">
    <div>
      <span class="kicker k-blue">Náš príbeh</span>
      <h2>Nákup bez zbytočných zdržaní</h2>
    </div>
    <div class="ab-text">
      <p>Každý z nás nakupuje čistiace prostriedky, kozmetiku a hygienu pravidelne. Je to nákup, ktorý nikoho nebaví, ale musí byť rýchly, jasný a bez prekvapení. Preto sme vytvorili obchod, v ktorom nájdete to, čo poznáte z domácnosti, za prehľadné ceny a bez skrytých poplatkov.</p>
      <p>Spolupracujeme s etablovaným slovenským veľkoobchodným dodávateľom drogistického tovaru, vďaka čomu držíme širokú ponuku a rýchlu expedíciu. Do ponuky zaraďujeme výhradne známe značky, ktorým ľudia dôverujú. Nepredávame obskúrne značky ani lacné napodobeniny.</p>
      <p>Pre tých, ktorí nakupujú často, sme pripravili vernostný program a rýchlu objednávku, v ktorej si poskladáte celý zoznam naraz. Pre firmy máme samostatnú sekciu s produktmi pre kancelárie, gastro prevádzky aj školy.</p>
    </div>
  </section>

  <section class="section">
    <div class="sec-head"><div><h2>Na čom si <em class="serif">zakladáme</em></h2><p>Štyri pravidlá, podľa ktorých obchod prevádzkujeme.</p></div></div>
    <div class="ab-values">
      <article><span><?= icon('shield', 26) ?></span><h3>Overené značky</h3><p>V ponuke nájdete len produkty, ktoré poznáte z bežných domácností. Žiadne experimenty.</p></article>
      <article><span><?= icon('tag', 26) ?></span><h3>Transparentné ceny</h3><p>Cena v obchode je cena na faktúre. Doprava a poplatky sú viditeľné pred odoslaním objednávky.</p></article>
      <article><span><?= icon('truck', 26) ?></span><h3>Rýchla expedícia</h3><p>Objednávky prijaté do 14:00 expedujeme ten istý pracovný deň. Doručíme kuriérom aj do Zásielkovne.</p></article>
      <article><span><?= icon('award', 26) ?></span><h3>Odmena za vernosť</h3><p>Za každý nákup získate body a vymeníte ich za zľavu, dopravu zadarmo alebo darček.</p></article>
    </div>
  </section>

  <section class="section">
    <div class="sec-head"><div><h2>Ako prebieha <em class="serif">vaša objednávka</em></h2><p>Od kliknutia po prevzatie zásielky.</p></div></div>
    <div class="ab-flow">
      <div><i>1</i><b>Objednáte</b><span>Cez obchod alebo rýchlu objednávku. Nákup je možný aj bez registrácie.</span></div>
      <div><i>2</i><b>Potvrdíme</b><span>Dostanete e-mail s rekapituláciou a platobnými údajmi.</span></div>
      <div><i>3</i><b>Zbalíme</b><span>Tovar skontrolujeme a bezpečne zabalíme, spravidla v ten istý deň.</span></div>
      <div><i>4</i><b>Doručíme</b><span>Kuriér alebo Zásielkovňa. O stave vás informujeme e-mailom.</span></div>
    </div>
  </section>

  <?php if ($brands): ?>
  <section class="section">
    <div class="sec-head"><div><h2>Značky, ktoré <em class="serif">poznáte</em></h2><p>Výber z ponuky obchodu.</p></div><a class="btn btn--ghost btn--sm" href="/produkty">Všetky produkty</a></div>
    <div class="ab-brands"><?php foreach ($brands as $b): ?><a href="/produkty?brand[]=<?= urlencode($b['brand']) ?>"><?= e($b['brand']) ?></a><?php endforeach; ?></div>
  </section>
  <?php endif; ?>

  <section class="section ab-two">
    <article class="ab-card"><span class="kicker k-blue">Pre domácnosti</span><h3>Pravidelná starostlivosť o domov</h3><p>Čistiace prostriedky, pracie prášky, kozmetika, detská starostlivosť a hygiena na jednom mieste. S vernostným programom sa vám každý nákup vráti.</p><a class="btn btn--sm" href="/vernostny-program">Vernostný program <?= icon('arrow-right', 16) ?></a></article>
    <article class="ab-card dark"><span class="kicker">Pre firmy</span><h3>Hygiena pre prevádzky a kancelárie</h3><p>Zostavíme ponuku pre kaviarne, reštaurácie, školy, škôlky aj kancelárie. Faktúra na IČO, veľké balenia a pravidelné dodávky.</p><a class="btn btn--light btn--sm" href="/pre-podniky">Ponuka pre firmy <?= icon('arrow-right', 16) ?></a></article>
  </section>

  <section class="section">
    <div class="ab-company">
      <div><span class="kicker k-blue">Prevádzkovateľ</span><h2>Firemné údaje</h2><p>Dromika je prevádzkovaná oficiálne zaregistrovaným subjektom. Všetky údaje overíte vo verejných registroch.</p></div>
      <dl>
        <div><dt>Obchodné meno</dt><dd><?= e(setting('company_name')) ?></dd></div>
        <div><dt>Miesto podnikania</dt><dd><?= e(setting('company_street')) ?>, <?= e(setting('company_zip')) ?> <?= e(setting('company_city')) ?></dd></div>
        <div><dt>Prevádzka</dt><dd><?= e(setting('shop_street')) ?>, <?= e(setting('shop_zip')) ?> <?= e(setting('shop_city')) ?></dd></div>
        <div><dt>IČO</dt><dd><?= e(setting('company_ico')) ?></dd></div>
        <div><dt>DIČ</dt><dd><?= e(setting('company_dic')) ?></dd></div>
        <?php if (setting('company_icdph')): ?><div><dt>IČ DPH</dt><dd><?= e(setting('company_icdph')) ?></dd></div><?php endif; ?>
        <div><dt>Kontakt</dt><dd><?= e(setting('company_email')) ?> · <?= e(setting('company_phone')) ?></dd></div>
      </dl>
    </div>
  </section>

  <section class="lp-end" style="margin-top:20px">
    <div><h2>Máte otázku? Radi pomôžeme.</h2><p>Sme tu každý deň od 7:00 do 22:00.</p></div>
    <a class="btn btn--light btn--lg" href="/kontakt">Napísať správu <?= icon('arrow-right', 18) ?></a>
  </section>
</div>
