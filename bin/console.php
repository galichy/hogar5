<?php
declare(strict_types=1);

/**
 * Comandos de administración (CLI):
 *
 *   php bin/console.php create-staff <tenant_slug> <email> <nombre> [tenant_admin|tenant_agent]
 *   php bin/console.php create-superadmin <email> <nombre>
 *   php bin/console.php tenant:update <slug> display_name="Mi Delegación" brand_primary_hex=#0D47A1 \
 *          contact_phone=956000000 contact_whatsapp=34600000000 contact_email=... default_locale=es \
 *          enabled_locales=es,ca,va,eu,gl,en,fr
 *
 * Nunca se piden contraseñas por consola: se imprime un enlace de un solo uso
 * (48 h) para que el usuario fije la suya y configure el 2FA.
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Modules\Auth\Services\TokenService;
use Ramsey\Uuid\Uuid;

$out = static fn (string $m) => fwrite(STDOUT, $m . PHP_EOL);
$fail = static function (string $m): never {
    fwrite(STDERR, 'ERROR: ' . $m . PHP_EOL);
    exit(1);
};
$cmd = $argv[1] ?? 'help';

/** Enlace base del tenant para los enlaces impresos. */
$tenantUrl = static function (array $t): string {
    $url = rtrim((string) env('APP_URL', 'http://localhost'), '/');
    $base = (string) env('APP_BASE_DOMAIN', 'localhost');
    if ($t['slug'] !== env('DEFAULT_TENANT_SLUG', 'principal')) {
        $url = preg_replace('#//([^/:]+)#', '//' . $t['slug'] . '.' . $base, $url, 1) ?? $url;
    }
    return $url;
};

try {
    switch ($cmd) {
        case 'create-staff':
            [, , $slug, $email, $name] = $argv + [null, null, null, null, null];
            $role = $argv[5] ?? 'tenant_admin';
            if (!$slug || !$email || !$name || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $fail('uso: create-staff <tenant_slug> <email> <nombre> [tenant_admin|tenant_agent]');
            }
            if (!in_array($role, ['tenant_admin', 'tenant_agent'], true)) {
                $fail('rol inválido');
            }
            $t = Database::one('SELECT * FROM tenants WHERE slug = ?', [$slug]) ?? $fail("tenant '$slug' no existe");
            $email = mb_strtolower($email);
            if (Database::value('SELECT 1 FROM users WHERE tenant_id = ? AND email = ?', [$t['id'], $email])) {
                $fail('ya existe un usuario con ese email en el tenant');
            }
            $parts = explode(' ', trim($name), 2);
            $uid = Database::insert('users', [
                'uuid' => Uuid::uuid4()->toString(), 'tenant_id' => $t['id'], 'role' => $role,
                'email' => $email, 'first_name' => $parts[0], 'last_name' => $parts[1] ?? null, 'status' => 'pending',
            ]);
            $token = TokenService::issue((int) $t['id'], $uid, 'password_reset');
            $out("Usuario $role creado (id $uid) en '{$t['slug']}'.");
            $out('Enlace para fijar contraseña (48 h, un solo uso):');
            $out('  ' . $tenantUrl($t) . '/clave/' . $token);
            break;

        case 'create-superadmin':
            [, , $email, $name] = $argv + [null, null, null, null];
            if (!$email || !$name || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $fail('uso: create-superadmin <email> <nombre>');
            }
            $uid = Database::insert('users', [
                'uuid' => Uuid::uuid4()->toString(), 'tenant_id' => null, 'role' => 'superadmin',
                'email' => mb_strtolower($email), 'first_name' => $name, 'status' => 'pending',
            ]);
            $out("SuperAdmin creado (id $uid). El panel SuperAdmin llega en la Fase 2.");
            break;

        case 'tenant:update':
            $slug = $argv[2] ?? $fail('uso: tenant:update <slug> campo=valor ...');
            $allowed = ['display_name', 'legal_name', 'brand_primary_hex', 'brand_accent_hex', 'contact_phone',
                'contact_whatsapp', 'contact_email', 'contact_hours', 'brand_email_from_name', 'brand_welcome_text',
                'default_locale', 'enabled_locales', 'dgsfp_code', 'tax_id'];
            $set = [];
            foreach (array_slice($argv, 3) as $pair) {
                [$k, $v] = array_pad(explode('=', $pair, 2), 2, '');
                if (!in_array($k, $allowed, true)) {
                    $fail("campo no permitido: $k");
                }
                if (str_ends_with($k, '_hex') && !preg_match('/^#[0-9A-Fa-f]{6}$/', $v)) {
                    $fail("$k debe ser #RRGGBB");
                }
                $set[$k] = $v === '' ? null : $v;
            }
            if (!$set) {
                $fail('nada que actualizar');
            }
            $sql = 'UPDATE tenants SET ' . implode(', ', array_map(fn ($k) => "`$k` = ?", array_keys($set))) . ' WHERE slug = ?';
            $n = Database::exec($sql, [...array_values($set), $slug]);
            $out($n ? "Tenant '$slug' actualizado." : "Sin cambios (¿existe '$slug'?).");
            break;

        default:
            $out('Comandos: create-staff, create-superadmin, tenant:update (ver cabecera de bin/console.php)');
    }
} catch (Throwable $e) {
    $fail($e->getMessage());
}
