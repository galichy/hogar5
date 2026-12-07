<?php
declare(strict_types=1);

namespace App\Integrations\Ocr;

/** Resultado normalizado (ver ReceiptNormalizer) + consumo para api_usage_log. */
final class OcrResult
{
    public function __construct(
        public readonly array $data,
        public readonly ?string $model = null,
        public readonly int $inputTokens = 0,
        public readonly int $outputTokens = 0,
        public readonly int $costMicros = 0,
        public readonly bool $billable = false,
    ) {}
}
