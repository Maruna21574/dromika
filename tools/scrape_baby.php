<?php
/**
 * Doplnenie kategórie Dieťa z verejného produktového API dm (SK) – iba známe detské značky, bez licencovaných postavičiek a privátnych značiek dm.
 * Použitie: php tools/scrape_baby.php      Výstup: database/products_baby.json + uploads/products/{ean}.webp
 */
if (PHP_SAPI !== 'cli') exit('CLI only');
$root = dirname(__DIR__);
@mkdir("$root/uploads/products", 0775, true); @mkdir("$root/storage/cache", 0775, true);
function get(string $url, int $tries = 5): ?string {
  for ($a = 0; $a < $tries; $a++) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_TIMEOUT => 30, CURLOPT_FOLLOWLOCATION => 1, CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; DromikaCatalogBot/1.0)', CURLOPT_ENCODING => '']);
    $r = curl_exec($ch); $c = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($r !== false && $c === 200) return $r;
    if ($c === 429 || $c >= 500) { sleep(15 + $a * 15); continue; }
    return null;
  }
  return null;
}
$brands = ['pampers', 'huggies', 'johnson', 'bübchen', 'bubchen', 'nivea', 'sudocrem', 'bepanthen', 'penaten', 'hipp', 'weleda', 'mustela', 'nuk', 'philips avent', 'avent', 'chicco', 'canpol', 'lovela', 'sebamed', 'elmex', 'oral-b', 'aquafresh', 'signal', 'colgate', 'lactovit', 'mam', 'tommee tippee', 'medela', 'babyono', 'linteo', 'violeta', 'bambino', 'cussons', 'dove', 'garnier', 'head & shoulders', 'lirene', 'ziaja', 'dr. brown', 'nûby', 'nuby', 'libero', 'ty-tan', 'hipp babysanft', 'frosch', 'jordan', 'curaprox', 'sanosan', 'eucerin', 'la roche', 'avène', 'avene', 'bioderma', 'cetaphil', 'mixa', 'dermacol', 'tena'];
$private = ['babylove', 'balea', 'alverde', 'dontodent', 'sundance', 'ebelin', 'dmbio', 'dm bio', 'mivolis', 'denkmit', 'jessa', 'babydream', 'prinzessin sternenzauber', 'saubär'];
$Q = [ // podkategória => [dotaz, max]
  'plienky' => [['pampers plienky', 30], ['pampers nohavičky', 25], ['huggies plienky', 20], ['huggies nohavičky', 15], ['plienkové nohavičky', 15], ['nočné plienky', 10], ['plienky do vody', 8], ['libero plienky', 10], ['podložky na prebaľovanie', 6], ['vrecká na plienky', 6]],
  'detska-hygiena' => [['vlhčené obrúsky pampers', 15], ['vlhčené obrúsky huggies', 12], ['vlhčené obrúsky deti', 12], ['johnsons baby', 20], ['bübchen', 15], ['nivea baby', 15], ['sudocrem', 5], ['bepanthen', 6], ['penaten', 8], ['hipp babysanft', 12], ['weleda baby', 10], ['mustela', 10], ['sebamed baby', 8], ['detský šampón', 15], ['detský krém', 12], ['detská kúpeľ', 10], ['detský olej', 8], ['detské mydlo', 8], ['detská zubná pasta', 15], ['detská zubná kefka', 15], ['detský opaľovací krém', 10], ['lovela baby', 8], ['detský prací gél', 8], ['detské vatové tyčinky', 6], ['nivea kids', 8]],
  'dojcenske-potreby' => [['dojčenská fľaša', 15], ['cumlík', 15], ['nuk', 15], ['philips avent', 15], ['chicco', 10], ['canpol', 12], ['hrnček pre deti', 8], ['prsné vložky', 8], ['náhradný cumeľ', 8], ['detský príbor', 6], ['mam cumlík', 10], ['medela', 6]],
];
$have = [];
foreach (glob("$root/database/products*.json") as $f) foreach (json_decode(file_get_contents($f), true) ?: [] as $p) $have[$p['ean'] ?? ''] = 1;
$out = []; $seen = [];
foreach ($Q as $sub => $qs) {
  $n = 0;
  foreach ($qs as [$q, $max]) {
    $cf = "$root/storage/cache/qb-" . md5($q) . '.json';
    if (is_file($cf)) $json = file_get_contents($cf);
    else { $json = get('https://product-search.services.dmtech.com/sk/search/crawl?pageSize=60&query=' . rawurlencode($q)); if ($json) file_put_contents($cf, $json); sleep(2); }
    $data = $json ? json_decode($json, true) : null; if (!$data) { fwrite(STDERR, "! $q\n"); continue; }
    $taken = 0;
    foreach ($data['products'] ?? [] as $p) {
      if ($taken >= $max) break;
      $t = $p['tileData'] ?? []; $tr = $t['trackingData'] ?? [];
      $ean = (string)($p['gtin'] ?? ''); $bn = mb_strtolower(trim($p['brandName'] ?? ''));
      $txt = ($p['title'] ?? '') . ' ' . $bn;
      if (!preg_match('/^\d{8,14}$/', $ean) || isset($seen[$ean]) || isset($have[$ean]) || !empty($tr['isPharmacy']) || !empty($t['isPharmacy'])) continue;
      if (in_array($bn, $private, true) || preg_match('/paw patrol|minecraft|nickelodeon|marvel|disney|frozen|spider|minnie|mickey|peppa|barbie|hello kitty|pokemon|cars|star wars|lego|batman|sonic|bluey/iu', $txt)) continue;
      foreach (($t['eyecatchers'] ?? []) as $e) if (stripos($e['alt'] ?? '', 'dm značka') !== false) continue 2;
      $okb = false; foreach ($brands as $b) if (str_starts_with($bn, $b)) { $okb = true; break; } if (!$okb) continue;
      $price = (float)($tr['price'] ?? 0); if ($price <= 0) continue;
      $files = [];
      foreach (array_slice($t['images'] ?? [], 0, 3) as $k => $im) {
        if (empty($im['tileSrc'])) continue;
        $u = preg_replace('#/images/[^/]+/#', '/images/f_webp,q_82,c_fit,h_700,w_700/', $im['tileSrc'], 1);
        $f = $ean . ($k ? "-$k" : '') . '.webp';
        if (!is_file("$root/uploads/products/$f")) { $bin = get($u); if (!$bin) continue; file_put_contents("$root/uploads/products/$f", $bin); usleep(400000); }
        $files[] = $f;
      }
      if (!$files) continue;
      $seen[$ean] = 1; $taken++; $n++;
      $out[] = ['ean' => $ean, 'name' => trim(($p['brandName'] ?? '') . ' ' . ($p['title'] ?? '')), 'brand' => $p['brandName'] ?? '', 'title' => $p['title'] ?? '',
        'price' => $price, 'unit_info' => $t['price']['tileInfos'][0] ?? '', 'category' => $sub, 'images' => $files, 'source' => 'https://www.mojadm.sk' . ($t['self'] ?? '')];
    }
  }
  printf("%-20s %d produktov\n", $sub, $n);
  file_put_contents("$root/database/products_baby.json", json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}
echo "Hotovo: " . count($out) . " produktov -> database/products_baby.json\n";
