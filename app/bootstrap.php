<?php
declare(strict_types=1);

/**
 * Arranque común para web (public/index.php), CLI (bin/*) y deploy-hook.
 * Carga .env, autoload de Composer, zona horaria y manejo de errores.
 */

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/vendor/autoload.php';
require BASE_PATH . '/app/helpers.php';

if (is_file(BASE_PATH . '/.env')) {
    Dotenv\Dotenv::createUnsafeImmutable(BASE_PATH)->load();   // expone en getenv()/$_ENV
}

function env(string $key, mixed $default = null): mixed
{
    $v = $_ENV[$key] ?? getenv($key);
    if ($v === false || $v === null || $v === '') {
        return $default;
    }
    return match (strtolower((string) $v)) {
        'true'  => true,
        'false' => false,
        'null'  => null,
        default => $v,
    };
}

function storage_path(string $sub = ''): string
{
    $base = rtrim((string) env('STORAGE_PATH', BASE_PATH . '/storage'), '/\\');
    return $sub === '' ? $base : $base . '/' . ltrim($sub, '/');
}

date_default_timezone_set((string) env('APP_TIMEZONE', 'Europe/Madrid'));

$debug = (bool) env('APP_DEBUG', false);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', storage_path('logs/php-error.log'));
