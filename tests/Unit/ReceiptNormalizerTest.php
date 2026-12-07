<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Integrations\Ocr\ReceiptNormalizer as N;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReceiptNormalizerTest extends TestCase
{
    public static function amounts(): array
    {
        return [
            [649.9, 64990], ['649,90', 64990], ['1.299,00 €', 129900], ['1,299.00', 129900],
            ['1.299', 129900], ['12.5', 1250], [0, 0], ['', null], [null, null], ['abc', null], [-5, null],
        ];
    }

    #[DataProvider('amounts')]
    public function testCents(mixed $in, ?int $expected): void
    {
        $this->assertSame($expected, N::cents($in));
    }

    public function testNormalizeCleansAndValidates(): void
    {
        $raw = [
            'merchant_name' => "  <b>Media</b>   Markt ",
            'purchase_date' => '2026-02-30',                  // no existe
            'total' => '699,90', 'currency' => 'eur', 'confidence' => 7,
            'lines' => [
                ['description' => 'Lavadora', 'quantity' => 1, 'unit_price' => null, 'total' => 649.0, 'category' => 'electro_grande'],
                ['description' => 'Cable', 'quantity' => 2, 'unit_price' => '24,95', 'category' => 'inventada'],
                ['description' => '   '],                     // descartada
                'basura',
            ],
            'serial_numbers' => ['SN-1'],
        ];
        $n = N::normalize($raw, '2026-06-01');
        $this->assertSame('Media Markt', $n['merchant_name']);
        $this->assertNull($n['purchase_date']);
        $this->assertSame(69990, $n['total_cents']);
        $this->assertSame('EUR', $n['currency']);
        $this->assertSame(1.0, $n['confidence']);
        $this->assertCount(2, $n['lines']);
        $this->assertSame(64900, $n['lines'][0]['unit_price_cents'], 'unitario desde el total');
        $this->assertSame('SN-1', $n['lines'][0]['serial_number']);
        $this->assertSame('electro_grande', $n['lines'][0]['category']);
        $this->assertNull($n['lines'][1]['category'], 'categoría desconocida');
        $this->assertSame(2, $n['lines'][1]['quantity']);
    }

    public function testFutureDateRejectedAndLinesCapped(): void
    {
        $lines = array_fill(0, 40, ['description' => 'x', 'total' => 1]);
        $n = N::normalize(['purchase_date' => '2026-06-02', 'lines' => $lines], '2026-06-01');
        $this->assertNull($n['purchase_date']);
        $this->assertCount(N::MAX_LINES, $n['lines']);
        $this->assertSame('2026-05-31', N::normalize(['purchase_date' => '2026-05-31'], '2026-06-01')['purchase_date']);
    }

    public function testSingleTotalBecomesOneLine(): void
    {
        $n = N::normalize(['merchant_name' => 'Joyería', 'total' => 300, 'lines' => []]);
        $this->assertCount(1, $n['lines']);
        $this->assertSame(30000, $n['lines'][0]['unit_price_cents']);
    }
}
