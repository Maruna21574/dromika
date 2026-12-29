<?php
/** Výpočet cien košíka: doprava, poplatky, zľavy z odmien, body. */
final class Pricing
{
    public const SHIPPING = [
        'local'   => ['label' => 'Rozvoz zadarmo – Martin, Žilina, Turiec', 'desc' => 'Bývate v Martine, Žiline alebo okolí? Privezieme zadarmo', 'setting' => null],
        'courier' => ['label' => 'Kuriér na adresu', 'desc' => 'Doručenie do 1–3 pracovných dní', 'setting' => 'ship_courier'],
        'packeta' => ['label' => 'Zásielkovňa – výdajné miesto', 'desc' => 'Vyzdvihnutie na vami zvolenom mieste', 'setting' => 'ship_packeta'],
    ];
    public const PAYMENT = [
        'gopay'  => ['label' => 'Platba online (GoPay)', 'desc' => 'Platobná karta, Apple Pay, Google Pay, rýchly prevod'],
        'stripe' => ['label' => 'Platba kartou online', 'desc' => 'Karta, Apple Pay, Google Pay'],
        'cod'   => ['label' => 'Dobierka', 'desc' => 'Platba pri prevzatí zásielky'],
        'invoice' => ['label' => 'Na faktúru (pre firmy)', 'desc' => 'Bankovým prevodom do dátumu splatnosti, len s IČO'],
    ];

    private const PROVIDERS = ['gopay' => 'GoPay', 'stripe' => 'Stripe'];

    /** Zapnuté a nastavené platobné brány (vypínače sú v Admin → Nastavenia). */
    public static function gateways(): array
    {
        return array_keys(array_filter(['gopay' => GoPay::enabled(), 'stripe' => Stripe::enabled()]));
    }
    public static function onlineAvailable(): bool { return self::gateways() !== []; }
    public static function defaultPayment(): string { return self::gateways()[0] ?? 'cod'; }
    public static function available(string $method): bool
    {
        if ($method === 'invoice') return self::invoiceEnabled();
        return $method === 'cod' || in_array($method, self::gateways(), true);
    }

    /** IBAN firmy; prázdny alebo vzorový (samé nuly) sa považuje za nevyplnený. */
    public static function iban(): string
    {
        $iban = trim((string)setting('company_iban'));
        return preg_replace('/^SK|[\s0]/', '', $iban) === '' ? '' : $iban;
    }
    /** Platba na faktúru sa ponúka len so zapnutým vypínačom a vyplneným IBAN. */
    public static function invoiceEnabled(): bool { return setting('pay_invoice') === '1' && self::iban() !== ''; }
    /** Spôsoby platby mimo platobnej brány. */
    public static function offline(string $method): bool { return $method === 'cod' || $method === 'invoice'; }

    /** Názov brány do textov pre zákazníka. Kartovú bránu nemenujeme, preto môže byť prázdny aj pri zapnutej online platbe. */
    public static function providerNames(): string { return in_array('gopay', self::gateways(), true) ? 'GoPay' : ''; }

    /** Spôsob platby uloženej objednávky tak, ako ho vidí zákazník. */
    public static function customerLabel(string $method): string { return match ($method) { 'cod' => 'Dobierka', 'invoice' => 'Faktúra – bankovým prevodom', 'gopay' => 'Platba online (GoPay)', default => 'Platba kartou online' }; }

    /** Krátky názov spôsobu platby pre administráciu. */
    public static function methodName(string $method): string { return self::PROVIDERS[$method] ?? ($method === 'invoice' ? 'Na faktúru' : 'Dobierka'); }

    public static function shippingPrice(string $method): float
    {
        if ($method === 'local') return 0.0; // vlastný rozvoz je vždy zadarmo
        return (float)setting(self::SHIPPING[$method]['setting'] ?? 'ship_courier');
    }

    /** PSČ rozvozu: Žilina a okolie (010–013, 015) a Turiec (036, 038, 039). */
    public static function inLocalArea(string $zip): bool { return (bool)preg_match('/^(01[01235]|03[689])\d{2}$/', str_replace(' ', '', $zip)); }

    public static function quote(array $lines, string $ship = 'courier', string $pay = 'gopay', ?array $userReward = null): array
    {
        $subtotal = 0.0;
        foreach ($lines as $l) $subtotal += $l['total'];
        $subtotal = round($subtotal, 2);

        $shipping = self::shippingPrice($ship);
        $freeFrom = (float)setting('free_shipping_from');
        $freeShip = $subtotal >= $freeFrom;
        $discount = 0.0; $gift = null; $rewardLabel = null;

        if ($userReward) {
            $rewardLabel = $userReward['name'];
            switch ($userReward['type']) {
                case 'fixed':   $discount = min((float)$userReward['value'], $subtotal); break;
                case 'percent': $discount = round($subtotal * (float)$userReward['value'] / 100, 2); break;
                case 'free_shipping': $freeShip = true; break;
                case 'free_product':
                    if ($userReward['product_id']) $gift = DB::one('SELECT * FROM products WHERE id = ?', [$userReward['product_id']]);
                    break;
            }
        }
        if ($freeShip) $shipping = 0.0;
        $fee = $pay === 'cod' ? (float)setting('cod_fee') : 0.0;
        $total = round(max(0, $subtotal - $discount) + $shipping + $fee, 2);
        $points = (int)floor(max(0, $subtotal - $discount) * (float)setting('points_per_euro'));

        return [
            'subtotal' => $subtotal, 'shipping' => $shipping, 'fee' => $fee, 'discount' => round($discount, 2),
            'total' => $total, 'points' => $points, 'gift' => $gift, 'reward_label' => $rewardLabel,
            'free_from' => $freeFrom, 'missing_for_free' => max(0, round($freeFrom - $subtotal, 2)),
            'free_shipping' => $freeShip,
        ];
    }
}
