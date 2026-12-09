<?php
final class ContactController extends Controller
{
    public const TOPICS = ['Otázka k objednávke', 'Otázka k produktu', 'Reklamácia alebo vrátenie', 'Spolupráca a veľkoobchod', 'Iné'];

    /** Žiadosť zákazníka o tovar, ktorý nie je v ponuke. */
    public function productRequest(): void
    {
        csrf_check();
        $back = $_SERVER['HTTP_REFERER'] ?? '/';
        $back = (parse_url($back, PHP_URL_HOST) ?: $_SERVER['HTTP_HOST']) === $_SERVER['HTTP_HOST'] ? $back : '/';
        if (trim((string)($_POST['website'] ?? '')) !== '') redirect($back);
        $f = [];
        foreach (['product', 'email', 'name', 'phone', 'qty'] as $k) $f[$k] = trim(mb_substr((string)($_POST[$k] ?? ''), 0, 1500));
        $err = [];
        if (mb_strlen($f['product']) < 3) $err[] = 'Napíšte, aký tovar hľadáte.';
        if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Zadajte platný e-mail.';
        if (empty($_POST['consent'])) $err[] = 'Potvrďte súhlas so spracovaním údajov.';
        if ($err) { flash('error', implode(' ', $err)); redirect($back); }
        $rows = '';
        foreach (['product' => 'Hľadaný tovar', 'qty' => 'Množstvo', 'name' => 'Meno', 'email' => 'E-mail', 'phone' => 'Telefón'] as $k => $l) $rows .= '<p><b>' . $l . ':</b> ' . nl2br(e($f[$k] ?: '–')) . '</p>';
        Mailer::send((string)setting('company_email'), 'Žiadosť o tovar: ' . mb_substr($f['product'], 0, 60), '<h2>Zákazník hľadá tovar, ktorý nie je v ponuke</h2>' . $rows);
        flash('success', 'Ďakujeme! Požiadavku sme prijali. Skúsime tovar zohnať a ozveme sa vám na e-mail s cenou a dostupnosťou.');
        redirect($back);
    }

    public function send(): void
    {
        csrf_check();
        if (trim((string)($_POST['website'] ?? '')) !== '') redirect('/kontakt'); // honeypot
        $f = [];
        foreach (['name', 'email', 'phone', 'topic', 'order', 'message'] as $k) $f[$k] = trim(mb_substr((string)($_POST[$k] ?? ''), 0, 3000));
        $err = [];
        if ($f['name'] === '') $err[] = 'Zadajte meno.';
        if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Zadajte platný e-mail.';
        if (mb_strlen($f['message']) < 10) $err[] = 'Napíšte nám správu (aspoň 10 znakov).';
        if (empty($_POST['consent'])) $err[] = 'Potvrďte súhlas so spracovaním údajov.';
        if (!in_array($f['topic'], self::TOPICS, true)) $f['topic'] = 'Iné';
        if ($err) { keep_old($f); flash('error', implode(' ', $err)); redirect('/kontakt#formular'); }
        $rows = '';
        foreach (['name' => 'Meno', 'email' => 'E-mail', 'phone' => 'Telefón', 'topic' => 'Téma', 'order' => 'Číslo objednávky', 'message' => 'Správa'] as $k => $l)
            $rows .= '<p><b>' . $l . ':</b> ' . nl2br(e($f[$k] ?: '–')) . '</p>';
        Mailer::send((string)setting('company_email'), 'Správa z webu: ' . $f['topic'], '<h2>Nová správa z kontaktného formulára</h2>' . $rows);
        flash('success', 'Ďakujeme, správu sme prijali. Odpovieme vám čo najskôr, spravidla do jedného pracovného dňa.');
        redirect('/kontakt');
    }
}
