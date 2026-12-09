<?php
final class QuickController extends Controller
{
    public function show(): void
    {
        $this->view('shop/quick', ['title' => 'Rýchla objednávka – nákupný zoznam | Dromika', 'metaDesc' => 'Napíšte, čo potrebujete, vyberte produkty zo zoznamu a objednajte všetko naraz.']);
    }

    /** Vyhľadávanie pre rýchlu objednávku (viac výsledkov a údaje o sklade). */
    public function search(): void
    {
        $q = trim((string)($_GET['q'] ?? ''));
        if (mb_strlen($q) < 2) json_out(['items' => []]);
        $terms = array_slice(preg_split('/\s+/u', $q), 0, 5); $w = []; $par = [];
        foreach ($terms as $t) { $w[] = '(name LIKE ? OR brand LIKE ? OR ean = ?)'; $par[] = "%$t%"; $par[] = "%$t%"; $par[] = $t; }
        $rows = DB::all('SELECT id, name, brand, price, image, stock FROM products WHERE is_active = 1 AND ' . implode(' AND ', $w) . ' ORDER BY stock <= 0, sold_count DESC LIMIT 10', $par);
        json_out(['items' => array_map(fn($r) => ['id' => (int)$r['id'], 'name' => $r['name'], 'brand' => $r['brand'], 'price' => (float)$r['price'], 'img' => product_img($r['image']), 'stock' => (int)$r['stock']], $rows)]);
    }

    /** Hromadné pridanie zoznamu do košíka. */
    public function addAll(): void
    {
        csrf_check();
        $items = $_POST['qty'] ?? []; $n = 0; $warn = 0;
        foreach (is_array($items) ? $items : [] as $pid => $qty) {
            $r = Cart::add((int)$pid, max(1, min(99, (int)$qty)));
            if ($r['ok']) $n++;
            if (!$r['ok'] || !empty($r['warn'])) $warn++;
        }
        if ($n) flash('success', 'Do košíka sme pridali ' . $n . ' ' . ($n === 1 ? 'položku' : ($n < 5 ? 'položky' : 'položiek')) . ' z vášho zoznamu.');
        else flash('error', 'Zoznam je prázdny alebo produkty nie sú dostupné.');
        if ($warn && $n) flash('info', 'Pri niektorých položkách sme upravili množstvo podľa skladu.');
        redirect($n ? '/kosik' : '/rychla-objednavka');
    }
}
