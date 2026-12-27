<?php
final class CheckoutController extends Controller
{
    private function formDefaults(): array
    {
        $u = Auth::user() ?: [];
        $f = ['email' => '', 'first_name' => '', 'last_name' => '', 'phone' => '', 'street' => '', 'city' => '', 'zip' => '', 'company' => '', 'ico' => '', 'dic' => '', 'ic_dph' => '', 'note' => '', 'pickup_point' => '', 'marketing' => ''];
        foreach ($f as $k => $_) $f[$k] = old($k, $u[$k] ?? '');
        $f['shipping'] = old('shipping', 'courier'); $f['payment'] = old('payment', Pricing::defaultPayment()); if (!Pricing::onlineAvailable()) $f['payment'] = 'cod'; $f['reward'] = old('reward', '');
        return $f;
    }

    private function voucher(?string $id): ?array
    {
        return ($id && Auth::check()) ? Loyalty::voucher((int)Auth::id(), (int)$id) : null;
    }

    public function show(): void
    {
        $lines = Cart::lines();
        if (!$lines) { flash('info', 'Váš košík je prázdny.'); redirect('/kosik'); }
        $f = $this->formDefaults();
        $v = $this->voucher($f['reward']);
        $q = Pricing::quote($lines, $f['shipping'], $f['payment'], $v);
        $this->view('cart/checkout', ['title' => 'Pokladňa | Dromika', 'noindex' => true, 'lines' => $lines, 'q' => $q, 'f' => $f,
            'vouchers' => Auth::check() ? Loyalty::availableVouchers((int)Auth::id()) : [], 'errors' => $_SESSION['_errors'] ?? []]);
        unset($_SESSION['_errors']); clear_old();
    }

    public function recalc(): void
    {
        csrf_check();
        $lines = Cart::lines();
        $ship = isset(Pricing::SHIPPING[$_POST['shipping'] ?? '']) ? $_POST['shipping'] : 'courier';
        $pay = isset(Pricing::PAYMENT[$_POST['payment'] ?? '']) ? $_POST['payment'] : Pricing::defaultPayment();
        if (!Pricing::onlineAvailable()) $pay = 'cod';
        $q = Pricing::quote($lines, $ship, $pay, $this->voucher($_POST['reward'] ?? ''));
        json_out(['html' => View::partial('cart/_summary', ['lines' => $lines, 'q' => $q, 'ship' => $ship])]);
    }

    public function submit(): void
    {
        csrf_check();
        $lines = Cart::lines();
        if (!$lines) redirect('/kosik');
        $f = [];
        foreach (['email', 'first_name', 'last_name', 'phone', 'street', 'city', 'zip', 'company', 'ico', 'dic', 'ic_dph', 'note', 'pickup_point', 'shipping', 'payment', 'reward', 'marketing'] as $k) $f[$k] = trim((string)($_POST[$k] ?? ''));
        if (!empty($_SESSION['cart_extra'])) { $f['note'] = mb_substr(trim($f['note'] . "
[Tovar mimo ponuky – potvrdiť cenu]
" . implode("
", array_map(fn($x) => '- ' . $x['text'] . ' (' . $x['qty'] . ')', $_SESSION['cart_extra']))), 0, 1500); }
        $errors = [];
        if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Zadajte platný e-mail.';
        foreach (['first_name' => 'meno', 'last_name' => 'priezvisko', 'street' => 'ulicu a číslo', 'city' => 'mesto'] as $k => $l) if ($f[$k] === '') $errors[$k] = "Zadajte $l.";
        if (!preg_match('/^\+?[0-9 ]{9,16}$/', $f['phone'])) $errors['phone'] = 'Zadajte platné telefónne číslo.';
        if (!preg_match('/^\d{3}\s?\d{2}$/', $f['zip'])) $errors['zip'] = 'PSČ v tvare 811 01.';
        if (!isset(Pricing::SHIPPING[$f['shipping']])) $errors['shipping'] = 'Vyberte dopravu.';
        if ($f['shipping'] === 'zilina' && !isset($errors['zip']) && !Pricing::inZilinaRegion($f['zip'])) $errors['zip'] = 'Toto PSČ nie je v Žilinskom kraji. Zvoľte inú dopravu.';
        if (!isset(Pricing::PAYMENT[$f['payment']])) $errors['payment'] = 'Vyberte spôsob platby.';
        if ($f['payment'] === 'gopay' && !Pricing::onlineAvailable()) $errors['payment'] = 'Online platbu ešte pripravujeme. Vyberte dobierku.';
        if ($f['shipping'] === 'packeta' && $f['pickup_point'] === '') $errors['pickup_point'] = 'Zadajte výdajné miesto Zásielkovne.';
        if (empty($_POST['terms'])) $errors['terms'] = 'Musíte súhlasiť s obchodnými podmienkami.';
        $createAccount = !Auth::check() && !empty($_POST['create_account']);
        $pw = (string)($_POST['password'] ?? '');
        if ($createAccount) {
            if (strlen($pw) < 8) $errors['password'] = 'Heslo musí mať aspoň 8 znakov.';
            if (DB::val('SELECT id FROM users WHERE email = ?', [$f['email']])) $errors['email'] = 'Účet s týmto e-mailom už existuje – prihláste sa.';
        }
        if ($errors) { keep_old($f); $_SESSION['_errors'] = $errors; flash('error', 'Skontrolujte prosím označené polia.'); redirect('/pokladna'); }

        $userId = Auth::id();
        $voucher = $this->voucher($f['reward']);
        $q = Pricing::quote($lines, $f['shipping'], $f['payment'], $voucher);
        try { $order = Orders::create($f, $lines, $q, $userId, $voucher); }
        catch (PDOException $e) { @file_put_contents(ROOT . '/storage/logs/error.log', date('c') . ' ' . $e . "
", FILE_APPEND); keep_old($f); flash('error', 'Objednávku sa nepodarilo uložiť. Skúste to prosím znova.'); redirect('/pokladna'); }
        catch (RuntimeException $e) { keep_old($f); flash('error', $e->getMessage()); redirect('/kosik'); }

        Cart::clear();
        if (!empty($_POST['marketing'])) {
            try { Newsletter::subscribe($f['email'], $f['first_name']); } // nesmie zhodiť hotovú objednávku
            catch (Throwable $e) { @file_put_contents(ROOT . '/storage/logs/error.log', date('c') . ' ' . $e . "\n", FILE_APPEND); }
        }
        $_SESSION['last_order'] = $order['number'];
        $verify = $createAccount && Signup::start(['email' => mb_strtolower($f['email']), 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'first_name' => $f['first_name'], 'last_name' => $f['last_name'],
            'phone' => $f['phone'], 'street' => $f['street'], 'city' => $f['city'], 'zip' => $f['zip'], 'company' => $f['company'], 'ico' => $f['ico'], 'dic' => $f['dic'], 'ic_dph' => $f['ic_dph'], 'marketing_consent' => empty($_POST['marketing']) ? 0 : 1], (int)$order['id']);
        if ($f['payment'] === 'cod') {
            Orders::sendConfirmation((int)$order['id']);
            if ($verify) { flash('success', 'Objednávku č. ' . $order['number'] . ' sme prijali. Na vytvorenie účtu ešte zadajte kód z e-mailu.'); redirect('/overenie'); }
            redirect('/objednavka/dakujeme/' . $order['number'] . '?t=' . $order['access_token']);
        }
        $this->startPayment($order);
    }

    private function startPayment(array $order): never
    {
        if (GoPay::enabled()) {
            try {
                $p = GoPay::createPayment($order);
                DB::update('orders', ['gopay_id' => (string)$p['id']], 'id = ?', [$order['id']]);
                redirect($p['gw_url']);
            } catch (Throwable $e) {
                @file_put_contents(ROOT . '/storage/logs/gopay.log', date('c') . ' ' . $e->getMessage() . "\n", FILE_APPEND);
                flash('error', 'Platobnú bránu sa nepodarilo spustiť. Objednávku môžete uhradiť neskôr.');
                redirect('/objednavka/dakujeme/' . $order['number'] . '?t=' . $order['access_token']);
            }
        }
        if (is_dev()) redirect('/platba/demo/' . $order['number'] . '?t=' . $order['access_token']);
        flash('error', 'Online platby momentálne nie sú dostupné.');
        redirect('/objednavka/dakujeme/' . $order['number'] . '?t=' . $order['access_token']);
    }

    private function ownedOrder(string $number, ?string $token = null): ?array
    {
        $o = Orders::byNumber($number);
        if (!$o) return null;
        $t = $token ?? (string)($_GET['t'] ?? '');
        if (hash_equals($o['access_token'], $t)) return $o;
        if (Auth::check() && $o['user_id'] == Auth::id()) return $o;
        return null;
    }

    public function thanks(array $p): void
    {
        $o = $this->ownedOrder($p['number']);
        if (!$o) { $this->notFound(); return; }
        $this->view('cart/thanks', ['title' => 'Ďakujeme za objednávku | Dromika', 'noindex' => true, 'o' => $o, 'items' => Orders::items((int)$o['id'])]);
    }

    /** Návrat zo GoPay – overíme stav platby priamo v GoPay (nikdy neveríme parametrom v URL). */
    public function paymentReturn(): void
    {
        $o = Orders::byNumber((string)($_GET['order'] ?? ''));
        if (!$o || !hash_equals($o['access_token'], (string)($_GET['t'] ?? ''))) { $this->notFound(); return; }
        $this->syncGoPay($o);
        redirect('/objednavka/dakujeme/' . $o['number'] . '?t=' . $o['access_token']);
    }

    public function paymentNotify(): void
    {
        $o = Orders::byNumber((string)($_GET['order'] ?? ''));
        if ($o) $this->syncGoPay($o);
        http_response_code(200); echo 'OK';
    }

    private function syncGoPay(array $o): void
    {
        if (!$o['gopay_id'] || !GoPay::enabled()) return;
        try {
            $s = GoPay::status($o['gopay_id']);
            if (($s['order_number'] ?? '') !== $o['number']) return;
            switch ($s['state'] ?? '') {
                case 'PAID': Orders::markPaid((int)$o['id']); break;
                case 'CANCELED': case 'TIMEOUTED': if ($o['payment_status'] === 'unpaid') DB::update('orders', ['payment_status' => 'failed'], 'id = ?', [$o['id']]); break;
                case 'REFUNDED': case 'PARTIALLY_REFUNDED': DB::update('orders', ['payment_status' => 'refunded'], 'id = ?', [$o['id']]); break;
            }
        } catch (Throwable $e) { @file_put_contents(ROOT . '/storage/logs/gopay.log', date('c') . ' sync: ' . $e->getMessage() . "\n", FILE_APPEND); }
    }

    public function retry(array $p): void
    {
        $o = $this->ownedOrder($p['number']);
        if (!$o || $o['payment_status'] === 'paid' || $o['status'] === 'cancelled' || $o['payment_method'] !== 'gopay') { $this->notFound(); return; }
        $this->startPayment($o);
    }

    // ---- DEMO brána (len v dev režime bez GoPay prístupov) ----------------------
    public function demo(array $p): void
    {
        $o = $this->ownedOrder($p['number']);
        if (!is_dev() || GoPay::enabled() || !$o) { $this->notFound(); return; }
        $this->view('cart/demo_pay', ['title' => 'Demo platobná brána', 'noindex' => true, 'o' => $o]);
    }
    public function demoPost(array $p): void
    {
        csrf_check();
        $o = $this->ownedOrder($p['number'], (string)($_POST['t'] ?? ''));
        if (!is_dev() || GoPay::enabled() || !$o) { $this->notFound(); return; }
        if (($_POST['result'] ?? '') === 'pay') Orders::markPaid((int)$o['id']);
        else DB::update('orders', ['payment_status' => 'failed'], 'id = ?', [$o['id']]);
        redirect('/objednavka/dakujeme/' . $o['number'] . '?t=' . $o['access_token']);
    }
}
