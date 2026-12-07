<?php
declare(strict_types=1);

namespace App\Core;

use Endroid\QrCode\Color\Color;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

/** QR en SVG (no necesita GD: válido en cualquier hosting). */
final class Qr
{
    public static function svg(string $data, int $size = 280, string $hex = '#000000'): string
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x') ?: [0, 0, 0];
        $qr = new QrCode(
            data: $data,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: $size,
            margin: 12,
            foregroundColor: new Color((int) $r, (int) $g, (int) $b),
        );
        return (new SvgWriter())->write($qr, null, null, [
            SvgWriter::WRITER_OPTION_EXCLUDE_XML_DECLARATION => true,
        ])->getString();
    }

    public static function dataUri(string $data, int $size = 280, string $hex = '#000000'): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode(self::svg($data, $size, $hex));
    }
}
