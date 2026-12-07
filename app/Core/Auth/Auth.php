<?php
declare(strict_types=1);

namespace App\Core\Auth;

use App\Core\Database;
use App\Core\Session;
use App\Core\Tenant\Tenant;

/**
 * Usuario autenticado de la petición.
 * Regla de aislamiento: si el usuario en sesión no pertenece al tenant
 * resuelto por el host, se cierra la sesión (nunca se "navega" entre tenants).
 */
final class Auth
{
    private static ?array $user = null;

    public const STAFF_ROLES = ['tenant_admin', 'tenant_agent'];

    public static function boot(Tenant $tenant): void
    {
        self::$user = null;
        $id = (int) Session::get('user_id', 0);
        if ($id === 0) {
            return;
        }
        $u = Database::one(
            "SELECT * FROM users WHERE id = ? AND status = 'active' AND deleted_at IS NULL",
            [$id]
        );
        if (!$u || (int) $u['tenant_id'] !== $tenant->id) {
            self::logout();
            return;
        }
        self::$user = $u;

        // marca de actividad: máx. 1 escritura cada 5 min
        $last = $u['last_activity_at'] ? strtotime((string) $u['last_activity_at']) : 0;
        if (time() - $last > 300) {
            Database::exec('UPDATE users SET last_activity_at = NOW() WHERE id = ?', [$id]);
            self::recordMonthlyActivity();
        }
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::forget('pending_2fa_user_id');
        Session::put('user_id', (int) $user['id']);
        Session::put('tenant_id', (int) $user['tenant_id']);
        Database::exec('UPDATE users SET last_login_at = NOW(), last_activity_at = NOW() WHERE id = ?', [$user['id']]);
        self::$user = Database::one('SELECT * FROM users WHERE id = ?', [$user['id']]);
        self::recordMonthlyActivity();
    }

    /** Cliente con actividad en el mes (base de la modalidad de facturación active_usage). */
    private static function recordMonthlyActivity(): void
    {
        if (self::$user && self::$user['role'] === 'client' && ($cid = self::clientId())) {
            Database::exec(
                'INSERT IGNORE INTO client_monthly_activity (tenant_id, client_id, period) VALUES (?, ?, ?)',
                [self::$user['tenant_id'], $cid, date('Y-m')]
            );
        }
    }

    public static function logout(): void
    {
        self::$user = null;
        $locale = Session::get('locale');
        Session::destroy();
        if ($locale) {
            Session::put('locale', $locale);    // conserva el idioma elegido
        }
    }

    public static function user(): ?array
    {
        return self::$user;
    }

    public static function id(): ?int
    {
        return self::$user ? (int) self::$user['id'] : null;
    }

    public static function check(): bool
    {
        return self::$user !== null;
    }

    public static function isClient(): bool
    {
        return self::$user !== null && self::$user['role'] === 'client';
    }

    public static function isStaff(): bool
    {
        return self::$user !== null && in_array(self::$user['role'], self::STAFF_ROLES, true);
    }

    public static function clientId(): ?int
    {
        if (!self::$user || self::$user['role'] !== 'client') {
            return null;
        }
        static $cache = [];
        $uid = (int) self::$user['id'];
        return $cache[$uid] ??= (int) Database::value(
            'SELECT id FROM client_profiles WHERE user_id = ? AND tenant_id = ?',
            [$uid, self::$user['tenant_id']]
        ) ?: null;
    }

    /** Ruta de inicio según el rol. */
    public static function homePath(): string
    {
        return self::isStaff() ? '/gestion' : '/inicio';
    }
}
