<?php
/** Minimálny SMTP klient (SSL/TLS, AUTH LOGIN) – odosielanie cez poštovú schránku. */
final class Smtp
{
    public static function send(array $c, string $from, string $to, string $data): void
    {
        $fp = @stream_socket_client('ssl://' . $c['host'] . ':' . (int)($c['port'] ?? 465), $errno, $err, 15);
        if (!$fp) throw new RuntimeException("SMTP: spojenie zlyhalo ($err)");
        stream_set_timeout($fp, 15);
        try {
            self::cmd($fp, null, 220);
            self::cmd($fp, 'EHLO ' . (parse_url((string)config('base_url'), PHP_URL_HOST) ?: 'localhost'), 250);
            self::cmd($fp, 'AUTH LOGIN', 334);
            self::cmd($fp, base64_encode($c['user']), 334);
            self::cmd($fp, base64_encode($c['password']), 235);
            self::cmd($fp, "MAIL FROM:<$from>", 250);
            self::cmd($fp, "RCPT TO:<$to>", 250);
            self::cmd($fp, 'DATA', 354);
            self::cmd($fp, preg_replace('/^\./m', '..', $data) . "\r\n.", 250);
            fwrite($fp, "QUIT\r\n");
        } finally { fclose($fp); }
    }

    private static function cmd($fp, ?string $line, int $expect): void
    {
        if ($line !== null) fwrite($fp, $line . "\r\n");
        do { $r = fgets($fp, 1024); } while ($r !== false && isset($r[3]) && $r[3] === '-');
        if ($r === false || (int)substr($r, 0, 3) !== $expect) throw new RuntimeException('SMTP: ' . trim((string)$r));
    }
}
