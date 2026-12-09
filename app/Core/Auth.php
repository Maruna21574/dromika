<?php
final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = $_SESSION['uid'] ?? null;
            self::$user = $id ? DB::one('SELECT * FROM users WHERE id = ?', [$id]) : null;
            if (!self::$user) unset($_SESSION['uid']);
        }
        return self::$user;
    }
    public static function id(): ?int { return self::user()['id'] ?? null; }
    public static function check(): bool { return self::user() !== null; }
    public static function isAdmin(): bool { return (self::user()['role'] ?? '') === 'admin'; }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$user['id'];
        self::$user = $user; self::$loaded = true;
        DB::exec('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);
    }
    public static function logout(): void
    {
        unset($_SESSION['uid']);
        session_regenerate_id(true);
        self::$user = null; self::$loaded = true;
    }
    public static function refresh(): void { self::$loaded = false; }

    public static function require(): array
    {
        $u = self::user();
        if (!$u) { $_SESSION['_intended'] = $_SERVER['REQUEST_URI']; flash('info', 'Pre pokračovanie sa prosím prihláste.'); redirect('/prihlasenie'); }
        return $u;
    }
    public static function requireAdmin(): array
    {
        $u = self::user();
        if (!$u) { $_SESSION['_intended'] = $_SERVER['REQUEST_URI']; redirect('/prihlasenie'); }
        if ($u['role'] !== 'admin') { http_response_code(403); View::render('pages/error', ['code' => 403, 'title' => 'Prístup zamietnutý', 'msg' => 'Na túto stránku nemáte oprávnenie.']); exit; }
        return $u;
    }

    // jednoduché obmedzenie pokusov o prihlásenie (10 pokusov / 15 min z jednej IP)
    public static function tooManyAttempts(): bool
    {
        return (int)DB::val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at > (NOW() - INTERVAL 15 MINUTE)', [client_ip()]) >= 10;
    }
    public static function recordFailure(string $email): void
    {
        DB::insert('login_attempts', ['ip' => client_ip(), 'email' => mb_substr($email, 0, 190)]);
        DB::exec('DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 1 DAY)');
    }
}
