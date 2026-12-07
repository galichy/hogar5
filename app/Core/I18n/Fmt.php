<?php
declare(strict_types=1);

namespace App\Core\I18n;

/**
 * Formato de importes y fechas según el idioma activo.
 * Usa ext-intl si está disponible; si no, un formato equivalente manual.
 */
final class Fmt
{
    public static function money(int|string|null $cents, string $currency = 'EUR', bool $decimals = true): string
    {
        $amount = ((int) $cents) / 100;
        if (class_exists(\NumberFormatter::class)) {
            $f = new \NumberFormatter(Translator::icu(), \NumberFormatter::CURRENCY);
            if (!$decimals) {
                $f->setAttribute(\NumberFormatter::FRACTION_DIGITS, 0);
            }
            $out = $f->formatCurrency($amount, $currency);
            if ($out !== false) {
                return $out;
            }
        }
        $d = $decimals ? 2 : 0;
        return match (Translator::locale()) {
            'en'    => '€' . number_format($amount, $d, '.', ','),
            'fr'    => number_format($amount, $d, ',', "\u{202F}") . "\u{00A0}€",
            default => number_format($amount, $d, ',', '.') . "\u{00A0}€",
        };
    }

    public static function number(int|float $n): string
    {
        return match (Translator::locale()) {
            'en'    => number_format($n, 0, '.', ','),
            'fr'    => number_format($n, 0, ',', "\u{202F}"),
            default => number_format($n, 0, ',', '.'),
        };
    }

    /** Fecha corta dd/mm/aaaa (formato común en todos los idiomas soportados). */
    public static function date(?string $ymd): string
    {
        if (!$ymd) {
            return '—';
        }
        $ts = strtotime($ymd);
        return $ts ? date('d/m/Y', $ts) : '—';
    }
}
