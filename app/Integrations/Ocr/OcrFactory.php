<?php
declare(strict_types=1);

namespace App\Integrations\Ocr;

final class OcrFactory
{
    /** Proveedor configurado en OCR_PROVIDER; sin clave cae a "manual". "demo" nunca en producción. */
    public static function make(): OcrProvider
    {
        $name = strtolower((string) env('OCR_PROVIDER', 'manual'));
        if ($name === 'demo' && env('APP_ENV', 'production') === 'production') {
            $name = 'manual';
        }
        return match ($name) {
            'openai' => ($key = (string) env('OPENAI_API_KEY', '')) !== ''
                ? new OpenAiVisionProvider($key, (string) env('OPENAI_MODEL', 'gpt-4o-mini'), (int) env('OCR_TIMEOUT_SEC', 40))
                : new ManualProvider(),
            'demo'   => new DemoProvider(),
            default  => new ManualProvider(),
        };
    }
}
