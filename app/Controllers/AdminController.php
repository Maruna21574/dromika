<?php
final class AdminController extends Controller
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireAdmin();
    }

    private function page(string $view, array $data = []): void
    {
        $data += ['noindex' => true];
        View::render($view, $data, 'layout/admin');
    }

    public function reviews(): void
    {
        Auth::requireAdmin();
        $rows = DB::all('SELECT r.*, p.name pname, p.slug pslug FROM reviews r JOIN products p ON p.id = r.product_id ORDER BY r.created_at DESC LIMIT 300');
        $this->page('admin/reviews', ['title' => 'Hodnotenia | Admin', 'adminNav' => 'reviews', 'rows' => $rows]);
    }
    public function reviewAction(array $p): void
    {
        Auth::requireAdmin(); csrf_check();
        if (($_POST['do'] ?? '') === 'delete') DB::exec('DELETE FROM reviews WHERE id = ?', [(int)$p['id']]);
        else DB::exec('UPDATE reviews SET status = ? WHERE id = ?', [($_POST['do'] ?? '') === 'hide' ? 'rejected' : 'approved', (int)$p['id']]);
        redirect('/admin/hodnotenia');
    }

    // ---------------------------------------------------------------- Dashboard
    public function dashboard(): void
    {
        $days = [];
        for ($i = 13; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i days"))] = 0.0;
        foreach (DB::all("SELECT DATE(created_at) d, SUM(total) s FROM orders WHERE status <> 'cancelled' AND created_at >= (CURDATE() - INTERVAL 13 DAY) GROUP BY DATE(created_at)") as $r) $days[$r['d']] = (float)$r['s'];
        $this->page('admin/dashboard', [
            'title' => 'Prehľad | Admin',
            'k' => [
                'revenue30' => (float)DB::val("SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'cancelled' AND created_at >= (NOW() - INTERVAL 30 DAY)"),
                'orders30' => (int)DB::val("SELECT COUNT(*) FROM orders WHERE status <> 'cancelled' AND created_at >= (NOW() - INTERVAL 30 DAY)"),
                'today' => (float)DB::val("SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'cancelled' AND DATE(created_at) = CURDATE()"),
                'newCustomers' => (int)DB::val("SELECT COUNT(*) FROM users WHERE role = 'customer' AND created_at >= (NOW() - INTERVAL 30 DAY)"),
                'toProcess' => (int)DB::val("SELECT COUNT(*) FROM orders WHERE status = 'processing'"),
                'awaiting' => (int)DB::val("SELECT COUNT(*) FROM orders WHERE status = 'pending'"),
                'profit30' => (float)DB::val("SELECT COALESCE(SUM((oi.unit_price / (1 + oi.vat_rate / 100) - COALESCE(oi.cost, oi.unit_price / (1 + oi.vat_rate / 100))) * oi.qty), 0) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.status <> 'cancelled' AND oi.cost IS NOT NULL AND o.created_at >= (NOW() - INTERVAL 30 DAY)") - (float)DB::val("SELECT COALESCE(SUM(discount) / 1.23, 0) FROM orders WHERE status <> 'cancelled' AND created_at >= (NOW() - INTERVAL 30 DAY)"),
                'net30' => (float)DB::val("SELECT COALESCE(SUM((oi.unit_price / (1 + oi.vat_rate / 100)) * oi.qty), 0) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.status <> 'cancelled' AND o.created_at >= (NOW() - INTERVAL 30 DAY)"),
                'avg' => (float)DB::val("SELECT COALESCE(AVG(total),0) FROM orders WHERE status <> 'cancelled' AND created_at >= (NOW() - INTERVAL 30 DAY)"),
            ],
            'days' => $days,
            'recent' => DB::all('SELECT * FROM orders ORDER BY id DESC LIMIT 8'),
            'low' => DB::all('SELECT id, name, ean, stock FROM products WHERE is_active = 1 AND stock <= 5 ORDER BY stock, name LIMIT 8'),
            'top' => DB::all("SELECT oi.name, oi.ean, SUM(oi.qty) q FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.status <> 'cancelled' AND oi.is_gift = 0 AND o.created_at >= (NOW() - INTERVAL 30 DAY) GROUP BY oi.ean, oi.name ORDER BY q DESC LIMIT 5"),
        ]);
    }

    // ---------------------------------------------------------------- Objednávky
    public function orders(): void
    {
        $w = ['1=1']; $p = [];
        $st = (string)($_GET['status'] ?? ''); $q = trim((string)($_GET['q'] ?? '')); $pay = (string)($_GET['pay'] ?? '');
        if (isset(ORDER_STATUS[$st])) { $w[] = 'status = ?'; $p[] = $st; }
        if (isset(PAY_STATUS[$pay])) { $w[] = 'payment_status = ?'; $p[] = $pay; }
        if ($q !== '') { $w[] = '(number LIKE ? OR email LIKE ? OR last_name LIKE ? OR invoice_number LIKE ? OR company LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%", "%$q%", "%$q%"); }
        $sql = implode(' AND ', $w);
        $pg = pagination((int)DB::val("SELECT COUNT(*) FROM orders WHERE $sql", $p), (int)($_GET['page'] ?? 1), 25);
        $counts = DB::all('SELECT status, COUNT(*) n FROM orders GROUP BY status');
        $this->page('admin/orders', ['title' => 'Objednávky | Admin', 'adminNav' => 'orders', 'pg' => $pg, 'st' => $st, 'q' => $q, 'pay' => $pay,
            'counts' => array_column($counts, 'n', 'status'),
            'orders' => DB::all("SELECT * FROM orders WHERE $sql ORDER BY id DESC LIMIT 25 OFFSET " . (($pg['page'] - 1) * 25), $p)]);
    }

    public function order(array $p): void
    {
        $o = Orders::find((int)$p['id']);
        if (!$o) { $this->notFound(); return; }
        $this->page('admin/order', ['title' => 'Objednávka ' . $o['number'] . ' | Admin', 'adminNav' => 'orders', 'o' => $o, 'items' => Orders::items((int)$o['id']),
            'customer' => $o['user_id'] ? DB::one('SELECT id, email, points FROM users WHERE id = ?', [$o['user_id']]) : null]);
    }

    public function orderAction(array $p): void
    {
        csrf_check();
        $id = (int)$p['id']; $o = Orders::find($id);
        if (!$o) { $this->notFound(); return; }
        try {
            switch (input('action')) {
                case 'status': Orders::setStatus($id, (string)input('status')); flash('success', 'Stav objednávky bol zmenený.'); break;
                case 'paid': Orders::markPaid($id); flash('success', 'Objednávka bola označená ako zaplatená.'); break;
                case 'unpaid': DB::update('orders', ['payment_status' => 'unpaid', 'paid_at' => null], 'id = ?', [$id]); flash('success', 'Platba bola označená ako nezaplatená.'); break;
                case 'invoice': Orders::ensureInvoice($id); flash('success', 'Faktúra bola vygenerovaná.'); break;
                case 'packeta':
                    if ($o['shipping_method'] !== 'packeta') throw new RuntimeException('Objednávka nemá dopravu Packetou.');
                    if ($o['status'] === 'cancelled') throw new RuntimeException('Objednávka je stornovaná.');
                    if ($o['tracking_number'] !== '') throw new RuntimeException('Objednávka už má číslo zásielky. Ak ju chcete podať znova, najprv ho zmažte.');
                    $code = Packeta::createPacket(Packeta::packetAttributes($o, (string)input('point_id'), (float)str_replace(',', '.', (string)input('weight'))));
                    DB::update('orders', ['tracking_number' => $code], 'id = ?', [$id]);
                    flash('success', 'Zásielka ' . $code . ' bola vytvorená v Packete.'); break;
                case 'tracking':
                    DB::update('orders', ['tracking_number' => mb_substr(trim((string)input('tracking')), 0, 80)], 'id = ?', [$id]);
                    flash('success', 'Číslo zásielky bolo uložené.'); break;
            }
        } catch (Throwable $e) { flash('error', $e->getMessage()); }
        redirect('/admin/objednavky/' . $id);
    }

    public function packetaLabel(array $p): void
    {
        $o = Orders::find((int)$p['id']);
        if (!$o || !($pid = Packeta::packetId((string)$o['tracking_number']))) { $this->notFound(); return; }
        try { $pdf = Packeta::labelPdf($pid); }
        catch (Throwable $e) { flash('error', $e->getMessage()); redirect('/admin/objednavky/' . (int)$o['id']); }
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="stitok-' . preg_replace('/\W/', '', $o['number']) . '.pdf"');
        echo $pdf;
    }

    public function invoice(array $p): void
    {
        $o = Orders::find((int)$p['id']);
        if (!$o) { $this->notFound(); return; }
        if (!$o['invoice_number']) { Orders::ensureInvoice((int)$o['id']); $o = Orders::find((int)$o['id']); }
        View::render('account/invoice', ['o' => $o, 'inv' => Orders::invoiceData($o), 'title' => 'Faktúra ' . $o['invoice_number'], 'adminView' => true], '');
    }

    // ---------------------------------------------------------------- Produkty
    public function products(): void
    {
        $w = ['1=1']; $par = [];
        $q = trim((string)($_GET['q'] ?? '')); $cat = (int)($_GET['cat'] ?? 0); $f = (string)($_GET['f'] ?? '');
        if ($q !== '') { $w[] = '(p.name LIKE ? OR p.ean LIKE ? OR p.brand LIKE ? OR p.sku LIKE ?)'; array_push($par, "%$q%", "%$q%", "%$q%", "%$q%"); }
        if ($cat) { $w[] = 'p.category_id = ?'; $par[] = $cat; }
        if ($f === 'low') $w[] = 'p.stock <= 5';
        if ($f === 'inactive') $w[] = 'p.is_active = 0';
        if ($f === 'sale') $w[] = 'p.old_price IS NOT NULL';
        $sql = implode(' AND ', $w);
        $pg = pagination((int)DB::val("SELECT COUNT(*) FROM products p WHERE $sql", $par), (int)($_GET['page'] ?? 1), 30);
        $this->page('admin/products', ['title' => 'Produkty | Admin', 'adminNav' => 'products', 'pg' => $pg, 'q' => $q, 'cat' => $cat, 'f' => $f,
            'cats' => DB::all('SELECT id, name, parent_id FROM categories ORDER BY sort_order, name'),
            'products' => DB::all("SELECT p.*, c.name category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE $sql ORDER BY p.id DESC LIMIT 30 OFFSET " . (($pg['page'] - 1) * 30), $par)]);
    }

    public function productForm(array $p = []): void
    {
        $prod = isset($p['id']) ? DB::one('SELECT * FROM products WHERE id = ?', [(int)$p['id']]) : null;
        if (isset($p['id']) && !$prod) { $this->notFound(); return; }
        $this->page('admin/product_form', ['title' => ($prod ? 'Upraviť produkt' : 'Nový produkt') . ' | Admin', 'adminNav' => 'products', 'prod' => $prod,
            'cats' => DB::all('SELECT c.id, c.name, c.parent_id, pc.name pname FROM categories c LEFT JOIN categories pc ON pc.id = c.parent_id WHERE c.parent_id IS NOT NULL ORDER BY pc.sort_order, c.sort_order, c.name')]);
        clear_old();
    }

    /** Hromadné prepočítanie predajných cien z nákupných (prirážka v %). */
    public function bulkPrices(): void
    {
        csrf_check();
        $m = (float)str_replace(',', '.', (string)input('markup')); $cat = (int)input('cat');
        if ($m < 0 || $m > 500) { flash('error', 'Zadajte prirážku 0–500 %.'); redirect('/admin/produkty'); }
        $w = 'cost_price IS NOT NULL AND cost_price > 0'; $par = [];
        if ($cat) { $w .= ' AND category_id IN (SELECT id FROM categories WHERE id = ? OR parent_id = ?)'; $par = [$cat, $cat]; }
        $n = 0;
        foreach (DB::all("SELECT id, cost_price, vat_rate FROM products WHERE $w", $par) as $p) {
            DB::update('products', ['price' => price_from_markup((float)$p['cost_price'], $m, (float)$p['vat_rate']), 'old_price' => null], 'id = ?', [$p['id']]); $n++;
        }
        flash('success', "Ceny boli prepočítané u $n produktov (prirážka " . rtrim(rtrim(number_format($m, 1, ',', ''), '0'), ',') . ' %).');
        redirect('/admin/produkty');
    }

    public function productSave(): void
    {
        csrf_check();
        $id = (int)input('id');
        $ean = preg_replace('/\D/', '', (string)input('ean'));
        $name = trim((string)input('name'));
        $price = (float)str_replace(',', '.', (string)input('price'));
        $errors = [];
        if ($name === '') $errors[] = 'Názov je povinný.';
        if (!ean_valid($ean)) $errors[] = 'EAN / čiarový kód nie je platný (8, 12, 13 alebo 14 číslic so správnym kontrolným číslom).';
        elseif (DB::val('SELECT id FROM products WHERE ean = ? AND id <> ?', [$ean, $id])) $errors[] = 'Produkt s týmto EAN už existuje – EAN musí byť unikátny.';
        if ($price <= 0) $errors[] = 'Cena musí byť väčšia ako 0.';
        $old = trim((string)input('old_price')) === '' ? null : (float)str_replace(',', '.', (string)input('old_price'));
        if ($old !== null && $old <= $price) $errors[] = 'Pôvodná cena musí byť vyššia ako aktuálna (alebo ju nechajte prázdnu).';
        if ($errors) { keep_old($_POST); foreach ($errors as $e) flash('error', $e); redirect($id ? "/admin/produkty/$id" : '/admin/produkty/novy'); }

        $existing = $id ? DB::one('SELECT * FROM products WHERE id = ?', [$id]) : null;
        $images = $existing ? (json_decode($existing['images'] ?? '[]', true) ?: []) : [];
        // nahratie obrázka
        if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $f = $_FILES['image'];
            $info = @getimagesize($f['tmp_name']);
            $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
            if (!$ext || $f['size'] > 5 * 1024 * 1024) { flash('error', 'Obrázok musí byť JPG, PNG alebo WebP do 5 MB.'); keep_old($_POST); redirect($id ? "/admin/produkty/$id" : '/admin/produkty/novy'); }
            $fn = $ean . '-' . substr(bin2hex(random_bytes(3)), 0, 6) . '.' . $ext;
            move_uploaded_file($f['tmp_name'], ROOT . '/uploads/products/' . $fn);
            array_unshift($images, $fn);
        }
        if ($existing && !empty($_POST['remove_image']) && $images) { array_shift($images); }
        $data = [
            'ean' => $ean, 'sku' => mb_substr(trim((string)input('sku')), 0, 40), 'name' => $name, 'brand' => mb_substr(trim((string)input('brand')), 0, 100),
            'category_id' => (int)input('category_id') ?: null, 'description' => trim((string)input('description')), 'properties' => trim((string)input('properties')), 'ingredients' => trim((string)input('ingredients')), 'storage' => trim((string)input('storage')), 'unit_info' => mb_substr(trim((string)input('unit_info')), 0, 120),
            'price' => $price, 'old_price' => $old, 'cost_price' => trim((string)input('cost_price')) === '' ? null : max(0, (float)str_replace(',', '.', (string)input('cost_price'))), 'vat_rate' => (float)input('vat_rate', 23), 'stock' => max(0, (int)input('stock')),
            'is_active' => empty($_POST['is_active']) ? 0 : 1, 'is_featured' => empty($_POST['is_featured']) ? 0 : 1,
            'images' => json_encode(array_values($images)), 'image' => $images[0] ?? '',
        ];
        if ($id) { DB::update('products', $data, 'id = ?', [$id]); }
        else { $data['slug'] = $this->uniqueSlug($name . '-' . substr($ean, -4)); $id = DB::insert('products', $data); }
        flash('success', 'Produkt bol uložený.');
        redirect('/admin/produkty/' . $id);
    }

    private function uniqueSlug(string $base): string
    {
        $s = slugify($base); $n = $s; $i = 2;
        while (DB::val('SELECT id FROM products WHERE slug = ?', [$n])) $n = $s . '-' . $i++;
        return $n;
    }

    /** Zmaže produkt; ak je v niektorej objednávke, len ho deaktivuje a vráti false. */
    private function deleteProduct(int $id): bool
    {
        if (DB::val('SELECT COUNT(*) FROM order_items WHERE product_id = ?', [$id])) { DB::exec('UPDATE products SET is_active = 0 WHERE id = ?', [$id]); return false; }
        DB::exec('DELETE FROM products WHERE id = ?', [$id]);
        return true;
    }

    public function bulkDelete(): void
    {
        csrf_check();
        $ids = array_unique(array_filter(array_map('intval', (array)($_POST['ids'] ?? []))));
        $deleted = 0; $hidden = 0;
        foreach ($ids as $id) { if ($this->deleteProduct($id)) $deleted++; else $hidden++; }
        if (!$ids) flash('error', 'Nevybrali ste žiadne produkty.');
        if ($deleted) flash('success', "Odstránené produkty: $deleted.");
        if ($hidden) flash('info', "Produkty v objednávkach boli len deaktivované: $hidden.");
        $this->back('/admin/produkty');
    }

    public function productAction(array $p): void
    {
        csrf_check();
        $id = (int)$p['id'];
        switch (input('action')) {
            case 'toggle': DB::exec('UPDATE products SET is_active = 1 - is_active WHERE id = ?', [$id]); break;
            case 'stock': DB::exec('UPDATE products SET stock = ? WHERE id = ?', [max(0, (int)input('stock')), $id]); break;
            case 'delete':
                if ($this->deleteProduct($id)) flash('success', 'Produkt bol odstránený.');
                else flash('info', 'Produkt je v objednávkach – bol len deaktivovaný.');
                if (!is_ajax()) redirect('/admin/produkty'); // stránka zmazaného produktu už neexistuje
                break;
        }
        if (is_ajax()) json_out(['ok' => true]);
        $this->back('/admin/produkty');
    }

    // ---------------------------------------------------------------- Kategórie
    public function categories(): void
    {
        $this->page('admin/categories', ['title' => 'Kategórie | Admin', 'adminNav' => 'categories', 'tree' => $this->categoriesAdmin()]);
    }
    private function categoriesAdmin(): array
    {
        $rows = DB::all('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) cnt FROM categories c ORDER BY c.sort_order, c.name');
        $tree = [];
        foreach ($rows as $r) if (!$r['parent_id']) $tree[$r['id']] = $r + ['children' => []];
        foreach ($rows as $r) if ($r['parent_id'] && isset($tree[$r['parent_id']])) $tree[$r['parent_id']]['children'][] = $r;
        return $tree;
    }
    public function categorySave(): void
    {
        csrf_check();
        $id = (int)input('id'); $name = trim((string)input('name'));
        if (input('action') === 'delete' && $id) {
            if (DB::val('SELECT COUNT(*) FROM products WHERE category_id = ?', [$id]) || DB::val('SELECT COUNT(*) FROM categories WHERE parent_id = ?', [$id])) flash('error', 'Kategória obsahuje produkty alebo podkategórie – najprv ich presuňte.');
            else { DB::exec('DELETE FROM categories WHERE id = ?', [$id]); flash('success', 'Kategória bola odstránená.'); }
            redirect('/admin/kategorie');
        }
        if ($name === '') { flash('error', 'Názov je povinný.'); redirect('/admin/kategorie'); }
        $data = ['name' => $name, 'parent_id' => (int)input('parent_id') ?: null, 'sort_order' => (int)input('sort_order'), 'icon' => mb_substr((string)input('icon'), 0, 30), 'is_active' => empty($_POST['is_active']) ? 0 : 1];
        if ($id) DB::update('categories', $data, 'id = ?', [$id]);
        else { $s = slugify($name); $n = $s; $i = 2; while (DB::val('SELECT id FROM categories WHERE slug = ?', [$n])) $n = $s . '-' . $i++; DB::insert('categories', $data + ['slug' => $n]); }
        flash('success', 'Kategória bola uložená.'); redirect('/admin/kategorie');
    }

    // ---------------------------------------------------------------- Zákazníci
    public function customers(): void
    {
        $q = trim((string)($_GET['q'] ?? '')); $w = "role = 'customer'"; $p = [];
        if ($q !== '') { $w .= ' AND (email LIKE ? OR last_name LIKE ? OR first_name LIKE ?)'; $p = ["%$q%", "%$q%", "%$q%"]; }
        $pg = pagination((int)DB::val("SELECT COUNT(*) FROM users WHERE $w", $p), (int)($_GET['page'] ?? 1), 30);
        $this->page('admin/customers', ['title' => 'Zákazníci | Admin', 'adminNav' => 'customers', 'pg' => $pg, 'q' => $q,
            'users' => DB::all("SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) orders_n, (SELECT COALESCE(SUM(total),0) FROM orders o WHERE o.user_id = u.id AND o.status <> 'cancelled') spent FROM users u WHERE $w ORDER BY u.id DESC LIMIT 30 OFFSET " . (($pg['page'] - 1) * 30), $p)]);
    }
    public function customer(array $p): void
    {
        $u = DB::one('SELECT * FROM users WHERE id = ?', [(int)$p['id']]);
        if (!$u) { $this->notFound(); return; }
        $this->page('admin/customer', ['title' => $u['email'] . ' | Admin', 'adminNav' => 'customers', 'u' => $u,
            'orders' => DB::all('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC', [$u['id']]),
            'ledger' => DB::all('SELECT * FROM points_ledger WHERE user_id = ? ORDER BY id DESC LIMIT 20', [$u['id']])]);
    }
    public function customerAction(array $p): void
    {
        csrf_check();
        $id = (int)$p['id'];
        if (input('action') === 'points') {
            $d = (int)input('delta'); $reason = trim((string)input('reason')) ?: 'Úprava administrátorom';
            if ($d !== 0) { Loyalty::adjust($id, $d, $reason); flash('success', 'Body boli upravené.'); }
        }
        redirect('/admin/zakaznici/' . $id);
    }

    // ---------------------------------------------------------------- Odmeny
    public function rewards(): void
    {
        $this->page('admin/rewards', ['title' => 'Vernostné odmeny | Admin', 'adminNav' => 'rewards',
            'rewards' => DB::all('SELECT r.*, p.name product_name, (SELECT COUNT(*) FROM user_rewards ur WHERE ur.reward_id = r.id) issued FROM rewards r LEFT JOIN products p ON p.id = r.product_id ORDER BY r.points_cost'),
            'giftProducts' => DB::all('SELECT id, name FROM products WHERE is_active = 1 ORDER BY name LIMIT 500')]);
    }
    public function rewardSave(): void
    {
        csrf_check();
        $id = (int)input('id');
        if (input('action') === 'delete' && $id) { DB::exec('UPDATE rewards SET is_active = 0 WHERE id = ?', [$id]); flash('success', 'Odmena bola deaktivovaná.'); redirect('/admin/odmeny'); }
        $type = (string)input('type');
        if (!in_array($type, ['fixed', 'percent', 'free_shipping', 'free_product'], true) || trim((string)input('name')) === '' || (int)input('points_cost') < 1) { flash('error', 'Vyplňte názov, typ a počet bodov.'); redirect('/admin/odmeny'); }
        $data = ['name' => trim((string)input('name')), 'type' => $type, 'value' => (float)str_replace(',', '.', (string)input('value')), 'points_cost' => (int)input('points_cost'),
            'product_id' => $type === 'free_product' ? ((int)input('product_id') ?: null) : null, 'is_active' => empty($_POST['is_active']) && $id ? 0 : 1];
        $id ? DB::update('rewards', $data, 'id = ?', [$id]) : DB::insert('rewards', $data);
        flash('success', 'Odmena bola uložená.'); redirect('/admin/odmeny');
    }

    // ---------------------------------------------------------------- Nastavenia
    // ---------------------------------------------------------------- Newsletter
    private function findNewsletter(int $id): ?array
    {
        Newsletter::install();
        return DB::one('SELECT * FROM newsletters WHERE id = ?', [$id]);
    }
    public function newsletters(): void
    {
        Newsletter::install();
        $this->page('admin/newsletters', ['title' => 'Newsletter | Admin', 'adminNav' => 'newsletter',
            'subscribers' => count(Newsletter::audience()),
            'rows' => DB::all("SELECT n.*, (SELECT COUNT(*) FROM newsletter_mail_queue q WHERE q.newsletter_id = n.id AND q.status = 'sent') sent_n FROM newsletters n ORDER BY n.id DESC LIMIT 100")]);
    }
    public function newsletter(array $p): void
    {
        $n = $this->findNewsletter((int)$p['id']);
        if (!$n && (int)$p['id'] !== 0) { $this->notFound(); return; }
        $n ??= ['id' => 0, 'subject' => '', 'headline' => '', 'body' => '', 'banner' => '', 'product_ids' => '', 'button_text' => 'Pozrieť ponuku', 'button_url' => '', 'audience' => 'all', 'user_ids' => '', 'status' => 'draft'];
        $sel = implode(',', Newsletter::ids($n['product_ids'])) ?: '0';
        $this->page('admin/newsletter', ['title' => 'Newsletter | Admin', 'adminNav' => 'newsletter', 'n' => $n, 'stats' => Newsletter::stats((int)$n['id']),
            'products' => DB::all("SELECT id, name, price, old_price FROM products WHERE is_active = 1 AND (old_price > price OR id IN ($sel)) ORDER BY (id IN ($sel)) DESC, name LIMIT 300"),
            'customers' => Newsletter::audience()]);
    }
    public function newsletterSave(array $p): void
    {
        csrf_check();
        $id = (int)$p['id']; $n = $this->findNewsletter($id); $action = (string)input('action');
        if (!$n && $id !== 0) { $this->notFound(); return; }
        if ($n && $action === 'copy') {
            $copy = $n; unset($copy['id'], $copy['created_at']); $copy['status'] = 'draft';
            redirect('/admin/newsletter/' . DB::insert('newsletters', $copy));
        }
        if ($n && $n['status'] !== 'draft') redirect('/admin/newsletter/' . $id);

        $ids = array_map('intval', (array)($_POST['products'] ?? []));
        foreach (preg_split('/[\s,;]+/', (string)input('eans'), -1, PREG_SPLIT_NO_EMPTY) as $ean) {
            if ($pid = (int)DB::val('SELECT id FROM products WHERE ean = ? AND is_active = 1', [$ean])) $ids[] = $pid;
            else flash('error', 'Produkt s EAN ' . $ean . ' sa nenašiel.');
        }
        $url = trim((string)input('button_url'));
        $data = [
            'subject' => mb_substr((string)input('subject'), 0, 190) ?: 'Novinky z Dromika.sk',
            'headline' => mb_substr((string)input('headline'), 0, 190), 'body' => mb_substr((string)input('body'), 0, 5000),
            'button_text' => mb_substr((string)input('button_text'), 0, 80), 'button_url' => preg_match('~^https?://~i', $url) ? mb_substr($url, 0, 255) : '',
            'product_ids' => implode(',', array_slice(array_values(array_unique(array_filter($ids))), 0, 12)),
            'audience' => input('audience') === 'selected' ? 'selected' : 'all',
            'user_ids' => implode(',', Newsletter::emails(implode(',', array_filter((array)($_POST['users'] ?? []), 'is_string')))),
        ];
        if (!empty($_POST['remove_banner'])) $data['banner'] = '';
        $f = $_FILES['banner'] ?? null;
        if ($f && $f['error'] === UPLOAD_ERR_OK) {
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png'][@getimagesize($f['tmp_name'])['mime'] ?? ''] ?? null;
            if (!$ext || $f['size'] > 3 * 1024 * 1024) flash('error', 'Banner musí byť JPG alebo PNG do 3 MB.');
            else {
                $dir = ROOT . '/uploads/newsletter'; if (!is_dir($dir)) mkdir($dir, 0755, true);
                $data['banner'] = bin2hex(random_bytes(8)) . '.' . $ext;
                move_uploaded_file($f['tmp_name'], $dir . '/' . $data['banner']);
            }
        }
        if ($n) DB::update('newsletters', $data, 'id = ?', [$id]); else $id = (int)DB::insert('newsletters', $data);
        $n = $this->findNewsletter($id);

        if ($action === 'test') {
            $to = (string)input('test_email');
            $ok = Mailer::send($to, '[SKÚŠKA] ' . $n['subject'], Newsletter::render($n, (string)Auth::user()['first_name'], abs_url('/newsletter/odhlasit')));
            flash($ok ? 'success' : 'error', $ok ? 'Skúšobný e-mail bol odoslaný na ' . $to . '.' : 'Skúšobný e-mail sa nepodarilo odoslať.');
        } elseif ($action === 'send') {
            $count = Newsletter::enqueue($n);
            if (!$count) flash('error', 'Nie je komu poslať – žiadny z vybraných zákazníkov nemá súhlas so zasielaním noviniek.');
        } else flash('success', 'Koncept bol uložený.');
        redirect('/admin/newsletter/' . $id);
    }
    public function newsletterPreview(array $p): void
    {
        $n = $this->findNewsletter((int)$p['id']);
        if (!$n) { $this->notFound(); return; }
        echo View::partial('emails/wrapper', ['subject' => $n['subject'], 'body' => Newsletter::render($n, (string)Auth::user()['first_name'], '#')]);
    }
    public function newsletterBatch(array $p): void
    {
        csrf_check();
        $n = $this->findNewsletter((int)$p['id']);
        if (!$n || $n['status'] === 'draft') json_out(['error' => 'Kampaň sa neodosiela.'], 400);
        session_write_close();
        json_out(Newsletter::sendBatch($n));
    }

    public function settings(): void
    {
        $keys = array_keys(settings_defaults());
        $vals = []; foreach ($keys as $k) $vals[$k] = setting($k);
        $this->page('admin/settings', ['title' => 'Nastavenia | Admin', 'adminNav' => 'settings', 'v' => $vals]);
    }
    public function settingsSave(): void
    {
        csrf_check();
        $secret = ['packeta_api_password', 'stripe_secret_key', 'stripe_webhook_secret']; // prázdne pole = ponechať uložené
        if (($_POST['pay_stripe'] ?? '') === '1') {
            try { Stripe::ensureSchema(); }
            catch (Throwable $e) { Stripe::log('schema: ' . $e->getMessage()); $_POST['pay_stripe'] = '0'; flash('error', 'Stripe sa nepodarilo zapnúť – databázu sa nepodarilo upraviť (detail v storage/logs/stripe.log).'); }
        }
        if (($_POST['pay_invoice'] ?? '') === '1') {
            if (preg_replace('/^SK|[\s0]/', '', trim((string)($_POST['company_iban'] ?? ''))) === '') { $_POST['pay_invoice'] = '0'; flash('error', 'Platbu na faktúru možno zapnúť až po vyplnení IBAN.'); }
            else try { Orders::ensureSchema(); }
            catch (Throwable $e) { @file_put_contents(ROOT . '/storage/logs/error.log', date('c') . ' ' . $e . "\n", FILE_APPEND); $_POST['pay_invoice'] = '0'; flash('error', 'Platbu na faktúru sa nepodarilo zapnúť – databázu sa nepodarilo upraviť.'); }
        }
        foreach (array_keys(settings_defaults()) as $k) if (isset($_POST[$k]) && !(in_array($k, $secret, true) && trim((string)$_POST[$k]) === '')) set_setting($k, trim((string)$_POST[$k]));
        flash('success', 'Nastavenia boli uložené.'); redirect('/admin/nastavenia');
    }
}
