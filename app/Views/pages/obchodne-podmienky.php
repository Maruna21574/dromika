<div class="container page"><nav class="breadcrumbs"><a href="/">Domov</a> <?= icon("chevron-right") ?><span><?= e($pageTitle) ?></span></nav><h1><?= e($pageTitle) ?></h1>
<div class="prose">
<p class="muted small">Platné od <?= LEGAL_FROM ?>. Tieto podmienky sú súčasťou každej kúpnej zmluvy uzavretej v internetovom obchode Dromika.</p>

<h2>1. Úvodné ustanovenia</h2>
<p>1.1. Tieto všeobecné obchodné podmienky (ďalej len „VOP“) upravujú vzájomné práva a povinnosti medzi predávajúcim a kupujúcim pri nákupe tovaru v internetovom obchode prevádzkovanom na doméne <b><?= e(preg_replace('#^https?://#', '', abs_url('/'))) ?></b> (ďalej len „internetový obchod“).</p>
<p>1.2. Predávajúcim je: <?= seller_line() ?>. Kontakt: e-mail <a href="mailto:<?= e(setting('company_email')) ?>"><?= e(setting('company_email')) ?></a>, telefón <?= e(setting('company_phone')) ?> (<?= e(setting('shop_open_hours')) ?>).</p>
<p>1.3. Kupujúcim je každá osoba, ktorá v internetovom obchode objedná tovar. <b>Spotrebiteľom</b> je fyzická osoba, ktorá pri uzatváraní a plnení zmluvy nekoná v rámci predmetu svojej podnikateľskej činnosti, zamestnania alebo povolania. <b>Podnikateľom</b> je kupujúci, ktorý tovar objednáva pre svoju podnikateľskú činnosť (napr. na firemné použitie).</p>
<p>1.4. VOP sa riadia najmä zákonom č. 40/1964 Zb. Občiansky zákonník, zákonom č. 108/2024 Z. z. o ochrane spotrebiteľa, zákonom č. 22/2004 Z. z. o elektronickom obchode a zákonom č. 391/2015 Z. z. o alternatívnom riešení spotrebiteľských sporov, v znení neskorších predpisov. Práva spotrebiteľa, ktoré vyplývajú z kogentných ustanovení právnych predpisov, nie sú týmito VOP dotknuté.</p>
<p>1.5. Zmluva sa uzatvára v slovenskom jazyku. Znenie VOP platné v čase odoslania objednávky je súčasťou kúpnej zmluvy. Zmluva sa uzatvára elektronicky na diaľku a predávajúci ju archivuje vo forme objednávky a potvrdenia v informačnom systéme.</p>

<h2>2. Informácie o tovare a cenách</h2>
<p>2.1. Informácie o tovare (názov, popis, zloženie, obsah balenia, cena, značka) sú uvedené pri každom produkte. Obrázky sú ilustračné; vzhľad obalu sa môže líšiť v závislosti od výrobcu. Údaje o zložení sa riadia aktuálnym označením výrobcu na obale, ktoré je pre spotrebiteľa rozhodujúce.</p>
<p>2.2. <?= vat_note() ?> Cena tovaru nezahŕňa náklady na dopravu a prípadný poplatok za dobierku, ktoré sa zobrazia v košíku a v pokladni pred odoslaním objednávky.</p>
<p>2.3. Predávajúci si vyhradzuje právo zmeniť ceny tovaru kedykoľvek. Zmena ceny sa nevzťahuje na už potvrdené objednávky. Ak je cena výrazne chybná (napr. zjavná chyba v zápise ceny), predávajúci môže objednávku zrušiť; o tom kupujúceho bezodkladne informuje a už uhradenú sumu mu vráti do 14 dní.</p>
<p>2.4. Akcie, zľavy a poukazy sa nesčítavajú, ak nie je uvedené inak. Dostupnosť tovaru je informatívna a zobrazuje sa v reálnom čase; v prípade nedostupnosti po objednaní predávajúci kupujúceho bezodkladne kontaktuje.</p>

<h2>3. Objednávka a uzatvorenie zmluvy</h2>
<p>3.1. Kupujúci vyberá tovar vložením do košíka, vyplní kontaktné a dodacie údaje, zvolí spôsob dopravy a platby a objednávku záväzne odošle tlačidlom <b>„Objednať s povinnosťou platby“</b>. Pred odoslaním môže kupujúci kontrolovať a opravovať údaje, ktoré zadal.</p>
<p>3.2. Odoslanie objednávky je návrhom na uzatvorenie kúpnej zmluvy. Automatické potvrdenie prijatia objednávky zaslané na e-mail kupujúceho slúži len ako informácia o prijatí a nie je prijatím návrhu. <b>Kúpna zmluva vzniká</b> až odoslaním potvrdenia objednávky (resp. informácie o expedícii) predávajúcim. Zmluva vzniká aj tým, že predávajúci tovar odošle.</p>
<p>3.3. Kupujúci je povinný uviesť pravdivé a úplné údaje. Za nesprávne zadanú adresu alebo výdajné miesto zodpovedá kupujúci; náklady spojené s opakovaným doručením znáša kupujúci.</p>
<p>3.4. Objednávku je možné zrušiť, kým nebola odovzdaná prepravcovi, e-mailom alebo telefonicky. Ak bola už zaplatená, peniaze sa vrátia rovnakým spôsobom, akým boli prijaté, najneskôr do 14 dní.</p>
<p>3.5. Predávajúci môže odmietnuť objednávku, ak je tovar trvale nedostupný, ak je podozrenie na zneužitie alebo ak kupujúci opakovane nepreberá zásielky. Nákup je možný aj bez registrácie.</p>

<h2>4. Platobné podmienky</h2>
<p>4.1. Kupujúci môže zaplatiť: (a) <b>online</b> cez platobnú bránu<?= Pricing::providerNames() ? ' ' . Pricing::providerNames() : '' ?> (platobná karta, Apple Pay, Google Pay, prípadne ďalšie metódy, ktoré brána ponúkne), alebo (b) <b>dobierkou</b> pri prevzatí zásielky <?= (float)setting('cod_fee') > 0 ? 'za poplatok ' . money(setting('cod_fee')) : 'bez poplatku' ?>.<?= Pricing::invoiceEnabled() ? ' Podnikatelia a organizácie s IČO môžu zaplatiť aj na faktúru bankovým prevodom so splatnosťou ' . (int)setting('invoice_due_days') . ' dní.' : '' ?><?= Pricing::onlineAvailable() ? '' : ' Online platbu pripravujeme, zatiaľ nie je dostupná.' ?></p>
<p>4.2. Pri platbe online sa objednávka expeduje po prijatí platby. Ak platba nebola dokončená do 24 hodín, predávajúci môže objednávku zrušiť. Údaje o platobnej karte predávajúci nezískava ani neukladá; spracúva ich výlučne poskytovateľ platobných služieb.</p>
<p>4.3. Pri dobierke platí kupujúci prepravcovi v hotovosti alebo kartou (podľa možností prepravcu) pri odovzdaní zásielky. Faktúra (daňový doklad) sa kupujúcemu poskytuje v elektronickej podobe a je k dispozícii aj v zákazníckom účte.</p>

<h2>5. Doprava a dodanie tovaru</h2>
<p>5.1. Tovar sa dodáva na územie Slovenskej republiky: (a) kuriérom na adresu, (b) vlastným rozvozom v Martine, Žiline a okolí, alebo (c) na výdajné miesto či Z-BOX služby Packeta (Zásielkovňa). Aktuálne ceny a lehoty sú uvedené na stránke <a href="/doprava-a-platba">Doprava a platba</a>.</p>
<p>5.2. Objednávky s dostupným tovarom sa expedujú spravidla v ten istý alebo nasledujúci pracovný deň a doručujú sa do 1–3 pracovných dní. Pri objednávkach nad <?= money(setting('free_shipping_from')) ?> je doprava zadarmo.</p>
<p>5.3. Kupujúci je povinný zásielku pri prevzatí skontrolovať. Ak je obal zjavne poškodený, odporúča sa zásielku neprevziať alebo spísať s prepravcom záznam o škode a bezodkladne kontaktovať predávajúceho. Neskoršie reklamovanie viditeľného poškodenia pri preprave nemá vplyv na práva spotrebiteľa zo zodpovednosti za vady.</p>
<p>5.4. Ak kupujúci zásielku neprevezme, predávajúci môže požadovať úhradu nákladov na dopravu a vrátenie. Predávajúci môže od zmluvy odstúpiť a vrátiť uhradené plnenie po odpočítaní oprávnených nákladov.</p>
<p>5.5. Nebezpečenstvo škody na tovare prechádza na spotrebiteľa jeho prevzatím.</p>

<h2>6. Odstúpenie od zmluvy spotrebiteľom</h2>
<p>6.1. Spotrebiteľ má právo odstúpiť od zmluvy uzatvorenej na diaľku <b>bez udania dôvodu do 14 dní</b> od prevzatia tovaru. Ak je objednaných viac druhov tovaru dodávaných samostatne, lehota plynie od prevzatia poslednej dodávky.</p>
<p>6.2. Na odstúpenie môže spotrebiteľ použiť <a href="/odstupenie-od-zmluvy">vzorový formulár</a> alebo ľubovoľný jednoznačný prejav vôle zaslaný e-mailom alebo poštou na adresu predávajúceho. Na dodržanie lehoty stačí odoslať oznámenie pred jej uplynutím.</p>
<p>6.3. Predávajúci vráti všetky platby prijaté od spotrebiteľa vrátane nákladov na najlacnejší bežný spôsob dopravy do 14 dní od doručenia odstúpenia, rovnakým spôsobom, aký spotrebiteľ použil, ak sa nedohodne inak. Predávajúci nie je povinný platbu vrátiť skôr, než mu tovar vráti spotrebiteľ alebo preukáže jeho odoslanie.</p>
<p>6.4. Spotrebiteľ vráti tovar do 14 dní od odstúpenia. <b>Priame náklady na vrátenie tovaru znáša spotrebiteľ.</b> Spotrebiteľ zodpovedá len za zníženie hodnoty tovaru, ktoré vzniklo manipuláciou s ním, ktorá presahuje manipuláciu potrebnú na zistenie povahy a vlastností tovaru.</p>
<p>6.5. <b>Odstúpenie nie je možné</b> najmä pri: tovare dodanom v zapečatenom obale, ktorý nie je vhodné vrátiť z hygienických dôvodov alebo z dôvodu ochrany zdravia a ktorý spotrebiteľ po dodaní rozbalil (napr. kozmetika, produkty osobnej hygieny, zubné kefky, holiace hlavice); tovare, ktorý je po dodaní vzhľadom na svoju povahu nerozlučne zmiešaný s iným tovarom; tovare rýchlo podliehajúcom skaze alebo s krátkou lehotou spotreby; tovare upravenom podľa želania spotrebiteľa; a v ďalších prípadoch ustanovených zákonom o ochrane spotrebiteľa.</p>
<p>6.6. Ak sa spotrebiteľ rozhodne odstúpiť od zmluvy, zaniká aj zmluva o dopravnej službe a poukaz či odmena z vernostného programu sa po vrátení platby zruší, resp. vráti podľa pravidiel programu.</p>

<h2>7. Zodpovednosť za vady, záruka a reklamácie</h2>
<p>7.1. Predávajúci zodpovedá za to, že tovar má pri prevzatí vlastnosti dohodnuté, vhodné na obvyklý účel a zodpovedá popisu. Záručná doba pre spotrebiteľa je <b>24 mesiacov</b> od prevzatia; pri tovare s uvedeným dátumom použiteľnosti alebo minimálnej trvanlivosti sa záruka vzťahuje na tento dátum.</p>
<p>7.2. Podrobný postup pri uplatnení vád, lehoty a práva spotrebiteľa sú upravené v <a href="/reklamacie">Reklamačnom poriadku</a>, ktorý tvorí neoddeliteľnú súčasť týchto VOP.</p>
<p>7.3. Záruka sa nevzťahuje na vady spôsobené nesprávnym používaním, skladovaním v nevhodných podmienkach alebo uplynutím doby použiteľnosti.</p>
<p>7.4. Pri predaji podnikateľom sa uplatňujú ustanovenia Obchodného zákonníka o zodpovednosti za vady; podnikateľ je povinný tovar prezrieť pri prevzatí a zjavné vady oznámiť bez zbytočného odkladu.</p>

<h2>8. Vernostný program a poukazy</h2>
<p>8.1. Registrovaný zákazník získava za nákupy body podľa pravidiel zverejnených na stránke <a href="/vernostny-program">Vernostný program</a>. Body sa pripíšu po úhrade objednávky, pri dobierke po prevzatí zásielky.</p>
<p>8.2. Body nie sú peňažným nárokom, nie sú prenosné a nemožno ich vyplatiť. Pri zrušení objednávky alebo odstúpení od zmluvy sa body za túto objednávku odpočítajú a použitý poukaz sa vráti na účet zákazníka.</p>
<p>8.3. Poukazy získané za body sa uplatňujú v pokladni a nie je možné ich kombinovať s iným poukazom, ak to nie je uvedené inak. Predávajúci môže program upraviť alebo ukončiť; už získané body a poukazy zostanú zachované minimálne 90 dní od zverejnenia oznámenia o zmene.</p>

<h2>9. Zákaznícky účet</h2>
<p>9.1. Kupujúci môže vytvoriť zákaznícky účet. Prístupové údaje je povinný chrániť pred zneužitím; za činnosť vykonanú pod jeho prihlásením nesie zodpovednosť, pokiaľ nepreukáže zneužitie bez svojej viny.</p>
<p>9.2. Účet je možné kedykoľvek zrušiť na požiadanie e-mailom. Predávajúci môže účet zrušiť pri porušení VOP alebo dlhodobej neaktivite po predchádzajúcom upozornení.</p>

<h2>10. Ochrana osobných údajov a cookies</h2>
<p>Spracúvanie osobných údajov je upravené v dokumente <a href="/ochrana-osobnych-udajov">Ochrana osobných údajov</a> a používanie cookies v dokumente <a href="/cookies">Zásady používania cookies</a>.</p>

<h2>11. Alternatívne riešenie sporov a dozor</h2>
<p>11.1. Ak predávajúci zamietne žiadosť spotrebiteľa o nápravu alebo na ňu neodpovie do 30 dní od odoslania, spotrebiteľ má právo podať návrh na začatie alternatívneho riešenia sporu subjektu ARS podľa zákona č. 391/2015 Z. z. Zoznam subjektov alternatívneho riešenia sporov je zverejnený na webe Ministerstva hospodárstva SR (<a href="https://www.mhsr.sk" rel="noopener" target="_blank">www.mhsr.sk</a>). Subjektom ARS je napríklad Slovenská obchodná inšpekcia, Prievozská 32, 827 99 Bratislava 27, <a href="https://www.soi.sk" rel="noopener" target="_blank">www.soi.sk</a>, e-mail: <a href="mailto:ars@soi.sk">ars@soi.sk</a>. Spotrebiteľ je oprávnený voliť, ktorý subjekt ARS osloví.</p>
<p>11.2. Dozor nad dodržiavaním predpisov na ochranu spotrebiteľa vykonáva Slovenská obchodná inšpekcia, príslušný inšpektorát podľa sídla predávajúceho. Dozor nad ochranou osobných údajov vykonáva Úrad na ochranu osobných údajov SR.</p>
<p>11.3. Spory medzi predávajúcim a podnikateľom sa riešia pred vecne a miestne príslušným súdom Slovenskej republiky.</p>

<h2>12. Záverečné ustanovenia</h2>
<p>12.1. Zmluvný vzťah sa riadi právnym poriadkom Slovenskej republiky. Ak je kupujúci spotrebiteľ s obvyklým pobytom v inom členskom štáte EÚ, nie je dotknutá ochrana, ktorú mu poskytujú kogentné ustanovenia jeho štátu.</p>
<p>12.2. Ak je niektoré ustanovenie VOP neplatné alebo neúčinné, ostatné ustanovenia zostávajú v platnosti.</p>
<p>12.3. Predávajúci môže VOP zmeniť; na už uzatvorené zmluvy sa vzťahuje znenie platné v čase ich uzatvorenia.</p>
<p>12.4. Nadväzujúce dokumenty: <a href="/reklamacie">Reklamačný poriadok</a>, <a href="/odstupenie-od-zmluvy">Odstúpenie od zmluvy a vzorový formulár</a>, <a href="/ochrana-osobnych-udajov">Ochrana osobných údajov</a>, <a href="/cookies">Cookies</a>, <a href="/doprava-a-platba">Doprava a platba</a>.</p>
<p class="muted small">Tieto VOP nadobúdajú platnosť a účinnosť dňom <?= LEGAL_FROM ?>.</p>
</div></div>
