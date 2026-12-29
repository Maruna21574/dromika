<?php
/**
 * Minimálny klient Stripe Checkout Sessions s vlastnou platobnou stránkou (Payment Element, https://docs.stripe.com/payments/quickstart-checkout-sessions).
 * Kľúče sa zadávajú v Admin → Nastavenia; testovací/ostrý režim určuje samotný kľúč (sk_test_ / sk_live_).
 */
final class Stripe
{
    // verzia API a Stripe.js musia patriť k sebe
    private const API_VERSION = '2026-12-16.endive';
    public const JS_URL = 'https://js.stripe.com/endive/stripe.js';

    public static function publishableKey(): string { return trim((string)setting('stripe_publishable_key', '')); }
    public static function configured(): bool { return trim((string)setting('stripe_secret_key', '')) !== '' && self::publishableKey() !== ''; }
    public static function testMode(): bool { return str_contains((string)setting('stripe_secret_key', ''), '_test_'); }

    /** Či sa Stripe ponúka v pokladni. S testovacím kľúčom na ostrom webe ho vidí len admin. */
    public static function enabled(): bool
    {
        if (setting('pay_stripe') !== '1' || !self::configured()) return false;
        return !self::testMode() || is_dev() || Auth::isAdmin();
    }

    /** Doplní stĺpec a hodnotu 'stripe' do tabuľky orders (pri prvom zapnutí v admine). */
    public static function ensureSchema(): void
    {
        if (!DB::one("SHOW COLUMNS FROM orders LIKE 'stripe_id'")) {
            DB::pdo()->exec("ALTER TABLE orders MODIFY payment_method ENUM('gopay','stripe','cod','invoice') NOT NULL DEFAULT 'gopay', ADD stripe_id VARCHAR(100) NULL AFTER gopay_id");
        }
    }

    private static function call(string $method, string $path, ?array $body = null): array
    {
        $ch = curl_init('https://api.stripe.com' . $path);
        $h = ['Authorization: Bearer ' . trim((string)setting('stripe_secret_key')), 'Stripe-Version: ' . self::API_VERSION];
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_HTTPHEADER => $h, CURLOPT_CUSTOMREQUEST => $method]);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($body));
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($res === false) throw new RuntimeException('Stripe: ' . curl_error($ch));
        $data = json_decode($res, true) ?: [];
        if ($code >= 400) throw new RuntimeException("Stripe HTTP $code $method $path: " . ($data['error']['message'] ?? $res));
        return $data;
    }

    /** Vytvorí Checkout Session a vráti ['id'=>..., 'client_secret'=>...]. Platobné metódy sa riadia nastavením v Stripe Dashboarde. */
    public static function createSession(array $order): array
    {
        return self::call('POST', '/v1/checkout/sessions', [
            'mode' => 'payment',
            'ui_mode' => 'elements',
            'adaptive_pricing' => ['enabled' => 'false'], // platí sa vždy v eurách
            'locale' => 'sk',
            'customer_email' => $order['email'],
            'client_reference_id' => $order['number'],
            'metadata' => ['order_number' => $order['number']],
            'payment_intent_data' => ['metadata' => ['order_number' => $order['number']], 'description' => 'Objednávka č. ' . $order['number'] . ' – Dromika'],
            'line_items' => [['quantity' => 1, 'price_data' => ['currency' => 'eur', 'unit_amount' => cents($order['total']), 'product_data' => ['name' => 'Objednávka č. ' . $order['number']]]]],
            'return_url' => abs_url('/platba/navrat?order=' . $order['number'] . '&t=' . $order['access_token']),
        ]);
    }

    public static function session(string $id): array { return self::call('GET', '/v1/checkout/sessions/' . rawurlencode($id)); }

    /** Zneplatní starú nezaplatenú session, aby sa objednávka nedala uhradiť dvakrát. */
    public static function expire(string $id): void
    {
        try { self::call('POST', '/v1/checkout/sessions/' . rawurlencode($id) . '/expire', []); }
        catch (Throwable $e) {} // už je zaplatená alebo vypršala
    }

    /** Overí podpis webhooku (hlavička Stripe-Signature) a vráti udalosť, inak null. */
    public static function event(string $payload, string $header): ?array
    {
        $secret = trim((string)setting('stripe_webhook_secret', ''));
        if ($secret === '') return null;
        $time = 0; $sigs = [];
        foreach (explode(',', $header) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($k === 't') $time = (int)$v;
            if ($k === 'v1') $sigs[] = $v;
        }
        if (abs(time() - $time) > 300) return null;
        $expected = hash_hmac('sha256', $time . '.' . $payload, $secret);
        foreach ($sigs as $s) if (hash_equals($expected, $s)) return json_decode($payload, true) ?: null;
        return null;
    }

    public static function log(string $msg): void { @file_put_contents(ROOT . '/storage/logs/stripe.log', date('c') . ' ' . $msg . "\n", FILE_APPEND); }
}
