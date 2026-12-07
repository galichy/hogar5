<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Items\Services\WarrantyService as W;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class WarrantyServiceTest extends TestCase
{
    public static function months(): array
    {
        return [
            'normal'               => ['2025-03-15', 36, '2028-03-15'],
            'fin de mes a febrero' => ['2026-01-31', 1, '2026-02-28'],
            'año bisiesto'         => ['2027-02-28', 12, '2028-02-28'],
            '29 feb + 12'          => ['2024-02-29', 12, '2025-02-28'],
            '29 feb + 48'          => ['2024-02-29', 48, '2028-02-29'],
            'cambio de año'        => ['2025-11-30', 3, '2026-02-28'],
            '31 a 30'              => ['2025-08-31', 1, '2025-09-30'],
            'cero meses'           => ['2025-05-10', 0, '2025-05-10'],
        ];
    }

    #[DataProvider('months')]
    public function testAddMonthsClampsToEndOfMonth(string $from, int $m, string $expected): void
    {
        $this->assertSame($expected, W::addMonths($from, $m));
    }

    public function testDefaultMonths(): void
    {
        $this->assertSame(36, W::defaultMonths(null, 'new', 36));
        $this->assertSame(24, W::defaultMonths(24, 'gift', 36));
        $this->assertSame(12, W::defaultMonths(60, 'second_hand', 36), 'segunda mano siempre 12');
    }

    public function testExpiresOnNeedsDate(): void
    {
        $this->assertNull(W::expiresOn(null, 36));
        $this->assertNull(W::expiresOn('2025-01-01', null));
        $this->assertSame('2028-01-01', W::expiresOn('2025-01-01', 36));
    }

    public function testStatus(): void
    {
        $today = '2026-06-10';
        $this->assertSame(['state' => 'none', 'days' => null], W::status(null, $today));
        $this->assertSame(['state' => 'expired', 'days' => -1], W::status('2026-06-09', $today));
        $this->assertSame(['state' => 'expiring', 'days' => 0], W::status('2026-06-10', $today));
        $this->assertSame(['state' => 'expiring', 'days' => 30], W::status('2026-07-10', $today));
        $this->assertSame(['state' => 'valid', 'days' => 31], W::status('2026-07-11', $today));
    }
}
