<?php
date_default_timezone_set('Europe/Bratislava');
mb_internal_encoding('UTF-8');
require ROOT . '/app/Core/helpers.php';

if (!is_file(ROOT . '/config/config.php')) { http_response_code(500); exit('Chýba config/config.php (skopírujte config.sample.php).'); }
if (is_dev()) { ini_set('display_errors', '1'); error_reporting(E_ALL); } else { ini_set('display_errors', '0'); error_reporting(E_ALL & ~E_DEPRECATED); }

spl_autoload_register(function (string $c) {
    foreach (['Core', 'Controllers'] as $d) { $f = ROOT . "/app/$d/$c.php"; if (is_file($f)) { require $f; return; } }
});

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_name('dromika');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

set_exception_handler(function (Throwable $e) {
    @file_put_contents(ROOT . '/storage/logs/error.log', '[' . date('c') . '] ' . $e . "\n", FILE_APPEND);
    http_response_code(500);
    if (is_dev()) { echo '<pre style="padding:20px;white-space:pre-wrap">' . e((string)$e) . '</pre>'; return; }
    View::render('pages/error', ['code' => 500, 'title' => 'Niečo sa pokazilo', 'msg' => 'Ospravedlňujeme sa, na oprave už pracujeme. Skúste to prosím o chvíľu.']);
});

if (!isset($_GET['__ovf'])) header('X-Frame-Options: SAMEORIGIN');

$r = new Router();
require ROOT . '/app/routes.php';
$r->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
