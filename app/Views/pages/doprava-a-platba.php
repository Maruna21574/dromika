<div class="container page"><nav class="breadcrumbs"><a href="/">Domov</a> <?= icon("chevron-right") ?><span><?= e($pageTitle) ?></span></nav><h1><?= e($pageTitle) ?></h1>
<div class="prose">
<h2>Spôsoby doručenia</h2>
<table><thead><tr><th>Spôsob</th><th>Doba doručenia</th><th>Cena</th></tr></thead><tbody>
<tr><td>Kuriér na adresu</td><td>1–3 pracovné dni</td><td><?= money(setting('ship_courier')) ?></td></tr>
<tr><td>Rozvoz Martin, Žilina a Turiec</td><td>podľa dohody</td><td>zadarmo</td></tr>
<tr><td>Zásielkovňa (Packeta) – výdajné miesto alebo Z-BOX</td><td>1–3 pracovné dni</td><td><?= money(setting('ship_packeta')) ?></td></tr></tbody></table>
<p><b>Doprava zadarmo</b> pri objednávke od <?= money(setting('free_shipping_from')) ?>. Doručujeme na území Slovenskej republiky. Objednávky prijaté do 14:00 expedujeme v ten istý pracovný deň (ak je tovar skladom), ostatné nasledujúci pracovný deň. <?= vat_note() ?></p>
<p>Pri objednávke vyberiete výdajné miesto Zásielkovne priamo na mape v pokladni. Zásielka je na výdajnom mieste uložená spravidla 7 dní, o prevzatí vás informuje SMS alebo e-mail.</p>

<h2>Spôsoby platby</h2>
<table><thead><tr><th>Spôsob</th><th>Popis</th><th>Poplatok</th></tr></thead><tbody>
<tr><td>Online<?= Pricing::providerNames() ? ' cez ' . Pricing::providerNames() : ' kartou' ?></td><td>platobná karta (Visa, Mastercard), Apple Pay, Google Pay, rýchly bankový prevod (podľa zvolenej brány)</td><td><?= Pricing::onlineAvailable() ? 'zadarmo' : 'pripravujeme' ?></td></tr>
<?php if (Pricing::invoiceEnabled()): ?><tr><td>Na faktúru</td><td>len pre firmy s IČO, úhrada bankovým prevodom so splatnosťou <?= (int)setting('invoice_due_days') ?> dní</td><td>zadarmo</td></tr><?php endif; ?>
<tr><td>Dobierka</td><td>platba pri prevzatí zásielky kuriérovi alebo na výdajnom mieste</td><td><?= (float)setting('cod_fee') > 0 ? money(setting('cod_fee')) : 'zadarmo' ?></td></tr></tbody></table>
<p>Údaje o platobnej karte nikdy neukladáme ani nevidíme, platbu spracúva certifikovaný poskytovateľ platobnej brány<?= Pricing::providerNames() ? ' (' . Pricing::providerNames() . ')' : '' ?>. Po úspešnej platbe vám e-mailom pošleme potvrdenie a faktúru (daňový doklad) v elektronickej podobe, ktorú nájdete aj vo svojom účte.</p>

<h2>Prevzatie zásielky</h2>
<p>Zásielku odporúčame skontrolovať ešte pred podpisom prevzatia. Ak je obal poškodený, spíšte s prepravcom záznam o škode alebo zásielku neprevezmite a kontaktujte nás. Neprevzatie zásielky bez predchádzajúceho oznámenia môže viesť k úhrade nákladov na dopravu a vrátenie. Prevzatím tovaru prechádza na spotrebiteľa nebezpečenstvo škody na tovare.</p>

<h2>Sledovanie zásielky a zmeny objednávky</h2>
<p>Po odoslaní dostanete e-mail s číslom zásielky. Stav objednávky vidíte aj v zákazníckom účte. Zmenu adresy alebo zrušenie objednávky nám oznámte čo najskôr na <a href="mailto:<?= e(setting('company_email')) ?>"><?= e(setting('company_email')) ?></a>, kým nebola odovzdaná prepravcovi.</p>

<h2>Vrátenie a reklamácie</h2>
<p>Pravidlá vrátenia tovaru do 14 dní nájdete v časti <a href="/odstupenie-od-zmluvy">Odstúpenie od zmluvy</a>, postup pri vadnom tovare v <a href="/reklamacie">Reklamačnom poriadku</a>.</p>
</div></div>
