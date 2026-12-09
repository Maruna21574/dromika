<?php
/** Vernostný program: body, odmeny, poukazy. */
final class Loyalty
{
    public static function adjust(int $userId, int $delta, string $reason, ?int $orderId = null): void
    {
        if ($delta === 0) return;
        DB::insert('points_ledger', ['user_id' => $userId, 'order_id' => $orderId, 'delta' => $delta, 'reason' => $reason]);
        DB::exec('UPDATE users SET points = GREATEST(0, points + ?), points_lifetime = points_lifetime + ? WHERE id = ?', [$delta, max(0, $delta), $userId]);
        Auth::refresh();
    }

    /** Uvítací bonus za vytvorenie účtu. */
    public static function welcome(int $userId): void
    {
        $n = (int)setting('welcome_points', 0);
        if ($n > 0) self::adjust($userId, $n, 'Uvítací bonus za registráciu');
    }

    public static function rewards(): array
    {
        return DB::all('SELECT r.*, p.name AS product_name FROM rewards r LEFT JOIN products p ON p.id = r.product_id WHERE r.is_active = 1 ORDER BY r.points_cost');
    }

    public static function describe(array $r): string
    {
        return match ($r['type']) {
            'fixed' => 'Zľava ' . money($r['value']) . ' na nákup',
            'percent' => 'Zľava ' . rtrim(rtrim(number_format((float)$r['value'], 1, ',', ''), '0'), ',') . ' % na nákup',
            'free_shipping' => 'Doprava zdarma',
            'free_product' => 'Darček zadarmo' . (!empty($r['product_name']) ? ': ' . $r['product_name'] : ''),
        };
    }

    public static function nextReward(int $points): ?array
    {
        foreach (self::rewards() as $r) if ($r['points_cost'] > $points) return $r;
        return null;
    }

    /** Výmena bodov za poukaz. Vracia kód poukazu alebo chybu. */
    public static function redeem(int $userId, int $rewardId): array
    {
        try {
            return DB::transaction(function () use ($userId, $rewardId) {
                $u = DB::one('SELECT id, points FROM users WHERE id = ? FOR UPDATE', [$userId]);
                $r = DB::one('SELECT * FROM rewards WHERE id = ? AND is_active = 1', [$rewardId]);
                if (!$u || !$r) return ['ok' => false, 'error' => 'Odmena nie je dostupná.'];
                if ($u['points'] < $r['points_cost']) return ['ok' => false, 'error' => 'Nemáte dostatok bodov.'];
                $code = 'DR-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
                DB::insert('user_rewards', ['user_id' => $userId, 'reward_id' => $rewardId, 'code' => $code]);
                DB::exec('UPDATE users SET points = points - ? WHERE id = ?', [$r['points_cost'], $userId]);
                DB::insert('points_ledger', ['user_id' => $userId, 'delta' => -$r['points_cost'], 'reason' => 'Výmena za odmenu: ' . $r['name']]);
                Auth::refresh();
                return ['ok' => true, 'code' => $code, 'reward' => $r];
            });
        } catch (Throwable $e) { return ['ok' => false, 'error' => 'Odmenu sa nepodarilo uplatniť.']; }
    }

    public static function availableVouchers(int $userId): array
    {
        return DB::all("SELECT ur.id, ur.code, ur.created_at, r.name, r.type, r.value, r.product_id, r.description
            FROM user_rewards ur JOIN rewards r ON r.id = ur.reward_id
            WHERE ur.user_id = ? AND ur.status = 'available' ORDER BY ur.created_at DESC", [$userId]);
    }

    public static function voucher(int $userId, int $id): ?array
    {
        return DB::one("SELECT ur.id, ur.code, r.name, r.type, r.value, r.product_id FROM user_rewards ur
            JOIN rewards r ON r.id = ur.reward_id WHERE ur.id = ? AND ur.user_id = ? AND ur.status = 'available'", [$id, $userId]);
    }
}
