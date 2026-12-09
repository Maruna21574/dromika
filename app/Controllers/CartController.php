<?php
final class CartController extends Controller
{
    private function summary(): array
    {
        $lines = Cart::lines();
        $q = Pricing::quote($lines);
        return ['count' => Cart::count(), 'subtotal' => money($q['subtotal']), 'missing' => $q['missing_for_free'], 'free_from' => $q['free_from']];
    }

    /** Odporúčané produkty: rovnaké kategórie / značky ako v košíku, bez položiek, ktoré už v košíku sú. */
    private function suggestions(array $lines): array
    {
        $ids = array_map(fn($l) => (int)$l['product']['id'], $lines) ?: [0];
        $cats = array_values(array_unique(array_filter(array_map(fn($l) => (int)$l['product']['category_id'], $lines))));
        $in = implode(',', $ids); $rows = [];
        if ($cats) $rows = DB::all('SELECT * FROM products WHERE is_active = 1 AND stock > 0 AND id NOT IN (' . $in . ') AND category_id IN (' . implode(',', $cats) . ') ORDER BY sold_count DESC, is_featured DESC LIMIT 12');
        if (count($rows) < 10) { $have = array_merge($ids, array_column($rows, 'id')); $rows = array_merge($rows, DB::all('SELECT * FROM products WHERE is_active = 1 AND stock > 0 AND id NOT IN (' . implode(',', array_map('intval', $have)) . ') ORDER BY is_featured DESC, sold_count DESC LIMIT ' . (12 - count($rows)))); }
        return $rows;
    }

    public function show(): void
    {
        $lines = Cart::lines();
        $q = Pricing::quote($lines);
        $this->view('cart/cart', ['title' => 'Nákupný košík | Dromika', 'noindex' => true, 'lines' => $lines, 'q' => $q,
            'suggest' => $this->suggestions($lines)]);
    }

    /** Tovar mimo ponuky: zákazník napíše, čo a koľko potrebuje; pridá sa k objednávke. */
    public function extraSave(): void
    {
        csrf_check();
        $ex = $_SESSION['cart_extra'] ?? [];
        if (isset($_POST['remove'])) { unset($ex[(int)$_POST['remove']]); $_SESSION['cart_extra'] = array_values($ex); redirect('/kosik#extra'); }
        $t = $_POST['extra_text'] ?? []; $q = $_POST['extra_qty'] ?? []; $n = 0;
        foreach (is_array($t) ? $t : [] as $i => $txt) {
            $txt = trim(mb_substr((string)$txt, 0, 160));
            if (mb_strlen($txt) < 2 || count($ex) >= 15) continue;
            $ex[] = ['text' => $txt, 'qty' => trim(mb_substr((string)($q[$i] ?? ''), 0, 30)) ?: '1 ks']; $n++;
        }
        $_SESSION['cart_extra'] = array_values($ex);
        $n ? flash('success', 'Požiadavku sme pridali k objednávke. Cenu a dostupnosť vám potvrdíme e-mailom pred expedíciou.') : flash('error', 'Napíšte, aký tovar potrebujete.');
        redirect('/kosik#extra');
    }

    public function add(): void
    {
        csrf_check();
        $r = Cart::add((int)input('product_id'), (int)input('qty', 1));
        if (is_ajax()) json_out($r + ['cart' => $this->summary()], $r['ok'] ? 200 : 422);
        $r['ok'] ? flash('success', 'Produkt bol pridaný do košíka.') : flash('error', $r['error']);
        if (!empty($r['warn'])) flash('info', $r['warn']);
        $this->back('/kosik');
    }

    public function update(): void
    {
        csrf_check();
        foreach ((array)($_POST['qty'] ?? []) as $pid => $qty) Cart::set((int)$pid, (int)$qty);
        if (is_ajax()) json_out(['ok' => true]);
        redirect('/kosik');
    }

    public function remove(): void
    {
        csrf_check();
        Cart::remove((int)input('product_id'));
        if (is_ajax()) json_out(['ok' => true, 'cart' => $this->summary()]);
        redirect('/kosik');
    }
}
