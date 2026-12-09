<?php
declare(strict_types=1);
// vstavaný vývojový server PHP: statické súbory obslúži sám
if (PHP_SAPI === 'cli-server') {
    $p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($p !== '/' && is_file(__DIR__ . $p) && !str_ends_with($p, '.php')) return false;
}
define('ROOT', __DIR__);
require ROOT . '/app/bootstrap.php';
