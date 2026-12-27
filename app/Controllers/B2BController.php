<?php
final class B2BController extends Controller
{
    private function segments(): array { return require ROOT . '/app/segments.php'; }

    /** Produkty jednej sekcie segmentu. */
    private function sectionProducts(array $sec, int $limit = 8): array
    {
        [, $cats, $kw] = $sec;
        $ids = $cats ? DB::all('SELECT id FROM categories WHERE slug IN (' . implode(',', array_fill(0, count($cats), '?')) . ') OR parent_id IN (SELECT id FROM (SELECT id FROM categories WHERE slug IN (' . implode(',', array_fill(0, count($cats), '?')) . ')) t)', array_merge($cats, $cats)) : [];
        $where = []; $par = [];
        if ($ids) { $where[] = 'category_id IN (' . implode(',', array_map('intval', array_column($ids, 'id'))) . ')'; }
        if ($kw) { $where[] = 'name REGEXP ?'; $par[] = $kw; }
        if (!empty($sec[3])) { $where[] = 'name NOT REGEXP ?'; $par[] = $sec[3]; }
        if (!$where) return [];
        // ak je zadaný kľúčový výraz a kategórie, slúži kľúčový výraz len ako doplnok (zobrazia sa produkty z kategórie aj zhody)
        // kategória AJ kľúčové slovo; väčšie balenia (litre, desiatky kusov/rolí) uprednostníme – pre prevádzky sú výhodnejšie
        $big = '(name REGEXP "([2-9]|[1-9][0-9]) ?(l|kg)\\\\b|[1-9][0-9]{1,2} ?(ks|rol|kotúč|PD|praní)|maxi|mega|jumbo|xxl|professional|náhradná náplň")';
        return DB::all('SELECT * FROM products WHERE is_active = 1 AND stock > 0 AND (' . implode(' AND ', $where) . ') ORDER BY ' . $big . ' DESC, sold_count DESC, is_featured DESC LIMIT ' . (int)$limit, $par);
    }

    public function index(): void
    {
        $segs = $this->segments(); $imgs = [];
        foreach ($segs as $slug => $s) { foreach ($s[4] as $sec) { $p = $this->sectionProducts($sec, 1); if ($p) { $imgs[$slug] = $p[0]['image']; break; } } }
        $this->view('b2b/index', ['title' => 'Pre podniky – hygiena a drogéria pre firmy | Dromika', 'metaDesc' => 'Drogéria a hygiena pre kancelárie, kaviarne, reštaurácie, školy, škôlky a ďalšie prevádzky. Faktúra na IČO, veľké balenia, doprava zadarmo.', 'segments' => $segs, 'imgs' => $imgs, 'f' => $this->formData()]);
    }

    public function segment(array $p): void
    {
        $segs = $this->segments();
        if (!isset($segs[$p['slug']])) { $this->notFound(); return; }
        $s = $segs[$p['slug']]; $sections = [];
        foreach ($s[4] as $sec) { $pr = $this->sectionProducts($sec, 8); if ($pr) $sections[] = ['title' => $sec[0], 'cat' => $sec[1][0] ?? '', 'products' => $pr]; }
        $this->view('b2b/segment', ['title' => $s[0] . ' – produkty pre podniky | Dromika', 'metaDesc' => $s[3], 'slug' => $p['slug'], 's' => $s, 'sections' => $sections, 'segments' => $segs, 'f' => $this->formData($s[0])]);
    }

    private function formData(string $seg = ''): array
    {
        $f = ['company' => '', 'ico' => '', 'segment' => $seg, 'name' => '', 'email' => '', 'phone' => '', 'message' => ''];
        foreach ($f as $k => $v) $f[$k] = old($k, $v);
        clear_old();
        return $f;
    }

    public function inquiry(): void
    {
        csrf_check();
        $f = []; foreach (['company', 'ico', 'segment', 'name', 'email', 'phone', 'message'] as $k) $f[$k] = trim(mb_substr((string)($_POST[$k] ?? ''), 0, 1500));
        $err = [];
        if ($f['company'] === '') $err[] = 'Zadajte názov firmy.';
        if ($f['name'] === '') $err[] = 'Zadajte kontaktnú osobu.';
        if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Zadajte platný e-mail.';
        if ($f['phone'] === '') $err[] = 'Zadajte telefón.';
        $back = $_SERVER['HTTP_REFERER'] ?? '/pre-podniky';
        $back = str_starts_with(parse_url($back, PHP_URL_PATH) ?? '', '/pre-podniky') ? parse_url($back, PHP_URL_PATH) : '/pre-podniky';
        if ($err) { keep_old($f); flash('error', implode(' ', $err)); redirect($back . '#dopyt'); }
        $rows = ''; foreach (['company' => 'Firma', 'ico' => 'IČO', 'segment' => 'Typ prevádzky', 'name' => 'Kontaktná osoba', 'email' => 'E-mail', 'phone' => 'Telefón', 'message' => 'Správa'] as $k => $l) $rows .= '<p><b>' . $l . ':</b> ' . nl2br(e($f[$k])) . '</p>';
        Mailer::send((string)setting('company_email'), 'Dopyt pre podniky: ' . $f['company'], '<h2>Nový dopyt z časti Pre podniky</h2>' . $rows);
        flash('success', 'Ďakujeme, dopyt sme prijali. Ozveme sa vám do jedného pracovného dňa s cenovou ponukou.');
        redirect($back);
    }
}
