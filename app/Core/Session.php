<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(Request $r): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $lifetime = (int) env('SESSION_LIFETIME_MIN', 43200) * 60;
        ini_set('session.gc_maxlifetime', (string) $lifetime);
        ini_set('session.use_strict_mode', '1');
        session_name('gh_sess');
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path'     => '/',
            'secure'   => (bool) env('SESSION_SECURE_COOKIE', $r->isSecure()),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $dir = storage_path('sessions');
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        session_save_path($dir);
        session_start();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /** Mensaje de un solo uso para la siguiente petición. */
    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    /** @return array<int,array{type:string,message:string}> */
    public static function pullFlash(): array
    {
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $f;
    }

    /** Valores antiguos de formulario tras un error de validación. */
    public static function flashInput(array $input): void
    {
        $_SESSION['_old'] = $input;
    }

    public static function old(string $key, string $default = ''): string
    {
        return (string) ($_SESSION['_old_current'][$key] ?? $default);
    }

    /** Llamar al inicio de cada petición: mueve _old a _old_current. */
    public static function ageFlashInput(): void
    {
        $_SESSION['_old_current'] = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
    }
}
