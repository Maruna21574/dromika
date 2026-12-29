<div class="container page"><nav class="breadcrumbs"><a href="/">Domov</a> <?= icon("chevron-right") ?><span><?= e($pageTitle) ?></span></nav><h1><?= e($pageTitle) ?></h1>
<div class="prose">
<p class="muted small">Platné od <?= LEGAL_FROM ?>. Prevádzkovateľ: <?= seller_line() ?>.</p>

<h2>1. Čo sú cookies</h2>
<p>Cookies sú malé textové súbory, ktoré webová stránka ukladá vo vašom zariadení. Podobné technológie, napríklad úložisko prehliadača (localStorage), plnia rovnaký účel. Používanie cookies upravuje zákon č. 452/2021 Z. z. o elektronických komunikáciách a nariadenie GDPR.</p>

<h2>2. Aké cookies používame</h2>
<p>Používame <b>iba nevyhnutné cookies</b>, bez ktorých by obchod nefungoval. Na ich použitie sa nevyžaduje súhlas. Nepoužívame analytické, reklamné ani marketingové cookies a nezdieľame údaje s reklamnými sieťami.</p>
<table><thead><tr><th>Názov</th><th>Účel</th><th>Doba platnosti</th><th>Typ</th></tr></thead><tbody>
<tr><td>PHPSESSID (relácia)</td><td>udržanie relácie: košík, prihlásenie, ochrana formulárov (CSRF token)</td><td>do zatvorenia prehliadača</td><td>nevyhnutné, naše</td></tr>
<tr><td>dr_cookie (localStorage)</td><td>zapamätanie, že ste vzali na vedomie informáciu o cookies</td><td>do vymazania údajov prehliadača</td><td>nevyhnutné, naše</td></tr>
<tr><td>Cookies platobnej brány (GoPay, Stripe)</td><td>zabezpečenie a dokončenie platby, ochrana pred podvodmi (Stripe formulár je vložený priamo na našej stránke)</td><td>podľa poskytovateľa</td><td>nevyhnutné, tretia strana</td></tr>
<tr><td>Widget Packeta (Zásielkovňa)</td><td>zobrazenie mapy výdajných miest, načítava sa až po kliknutí na „Vybrať na mape“</td><td>podľa poskytovateľa</td><td>funkčné, tretia strana</td></tr>
</tbody></table>
<p>Ak v budúcnosti zavedieme analytické alebo marketingové cookies, zobrazíme vám ich výber a použijeme ich až po vašom výslovnom súhlase, ktorý môžete kedykoľvek odvolať.</p>

<h2>3. Správa cookies</h2>
<p>Cookies môžete odstrániť alebo zablokovať v nastaveniach svojho prehliadača (Chrome, Firefox, Safari, Edge). Po zablokovaní nevyhnutných cookies nebude fungovať košík, prihlásenie ani pokladňa. Informácie o tom, ako cookies spravovať, nájdete v pomocníkovi svojho prehliadača.</p>

<h2>4. Kontakt</h2>
<p>Otázky k cookies a ochrane súkromia pošlite na <a href="mailto:<?= e(setting('company_email')) ?>"><?= e(setting('company_email')) ?></a>. Viac o spracúvaní osobných údajov nájdete v dokumente <a href="/ochrana-osobnych-udajov">Ochrana osobných údajov</a>.</p>
</div></div>
