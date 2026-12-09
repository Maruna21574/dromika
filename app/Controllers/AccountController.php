<?php
final class AccountController extends Controller
{
    private function myOrder(string $number): array
    {
        $u = Auth::require();
        $o = DB::one('SELECT * FROM orders WHERE number = ? AND user_id = ?', [$number, $u['id']]);
        if (!$o) { $this->notFound(); exit; }
        return $o;
    }

    public function dashboard(): void
    {
        $u = Auth::require();
        if ($u['role'] === 'admin') redirect('/admin');
        $this->view('account/dashboard', [
            'title' => 'Môj účet | Dromika', 'noindex' => true, 'tab' => 'dashboard', 'u' => $u,
            'orders' => DB::all('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 5', [$u['id']]),
            'stats' => DB::one("SELECT COUNT(*) n, COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total END),0) spent FROM orders WHERE user_id = ?", [$u['id']]),
            'next' => Loyalty::nextReward((int)$u['points']), 'rewards' => Loyalty::rewards(), 'vouchers' => Loyalty::availableVouchers((int)$u['id']),
        ]);
    }

    public function orders(): void
    {
        $u = Auth::require();
        $total = (int)DB::val('SELECT COUNT(*) FROM orders WHERE user_id = ?', [$u['id']]);
        $pg = pagination($total, (int)($_GET['page'] ?? 1), 10);
        $this->view('account/orders', ['title' => 'Moje objednávky | Dromika', 'noindex' => true, 'tab' => 'orders', 'pg' => $pg,
            'orders' => DB::all('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 10 OFFSET ' . (($pg['page'] - 1) * 10), [$u['id']])]);
    }

    public function order(array $p): void
    {
        $o = $this->myOrder($p['number']);
        $this->view('account/order', ['title' => 'Objednávka č. ' . $o['number'] . ' | Dromika', 'noindex' => true, 'tab' => 'orders', 'o' => $o, 'items' => Orders::items((int)$o['id'])]);
    }

    public function invoices(): void
    {
        $u = Auth::require();
        $this->view('account/invoices', ['title' => 'Faktúry | Dromika', 'noindex' => true, 'tab' => 'invoices',
            'orders' => DB::all('SELECT * FROM orders WHERE user_id = ? AND invoice_number IS NOT NULL ORDER BY invoice_issued_at DESC, id DESC', [$u['id']])]);
    }

    private function renderInvoice(array $o): void
    {
        if (!$o['invoice_number']) { flash('info', 'Faktúra bude k dispozícii po spracovaní objednávky.'); redirect('/ucet/objednavky/' . $o['number']); }
        View::render('account/invoice', ['o' => $o, 'inv' => Orders::invoiceData($o), 'title' => 'Faktúra ' . $o['invoice_number']], '');
    }
    public function invoice(array $p): void { $this->renderInvoice($this->myOrder($p['number'])); }
    public function invoiceByToken(array $p): void
    {
        $o = Orders::byNumber($p['number']);
        if (!$o || !hash_equals($o['access_token'], $p['token'])) { $this->notFound(); return; }
        $this->renderInvoice($o);
    }

    public function points(): void
    {
        $u = Auth::require();
        $this->view('account/points', ['title' => 'Vernostné body | Dromika', 'noindex' => true, 'tab' => 'points', 'u' => $u,
            'rewards' => Loyalty::rewards(), 'vouchers' => Loyalty::availableVouchers((int)$u['id']), 'next' => Loyalty::nextReward((int)$u['points']),
            'ledger' => DB::all('SELECT * FROM points_ledger WHERE user_id = ? ORDER BY id DESC LIMIT 30', [$u['id']]),
            'used' => DB::all("SELECT ur.code, ur.used_at, r.name FROM user_rewards ur JOIN rewards r ON r.id = ur.reward_id WHERE ur.user_id = ? AND ur.status = 'used' ORDER BY ur.used_at DESC LIMIT 10", [$u['id']])]);
    }

    public function redeem(): void
    {
        $u = Auth::require(); csrf_check();
        $r = Loyalty::redeem((int)$u['id'], (int)input('reward_id'));
        $r['ok'] ? flash('success', 'Odmena „' . $r['reward']['name'] . '“ je vaša! Poukaz ' . $r['code'] . ' môžete uplatniť v pokladni.') : flash('error', $r['error']);
        redirect('/ucet/body');
    }

    public function profile(): void
    {
        $u = Auth::require();
        $this->view('account/profile', ['title' => 'Môj profil | Dromika', 'noindex' => true, 'tab' => 'profile', 'u' => $u]);
    }

    public function saveProfile(): void
    {
        $u = Auth::require(); csrf_check();
        $d = [];
        foreach (['first_name', 'last_name', 'phone', 'street', 'city', 'zip', 'company', 'ico', 'dic', 'ic_dph'] as $k) $d[$k] = mb_substr(trim((string)($_POST[$k] ?? '')), 0, 160);
        if ($d['first_name'] === '' || $d['last_name'] === '') { flash('error', 'Meno a priezvisko sú povinné.'); redirect('/ucet/profil'); }
        $d['marketing_consent'] = empty($_POST['marketing']) ? 0 : 1;
        DB::update('users', $d, 'id = ?', [$u['id']]);
        flash('success', 'Profil bol uložený.'); redirect('/ucet/profil');
    }

    public function saveAvatar(): void
    {
        $u = Auth::require(); csrf_check();
        $dir = ROOT . '/uploads/avatars';
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        if (!empty($_POST['remove'])) {
            if ($u['avatar'] && is_file($dir . '/' . basename($u['avatar']))) @unlink($dir . '/' . basename($u['avatar']));
            DB::update('users', ['avatar' => ''], 'id = ?', [$u['id']]);
            flash('success', 'Fotka bola odstránená.'); redirect('/ucet/profil');
        }
        $f = $_FILES['avatar'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 4 * 1024 * 1024) { flash('error', 'Nahrajte obrázok do 4 MB.'); redirect('/ucet/profil'); }
        $info = @getimagesize($f['tmp_name']);
        $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
        if (!$ext) { flash('error', 'Povolené formáty: JPG, PNG, WEBP.'); redirect('/ucet/profil'); }
        $fn = $u['id'] . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        if ($u['avatar'] && is_file($dir . '/' . basename($u['avatar']))) @unlink($dir . '/' . basename($u['avatar']));
        move_uploaded_file($f['tmp_name'], $dir . '/' . $fn);
        DB::update('users', ['avatar' => $fn], 'id = ?', [$u['id']]);
        flash('success', 'Profilová fotka bola uložená.'); redirect('/ucet/profil');
    }

    public function changePassword(): void
    {
        $u = Auth::require(); csrf_check();
        if (!password_verify((string)($_POST['current'] ?? ''), $u['password_hash'])) flash('error', 'Aktuálne heslo nie je správne.');
        elseif (strlen((string)$_POST['password']) < 8 || $_POST['password'] !== ($_POST['password2'] ?? '')) flash('error', 'Nové heslo musí mať aspoň 8 znakov a obe polia sa musia zhodovať.');
        else { DB::update('users', ['password_hash' => password_hash($_POST['password'], PASSWORD_DEFAULT)], 'id = ?', [$u['id']]); flash('success', 'Heslo bolo zmenené.'); }
        redirect('/ucet/profil');
    }
}
