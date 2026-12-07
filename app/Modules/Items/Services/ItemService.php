<?php
declare(strict_types=1);

namespace App\Modules\Items\Services;

use App\Core\Database;
use App\Core\Tenant\Tenant;
use Ramsey\Uuid\Uuid;

/** Alta y edición de artículos (formulario manual y confirmación de tickets). */
final class ItemService
{
    public const CONDITIONS = ['new', 'second_hand', 'gift', 'unknown'];
    public const STATUSES = ['active', 'broken', 'repaired', 'disposed', 'stolen'];

    /**
     * Valida la entrada del formulario.
     * @param array<int,array> $rooms estancias del cliente (Catalog::rooms)
     * @param array<int,array> $categories (Catalog::categories)
     * @return array{0:array,1:array<string,string>} [datos, errores]
     */
    public static function validate(array $in, array $rooms, array $categories, Tenant $tenant): array
    {
        $errors = [];
        $name = mb_substr(trim((string) ($in['name'] ?? '')), 0, 190);
        if ($name === '') {
            $errors['name'] = __('validation.required');
        }
        $roomId = (int) ($in['room_id'] ?? 0) ?: null;
        if ($roomId !== null && !isset($rooms[$roomId])) {
            $roomId = null;
        }
        $catId = (int) ($in['category_id'] ?? 0) ?: null;
        if ($catId !== null && !isset($categories[$catId])) {
            $catId = null;
        }
        $condition = in_array($in['condition'] ?? '', self::CONDITIONS, true) ? $in['condition'] : 'new';
        $qty = max(1, min(999, (int) ($in['quantity'] ?? 1)));

        $date = null;
        if (($in['purchase_date'] ?? '') !== '') {
            $date = Catalog::validDate($in['purchase_date']);
            if ($date === null || $date > date('Y-m-d')) {
                $errors['purchase_date'] = __('validation.date');
                $date = null;
            }
        }
        $price = Catalog::parseMoney($in['price'] ?? null);
        if (($in['price'] ?? '') !== '' && $price === null) {
            $errors['price'] = __('validation.money');
        }
        $value = Catalog::parseMoney($in['value'] ?? null);
        if (($in['value'] ?? '') !== '' && $value === null) {
            $errors['value'] = __('validation.money');
        }

        $months = ($in['warranty_months'] ?? '') !== '' ? max(0, min(240, (int) $in['warranty_months'])) : null;
        if ($months === null) {
            $catMonths = $catId ? (int) ($categories[$catId]['default_warranty_months'] ?? 0) ?: null : null;
            $months = WarrantyService::defaultMonths($catMonths, $condition, $tenant->defaultWarrantyMonths);
        }
        $ext = null;
        if (($in['extended_warranty_expires_on'] ?? '') !== '') {
            $ext = Catalog::validDate($in['extended_warranty_expires_on']);
            if ($ext === null) {
                $errors['extended_warranty_expires_on'] = __('validation.date');
            }
        }
        $str = static fn (string $k, int $max): ?string => ($v = mb_substr(trim((string) ($in[$k] ?? '')), 0, $max)) === '' ? null : $v;
        $url = $str('manufacturer_support_url', 255);
        if ($url !== null && !preg_match('#^https?://#i', $url)) {
            $url = 'https://' . $url;
        }

        $data = [
            'name'                         => $name,
            'room_id'                      => $roomId,
            'home_id'                      => $roomId ? (int) $rooms[$roomId]['home_id'] : null,
            'category_id'                  => $catId,
            'brand'                        => $str('brand', 80),
            'model'                        => $str('model', 120),
            'serial_number'                => $str('serial_number', 120),
            'quantity'                     => $qty,
            'purchase_date'                => $date,
            'purchase_price_cents'         => $price,
            'value_cents'                  => $value ?? $price ?? 0,
            'merchant_name'                => $str('merchant_name', 190),
            'condition_at_purchase'        => $condition,
            'warranty_months'              => $months ?: null,
            'warranty_expires_on'          => WarrantyService::expiresOn($date, $months ?: null),
            'extended_warranty_expires_on' => $ext,
            'extended_warranty_provider'   => $str('extended_warranty_provider', 120),
            'manufacturer_support_phone'   => $str('manufacturer_support_phone', 30),
            'manufacturer_support_url'     => $url,
            'notes'                        => $str('notes', 2000),
        ];
        if (isset($in['status']) && in_array($in['status'], self::STATUSES, true)) {
            $data['status'] = $in['status'];
        }
        return [$data, $errors];
    }

    /** @return array{id:int,uuid:string} */
    public static function create(int $tenantId, int $clientId, array $data, ?int $receiptId = null): array
    {
        $uuid = Uuid::uuid4()->toString();
        $id = Database::insert('items', $data + [
            'uuid' => $uuid, 'tenant_id' => $tenantId, 'client_id' => $clientId, 'receipt_id' => $receiptId,
        ]);
        return ['id' => $id, 'uuid' => $uuid];
    }

    public static function update(int $tenantId, int $itemId, array $data): void
    {
        $set = implode(', ', array_map(fn ($k) => "`$k` = ?", array_keys($data)));
        Database::exec("UPDATE items SET $set WHERE tenant_id = ? AND id = ?", [...array_values($data), $tenantId, $itemId]);
    }

    /** Artículo del cliente por uuid (o null). */
    public static function find(int $tenantId, int $clientId, string $uuid): ?array
    {
        return Database::one(
            'SELECT * FROM items WHERE tenant_id = ? AND client_id = ? AND uuid = ? AND deleted_at IS NULL',
            [$tenantId, $clientId, $uuid]
        );
    }
}
