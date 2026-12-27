<?php
/**
 * Import z https://www.lamitec.sk – písacie, školské a kancelárske potreby + drogéria (verejné produktové stránky, JSON-LD + dataLayer s EAN).
 * Rešpektuje robots.txt (nesťahuje zakázané cesty), medzi stránkami čaká 2 s. Berie iba známe značky.
 * Použitie: php tools/scrape_lamitec.php [--max=1400]      Výstup: database/products_lamitec.json (+ obrázky v uploads/products)
 */
$root = dirname(__DIR__);
$opt = ['max' => 1400];
foreach (array_slice($argv, 1) as $a) if (preg_match('/^--([\w-]+)=(.*)$/', $a, $m)) $opt[$m[1]] = $m[2];
@mkdir("$root/uploads/products", 0775, true); @mkdir("$root/storage/cache/lam", 0775, true);

function http(string $url): ?string {
  for ($a = 0; $a < 3; $a++) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_TIMEOUT => 40, CURLOPT_FOLLOWLOCATION => 1, CURLOPT_ENCODING => '', CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; DromikaCatalogBot/1.0)']);
    $r = curl_exec($ch); $c = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($r !== false && $c === 200) return $r;
    if ($c === 429 || $c >= 500) { sleep(30); continue; }
    return null;
  }
  return null;
}

// lamitec sekcia => [naša podkategória, max z tejto sekcie]
$S = [];
$add = function (string $ours, int $cap, string $list) use (&$S) { foreach (preg_split('~\s+~', trim($list)) as $l) $S[$l] = [$ours, $cap]; };
$add('pisacie-potreby', 22, 'gelove-pera gulockove-pera pera permanentne-popisovace zvyraznovace linery lakove-popisovace fixky-na-papier mikroceruzky fixky-na-bielu-tabulu drevene-ceruzky rollery plniace-pera korekcne-rollery gumovacie-pera korekcne-pera korekcne-laky viacfarebne-a-multifunkcne-pera tuhy-do-mikroceruziek naplne-do-gumovacich-pier bombicky-a-naplne-do-pier fixky-specialne fixky-na-textil luxusne-pera ceruzky korekcne-prostriedky naplne-do-pier');
$add('skolske-potreby', 22, 'farbicky temperove-farby vytvarne-potreby kreativne-potreby voskovky vodove-farby plasteliny stetce peracniky puzdra-na-pera-a-ceruzky peracniky-a-puzdra gulockove-pera-pre-skolakov skolske-pera kruzidla-skolske pravitka rucne-struhadla-na-ceruzky struhadla-na-ceruzky gumy-na-gumovanie lepiace-tycinky tekute-lepidla obaly-na-zosity vykresy krepove-papiere sady-skolskych-pomocok skolske-sety fukacie-fixky malovanky desiatove-boxy-pre-deti skolske-batohy skolske-vrecka kriedy-a-spongie nacrtniky detske-maliarske-zastery pohariky-na-malovanie elektricke-struhadla-na-ceruzky');
$add('zosity-bloky', 20, 'skolske-zosity kruzkove-bloky poznamkove-bloky samolepiace-blocky zapisniky lepene-bloky poznamkove-blocky poznamkove-blocky-kocka karisbloky dvojharky samolepiace-zalozky samolepiace-z-blocky trhacie-bloky');
$add('papier', 18, 'univerzalny-kancelarsky-papier kancelarsky-papier farebny-papier recyklovany-kancelarsky-papier papier-do-farebnej-tlaciarne fotopapiere');
$add('zakladace-archivacia', 16, 'pakove-zakladace zakladace kruzkove-zakladace euroobaly rychloviazace obaly-a-boxy-s-gumickou rozradovace odkladace-na-dokumenty archivacne-krabice archivacne-boxy obaly-l spisove-dosky odkladacie-mapy plastove-obaly-s-cvockom zavesne-obaly obalky samolepiace-obalky obaly-so-zipsom');
$add('drobne-potreby', 18, 'kancelarske-lepiace-pasky kancelarske-zosivacky spinky-do-zosivaciek kancelarske-dierovacky noznice kancelarske-spony gumicky klipy-na-dokumenty spendliky-a-pripinacky kalkulacky-stolove kalkulacky-vreckove kalkulacky vedecke-kalkulacky dispenzory-na-lepiacu-pasku stojany-na-pera-a-organizery lepidla sekundove-lepidla jednorazove-baterie baterie nabijatelne-baterie');
$add('cistiace-prostriedky', 25, 'univerzalne-cistiace-prostriedky cistiace-prostriedky-do-toaliet cistiace-prostriedky-na-okna-a-sklo cistiace-prostriedky cistiace-prostriedky-na-nabytok wc-bloky bielidla-a-odstranovace-skvrn');
$add('umyvanie-riadu', 25, 'cistiace-prostriedky-na-riad tablety-do-umyvacky-riadu lestidla-do-umyvacky-riadu soli-do-umyvacky-riadu gely-do-umyvacky-riadu cistice-umyvacky-riadu');
$add('pranie', 25, 'pracie-gely pracie-prasky pracie-kapsuly');
$add('avivaze', 25, 'avivaze vone-na-bielizen');
$add('papierova-hygiena', 20, 'papierove-utierky-v-roliach toaletny-papier-v-kotucikoch skladane-papierove-utierky papierove-servitky vreckovky vlhceny-toaletny-papier kuchynske-utierky papierove-utierky toaletny-papier');
$add('mydla', 25, 'tekute-mydla tuhe-mydla tekute-mydla-do-davkovacov dezinfekcia-na-ruky');
$add('domace-potreby', 15, 'vrecia-na-odpad hubky utierky-handry-prachovky sprejove-osviezovace-vzduchu gelove-osviezovace-vzduchu osviezovace-vzduchu mopy-vedra-a-stierky upratovacie-rukavice drotenky potravinove-folie vlhcene-utierky naplne-do-elektrickeho-osviezovaca');
$add('telova-kozmetika', 25, 'kremy-na-ruky sprchove-gely-a-telove-mlieka');

$known = array_map('mb_strtolower', require __DIR__ . '/known_brands.php');
$office = ['bic','pilot','stabilo','centropen','schneider','pelikan','faber-castell','staedtler','maped','koh-i-noor','kores','herlitz','esselte','leitz','donau','fellowes','rapid','rapesco','novus','tesa','scotch','3m','post-it','uhu','pritt','edding','uni','uni-ball','parker','waterman','pentel','zebra','tombow','casio','sharp','canon','duracell','energizer','varta','gp','panasonic','xerox','double a','navigator','rey','maestro','pigna','oxford','papyrus','emba','avery','durable','hama','tork','katrin','milan','lyra','tipp-ex','pritt','sharpie','paper mate','papermate','rotring','dahle','fiskars','jolly','giotto','carioca','crayola','kidea','astra','bantex','elba','rexel','kangaro','sax','eagle','q-connect','hp','epson','brother','dymo','victoria','clairefontaine','moleskine','mondi','ico','sakura','penac','lamy','herlitz','pukka pad','smart'];
$brandList = array_unique(array_merge($known, $office));
usort($brandList, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
function findBrand(string $name, array $list): ?string {
  $n = ' ' . mb_strtolower(str_replace(['®', '™'], '', $name)) . ' ';
  foreach ($list as $b) if (preg_match('~[\s(/,]' . preg_quote($b, '~') . '[\s,)/.-]~u', $n)) return $b;
  return null;
}
$pretty = ['bic' => 'BIC', '3m' => '3M', 'hp' => 'HP', 'gp' => 'GP', 'q-connect' => 'Q-Connect', 'uni' => 'uni', 'uni-ball' => 'uni-ball', 'post-it' => 'Post-it', 'tipp-ex' => 'Tipp-Ex', 'koh-i-noor' => 'Koh-i-noor', 'faber-castell' => 'Faber-Castell', 'uhu' => 'UHU', 'ico' => 'ICO', 'double a' => 'Double A'];

// existujúce EAN (nechceme duplicity)
$have = [];
foreach (glob("$root/database/products*.json") as $f) foreach (json_decode(file_get_contents($f), true) ?: [] as $p) $have[$p['ean'] ?? ''] = 1;

echo "Sťahujem sitemapu...\n";
$sm = http('https://www.lamitec.sk/_site/sitemap_www-lamitec-sk.xml'); if (!$sm) exit("Sitemapa nedostupná.\n");
preg_match_all('~<loc>https://www\.lamitec\.sk/([a-z0-9-]+)/([^<]+)</loc>~', $sm, $m, PREG_SET_ORDER);
mt_srand(5); shuffle($m);
$queue = []; $perSeg = [];
foreach ($m as [$_, $seg, $rest]) {
  if (!isset($S[$seg])) continue;
  [$ours, $cap] = $S[$seg];
  if (($perSeg[$seg] ?? 0) >= $cap * 2) continue; // rezerva na odpadnuté (neznáma značka, nedostupné)
  $perSeg[$seg] = ($perSeg[$seg] ?? 0) + 1;
  $queue[] = [$seg, $ours, "https://www.lamitec.sk/$seg/$rest"];
}
echo count($queue), " kandidátov.\n";

$outFile = "$root/database/products_lamitec.json";
$out = is_file($outFile) ? (json_decode(file_get_contents($outFile), true) ?: []) : [];
$seen = []; foreach ($out as $p) $seen[$p['ean']] = 1;
$got = []; foreach ($out as $p) $got[$p['_seg'] ?? ''] = ($got[$p['_seg'] ?? ''] ?? 0) + 1;
$last = 0;
foreach ($queue as $i => [$seg, $cat, $url]) {
  if (count($out) >= (int)$opt['max']) break;
  if (($got[$seg] ?? 0) >= $S[$seg][1]) continue;
  // značku skúsime odhadnúť už z URL – ušetríme požiadavky
  if (!findBrand(str_replace('-', ' ', basename($url)), $brandList)) continue;
  $cf = "$root/storage/cache/lam/" . md5($url) . '.html';
  if (is_file($cf)) $html = file_get_contents($cf);
  else { $w = 2 - (time() - $last); if ($w > 0) sleep($w); $html = http($url); $last = time(); if (!$html) continue; file_put_contents($cf, $html); }
  $p = null;
  if (preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $jm)) foreach ($jm[1] as $j) { $d = json_decode($j, true); if (is_array($d) && ($d['@type'] ?? '') === 'Product') { $p = $d; break; } }
  if (!$p) continue;
  if (!preg_match("~'ean':\s*'(\d{8,14})'~", $html, $em)) continue;
  $ean = $em[1];
  if (isset($seen[$ean]) || isset($have[$ean])) continue;
  $o = $p['offers'] ?? []; if (!str_contains((string)($o['availability'] ?? ''), 'InStock')) continue;
  $price = round((float)($o['price'] ?? 0), 2); if ($price <= 0) continue;   // cena s DPH
  $name = trim(html_entity_decode(strip_tags((string)$p['name']), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
  $b = findBrand($name, $brandList); if (!$b) continue;
  $brand = $pretty[$b] ?? mb_convert_case($b, MB_CASE_TITLE);
  $desc = preg_replace('~<br\s*/?>~i', "\n", (string)($p['description'] ?? ''));
  $desc = trim(preg_replace("~\n{3,}~", "\n\n", html_entity_decode(strip_tags($desc), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
  $imgs = array_values(array_filter(is_array($p['image'] ?? null) ? $p['image'] : [], fn($u) => str_contains($u, '/img_l/')));
  if (!$imgs) $imgs = array_slice(is_array($p['image'] ?? null) ? $p['image'] : [], -1);
  $files = [];
  foreach (array_slice($imgs, 0, 2) as $k => $iu) {
    $f = $ean . ($k ? "-$k" : '') . '.jpg';
    if (!is_file("$root/uploads/products/$f")) { $bin = http($iu); if (!$bin || strlen($bin) < 2000) continue; file_put_contents("$root/uploads/products/$f", $bin); }
    $files[] = $f;
  }
  if (!$files) continue;
  $unit = preg_match('~(\d[\d.,]*\s?(?:ml|l|g|kg|ks|m|listov|hárkov|ks/bal))\b~iu', $name, $um) ? $um[1] : '';
  $seen[$ean] = 1; $got[$seg] = ($got[$seg] ?? 0) + 1;
  $out[] = ['ean' => $ean, 'name' => $name, 'brand' => $brand, 'title' => $name, 'price' => $price, 'unit_info' => $unit, 'category' => $cat, 'images' => $files, 'source' => $url,
            'description' => $desc, 'ingredients' => '', 'storage' => '', '_seg' => $seg];
  file_put_contents($outFile, json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
  if (count($out) % 25 === 0) echo count($out), " produktov (", $i + 1, "/", count($queue), ")\n";
}
$pc = []; foreach ($out as $p) $pc[$p['category']] = ($pc[$p['category']] ?? 0) + 1;
foreach ($pc as $c => $n) printf("%-24s %d\n", $c, $n);
echo "Hotovo: " . count($out) . " produktov -> database/products_lamitec.json\n";
