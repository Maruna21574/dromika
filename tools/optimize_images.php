<?php
/**
 * Zmenší fotky produktov na max. 800 × 800 px a uloží ich ako WebP (kvalita 80). Aktualizuje názvy súborov v databáze.
 * Nepoužívané súbory presunie do storage/unused-images (nezmaže ich).
 * Použitie: php tools/optimize_images.php
 */
if (PHP_SAPI !== 'cli') exit('CLI only');
define('ROOT', dirname(__DIR__));
require ROOT . '/app/Core/helpers.php'; require ROOT . '/app/Core/DB.php';
$dir = ROOT . '/uploads/products'; $MAX = 800;
$before = 0; foreach (glob("$dir/*") as $f) $before += filesize($f);

function load(string $f) {
  $t = @getimagesize($f); if (!$t) return null;
  return match ($t[2]) { IMAGETYPE_JPEG => @imagecreatefromjpeg($f), IMAGETYPE_PNG => @imagecreatefrompng($f), IMAGETYPE_WEBP => @imagecreatefromwebp($f), IMAGETYPE_GIF => @imagecreatefromgif($f), default => null };
}
$done = []; $conv = 0; $fail = 0;
$convert = function (string $file) use ($dir, $MAX, &$done, &$conv, &$fail): ?string {
  if (isset($done[$file])) return $done[$file];
  $src = "$dir/$file";
  if (!is_file($src)) return $done[$file] = null;
  $base = preg_replace('~\.[a-z0-9]+$~i', '', $file); $dst = "$base.webp";
  $info = @getimagesize($src);
  if ($info && $info[2] === IMAGETYPE_WEBP && $info[0] <= $MAX && $info[1] <= $MAX) return $done[$file] = $file; // už je v poriadku
  $im = load($src); if (!$im) { $fail++; return $done[$file] = $file; }
  $w = imagesx($im); $h = imagesy($im); $k = min(1, $MAX / max($w, $h));
  $nw = max(1, (int)round($w * $k)); $nh = max(1, (int)round($h * $k));
  $out = imagecreatetruecolor($nw, $nh);
  imagealphablending($out, false); imagesavealpha($out, true);
  imagefill($out, 0, 0, imagecolorallocatealpha($out, 255, 255, 255, 127));
  imagecopyresampled($out, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
  $tmp = "$dir/.$dst.tmp";
  if (!imagewebp($out, $tmp, 80)) { $fail++; @unlink($tmp); return $done[$file] = $file; }
  rename($tmp, "$dir/$dst");
  if ($dst !== $file) @unlink($src);
  $conv++;
  return $done[$file] = $dst;
};

$rows = DB::all('SELECT id, image, images FROM products');
foreach ($rows as $i => $r) {
  $imgs = json_decode((string)$r['images'], true) ?: [];
  $newImgs = array_values(array_filter(array_map(fn($f) => $convert($f), $imgs)));
  $newMain = $r['image'] !== '' ? ($convert($r['image']) ?? ($newImgs[0] ?? '')) : ($newImgs[0] ?? '');
  if ($newMain !== $r['image'] || $newImgs !== $imgs) DB::update('products', ['image' => $newMain, 'images' => json_encode($newImgs)], 'id = ?', [$r['id']]);
  if (($i + 1) % 300 === 0) echo ($i + 1), " / ", count($rows), " produktov\n";
}
// nepoužívané súbory → storage/unused-images
$used = [];
foreach (DB::all('SELECT image, images FROM products') as $r) { $used[$r['image']] = 1; foreach (json_decode((string)$r['images'], true) ?: [] as $f) $used[$f] = 1; }
@mkdir(ROOT . '/storage/unused-images', 0775, true); $moved = 0;
foreach (glob("$dir/*") as $f) { $b = basename($f); if (!isset($used[$b])) { rename($f, ROOT . "/storage/unused-images/$b"); $moved++; } }
$after = 0; foreach (glob("$dir/*") as $f) $after += filesize($f);
printf("Prevedených: %d, chýb: %d, presunutých nepoužívaných: %d\nVeľkosť: %.0f MB → %.0f MB\n", $conv, $fail, $moved, $before / 1048576, $after / 1048576);
