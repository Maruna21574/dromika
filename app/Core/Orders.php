<?php
/** Životný cyklus objednávky: vytvorenie, platba, stavy, body, faktúra. */
final class Orders
{
    public static function find(int $id): ?array { return DB::one('SELECT * FROM orders WHERE id = ?', [$id]); }
    public static function byNumber(string $n): ?array { return DB::one('SELECT * FROM orders WHERE number = ?', [$n]); }
    public static function items(int $orderId): array { return DB::all('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$orderId]); }

    public static function create(array $f, array $lines, array $q, ?int $userId, ?array $voucher): array
    {
        return DB::transaction(function () use ($f, $lines, $q, $userId, $voucher) {
            // zamkni produkty a skontroluj sklad
            foreach ($lines as $l) {
                $p = DB::one('SELECT stock, is_active FROM products WHERE id = ? FOR UPDATE', [$l['product']['id']]);
                if (!$p || !$p['is_active'] || $p['stock'] < $l['qty']) throw new RuntimeException('Produkt „' . $l['product']['name'] . '“ už nie je v požadovanom množstve skladom.');
            }
            if ($voucher) {
                $v = DB::one("SELECT id FROM user_rewards WHERE id = ? AND status = 'available' FOR UPDATE", [$voucher['id']]);
                if (!$v) throw new RuntimeException('Zvolený poukaz už nie je platný.');
            }
            $id = DB::insert('orders', [
                'number' => 'TMP' . bin2hex(random_bytes(6)), 'access_token' => bin2hex(random_bytes(20)), 'user_id' => $userId,
                'status' => 'pending', 'payment_status' => 'unpaid', 'payment_method' => $f['payment'],
                'shipping_method' => $f['shipping'], 'shipping_label' => Pricing::SHIPPING[$f['shipping']]['label'], 'pickup_point' => $f['pickup_point'] ?? '',
                'subtotal' => $q['subtotal'], 'shipping_price' => $q['shipping'], 'payment_fee' => $q['fee'], 'discount' => $q['discount'], 'total' => $q['total'],
                'points_earned' => $userId ? $q['points'] : 0, 'user_reward_id' => $voucher['id'] ?? null,
                'email' => $f['email'], 'phone' => $f['phone'], 'first_name' => $f['first_name'], 'last_name' => $f['last_name'],
                'street' => $f['street'], 'city' => $f['city'], 'zip' => $f['zip'], 'country' => 'SK',
                'company' => $f['company'] ?? '', 'ico' => $f['ico'] ?? '', 'dic' => $f['dic'] ?? '', 'ic_dph' => $f['ic_dph'] ?? '',
                'note' => mb_substr($f['note'] ?? '', 0, 1500),
            ]);
            $number = date('y') . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
            DB::update('orders', ['number' => $number], 'id = ?', [$id]);

            foreach ($lines as $l) {
                $p = $l['product'];
                DB::insert('order_items', ['order_id' => $id, 'product_id' => $p['id'], 'ean' => $p['ean'], 'name' => $p['name'], 'qty' => $l['qty'], 'unit_price' => $p['price'], 'cost' => $p['cost_price'] ?? null, 'vat_rate' => $p['vat_rate']]);
                DB::exec('UPDATE products SET stock = stock - ?, sold_count = sold_count + ? WHERE id = ?', [$l['qty'], $l['qty'], $p['id']]);
            }
            if (!empty($q['gift'])) {
                $g = $q['gift'];
                DB::insert('order_items', ['order_id' => $id, 'product_id' => $g['id'], 'ean' => $g['ean'], 'name' => $g['name'] . ' (darček)', 'qty' => 1, 'unit_price' => 0, 'cost' => $g['cost_price'] ?? null, 'vat_rate' => $g['vat_rate'], 'is_gift' => 1]);
                DB::exec('UPDATE products SET stock = GREATEST(0, stock - 1) WHERE id = ?', [$g['id']]);
            }
            if ($voucher) DB::update('user_rewards', ['status' => 'used', 'order_id' => $id, 'used_at' => date('Y-m-d H:i:s')], 'id = ?', [$voucher['id']]);
            return self::find($id);
        });
    }

    /** Doplní hodnotu 'invoice' do tabuľky orders (pri prvom zapnutí v admine). */
    public static function ensureSchema(): void
    {
        $col = DB::one("SHOW COLUMNS FROM orders LIKE 'payment_method'");
        if (!str_contains((string)$col['Type'], "'invoice'")) DB::pdo()->exec("ALTER TABLE orders MODIFY payment_method ENUM('gopay','stripe','cod','invoice') NOT NULL DEFAULT 'gopay'");
    }

    /** Platba prijatá (platobná brána alebo manuálne). Idempotentné aj pri súbežnom návrate zákazníka a webhooku. */
    public static function markPaid(int $id): void
    {
        $o = self::find($id);
        if (!$o || $o['payment_status'] === 'paid') return;
        $changed = DB::exec("UPDATE orders SET payment_status = 'paid', paid_at = ?, status = ? WHERE id = ? AND payment_status <> 'paid'",
            [date('Y-m-d H:i:s'), $o['status'] === 'pending' ? 'processing' : $o['status'], $id]);
        if (!$changed) return;
        self::awardPoints($id);
        self::ensureInvoice($id);
        self::sendConfirmation($id);
    }

    public static function awardPoints(int $id): void
    {
        $o = self::find($id);
        if (!$o || $o['points_awarded'] || !$o['user_id'] || $o['points_earned'] <= 0) return;
        if ($o['payment_status'] !== 'paid') return;
        DB::update('orders', ['points_awarded' => 1], 'id = ?', [$id]);
        Loyalty::adjust((int)$o['user_id'], (int)$o['points_earned'], 'Nákup – objednávka č. ' . $o['number'], $id);
    }

    public static function setStatus(int $id, string $status): void
    {
        $o = self::find($id);
        if (!$o || $o['status'] === $status || !isset(ORDER_STATUS[$status])) return;

        if ($status === 'cancelled') {
            DB::transaction(function () use ($o, $id) {
                foreach (self::items($id) as $it) if ($it['product_id']) DB::exec('UPDATE products SET stock = stock + ?, sold_count = GREATEST(0, sold_count - ?) WHERE id = ?', [$it['qty'], $it['is_gift'] ? 0 : $it['qty'], $it['product_id']]);
                if ($o['user_reward_id']) DB::exec("UPDATE user_rewards SET status = 'available', order_id = NULL, used_at = NULL WHERE id = ?", [$o['user_reward_id']]);
                if ($o['points_awarded'] && $o['user_id']) { Loyalty::adjust((int)$o['user_id'], -(int)$o['points_earned'], 'Storno objednávky č. ' . $o['number'], $id); DB::update('orders', ['points_awarded' => 0], 'id = ?', [$id]); }
                DB::update('orders', ['status' => 'cancelled'], 'id = ?', [$id]);
            });
            return;
        }
        if ($o['status'] === 'cancelled') { // oživenie zrušenej objednávky nepodporujeme (zložitá práca so skladom)
            throw new RuntimeException('Zrušenú objednávku nie je možné obnoviť. Vytvorte novú.');
        }
        DB::update('orders', ['status' => $status], 'id = ?', [$id]);
        if ($status === 'completed' && $o['payment_method'] === 'cod' && $o['payment_status'] !== 'paid') {
            self::markPaid($id); // dobierka je uhradená pri prevzatí
        }
        if ($status === 'shipped') self::sendShipped($id);
    }

    public static function ensureInvoice(int $id): ?string
    {
        return DB::transaction(function () use ($id) {
            $o = DB::one('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$id]);
            if (!$o) return null;
            if ($o['invoice_number']) return $o['invoice_number'];
            $year = date('Y');
            $key = "invoice_seq_$year";
            $row = DB::one('SELECT `value` FROM settings WHERE `key` = ? FOR UPDATE', [$key]);
            $seq = $row ? (int)$row['value'] + 1 : 1;
            set_setting($key, (string)$seq);
            $num = $year . str_pad((string)$seq, 5, '0', STR_PAD_LEFT);
            DB::update('orders', ['invoice_number' => $num, 'invoice_issued_at' => date('Y-m-d'),
                'invoice_due_at' => date('Y-m-d', strtotime('+' . (int)setting('invoice_due_days') . ' days'))], 'id = ?', [$id]);
            return $num;
        });
    }

    /** Rozpis DPH pre faktúru. */
    public static function invoiceData(array $o): array
    {
        $rows = []; $gross = [];
        foreach (self::items((int)$o['id']) as $it) {
            $line = round($it['unit_price'] * $it['qty'], 2);
            $rows[] = ['name' => $it['name'], 'ean' => $it['ean'], 'qty' => $it['qty'], 'unit' => (float)$it['unit_price'], 'vat' => (float)$it['vat_rate'], 'total' => $line];
            $k = (string)(float)$it['vat_rate']; $gross[$k] = ($gross[$k] ?? 0) + $line;
        }
        $vatDef = (string)(float)setting('default_vat');
        foreach ([['Doprava – ' . $o['shipping_label'], $o['shipping_price']], ['Poplatok za dobierku', $o['payment_fee']]] as [$n, $v]) {
            if ((float)$v > 0) { $rows[] = ['name' => $n, 'ean' => '', 'qty' => 1, 'unit' => (float)$v, 'vat' => (float)$vatDef, 'total' => (float)$v]; $gross[$vatDef] = ($gross[$vatDef] ?? 0) + $v; }
        }
        $sumGross = array_sum($gross);
        $disc = (float)$o['discount'];
        if ($disc > 0) $rows[] = ['name' => 'Zľava (vernostná odmena)', 'ean' => '', 'qty' => 1, 'unit' => -$disc, 'vat' => null, 'total' => -$disc];
        // zľava sa rozloží pomerne na sadzby DPH
        $sum = []; $left = $disc;
        $keys = array_keys($gross);
        foreach ($keys as $i => $k) {
            $share = $i === count($keys) - 1 ? $left : ($sumGross > 0 ? round($disc * $gross[$k] / $sumGross, 2) : 0);
            $left -= $share;
            $g = round($gross[$k] - $share, 2);
            $rate = (float)$k; $base = round($g / (1 + $rate / 100), 2);
            $sum[$k] = ['rate' => $rate, 'base' => $base, 'vat' => round($g - $base, 2), 'gross' => $g];
        }
        ksort($sum);
        return ['rows' => $rows, 'vat' => array_values($sum), 'total' => (float)$o['total']];
    }

    // ---- e-maily ----------------------------------------------------------
    public static function sendConfirmation(int $id): void
    {
        $o = self::find($id); if (!$o) return;
        $items = self::items($id);
        $link = abs_url('/objednavka/dakujeme/' . $o['number'] . '?t=' . $o['access_token']);
        $rows = '';
        foreach ($items as $it) {
            $file = $it['product_id'] ? (string)DB::val('SELECT image FROM products WHERE id = ?', [$it['product_id']]) : '';
            $rows .= '<tr><td width="64" style="padding:10px 0;border-bottom:1px solid #eef1f6"><img src="' . e(abs_url(product_img($file))) . '" width="52" height="52" alt="" style="display:block;object-fit:contain;border:1px solid #eef1f6;border-radius:10px;background:#ffffff"></td>'
                . '<td style="padding:10px 8px;border-bottom:1px solid #eef1f6;line-height:1.4">' . e($it['name']) . '<br><span style="color:#6b7a99;font-size:13px">' . (int)$it['qty'] . ' ks</span></td>'
                . '<td align="right" style="border-bottom:1px solid #eef1f6;font-weight:bold;white-space:nowrap">' . money($it['unit_price'] * $it['qty']) . '</td></tr>';
        }
        $pay = $o['payment_status'] === 'paid' ? 'Platbu sme v poriadku prijali.' : match ($o['payment_method']) {
            'cod' => 'Platba prebehne pri prevzatí zásielky (dobierka).',
            'invoice' => 'Sumu uhraďte, prosím, prevodom na účet do dátumu splatnosti na faktúre.',
            default => 'Platba čaká na dokončenie.',
        };
        $bank = $o['payment_method'] === 'invoice' && $o['payment_status'] !== 'paid'
            ? '<p style="margin:0 0 24px;padding:14px 16px;background:#f6f8fc;line-height:1.7">IBAN: <strong>' . e(Pricing::iban()) . '</strong><br>Variabilný symbol: <strong>' . e($o['number']) . '</strong><br>Suma: <strong>' . money($o['total']) . '</strong>' . ($o['invoice_due_at'] ? '<br>Splatnosť: <strong>' . d($o['invoice_due_at']) . '</strong>' : '') . '</p>' : '';
        $invoice = $o['invoice_number'] ? '<p><a href="' . e(abs_url('/faktura/' . $o['number'] . '/' . $o['access_token'])) . '">Zobraziť faktúru č. ' . e($o['invoice_number']) . '</a></p>' : '';
        $label = 'font-size:11px;font-weight:bold;letter-spacing:1px;color:#7a89a8;text-transform:uppercase';
        $line = static fn(string $n, string $v) => '<tr><td colspan="2" style="padding-top:8px;color:#5d6b86">' . $n . '</td><td align="right" style="padding-top:8px;white-space:nowrap">' . $v . '</td></tr>';
        $html = '<h1 style="margin:0 0 10px;font-size:24px;line-height:1.3;color:#0b2455">Ďakujeme za objednávku</h1>'
            . '<p style="margin:0 0 24px">Dobrý deň ' . e($o['first_name']) . ', vašu objednávku sme prijali. ' . $pay . '</p>' . $bank
            . '<table width="100%" cellspacing="0" style="background:#f6f8fc;border-left:4px solid #0b2455;margin-bottom:24px"><tr>'
            . '<td style="padding:14px 16px"><span style="' . $label . '">Objednávka</span><br><strong style="color:#0b2455">' . e($o['number']) . '</strong></td>'
            . '<td style="padding:14px 16px"><span style="' . $label . '">Dátum</span><br><strong style="color:#0b2455">' . date('j. n. Y', strtotime($o['created_at'])) . '</strong></td>'
            . '<td style="padding:14px 16px"><span style="' . $label . '">Platba</span><br><strong style="color:#0b2455">' . match ($o['payment_method']) { 'cod' => 'Dobierka', 'invoice' => 'Na faktúru', default => 'Online' } . '</strong></td></tr></table>'
            . '<table width="100%" cellspacing="0" style="font-size:14px">' . $rows
            . $line('Doprava', $o['shipping_price'] > 0 ? money($o['shipping_price']) : 'Zadarmo')
            . ($o['payment_fee'] > 0 ? $line('Dobierka', money($o['payment_fee'])) : '')
            . ($o['discount'] > 0 ? $line('Zľava', '−' . money($o['discount'])) : '')
            . '<tr><td colspan="2" style="padding-top:14px;border-bottom:2px solid #0b2455;padding-bottom:12px;font-size:16px"><strong>Spolu s DPH</strong></td><td align="right" style="padding-top:14px;padding-bottom:12px;border-bottom:2px solid #0b2455;font-size:20px;color:#0b2455;white-space:nowrap"><strong>' . money($o['total']) . '</strong></td></tr></table>'
            . '<p style="margin:24px 0 0"><span style="' . $label . '">Doručenie</span><br><strong style="color:#0b2455">' . e($o['shipping_label']) . '</strong><br>'
            . ($o['pickup_point'] ? e($o['pickup_point']) : e(trim($o['first_name'] . ' ' . $o['last_name'])) . '<br>' . e($o['street']) . ', ' . e(trim($o['zip'] . ' ' . $o['city']))) . '</p>'
            . ($o['points_earned'] > 0 && $o['user_id'] ? '<p>Za túto objednávku získate <strong>' . (int)$o['points_earned'] . ' bodov</strong> vernostného programu.</p>' : '')
            . Mailer::button($link, 'Zobraziť objednávku') . $invoice;
        Mailer::send($o['email'], 'Potvrdenie objednávky č. ' . $o['number'] . ' – Dromika', $html);

        // upozornenie pre predajcu (nie znova pri prevzatej dobierke)
        if ($o['payment_method'] === 'cod' && $o['payment_status'] === 'paid') return;
        $admin = '<h2 style="margin:0 0 8px;color:#0b2455">Nová objednávka č. ' . e($o['number']) . '</h2>'
            . '<p>' . e(trim($o['first_name'] . ' ' . $o['last_name'])) . '<br>' . e($o['phone']) . ' · ' . e($o['email']) . '<br>'
            . e($o['street']) . ', ' . e(trim($o['zip'] . ' ' . $o['city'])) . '</p>'
            . '<p>' . e($o['shipping_label']) . ($o['pickup_point'] ? ': ' . e($o['pickup_point']) : '') . '<br>' . ($o['payment_method'] === 'invoice' && $o['payment_status'] !== 'paid' ? '<strong>Platba na faktúru – zatiaľ neuhradená.</strong>' : $pay) . '</p>'
            . (!empty($o['note']) ? '<p>Poznámka: ' . nl2br(e($o['note'])) . '</p>' : '')
            . '<table width="100%" cellspacing="0" style="font-size:14px">' . $rows
            . '<tr><td colspan="2" style="padding-top:14px;font-size:17px"><strong>Spolu</strong></td><td align="right" style="padding-top:14px;font-size:22px;color:#f85156;white-space:nowrap"><strong>' . money($o['total']) . '</strong></td></tr></table>';
        Mailer::send((string)(setting('orders_email') ?: setting('company_email')), 'Nová objednávka č. ' . $o['number'] . ' – ' . money($o['total']), $admin);
    }
    public static function sendShipped(int $id): void
    {
        self::ensureInvoice($id); // faktúra vzniká najneskôr pri odoslaní
        $o = self::find($id); if (!$o) return;
        $html = '<h2 style="margin:0 0 8px;color:#0b2455">Objednávka č. ' . e($o['number']) . ' bola odoslaná</h2><p>Vaša zásielka je na ceste.'
            . ($o['tracking_number'] ? ' Číslo zásielky: <strong>' . e($o['tracking_number']) . '</strong>.' : '') . '</p>'
            . ($o['invoice_number'] ? '<p><a href="' . e(abs_url('/faktura/' . $o['number'] . '/' . $o['access_token'])) . '">Zobraziť faktúru č. ' . e($o['invoice_number']) . '</a></p>' : '');
        Mailer::send($o['email'], 'Objednávka č. ' . $o['number'] . ' bola odoslaná', $html);
    }
}
