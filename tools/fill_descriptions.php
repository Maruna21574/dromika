<?php
/** Doplní popis ku každému produktu, ktorý ho nemá (alebo má príliš krátky). Text je všeobecný a neobsahuje vymyslené tvrdenia o zložení či účinkoch.
 *  Použitie: php tools/fill_descriptions.php */
if (PHP_SAPI !== 'cli') exit('CLI only');
define('ROOT', dirname(__DIR__));
require ROOT . '/app/Core/helpers.php'; require ROOT . '/app/Core/DB.php';

$T = [ // slug => [čo to je, na čo sa používa, tip]
 'pranie' => ['prací prostriedok', 'pranie bielizne a odevov v práčke', 'Dávkujte podľa pokynov na obale a tvrdosti vody. Pri praní jemných tkanín si skontrolujte symboly údržby na etikete.'],
 'avivaze' => ['aviváž', 'zjemnenie a osvieženie vypraného prádla', 'Pridávajte do priehradky na aviváž v práčke. Nepoužívajte priamo na prádlo.'],
 'umyvanie-riadu' => ['prostriedok na umývanie riadu', 'umývanie riadu, pohárov a kuchynského náčinia', 'Pri ručnom umývaní dávkujte malé množstvo do vody. Uchovávajte mimo dosahu detí.'],
 'cistiace-prostriedky' => ['čistiaci prostriedok', 'bežné čistenie povrchov v kuchyni, kúpeľni a po celej domácnosti', 'Pred použitím na citlivé povrchy vyskúšajte na menej viditeľnom mieste. Nemiešajte rôzne čistiace prostriedky.'],
 'papierova-hygiena' => ['papierový hygienický výrobok', 'každodennú hygienu a upratovanie v domácnosti', 'Uchovávajte na suchom mieste.'],
 'domace-potreby' => ['pomôcka do domácnosti', 'každodenné použitie v domácnosti', 'Pred použitím si prečítajte pokyny výrobcu na obale.'],
 'sprchovanie' => ['produkt na sprchovanie a kúpeľ', 'každodenné umývanie tela', 'Vyvarujte sa kontaktu s očami. Ak dôjde k zasiahnutiu očí, dôkladne ich vypláchnite vodou.'],
 'telova-kozmetika' => ['telová kozmetika', 'každodennú starostlivosť o pokožku tela', 'Aplikujte na čistú a suchú pokožku. Nepoužívajte na poškodenú pokožku.'],
 'deodoranty' => ['deodorant', 'každodennú osobnú hygienu a pocit sviežosti', 'Nanášajte na čistú a suchú pokožku. Nepoužívajte bezprostredne po holení ani na podráždenú pokožku.'],
 'mydla' => ['mydlo', 'umývanie rúk a tela', 'Vyvarujte sa kontaktu s očami.'],
 'sampony' => ['šampón', 'pravidelné umývanie vlasov a vlasovej pokožky', 'Naneste na vlhké vlasy, jemne vmasírujte a dôkladne vypláchnite. Zabráňte kontaktu s očami.'],
 'kondicionery' => ['vlasová starostlivosť', 'zjemnenie, vyživenie a lepšie rozčesávanie vlasov', 'Aplikujte po umytí šampónom do dĺžok vlasov, nechajte pôsobiť podľa návodu a vypláchnite.'],
 'styling' => ['stylingový prípravok na vlasy', 'úpravu a fixáciu účesu', 'Používajte v dobre vetranej miestnosti, mimo dosahu otvoreného ohňa. Pri aerosólových výrobkoch dodržte vzdialenosť uvedenú na obale.'],
 'cistenie-plete' => ['prípravok na čistenie pleti', 'denné čistenie a odlíčenie pleti', 'Zabráňte kontaktu s očami. Pri podráždení pokožky používanie ukončite.'],
 'plet-kremy' => ['pleťový krém', 'každodennú starostlivosť o pleť', 'Aplikujte na čistú pleť. Pri prvom použití odporúčame vyskúšať na malej ploche pokožky.'],
 'plet-masky' => ['pleťový prípravok', 'doplnkovú starostlivosť o pleť', 'Dodržte dobu pôsobenia uvedenú na obale. Zabráňte kontaktu s očami.'],
 'zubne-pasty' => ['zubná pasta', 'pravidelnú ústnu hygienu', 'Zuby čistite minimálne dvakrát denne. Deti používajú pastu len pod dohľadom dospelej osoby.'],
 'zubne-kefky' => ['pomôcka na čistenie zubov', 'dennú ústnu hygienu', 'Kefku odporúčame meniť každé 3 mesiace alebo skôr, ak sú štetinky opotrebované.'],
 'ustne-vody' => ['ústna voda', 'doplnok k čisteniu zubov a osvieženie dychu', 'Používajte podľa návodu na obale, po použití nepolykajte. Nie je určená pre malé deti.'],
 'holenie' => ['produkt na holenie', 'pohodlné a hladké holenie', 'Pred holením pokožku navlhčite. Žiletky a hlavice vymieňajte pravidelne.'],
 'muzska-starostlivost' => ['pánska kozmetika', 'každodennú starostlivosť o pokožku a telo', 'Vyvarujte sa kontaktu s očami. Pri podráždení pokožky používanie ukončite.'],
 'vlozky-tampony' => ['intímny hygienický produkt', 'komfort a ochranu počas menštruácie', 'Vložky a tampóny vymieňajte pravidelne podľa návodu na obale. Uchovávajte na suchom mieste.'],
 'intimna-kozmetika' => ['intímna kozmetika', 'každodennú intímnu hygienu', 'Určené len na vonkajšie použitie. Zabráňte kontaktu s očami.'],
 'plienky' => ['detský hygienický produkt', 'komfort a ochranu dieťaťa', 'Vyberte veľkosť podľa hmotnosti dieťaťa uvedenej na obale a plienky pravidelne menite.'],
 'detska-hygiena' => ['detská kozmetika a hygiena', 'jemnú každodennú starostlivosť o dieťa', 'Používajte pod dohľadom dospelej osoby. Zabráňte kontaktu s očami.'],
 'papier' => ['kancelársky papier', 'tlač, kopírovanie a každodennú kancelársku prácu', 'Uchovávajte v suchu a v pôvodnom obale.'],
 'zosity-bloky' => ['zošit alebo blok', 'písanie poznámok, školu aj kanceláriu', ''],
 'pisacie-potreby' => ['písacia potreba', 'písanie a kreslenie v škole, kancelárii aj doma', ''],
 'zakladace-archivacia' => ['kancelársky zakladač alebo archivačná pomôcka', 'prehľadné ukladanie a archiváciu dokumentov', ''],
 'skolske-potreby' => ['školská alebo výtvarná potreba', 'školu, kreslenie, maľovanie a tvorenie', 'Výrobky pre deti používajte pod dohľadom dospelej osoby.'],
 'drobne-potreby' => ['kancelárska pomôcka', 'každodennú prácu v kancelárii, škole aj doma', ''],
];
$intro = [
 '%s je %s%s, určený na %s.',
 'Vyberte si %s%s – %s je vhodný na %s.',
 'V ponuke Dromika nájdete %s%s. Hodí sa na %s.',
];
$rows = DB::all("SELECT p.id, p.name, p.brand, p.unit_info, p.description, c.slug FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.description IS NULL OR CHAR_LENGTH(TRIM(p.description)) < 60");
$n = 0;
foreach ($rows as $r) {
    [$what, $use, $tip] = $T[$r['slug']] ?? ['produkt', 'každodenné použitie', ''];
    $brand = $r['brand'] !== '' ? ' značky ' . $r['brand'] : '';
    $pack = $r['unit_info'] !== '' ? ' Balenie: ' . preg_replace('/\s*\(.*$/u', '', $r['unit_info']) . '.' : '';
    $v = $r['id'] % 3;
    $p1 = $v === 0 ? "{$r['name']} – $what$brand, určený na $use." . $pack
        : ($v === 1 ? "Produkt {$r['name']} je $what$brand. Hodí sa na $use." . $pack
        : "{$r['name']}: $what$brand pre $use." . $pack);
    $old = trim((string)$r['description']);
    if ($old !== '' && !str_ends_with($old, '.')) $old .= '.';
    $parts = [];
    if ($old !== '') $parts[] = $old;
    $parts[] = $p1;
    if ($tip !== '') $parts[] = $tip . ' Pred použitím si prečítajte pokyny na obale.';
    else $parts[] = 'Pred použitím si prečítajte pokyny na obale.';
    $parts[] = 'Objednávky nad 49 € doručujeme zadarmo, expedujeme ten istý pracovný deň a tovar môžete do 14 dní vrátiť. Za nákup získate body vo vernostnom programe Dromika.';
    DB::update('products', ['description' => implode("\n\n", $parts)], 'id = ?', [$r['id']]);
    $n++;
}
echo "Doplnených popisov: $n\n";
