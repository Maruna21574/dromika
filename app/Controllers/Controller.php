<?php
abstract class Controller
{
    public function __construct() { $this->shared(); }

    protected function view(string $view, array $data = [], string $layout = 'layout/main'): void
    {
        View::render($view, $data, $layout);
    }
    protected function categoriesTree(): array
    {
        static $tree = null;
        if ($tree !== null) return $tree;
        $rows = DB::all('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) AS cnt,
            (SELECT p.image FROM products p WHERE p.is_active = 1 AND p.stock > 0 AND p.image <> "" AND (p.category_id = c.id OR p.category_id IN (SELECT id FROM categories WHERE parent_id = c.id)) ORDER BY p.is_featured DESC, p.sold_count DESC, p.id LIMIT 1) AS img FROM categories c WHERE c.is_active = 1 ORDER BY c.sort_order, c.name');
        $tree = [];
        foreach ($rows as $r) if (!$r['parent_id']) $tree[$r['id']] = $r + ['children' => []];
        foreach ($rows as $r) if ($r['parent_id'] && isset($tree[$r['parent_id']])) $tree[$r['parent_id']]['children'][] = $r;
        foreach ($tree as &$t) $t['total'] = $t['cnt'] + array_sum(array_column($t['children'], 'cnt'));
        return $tree;
    }
    protected function shared(): void
    {
        View::$shared = [
            'navTree' => $this->categoriesTree(),
            'cartCount' => Cart::count(),
            'me' => Auth::user(),
        ];
    }
    public function notFound(): void
    {
        http_response_code(404);
        $this->view('pages/error', ['noindex' => true, 'code' => 404, 'title' => 'Stránka sa nenašla', 'msg' => 'Hľadaná stránka neexistuje alebo bola presunutá.']);
    }
    protected function back(string $fallback = '/'): never
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        $host = parse_url($ref, PHP_URL_HOST);
        redirect($host && $host === ($_SERVER['HTTP_HOST'] ?? '') ? $ref : $fallback);
    }
}
