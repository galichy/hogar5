<?php
declare(strict_types=1);

namespace App\Modules\Files;

use App\Core\Audit;
use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Storage\FileStore;

/**
 * Único punto de salida de ficheros privados: /f/{uuid}[?t=1 miniatura][&dl=1 descarga].
 *  - Cliente: solo sus propios ficheros.
 *  - Mediador: ficheros de clientes de su tenant que han consentido compartir
 *    su inventario (los agentes, solo los de sus clientes). Queda auditado.
 */
final class FileController
{
    public function show(Request $r): Response
    {
        $user = Auth::user() ?? throw new HttpException(403);
        $file = Database::one(
            'SELECT * FROM files WHERE uuid = ? AND tenant_id = ? AND deleted_at IS NULL',
            [$r->param('uuid'), tenant()->id]
        ) ?? throw new HttpException(404);

        if (!$this->canView($user, $file)) {
            throw new HttpException(404);   // 404 y no 403: no revelar que existe
        }
        if (Auth::isStaff()) {
            Audit::log('file.view', tenant()->id, (int) $user['id'], 'file', (int) $file['id'], ip: $r->ip());
        }

        $thumb = !empty($r->query['t']);
        $path = FileStore::absolutePath($file, $thumb);
        $mime = $thumb && $file['thumb_path'] ? 'image/webp' : (string) $file['mime'];
        $ext = $mime === 'application/pdf' ? 'pdf' : 'webp';
        $name = preg_replace('/[^A-Za-z0-9._-]/', '_', pathinfo((string) ($file['original_name'] ?: 'fichero'), PATHINFO_FILENAME)) . '.' . $ext;
        $disposition = !empty($r->query['dl']) ? 'attachment' : 'inline';

        return new Response((string) file_get_contents($path), 200, [
            'Content-Type'            => $mime,
            'Content-Length'          => (string) filesize($path),
            'Content-Disposition'     => $disposition . '; filename="' . $name . '"',
            'Cache-Control'           => 'private, max-age=3600',
            'X-Content-Type-Options'  => 'nosniff',
            // un PDF malicioso no puede ejecutar scripts en nuestro origen
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
        ]);
    }

    private function canView(array $user, array $file): bool
    {
        if ((int) $file['owner_user_id'] === (int) $user['id']) {
            return true;
        }
        if (!in_array($user['role'], Auth::STAFF_ROLES, true)) {
            return false;
        }
        $cp = Database::one(
            "SELECT id, share_inventory_with_broker, agent_user_id FROM client_profiles WHERE user_id = ? AND tenant_id = ?",
            [$file["owner_user_id"], $file["tenant_id"]]
        );
        if (!$cp || ($user["role"] === "tenant_agent" && (int) $cp["agent_user_id"] !== (int) $user["id"])) {
            return false;
        }
        if ((int) $cp["share_inventory_with_broker"]) {
            return true;
        }
        // Sin consentimiento general: solo lo que el cliente le ha enviado o le
        // corresponde (fotos de un parte, ticket del artículo averiado, póliza).
        if (in_array($file["kind"], ["damage_photo", "policy"], true)) {
            return true;
        }
        if ($file["kind"] === "receipt") {
            return (bool) Database::value(
                "SELECT 1 FROM triage_requests tr
                   JOIN items i ON i.tenant_id = tr.tenant_id AND i.id = tr.item_id
                   JOIN receipts r ON r.tenant_id = i.tenant_id AND r.id = i.receipt_id
                  WHERE tr.tenant_id = ? AND tr.client_id = ? AND r.file_id = ? LIMIT 1",
                [$file["tenant_id"], $cp["id"], $file["id"]]
            );
        }
        return false;
    }
}
