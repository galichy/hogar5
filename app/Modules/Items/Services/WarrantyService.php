<?php
declare(strict_types=1);

namespace App\Modules\Items\Services;

/**
 * Cálculo de garantías. España (RDL 7/2021): 3 años para bienes nuevos
 * comprados desde 2022; 1 año mínimo para segunda mano. El tenant puede
 * cambiar el valor por defecto y cada categoría puede tener el suyo.
 */
final class WarrantyService
{
    public const SECOND_HAND_MONTHS = 12;
    public const ALERT_DAYS = 30;

    /** Suma meses sin desbordar: 31/01 + 1 mes = 28/02 (o 29). */
    public static function addMonths(string $date, int $months): string
    {
        $d = new \DateTimeImmutable($date);
        $y = (int) $d->format('Y');
        $m = (int) $d->format('n') + $months;
        $y += intdiv($m - 1, 12);
        $m = (($m - 1) % 12 + 12) % 12 + 1;
        $last = (int) (new \DateTimeImmutable(sprintf('%04d-%02d-01', $y, $m)))->format('t');
        return sprintf('%04d-%02d-%02d', $y, $m, min((int) $d->format('j'), $last));
    }

    /** Meses por defecto: segunda mano → 12; regalo/nuevo → categoría o tenant. */
    public static function defaultMonths(?int $categoryMonths, string $condition, int $tenantMonths): int
    {
        if ($condition === 'second_hand') {
            return self::SECOND_HAND_MONTHS;
        }
        return $categoryMonths ?: $tenantMonths;
    }

    public static function expiresOn(?string $purchaseDate, ?int $months): ?string
    {
        return ($purchaseDate && $months) ? self::addMonths($purchaseDate, $months) : null;
    }

    /** @return array{state:string,days:?int} state: none|expired|expiring|valid */
    public static function status(?string $until, ?string $today = null): array
    {
        if (!$until) {
            return ['state' => 'none', 'days' => null];
        }
        $days = (int) (new \DateTimeImmutable($today ?? 'today'))->diff(new \DateTimeImmutable($until))->format('%r%a');
        return ['state' => $days < 0 ? 'expired' : ($days <= self::ALERT_DAYS ? 'expiring' : 'valid'), 'days' => $days];
    }
}
