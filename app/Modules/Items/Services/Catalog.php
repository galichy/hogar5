<?php
declare(strict_types=1);

namespace App\Modules\Items\Services;

use App\Core\Database;

/** Datos de apoyo de los formularios: categorías, viviendas y estancias del cliente. */
final class Catalog
{
    /** Categorías globales + propias del tenant (las del tenant sustituyen por código). */
    public static function categories(int $tenantId): array
    {
        $rows = Database::all(
            'SELECT * FROM item_categories WHERE tenant_id IS NULL OR tenant_id = ? ORDER BY tenant_id IS NULL, id',
            [$tenantId]
        );
        $out = [];
        foreach ($rows as $r) {
            $out[$r['code']] ??= $r + ['label' => self::label($r)];
        }
        uasort($out, fn ($a, $b) => ($a['code'] === 'otros') <=> ($b['code'] === 'otros') ?: strcoll($a['label'], $b['label']));
        return array_column(array_values($out), null, 'id');
    }

    public static function label(array $cat): string
    {
        $k = 'category.' . $cat['code'];
        $t = __($k);
        return $t !== $k ? $t : (string) $cat['name'];
    }

    public static function homes(int $tenantId, int $clientId): array
    {
        return Database::all(
            'SELECT * FROM homes WHERE tenant_id = ? AND client_id = ? AND deleted_at IS NULL ORDER BY sort_order, id',
            [$tenantId, $clientId]
        );
    }

    /** @return array<int,array> estancias del cliente indexadas por id (con home_name) */
    public static function rooms(int $tenantId, int $clientId): array
    {
        $rows = Database::all(
            'SELECT r.*, h.name AS home_name FROM rooms r JOIN homes h ON h.tenant_id = r.tenant_id AND h.id = r.home_id
              WHERE r.tenant_id = ? AND h.client_id = ? AND r.deleted_at IS NULL AND h.deleted_at IS NULL
              ORDER BY h.sort_order, h.id, r.sort_order, r.id',
            [$tenantId, $clientId]
        );
        return array_column($rows, null, 'id');
    }

    /** Opciones <select> de estancias agrupadas por vivienda. */
    public static function roomOptions(array $rooms, ?int $selected): string
    {
        $html = '';
        $current = null;
        foreach ($rooms as $r) {
            if ($r['home_id'] !== $current) {
                $html .= ($current !== null ? '</optgroup>' : '') . '<optgroup label="' . e($r['home_name']) . '">';
                $current = $r['home_id'];
            }
            $html .= '<option value="' . (int) $r['id'] . '"' . ((int) $r['id'] === $selected ? ' selected' : '') . '>' . e($r['name']) . '</option>';
        }
        return $html . ($current !== null ? '</optgroup>' : '');
    }

    /** Importe escrito por el usuario ("1.299,90", "649.5") → céntimos, o null. */
    public static function parseMoney(mixed $v): ?int
    {
        return \App\Integrations\Ocr\ReceiptNormalizer::cents(is_string($v) ? trim($v) : $v);
    }

    public static function validDate(mixed $v): ?string
    {
        if (!is_string($v) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }
        return $v;
    }
}
