<?php
final class Mailer
{
    /** Červené tlačidlo do tela e-mailu. */
    public static function button(string $url, string $label): string
    {
        return '<p style="margin:28px 0 4px"><a href="' . e($url) . '" style="display:inline-block;background:#f85156;color:#ffffff;padding:14px 30px;border-radius:6px;text-decoration:none;font-weight:bold;font-size:15px">' . e($label) . '</a></p>';
    }

    public static function send(string $to, string $subject, string $html, array $extraHeaders = []): bool
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
        $from = config('mail.from'); $name = config('mail.from_name');
        $smtp = config('mail.smtp');
        $tpl = View::partial('emails/wrapper', ['subject' => $subject, 'body' => $html]);
        $subj = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers = [
            'MIME-Version: 1.0', 'Content-Type: text/html; charset=UTF-8', 'Content-Transfer-Encoding: base64',
            'From: =?UTF-8?B?' . base64_encode($name) . "?= <$from>", "Reply-To: " . setting('company_email'),
        ];
        $headers = array_merge($headers, $extraHeaders);
        $body = chunk_split(base64_encode($tpl), 76, "\r\n");
        $ok = false; $error = '';
        if (!empty($smtp['password'])) {
            $domain = substr(strrchr($from, '@'), 1);
            $data = implode("\r\n", array_merge($headers, ['To: <' . $to . '>', 'Subject: ' . $subj, 'Date: ' . date('r'), 'Message-ID: <' . bin2hex(random_bytes(12)) . "@$domain>"])) . "\r\n\r\n" . $body;
            try { Smtp::send($smtp, $from, $to, $data); $ok = true; }
            catch (Throwable $e) { $error = $e->getMessage(); }
        } elseif (!is_dev()) {
            $ok = @mail($to, $subj, $body, implode("\r\n", $headers));
        }
        // vo vývoji logujeme vždy, v produkcii len neúspešné (bez obsahu s kódmi)
        if (is_dev()) @file_put_contents(ROOT . '/storage/logs/mail.log', '[' . date('c') . "] TO: $to | $subject" . ($error ? " | $error" : '') . "\n" . strip_tags($html) . "\n-----\n", FILE_APPEND);
        elseif (!$ok) @file_put_contents(ROOT . '/storage/logs/mail.log', '[' . date('c') . "] NEODOSLANÉ: $to | $subject | $error\n", FILE_APPEND);
        return $ok || (is_dev() && empty($smtp['password']));
    }
}
