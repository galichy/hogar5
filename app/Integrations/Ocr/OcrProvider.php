<?php
declare(strict_types=1);

namespace App\Integrations\Ocr;

/** Extrae datos de un ticket o factura (imagen WebP/JPEG/PNG o PDF). */
interface OcrProvider
{
    public function name(): string;

    /** @throws OcrException */
    public function extract(string $absolutePath, string $mime): OcrResult;
}
