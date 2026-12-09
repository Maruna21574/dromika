<div class="container page"><nav class="breadcrumbs"><a href="/">Domov</a> <?= icon("chevron-right") ?><span><?= e($pageTitle) ?></span></nav><h1><?= e($pageTitle) ?></h1>
<div class="prose">
<h2>Poučenie o práve odstúpiť od zmluvy</h2>
<p><b>Právo na odstúpenie od zmluvy.</b> Máte právo odstúpiť od tejto zmluvy bez udania dôvodu v lehote <b>14 dní</b>. Lehota na odstúpenie od zmluvy uplynie po 14 dňoch odo dňa, keď ste vy alebo vami určená tretia osoba (iná ako dopravca) prevzali tovar. Ak sa tovar dodáva po častiach alebo je objednaných viac druhov tovaru, lehota plynie od prevzatia poslednej časti či posledného tovaru.</p>
<p>Ak chcete odstúpiť od zmluvy, musíte nás o svojom rozhodnutí informovať jednoznačným vyhlásením (napr. listom zaslaným poštou alebo e-mailom) na:</p>
<p><?= seller_line() ?><br>E-mail: <a href="mailto:<?= e(setting('company_email')) ?>"><?= e(setting('company_email')) ?></a> · Telefón: <?= e(setting('company_phone')) ?></p>
<p>Môžete použiť priložený vzorový formulár, nie je to však povinné. Na dodržanie lehoty stačí odoslať oznámenie o uplatnení práva pred uplynutím lehoty.</p>

<h2>Účinky odstúpenia od zmluvy</h2>
<p>Ak od zmluvy odstúpite, vrátime vám bez zbytočného odkladu, najneskôr do 14 dní od doručenia vášho oznámenia, všetky platby, ktoré sme od vás prijali, vrátane nákladov na dodanie (okrem dodatočných nákladov vyplývajúcich z vami zvoleného spôsobu dodania, ktorý je iný než najlacnejší bežný spôsob dodania, ktorý ponúkame). Platbu vrátime rovnakým spôsobom, aký ste použili pri pôvodnej transakcii; ak sa dohodneme, môžeme použiť aj iný spôsob, bez dodatočných poplatkov. Pri dobierke vám platbu vrátime na bankový účet, ktorý nám oznámite.</p>
<p>Platbu vám nemusíme vrátiť, kým nedostaneme späť tovar alebo kým nepreukážete jeho odoslanie, podľa toho, čo nastane skôr.</p>
<p>Tovar nám pošlite alebo odovzdajte bez zbytočného odkladu, najneskôr do 14 dní odo dňa, keď ste nás o odstúpení informovali, na adresu: <?= e(setting('company_name')) ?>, <?= e(setting('company_street')) ?>, <?= e(setting('company_zip')) ?> <?= e(setting('company_city')) ?>. Lehota sa považuje za dodržanú, ak tovar odošlete pred uplynutím 14 dní. <b>Priame náklady na vrátenie tovaru znášate vy.</b> Zodpovedáte len za zníženie hodnoty tovaru v dôsledku manipulácie, ktorá nie je nevyhnutná na zistenie povahy a vlastností tovaru.</p>

<h2>Kedy odstúpiť od zmluvy nemožno</h2>
<ul>
<li>tovar dodaný v zapečatenom obale, ktorý nie je vhodné vrátiť z hygienických dôvodov alebo z dôvodu ochrany zdravia a ktorého obal ste po dodaní porušili (napr. kozmetika, hygienické potreby, zubné kefky),</li>
<li>tovar, ktorý je po dodaní vzhľadom na svoju povahu nerozlučne zmiešaný s iným tovarom,</li>
<li>tovar rýchlo podliehajúci skaze alebo tovar s krátkou lehotou spotreby,</li>
<li>tovar upravený podľa vašich požiadaviek alebo osobných potrieb,</li>
<li>ďalšie prípady uvedené v zákone o ochrane spotrebiteľa.</li>
</ul>
<p>Právo odstúpiť od zmluvy sa týka len spotrebiteľov. Podnikatelia majú právo vrátiť tovar len po dohode s predávajúcim.</p>

<h2>Vzorový formulár na odstúpenie od zmluvy</h2>
<p class="muted small">Vyplňte a zašlite tento formulár len vtedy, ak chcete odstúpiť od zmluvy. Môžete si ho vytlačiť (tlačidlo nižšie) alebo údaje skopírovať do e-mailu.</p>
<div class="withdraw-form" id="wform">
<p><b>Adresát:</b> <?= seller_line() ?>, e-mail: <?= e(setting('company_email')) ?></p>
<p>Oznamujem, že odstupujem od zmluvy o nákupe tohto tovaru:</p>
<p class="wf-line">Číslo objednávky / faktúry: ........................................................</p>
<p class="wf-line">Tovar (názov, počet kusov): ........................................................</p>
<p class="wf-line">Dátum objednania / dátum prevzatia: ........................................................</p>
<p class="wf-line">Meno a priezvisko spotrebiteľa: ........................................................</p>
<p class="wf-line">Adresa spotrebiteľa: ........................................................</p>
<p class="wf-line">Číslo účtu (IBAN) na vrátenie platby (pri dobierke): ........................................................</p>
<p class="wf-line">Dátum: ................................ Podpis spotrebiteľa (iba pri papierovej podobe): ................................</p>
</div>
<p><button class="btn btn--ghost btn--sm" type="button" onclick="window.print()">Vytlačiť formulár</button> <a class="btn btn--sm" href="mailto:<?= e(setting('company_email')) ?>?subject=Odstúpenie%20od%20zmluvy">Odoslať e-mailom</a></p>
<p class="muted small">Postup pri vrátení tovaru: ozvite sa nám e-mailom, dohodneme spôsob zaslania a po prijatí tovaru vám vrátime platbu. Pri vade tovaru postupujte podľa <a href="/reklamacie">reklamačného poriadku</a>.</p>
</div></div>
