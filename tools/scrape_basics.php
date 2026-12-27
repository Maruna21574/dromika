<?php
/**
 * Základný spotrebný tovar pre domácnosti aj prevádzky (toaletný papier, utierky, servítky, mydlá, rukavice, vrecia, inkontinencia…)
 * z verejného produktového API dm (SK) – iba známe značky, bez privátnych značiek dm.
 * Použitie: php tools/scrape_basics.php      Výstup: database/products_basics.json
 */
if (PHP_SAPI !== 'cli') exit('CLI only');
$root = dirname(__DIR__);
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
$known = array_map('mb_strtolower', require __DIR__ . '/known_brands.php');
$brands = array_unique(array_merge($known, ['tena', 'seni', 'id expert', 'molicare', 'attends', 'harmony', 'zewa', 'tento', 'regina', 'velvet', 'linteo', 'vileda', 'spontex', 'jan niezbędny', 'jan niezbedny', 'paclan', 'fino', 'savo', 'domestos', 'jar', 'fairy', 'finish', 'somat', 'cif', 'ajax', 'mr. proper', 'dettol', 'sanytol', 'lysoform', 'palmolive', 'dove', 'fa', 'protex', 'nivea', 'tork', 'katrin', 'kleenex', 'clinex', 'bref', 'harpic', 'wc net', 'persil', 'ariel', 'lenor', 'silan', 'pur', 'clin', 'frosch', 'sidolux', 'pronto', 'glade', 'air wick', 'ambi pur', 'calgon']));
$private = ['balea', 'denkmit', 'profissimo', 'ebelin', 'alverde', 'mivolis', 'sundance', 'jessa', 'babylove', 'dontodent', 'seinz', 'soft&sicher', 'saugstark&sicher', 'sanft&sicher', 'dm'];
$Q = [
  'inkontinencia' => [['tena', 40], ['seni', 25], ['inkontinenčné nohavičky', 15], ['inkontinenčné vložky', 15], ['podložky inkontinencia', 8], ['molicare', 10], ['id expert', 8]],
  'papierova-hygiena' => [['toaletný papier', 35], ['harmony toaletný papier', 12], ['zewa toaletný papier', 10], ['tento', 12], ['papierové utierky', 20], ['kuchynské utierky', 10], ['servítky', 15], ['papierové vreckovky', 12], ['vlhčený toaletný papier', 8]],
  'mydla' => [['tekuté mydlo náhradná náplň', 20], ['tekuté mydlo', 20], ['dezinfekcia rúk', 12], ['antibakteriálne mydlo', 10]],
  'umyvanie-riadu' => [['jar', 15], ['prostriedok na riad', 15], ['tablety do umývačky', 20], ['soľ do umývačky', 6], ['leštidlo do umývačky', 6], ['čistič umývačky', 5]],
  'cistiace-prostriedky' => [['savo', 15], ['domestos', 15], ['dezinfekcia povrchov', 12], ['čistič na podlahy', 12], ['čistič na okná', 10], ['odmasťovač', 10], ['wc gél', 10], ['wc blok', 10], ['čistič kúpeľne', 10], ['čistič na kuchyňu', 10]],
  'domace-potreby' => [['vrecia na odpad', 20], ['vrecká na odpad', 15], ['gumené rukavice', 12], ['jednorazové rukavice', 10], ['hubky na riad', 12], ['handry', 10], ['mop', 8], ['utierky z mikrovlákna', 10], ['alobal', 6], ['potravinová fólia', 6], ['papier na pečenie', 6]],
];
$have = [];
foreach (glob("$root/database/products*.json") as $f) foreach (json_decode(file_get_contents($f), true) ?: [] as $p) $have[$p['ean'] ?? ''] = 1;
$out = []; $seen = [];
foreach ($Q as $sub => $qs) {
  $n = 0;
  foreach ($qs as [$q, $max]) {
    $cf = "$root/storage/cache/qs-" . md5($q) . '.json';
    if (is_file($cf)) $json = file_get_contents($cf);
    else { $json = get('https://product-search.services.dmtech.com/sk/search/crawl?pageSize=60&query=' . rawurlencode($q)); if ($json) file_put_contents($cf, $json); sleep(2); }
    $data = $json ? json_decode($json, true) : null; if (!$data) { fwrite(STDERR, "! $q\n"); continue; }
    $taken = 0;
    foreach ($data['products'] ?? [] as $p) {
      if ($taken >= $max) break;
      $t = $p['tileData'] ?? []; $tr = $t['trackingData'] ?? [];
      $ean = (string)($p['gtin'] ?? ''); $bn = mb_strtolower(trim($p['brandName'] ?? ''));
      if (!preg_match('/^\d{8,14}$/', $ean) || isset($seen[$ean]) || isset($have[$ean]) || !empty($tr['isPharmacy']) || !empty($t['isPharmacy'])) continue;
      if (in_array($bn, $private, true)) continue;
      foreach (($t['eyecatchers'] ?? []) as $e) if (stripos($e['alt'] ?? '', 'dm značka') !== false) continue 2;
      $okb = false; foreach ($brands as $b) if ($b !== '' && str_starts_with($bn, $b)) { $okb = true; break; } if (!$okb) continue;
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
  printf("%-22s %d produktov\n", $sub, $n);
  file_put_contents("$root/database/products_basics.json", json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}
echo "Hotovo: " . count($out) . " produktov -> database/products_basics.json\n";
