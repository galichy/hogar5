<?php
declare(strict_types=1);

namespace App\Modules\Vouchers;

use App\Core\Database;
use App\Core\HttpException;
use App\Modules\Billing\Lifecycle;
use App\Modules\Maintenance\MaintenanceService;

/**
 * Bonos regalo (un solo uso) y periodos Premium.
 *
 * El mediador genera un bono por cliente; al canjearlo el cliente obtiene
 * `grants_months` meses de Premium "regalo de {sponsor}" y queda asignado a
 * ese mediador. El mediador puede renovar 12 meses más cuando quiera.
 */
final class VoucherService
{
    /** Sin 0/O/1/I/L: se dictan por teléfono sin errores. */
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
    public const MAX_BATCH = 200;

    public static function normalize(string $code): string
    {
        $c = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
        return strlen($c) === 8 ? substr($c, 0, 4) . '-' . substr($c, 4) : $c;
    }

    public static function newCode(): string
    {
        do {
            $s = '';
            for ($i = 0; $i < 8; $i++) {
                $s .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $code = substr($s, 0, 4) . '-' . substr($s, 4);
        } while (Database::value('SELECT 1 FROM vouchers WHERE code = ?', [$code]));
        return $code;
    }

    /**
     * Crea un lote. Si hay nombres de destinatario, un bono por nombre; si no, $count bonos.
     * @param string[] $recipients
     * @return int[] ids creados
     */
    public static function generate(int $tenantId, int $issuerId, ?int $agentId, string $sponsor, int $months,
                                    int $count, array $recipients = [], ?string $batch = null, ?string $redeemBefore = null): array
    {
        $recipients = array_values(array_filter(array_map(static fn ($n) => mb_substr(trim((string) $n), 0, 160), $recipients), 'strlen'));
        $n = $recipients ? count($recipients) : $count;
        if ($n < 1 || $n > self::MAX_BATCH) {
            throw new \InvalidArgumentException('batch_size');
        }
        return Database::transaction(static function () use ($tenantId, $issuerId, $agentId, $sponsor, $months, $n, $recipients, $batch, $redeemBefore): array {
            $ids = [];
            for ($i = 0; $i < $n; $i++) {
                $ids[] = Database::insert('vouchers', [
                    'tenant_id' => $tenantId, 'code' => self::newCode(), 'batch_label' => $batch ?: null,
                    'recipient_name' => $recipients[$i] ?? null, 'sponsor_name' => $sponsor, 'grants_months' => $months,
                    'agent_user_id' => $agentId, 'issued_by_user_id' => $issuerId, 'redeem_before' => $redeemBefore,
                ]);
            }
            return $ids;
        });
    }

    /** Bono canjeable (activo y dentro de plazo) del tenant. */
    public static function findRedeemable(int $tenantId, string $code): ?array
    {
        return Database::one(
            "SELECT * FROM vouchers WHERE tenant_id = ? AND code = ? AND status = 'active'
                AND (redeem_before IS NULL OR redeem_before >= CURRENT_DATE)",
            [$tenantId, self::normalize($code)]
        );
    }

    /**
     * Canjea el bono para un cliente (llamar dentro de una transacción si se combina con el alta).
     * Si el cliente ya tiene Premium vigente, el nuevo periodo empieza al terminar el actual.
     * @return array{starts_on:string,ends_on:string}
     */
    public static function redeem(int $tenantId, array $voucher, int $clientId, ?int $userId, ?string $today = null): array
    {
        $today ??= date('Y-m-d');
        $ok = Database::exec(
            "UPDATE vouchers SET status = 'redeemed', client_id = ?, redeemed_at = NOW()
              WHERE tenant_id = ? AND id = ? AND status = 'active'",
            [$clientId, $tenantId, $voucher['id']]
        );
        if ($ok !== 1) {
            throw new HttpException(409, 'voucher_used');
        }
        $period = self::addPeriod($tenantId, $clientId, (int) $voucher['grants_months'], 'voucher', $voucher['sponsor_name'],
            (int) $voucher['id'], null, $today);
        if ($voucher['agent_user_id']) {
            Database::exec('UPDATE client_profiles SET agent_user_id = COALESCE(agent_user_id, ?) WHERE tenant_id = ? AND id = ?',
                [$voucher['agent_user_id'], $tenantId, $clientId]);
        }
        Lifecycle::record($tenantId, $clientId, 'activated', 'voucher', null, $userId, null,
            ['voucher_id' => (int) $voucher['id'], 'code' => $voucher['code'], 'sponsor' => $voucher['sponsor_name'], 'until' => $period['ends_on']]);
        return $period;
    }

    /** Renueva N meses (por defecto 12) a continuación del último periodo, con el mismo patrocinador. */
    public static function renew(int $tenantId, int $clientId, int $byUserId, int $months = 12, ?string $today = null): array
    {
        $last = Database::one(
            'SELECT sponsor_name FROM client_entitlements WHERE tenant_id = ? AND client_id = ? ORDER BY ends_on DESC, id DESC LIMIT 1',
            [$tenantId, $clientId]
        ) ?? throw new HttpException(404);
        $period = self::addPeriod($tenantId, $clientId, $months, 'renewal', $last['sponsor_name'], null, $byUserId, $today);
        Lifecycle::record($tenantId, $clientId, 'reactivated', 'broker_manual', null, $byUserId, null,
            ['renewal_months' => $months, 'until' => $period['ends_on']]);
        return $period;
    }

    private static function addPeriod(int $tenantId, int $clientId, int $months, string $source, ?string $sponsor,
                                      ?int $voucherId, ?int $byUserId, ?string $today): array
    {
        $today ??= date('Y-m-d');
        $lastEnd = Database::value('SELECT MAX(ends_on) FROM client_entitlements WHERE tenant_id = ? AND client_id = ?', [$tenantId, $clientId]);
        $start = $lastEnd !== null && $lastEnd >= $today ? date('Y-m-d', strtotime($lastEnd . ' +1 day')) : $today;
        $end = date('Y-m-d', strtotime(MaintenanceService::addMonths($start, $months) . ' -1 day'));
        Database::insert('client_entitlements', [
            'tenant_id' => $tenantId, 'client_id' => $clientId, 'source' => $source, 'voucher_id' => $voucherId,
            'sponsor_name' => $sponsor, 'starts_on' => $start, 'ends_on' => $end, 'granted_by_user_id' => $byUserId,
        ]);
        return ['starts_on' => $start, 'ends_on' => $end];
    }

    /**
     * Estado Premium del cliente: vigente, caducado o sin Premium.
     * @return array{state:'active'|'expired'|'none',sponsor:?string,ends_on:?string,days_left:?int}
     */
    public static function status(int $tenantId, int $clientId, ?string $today = null): array
    {
        $today ??= date('Y-m-d');
        $row = Database::one(
            'SELECT sponsor_name, ends_on FROM client_entitlements
              WHERE tenant_id = ? AND client_id = ? AND starts_on <= ? ORDER BY ends_on DESC, id DESC LIMIT 1',
            [$tenantId, $clientId, $today]
        );
        if (!$row) {
            return ['state' => 'none', 'sponsor' => null, 'ends_on' => null, 'days_left' => null];
        }
        // fin efectivo: encadena periodos futuros ya renovados
        $end = (string) Database::value('SELECT MAX(ends_on) FROM client_entitlements WHERE tenant_id = ? AND client_id = ?', [$tenantId, $clientId]);
        $days = (int) floor((strtotime($end) - strtotime($today)) / 86400);
        return ['state' => $end >= $today ? 'active' : 'expired', 'sponsor' => $row['sponsor_name'], 'ends_on' => $end, 'days_left' => $days];
    }

    public static function revoke(int $tenantId, int $id): bool
    {
        return Database::exec("UPDATE vouchers SET status = 'revoked' WHERE tenant_id = ? AND id = ? AND status = 'active'", [$tenantId, $id]) === 1;
    }

    /** Precio público de referencia (céntimos/año) que se muestra como "valor". */
    public static function retailYearCents(): int
    {
        return (int) env('PREMIUM_PRICE_YEAR_CENTS', 11988);
    }
}
