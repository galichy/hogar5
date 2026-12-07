<?php
declare(strict_types=1);

namespace App\Core;

final class Audit
{
    public static function log(
        string $action,
        ?int $tenantId,
        ?int $actorUserId = null,
        ?string $entityType = null,
        ?int $entityId = null,
        array $meta = [],
        ?string $ip = null,
    ): void {
        Database::insert('audit_log', [
            'tenant_id'     => $tenantId,
            'actor_user_id' => $actorUserId,
            'action'        => $action,
            'entity_type'   => $entityType,
            'entity_id'     => $entityId,
            'meta_json'     => $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
            'ip'            => $ip !== null ? (@inet_pton($ip) ?: null) : null,
        ]);
    }
}
