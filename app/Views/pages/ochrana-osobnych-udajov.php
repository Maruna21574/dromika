<div class="container page"><nav class="breadcrumbs"><a href="/">Domov</a> <?= icon("chevron-right") ?><span><?= e($pageTitle) ?></span></nav><h1><?= e($pageTitle) ?></h1>
<div class="prose">
<p class="muted small">Informácie o spracúvaní osobných údajov podľa čl. 13 a 14 nariadenia (EÚ) 2016/679 (GDPR) a zákona č. 18/2018 Z. z. Platné od <?= LEGAL_FROM ?>.</p>

<h2>1. Prevádzkovateľ</h2>
<p>Prevádzkovateľom osobných údajov je: <?= seller_line() ?>. Kontakt vo veci ochrany údajov: <a href="mailto:<?= e(setting('company_email')) ?>"><?= e(setting('company_email')) ?></a>, tel. <?= e(setting('company_phone')) ?>. Prevádzkovateľ nemá povinnosť určiť zodpovednú osobu; všetky žiadosti prijíma na uvedenom kontakte.</p>

<h2>2. Aké údaje spracúvame, na aký účel a na akom právnom základe</h2>
<table><thead><tr><th>Účel</th><th>Údaje</th><th>Právny základ</th><th>Doba uchovávania</th></tr></thead><tbody>
<tr><td>Vybavenie objednávky, uzavretie a plnenie kúpnej zmluvy, doručenie</td><td>meno, priezvisko, e-mail, telefón, adresa doručenia, výdajné miesto, obsah objednávky, spôsob platby</td><td>plnenie zmluvy (čl. 6 ods. 1 písm. b)</td><td>do splnenia zmluvy a po dobu zákonných lehôt</td></tr>
<tr><td>Fakturácia a účtovníctvo, daňové povinnosti</td><td>fakturačné údaje, IČO, DIČ, IČ DPH, doklady o platbe</td><td>zákonná povinnosť (čl. 6 ods. 1 písm. c) – zákon o účtovníctve, zákon o DPH</td><td>10 rokov po roku, v ktorom doklad vznikol</td></tr>
<tr><td>Zákaznícky účet a vernostný program</td><td>prihlasovacie údaje (heslo ukladáme zašifrované), profilové údaje, história objednávok, body a poukazy, voliteľná profilová fotka</td><td>plnenie zmluvy; vernostný program na základe vašej registrácie</td><td>po dobu trvania účtu; po jeho zrušení do 30 dní, s výnimkou povinne archivovaných dokladov</td></tr>
<tr><td>Reklamácie, odstúpenie od zmluvy, uplatnenie nárokov</td><td>identifikačné a kontaktné údaje, popis vady, komunikácia</td><td>plnenie zmluvy a zákonná povinnosť; oprávnený záujem</td><td>5 rokov od vybavenia (premlčacie lehoty)</td></tr>
<tr><td>Zasielanie noviniek a ponúk e-mailom</td><td>e-mail, meno</td><td>súhlas (čl. 6 ods. 1 písm. a); pri existujúcich zákazníkoch aj oprávnený záujem pri podobných produktoch</td><td>do odvolania súhlasu, najviac 3 roky nečinnosti</td></tr>
<tr><td>Bezpečnosť a ochrana pred zneužitím, vedenie sporov</td><td>IP adresa, technické záznamy, záznamy o prihlásení</td><td>oprávnený záujem (čl. 6 ods. 1 písm. f)</td><td>do 12 mesiacov, pri incidente po dobu riešenia</td></tr>
<tr><td>Firemné dopyty (sekcia Pre podniky)</td><td>názov firmy, kontaktná osoba, e-mail, telefón, správa</td><td>predzmluvné vzťahy, oprávnený záujem</td><td>do vybavenia dopytu, najviac 12 mesiacov</td></tr>
</tbody></table>
<p>Poskytnutie údajov potrebných na vybavenie objednávky je zmluvnou požiadavkou; bez nich objednávku nemôžeme vybaviť. Súhlas so zasielaním noviniek je dobrovoľný a môžete ho kedykoľvek odvolať v zákazníckom účte alebo odkazom v e-maile bez vplyvu na zákonnosť predchádzajúceho spracúvania.</p>

<h2>3. Príjemcovia osobných údajov</h2>
<p>Údaje poskytujeme len v nevyhnutnom rozsahu týmto kategóriám príjemcov (sprostredkovateľom alebo samostatným prevádzkovateľom):</p>
<ul>
<li><b>poskytovatelia platobných brán</b> – GoPay s.r.o. (Brno, Česká republika) a Stripe Payments Europe, Limited (Dublin, Írsko), podľa toho, ktorú bránu pri platbe použijete – spracovanie online platieb; údaje o karte neprechádzajú cez náš server,</li>
<li><b>prepravcovia</b> – kuriérske spoločnosti a <b>Packeta Slovakia s.r.o.</b> (Zásielkovňa) – doručenie zásielky a komunikácia o jej stave,</li>
<li><b>poskytovateľ hostingu a e-mailových služieb</b> (Websupport, s.r.o.) – prevádzka obchodu a odosielanie e-mailov,</li>
<li><b>účtovník a poradcovia</b> – vedenie účtovníctva, právne a daňové služby,</li>
<li><b>orgány verejnej moci</b>, ak nám to ukladá právny predpis.</li>
</ul>
<p>Osobné údaje nepredávame. Údaje nie sú spracúvané automatizovaným rozhodovaním ani profilovaním s právnymi účinkami.</p>

<h2>4. Prenos do tretích krajín</h2>
<p>Osobné údaje spravidla spracúvame v Európskej únii. Ak by niektorý poskytovateľ prenášal údaje mimo EÚ/EHP, deje sa tak len na základe rozhodnutia Komisie o primeranosti alebo štandardných zmluvných doložiek podľa čl. 46 GDPR.</p>

<h2>5. Vaše práva</h2>
<p>Ako dotknutá osoba máte právo:</p>
<ul>
<li>na <b>prístup</b> k údajom a kópiu (čl. 15),</li>
<li>na <b>opravu</b> nesprávnych údajov (čl. 16) – väčšinu údajov upravíte priamo v účte,</li>
<li>na <b>vymazanie</b> („právo byť zabudnutý“), ak nie sú údaje potrebné na zákonné účely (čl. 17),</li>
<li>na <b>obmedzenie spracúvania</b> (čl. 18),</li>
<li>na <b>prenosnosť</b> údajov v štruktúrovanom formáte (čl. 20),</li>
<li>namietať <b>proti spracúvaniu na základe oprávneného záujmu</b> a proti priamemu marketingu (čl. 21),</li>
<li><b>odvolať súhlas</b> kedykoľvek (čl. 7),</li>
<li>podať <b>sťažnosť</b> dozornému orgánu: Úrad na ochranu osobných údajov Slovenskej republiky, Námestie 1. mája 18, 811 06 Bratislava, <a href="https://dataprotection.gov.sk" rel="noopener" target="_blank">dataprotection.gov.sk</a>.</li>
</ul>
<p>Žiadosť môžete poslať e-mailom na <a href="mailto:<?= e(setting('company_email')) ?>"><?= e(setting('company_email')) ?></a>. Odpovieme do 30 dní; v odôvodnených prípadoch môžeme lehotu predĺžiť o ďalšie dva mesiace a budeme vás o tom informovať. Pred vybavením môžeme požiadať o overenie totožnosti.</p>

<h2>6. Zabezpečenie údajov</h2>
<p>Prijímame primerané technické a organizačné opatrenia: šifrovaný prenos (HTTPS), hashovanie hesiel, obmedzený prístup oprávnených osôb, pravidelné zálohovanie a ochrana pred neoprávneným prístupom. Platobné údaje spracúva certifikovaný poskytovateľ platobných služieb. Porušenie ochrany údajov, ktoré by predstavovalo riziko pre vaše práva, oznámime dozornému orgánu a v zákonom stanovených prípadoch aj vám.</p>

<h2>7. Osobné údaje detí</h2>
<p>Obchod je určený osobám starším ako 16 rokov. Ak zistíme, že sme získali údaje dieťaťa bez súhlasu zákonného zástupcu, bezodkladne ich vymažeme.</p>

<h2>8. Cookies</h2>
<p>Informácie o súboroch cookies a podobných technológiách nájdete v dokumente <a href="/cookies">Zásady používania cookies</a>.</p>

<h2>9. Zmeny zásad</h2>
<p>Tieto zásady môžeme aktualizovať, napríklad pri zmene služieb alebo zákona. Aktuálne znenie je vždy zverejnené na tejto stránke s uvedením dátumu účinnosti. Platné od <?= LEGAL_FROM ?>.</p>
</div></div>
