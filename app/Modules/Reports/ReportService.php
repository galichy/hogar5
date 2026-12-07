<?php
declare(strict_types=1);

namespace App\Modules\Reports;

use App\Core\Database;
use App\Core\Storage\FileStore;
use App\Core\Tenant\Tenant;
use App\Core\View;
use App\Modules\Items\Services\Catalog;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Informe pericial del inventario en PDF: portada con la marca, datos del
 * asegurado y la póliza, resumen por vivienda/estancia, una fila por artículo
 * con miniatura, y anexo con las imágenes de los tickets. Pie con la huella
 * SHA-256 de los datos para poder demostrar que no se han alterado.
 */
final class ReportService
{
    public const MAX_RECEIPT_IMAGES = 60;

    /** @return array{pdf:string,hash:string,items:int} */
    public static function build(Tenant $t, int $clientId): array
    {
        @set_time_limit(120);
        $client = Database::one(
            'SELECT cp.*, u.first_name, u.last_name, u.email, u.phone FROM client_profiles cp
               JOIN users u ON u.tenant_id = cp.tenant_id AND u.id = cp.user_id WHERE cp.tenant_id = ? AND cp.id = ?',
            [$t->id, $clientId]
        );
        $homes = array_column(Catalog::homes($t->id, $clientId), null, 'id');
        $rooms = Catalog::rooms($t->id, $clientId);
        $cats = Catalog::categories($t->id);
        $items = Database::all(
            "SELECT i.*, (SELECT f.path FROM item_photos p JOIN files f ON f.tenant_id = p.tenant_id AND f.id = p.file_id
                           WHERE p.tenant_id = i.tenant_id AND p.item_id = i.id AND f.deleted_at IS NULL ORDER BY p.is_cover DESC, p.id LIMIT 1) AS photo_path,
                    (SELECT f.thumb_path FROM item_photos p JOIN files f ON f.tenant_id = p.tenant_id AND f.id = p.file_id
                           WHERE p.tenant_id = i.tenant_id AND p.item_id = i.id AND f.deleted_at IS NULL ORDER BY p.is_cover DESC, p.id LIMIT 1) AS photo_thumb
               FROM items i
              WHERE i.tenant_id = ? AND i.client_id = ? AND i.deleted_at IS NULL AND i.status NOT IN ('disposed')
              ORDER BY i.home_id IS NULL, i.home_id, i.room_id IS NULL, i.room_id, i.name",
            [$t->id, $clientId]
        );

        // Agrupar por vivienda → estancia
        $groups = [];
        $total = 0;
        foreach ($items as &$it) {
            $it['category_label'] = $it['category_id'] && isset($cats[$it['category_id']]) ? Catalog::label($cats[$it['category_id']]) : '';
            $it['thumb'] = $it['photo_thumb'] ? self::jpegDataUri(['path' => $it['photo_path'], 'thumb_path' => $it['photo_thumb']], true, 160) : null;
            $sub = $it['status'] === 'stolen' ? 0 : (int) $it['value_cents'] * (int) $it['quantity'];
            $homeName = $it['home_id'] && isset($homes[$it['home_id']]) ? $homes[$it['home_id']]['name'] : __('inventory.unassigned');
            $roomName = $it['room_id'] && isset($rooms[$it['room_id']]) ? $rooms[$it['room_id']]['name'] : __('item.no_room');
            $groups[$homeName]['total'] = ($groups[$homeName]['total'] ?? 0) + $sub;
            $groups[$homeName]['rooms'][$roomName]['total'] = ($groups[$homeName]['rooms'][$roomName]['total'] ?? 0) + $sub;
            $groups[$homeName]['rooms'][$roomName]['items'][] = $it;
            $total += $sub;
        }
        unset($it);

        // Anexo: imágenes de los tickets (los PDF se listan; siguen disponibles en la app)
        $receipts = Database::all(
            "SELECT DISTINCT r.id, r.merchant_name, r.purchase_date, f.path, f.thumb_path, f.mime
               FROM receipts r JOIN files f ON f.tenant_id = r.tenant_id AND f.id = r.file_id AND f.deleted_at IS NULL
              WHERE r.tenant_id = ? AND r.client_id = ? AND r.status = 'confirmed' AND r.deleted_at IS NULL
              ORDER BY r.purchase_date, r.id LIMIT " . self::MAX_RECEIPT_IMAGES,
            [$t->id, $clientId]
        );
        foreach ($receipts as &$rc) {
            $rc['img'] = str_starts_with((string) $rc['mime'], 'image/') ? self::jpegDataUri($rc, false, 900) : null;
        }
        unset($rc);

        $hash = hash('sha256', json_encode(array_map(fn ($i) => [
            $i['uuid'], $i['name'], $i['brand'], $i['model'], $i['serial_number'], $i['purchase_date'],
            $i['purchase_price_cents'], $i['value_cents'], $i['quantity'], $i['updated_at'],
        ], $items), JSON_UNESCAPED_UNICODE));

        $html = View::render('reports/inventory', [
            'tenant' => $t, 'client' => $client, 'groups' => $groups, 'total' => $total, 'count' => count($items),
            'receipts' => $receipts, 'hash' => $hash, 'generatedAt' => date('Y-m-d H:i'),
        ]);

        $opt = new Options();
        $opt->set('isRemoteEnabled', false);
        $opt->set('defaultFont', 'DejaVu Sans');
        $opt->set('tempDir', storage_path('cache'));
        $opt->set('chroot', [BASE_PATH . '/resources']);
        $pdf = new Dompdf($opt);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();
        $canvas = $pdf->getCanvas();
        $font = $pdf->getFontMetrics()->getFont('DejaVu Sans');
        $canvas->page_text(40, 815, __('report.page', ['n' => '{PAGE_NUM}', 'total' => '{PAGE_COUNT}']) . '  ·  SHA-256 ' . substr($hash, 0, 16) . '…',
            $font, 7, [0.45, 0.5, 0.55]);

        return ['pdf' => (string) $pdf->output(), 'hash' => $hash, 'items' => count($items)];
    }

    /** Guarda el PDF en storage/reports (privado) y devuelve la fila de `files`. */
    public static function store(int $tenantId, int $ownerUserId, string $pdf, string $name): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'rep');
        file_put_contents($tmp, $pdf);
        try {
            return FileStore::storePath($tenantId, $ownerUserId, 'report', $tmp, ['application/pdf'], $name);
        } finally {
            @unlink($tmp);
        }
    }

    /** Imagen WebP del almacén → JPEG en data URI (dompdf no siempre lee WebP). */
    private static function jpegDataUri(array $file, bool $thumb, int $maxSide): ?string
    {
        try {
            $path = FileStore::absolutePath($file, $thumb);
        } catch (\Throwable) {
            return null;
        }
        $img = @imagecreatefromstring((string) file_get_contents($path));
        if (!$img) {
            return null;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, $maxSide / max($w, $h));
        if ($scale < 1) {
            $dst = imagecreatetruecolor((int) round($w * $scale), (int) round($h * $scale));
            imagecopyresampled($dst, $img, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);
            $img = $dst;
        }
        ob_start();
        imagejpeg($img, null, 72);
        return 'data:image/jpeg;base64,' . base64_encode((string) ob_get_clean());
    }
}
