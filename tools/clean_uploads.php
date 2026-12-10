<?php
/**
 * Zmaže z uploads/products fotky, ktoré nepoužíva žiadny produkt v databáze (CLI).
 *   php tools/clean_uploads.php           – len vypíše, čo by zmazal
 *   php tools/clean_uploads.php --delete  – naozaj zmaže
 */
if (PHP_SAPI !== 'cli') exit('CLI only');
define('ROOT', dirname(__DIR__));
require ROOT . '/app/Core/helpers.php';
require ROOT . '/app/Core/DB.php';

$used = [];
foreach (DB::all('SELECT image, images FROM products') as $p) {
    if ($p['image'] !== '') $used[$p['image']] = true;
    foreach ((array)json_decode((string)$p['images'], true) as $f) if (is_string($f) && $f !== '') $used[$f] = true;
}
$dir = ROOT . '/uploads/products';
$del = isset(getopt('', ['delete'])['delete']);
$n = 0; $bytes = 0; $total = 0;
foreach (scandir($dir) as $f) {
    if ($f[0] === '.' || !is_file("$dir/$f")) continue;
    $total++;
    if (isset($used[$f])) continue;
    $n++; $bytes += filesize("$dir/$f");
    if ($del) unlink("$dir/$f");
}
printf("Fotiek spolu: %d, používaných: %d, %s: %d (%.1f MB)\n", $total, $total - $n, $del ? 'zmazaných' : 'na zmazanie', $n, $bytes / 1048576);
if (!$del && $n) echo "Na zmazanie spustite: php tools/clean_uploads.php --delete\n";
