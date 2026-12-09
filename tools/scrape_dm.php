<?php
/**
 * Scraper základného sortimentu z verejného produktového API dm (SK).
 * Použitie:  php tools/scrape_dm.php [--per=10] [--no-images]
 * Výstup:    database/products.json + uploads/products/{ean}.webp
 *
 * POZOR: texty a fotografie sú majetkom dm drogerie markt. Dáta slúžia len ako
 * východiskový/testovací sortiment – pred ostrou prevádzkou ich nahraďte
 * vlastnými údajmi a fotografiami (alebo majte súhlas dodávateľa/výrobcu).
 */
if (PHP_SAPI !== 'cli') exit('CLI only');
$opts = getopt('', ['per::', 'no-images']);
$per = (int)($opts['per'] ?? 10);
$noImg = isset($opts['no-images']);
$root = dirname(__DIR__);
$map = require __DIR__ . '/catalog_map.php';
@mkdir("$root/uploads/products", 0775, true);

/** Privátne značky dm (predávajú sa výhradne v dm) – pre iný e-shop nedostupné, preto ich preskakujeme. */
function is_dm_private_label(array $p): bool {
    // iba všeobecne známe značky (tools/known_brands.php); licencované detské postavičky a nikým neznáme značky preskakujeme
    $ok = false; foreach (require __DIR__ . '/known_brands.php' as $kb) if (stripos($p['brandName'] ?? '', $kb) === 0) { $ok = true; break; }
    if (!$ok || preg_match('/paw patrol|minecraft|nickelodeon|marvel|disney|detsk[ée] hygienick/iu', ($p['title'] ?? '') . ' ' . ($p['brandName'] ?? ''))) return true;
    static $brands = ['denkmit','balea','alverde','dontodent','sunozon','profissimo','babylove','seinz.','soft&sicher','saugstark&sicher','sanft&sicher','saubär','mivolis','ebelin','sundance','ymea','kokett','lavira','dm','trend it up','vitalis','sanct bernhard','das gesunde plus','dmbio','dm bio','dm-drogerie markt','jessa','sunlight'];
    if (in_array(mb_strtolower($p['brandName'] ?? ''), $brands, true)) return true;
    foreach (($p['tileData']['eyecatchers'] ?? []) as $e) if (stripos($e['alt'] ?? '', 'dm značka') !== false) return true;
    return false;
}

function get(string $url, int $tries = 6): ?string {
  for ($a = 0; $a < $tries; $a++) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_TIMEOUT => 30, CURLOPT_FOLLOWLOCATION => 1,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; DromikaCatalogBot/1.0)', CURLOPT_ENCODING => '']);
    $r = curl_exec($ch); $c = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($r !== false && $c === 200) return $r;
    if ($c === 429 || $c >= 500) { fwrite(STDERR, "  (HTTP $c, čakám...)\n"); sleep(15 + $a * 15); continue; }
    return null;
  }
  return null;
}

$products = []; $seen = [];
foreach ($map as $catSlug => [$catName, $icon, $subs]) {
    if ($catSlug === 'kancelaria') continue;
    foreach ($subs as $subSlug => [$subName, $queries]) {
        $n = 0;
        foreach ($queries as $q) {
            $cf = "$root/storage/cache/q-" . md5($q) . '.json';
            if (is_file($cf)) { $json = file_get_contents($cf); }
            else {
                $json = get('https://product-search.services.dmtech.com/sk/search/crawl?pageSize=40&query=' . rawurlencode($q));
                if ($json) file_put_contents($cf, $json);
                sleep(2);
            }
            $data = $json ? json_decode($json, true) : null;
            if (!$data) { fwrite(STDERR, "! zlyhalo: $q\n"); continue; }
            $taken = 0;
            foreach ($data['products'] as $p) {
                if ($taken >= $per) break;
                $t = $p['tileData'] ?? []; $tr = $t['trackingData'] ?? [];
                $ean = (string)($p['gtin'] ?? '');
                if (!preg_match('/^\d{8,14}$/', $ean) || isset($seen[$ean]) || !empty($tr['isPharmacy']) || !empty($t['isPharmacy']) || is_dm_private_label($p)) continue;
                $price = (float)($tr['price'] ?? 0);
                if ($price <= 0) continue;
                $seen[$ean] = 1; $taken++; $n++;
                $imgs = [];
                foreach (array_slice($t['images'] ?? [], 0, 3) as $im) {
                    if (!empty($im['tileSrc'])) $imgs[] = preg_replace('#/images/[^/]+/#', '/images/f_webp,q_82,c_fit,h_700,w_700/', $im['tileSrc'], 1);
                }
                $files = [];
                if (!$noImg) foreach ($imgs as $k => $u) {
                    $f = "$ean" . ($k ? "-$k" : '') . '.webp';
                    if (!is_file("$root/uploads/products/$f")) {
                        $bin = get($u); if (!$bin) continue;
                        file_put_contents("$root/uploads/products/$f", $bin); usleep(400000);
                    }
                    $files[] = $f;
                }
                $products[] = [
                    'ean' => $ean, 'name' => trim(($p['brandName'] ?? '') . ' ' . ($p['title'] ?? '')),
                    'brand' => $p['brandName'] ?? '', 'title' => $p['title'] ?? '',
                    'price' => $price, 'unit_info' => $t['price']['tileInfos'][0] ?? '',
                    'category' => $subSlug, 'images' => $files,
                    'source' => 'https://www.mojadm.sk' . ($t['self'] ?? ''),
                ];
            }
        }
        echo sprintf("%-22s %-24s %3d produktov\n", $catSlug, $subSlug, $n);
    }
}
file_put_contents("$root/database/products_dm.json", json_encode($products, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo "Hotovo: " . count($products) . " produktov -> database/products.json\n";
