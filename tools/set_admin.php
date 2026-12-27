<?php
/* Nastaví heslo administrátora:  php tools/set_admin.php "noveheslo"
   Do prihlásenia sa potom dá zadať „admin“ a toto heslo. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit('CLI only');
define('ROOT', dirname(__DIR__));
require ROOT . '/app/Core/helpers.php';
require ROOT . '/app/Core/DB.php';

$pw = (string)($argv[1] ?? '');
if (strlen($pw) < 8) exit("Pouzitie: php tools/set_admin.php \"heslo\" (min. 8 znakov)\n");
$hash = password_hash($pw, PASSWORD_DEFAULT);
$u = DB::one("SELECT id, email FROM users WHERE role = 'admin' ORDER BY id LIMIT 1");
if ($u) DB::update('users', ['password_hash' => $hash], 'id = ?', [$u['id']]);
else DB::insert('users', ['email' => 'admin@dromika.sk', 'password_hash' => $hash, 'first_name' => 'Správca', 'last_name' => 'Dromika', 'role' => 'admin']);
DB::exec('DELETE FROM login_attempts');
echo 'Hotovo. Prihlasenie: admin (alebo ' . ($u['email'] ?? 'admin@dromika.sk') . ")\n";
