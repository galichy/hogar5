<?php
declare(strict_types=1);

namespace App\Core\Tenant;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;

/**
 * Resuelve el tenant de la petición. Orden:
 *   1. Dominio propio verificado (tenant_domains)
 *   2. Subdominio {slug}.APP_BASE_DOMAIN
 *   3. Ruta /alta/{codigo} -> invite_codes
 *   4. Tenant del usuario en sesión
 *   5. DEFAULT_TENANT_SLUG (Fase 1)
 */
final class TenantResolver
{
    public function resolve(Request $r): Tenant
    {
        $host = $r->host();
        $base = strtolower((string) env('APP_BASE_DOMAIN', 'localhost'));
        $row = null;
        $hostBound = false;

        if ($host !== $base) {
            $row = Database::one(
                'SELECT t.* FROM tenant_domains d JOIN tenants t ON t.id = d.tenant_id
                  WHERE d.domain = ? AND d.verified_at IS NOT NULL',
                [$host]
            );
            if (!$row && str_ends_with($host, '.' . $base)) {
                $slug = substr($host, 0, -strlen('.' . $base));
                $row = Database::one('SELECT * FROM tenants WHERE slug = ?', [$slug]);
                if (!$row) {
                    throw new HttpException(404, 'tenant');
                }
            }
            $hostBound = $row !== null;
        }

        // /alta/{codigo}: el código fija el tenant; si el host ya fijó otro, el código no vale
        if (preg_match('#^/alta/([A-Za-z0-9_-]{3,40})#', $r->path, $m)) {
            $byCode = Database::one(
                'SELECT t.* FROM invite_codes c JOIN tenants t ON t.id = c.tenant_id WHERE c.code = ?',
                [$m[1]]
            );
            if (!$byCode || ($hostBound && (int) $byCode['id'] !== (int) $row['id'])) {
                throw new HttpException(404, 'invite');
            }
            $row = $byCode;
        }

        if (!$row && !empty($_SESSION['tenant_id'])) {
            $row = Database::one('SELECT * FROM tenants WHERE id = ?', [(int) $_SESSION['tenant_id']]);
        }
        if (!$row) {
            $row = Database::one('SELECT * FROM tenants WHERE slug = ?', [(string) env('DEFAULT_TENANT_SLUG', 'principal')]);
        }
        if (!$row) {
            throw new HttpException(404, 'tenant');
        }
        if ($row['status'] !== 'active') {
            throw new HttpException(503, 'tenant_suspended');
        }
        return Tenant::fromRow($row);
    }
}
