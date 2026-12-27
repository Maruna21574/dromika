<?php
final class ShopController extends Controller
{
    private const PER_PAGE = 24;
    private const SORTS = [
        'relevance' => ['Odporúčané', 'p.is_featured DESC, p.sold_count DESC, p.id DESC'],
        'popular'   => ['Najpredávanejšie', 'p.sold_count DESC, p.id DESC'],
        'price_asc' => ['Cena: od najnižšej', 'p.price ASC'],
        'price_desc'=> ['Cena: od najvyššej', 'p.price DESC'],
        'name'      => ['Názov A–Z', 'p.name ASC'],
        'new'       => ['Najnovšie', 'p.created_at DESC, p.id DESC'],
    ];

    // filtre odvodené z názvu produktu: kľúč => [popis, regulárny výraz]
    public const TAGS = [
        'feat' => [
            'sensitive' => ['Pre citlivú pokožku', 'sensitiv|citliv'],
            'eco'       => ['Eko a bio', '\\b(eco|eko|bio)\\b'],
            'antibac'   => ['Antibakteriálne', 'antibakter|antibac'],
            'big'       => ['Veľké balenie', '\\b(xxl|xxxl|mega|giga|maxi)\\b'],
            'kids'      => ['Pre deti', 'baby|detsk|\\bkids\\b'],
        ],
        'scent' => [
            'lavender' => ['Levanduľa', 'levandu|lavend'],
            'citrus'   => ['Citrusy', 'citr[oó]n|citrus|lemon|pomaran'],
            'aloe'     => ['Aloe vera', 'aloe'],
            'coconut'  => ['Kokos', 'kokos|coconut'],
            'flower'   => ['Kvetinová', 'kvet|orchide|blossom|flower'],
            'fresh'    => ['Svieža', 'fresh|svie[zž]'],
        ],
    ];

    public function home(): void
    {
        $base = 'SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.is_active = 1 AND p.stock > 0';
        $this->view('shop/home', [
            'title' => 'Dromika – drogéria online | Domov. Čistota. Starostlivosť.',
            'metaDesc' => 'Moderná online drogéria Dromika. Čistiace prostriedky, kozmetika, starostlivosť o telo a domácnosť. Rýchle doručenie a vernostný program.',
            'featured' => DB::all("$base AND p.is_featured = 1 ORDER BY p.sold_count DESC, p.id DESC LIMIT 8"),
            'sale' => DB::all("$base AND p.old_price IS NOT NULL AND p.old_price > p.price ORDER BY (p.old_price - p.price) / p.old_price DESC LIMIT 4"),
            'newest' => DB::all("$base ORDER BY p.created_at DESC, p.id DESC LIMIT 8"),
            'brands' => DB::all("SELECT brand, COUNT(*) n FROM products WHERE is_active = 1 AND brand <> '' GROUP BY brand ORDER BY n DESC LIMIT 12"),
            'rewards' => Loyalty::rewards(),
            'heroProducts' => DB::all("SELECT * FROM products WHERE is_active = 1 AND stock > 0 AND image <> '' ORDER BY is_featured DESC, sold_count DESC LIMIT 6"),
            'catImages' => DB::all("SELECT c.id, (SELECT p.image FROM products p WHERE p.is_active = 1 AND p.stock > 0 AND p.image <> '' AND (p.category_id = c.id OR p.category_id IN (SELECT id FROM categories WHERE parent_id = c.id)) ORDER BY p.is_featured DESC, p.sold_count DESC LIMIT 1) img FROM categories c WHERE c.parent_id IS NULL"),
        ]);
    }

    public function search(): void { $this->listing(['slug' => '']); }

    public function listing(array $p = []): void
    {
        $slug = $p['slug'] ?? '';
        $category = null; $catIds = [];
        if ($slug !== '') {
            $category = DB::one('SELECT * FROM categories WHERE slug = ? AND is_active = 1', [$slug]);
            if (!$category) { $this->notFound(); return; }
            $catIds = [$category['id']];
            if (!$category['parent_id']) foreach (DB::all('SELECT id FROM categories WHERE parent_id = ?', [$category['id']]) as $c) $catIds[] = $c['id'];
        }
        $q = trim((string)($_GET['q'] ?? ''));
        $brands = array_values(array_filter((array)($_GET['brand'] ?? []), 'is_string'));
        $min = isset($_GET['min']) && $_GET['min'] !== '' ? (float)str_replace(',', '.', $_GET['min']) : null;
        $max = isset($_GET['max']) && $_GET['max'] !== '' ? (float)str_replace(',', '.', $_GET['max']) : null;
        $avail = !empty($_GET['avail']); $sale = !empty($_GET['sale']); $top = !empty($_GET['top']);
        $tags = [];
        foreach (self::TAGS as $g => $opts) $tags[$g] = array_values(array_intersect(array_keys($opts), array_filter((array)($_GET[$g] ?? []), 'is_string')));
        $sort = isset(self::SORTS[$_GET['sort'] ?? '']) ? $_GET['sort'] : ($q !== '' ? 'relevance' : 'relevance');
        $page = max(1, (int)($_GET['page'] ?? 1));

        // základný rozsah (bez značky/ceny) – pre fasety
        $where = ['p.is_active = 1']; $par = [];
        if ($catIds) { $where[] = 'p.category_id IN (' . implode(',', array_map('intval', $catIds)) . ')'; }
        if ($q !== '') {
            foreach (preg_split('/\s+/u', $q) as $w) { if ($w === '') continue; $where[] = '(p.name LIKE ? OR p.brand LIKE ? OR p.ean = ?)'; $par[] = "%$w%"; $par[] = "%$w%"; $par[] = $w; }
        }
        $baseSql = implode(' AND ', $where); $basePar = $par;

        $w2 = $where; $p2 = $par;
        if ($brands) { $w2[] = 'p.brand IN (' . implode(',', array_fill(0, count($brands), '?')) . ')'; array_push($p2, ...$brands); }
        if ($min !== null) { $w2[] = 'p.price >= ?'; $p2[] = $min; }
        if ($max !== null) { $w2[] = 'p.price <= ?'; $p2[] = $max; }
        if ($avail) $w2[] = 'p.stock > 0';
        if ($sale) $w2[] = 'p.old_price IS NOT NULL AND p.old_price > p.price';
        if ($top) $w2[] = 'p.is_featured = 1';
        // v rámci skupiny platí „alebo“, medzi skupinami „a“
        foreach ($tags as $g => $sel) {
            if (!$sel) continue;
            $w2[] = '(' . implode(' OR ', array_fill(0, count($sel), 'p.name REGEXP ?')) . ')';
            foreach ($sel as $k) $p2[] = self::TAGS[$g][$k][1];
        }
        $sql = implode(' AND ', $w2);

        $total = (int)DB::val("SELECT COUNT(*) FROM products p WHERE $sql", $p2);
        $pg = pagination($total, $page, self::PER_PAGE);
        $order = self::SORTS[$sort][1];
        if ($sort === 'relevance' && $q !== '') $order = 'p.stock > 0 DESC, p.name ASC';
        $products = DB::all("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE $sql ORDER BY p.stock <= 0, $order LIMIT " . (int)$pg['per'] . ' OFFSET ' . (int)(($pg['page'] - 1) * $pg['per']), $p2);

        $facets = [
            'brands' => DB::all("SELECT p.brand, COUNT(*) n FROM products p WHERE $baseSql AND p.brand <> '' GROUP BY p.brand ORDER BY n DESC, p.brand LIMIT 40", $basePar),
            'price' => DB::one("SELECT FLOOR(MIN(p.price)) lo, CEIL(MAX(p.price)) hi FROM products p WHERE $baseSql", $basePar) ?: ['lo' => 0, 'hi' => 0],
        ];
        // počty pre prepínače a štítky
        $cols = ["SUM(p.old_price IS NOT NULL AND p.old_price > p.price) sale", "SUM(p.is_featured = 1) top"]; $cp = [];
        foreach (self::TAGS as $g => $opts) foreach ($opts as $k => [, $re]) { $cols[] = "SUM(p.name REGEXP ?) {$g}_$k"; $cp[] = $re; }
        $facets['counts'] = DB::one('SELECT ' . implode(', ', $cols) . " FROM products p WHERE $baseSql", array_merge($cp, $basePar));
        $siblings = $category ? DB::all('SELECT c.*, (SELECT COUNT(*) FROM products x WHERE x.category_id = c.id AND x.is_active = 1) cnt FROM categories c WHERE c.parent_id = ? AND c.is_active = 1 ORDER BY c.sort_order, c.name', [$category['parent_id'] ? $category['parent_id'] : $category['id']]) : [];
        $parent = $category && $category['parent_id'] ? DB::one('SELECT * FROM categories WHERE id = ?', [$category['parent_id']]) : null;

        $seo = null; $metaDesc = 'Drogéria online – široký výber čistiacich prostriedkov, kozmetiky a hygieny v e-shope Dromika. Doprava zadarmo od 49 €.';
        if ($category) {
            $cid = (int)$category['id'];
            $in = '(SELECT id FROM categories WHERE id = ' . $cid . ' OR parent_id = ' . $cid . ')';
            $st = DB::one("SELECT COUNT(*) n, MIN(price) lo FROM products WHERE is_active = 1 AND category_id IN $in");
            $tb = array_column(DB::all("SELECT brand FROM products WHERE is_active = 1 AND brand <> '' AND category_id IN $in GROUP BY brand ORDER BY COUNT(*) DESC LIMIT 6"), 'brand');
            $subs = array_column($siblings ?: [], 'name');
            $seo = ['n' => (int)$st['n'], 'lo' => $st['lo'], 'brands' => $tb, 'subs' => $subs];
            $metaDesc = mb_substr($category['name'] . ' online – ' . ($subs ? implode(', ', array_slice($subs, 0, 4)) . '. ' : '') . ($tb ? 'Značky ' . implode(', ', array_slice($tb, 0, 4)) . '. ' : '') . (int)$st['n'] . ' produktov od ' . money($st['lo']) . '. Doprava zadarmo od 49 €, doručenie do 1–3 dní.', 0, 300);
        }
        $data = [
            'seo' => $seo,
            'title' => ($q !== '' ? 'Hľadanie: ' . $q : ($category ? $category['name'] . ' – kúpiť online' : 'Všetky produkty – drogéria online')) . ' | Dromika',
            'metaDesc' => $metaDesc,
            'noindex' => $q !== '' || $brands || $min !== null || $max !== null || $avail || $sale || $top || array_filter($tags) || $page > 1,
            'products' => $products, 'pg' => $pg, 'category' => $category, 'parent' => $parent, 'siblings' => $siblings,
            'q' => $q, 'brands' => $brands, 'min' => $min, 'max' => $max, 'avail' => $avail, 'sale' => $sale, 'top' => $top, 'tags' => $tags,
            'sort' => $sort, 'sorts' => self::SORTS, 'facets' => $facets, 'baseUrl' => $category ? '/kategoria/' . $category['slug'] : ($q !== '' ? '/hladat' : '/produkty'),
        ];
        if (is_ajax()) { header('Content-Type: text/html; charset=utf-8'); echo View::partial('shop/_results', $data + View::$shared); return; }
        $this->view('shop/listing', $data);
    }

    public function product(array $p): void
    {
        $prod = DB::one('SELECT p.*, c.name AS category_name, c.slug AS category_slug, c.parent_id FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.slug = ? AND p.is_active = 1', [$p['slug']]);
        if (!$prod) { $this->notFound(); return; }
        $parent = $prod['parent_id'] ? DB::one('SELECT name, slug FROM categories WHERE id = ?', [$prod['parent_id']]) : null;
        $related = DB::all('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.is_active = 1 AND p.id <> ? AND p.category_id <=> ? ORDER BY p.stock <= 0, (p.brand = ?) DESC, p.sold_count DESC LIMIT 4', [$prod['id'], $prod['category_id'], $prod['brand']]);
        $sib = $prod['brand'] ? DB::all('SELECT id, slug, name, price, stock, image FROM products WHERE is_active = 1 AND brand = ? AND category_id <=> ? LIMIT 120', [$prod['brand'], $prod['category_id']]) : [];
        $variants = product_variants($prod, $sib);
        $images = json_decode($prod['images'] ?? '[]', true) ?: array_filter([$prod['image']]);
        $this->view('shop/product', [
            'title' => $prod['name'] . ' | Dromika', 'ogType' => 'product',
            'metaDesc' => mb_substr($prod['name'] . ' – ' . money($prod['price']) . '. ' . trim(preg_replace('/\s+/u', ' ', strtok((string)($prod['description'] ?? ''), "
"))) . ' Skladom, doručenie po celom Slovensku.', 0, 158),
            'variants' => $variants, 'prod' => $prod, 'parent' => $parent, 'related' => $related, 'images' => $images, 'ogImage' => abs_url('/og/produkt/' . rawurlencode($prod['slug']) . '?v=' . max((int)@filemtime(ROOT . '/uploads/products/' . $prod['image']), (int)filemtime(ROOT . '/assets/img/og/_produkt.jpg'))),
            'points' => (int)floor($prod['price'] * (float)setting('points_per_euro')),
        ]);
    }

    // Obrázok produktu pre zdieľanie: fotka vsadená do značkovej šablóny 1200×630
    public function ogProduct(array $p): void
    {
        $prod = DB::one('SELECT id, image FROM products WHERE slug = ? AND is_active = 1', [$p['slug']]);
        $photo = $prod && $prod['image'] ? ROOT . '/uploads/products/' . $prod['image'] : '';
        $tpl = ROOT . '/assets/img/og/_produkt.jpg';
        $out = ROOT . '/assets/img/og/default.jpg';
        if ($photo && is_file($photo) && function_exists('imagecreatefromstring')) {
            $dir = ROOT . '/storage/og';
            $cache = $dir . '/' . (int)$prod['id'] . '-' . md5($prod['image'] . filemtime($photo) . filemtime($tpl) . filemtime(ROOT . '/app/Core/OgImage.php')) . '.jpg';
            if (!is_file($cache) && ($src = OgImage::cutout($photo) ?? @imagecreatefromstring(file_get_contents($photo)))) {
                $im = imagecreatefromjpeg($tpl);
                $w = imagesx($src); $h = imagesy($src);
                $card = imagecolorsforindex($src, imagecolorat($src, 0, 0))['alpha'] === 0; // fotka sa nedala vyrezať
                $k = min(440 / $w, ($card ? 440 : 500) / $h);
                $nw = (int)round($w * $k); $nh = (int)round($h * $k);
                $x = 900 - intdiv($nw, 2); $y = 574 - $nh - ($card ? 30 : 0);
                if ($card) {
                    $white = imagecolorallocate($im, 255, 255, 255); $r = 28; $p = 24;
                    $x1 = $x - $p; $y1 = $y - $p; $x2 = $x + $nw + $p; $y2 = $y + $nh + $p;
                    imagefilledrectangle($im, $x1 + $r, $y1, $x2 - $r, $y2, $white);
                    imagefilledrectangle($im, $x1, $y1 + $r, $x2, $y2 - $r, $white);
                    foreach ([[$x1 + $r, $y1 + $r], [$x2 - $r, $y1 + $r], [$x1 + $r, $y2 - $r], [$x2 - $r, $y2 - $r]] as [$cx, $cy]) imagefilledellipse($im, $cx, $cy, $r * 2, $r * 2, $white);
                }
                imagecopyresampled($im, $src, $x, $y, 0, 0, $nw, $nh, $w, $h);
                if (!is_dir($dir)) @mkdir($dir, 0775, true);
                if (!@imagejpeg($im, $cache, 90)) { header('Content-Type: image/jpeg'); imagejpeg($im, null, 90); return; }
            }
            if (is_file($cache)) $out = $cache;
        }
        header('Content-Type: image/jpeg');
        header('Cache-Control: public, max-age=604800');
        header_remove('Pragma'); header_remove('Expires');
        header('Content-Length: ' . filesize($out));
        readfile($out);
    }

    public function suggest(): void
    {
        $q = trim((string)($_GET['q'] ?? ''));
        if (mb_strlen($q) < 2) json_out(['items' => []]);
        $like = "%$q%";
        $rows = DB::all('SELECT name, slug, price, image, brand FROM products WHERE is_active = 1 AND (name LIKE ? OR brand LIKE ? OR ean = ?) ORDER BY stock <= 0, sold_count DESC LIMIT 6', [$like, $like, $q]);
        json_out(['items' => array_map(fn($r) => ['name' => $r['name'], 'brand' => $r['brand'], 'url' => '/produkt/' . $r['slug'], 'price' => money($r['price']), 'img' => product_img($r['image'])], $rows)]);
    }

    public function page(): void
    {
        $slug = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
        $titles = ['doprava-a-platba' => 'Doprava a platba', 'obchodne-podmienky' => 'Obchodné podmienky', 'ochrana-osobnych-udajov' => 'Ochrana osobných údajov',
            'reklamacie' => 'Reklamácie a vrátenie tovaru', 'kontakt' => 'Kontakt', 'o-nas' => 'O nás', 'vernostny-program' => 'Vernostný program Dromika', 'odstupenie-od-zmluvy' => 'Odstúpenie od zmluvy', 'cookies' => 'Zásady používania cookies'];
        $this->view("pages/$slug", ['title' => $titles[$slug] . ' | Dromika', 'pageTitle' => $titles[$slug], 'rewards' => Loyalty::rewards()]);
    }

    public function wishlist(): void
    {
        $this->view('pages/wishlist', ['title' => 'Nákupný zoznam | Dromika', 'noindex' => true, 'metaDesc' => 'Váš nákupný zoznam obľúbených produktov.']);
    }
    public function wishlistApi(): void
    {
        $ids = array_slice(array_values(array_filter(array_map('intval', explode(',', (string)($_GET['ids'] ?? ''))))), 0, 60);
        header('Content-Type: text/html; charset=utf-8');
        if (!$ids) return;
        $rows = DB::all('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.is_active = 1 AND p.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids);
        usort($rows, fn($a, $b) => array_search((int)$a['id'], $ids) <=> array_search((int)$b['id'], $ids));
        foreach ($rows as $p) echo View::partial('shop/_card', ['p' => $p] + View::$shared);
    }

    /** Produktový feed pre Google Merchant Center (RSS 2.0 + g: atribúty). */
    public function feedGoogle(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $gcat = ['cistenie-domacnosti' => 'Home & Garden > Household Supplies > Household Cleaning Supplies', 'starostlivost-o-telo' => 'Health & Beauty > Personal Care', 'vlasy' => 'Health & Beauty > Personal Care > Hair Care', 'plet' => 'Health & Beauty > Personal Care > Cosmetics > Skin Care', 'ustna-hygiena' => 'Health & Beauty > Personal Care > Oral Care', 'holenie-a-muzi' => 'Health & Beauty > Personal Care > Shaving & Grooming', 'intimna-hygiena' => 'Health & Beauty > Personal Care > Feminine Sanitary Supplies', 'dieta' => 'Baby & Toddler', 'kancelaria' => 'Office Supplies'];
        $x = fn($s) => htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $rows = DB::all("SELECT p.*, c.name cname, c.slug cslug, pc.slug pslug, pc.name pname FROM products p LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN categories pc ON pc.id = c.parent_id WHERE p.is_active = 1 AND p.image <> '' AND p.price > 0");
        $free = (float)setting('free_shipping_from');
        echo '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"><channel><title>Dromika</title><link>' . $x(abs_url('/')) . '</link><description>Drogéria online Dromika</description>';
        foreach ($rows as $p) {
            $top = $p['pslug'] ?: $p['cslug'];
            $d = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$p['description'])));
            if (mb_strlen($d) < 30) $d = $p['name'] . ($p['brand'] ? ' od značky ' . $p['brand'] : '') . '. Drogéria online Dromika – doručenie po celom Slovensku, doprava zadarmo od ' . number_format($free, 0) . ' €.';
            $imgs = json_decode((string)$p['images'], true) ?: [];
            echo '<item><g:id>' . $x($p['ean']) . '</g:id><title>' . $x(mb_substr($p['name'], 0, 150)) . '</title><description>' . $x(mb_substr($d, 0, 4900)) . '</description>'
              . '<link>' . $x(abs_url('/produkt/' . $p['slug'])) . '</link><g:image_link>' . $x(abs_url(product_img($p['image']))) . '</g:image_link>';
            foreach (array_slice(array_filter($imgs, fn($i) => $i !== $p['image']), 0, 5) as $i) echo '<g:additional_image_link>' . $x(abs_url(product_img($i))) . '</g:additional_image_link>';
            if ($p['old_price'] && $p['old_price'] > $p['price']) echo '<g:price>' . number_format($p['old_price'], 2, '.', '') . ' EUR</g:price><g:sale_price>' . number_format($p['price'], 2, '.', '') . ' EUR</g:sale_price>';
            else echo '<g:price>' . number_format($p['price'], 2, '.', '') . ' EUR</g:price>';
            echo '<g:availability>' . ($p['stock'] > 0 ? 'in_stock' : 'out_of_stock') . '</g:availability><g:condition>new</g:condition>'
              . ($p['brand'] ? '<g:brand>' . $x($p['brand']) . '</g:brand>' : '') . '<g:gtin>' . $x($p['ean']) . '</g:gtin>' . ($p['brand'] ? '' : '<g:identifier_exists>no</g:identifier_exists>')
              . '<g:mpn>' . $x($p['sku'] ?: $p['ean']) . '</g:mpn>'
              . '<g:google_product_category>' . $x($gcat[$top] ?? 'Health & Beauty') . '</g:google_product_category>'
              . '<g:product_type>' . $x(trim(($p['pname'] ? $p['pname'] . ' > ' : '') . $p['cname'])) . '</g:product_type>'
              . '<g:shipping><g:country>SK</g:country><g:service>Kuriér</g:service><g:price>' . number_format($p['price'] >= $free ? 0 : Pricing::shippingPrice('courier'), 2, '.', '') . ' EUR</g:price></g:shipping>'
              . '</item>';
        }
        echo '</channel></rss>';
    }

    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $u = ['/', '/produkty', '/doprava-a-platba', '/vernostny-program', '/kontakt', '/o-nas', '/rychla-objednavka', '/pre-podniky', '/obchodne-podmienky', '/ochrana-osobnych-udajov', '/reklamacie', '/odstupenie-od-zmluvy', '/cookies'];
        foreach (DB::all('SELECT slug FROM categories WHERE is_active = 1') as $c) $u[] = '/kategoria/' . $c['slug'];
        $pr = DB::all("SELECT slug, image, name, DATE(updated_at) d FROM products WHERE is_active = 1");
        echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">';
        $today = date('Y-m-d');
        foreach ($u as $x) echo '<url><loc>' . e(abs_url($x)) . '</loc><lastmod>' . $today . '</lastmod><priority>' . ($x === '/' ? '1.0' : (str_starts_with($x, '/kategoria') || $x === '/produkty' ? '0.8' : '0.5')) . '</priority></url>';
        foreach ($pr as $p) echo '<url><loc>' . e(abs_url('/produkt/' . $p['slug'])) . '</loc><lastmod>' . e($p['d']) . '</lastmod><priority>0.6</priority>' . ($p['image'] ? '<image:image><image:loc>' . e(abs_url('/uploads/products/' . $p['image'])) . '</image:loc><image:title>' . e($p['name']) . '</image:title></image:image>' : '') . '</url>';
        echo '</urlset>';
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\nDisallow: /admin\nDisallow: /ucet\nDisallow: /kosik\nDisallow: /pokladna\nDisallow: /platba\nDisallow: /api\nDisallow: /hladat
Disallow: /*?*sort=
Disallow: /*?*brand
Disallow: /*?*strana=
Disallow: /faktura\n\nSitemap: " . abs_url('/sitemap.xml') . "\n";
    }
}
