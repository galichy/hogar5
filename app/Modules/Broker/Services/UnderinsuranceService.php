<?php
declare(strict_types=1);

namespace App\Modules\Broker\Services;

use App\Core\Database;

/**
 * Infraseguro: valor inventariado frente al capital de contenido asegurado.
 *  - contents_total: warning ≥ underinsurance_warn_pct (90 %), critical ≥ crit_pct (100 %).
 *  - valuables_limit: suma de categorías "de valor" (joyas, arte) > límite de objetos de valor.
 * Una alerta abierta por cliente, tipo y nivel; se resuelve sola si deja de cumplirse.
 */
final class UnderinsuranceService
{
    /** Nivel según el porcentaje; null si está por debajo del aviso. */
    public static function level(int $insuredCents, int $inventoriedCents, int $warnPct, int $critPct): ?string
    {
        if ($insuredCents <= 0 || $inventoriedCents <= 0) {
            return null;
        }
        $ratio = $inventoriedCents * 100 / $insuredCents;
        return $ratio >= $critPct ? 'critical' : ($ratio >= $warnPct ? 'warning' : null);
    }

    public static function check(int $tenantId, int $clientId): void
    {
        $row = Database::one(
            'SELECT cp.inventory_total_cents, cp.contents_insured_cents, cp.valuables_limit_cents,
                    t.underinsurance_warn_pct, t.underinsurance_crit_pct
               FROM client_profiles cp JOIN tenants t ON t.id = cp.tenant_id
              WHERE cp.tenant_id = ? AND cp.id = ?',
            [$tenantId, $clientId]
        );
        if (!$row) {
            return;
        }
        $inv = (int) $row['inventory_total_cents'];
        $ins = (int) $row['contents_insured_cents'];
        self::apply($tenantId, $clientId, 'contents_total',
            self::level($ins, $inv, (int) $row['underinsurance_warn_pct'], (int) $row['underinsurance_crit_pct']), $ins, $inv);

        $limit = (int) $row['valuables_limit_cents'];
        $valuables = (int) Database::value(
            "SELECT COALESCE(SUM(i.value_cents * i.quantity), 0) FROM items i
               JOIN item_categories c ON c.id = i.category_id AND c.is_valuable = 1
              WHERE i.tenant_id = ? AND i.client_id = ? AND i.deleted_at IS NULL AND i.status NOT IN ('disposed','stolen')",
            [$tenantId, $clientId]
        );
        self::apply($tenantId, $clientId, 'valuables_limit', $limit > 0 && $valuables > $limit ? 'critical' : null, $limit, $valuables);
    }

    private static function apply(int $tenantId, int $clientId, string $kind, ?string $level, int $insured, int $inventoried): void
    {
        // Resolver las alertas abiertas que ya no corresponden (otro nivel o ninguno)
        Database::exec(
            "UPDATE underinsurance_alerts SET status = 'resolved', handled_at = NOW()
              WHERE tenant_id = ? AND client_id = ? AND kind = ? AND status IN ('open','contacted') AND (? IS NULL OR level <> ?)",
            [$tenantId, $clientId, $kind, $level, $level]
        );
        if ($level === null) {
            return;
        }
        $ratio = $insured > 0 ? round($inventoried * 100 / $insured, 2) : 0;
        $exists = Database::value(
            "SELECT id FROM underinsurance_alerts WHERE tenant_id = ? AND client_id = ? AND kind = ? AND level = ? AND status IN ('open','contacted')",
            [$tenantId, $clientId, $kind, $level]
        );
        if ($exists) {
            Database::exec(
                'UPDATE underinsurance_alerts SET insured_cents = ?, inventoried_cents = ?, ratio_pct = ? WHERE id = ?',
                [$insured, $inventoried, min($ratio, 9999.99), $exists]
            );
            return;
        }
        // Si el mediador ya la descartó o la convirtió con este mismo capital, no se repite
        $handled = Database::value(
            "SELECT 1 FROM underinsurance_alerts WHERE tenant_id = ? AND client_id = ? AND kind = ? AND level = ?
                AND status IN ('dismissed','converted') AND insured_cents = ? LIMIT 1",
            [$tenantId, $clientId, $kind, $level, $insured]
        );
        if ($handled) {
            return;
        }
        Database::exec(
            'INSERT IGNORE INTO underinsurance_alerts (tenant_id, client_id, kind, level, insured_cents, inventoried_cents, ratio_pct)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$tenantId, $clientId, $kind, $level, $insured, $inventoried, min($ratio, 9999.99)]
        );
    }

    /** Revisión nocturna de todos los clientes con capital informado. */
    public static function checkAll(): int
    {
        $rows = Database::all(
            'SELECT tenant_id, id FROM client_profiles WHERE deleted_at IS NULL AND (contents_insured_cents > 0 OR valuables_limit_cents > 0)'
        );
        foreach ($rows as $r) {
            self::check((int) $r['tenant_id'], (int) $r['id']);
        }
        return count($rows);
    }
}
