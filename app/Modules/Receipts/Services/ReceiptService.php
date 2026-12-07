<?php
declare(strict_types=1);

namespace App\Modules\Receipts\Services;

use App\Core\Database;
use App\Integrations\Ocr\ManualProvider;
use App\Integrations\Ocr\OcrException;
use App\Integrations\Ocr\OcrFactory;
use App\Integrations\Ocr\OcrProvider;
use App\Integrations\Ocr\ReceiptNormalizer;
use App\Core\Storage\FileStore;

/**
 * Ciclo de un ticket: uploaded → processing → needs_review → confirmed.
 * El OCR se ejecuta al abrir la pantalla de "leyendo…" (sin colas) y el cron
 * reintenta los que se quedaron a medias. Tras 3 intentos fallidos el ticket
 * pasa a revisión vacía para que el usuario lo rellene a mano.
 */
final class ReceiptService
{
    public const MAX_ATTEMPTS = 3;
    public const MIMES = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

    public static function create(int $tenantId, int $clientId, int $userId, array $upload): int
    {
        $file = FileStore::storeUpload($tenantId, $userId, 'receipt', $upload, self::MIMES);
        return Database::insert('receipts', [
            'tenant_id' => $tenantId, 'client_id' => $clientId, 'file_id' => (int) $file['id'], 'status' => 'uploaded',
        ]);
    }

    public static function find(int $tenantId, int $clientId, int $id): ?array
    {
        return Database::one(
            'SELECT r.*, f.uuid AS file_uuid, f.mime AS file_mime FROM receipts r
               JOIN files f ON f.tenant_id = r.tenant_id AND f.id = r.file_id
              WHERE r.tenant_id = ? AND r.client_id = ? AND r.id = ? AND r.deleted_at IS NULL',
            [$tenantId, $clientId, $id]
        );
    }

    /**
     * Reclama el ticket de forma atómica y ejecuta el OCR. Si otro proceso ya lo
     * tiene, no hace nada. Devuelve true si se procesó en esta llamada.
     */
    public static function process(int $tenantId, int $receiptId, ?OcrProvider $provider = null): bool
    {
        $claimed = Database::exec(
            "UPDATE receipts SET status = 'processing', processing_started_at = NOW(), ocr_attempts = ocr_attempts + 1
              WHERE tenant_id = ? AND id = ? AND deleted_at IS NULL
                AND (status = 'uploaded' OR (status = 'processing' AND processing_started_at < NOW() - INTERVAL 5 MINUTE))",
            [$tenantId, $receiptId]
        );
        if ($claimed !== 1) {
            return false;
        }
        $r = Database::one(
            'SELECT r.*, f.path, f.thumb_path, f.mime, f.owner_user_id FROM receipts r
               JOIN files f ON f.tenant_id = r.tenant_id AND f.id = r.file_id WHERE r.tenant_id = ? AND r.id = ?',
            [$tenantId, $receiptId]
        );
        $provider ??= self::overQuota($tenantId, (int) $r['client_id']) ? new ManualProvider() : OcrFactory::make();

        $t0 = hrtime(true);
        try {
            $res = $provider->extract(FileStore::absolutePath($r), (string) $r['mime']);
            $d = $res->data;
            Database::exec(
                "UPDATE receipts SET status = 'needs_review', merchant_name = ?, merchant_tax_id = ?, purchase_date = ?, total_cents = ?,
                        currency = ?, ocr_provider = ?, ocr_model = ?, ocr_confidence = ?, ocr_json = ?, ocr_error = NULL
                  WHERE tenant_id = ? AND id = ?",
                [$d['merchant_name'], $d['merchant_tax_id'], $d['purchase_date'], $d['total_cents'], $d['currency'],
                 $provider->name(), $res->model, $d['confidence'], json_encode($d, JSON_UNESCAPED_UNICODE), $tenantId, $receiptId]
            );
            if ($res->billable) {
                self::logUsage($tenantId, $r, $provider->name(), $res->model, $res->inputTokens, $res->outputTokens, $res->costMicros, true, $t0);
            }
            return true;
        } catch (OcrException | \Throwable $e) {
            $giveUp = (int) $r['ocr_attempts'] >= self::MAX_ATTEMPTS;
            Database::exec(
                'UPDATE receipts SET status = ?, ocr_provider = ?, ocr_error = ?, ocr_json = ? WHERE tenant_id = ? AND id = ?',
                [$giveUp ? 'needs_review' : 'uploaded', $provider->name(), mb_substr($e->getMessage(), 0, 500),
                 $giveUp ? json_encode(ReceiptNormalizer::empty()) : null, $tenantId, $receiptId]
            );
            if ($provider->name() !== 'manual' && $provider->name() !== 'demo') {
                self::logUsage($tenantId, $r, $provider->name(), null, 0, 0, 0, false, $t0);
            }
            error_log('[ocr] receipt ' . $receiptId . ': ' . $e->getMessage());
            return true;
        }
    }

    /** Límite mensual de lecturas automáticas por cliente (OCR_MAX_PER_CLIENT_MONTH, 0 = sin límite). */
    public static function overQuota(int $tenantId, int $clientId): bool
    {
        $max = (int) env('OCR_MAX_PER_CLIENT_MONTH', 30);
        if ($max <= 0) {
            return false;
        }
        $used = (int) Database::value(
            "SELECT COUNT(*) FROM api_usage_log u JOIN receipts r ON r.tenant_id = u.tenant_id AND r.id = u.ref_id
              WHERE u.tenant_id = ? AND u.ref_type = 'receipt' AND u.operation = 'ocr_receipt' AND u.success = 1
                AND r.client_id = ? AND u.created_at >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')",
            [$tenantId, $clientId]
        );
        return $used >= $max;
    }

    /** @return array normalizado (ReceiptNormalizer) */
    public static function data(array $receipt): array
    {
        $d = json_decode((string) ($receipt['ocr_json'] ?? ''), true);
        return is_array($d) ? $d + ReceiptNormalizer::empty() : ReceiptNormalizer::empty();
    }

    private static function logUsage(int $tenantId, array $r, string $provider, ?string $model, int $in, int $out, int $cost, bool $ok, int $t0): void
    {
        Database::insert('api_usage_log', [
            'tenant_id' => $tenantId, 'user_id' => $r['owner_user_id'], 'provider' => $provider, 'operation' => 'ocr_receipt',
            'model' => $model, 'input_tokens' => $in, 'output_tokens' => $out, 'units' => 1, 'cost_micros' => $cost,
            'success' => $ok ? 1 : 0, 'latency_ms' => (int) ((hrtime(true) - $t0) / 1e6), 'ref_type' => 'receipt', 'ref_id' => (int) $r['id'],
        ]);
    }
}
