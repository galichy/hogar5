<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Marca del producto en el dominio principal. Dos colores bastan para vestir
 * la portada entera (dibujo, logo e icono): PRODUCT_COLOR_PRIMARY y PRODUCT_COLOR_SIGNAL.
 */
final class ProductBrand
{
    public const INK = '#0F1F38';

    public static function primary(): string
    {
        return self::hex('PRODUCT_COLOR_PRIMARY', '#1F3A5F');
    }

    public static function signal(): string
    {
        return self::hex('PRODUCT_COLOR_SIGNAL', '#14A873');
    }

    /** Texto legible sobre un color: tinta o blanco, el que más contraste dé. */
    public static function on(string $hex): string
    {
        return self::contrast($hex, self::INK) >= self::contrast($hex, '#FFFFFF') ? self::INK : '#FFFFFF';
    }

    public static function contrast(string $a, string $b): float
    {
        $l = [self::luminance($a), self::luminance($b)];
        return (max($l) + 0.05) / (min($l) + 0.05);
    }

    /** "31 58 95" para las variables de Tailwind. */
    public static function triplet(string $hex): string
    {
        return implode(' ', sscanf($hex, '#%02x%02x%02x'));
    }

    public static function logo(string $attrs = ''): string
    {
        $p = self::primary();
        $s = self::signal();
        $on = self::on($s);
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" aria-hidden="true" ' . $attrs . '>'
            . '<rect width="64" height="64" rx="15" fill="' . $p . '"/><path d="M11 30 29 14l18 16v18a3 3 0 0 1-3 3H14a3 3 0 0 1-3-3z" fill="#fff"/>'
            . '<circle cx="47" cy="47" r="14" fill="' . $p . '"/><circle cx="47" cy="47" r="11.5" fill="' . $s . '"/>'
            . '<text x="47" y="52.5" font-family="Arial,sans-serif" font-weight="700" font-size="15" fill="' . $on . '" text-anchor="middle">5</text></svg>';
    }

    private static function hex(string $key, string $default): string
    {
        $v = (string) env($key, $default);
        return preg_match('/^#[0-9a-f]{6}$/i', $v) ? strtoupper($v) : $default;
    }

    private static function luminance(string $hex): float
    {
        $c = array_map(static function (int $v): float {
            $v /= 255;
            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, sscanf($hex, '#%02x%02x%02x'));
        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }
}
