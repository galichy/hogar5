<?php
declare(strict_types=1);

namespace App\Integrations\Ocr;

/**
 * Proveedor de demostración (desarrollo y pruebas): devuelve un ticket de
 * ejemplo sin llamar a ninguna API. Nunca se usa en producción.
 */
final class DemoProvider implements OcrProvider
{
    public function name(): string
    {
        return 'demo';
    }

    public function extract(string $absolutePath, string $mime): OcrResult
    {
        $raw = [
            'merchant_name'   => 'MediaMarkt Demo',
            'merchant_tax_id' => 'A00000000',
            'purchase_date'   => date('Y-m-d', strtotime('-20 days')),
            'total'           => 698.90,
            'currency'        => 'EUR',
            'lines'           => [
                ['description' => 'Lavadora 9 kg Serie 6', 'brand' => 'Bosch', 'model' => 'WGG24400ES', 'serial_number' => 'FD9912-0042',
                 'quantity' => 1, 'unit_price' => 649.00, 'total' => 649.00, 'category' => 'electro_grande'],
                ['description' => 'Cable HDMI 2.1 2 m', 'brand' => 'Philips', 'model' => null, 'serial_number' => null,
                 'quantity' => 2, 'unit_price' => 24.95, 'total' => 49.90, 'category' => 'imagen_sonido'],
            ],
            'serial_numbers'  => ['FD9912-0042'],
            'confidence'      => 0.93,
        ];
        return new OcrResult(ReceiptNormalizer::normalize($raw), 'demo');
    }
}
