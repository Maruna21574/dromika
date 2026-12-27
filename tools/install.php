<?php
/**
 * Inštalácia / reset databázy Dromika (CLI).
 *   php tools/install.php [--fresh] [--admin=email] [--password=heslo] [--demo]
 * --fresh  zmaže existujúce tabuľky
 * --demo   vytvorí testovacieho zákazníka demo@dromika.sk
 */
if (PHP_SAPI !== 'cli') exit('CLI only');
define('ROOT', dirname(__DIR__));
require ROOT . '/app/Core/helpers.php';
require ROOT . '/app/Core/DB.php';
$o = getopt('', ['fresh', 'admin::', 'password::', 'demo']);
$c = config('db');
$pdo = new PDO("mysql:host={$c['host']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$c['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

if (isset($o['fresh'])) {
    $pdo->exec("USE `{$c['name']}`; SET FOREIGN_KEY_CHECKS = 0");
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) $pdo->exec("DROP TABLE `$t`");
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
}
$pdo->exec("USE `{$c['name']}`");
$pdo->exec(file_get_contents(ROOT . '/database/schema.sql'));
echo "Schéma vytvorené.\n";

// Kategórie
$map = require ROOT . '/tools/catalog_map.php';
$i = 0; $catId = [];
foreach ($map as $slug => [$name, $icon, $subs]) {
    DB::exec('INSERT IGNORE INTO categories (slug, name, icon, sort_order) VALUES (?,?,?,?)', [$slug, $name, $icon, ++$i * 10]);
    $pid = (int)DB::val('SELECT id FROM categories WHERE slug = ?', [$slug]);
    $j = 0;
    foreach ($subs as $sslug => [$sname]) {
        DB::exec('INSERT IGNORE INTO categories (parent_id, slug, name, sort_order) VALUES (?,?,?,?)', [$pid, $sslug, $sname, ++$j * 10]);
        $catId[$sslug] = (int)DB::val('SELECT id FROM categories WHERE slug = ?', [$sslug]);
    }
}
echo "Kategórie: " . count($catId) . " podkategórií.\n";

// Produkty
$n = 0; mt_srand(7); $all = [];
foreach (['products.json', 'products_office.json', 'products_lamitec.json', 'products_dm.json', 'products_baby.json', 'products_basics.json'] as $fn) if (is_file(ROOT . "/database/$fn")) foreach (json_decode(file_get_contents(ROOT . "/database/$fn"), true) ?: [] as $q) { $q['_retail'] = ($fn === 'products_dm.json'); $all[] = $q; }
if ($all) {
    foreach ($all as $k => $p) {
        if (!isset($catId[$p['category']]) || DB::val('SELECT id FROM products WHERE ean = ?', [$p['ean']])) continue;
        // fotky mohli byť prevedené do WebP (tools/optimize_images.php) – použijeme existujúci súbor
        $p['images'] = array_values(array_filter(array_map(function ($f) { if (is_file(ROOT . '/uploads/products/' . $f)) return $f; $w = preg_replace('~\.[a-z0-9]+$~i', '.webp', $f); return is_file(ROOT . '/uploads/products/' . $w) ? $w : null; }, $p['images'] ?? [])));
        if (empty($p['images'][0]) || !is_file(ROOT . '/uploads/products/' . $p['images'][0])) continue;
        $slug = slugify($p['name']); $s = $slug; $x = 2;
        while (DB::val('SELECT id FROM products WHERE slug = ?', [$s])) $s = $slug . '-' . $x++;
        // predajná cena = cena z webu zdroja (Magano / Activa / dm) bez prirážky; nákupnú cenu doplňte v administrácii
        $costNet = null;
        DB::insert('products', [
            'cost_price' => $costNet, 'ean' => $p['ean'], 'name' => $p['name'], 'slug' => $s, 'brand' => $p['brand'], 'category_id' => $catId[$p['category']],
            'unit_info' => $p['unit_info'], 'price' => $p['price'], 'vat_rate' => 23, 'stock' => mt_rand(0, 25) === 0 ? 0 : mt_rand(12, 120),
            'image' => $p['images'][0] ?? '', 'images' => json_encode($p['images']), 'is_featured' => ($k % 7 === 0 && $p['category'] !== 'papier' && !in_array($p['category'], ['zosity-bloky','pisacie-potreby','zakladace-archivacia','drobne-potreby','skolske-potreby'], true)) ? 1 : 0, 'source_url' => $p['source'],
            'sold_count' => mt_rand(0, 60),
            'description' => $p['description'] ?? null, 'ingredients' => $p['ingredients'] ?? null, 'storage' => $p['storage'] ?? null,
        ]);
        $n++;
    }
}
echo "Produkty: $n importovaných.\n";

// Odmeny (príklad – upraviteľné v administrácii)
if (!DB::val('SELECT COUNT(*) FROM rewards')) {
    foreach ([
        ['Doprava zdarma', 'Dopravu na ďalšiu objednávku vám doplatíme.', 'free_shipping', 0, 200],
        ['Zľava 5 € na nákup', 'Uplatnite pri ľubovoľnej objednávke.', 'fixed', 5, 300],
        ['Zľava 12 € na nákup', 'Uplatnite pri ľubovoľnej objednávke.', 'fixed', 12, 600],
        ['Zľava 10 % na nákup', 'Zľava z hodnoty tovaru.', 'percent', 10, 1000],
    ] as $k => [$nm, $ds, $t, $v, $pc]) DB::insert('rewards', ['name' => $nm, 'description' => $ds, 'type' => $t, 'value' => $v, 'points_cost' => $pc, 'sort_order' => $k]);
    $gift = DB::one("SELECT id, name FROM products WHERE is_active = 1 AND stock > 0 AND price BETWEEN 2 AND 5 ORDER BY sold_count DESC LIMIT 1");
    if ($gift) DB::insert('rewards', ['name' => 'Darček zadarmo', 'description' => 'Produkt ' . $gift['name'] . ' pridáme k objednávke zadarmo.', 'type' => 'free_product', 'value' => 0, 'product_id' => $gift['id'], 'points_cost' => 450, 'sort_order' => 9]);
    echo "Odmeny vytvorené.\n";
}

// Admin
$email = $o['admin'] ?? 'admin@dromika.sk';
$pw = $o['password'] ?? null;
if (!DB::val('SELECT id FROM users WHERE email = ?', [$email])) {
    $gen = $pw === null; $pw ??= substr(strtr(base64_encode(random_bytes(12)), '+/=', 'xyz'), 0, 12);
    DB::insert('users', ['email' => $email, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'first_name' => 'Správca', 'last_name' => 'Dromika', 'role' => 'admin']);
    echo "Admin účet: $email  heslo: $pw" . ($gen ? "  (zmeňte si ho!)" : '') . "\n";
} else echo "Admin $email už existuje.\n";

if (isset($o['demo']) && !DB::val("SELECT id FROM users WHERE email = 'demo@dromika.sk'")) {
    DB::insert('users', ['email' => 'demo@dromika.sk', 'password_hash' => password_hash('Demo1234!', PASSWORD_DEFAULT), 'first_name' => 'Ján', 'last_name' => 'Testovací', 'phone' => '+421900123456',
        'street' => 'Hlavná 12', 'city' => 'Bratislava', 'zip' => '81101', 'points' => 540, 'points_lifetime' => 540]);
    echo "Demo zákazník: demo@dromika.sk / Demo1234!\n";
}
passthru(PHP_BINARY . ' ' . escapeshellarg(__DIR__ . '/fill_descriptions.php'));
passthru(PHP_BINARY . ' ' . escapeshellarg(__DIR__ . '/cleanup_catalog.php') . ' --apply');
echo "Hotovo.\n";
