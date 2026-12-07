<?php
declare(strict_types=1);

namespace App\Integrations\Ocr;

/**
 * Convierte la respuesta (de cualquier proveedor) a un formato único y seguro:
 * importes en céntimos, fecha AAAA-MM-DD plausible, textos recortados,
 * categoría solo si existe en el catálogo. Nunca confía en el proveedor.
 */
final class ReceiptNormalizer
{
    public const CATEGORIES = ['electro_grande', 'electro_pequeno', 'tecnologia', 'telefonia', 'imagen_sonido',
        'mobiliario', 'climatizacion', 'joyas', 'arte', 'bicicletas', 'deporte', 'herramientas', 'ropa', 'otros'];
    public const MAX_LINES = 15;

    public static function empty(): array
    {
        return [
            'merchant_name' => null, 'merchant_tax_id' => null, 'purchase_date' => null,
            'total_cents' => null, 'currency' => 'EUR', 'lines' => [], 'confidence' => 0.0,
        ];
    }

    public static function normalize(array $raw, ?string $today = null): array
    {
        $today ??= date('Y-m-d');
        $out = self::empty();
        $out['merchant_name'] = self::str($raw['merchant_name'] ?? null, 190);
        $out['merchant_tax_id'] = self::str($raw['merchant_tax_id'] ?? null, 20);
        $out['purchase_date'] = self::date($raw['purchase_date'] ?? null, $today);
        $out['total_cents'] = self::cents($raw['total'] ?? null);
        $cur = strtoupper((string) ($raw['currency'] ?? 'EUR'));
        $out['currency'] = preg_match('/^[A-Z]{3}$/', $cur) ? $cur : 'EUR';
        $out['confidence'] = max(0.0, min(1.0, (float) ($raw['confidence'] ?? 0)));

        $serials = array_values(array_filter(array_map(fn ($s) => self::str($s, 120), (array) ($raw['serial_numbers'] ?? []))));

        foreach (array_slice((array) ($raw['lines'] ?? []), 0, self::MAX_LINES) as $i => $l) {
            if (!is_array($l)) {
                continue;
            }
            $name = self::str($l['description'] ?? null, 190);
            if ($name === null) {
                continue;
            }
            $qty = max(1, min(999, (int) round((float) ($l['quantity'] ?? 1))));
            $unit = self::cents($l['unit_price'] ?? null);
            $total = self::cents($l['total'] ?? null);
            if ($unit === null && $total !== null) {
                $unit = intdiv($total, $qty);
            }
            $cat = $l['category'] ?? null;
            $out['lines'][] = [
                'name'             => $name,
                'brand'            => self::str($l['brand'] ?? null, 80),
                'model'            => self::str($l['model'] ?? null, 120),
                'serial_number'    => self::str($l['serial_number'] ?? null, 120) ?? ($serials[$i] ?? null),
                'quantity'         => $qty,
                'unit_price_cents' => $unit,
                'category'         => in_array($cat, self::CATEGORIES, true) ? $cat : null,
            ];
        }
        // Ticket de un solo producto sin líneas: crear una con el total
        if (!$out['lines'] && $out['total_cents'] !== null && $out['merchant_name'] !== null) {
            $out['lines'][] = ['name' => '', 'brand' => null, 'model' => null, 'serial_number' => $serials[0] ?? null,
                'quantity' => 1, 'unit_price_cents' => $out['total_cents'], 'category' => null];
        }
        return $out;
    }

    private static function str(mixed $v, int $max): ?string
    {
        if (!is_scalar($v)) {
            return null;
        }
        $s = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $v)) ?? '');
        return $s === '' ? null : mb_substr($s, 0, $max);
    }

    /** Admite 649.9, "649,90", "1.299,00 €", "1,299.00". */
    public static function cents(mixed $v): ?int
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_int($v) || is_float($v)) {
            $f = (float) $v;
        } else {
            $s = preg_replace('/[^\d,.\-]/', '', (string) $v) ?? '';
            if ($s === '') {
                return null;
            }
            if (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
                $s = str_replace('.', '', $s);                         // "1.299" = mil doscientos
            }
            $lastComma = strrpos($s, ',');
            $lastDot = strrpos($s, '.');
            if ($lastComma !== false && ($lastDot === false || $lastComma > $lastDot)) {
                $s = str_replace(['.', ','], ['', '.'], $s);           // formato europeo
            } else {
                $s = str_replace(',', '', $s);                         // formato anglosajón
            }
            $f = (float) $s;
        }
        if ($f < 0 || $f > 10_000_000) {
            return null;
        }
        return (int) round($f * 100);
    }

    private static function date(mixed $v, string $today): ?string
    {
        if (!is_string($v) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }
        return ($v <= $today && $v >= '1990-01-01') ? $v : null;
    }
}
