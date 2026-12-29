<?php
function config(?string $key = null, $default = null)
{
    static $cfg = null;
    $cfg ??= require ROOT . '/config/config.php';
    if ($key === null) return $cfg;
    $v = $cfg;
    foreach (explode('.', $key) as $k) { if (!is_array($v) || !array_key_exists($k, $v)) return $default; $v = $v[$k]; }
    return $v;
}
function is_dev(): bool { return config('env') === 'dev'; }

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $p = '/'): string { return $p === '' ? '/' : $p; }
function abs_url(string $p = '/'): string { return rtrim(config('base_url'), '/') . $p; }
function asset(string $p): string { $f = ROOT . '/assets/' . $p; return '/assets/' . $p . (is_file($f) ? '?v=' . filemtime($f) : ''); }
/** Údaj pod názvom na karte: cena za jednotku; samotné balenie len vtedy, ak ho neobsahuje názov. */
function unit_label(?string $info, string $name): string
{
    $info = trim((string)$info);
    if (preg_match('/\(([^()]*\bza\b[^()]*)\)\s*$/u', $info, $m)) return $m[1];
    $norm = fn(string $v) => mb_strtolower(preg_replace('/[\s\x{00A0}\x{202F}]+/u', '', $v));
    return $info === '' || str_contains($norm($name), $norm($info)) ? '' : $info;
}
function money($n, bool $sign = true): string { return number_format((float)$n, 2, ',', "\u{202F}") . ($sign ? "\u{00A0}€" : ''); }
function num($n): string { return number_format((int)$n, 0, ',', "\u{202F}"); }
function dt($s, string $f = 'd.m.Y H:i'): string { return $s ? date($f, strtotime($s)) : '—'; }
function d($s): string { return dt($s, 'd.m.Y'); }
function cents($v): int { return (int)round(((float)$v) * 100); }

function slugify(string $s): string
{
    $s = mb_strtolower(trim($s), 'UTF-8');
    $s = strtr($s, ['á'=>'a','ä'=>'a','č'=>'c','ď'=>'d','é'=>'e','ě'=>'e','í'=>'i','ĺ'=>'l','ľ'=>'l','ň'=>'n','ó'=>'o','ô'=>'o','ö'=>'o','ŕ'=>'r','š'=>'s','ť'=>'t','ú'=>'u','ü'=>'u','ý'=>'y','ž'=>'z','ß'=>'ss','&'=>' a ']);
    $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    if ($t === false || $t === '') $t = $s;
    $t = preg_replace('/[^a-z0-9]+/', '-', strtolower($t));
    return trim($t, '-') ?: 'polozka';
}

function redirect(string $to, int $code = 302): never { header('Location: ' . $to, true, $code); exit; }
function is_post(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }
function is_ajax(): bool { return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'; }
function json_out($data, int $code = 200): never { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }
function input(string $k, $d = '') { $v = $_POST[$k] ?? $_GET[$k] ?? $d; return is_string($v) ? trim($v) : $v; }
function client_ip(): string { return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'; }

// ---- Session, flash, CSRF -------------------------------------------------
function flash(string $type, string $msg): void { $_SESSION['_flash'][] = [$type, $msg]; }
function flashes(): array { $f = $_SESSION['_flash'] ?? []; unset($_SESSION['_flash']); return $f; }
function csrf_token(): string { return $_SESSION['_csrf'] ??= bin2hex(random_bytes(24)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        if (is_ajax()) json_out(['ok' => false, 'error' => 'Platnosť relácie vypršala. Obnovte stránku.'], 419);
        http_response_code(419);
        View::render('pages/error', ['code' => 419, 'title' => 'Platnosť relácie vypršala', 'msg' => 'Obnovte stránku a skúste to znova.']);
        exit;
    }
}
function old(string $k, $d = '') { return $_SESSION['_old'][$k] ?? $d; }
function keep_old(array $d): void { unset($d['password'], $d['password2'], $d['_csrf']); $_SESSION['_old'] = $d; }
function clear_old(): void { unset($_SESSION['_old']); }

// ---- Nastavenia (tabuľka settings s predvolenými hodnotami) -------------------
const SOCIAL_FACEBOOK = 'https://www.facebook.com/profile.php?id=61597859203048';
const SOCIAL_INSTAGRAM = 'https://www.instagram.com/dromika.sk/';

function settings_defaults(): array
{
    return [
        'company_name' => 'Katarína Marunová', 'company_street' => 'Riečiny 1960/43', 'company_city' => 'Martin', 'company_zip' => '036 01',
        'shop_street' => 'Námestie protifašistických bojovníkov 1706/4', 'shop_city' => 'Martin', 'shop_zip' => '036 01',
        'company_ico' => '47095211', 'company_dic' => '1048256154', 'company_icdph' => 'SK1048256154',
        'company_register' => 'fyzická osoba – podnikateľ (živnostník), SK NACE 47190',
        'company_iban' => 'SK00 0000 0000 0000 0000 0000', 'company_bank' => 'Banka, a.s.',
        'company_email' => 'info@dromika.sk', 'orders_email' => 'objednavky@dromika.sk', 'company_phone' => '+421 908 347 969',
        'shop_open_hours' => 'Denne 7:00–22:00',
        'points_per_euro' => '1', 'welcome_points' => '50', 'free_shipping_from' => '49',
        'packeta_api_key' => '', 'packeta_api_password' => '', 'packeta_sender' => '', 'packeta_weight' => '1', 'mapy_api_key' => '', 'social_facebook' => SOCIAL_FACEBOOK, 'social_instagram' => SOCIAL_INSTAGRAM, 'ship_courier' => '3.90', 'ship_packeta' => '2.90', 'ship_zilina' => '3.50', 'cod_fee' => '0',
        'pay_gopay' => '0', 'pay_stripe' => '0', 'stripe_publishable_key' => '', 'stripe_secret_key' => '', 'stripe_webhook_secret' => '',
        'gsc_verification' => '', 'bing_verification' => '', 'ga4_id' => '', 'invoice_due_days' => '14', 'default_vat' => '23',
    ];
}
function setting(string $key, $default = null)
{
    static $cache = null;
    if ($cache === null) {
        $cache = settings_defaults();
        try { foreach (DB::all('SELECT `key`,`value` FROM settings') as $r) $cache[$r['key']] = $r['value']; } catch (Throwable $e) {}
    }
    return $cache[$key] ?? $default;
}
function set_setting(string $key, string $value): void
{
    DB::exec('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)', [$key, $value]);
}

// ---- Obrázky produktov -----------------------------------------------------------
function product_img(?string $file): string
{
    return $file && is_file(ROOT . '/uploads/products/' . $file) ? '/uploads/products/' . rawurlencode($file) : asset('img/placeholder.svg');
}

// Obrázok pre zdieľanie (Open Graph) podľa adresy stránky; súbory sú v assets/img/og/
function og_image(): string
{
    $path = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
    $key = $path === '' ? 'home' : preg_replace(['#^kategoria/#', '#^pre-podniky/#', '#^pre-podniky$#'], ['kat-', 'b2b-', 'b2b'], $path);
    if (!preg_match('/^[a-z0-9-]+$/', $key) || !is_file(ROOT . "/assets/img/og/$key.jpg")) $key = 'default';
    return abs_url(asset("img/og/$key.jpg"));
}

function ean_valid(string $ean): bool
{
    if (!preg_match('/^\d{8}$|^\d{12,14}$/', $ean)) return false;
    $digits = array_map('intval', str_split($ean));
    $check = array_pop($digits);
    $sum = 0; $rev = array_reverse($digits);
    foreach ($rev as $i => $d) $sum += $d * ($i % 2 === 0 ? 3 : 1);
    return ((10 - $sum % 10) % 10) === $check;
}

function pagination(int $total, int $page, int $per): array
{
    $pages = max(1, (int)ceil($total / $per));
    return ['total' => $total, 'page' => min(max(1, $page), $pages), 'pages' => $pages, 'per' => $per];
}
function qs(array $override = [], array $drop = []): string
{
    $q = array_merge($_GET, $override);
    foreach ($drop as $d) unset($q[$d]);
    foreach ($q as $k => $v) if ($v === '' || $v === null || $v === []) unset($q[$k]);
    return $q ? '?' . http_build_query($q) : '';
}

const ORDER_STATUS = [
    'pending' => 'Prijatá', 'processing' => 'Spracováva sa', 'shipped' => 'Odoslaná',
    'completed' => 'Dokončená', 'cancelled' => 'Zrušená',
];
const PAY_STATUS = ['unpaid' => 'Nezaplatená', 'paid' => 'Zaplatená', 'failed' => 'Platba zlyhala', 'refunded' => 'Vrátená'];
function status_badge(string $s, string $kind = 'order'): string
{
    $labels = $kind === 'pay' ? PAY_STATUS : ORDER_STATUS;
    return '<span class="badge badge--' . e($s) . '">' . e($labels[$s] ?? $s) . '</span>';
}
/** Zisk produktu: [predajná bez DPH, zisk €, marža % z predaja, prirážka % z nákupu]. */
function profit_info(float $price, ?float $cost, float $vat = 23.0): ?array
{
    if ($cost === null || $cost <= 0) return null;
    $net = $price / (1 + $vat / 100); $profit = $net - $cost;
    return [round($net, 2), round($profit, 2), $net > 0 ? round($profit / $net * 100, 1) : 0, round($profit / $cost * 100, 1)];
}
/** Predajná cena s DPH z nákupnej ceny bez DPH a prirážky v %. */
function price_from_markup(float $cost, float $markup, float $vat = 23.0): float { return round($cost * (1 + $markup / 100) * (1 + $vat / 100), 2); }

/** Identifikácia predávajúceho (pre právne texty). */
function seller_line(): string
{
    $s = '<b>' . e(setting('company_name')) . '</b> (prevádzkovateľ internetového obchodu Dromika), miesto podnikania ' . e(setting('company_street')) . ', ' . e(setting('company_zip')) . ' ' . e(setting('company_city')) . ', IČO: ' . e(setting('company_ico')) . ', DIČ: ' . e(setting('company_dic'));
    if (setting('company_icdph')) $s .= ', IČ DPH: ' . e(setting('company_icdph'));
    if (setting('company_register')) $s .= ', ' . e(rtrim(setting('company_register'), '.'));
    $s .= '. Prevádzka: ' . e(setting('shop_street')) . ', ' . e(setting('shop_zip')) . ' ' . e(setting('shop_city'));
    return $s;
}
function vat_note(): string
{
    return setting('company_icdph') ? 'Všetky ceny sú uvedené v eurách vrátane dane z pridanej hodnoty (DPH).' : 'Všetky ceny sú uvedené v eurách ako konečné; predávajúci nie je platiteľom dane z pridanej hodnoty.';
}
const LEGAL_FROM = '6. decembra 2026';

/** Profilová fotka alebo iniciály. */
function avatar(array $u, int $size = 40): string
{
    $st = ' style="width:' . $size . 'px;height:' . $size . 'px;font-size:' . round($size * .38) . 'px"';
    if (!empty($u['avatar'])) return '<span class="avatar"' . $st . '><img src="/uploads/avatars/' . e($u['avatar']) . '" alt=""></span>';
    $ini = mb_strtoupper(mb_substr((string)($u['first_name'] ?? ''), 0, 1) . mb_substr((string)($u['last_name'] ?? ''), 0, 1)) ?: 'D';
    return '<span class="avatar"' . $st . '>' . e($ini) . '</span>';
}
function icon(string $name, int $size = 20): string
{
    static $svg = null;
    $svg ??= require ROOT . '/app/Core/icons.php';
    $p = $svg[$name] ?? '';
    return '<svg class="i" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** Popis produktu: krátke úvodné riadky = odrážky, dlhšie riadky = odseky. */
function render_description(?string $text): string
{
    $lines = lines_list($text);
    if (!$lines) return '';
    $bul = []; $i = 0;
    while ($i < count($lines) - 1 && mb_strlen($lines[$i]) <= 110) { $bul[] = $lines[$i]; $i++; }
    $html = '';
    if ($bul) $html .= '<ul class="checks">' . implode('', array_map(fn($l) => '<li>' . icon('check', 18) . '<span>' . e($l) . '</span></li>', $bul)) . '</ul>';
    foreach (array_slice($lines, $i) as $l) $html .= '<p>' . e($l) . '</p>';
    return $html;
}
function lines_list(?string $text): array { return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string)$text)), fn($l) => $l !== '')); }

/** Odhad dodania: objednávka do 14:00 sa expeduje ten istý pracovný deň, doručenie +1 až +3 pracovné dni. */
function delivery_estimate(): string
{
    $days = ['Ne', 'Po', 'Ut', 'St', 'Št', 'Pi', 'So'];
    $add = function (\DateTime $d, int $n) { while ($n > 0) { $d->modify('+1 day'); if ((int)$d->format('N') < 6) $n--; } return $d; };
    $start = new \DateTime();
    if ((int)$start->format('N') >= 6 || (int)$start->format('G') >= 14) $add($start, 1);
    while ((int)$start->format('N') >= 6) $start->modify('+1 day');
    $a = $add(clone $start, 1); $b = $add(clone $start, 3);
    $f = fn(\DateTime $d) => $days[(int)$d->format('w')] . ' ' . $d->format('j. n.');
    return $f($a) . ' – ' . $f($b);
}

/** Rozloženie názvu produktu: typ (kľúč skupiny), veľkosť balenia a názov varianty (vôňa / druh). */
function product_parse(string $name, string $brand): array
{
    $n = trim(preg_replace('/^' . preg_quote($brand, '/') . '\s+/iu', '', $name));
    $n = trim(preg_replace('/\([^)]*\)/u', ' ', $n)); // zátvorky, napr. (Fairy)
    $a = ' ' . strtr(mb_strtolower($n), ['á'=>'a','ä'=>'a','č'=>'c','ď'=>'d','é'=>'e','í'=>'i','ĺ'=>'l','ľ'=>'l','ň'=>'n','ó'=>'o','ô'=>'o','ŕ'=>'r','š'=>'s','ť'=>'t','ú'=>'u','ý'=>'y','ž'=>'z']) . ' ';
    $types = ['saponat|na riad' => 'saponat', 'kapsul|tablet|discs|caps |pods|power bars' => 'kapsule', 'prac\w* gel|gel na pranie' => 'pracigel', 'prac\w* prasok' => 'pracprasok',
        'deospray|deo spray|dezodorant v spreji' => 'deospray', 'roll-?on|guľôčk' => 'rollon', ' stick|deostick|tuh' => 'stick', 'sprchov\w* gel' => 'sprchgel', 'sampon' => 'sampon', 'kondicion' => 'kondicioner',
        'zubn\w* kefk' => 'kefka', 'zubn\w* past' => 'pasta', 'ustn\w* vod' => 'ustnavoda', 'telov\w* mliek' => 'telmlieko', 'mydlo|mydla' => 'mydlo', 'avivaz' => 'avivaz', 'vlozk' => 'vlozky', 'tampon' => 'tampony',
        'pena na holenie|pena' => 'pena', 'gel na holenie' => 'gelholenie', 'po holeni' => 'poholeni', 'odmastuj' => 'odmastovac', 'wc ' => 'wc', 'na okn' => 'okna', 'cistic|cistiaci' => 'cistic', 'dezinfek' => 'dezinfekcia', 'odstranovac' => 'odstranovac', 'utierk|obrusk' => 'utierky', 'plienk' => 'plienky'];
    $key = ''; $typeRe = '';
    foreach ($types as $re => $k) if (preg_match('~' . $re . '~u', $a)) { $key = $k; $typeRe = $re; break; }
    if ($key !== '') { if (strpos($a, 'damsk') !== false) $key .= '-d'; elseif (strpos($a, 'pansk') !== false) $key .= '-p'; elseif (strpos($a, 'detsk') !== false) $key .= '-k'; }
    // veľkosť balenia
    $size = ''; $sizeVal = 0.0;
    if (preg_match('/(\d[\d.,\s]*?)\s?(ml|l|g|kg|ks|pd)\b/iu', $n, $m)) {
        $num = (float)str_replace([' ', ','], ['', '.'], $m[1]); $u = mb_strtolower($m[2]);
        $size = rtrim(rtrim(number_format($num, 2, ',', ' '), '0'), ',') . ' ' . ($u === 'pd' ? 'PD' : $u);
        $sizeVal = $num * ['ml' => 1, 'l' => 1000, 'g' => 1, 'kg' => 1000, 'ks' => 1, 'pd' => 1][$u];
    }
    // názov varianty = zvyšok názvu bez veľkostí a typových slov
    $v = preg_replace('/\b(na\s+)?\d[\d.,\s]*\s?(ml|l|g|kg|ks|pd|pracích dávok|praní|dávok)\b/iu', ' ', $n);
    $v = preg_replace('/\b(saponát|saponat|na riad|kapsule|kapsuly|tablety|gélové|gelove|prací|praci|gél|gel|prášok|prasok|deospray|roll-on|stick|dámsky|dámska|pánsky|pánska|do umývačky|riadu|zubná|kefka|na pranie|ústna voda|ústnu vodu|zubná pasta|sprchový gél|šampón|kondicionér|telové mlieko|mydlo|aviváž|vložky|tampóny|pena na holenie|gél na holenie|voda po holení|čistič|dezinfekcia|-|–)\b/iu', ' ', $v);
    $v = trim(preg_replace('/\s+/u', ' ', trim($v, " -–,")));
    return ['key' => $key, 'size' => $size, 'sizeVal' => $sizeVal, 'variant' => $v !== '' ? $v : 'Základná'];
}

/**
 * Varianty produktu: produkty rovnakej značky a typu, ktoré sa líšia veľkosťou balenia a/alebo vôňou.
 * $rows = produkty rovnakej značky a kategórie. Vráti ['variants' => [...], 'sizes' => [...], 'current' => [...]] alebo null.
 */
function product_variants(array $cur, array $rows): ?array
{
    $c = product_parse($cur['name'], (string)$cur['brand']);
    if ($c['key'] === '') return null;
    $items = [];
    foreach ($rows as $r) {
        $p = product_parse($r['name'], (string)$cur['brand']);
        if ($p['key'] !== $c['key']) continue;
        $items[] = $p + ['id' => (int)$r['id'], 'slug' => $r['slug'], 'price' => (float)$r['price'], 'stock' => (int)$r['stock'], 'image' => $r['image']];
    }
    if (count($items) < 2) return null;
    $curItem = null; foreach ($items as $it) if ($it['id'] === (int)$cur['id']) $curItem = $it;
    if (!$curItem) return null;
    // veľkosti pre aktuálnu variantu
    $sizes = array_values(array_filter($items, fn($i) => $i['variant'] === $curItem['variant'] && $i['size'] !== ''));
    usort($sizes, fn($a, $b) => $a['sizeVal'] <=> $b['sizeVal']);
    // varianty (vône) – pre každú preferuj rovnakú veľkosť, inak najbližšiu
    $names = []; foreach ($items as $it) $names[$it['variant']] = 1;
    $variants = [];
    foreach (array_keys($names) as $v) {
        $cands = array_values(array_filter($items, fn($i) => $i['variant'] === $v));
        usort($cands, fn($a, $b) => (($a['size'] === $curItem['size']) ? 0 : 1) <=> (($b['size'] === $curItem['size']) ? 0 : 1) ?: abs($a['sizeVal'] - $curItem['sizeVal']) <=> abs($b['sizeVal'] - $curItem['sizeVal']));
        $variants[] = ['label' => $v, 'slug' => $cands[0]['slug'], 'image' => $cands[0]['image'], 'on' => $v === $curItem['variant'], 'stock' => $cands[0]['stock']];
    }
    usort($variants, fn($a, $b) => strcmp($a['label'], $b['label']));
    return ['current' => $curItem,
        'sizes' => count($sizes) > 1 ? array_map(fn($s) => ['label' => $s['size'], 'slug' => $s['slug'], 'price' => $s['price'], 'on' => $s['id'] === $curItem['id'], 'stock' => $s['stock']], $sizes) : [],
        'variants' => count($variants) > 1 ? $variants : []];
}
/** Logá platobných metód (SVG v assets/img/pay). */
function pay_logos(?array $which = null, string $cls = 'pay-logos'): string
{
    $which ??= [...Pricing::gateways(), 'visa', 'mastercard', 'applepay', 'googlepay'];
    $names = ['stripe' => 'Stripe', 'gopay' => 'GoPay', 'visa' => 'Visa', 'mastercard' => 'Mastercard', 'applepay' => 'Apple Pay', 'googlepay' => 'Google Pay', 'packeta' => 'Zásielkovňa'];
    $h = '<div class="' . $cls . '">';
    foreach ($which as $k) $h .= '<img src="' . asset('img/pay/' . $k . '.svg') . '" alt="' . e($names[$k]) . '" width="48" height="30" loading="lazy">';
    return $h . '</div>';
}

/** Priemer a počet schválených hodnotení produktu (načíta sa raz pre všetky). */
function rating_of(int $productId): ?array
{
    static $map = null;
    $map ??= array_column(DB::all("SELECT product_id, AVG(rating) avg, COUNT(*) n FROM reviews WHERE status = 'approved' GROUP BY product_id"), null, 'product_id');
    return isset($map[$productId]) ? ['avg' => round((float)$map[$productId]['avg'], 1), 'n' => (int)$map[$productId]['n']] : null;
}
function stars(float $r): string { return '<span class="stars" style="--r:' . $r . '" aria-hidden="true">★★★★★</span>'; }
