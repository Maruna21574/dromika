<?php
final class AuthController extends Controller
{
    private function afterLogin(array $u): never
    {
        $to = $_SESSION['_intended'] ?? null; unset($_SESSION['_intended']);
        if ($u['role'] === 'admin') redirect($to && str_starts_with($to, '/admin') ? $to : '/admin');
        redirect($to && str_starts_with($to, '/') && !str_starts_with($to, '//') ? $to : '/ucet');
    }

    public function loginForm(): void
    {
        if (Auth::check()) redirect('/ucet');
        $this->view('auth/login', ['title' => 'Prihlásenie | Dromika', 'noindex' => true]);
    }

    public function login(): void
    {
        csrf_check();
        $email = mb_strtolower(trim((string)input('email'))); $pw = (string)($_POST['password'] ?? '');
        if (Auth::tooManyAttempts()) { flash('error', 'Príliš veľa neúspešných pokusov. Skúste to znova o 15 minút.'); redirect('/prihlasenie'); }
        $u = DB::one('SELECT * FROM users WHERE email = ?', [$email]);
        if (!$u || !password_verify($pw, $u['password_hash'])) {
            Auth::recordFailure($email); keep_old(['email' => $email]);
            flash('error', 'Nesprávny e-mail alebo heslo.'); redirect('/prihlasenie');
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) DB::update('users', ['password_hash' => password_hash($pw, PASSWORD_DEFAULT)], 'id = ?', [$u['id']]);
        $cart = $_SESSION['cart'] ?? [];
        Auth::login($u);
        $_SESSION['cart'] = $cart;
        $this->afterLogin($u);
    }

    public function registerForm(): void
    {
        if (Auth::check()) redirect('/ucet');
        $this->view('auth/register', ['title' => 'Registrácia | Dromika', 'noindex' => true, 'rewards' => Loyalty::rewards()]);
        clear_old();
    }

    public function register(): void
    {
        csrf_check();
        $d = ['email' => mb_strtolower(trim((string)input('email'))), 'first_name' => trim((string)input('first_name')), 'last_name' => trim((string)input('last_name'))];
        $pw = (string)($_POST['password'] ?? '');
        $err = null;
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $err = 'Zadajte platný e-mail.';
        elseif ($d['first_name'] === '' || $d['last_name'] === '') $err = 'Vyplňte meno a priezvisko.';
        elseif (strlen($pw) < 8) $err = 'Heslo musí mať aspoň 8 znakov.';
        elseif ($pw !== (string)($_POST['password2'] ?? '')) $err = 'Heslá sa nezhodujú.';
        elseif (empty($_POST['terms'])) $err = 'Musíte súhlasiť s obchodnými podmienkami.';
        elseif (DB::val('SELECT id FROM users WHERE email = ?', [$d['email']])) $err = 'Účet s týmto e-mailom už existuje.';
        if ($err) { keep_old($d); flash('error', $err); redirect('/registracia'); }

        $id = DB::insert('users', $d + ['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'marketing_consent' => empty($_POST['marketing']) ? 0 : 1]);
        $cart = $_SESSION['cart'] ?? [];
        Auth::login(DB::one('SELECT * FROM users WHERE id = ?', [$id]));
        Loyalty::welcome((int)$id);
        $_SESSION['cart'] = $cart;
        Mailer::send($d['email'], 'Vitajte v Dromika', '<h2 style="margin:0 0 8px;color:#0b2455">Vitajte, ' . e($d['first_name']) . '!</h2><p>Váš účet je pripravený. Za každý nákup získavate body, ktoré môžete vymeniť za zľavy, dopravu zdarma alebo darčeky.</p><p><a href="' . e(abs_url('/vernostny-program')) . '">Zistiť viac o vernostnom programe</a></p>');
        flash('success', 'Registrácia prebehla úspešne. Vitajte v Dromika!');
        redirect('/ucet');
    }

    public function logout(): void { csrf_check(); Auth::logout(); flash('success', 'Boli ste odhlásený.'); redirect('/'); }

    public function forgotForm(): void { $this->view('auth/forgot', ['title' => 'Zabudnuté heslo | Dromika', 'noindex' => true]); }

    public function forgot(): void
    {
        csrf_check();
        $email = mb_strtolower(trim((string)input('email')));
        $u = DB::one('SELECT id FROM users WHERE email = ?', [$email]);
        if ($u) {
            $t = bin2hex(random_bytes(32));
            DB::update('users', ['reset_token' => hash('sha256', $t), 'reset_expires' => date('Y-m-d H:i:s', time() + 3600)], 'id = ?', [$u['id']]);
            Mailer::send($email, 'Obnova hesla – Dromika', '<h2 style="margin:0 0 8px;color:#0b2455">Obnova hesla</h2><p>Heslo si môžete zmeniť na tomto odkaze (platí 1 hodinu):</p><p><a href="' . e(abs_url('/obnova-hesla/' . $t)) . '">Nastaviť nové heslo</a></p><p>Ak ste o zmenu nežiadali, e-mail ignorujte.</p>');
        }
        flash('success', 'Ak účet s týmto e-mailom existuje, poslali sme naň odkaz na obnovu hesla.');
        redirect('/prihlasenie');
    }

    private function resetUser(string $t): ?array
    {
        return DB::one('SELECT * FROM users WHERE reset_token = ? AND reset_expires > NOW()', [hash('sha256', $t)]);
    }
    public function resetForm(array $p): void
    {
        if (!$this->resetUser($p['token'])) { flash('error', 'Odkaz na obnovu hesla je neplatný alebo vypršal.'); redirect('/zabudnute-heslo'); }
        $this->view('auth/reset', ['title' => 'Nové heslo | Dromika', 'noindex' => true, 'token' => $p['token']]);
    }
    public function reset(array $p): void
    {
        csrf_check();
        $u = $this->resetUser($p['token']);
        $pw = (string)($_POST['password'] ?? '');
        if (!$u) { flash('error', 'Odkaz na obnovu hesla je neplatný alebo vypršal.'); redirect('/zabudnute-heslo'); }
        if (strlen($pw) < 8 || $pw !== (string)($_POST['password2'] ?? '')) { flash('error', 'Heslo musí mať aspoň 8 znakov a obe polia sa musia zhodovať.'); redirect('/obnova-hesla/' . $p['token']); }
        DB::update('users', ['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'reset_token' => null, 'reset_expires' => null], 'id = ?', [$u['id']]);
        flash('success', 'Heslo bolo zmenené. Môžete sa prihlásiť.');
        redirect('/prihlasenie');
    }
}
