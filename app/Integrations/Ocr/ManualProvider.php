<?php
declare(strict_types=1);

namespace App\Integrations\Ocr;

/** Sin OCR: el usuario rellena los datos a mano (respaldo si no hay clave o cuota). */
final class ManualProvider implements OcrProvider
{
    public function name(): string
    {
        return 'manual';
    }

    public function extract(string $absolutePath, string $mime): OcrResult
    {
        return new OcrResult(ReceiptNormalizer::empty());
    }
}
