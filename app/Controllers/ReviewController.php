<?php
/** Hodnotenia produktov – pridať môže len prihlásený zákazník, ktorý si produkt reálne objednal. */
class ReviewController extends Controller
{
    public function submit(array $p): void
    {
        csrf_check();
        $u = Auth::require();
        $prod = DB::one('SELECT id, slug FROM products WHERE slug = ?', [$p['slug']]);
        if (!$prod) { $this->notFound(); return; }
        $back = '/produkt/' . $prod['slug'] . '#hodnotenia';
        $order = DB::one("SELECT o.id FROM orders o JOIN order_items i ON i.order_id = o.id WHERE o.user_id = ? AND i.product_id = ? AND i.is_gift = 0 AND o.status <> 'cancelled' ORDER BY o.id DESC LIMIT 1", [$u['id'], $prod['id']]);
        if (!$order) { flash('error', 'Produkt môžu hodnotiť len zákazníci, ktorí si ho u nás objednali.'); redirect($back); }
        $rating = (int)($_POST['rating'] ?? 0); $body = trim(mb_substr((string)($_POST['body'] ?? ''), 0, 1500)); $title = trim(mb_substr((string)($_POST['title'] ?? ''), 0, 120));
        if ($rating < 1 || $rating > 5 || mb_strlen($body) < 5) { flash('error', 'Vyberte počet hviezdičiek a napíšte aspoň krátky komentár.'); redirect($back); }
        $author = trim($u['first_name'] . ' ' . mb_substr((string)$u['last_name'], 0, 1)) . (!empty($u['last_name']) ? '.' : '');
        DB::run('INSERT INTO reviews (product_id, user_id, order_id, rating, title, body, author, status) VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE rating = VALUES(rating), title = VALUES(title), body = VALUES(body), status = \'approved\', created_at = NOW()',
            [$prod['id'], $u['id'], $order['id'], $rating, $title, $body, $author ?: 'Zákazník', 'approved']);
        flash('success', 'Ďakujeme za hodnotenie!');
        redirect($back);
    }
}
