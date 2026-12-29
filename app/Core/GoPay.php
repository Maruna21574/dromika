<?php
/**
 * Minimálny klient GoPay REST API (https://doc.gopay.com).
 * Sandbox: https://gw.sandbox.gopay.com  |  Ostré: https://gate.gopay.cz
 */
final class GoPay
{
    public static function configured(): bool
    {
        $c = config('gopay');
        return !empty($c['goid']) && !empty($c['client_id']) && !empty($c['client_secret']);
    }
    /** Či sa GoPay ponúka v pokladni (vypínač je v Admin → Nastavenia). */
    public static function enabled(): bool { return setting('pay_gopay') === '1' && self::configured(); }
    private static function base(): string { return config('gopay.sandbox') ? 'https://gw.sandbox.gopay.com' : 'https://gate.gopay.cz'; }

    private static function call(string $method, string $path, $body = null, ?string $token = null, bool $basic = false): array
    {
        $ch = curl_init(self::base() . $path);
        $h = ['Accept: application/json'];
        if ($basic) { curl_setopt($ch, CURLOPT_USERPWD, config('gopay.client_id') . ':' . config('gopay.client_secret')); $h[] = 'Content-Type: application/x-www-form-urlencoded'; }
        elseif ($token) { $h[] = 'Authorization: Bearer ' . $token; $h[] = 'Content-Type: application/json'; }
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_HTTPHEADER => $h, CURLOPT_CUSTOMREQUEST => $method]);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($body) && !$basic ? json_encode($body) : $body);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        if ($res === false) throw new RuntimeException('GoPay: ' . $err);
        $data = json_decode($res, true) ?: [];
        if ($code >= 400) { @file_put_contents(ROOT . '/storage/logs/gopay.log', date('c') . " $method $path HTTP $code $res\n", FILE_APPEND); throw new RuntimeException('GoPay HTTP ' . $code); }
        return $data;
    }

    private static function token(): string
    {
        $t = $_SESSION['_gopay_token'] ?? null;
        if ($t && $t['exp'] > time() + 30) return $t['v'];
        $r = self::call('POST', '/api/oauth2/token', 'grant_type=client_credentials&scope=payment-create', null, true);
        $_SESSION['_gopay_token'] = ['v' => $r['access_token'], 'exp' => time() + (int)($r['expires_in'] ?? 1800)];
        return $r['access_token'];
    }

    /** Vytvorí platbu a vráti ['id'=>..., 'gw_url'=>...]. */
    public static function createPayment(array $order): array
    {
        $payload = [
            'payer' => [
                'allowed_payment_instruments' => ['PAYMENT_CARD', 'BANK_ACCOUNT', 'GOPAY'],
                'default_payment_instrument' => 'PAYMENT_CARD',
                'contact' => [
                    'first_name' => $order['first_name'], 'last_name' => $order['last_name'], 'email' => $order['email'],
                    'phone_number' => $order['phone'], 'city' => $order['city'], 'street' => $order['street'],
                    'postal_code' => $order['zip'], 'country_code' => 'SVK',
                ],
            ],
            'target' => ['type' => 'ACCOUNT', 'goid' => (int)config('gopay.goid')],
            'amount' => cents($order['total']),
            'currency' => 'EUR',
            'order_number' => $order['number'],
            'order_description' => 'Objednávka č. ' . $order['number'] . ' – Dromika',
            'items' => [['type' => 'ITEM', 'name' => 'Objednávka č. ' . $order['number'], 'amount' => cents($order['total']), 'count' => 1]],
            'callback' => [
                'return_url' => abs_url('/platba/navrat?order=' . $order['number'] . '&t=' . $order['access_token']),
                'notification_url' => abs_url('/platba/notifikacia?order=' . $order['number']),
            ],
            'lang' => 'SK',
        ];
        return self::call('POST', '/api/payments/payment', $payload, self::token());
    }

    public static function status(string $paymentId): array
    {
        return self::call('GET', '/api/payments/payment/' . rawurlencode($paymentId), null, self::token());
    }
}
