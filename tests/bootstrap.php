<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';
require BASE_PATH . '/app/helpers.php';

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed { $v = getenv($key); return $v === false ? $default : $v; }
}
