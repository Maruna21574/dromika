<?php
final class Mailer
{
    public static function send(string $to, string $subject, string $html): bool
    {
        $from = config('mail.from'); $name = config('mail.from_name');
        $tpl = View::partial('emails/wrapper', ['subject' => $subject, 'body' => $html]);
        $headers = [
            'MIME-Version: 1.0', 'Content-Type: text/html; charset=UTF-8',
            'From: =?UTF-8?B?' . base64_encode($name) . "?= <$from>", "Reply-To: " . setting('company_email'),
        ];
        $ok = false;
        if (!is_dev()) $ok = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $tpl, implode("\r\n", $headers));
        if (is_dev() || !$ok) {
            @file_put_contents(ROOT . '/storage/logs/mail.log', '[' . date('c') . "] TO: $to | $subject\n" . strip_tags($html) . "\n-----\n", FILE_APPEND);
        }
        return $ok || is_dev();
    }
}
