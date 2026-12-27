<?php
/** Verejné odhlásenie z newslettera. Overuje sa podpísaným tokenom z e-mailu (aj pre jedným klikom v poštovom klientovi). */
final class NewsletterController extends Controller
{
    public function unsubscribe(): void
    {
        $id = (int)($_GET['u'] ?? 0);
        $valid = $id > 0 && hash_equals(Newsletter::token($id), (string)($_GET['t'] ?? ''));
        $done = false;
        if ($valid && is_post()) { DB::update('users', ['marketing_consent' => 0], 'id = ?', [$id]); $done = true; }
        $this->view('pages/unsubscribe', ['title' => 'Odhlásenie z noviniek | Dromika', 'noindex' => true, 'valid' => $valid, 'done' => $done]);
    }
}
