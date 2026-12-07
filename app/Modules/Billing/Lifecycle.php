<?php
declare(strict_types=1);

namespace App\Modules\Billing;

use App\Core\Database;

/**
 * Registro append-only de altas/bajas de clientes: fuente de verdad de la
 * facturación B2B. Nunca se actualiza ni se borra una fila.
 */
final class Lifecycle
{
    public const SOURCES = ['self_signup', 'broker_manual', 'csv_import', 'api', 'system', 'superadmin'];

    public static function record(
        int $tenantId,
        int $clientId,
        string $event,
        string $source,
        ?int $inviteCodeId = null,
        ?int $actorUserId = null,
        ?int $relatedTenantId = null,
        array $meta = [],
    ): void {
        Database::insert('client_lifecycle_events', [
            'tenant_id'         => $tenantId,
            'client_id'         => $clientId,
            'event'             => $event,
            'source'            => $source,
            'invite_code_id'    => $inviteCodeId,
            'actor_user_id'     => $actorUserId,
            'related_tenant_id' => $relatedTenantId,
            'meta_json'         => $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
        ]);
    }
}
