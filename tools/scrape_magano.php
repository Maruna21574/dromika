<?php
/**
 * Import sortimentu od dodávateľa Magano (https://www.magano.sk) – verejné produktové stránky.
 * Berie len všeobecne známe značky (tools/known_brands.php), skladom, s EAN a cenou.
 *
 * Použitie:  php tools/scrape_magano.php [--per-brand=25] [--markup=1.00] [--max=1200] [--no-img]
 *   --markup  násobok dodávateľskej ceny s DPH (1.25 = +25 %). Predajnú cenu si nastavte podľa svojej marže!
 * Výstup:    database/products.json (+ obrázky v uploads/products/{ean}.jpg), cache stránok v storage/cache/mg/
 */
$root = dirname(__DIR__);
$opt = ['per-brand' => 25, 'markup' => 1.0, 'max' => 1200];
foreach (array_slice($argv, 1) as $a) { if (preg_match('/^--([\w-]+)(?:=(.*))?$/', $a, $m)) $opt[$m[1]] = $m[2] ?? true; }
$noImg = !empty($opt['no-img']);
@mkdir("$root/uploads/products", 0775, true); @mkdir("$root/storage/cache/mg", 0775, true);
$known = require __DIR__ . '/known_brands.php';

function http(string $url, int $tries = 4): ?string {
  for ($a = 0; $a < $tries; $a++) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_TIMEOUT => 30, CURLOPT_FOLLOWLOCATION => 1, CURLOPT_ENCODING => '',
        CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; DromikaCatalogBot/1.0)']);
    $r = curl_exec($ch); $c = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($r !== false && $c === 200) return $r;
    if ($c === 429 || $c >= 500) { fwrite(STDERR, "  (HTTP $c, čakám...)\n"); sleep(10 + $a * 10); continue; }
    return null;
  }
  return null;
}
function asc(string $s): string { return strtolower(strtr($s, ['á'=>'a','ä'=>'a','č'=>'c','ď'=>'d','é'=>'e','í'=>'i','ĺ'=>'l','ľ'=>'l','ň'=>'n','ó'=>'o','ô'=>'o','ŕ'=>'r','š'=>'s','ť'=>'t','ú'=>'u','ý'=>'y','ž'=>'z','Á'=>'a','Č'=>'c','Ď'=>'d','É'=>'e','Í'=>'i','Ľ'=>'l','Ň'=>'n','Ó'=>'o','Š'=>'s','Ť'=>'t','Ú'=>'u','Ý'=>'y','Ž'=>'z'])); }
function txt(string $html): string {
  $html = preg_replace('~<(br|/p|/li|/div|/h\d)[^>]*>~i', "\n", $html);
  $t = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
  $t = str_replace("\xC2\xA0", ' ', $t);
  return trim(preg_replace("~[ \t]+~", ' ', preg_replace("~\n\s*\n+~", "\n", $t)));
}

/** Mapovanie kategórií Magano -> kategórie Dromika (poradie pravidiel je dôležité). */
function map_category(string $bc, string $name): ?string {
  $s = asc($bc . ' ' . $name);
  if (preg_match('~jedlo|potravin|zvierat|macky|psy\b|hracky|erotik|parfem|toaletne vody|dekorativn|make-up|nechty|farby na vlasy|farbiace|kozmeticke sady|darcekove|batéri|baterie|susenie|stipce~', $s)) return null;
  $rules = [
    'zubne-pasty' => 'zubne pasty|zubna pasta',
    'zubne-kefky' => 'zubne kefky|zubna kefka',
    'ustne-vody' => 'ustne vody|ustna voda',
    'avivaze' => 'avivaz|vone na bielizen|zmakcovace',
    'pranie' => 'pranie|praci|pracie|prostriedky na skvrny|skrob',
    'umyvanie-riadu' => 'riad|umyvack',
    'papierova-hygiena' => 'toaletny papier|kuchynske utierky|hygienicke vreckovky|naplaste|vata|papierov',
    'plienky' => 'plienk',
    'detska-hygiena' => 'detsk|babatko|pre deti',
    'vlozky-tampony' => 'vlozk|tampon|damska hygiena',
    'intimna-kozmetika' => 'intimn',
    'deodoranty' => 'deodor|dezodor',
    'mydla' => 'mydl',
    'sprchovanie' => 'sprchov|kupel',
    'telova-kozmetika' => 'telove mlie|kremy na ruky',
    'sampony' => 'sampon',
    'kondicionery' => 'kondicion|balzamy a',
    'styling' => 'laky na vlasy|tuzidl|gely na vlasy|vlasy',
    'holenie' => 'holen|holiac|ziletk|depilac',
    'plet-kremy' => 'pletove kremy|pletov',
    'cistenie-plete' => 'cistenie pleti|peeling|odlicov',
    'cistiace-prostriedky' => 'cistiac|cistic|toalet|podlah|okn|dezinfek|nerez|koberc|hrdz|nabytok|cistenie|plesn|odpad',
    'domace-potreby' => 'domacnost|handr|hubk|spongi|rukavic|kefy|drotenk|osviezov|sviecky|kahance|hmyz|vrecia|sacky|alobal|pomocky',
  ];
  foreach ($rules as $slug => $re) if (preg_match("~$re~", $s)) return $slug;
  return null;
}

// ---- 1. zoznam produktov zo sitemapy, filter podľa značky v URL ----
echo "Sťahujem sitemapu...\n";
$sm = http('https://www.magano.sk/sitemap.products.xml'); if (!$sm) exit("Sitemapa nedostupná.\n");
preg_match_all('~<loc>([^<]+)</loc>~', $sm, $m);
$brandSlugs = [];
foreach ($known as $b) { $bs = trim(preg_replace('~[^a-z0-9]+~', '-', asc($b)), '-'); if ($bs) $brandSlugs[$bs] = $b; }
uksort($brandSlugs, fn($a, $b) => strlen($b) <=> strlen($a));
$byBrand = [];
foreach ($m[1] as $u) {
  $slug = basename(parse_url($u, PHP_URL_PATH));
  foreach ($brandSlugs as $bs => $b) if (str_starts_with($slug, $bs . '-')) { $byBrand[$bs][] = $u; break; }
}
$queue = [];
foreach ($byBrand as $bs => $urls) { $urls = array_slice($urls, 0, (int)$opt['per-brand'] * 2); foreach ($urls as $u) $queue[] = $u; }
shuffle($queue);
echo count($queue), " kandidátov z ", count($byBrand), " značiek.\n";

// ---- 2. detail každého produktu ----
$out = []; $seen = []; $skipped = 0; $perBrand = [];
foreach ($queue as $i => $url) {
  if (count($out) >= (int)$opt['max']) break;
  $cf = "$root/storage/cache/mg/" . md5($url) . '.html';
  if (is_file($cf)) $html = file_get_contents($cf);
  else { $html = http($url); if (!$html) continue; file_put_contents($cf, $html); usleep(500000); }

  if (!preg_match('~<article[^>]*product-detail.*?</article>~s', $html, $am)) continue;
  $art = $am[0];
  $text = txt($art);
  if (!preg_match('~<h1>(.*?)</h1>~s', $art, $h)) continue;
  $name = trim(html_entity_decode(strip_tags($h[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
  if (!preg_match('~EAN:\s*(\d{8,14})~u', $text, $e)) continue; $ean = $e[1];
  if (isset($seen[$ean])) continue;
  if (!preg_match('~Dostupnos[ťt]:\s*skladom~ui', $text)) { $skipped++; continue; }
  $brand = preg_match('~Značka:\s*([^\n]+)~u', $text, $b) ? trim($b[1]) : '';
  $ok = false; foreach ($known as $kb) if ($brand !== '' && stripos($brand, $kb) === 0) { $ok = true; break; }
  if (!$ok) { $skipped++; continue; }
  if (!preg_match('~(\d[\d ]*,\d{2})\s*€\s*s DPH~u', $text, $pm)) continue;
  $price = round((float)str_replace([' ', ','], ['', '.'], $pm[1]) * (float)$opt['markup'], 2);
  if ($price <= 0) continue;
  $pack = preg_match('~V balení:\s*([^\n]+)~u', $text, $pk) ? trim($pk[1]) : '';

  // kategória z omrvinkovej navigácie
  preg_match_all('~itemprop="name">([^<]+)</span>~', $html, $bc);
  $crumbs = array_map(fn($x) => html_entity_decode(trim($x), ENT_QUOTES | ENT_HTML5, 'UTF-8'), array_slice($bc[1], 1));
  $cat = map_category(implode(' ', $crumbs), $name);
  if (!$cat) { $skipped++; continue; }
  $perBrand[$brand] = ($perBrand[$brand] ?? 0) + 1;
  if ($perBrand[$brand] > (int)$opt['per-brand']) continue;

  // popis, zloženie, upozornenia
  $desc = []; $ingr = []; $store = [];
  if (preg_match('~itemprop="description">(.*?)</div>~s', $html, $dm)) {
    foreach (preg_split("~\n+~", txt($dm[1])) as $line) {
      $line = trim($line); if ($line === '' || mb_strlen($line) < 3) continue;
      if (preg_match('~^(Zloženie|Ingrediencie|Ingredients)\s*:~iu', $line)) $ingr[] = trim(preg_replace('~^[^:]+:\s*~u', '', $line));
      elseif (preg_match('~^(Použitie|Upozornenia|Skladovanie|Uchovávajte|Informácie podľa|Bezpečnostn)~iu', $line)) $store[] = $line;
      else $desc[] = $line;
    }
  }

  // obrázky – bez orezania a bez vodoznaku (w800-h800-flags1)
  preg_match_all('~(https://ezal\.bwcdn\.net/media/[^"\s]+?)-w\d+-h\d+(?:-crop)?-flags1[^"\s]*\.jpg~', $art, $im);
  $bases = array_values(array_unique($im[1]));
  $files = [];
  if (!$noImg) foreach (array_slice($bases, 0, 3) as $k => $bu) {
    $f = $ean . ($k ? "-$k" : '') . '.jpg';
    if (!is_file("$root/uploads/products/$f")) { $bin = http("$bu-w800-h800-flags1.jpg"); if (!$bin) continue; file_put_contents("$root/uploads/products/$f", $bin); usleep(300000); }
    $files[] = $f;
  }
  if (!$noImg && !$files) { $skipped++; continue; }

  $seen[$ean] = 1;
  $out[] = ['ean' => $ean, 'name' => $name, 'brand' => $brand, 'title' => $name, 'price' => $price, 'unit_info' => preg_match('~(\d[\d.,]*\s?(?:ml|l|g|kg|ks|PD|m))\b(?!.*\d[\d.,]*\s?(?:ml|l|g|kg|ks|PD|m)\b)~iu', $name, $um) ? $um[1] : '',
    'category' => $cat, 'images' => $files, 'source' => $url,
    'description' => implode("\n", $desc), 'ingredients' => implode("\n", $ingr), 'storage' => implode("\n", $store)];
  if (count($out) % 25 === 0) echo count($out), " produktov (", $i + 1, "/", count($queue), ")\n";
}
file_put_contents("$root/database/products.json", json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo "Hotovo: " . count($out) . " produktov -> database/products.json (preskočených: $skipped)\n";
