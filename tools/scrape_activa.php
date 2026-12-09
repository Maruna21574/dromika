<?php
/**
 * Import kancelárskych potrieb z https://www.activa.sk (verejné produktové stránky, JSON-LD).
 * Rešpektuje robots.txt (Crawl-delay: 10 s medzi stránkami). Berie len známe značky a bežné položky.
 * Použitie: php tools/scrape_activa.php [--markup=1.0]      Výstup: database/products_office.json (+ obrázky)
 */
$root = dirname(__DIR__);
$opt = ['markup' => 1.0];
foreach (array_slice($argv, 1) as $a) if (preg_match('/^--([\w-]+)=(.*)$/', $a, $m)) $opt[$m[1]] = $m[2];
@mkdir("$root/uploads/products", 0775, true); @mkdir("$root/storage/cache/act", 0775, true);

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
$brands = 'navigator|xerox|hp|pilot|bic|staedtler|faber-castell|stabilo|maped|esselte|leitz|herlitz|centropen|edding|paper-mate|papermate|pentel|uni|3m|post-it|scotch|tesa|uhu|pritt|kores|fiskars|casio|canon|rapesco|koh-i-noor|milan|zebra|schneider|lyra|oxford|durable|fellowes|dahle|novus|brother|epson|duracell|energizer|philips|sharpie|tipp-ex|sakura|rotring|tombow|bobo|pigna|clairefontaine|rhodia|moleskine|dymo|avery|zweckform|ico|mondi|double-a|multicopy|ricoh|kyocera|bosch';
$cats = [
  'papier' => ['xerograficky-papier|kancelarsky-papier|farebny-papier|fotopapier|papier-a4|papier-a3', 12],
  'zosity-bloky' => ['-blok-|-zosit|poznamkovy|samolepiaci|samolepiace|bloky|post-it|stickers|notes', 16],
  'pisacie-potreby' => ['gulockove|gulickove|pero-|-pero|ceruzka|ceruzky|zvyraznovac|popisovac|fixka|fixky|roller|korekcn|guma-|gumy|pastelky|marker|kriedy|tuzka|mikrotuzka', 36],
  'zakladace-archivacia' => ['zakladac|euroobal|dosky|archivacn|slozka|rychloviazac|krabica|kancelarske-dosky|indexy|zakladacie', 26],
  'drobne-potreby' => ['zosivacka|dierovac|sponky|spony|nozniciky|noznice|pravitko|kalkulacka|lepiaca-paska|lepidlo|obalky|gumicky|stitky|nalepky|spenadla|kolky|odstranovac|gumovy|odpadkov-kos|stolovy-organizer|nozik|nahradne', 40],
];
echo "Sťahujem sitemapu...\n";
$sm = http('https://www.activa.sk/sitemap_products.xml'); if (!$sm) exit("Sitemapa nedostupná.\n");
preg_match_all('~<loc>([^<]+)</loc>~', $sm, $m);
mt_srand(11); $urls = $m[1]; shuffle($urls);
$bucket = [];
foreach ($urls as $u) {
  $slug = basename(rtrim(parse_url($u, PHP_URL_PATH), '/'));
  if (!preg_match("~^($brands)-~", $slug)) continue;
  if (preg_match('~toner|cartridge|naplne|nahradna|kompatibil|stojan|lavica|stolicka|krbov~', $slug)) continue;
  foreach ($cats as $c => [$re, $cap]) {
    if (preg_match("~($re)~", $slug)) { if (count($bucket[$c] ?? []) < $cap) $bucket[$c][] = $u; break; }
  }
}
$queue = []; foreach ($bucket as $c => $us) foreach ($us as $u) $queue[] = [$c, $u];
echo count($queue), " kandidátov.\n";

$out = []; $seen = []; $last = 0;
foreach ($queue as $i => [$cat, $url]) {
  $cf = "$root/storage/cache/act/" . md5($url) . '.html';
  if (is_file($cf)) $html = file_get_contents($cf);
  else { $w = 10 - (time() - $last); if ($w > 0) sleep($w); $html = http($url); $last = time(); if (!$html) continue; file_put_contents($cf, $html); }
  $p = null;
  if (preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $jm)) foreach ($jm[1] as $j) { $d = json_decode($j, true); if (is_array($d) && ($d['@type'] ?? '') === 'Product') { $p = $d; break; } }
  if (!$p) continue;
  $ean = preg_replace('~\D~', '', (string)($p['gtin'] ?? '')); if (strlen($ean) < 8 || isset($seen[$ean])) continue;
  $o = $p['offers'] ?? []; if (!str_contains((string)($o['availability'] ?? ''), 'InStock')) continue;
  $price = round((float)($o['price'] ?? 0) * (float)$opt['markup'], 2); if ($price <= 0) continue;
  $name = trim(html_entity_decode(strip_tags((string)$p['name']), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
  $brand = ucfirst(trim(explode(' ', preg_replace('~^(Papier|Pero)\s~u', '', $name))[0], '-–'));
  if (preg_match("~^(3M)~i", $name)) $brand = '3M';
  $desc = trim(html_entity_decode(strip_tags((string)($p['description'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
  $imgs = is_array($p['image'] ?? null) ? $p['image'] : [];
  $files = [];
  foreach (array_slice($imgs, 0, 3) as $k => $iu) {
    $f = $ean . ($k ? "-$k" : '') . '.jpg';
    if (!is_file("$root/uploads/products/$f")) { $bin = http($iu); if (!$bin) continue; file_put_contents("$root/uploads/products/$f", $bin); }
    $files[] = $f;
  }
  if (!$files) continue;
  $seen[$ean] = 1;
  $out[] = ['ean' => $ean, 'name' => $name, 'brand' => $brand, 'title' => $name, 'price' => $price, 'unit_info' => '', 'category' => $cat, 'images' => $files, 'source' => $url,
            'description' => $desc, 'ingredients' => '', 'storage' => ''];
  file_put_contents("$root/database/products_office.json", json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
  if (count($out) % 10 === 0) echo count($out), " produktov (", $i + 1, "/", count($queue), ")\n";
}
echo "Hotovo: " . count($out) . " produktov -> database/products_office.json\n";
