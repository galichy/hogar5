<?php
declare(strict_types=1);

namespace App\Core\Tenant;

use App\Core\Database;

/** URL pública de un tenant para enlaces fuera de una petición web (cron, consola). */
final class TenantUrl
{
    public static function for(int $tenantId, string $slug): string
    {
        $url = rtrim((string) env('APP_URL', 'http://localhost'), '/');
        $domain = Database::value(
            'SELECT domain FROM tenant_domains WHERE tenant_id = ? AND verified_at IS NOT NULL AND is_primary = 1 LIMIT 1',
            [$tenantId]
        );
        if ($domain) {
            return 'https://' . $domain;
        }
        if ($slug !== env('DEFAULT_TENANT_SLUG', 'principal')) {
            $base = (string) env('APP_BASE_DOMAIN', 'localhost');
            $url = preg_replace('#//([^/:]+)#', '//' . $slug . '.' . $base, $url, 1) ?? $url;
        }
        return $url;
    }
}
