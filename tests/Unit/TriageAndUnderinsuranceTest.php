<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Broker\Services\UnderinsuranceService as U;
use App\Modules\Triage\Services\TriageService as T;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TriageAndUnderinsuranceTest extends TestCase
{
    public static function states(): array
    {
        $today = '2026-12-07';
        return [
            'sin artículo'          => [null, $today, 'unknown'],
            'sin fechas'            => [['warranty_expires_on' => null, 'extended_warranty_expires_on' => null], $today, 'unknown'],
            'fabricante vigente'    => [['warranty_expires_on' => '2027-01-01', 'extended_warranty_expires_on' => null], $today, 'in_manufacturer'],
            'vence hoy'             => [['warranty_expires_on' => $today, 'extended_warranty_expires_on' => null], $today, 'in_manufacturer'],
            'ampliada vigente'      => [['warranty_expires_on' => '2025-01-01', 'extended_warranty_expires_on' => '2027-06-01'], $today, 'in_extended'],
            'todo vencido'          => [['warranty_expires_on' => '2025-01-01', 'extended_warranty_expires_on' => '2026-01-01'], $today, 'expired'],
        ];
    }

    #[DataProvider('states')]
    public function testWarrantyState(?array $item, string $today, string $expected): void
    {
        $this->assertSame($expected, T::warrantyState($item, $today));
    }

    public function testOutcome(): void
    {
        $this->assertSame('redirect_sat', T::outcome('normal_failure', 'in_manufacturer'));
        $this->assertSame('redirect_sat', T::outcome('normal_failure', 'in_extended'));
        $this->assertSame('sent_to_broker', T::outcome('normal_failure', 'expired'));
        $this->assertSame('sent_to_broker', T::outcome('accidental', 'in_manufacturer'));
        $this->assertSame('sent_to_broker', T::outcome('theft', 'in_manufacturer'));
    }

    public static function levels(): array
    {
        return [
            'sin capital'   => [0, 500000, null],
            'sin inventario'=> [1000000, 0, null],
            'holgado'       => [1000000, 500000, null],
            'justo aviso'   => [1000000, 900000, 'warning'],
            'crítico'       => [1000000, 1000000, 'critical'],
            'superado'      => [1000000, 1500000, 'critical'],
        ];
    }

    #[DataProvider('levels')]
    public function testLevel(int $insured, int $inventoried, ?string $expected): void
    {
        $this->assertSame($expected, U::level($insured, $inventoried, 90, 100));
    }
}
