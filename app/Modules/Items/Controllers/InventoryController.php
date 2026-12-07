<?php
declare(strict_types=1);

namespace App\Modules\Items\Controllers;

use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Modules\Items\Services\Catalog;

/** Inventario por vivienda y estancia, y gestión de viviendas/estancias. */
final class InventoryController
{
    public const HOME_TYPES = ['primary', 'secondary', 'rental', 'other'];

    public function index(Request $r): string
    {
        $t = tenant();
        $clientId = (int) Auth::clientId();
        $homes = Catalog::homes($t->id, $clientId);
        $rooms = Catalog::rooms($t->id, $clientId);
        $items = Database::all(
            "SELECT i.uuid, i.name, i.brand, i.home_id, i.room_id, i.quantity, i.value_cents, i.status, i.effective_warranty_until,
                    (SELECT f.uuid FROM item_photos p JOIN files f ON f.tenant_id = p.tenant_id AND f.id = p.file_id
                      WHERE p.tenant_id = i.tenant_id AND p.item_id = i.id AND f.deleted_at IS NULL ORDER BY p.is_cover DESC, p.id LIMIT 1) AS photo
               FROM items i
              WHERE i.tenant_id = ? AND i.client_id = ? AND i.deleted_at IS NULL
              ORDER BY i.name",
            [$t->id, $clientId]
        );
        $profile = Database::one('SELECT inventory_total_cents, inventory_items_count, contents_insured_cents FROM client_profiles WHERE tenant_id = ? AND id = ?', [$t->id, $clientId]);

        // Agrupar: vivienda → estancia → artículos, con subtotales (valor × cantidad)
        $tree = [];
        foreach ($homes as $h) {
            $tree[$h['id']] = ['home' => $h, 'total' => 0, 'rooms' => [], 'loose' => []];
        }
        foreach ($rooms as $rm) {
            $tree[$rm['home_id']]['rooms'][$rm['id']] = ['room' => $rm, 'total' => 0, 'items' => []];
        }
        $unassigned = ['total' => 0, 'items' => []];
        foreach ($items as $it) {
            $counts = !in_array($it['status'], ['disposed', 'stolen'], true);
            $sub = $counts ? (int) $it['value_cents'] * (int) $it['quantity'] : 0;
            if ($it['room_id'] && isset($tree[$it['home_id']]['rooms'][$it['room_id']])) {
                $tree[$it['home_id']]['rooms'][$it['room_id']]['items'][] = $it;
                $tree[$it['home_id']]['rooms'][$it['room_id']]['total'] += $sub;
                $tree[$it['home_id']]['total'] += $sub;
            } elseif ($it['home_id'] && isset($tree[$it['home_id']])) {
                $tree[$it['home_id']]['loose'][] = $it;
                $tree[$it['home_id']]['total'] += $sub;
            } else {
                $unassigned['items'][] = $it;
                $unassigned['total'] += $sub;
            }
        }
        return View::render('inventory/index', [
            'tree' => $tree, 'unassigned' => $unassigned, 'profile' => $profile ?? [],
            'open' => (int) $r->input('vivienda', 0),
        ]);
    }

    public function storeHome(Request $r): Response
    {
        $t = tenant();
        $name = mb_substr((string) $r->input('name', ''), 0, 80);
        $type = in_array($r->input('type'), self::HOME_TYPES, true) ? $r->input('type') : 'secondary';
        if ($name === '') {
            Session::flash('error', __('validation.required'));
            return Response::redirect('/inventario');
        }
        $clientId = (int) Auth::clientId();
        $count = (int) Database::value('SELECT COUNT(*) FROM homes WHERE tenant_id = ? AND client_id = ? AND deleted_at IS NULL', [$t->id, $clientId]);
        if ($count >= 10) {
            throw new HttpException(422);
        }
        $id = Database::insert('homes', ['tenant_id' => $t->id, 'client_id' => $clientId, 'name' => $name, 'type' => $type, 'sort_order' => $count]);
        Session::flash('success', __('inventory.home_added'));
        return Response::redirect('/inventario?vivienda=' . $id);
    }

    public function storeRoom(Request $r): Response
    {
        $t = tenant();
        $home = Database::one(
            'SELECT id FROM homes WHERE tenant_id = ? AND client_id = ? AND id = ? AND deleted_at IS NULL',
            [$t->id, Auth::clientId(), (int) $r->input('home_id', 0)]
        ) ?? throw new HttpException(404);
        $name = mb_substr((string) $r->input('name', ''), 0, 80);
        if ($name === '') {
            Session::flash('error', __('validation.required'));
        } else {
            $n = (int) Database::value('SELECT COUNT(*) FROM rooms WHERE tenant_id = ? AND home_id = ? AND deleted_at IS NULL', [$t->id, $home['id']]);
            if ($n >= 40) {
                throw new HttpException(422);
            }
            Database::insert('rooms', ['tenant_id' => $t->id, 'home_id' => $home['id'], 'name' => $name, 'sort_order' => $n]);
            Session::flash('success', __('inventory.room_added'));
        }
        return Response::redirect('/inventario?vivienda=' . $home['id']);
    }
}
