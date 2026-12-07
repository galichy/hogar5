<?php
declare(strict_types=1);

namespace App\Integrations\Ocr;

/**
 * OCR con OpenAI (visión) y salida JSON estricta (response_format json_schema).
 * Imágenes: image_url con data URI. PDF: entrada "file" con file_data base64.
 * No se envía ningún dato del cliente salvo el propio documento.
 */
final class OpenAiVisionProvider implements OcrProvider
{
    private const ENDPOINT = 'https://api.openai.com/v1/chat/completions';
    /** Precio aproximado por millón de tokens (USD≈EUR) para estimar coste; ajustable por .env. */
    private const DEFAULT_PRICE = ['gpt-4o-mini' => [0.15, 0.60], 'gpt-4o' => [2.50, 10.00], 'gpt-4.1-mini' => [0.40, 1.60]];

    public function __construct(
        private readonly string $apiKey,
        private readonly string $model = 'gpt-4o-mini',
        private readonly int $timeout = 40,
    ) {}

    public function name(): string
    {
        return 'openai';
    }

    public function extract(string $absolutePath, string $mime): OcrResult
    {
        $bytes = @file_get_contents($absolutePath);
        if ($bytes === false) {
            throw new OcrException('No se puede leer el fichero');
        }
        $b64 = base64_encode($bytes);
        $doc = $mime === 'application/pdf'
            ? ['type' => 'file', 'file' => ['filename' => 'ticket.pdf', 'file_data' => 'data:application/pdf;base64,' . $b64]]
            : ['type' => 'image_url', 'image_url' => ['url' => 'data:' . $mime . ';base64,' . $b64, 'detail' => 'high']];

        $payload = [
            'model'           => $this->model,
            'temperature'     => 0,
            'max_tokens'      => 1500,
            'response_format' => ['type' => 'json_schema', 'json_schema' => ['name' => 'receipt', 'strict' => true, 'schema' => self::schema()]],
            'messages'        => [
                ['role' => 'system', 'content' => self::PROMPT],
                ['role' => 'user', 'content' => [['type' => 'text', 'text' => 'Extrae los datos de este ticket o factura.'], $doc]],
            ],
        ];

        $ch = curl_init(self::ENDPOINT);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $this->apiKey, 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_SLASHES),
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new OcrException('Conexión con OpenAI fallida: ' . $err);
        }
        $json = json_decode((string) $body, true);
        if ($status !== 200 || !is_array($json)) {
            $msg = is_array($json) ? (string) ($json['error']['message'] ?? '') : '';
            throw new OcrException('OpenAI HTTP ' . $status . ($msg !== '' ? ': ' . mb_substr($msg, 0, 200) : ''));
        }
        $choice = $json['choices'][0]['message'] ?? [];
        if (!empty($choice['refusal'])) {
            throw new OcrException('OpenAI rechazó el documento');
        }
        $raw = json_decode((string) ($choice['content'] ?? ''), true);
        if (!is_array($raw)) {
            throw new OcrException('Respuesta OCR no es JSON válido');
        }

        $in = (int) ($json['usage']['prompt_tokens'] ?? 0);
        $out = (int) ($json['usage']['completion_tokens'] ?? 0);
        [$pIn, $pOut] = self::DEFAULT_PRICE[$this->model] ?? [0.15, 0.60];
        $cost = (int) round($in * $pIn + $out * $pOut);   // tokens × €/M = micros de €

        return new OcrResult(ReceiptNormalizer::normalize($raw), (string) ($json['model'] ?? $this->model), $in, $out, $cost, true);
    }

    private const PROMPT = <<<'TXT'
Eres un extractor de datos de tickets y facturas de compra españoles y europeos.
Devuelve SOLO los datos visibles; si un dato no aparece o no se lee, usa null. No inventes.
- purchase_date en formato AAAA-MM-DD (en España las fechas se escriben DD/MM/AAAA).
- Importes como número decimal con punto, IVA incluido.
- lines: un elemento por producto comprado (ignora bolsas, descuentos y portes salvo que sean el único producto).
- category: elige la más adecuada de la lista o null.
- serial_numbers: números de serie, IMEI o S/N que aparezcan.
- confidence: tu confianza global de 0 a 1.
TXT;

    private static function schema(): array
    {
        $nStr = ['type' => ['string', 'null']];
        $nNum = ['type' => ['number', 'null']];
        return [
            'type' => 'object', 'additionalProperties' => false,
            'required' => ['merchant_name', 'merchant_tax_id', 'purchase_date', 'total', 'currency', 'lines', 'serial_numbers', 'confidence'],
            'properties' => [
                'merchant_name' => $nStr, 'merchant_tax_id' => $nStr, 'purchase_date' => $nStr,
                'total' => $nNum, 'currency' => $nStr,
                'lines' => ['type' => 'array', 'items' => [
                    'type' => 'object', 'additionalProperties' => false,
                    'required' => ['description', 'brand', 'model', 'serial_number', 'quantity', 'unit_price', 'total', 'category'],
                    'properties' => [
                        'description' => ['type' => 'string'], 'brand' => $nStr, 'model' => $nStr, 'serial_number' => $nStr,
                        'quantity' => $nNum, 'unit_price' => $nNum, 'total' => $nNum,
                        'category' => ['type' => ['string', 'null'], 'enum' => array_merge(ReceiptNormalizer::CATEGORIES, [null])],
                    ],
                ]],
                'serial_numbers' => ['type' => 'array', 'items' => ['type' => 'string']],
                'confidence' => ['type' => 'number'],
            ],
        ];
    }
}
