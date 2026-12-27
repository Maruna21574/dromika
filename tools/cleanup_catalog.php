<?php
/**
 * Upratanie katalógu: jednotné značky, krajšie názvy, skrytie duplicít.
 * Použitie: php tools/cleanup_catalog.php [--apply]   (bez --apply len vypíše, čo by zmenil)
 */
if (PHP_SAPI !== 'cli') exit('CLI only');
define('ROOT', dirname(__DIR__));
require ROOT . '/app/Core/helpers.php'; require ROOT . '/app/Core/DB.php';
$apply = in_array('--apply', $argv, true);

// hlavná značka: kľúč = začiatok pôvodnej značky (malými písmenami), hodnota = jednotný zápis
$MASTER = [
  "l'oréal paris" => "L'Oréal Paris", 'garnier' => 'Garnier', 'nivea' => 'Nivea', 'pampers' => 'Pampers', 'philips avent' => 'Philips Avent', 'philips' => 'Philips',
  'gillette' => 'Gillette', 'dove' => 'Dove', 'frosch' => 'Frosch', 'weleda' => 'Weleda', 'sebamed' => 'Sebamed', 'mixa' => 'Mixa', 'kneipp' => 'Kneipp',
  'johnson' => "Johnson's", 'jar' => 'Jar', 'foxy' => 'Foxy', 'dixi' => 'Dixi', 'bic' => 'BIC', 'schwarzkopf gliss' => 'Gliss', 'gliss' => 'Gliss', 'glisskur' => 'Gliss',
  'schwarzkopf taft' => 'Taft', 'schwarzkopf' => 'Schwarzkopf', 'palette' => 'Palette', 'pantene' => 'Pantene', 'wilkinson' => 'Wilkinson Sword', 'yankee candle' => 'Yankee Candle',
  'kärcher' => 'Kärcher', 'borotalco' => 'Borotalco', 'bioderma' => 'Bioderma', 'corsodyl' => 'Corsodyl', 'curaprox' => 'Curaprox', 'sofin' => 'Sofin', 'mam' => 'MAM',
  'always' => 'Always', 'elmex' => 'Elmex', 'parodontax' => 'Parodontax', 'stabilo' => 'Stabilo', 'papermate' => 'Paper Mate', 'wc net' => 'WC Net', 'fino' => 'Fino',
  'savo' => 'Savo', 'sanytol' => 'Sanytol', 'lacalut' => 'Lacalut', 'lactacyd' => 'Lactacyd', 'air wick' => 'Air Wick', 'cillit bang' => 'Cillit Bang', 'sensodyne' => 'Sensodyne',
  'syoss' => 'Syoss', 'schauma' => 'Schauma', 'maped' => 'Maped', 'finish' => 'Finish', 'avène' => 'Avène', 'o.b.' => 'o.b.', 'uni' => 'uni', 'essence' => 'essence', 'ziaja' => 'Ziaja',
];
uksort($MASTER, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
function master(string $b, array $M): string {
  $l = mb_strtolower(trim($b));
  foreach ($M as $k => $v) if ($l === $k || str_starts_with($l, $k . ' ') || str_starts_with($l, $k . '´') || str_starts_with($l, $k . "'")) return $v;
  return trim($b);
}
/** slovo celé VEĽKÝMI (aspoň 4 písmená) → Prvé veľké, zvyšok malé; skratky (HP, BIC, UHU, XXL) nechá. */
function soften(string $s): string {
  return preg_replace_callback('~\b(\p{Lu}[\p{Lu}\'’]{2,})\b~u', function ($m) {
    $w = $m[1];
    if (in_array($w, ['XXL', 'JUMBO', 'MAXI', 'MEGA', 'PLUS', 'PRO-V', 'UHU', 'DUO'], true)) return $w;
    return mb_convert_case(mb_strtolower($w), MB_CASE_TITLE);
  }, $s);
}
function tidy(string $n): string {
  $n = html_entity_decode($n, ENT_QUOTES | ENT_HTML5, 'UTF-8');
  $n = preg_replace('~(\d)\s?(ml|l|L|kg|g|ks|m)\b~u', '$1 $2', $n);
  $n = preg_replace('~(\d) L\b~u', '$1 l', $n);
  $n = preg_replace('~\b(ml|ks|g|kg|l)\s+\1\b~u', '$1', $n);
  $n = preg_replace('~\s+,~u', ',', $n);
  $n = preg_replace('~\s{2,}~u', ' ', $n);
  return preg_replace('~^[\s\-–,]+|[\s\-–,]+$~u', '', $n);
}

$rows = DB::all('SELECT id, name, brand, description, source_url, is_active, price FROM products');
$chB = $chN = 0; $examples = [];
$new = [];
foreach ($rows as $r) {
  $oldB = $r['brand']; $nb = master($oldB, $MASTER);
  $name = $r['name'];
  // začiatok názvu = pôvodná značka (bez ohľadu na veľkosť) → jednotný zápis + zmiernené VEĽKÉ slová
  $lb = mb_strtolower($oldB);
  if ($oldB !== '' && mb_strtolower(mb_substr($name, 0, mb_strlen($oldB))) === $lb) {
    $rest = mb_substr($name, mb_strlen($oldB));
    $line = trim(mb_substr($oldB, mb_strlen($nb)));               // napr. „ELSEVE“ z „L'ORÉAL PARiS ELSEVE“
    if (mb_strtolower(mb_substr($oldB, 0, mb_strlen($nb))) !== mb_strtolower($nb)) $line = '';
    $name = $nb . ($line !== '' ? ' ' . soften($line) : '') . $rest;
  } elseif ($nb !== '' && mb_strtolower(mb_substr($name, 0, mb_strlen($nb))) === mb_strtolower($nb) && mb_substr($name, 0, mb_strlen($nb)) !== $nb) {
    $name = $nb . mb_substr($name, mb_strlen($nb));
  }
  $name = tidy($name);
  if ($nb !== $oldB) $chB++;
  if ($name !== $r['name']) { $chN++; if (preg_match("~ORÉAL|^JAR|GARNIER|NIVEA|PHILIPS|PAMPERS~u", $r["name"]) && count($examples) < 30) $examples[] = $r['name'] . '  →  ' . $name; }
  $new[$r['id']] = ['brand' => $nb, 'name' => $name];
}
echo "Značky: zmenených $chB produktov. Názvy: zmenených $chN.\n";
foreach ($examples as $e) echo "  $e\n";
$before = count(array_unique(array_map(fn($r) => $r['brand'], $rows)));
$after = count(array_unique(array_column($new, 'brand')));
echo "Počet značiek: $before → $after\n";

// duplicity: rovnaký normalizovaný názov
$key = function (string $n) { $n = mb_strtolower(@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $n)); $n = preg_replace('~(\d),(\d)~', '$1.$2', $n); return preg_replace('~[^a-z0-9.]+~', '', $n); };
$groups = [];
foreach ($rows as $r) if ($r['is_active']) $groups[$key($new[$r['id']]['name'])][] = $r;
$dupHide = [];
foreach ($groups as $g) if (count($g) > 1) {
  usort($g, fn($a, $b) => [str_contains($b['source_url'], 'magano'), mb_strlen((string)$b['description'])] <=> [str_contains($a['source_url'], 'magano'), mb_strlen((string)$a['description'])]);
  foreach (array_slice($g, 1) as $d) $dupHide[] = $d['id'];
  if (count($dupHide) <= 12) echo "  duplicita: " . $new[$g[0]['id']]['name'] . ' (' . count($g) . "×)\n";
}
echo "Duplicít na skrytie: " . count($dupHide) . "\n";

if ($apply) {
  DB::transaction(function () use ($new, $dupHide) {
    foreach ($new as $id => $v) DB::update('products', $v, 'id = ?', [$id]);
    foreach ($dupHide as $id) DB::update('products', ['is_active' => 0], 'id = ?', [$id]);
  });
  echo "Zmeny uložené.\n";
} else echo "(skúšobný beh – nič sa nezmenilo; spustite s --apply)\n";
