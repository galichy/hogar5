<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';
require BASE_PATH . '/app/helpers.php';

// Mismo comportamiento que app/bootstrap.php, pero sin cargar el .env:
// los tests unitarios no dependen de la configuración local.
if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $v = getenv($key);
        if ($v === false || $v === '') {
            return $default;
        }
        return match (strtolower($v)) {
            'true' => true, 'false' => false, 'null' => null, default => $v,
        };
    }
}
if (!function_exists('storage_path')) {
    function storage_path(string $sub = ''): string
    {
        $base = rtrim((string) env('STORAGE_PATH', BASE_PATH . '/storage'), '/\\');
        return $sub === '' ? $base : $base . '/' . ltrim($sub, '/');
    }
}
date_default_timezone_set('Europe/Madrid');
