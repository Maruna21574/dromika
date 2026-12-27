<?php
// Obrázky pre zdieľanie (Open Graph): orezanie bieleho pozadia produktovej fotky
final class OgImage
{
    /** Vráti produkt na priehľadnom pozadí orezaný na okraje, alebo null, ak sa nedá čisto vyrezať. */
    public static function cutout(string $file, int $t = 250): ?\GdImage
    {
        $src = @imagecreatefromstring((string)@file_get_contents($file));
        if (!$src) return null;
        $w = imagesx($src); $h = imagesy($src);
        if ($w < 120 || $h < 120 || $w * $h > 4000000) return null;
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, 0xFFFFFF);
        imagecopy($im, $src, 0, 0, 0, 0, $w, $h);
        $n = $w * $h;
        $min = str_repeat("\0", $n);
        for ($y = 0; $y < $h; $y++) for ($x = 0; $x < $w; $x++) {
            $c = imagecolorat($im, $x, $y);
            $min[$y * $w + $x] = chr(min(($c >> 16) & 255, ($c >> 8) & 255, $c & 255));
        }
        // 0 = produkt, 1 = pozadie (záplava od okrajov)
        $bg = str_repeat("\0", $n); $stack = [];
        $push = function (int $i) use (&$bg, &$stack, $min, $t) { if ($bg[$i] === "\0" && ord($min[$i]) >= $t) { $bg[$i] = "\1"; $stack[] = $i; } };
        for ($x = 0; $x < $w; $x++) { $push($x); $push($n - $w + $x); }
        for ($y = 0; $y < $h; $y++) { $push($y * $w); $push($y * $w + $w - 1); }
        while ($stack) {
            $i = array_pop($stack); $x = $i % $w;
            if ($x > 0) $push($i - 1);
            if ($x < $w - 1) $push($i + 1);
            if ($i >= $w) $push($i - $w);
            if ($i < $n - $w) $push($i + $w);
        }
        // svetlý lem po obvode preč (2 prechody)
        $near = [-1, 1, -$w, $w];
        for ($pass = 0; $pass < 2; $pass++) {
            $rm = [];
            for ($i = $w; $i < $n - $w; $i++) {
                if ($bg[$i] === "\1" || ord($min[$i]) < 232) continue;
                foreach ($near as $d) if ($bg[$i + $d] === "\1") { $rm[] = $i; break; }
            }
            foreach ($rm as $i) $bg[$i] = "\1";
        }
        // zahodiť drobné ostrovčeky a tenké čiary zo zdrojovej fotky
        $seen = $bg; $parts = []; $best = 0;
        for ($s = 0; $s < $n; $s++) {
            if ($seen[$s] !== "\0") continue;
            $seen[$s] = "\1"; $q = [$s]; $px = [];
            while ($q) {
                $i = array_pop($q); $px[] = $i; $x = $i % $w;
                foreach ([$x > 0 ? $i - 1 : -1, $x < $w - 1 ? $i + 1 : -1, $i - $w, $i + $w] as $j)
                    if ($j >= 0 && $j < $n && $seen[$j] === "\0") { $seen[$j] = "\1"; $q[] = $j; }
            }
            if (count($px) > 800) $parts[] = $px; else foreach ($px as $i) $bg[$i] = "\1";
            $best = max($best, count($px));
        }
        $x0 = $w; $y0 = $h; $x1 = -1; $y1 = -1;
        foreach ($parts as $px) {
            $xs = array_map(fn($i) => $i % $w, $px); $pw = max($xs) - min($xs) + 1;
            if (count($px) < $best * 0.06 || $pw < 14) { foreach ($px as $i) $bg[$i] = "\1"; continue; }
            $x0 = min($x0, min($xs)); $x1 = max($x1, max($xs));
            $y0 = min($y0, intdiv(min($px), $w)); $y1 = max($y1, intdiv(max($px), $w));
        }
        if ($x1 - $x0 < 60 || $y1 - $y0 < 100) return null;

        // ak záplava „vyhrýzla“ biely produkt, riadky majú diery – taký výrez nepoužiť
        $op = 0; $span = 0;
        for ($y = $y0; $y <= $y1; $y++) {
            $l = -1; $r = -1; $c = 0;
            for ($x = $x0; $x <= $x1; $x++) if ($bg[$y * $w + $x] === "\0") { if ($l < 0) $l = $x; $r = $x; $c++; }
            if ($l >= 0) { $op += $c; $span += $r - $l + 1; }
        }
        if ($op / max(1, $span) < 0.86) return null;

        $cw = $x1 - $x0 + 1; $ch = $y1 - $y0 + 1;
        $out = imagecreatetruecolor($cw, $ch);
        imagealphablending($out, false); imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        for ($y = $y0; $y <= $y1; $y++) for ($x = $x0; $x <= $x1; $x++) {
            $i = $y * $w + $x;
            if ($bg[$i] === "\1") continue;
            // vyhladený okraj: priehľadnosť podľa počtu susedov z pozadia
            $k = 0;
            for ($dy = -1; $dy <= 1; $dy++) for ($dx = -1; $dx <= 1; $dx++)
                if ($x + $dx < 0 || $x + $dx >= $w || $y + $dy < 0 || $y + $dy >= $h || $bg[$i + $dy * $w + $dx] === "\1") $k++;
            imagesetpixel($out, $x - $x0, $y - $y0, imagecolorat($im, $x, $y) | (min(115, $k * 22) << 24));
        }
        return $out;
    }
}
