<?php
declare(strict_types=1);

namespace App\Modules\Items\Controllers;

use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Storage\FileStore;
use App\Core\Storage\UploadException;
use App\Core\View;
use App\Modules\Items\Services\Catalog;
use App\Modules\Items\Services\InventoryService;
use App\Modules\Items\Services\ItemAttachments;
use App\Modules\Items\Services\ItemService;
use App\Modules\Items\Services\WarrantyService;

final class ItemController
{
    public function create(Request $r): string
    {
        $roomId = (int) $r->input('estancia', 0) ?: null;
        return $this->form(null, ['room_id' => $roomId, 'quantity' => 1, 'condition_at_purchase' => 'new']);
    }

    public function store(Request $r): Response|string
    {
        $t = tenant();
        $clientId = (int) Auth::clientId();
        [$data, $errors] = ItemService::validate($r->post, Catalog::rooms($t->id, $clientId), Catalog::categories($t->id), $t);
        if ($errors) {
            return $this->form(null, $r->post, $errors);
        }
        $item = Database::transaction(function () use ($t, $clientId, $data, $r) {
            $item = ItemService::create($t->id, $clientId, $data);
            InventoryService::recalc($t->id, $clientId);
            return $item;
        });
        $this->attachUpload($r, $item['id']);
        Session::flash('success', __('item.saved'));
        return Response::redirect('/articulos/' . $item['uuid']);
    }

    public function show(Request $r): string
    {
        $item = $this->item($r);
        $t = tenant();
        $cats = Catalog::categories($t->id);
        $rooms = Catalog::rooms($t->id, (int) Auth::clientId());
        $photos = Database::all(
            'SELECT f.uuid FROM item_photos p JOIN files f ON f.tenant_id = p.tenant_id AND f.id = p.file_id
              WHERE p.tenant_id = ? AND p.item_id = ? AND f.deleted_at IS NULL ORDER BY p.is_cover DESC, p.sort_order, p.id',
            [$t->id, $item['id']]
        );
        $receipt = $item['receipt_id'] ? Database::one(
            'SELECT f.uuid, f.mime FROM receipts r JOIN files f ON f.tenant_id = r.tenant_id AND f.id = r.file_id WHERE r.tenant_id = ? AND r.id = ?',
            [$t->id, $item['receipt_id']]
        ) : null;
        return View::render('items/show', [
            'item'     => $item,
            'category' => $item['category_id'] ? ($cats[$item['category_id']] ?? null) : null,
            'room'     => $item['room_id'] ? ($rooms[$item['room_id']] ?? null) : null,
            'photos'   => $photos,
            'receipt'  => $receipt,
            'docs'     => ItemAttachments::documents($t->id, (int) $item['id']),
            'tasks'    => \App\Modules\Maintenance\MaintenanceService::forItem($t->id, (int) $item['id']),
        ]);
    }

    public function edit(Request $r): string
    {
        $item = $this->item($r);
        $item['price'] = money_input($item['purchase_price_cents']);
        $item['value'] = money_input($item['value_cents']);
        $item['condition'] = $item['condition_at_purchase'];
        // Si coincide con el cálculo automático se deja vacío para que se recalcule
        // al cambiar categoría o estado (p. ej. a segunda mano → 12 meses).
        $cats = Catalog::categories(tenant()->id);
        $catMonths = $item['category_id'] ? (int) ($cats[$item['category_id']]['default_warranty_months'] ?? 0) ?: null : null;
        if ((int) $item['warranty_months'] === WarrantyService::defaultMonths($catMonths, $item['condition'], tenant()->defaultWarrantyMonths)) {
            $item['warranty_months'] = '';
        }
        return $this->form($item, $item);
    }

    public function update(Request $r): Response|string
    {
        $item = $this->item($r);
        $t = tenant();
        $clientId = (int) Auth::clientId();
        [$data, $errors] = ItemService::validate($r->post, Catalog::rooms($t->id, $clientId), Catalog::categories($t->id), $t);
        if ($errors) {
            return $this->form($item, $r->post, $errors);
        }
        Database::transaction(function () use ($t, $clientId, $item, $data) {
            ItemService::update($t->id, (int) $item['id'], $data);
            InventoryService::recalc($t->id, $clientId);
        });
        $this->attachUpload($r, (int) $item['id']);
        Session::flash('success', __('item.saved'));
        return Response::redirect('/articulos/' . $item['uuid']);
    }

    /** Borrado lógico (se conserva para el histórico y posibles siniestros). */
    public function destroy(Request $r): Response
    {
        $item = $this->item($r);
        $t = tenant();
        Database::exec('UPDATE items SET deleted_at = NOW() WHERE tenant_id = ? AND id = ?', [$t->id, $item['id']]);
        InventoryService::recalc($t->id, (int) Auth::clientId());
        Session::flash('success', __('item.deleted'));
        return Response::redirect('/inventario');
    }

    public function addPhoto(Request $r): Response
    {
        $item = $this->item($r);
        $this->attachUpload($r, (int) $item['id']);
        return Response::redirect('/articulos/' . $item['uuid']);
    }

    private function attachUpload(Request $r, int $itemId): void
    {
        $up = $r->files['photo'] ?? null;
        if (!$up || ($up['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return;
        }
        $t = tenant();
        try {
            $file = FileStore::storeUpload($t->id, (int) Auth::id(), 'item_photo', $up, ItemAttachments::MIMES);
            $where = ItemAttachments::attach($t->id, (int) Auth::clientId(), (int) Auth::id(), $itemId, $file);
            if ($where !== 'photo') {
                Session::flash('success', __('item.pdf_' . $where));
            }
        } catch (UploadException $e) {
            Session::flash('error', __($e->getMessage()));
        }
    }

    private function form(?array $item, array $values, array $errors = []): string
    {
        $t = tenant();
        return View::render('items/form', [
            'item'       => $item,
            'v'          => $values,
            'errors'     => $errors,
            'categories' => Catalog::categories($t->id),
            'rooms'      => Catalog::rooms($t->id, (int) Auth::clientId()),
        ]);
    }

    private function item(Request $r): array
    {
        return ItemService::find(tenant()->id, (int) Auth::clientId(), (string) $r->param('uuid')) ?? throw new HttpException(404);
    }
}
