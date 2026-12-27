<?php
/** Verejné odhlásenie z newslettera. Overuje sa podpísaným tokenom z e-mailu (aj pre jedným klikom v poštovom klientovi). */
final class NewsletterController extends Controller
{
    public function unsubscribe(): void
    {
        $email = mb_strtolower(trim((string)($_GET['e'] ?? '')));
        $valid = $email !== '' && hash_equals(Newsletter::token($email), (string)($_GET['t'] ?? ''));
        $done = false;
        if ($valid && is_post()) { Newsletter::unsubscribe($email); $done = true; }
        $this->view('pages/unsubscribe', ['title' => 'Odhlásenie z noviniek | Dromika', 'noindex' => true, 'valid' => $valid, 'done' => $done]);
    }
}
