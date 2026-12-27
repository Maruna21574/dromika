<?php
/** Registrácia s overením e-mailu: účet vznikne až po zadaní kódu z e-mailu (dovtedy je len v session). */
final class Signup
{
    private const TTL = 900;      // platnosť kódu 15 minút
    private const TRIES = 5;
    private const MAX_SENDS = 5;

    public static function pending(): ?array { return $_SESSION['_signup'] ?? null; }

    public static function start(array $user, ?int $orderId = null): bool
    {
        $_SESSION['_signup'] = ['user' => $user, 'order_id' => $orderId, 'sends' => 0, 'tries' => 0, 'sent_at' => 0];
        return self::sendCode();
    }

    /** Pošle nový kód. Vracia false, ak treba počkať alebo sa e-mail nepodarilo odoslať. */
    public static function sendCode(): bool
    {
        $p = self::pending();
        if (!$p || time() - $p['sent_at'] < 60 || $p['sends'] >= self::MAX_SENDS) return false;
        $code = (string)random_int(100000, 999999);
        $_SESSION['_signup'] = ['code' => hash('sha256', $code), 'expires' => time() + self::TTL, 'tries' => 0, 'sends' => $p['sends'] + 1, 'sent_at' => time()] + $p;
        return Mailer::send($p['user']['email'], 'Overovací kód ' . $code . ' – Dromika',
            '<h2 style="margin:0 0 8px;color:#0b2455">Overte svoj e-mail</h2><p>Na dokončenie registrácie zadajte na webe tento kód:</p>'
            . '<p style="font-size:34px;font-weight:bold;letter-spacing:8px;color:#0b2455;margin:18px 0">' . $code . '</p>'
            . '<p>Kód platí 15 minút. Ak ste sa neregistrovali, e-mail ignorujte.</p>');
    }

    /** Overí kód a vytvorí účet. Vracia [id používateľa, id objednávky] alebo text chyby. */
    public static function verify(string $code): array|string
    {
        $p = self::pending();
        if (!$p) return 'Registrácia vypršala. Zaregistrujte sa prosím znova.';
        if ($p['tries'] >= self::TRIES) return 'Príliš veľa pokusov. Vyžiadajte si nový kód.';
        if (time() > $p['expires']) return 'Kód už neplatí. Vyžiadajte si nový.';
        if (!hash_equals($p['code'], hash('sha256', preg_replace('/\D/', '', $code)))) { $_SESSION['_signup']['tries']++; return 'Nesprávny kód.'; }
        if (DB::val('SELECT id FROM users WHERE email = ?', [$p['user']['email']])) { unset($_SESSION['_signup']); return 'Účet s týmto e-mailom už existuje – prihláste sa.'; }
        $id = (int)DB::insert('users', $p['user']);
        unset($_SESSION['_signup']);
        return [$id, $p['order_id']];
    }
}
