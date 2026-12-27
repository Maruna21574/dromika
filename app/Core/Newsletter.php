<?php
/* Newsletter: kampane, fronta príjemcov a odhlásenie. Posiela sa len so súhlasom: účty (marketing_consent) a odberatelia z pokladne. */
final class Newsletter
{
    public static function install(): void
    {
        DB::exec("CREATE TABLE IF NOT EXISTS newsletters (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            subject VARCHAR(190) NOT NULL, headline VARCHAR(190) NOT NULL DEFAULT '', body TEXT NULL,
            banner VARCHAR(120) NOT NULL DEFAULT '', product_ids VARCHAR(500) NOT NULL DEFAULT '',
            button_text VARCHAR(80) NOT NULL DEFAULT '', button_url VARCHAR(255) NOT NULL DEFAULT '',
            audience VARCHAR(10) NOT NULL DEFAULT 'all', user_ids TEXT NULL,
            status VARCHAR(10) NOT NULL DEFAULT 'draft',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        DB::exec("CREATE TABLE IF NOT EXISTS newsletter_mail_queue (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            newsletter_id INT UNSIGNED NOT NULL, email VARCHAR(190) NOT NULL,
            status VARCHAR(10) NOT NULL DEFAULT 'queued', sent_at DATETIME NULL,
            UNIQUE KEY uq (newsletter_id, email), INDEX (newsletter_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        self::installSubscribers();
    }

    /** Odberatelia bez účtu (súhlas z pokladne). */
    private static function installSubscribers(): void
    {
        DB::exec("CREATE TABLE IF NOT EXISTS newsletter_subscribers (
            email VARCHAR(190) NOT NULL PRIMARY KEY, first_name VARCHAR(80) NOT NULL DEFAULT '',
            active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public static function subscribe(string $email, string $firstName): void
    {
        $email = mb_strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return;
        // kto má účet, tomu platí nastavenie v účte
        if ($id = DB::val('SELECT id FROM users WHERE email = ?', [$email])) { DB::update('users', ['marketing_consent' => 1], 'id = ?', [$id]); return; }
        self::installSubscribers();
        DB::exec('INSERT INTO newsletter_subscribers (email, first_name) VALUES (?, ?) ON DUPLICATE KEY UPDATE active = 1, first_name = VALUES(first_name)', [$email, mb_substr($firstName, 0, 80)]);
    }

    public static function unsubscribe(string $email): void
    {
        self::installSubscribers();
        DB::exec('UPDATE users SET marketing_consent = 0 WHERE email = ?', [$email]);
        DB::exec('UPDATE newsletter_subscribers SET active = 0 WHERE email = ?', [$email]);
    }

    /** Všetci so súhlasom, kľúčom je e-mail. Pri zhode s účtom rozhoduje súhlas v účte. */
    public static function audience(): array
    {
        self::installSubscribers();
        $out = [];
        foreach (DB::all("SELECT email, first_name, last_name FROM users WHERE marketing_consent = 1
            UNION ALL SELECT s.email, s.first_name, '' FROM newsletter_subscribers s WHERE s.active = 1 AND NOT EXISTS (SELECT 1 FROM users u WHERE u.email = s.email)
            ORDER BY last_name, first_name") as $r) $out[mb_strtolower($r['email'])] = $r;
        return $out;
    }

    public static function emails(?string $csv): array
    {
        return array_values(array_unique(array_filter(array_map(fn($e) => mb_strtolower(trim($e)), explode(',', (string)$csv)))));
    }

    public static function ids(?string $csv): array
    {
        return array_values(array_unique(array_filter(array_map('intval', explode(',', (string)$csv)))));
    }

    // ---- odhlásenie -------------------------------------------------------
    private static function secret(): string
    {
        static $s = null;
        if ($s === null && ($s = (string)setting('newsletter_secret', '')) === '') { $s = bin2hex(random_bytes(24)); set_setting('newsletter_secret', $s); }
        return $s;
    }
    public static function token(string $email): string { return substr(hash_hmac('sha256', 'unsub:' . mb_strtolower($email), self::secret()), 0, 32); }
    public static function unsubscribeUrl(string $email): string { return abs_url('/newsletter/odhlasit?e=' . rawurlencode($email) . '&t=' . self::token($email)); }

    // ---- obsah e-mailu ----------------------------------------------------
    public static function products(array $n): array
    {
        $ids = self::ids($n['product_ids'] ?? '');
        if (!$ids) return [];
        $in = implode(',', $ids);
        return DB::all("SELECT id, name, slug, image, price, old_price FROM products WHERE id IN ($in) AND is_active = 1 ORDER BY FIELD(id, $in)");
    }

    public static function render(array $n, string $firstName, string $unsubscribeUrl): string
    {
        $html = '';
        if ($n['banner'] !== '') $html .= '<img src="' . e(abs_url('/uploads/newsletter/' . $n['banner'])) . '" width="528" alt="" style="display:block;width:100%;height:auto;border:0;border-radius:14px;margin:0 0 24px">';
        if ($n['headline'] !== '') $html .= '<h1 style="margin:0 0 12px;font-size:28px;line-height:1.25;color:#0b2455;text-align:center">' . e($n['headline']) . '</h1>'
            . '<div style="width:56px;height:4px;background:#f85156;margin:0 auto 20px;font-size:0;line-height:0">&nbsp;</div>';
        $html .= '<p style="margin:0 0 14px">Dobrý deň' . ($firstName !== '' ? ' ' . e($firstName) : '') . ',</p>';
        if (trim((string)$n['body']) !== '') $html .= '<p style="margin:0 0 20px">' . nl2br(e(trim($n['body']))) . '</p>';

        if ($products = self::products($n)) {
            $html .= '<table width="100%" cellpadding="0" cellspacing="0" style="table-layout:fixed">';
            foreach (array_chunk($products, 2) as $row) {
                $html .= '<tr>';
                foreach ($row as $p) {
                    $link = abs_url('/produkt/' . $p['slug']);
                    $sale = (float)$p['old_price'] > (float)$p['price'];
                    $pct = $sale ? (int)round((1 - $p['price'] / $p['old_price']) * 100) : 0;
                    $html .= '<td width="50%" valign="top" align="center" style="padding:6px">'
                        . '<table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e1e7f0;border-radius:14px"><tr><td align="center" style="padding:14px 10px 16px">'
                        . '<div style="height:24px;line-height:24px">' . ($pct > 0 ? '<span style="display:inline-block;background:#f85156;color:#ffffff;font-weight:bold;font-size:13px;padding:0 10px;border-radius:12px">−' . $pct . ' %</span>' : '&nbsp;') . '</div>'
                        . '<a href="' . e($link) . '"><img src="' . e(abs_url(product_img($p['image']))) . '" width="150" height="150" alt="" style="display:block;margin:8px auto;object-fit:contain;border:0"></a>'
                        . '<div style="height:60px;overflow:hidden;font-size:13px;line-height:20px"><a href="' . e($link) . '" style="color:#0b2455;text-decoration:none;font-weight:bold">' . e($p['name']) . '</a></div>'
                        . '<div style="margin-top:8px"><span style="font-size:20px;font-weight:bold;color:' . ($sale ? '#e03e43' : '#0b2455') . '">' . money($p['price']) . '</span>'
                        . ($sale ? ' <span style="font-size:13px;color:#8a96b0;text-decoration:line-through">' . money($p['old_price']) . '</span>' : '') . '</div>'
                        . '<a href="' . e($link) . '" style="display:inline-block;margin-top:10px;background:#0b2455;color:#ffffff;text-decoration:none;font-weight:bold;font-size:13px;padding:9px 20px;border-radius:6px">Kúpiť</a>'
                        . '</td></tr></table></td>';
                }
                if (count($row) === 1) $html .= '<td width="50%">&nbsp;</td>';
                $html .= '</tr>';
            }
            $html .= '</table>';
        }
        if ($n['button_text'] !== '') $html .= '<div style="text-align:center">' . Mailer::button($n['button_url'] ?: abs_url('/produkty'), $n['button_text']) . '</div>';
        return $html . '<p style="margin:32px 0 0;padding-top:16px;border-top:1px solid #e1e7f0;font-size:12px;color:#8a96b0;text-align:center">Tento e-mail ste dostali, lebo ste súhlasili so zasielaním noviniek z Dromika.sk. Ceny platia v čase odoslania.<br>'
            . '<a href="' . e($unsubscribeUrl) . '" style="color:#8a96b0">Odhlásiť odber</a></p>';
    }

    public static function deliver(array $n, array $user): bool
    {
        $url = self::unsubscribeUrl($user['email']);
        return Mailer::send($user['email'], $n['subject'], self::render($n, (string)$user['first_name'], $url),
            ['List-Unsubscribe: <' . $url . '>', 'List-Unsubscribe-Post: List-Unsubscribe=One-Click']);
    }

    // ---- odosielanie po dávkach --------------------------------------------
    public static function recipients(array $n): array
    {
        $all = self::audience();
        if ($n['audience'] === 'selected') $all = array_intersect_key($all, array_flip(self::emails($n['user_ids'])));
        return array_values($all);
    }

    public static function enqueue(array $n): int
    {
        $list = self::recipients($n);
        foreach ($list as $u) DB::exec('INSERT IGNORE INTO newsletter_mail_queue (newsletter_id, email) VALUES (?, ?)', [$n['id'], $u['email']]);
        if ($list) DB::update('newsletters', ['status' => 'sending'], 'id = ?', [$n['id']]);
        return count($list);
    }

    public static function stats(int $id): array
    {
        $s = ['total' => 0, 'queued' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0, 'sending' => 0];
        foreach (DB::all('SELECT status, COUNT(*) c FROM newsletter_mail_queue WHERE newsletter_id = ? GROUP BY status', [$id]) as $r) { $s[$r['status']] = (int)$r['c']; $s['total'] += (int)$r['c']; }
        return $s;
    }

    public static function sendBatch(array $n, int $limit = 3, ?callable $send = null): array
    {
        $send ??= [self::class, 'deliver'];
        $rows = DB::all("SELECT id, email FROM newsletter_mail_queue WHERE newsletter_id = ? AND status = 'queued' ORDER BY id LIMIT " . (int)$limit, [$n['id']]);
        // súhlas sa overuje znova – príjemca sa mohol medzitým odhlásiť
        $allowed = $rows ? self::audience() : [];
        foreach ($rows as $q) {
            DB::exec("UPDATE newsletter_mail_queue SET status = 'sending' WHERE id = ?", [$q['id']]);
            $u = $allowed[mb_strtolower($q['email'])] ?? null;
            $status = !$u ? 'skipped' : ($send($n, $u) ? 'sent' : 'failed');
            DB::exec('UPDATE newsletter_mail_queue SET status = ?, sent_at = NOW() WHERE id = ?', [$status, $q['id']]);
        }
        $s = self::stats((int)$n['id']);
        if ($s['queued'] === 0) DB::update('newsletters', ['status' => 'sent'], 'id = ?', [$n['id']]);
        return $s;
    }
}
