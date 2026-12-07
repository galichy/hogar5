<?php
declare(strict_types=1);

namespace App\Modules\Items\Services;

use App\Core\Database;

final class InventoryService
{
    /** Recalcula la caché de totales del cliente (valor × cantidad, solo artículos vivos). */
    public static function recalc(int $tenantId, int $clientId): void
    {
        Database::exec(
            "UPDATE client_profiles cp
                SET inventory_total_cents = (SELECT COALESCE(SUM(i.value_cents * i.quantity), 0) FROM items i
                                              WHERE i.tenant_id = cp.tenant_id AND i.client_id = cp.id
                                                AND i.deleted_at IS NULL AND i.status NOT IN ('disposed','stolen')),
                    inventory_items_count = (SELECT COUNT(*) FROM items i
                                              WHERE i.tenant_id = cp.tenant_id AND i.client_id = cp.id
                                                AND i.deleted_at IS NULL AND i.status NOT IN ('disposed','stolen'))
              WHERE cp.tenant_id = ? AND cp.id = ?",
            [$tenantId, $clientId]
        );
        \App\Modules\Broker\Services\UnderinsuranceService::check($tenantId, $clientId);
    }
}
