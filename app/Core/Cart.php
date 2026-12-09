<?php
/** Košík uložený v session: [product_id => qty]. */
final class Cart
{
    public static function raw(): array { return $_SESSION['cart'] ??= []; }
    public static function count(): int { return array_sum(self::raw()); }

    public static function add(int $pid, int $qty = 1): array
    {
        $p = DB::one('SELECT id, stock, is_active FROM products WHERE id = ?', [$pid]);
        if (!$p || !$p['is_active']) return ['ok' => false, 'error' => 'Produkt nie je dostupný.'];
        $cur = $_SESSION['cart'][$pid] ?? 0;
        $new = min($cur + max(1, $qty), 99);
        if ($new > (int)$p['stock']) {
            if ((int)$p['stock'] <= 0) return ['ok' => false, 'error' => 'Produkt je momentálne vypredaný.'];
            $_SESSION['cart'][$pid] = (int)$p['stock'];
            return ['ok' => true, 'warn' => 'Na sklade je len ' . (int)$p['stock'] . ' ks.'];
        }
        $_SESSION['cart'][$pid] = $new;
        return ['ok' => true];
    }
    public static function set(int $pid, int $qty): void
    {
        if ($qty <= 0) { unset($_SESSION['cart'][$pid]); return; }
        $stock = (int)DB::val('SELECT stock FROM products WHERE id = ? AND is_active = 1', [$pid]);
        if ($stock <= 0) { unset($_SESSION['cart'][$pid]); return; }
        $_SESSION['cart'][$pid] = min($qty, $stock, 99);
    }
    public static function remove(int $pid): void { unset($_SESSION['cart'][$pid]); }
    public static function clear(): void { unset($_SESSION['cart'], $_SESSION['checkout_reward'], $_SESSION['cart_extra']); }

    /** @return array<int,array> riadky košíka s produktmi (neplatné sa odstránia) */
    public static function lines(): array
    {
        $raw = self::raw();
        if (!$raw) return [];
        $in = implode(',', array_fill(0, count($raw), '?'));
        $rows = DB::all("SELECT * FROM products WHERE id IN ($in) AND is_active = 1", array_keys($raw));
        $lines = [];
        foreach ($rows as $p) {
            $qty = min($raw[$p['id']], max(0, (int)$p['stock']));
            if ($qty <= 0) { unset($_SESSION['cart'][$p['id']]); continue; }
            if ($qty !== $raw[$p['id']]) $_SESSION['cart'][$p['id']] = $qty;
            $lines[] = ['product' => $p, 'qty' => $qty, 'total' => round($p['price'] * $qty, 2)];
        }
        foreach (array_diff_key($raw, array_column($rows, null, 'id')) as $pid => $_) unset($_SESSION['cart'][$pid]);
        return $lines;
    }
}
