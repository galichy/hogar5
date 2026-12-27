<?php
declare(strict_types=1);

namespace App\Modules\Items\Services;

use App\Core\Database;

/**
 * Archivos de un artículo. El usuario sube lo que tenga por un solo sitio y aquí
 * se coloca: foto → galería; primer PDF → ticket del artículo; más PDF →
 * documentos del artículo (visibles también en la bóveda).
 */
final class ItemAttachments
{
    public const MIMES = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

    /**
     * @param array $file fila de `files`
     * @return string dónde ha quedado: photo | receipt | document
     */
    public static function attach(int $tenantId, int $clientId, int $userId, int $itemId, array $file): string
    {
        $fileId = (int) $file['id'];
        if ($file['mime'] !== 'application/pdf') {
            $hasCover = (bool) Database::value('SELECT 1 FROM item_photos WHERE tenant_id = ? AND item_id = ? AND is_cover = 1', [$tenantId, $itemId]);
            Database::insert('item_photos', ['tenant_id' => $tenantId, 'item_id' => $itemId, 'file_id' => $fileId, 'is_cover' => $hasCover ? 0 : 1]);
            return 'photo';
        }

        return Database::transaction(static function () use ($tenantId, $clientId, $userId, $itemId, $file, $fileId): string {
            $item = Database::one('SELECT receipt_id FROM items WHERE tenant_id = ? AND client_id = ? AND id = ? FOR UPDATE', [$tenantId, $clientId, $itemId]);
            if ($item === null) {
                throw new \RuntimeException("Artículo $itemId no encontrado");
            }
            if ($item['receipt_id'] === null) {
                $receiptId = Database::insert('receipts', [
                    'tenant_id' => $tenantId, 'client_id' => $clientId, 'file_id' => $fileId, 'status' => 'confirmed', 'ocr_provider' => 'manual',
                ]);
                Database::exec('UPDATE items SET receipt_id = ? WHERE tenant_id = ? AND id = ?', [$receiptId, $tenantId, $itemId]);
                Database::exec("UPDATE files SET kind = 'receipt' WHERE tenant_id = ? AND id = ?", [$tenantId, $fileId]);
                return 'receipt';
            }
            Database::insert('vault_documents', [
                'tenant_id' => $tenantId, 'client_id' => $clientId, 'item_id' => $itemId, 'file_id' => $fileId, 'category' => 'other',
                'title' => mb_substr(pathinfo((string) ($file['original_name'] ?: 'PDF'), PATHINFO_FILENAME) ?: 'PDF', 0, 190),
                'uploaded_by_user_id' => $userId,
            ]);
            Database::exec("UPDATE files SET kind = 'vault' WHERE tenant_id = ? AND id = ?", [$tenantId, $fileId]);
            return 'document';
        });
    }

    /** @return list<array{title:string,uuid:string}> */
    public static function documents(int $tenantId, int $itemId): array
    {
        return Database::all(
            'SELECT d.title, f.uuid FROM vault_documents d JOIN files f ON f.tenant_id = d.tenant_id AND f.id = d.file_id
              WHERE d.tenant_id = ? AND d.item_id = ? AND d.deleted_at IS NULL AND f.deleted_at IS NULL ORDER BY d.id',
            [$tenantId, $itemId]
        );
    }
}
