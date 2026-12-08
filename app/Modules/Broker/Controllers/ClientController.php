<?php
declare(strict_types=1);

namespace App\Modules\Broker\Controllers;

use App\Core\Audit;
use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Storage\UploadException;
use App\Core\View;
use App\Modules\Broker\Services\UnderinsuranceService;
use App\Modules\Items\Services\Catalog;
use App\Modules\Triage\Controllers\BrokerTriageController;
use App\Modules\Vault\VaultService;

/** Clientes en el panel del mediador: lista, ficha, datos de póliza y documentos. */
final class ClientController
{
    public function index(Request $r): string
    {
        $t = tenant();
        [$scope, $args] = BrokerTriageController::scope();
        $q = trim((string) $r->input('q', ''));
        $where = '';
        if ($q !== '') {
            $where = ' AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR cp.policy_number LIKE ?)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $args = [...$args, $like, $like, $like, $like, $like];
        }
        $rows = Database::all(
            "SELECT cp.id, u.first_name, u.last_name, u.email, u.status, cp.created_at, cp.policy_number,
                    cp.inventory_total_cents, cp.inventory_items_count, cp.contents_insured_cents, cp.share_inventory_with_broker,
                    (SELECT a.level FROM underinsurance_alerts a WHERE a.tenant_id = cp.tenant_id AND a.client_id = cp.id AND a.status IN ('open','contacted') ORDER BY a.level = 'critical' DESC LIMIT 1) AS alert_level
               FROM client_profiles cp JOIN users u ON u.tenant_id = cp.tenant_id AND u.id = cp.user_id
              WHERE cp.tenant_id = ? AND cp.deleted_at IS NULL AND u.deleted_at IS NULL $scope $where
              ORDER BY u.first_name, u.last_name LIMIT 500",
            [$t->id, ...$args]
        );
        return View::render('broker/clients', ['rows' => $rows, 'q' => $q]);
    }

    public function show(Request $r): string
    {
        $t = tenant();
        $cp = $this->client($r);
        $clientId = (int) $cp['id'];
        $shared = (bool) $cp['share_inventory_with_broker'];
        Audit::log('client.view', $t->id, Auth::id(), 'client', $clientId, ip: $r->ip());

        // Agregados: visibles siempre (valor por vivienda/estancia y por categoría)
        $byRoom = Database::all(
            "SELECT COALESCE(h.name, '') AS home, COALESCE(rm.name, '') AS room, SUM(i.value_cents * i.quantity) AS total, COUNT(*) AS n
               FROM items i
               LEFT JOIN homes h ON h.tenant_id = i.tenant_id AND h.id = i.home_id
               LEFT JOIN rooms rm ON rm.tenant_id = i.tenant_id AND rm.id = i.room_id
              WHERE i.tenant_id = ? AND i.client_id = ? AND i.deleted_at IS NULL AND i.status NOT IN ('disposed','stolen')
              GROUP BY h.id, rm.id ORDER BY h.sort_order, h.id, rm.sort_order, rm.id",
            [$t->id, $clientId]
        );
        $cats = Catalog::categories($t->id);
        $byCat = Database::all(
            "SELECT i.category_id, SUM(i.value_cents * i.quantity) AS total, COUNT(*) AS n
               FROM items i WHERE i.tenant_id = ? AND i.client_id = ? AND i.deleted_at IS NULL AND i.status NOT IN ('disposed','stolen')
              GROUP BY i.category_id ORDER BY total DESC",
            [$t->id, $clientId]
        );
        foreach ($byCat as &$c) {
            $cat = $c['category_id'] ? ($cats[$c['category_id']] ?? null) : null;
            $c['label'] = $cat ? Catalog::label($cat) : __('category.otros');
            $c['hint'] = $cat['cross_sell_hint'] ?? null;
            $c['valuable'] = (bool) ($cat['is_valuable'] ?? false);
        }
        unset($c);

        // Detalle de artículos: solo con consentimiento
        $items = $shared ? Database::all(
            "SELECT i.name, i.brand, i.model, i.quantity, i.value_cents, i.status, i.effective_warranty_until, i.category_id
               FROM items i WHERE i.tenant_id = ? AND i.client_id = ? AND i.deleted_at IS NULL ORDER BY i.value_cents * i.quantity DESC LIMIT 300",
            [$t->id, $clientId]
        ) : [];

        return View::render('broker/client_show', [
            'cp'       => $cp,
            'byRoom'   => $byRoom,
            'byCat'    => $byCat,
            'items'    => $items,
            'shared'   => $shared,
            'premium'  => \App\Modules\Vouchers\VoucherService::status($t->id, $clientId),
            'alerts'   => Database::all("SELECT * FROM underinsurance_alerts WHERE tenant_id = ? AND client_id = ? AND status IN ('open','contacted') ORDER BY level DESC", [$t->id, $clientId]),
            'requests' => Database::all(
                'SELECT tr.uuid, tr.cause, tr.status, tr.created_at, i.name AS item_name FROM triage_requests tr
                   LEFT JOIN items i ON i.tenant_id = tr.tenant_id AND i.id = tr.item_id
                  WHERE tr.tenant_id = ? AND tr.client_id = ? ORDER BY tr.created_at DESC LIMIT 20',
                [$t->id, $clientId]
            ),
            'docs'     => array_values(array_filter(VaultService::list($t->id, $clientId), fn ($d) => $shared || $d['category'] === 'policy')),
            'agents'   => Database::all("SELECT id, first_name, last_name FROM users WHERE tenant_id = ? AND role IN ('tenant_admin','tenant_agent') AND status = 'active' ORDER BY first_name", [$t->id]),
            'isAdmin'  => Auth::user()['role'] !== 'tenant_agent',
        ]);
    }

    /** Datos de la póliza (los rellena el mediador) + recálculo de infraseguro. */
    public function updatePolicy(Request $r): Response
    {
        $t = tenant();
        $cp = $this->client($r);
        $money = static fn (string $k): ?int => ($v = trim((string) $r->input($k, ''))) === '' ? null : Catalog::parseMoney($v);
        $data = [
            'policy_insurer'         => mb_substr((string) $r->input('policy_insurer', ''), 0, 120) ?: null,
            'policy_number'          => mb_substr((string) $r->input('policy_number', ''), 0, 60) ?: null,
            'policy_renewal_date'    => Catalog::validDate($r->input('policy_renewal_date')),
            'contents_insured_cents' => $money('contents_insured'),
            'valuables_limit_cents'  => $money('valuables_limit'),
            'building_insured_cents' => $money('building_insured'),
            'external_ref'           => mb_substr((string) $r->input('external_ref', ''), 0, 60) ?: null,
            'notes_internal'         => mb_substr((string) $r->input('notes_internal', ''), 0, 5000) ?: null,
        ];
        if (Auth::user()['role'] !== 'tenant_agent' && $r->input('agent_user_id') !== null) {
            $agent = (int) $r->input('agent_user_id');
            $ok = $agent === 0 || Database::value("SELECT 1 FROM users WHERE tenant_id = ? AND id = ? AND role IN ('tenant_admin','tenant_agent')", [$t->id, $agent]);
            if ($ok) {
                $data['agent_user_id'] = $agent ?: null;
            }
        }
        $set = implode(', ', array_map(fn ($k) => "$k = ?", array_keys($data)));
        Database::exec("UPDATE client_profiles SET $set WHERE tenant_id = ? AND id = ?", [...array_values($data), $t->id, $cp['id']]);
        UnderinsuranceService::check($t->id, (int) $cp['id']);
        Audit::log('client.policy_update', $t->id, Auth::id(), 'client', (int) $cp['id'], ip: $r->ip());
        Session::flash('success', __('broker.saved'));
        return Response::redirect('/gestion/clientes/' . $cp['id']);
    }

    /** El mediador sube la póliza (u otro documento) a la bóveda del cliente. */
    public function uploadDoc(Request $r): Response
    {
        $t = tenant();
        $cp = $this->client($r);
        $in = $r->post;
        if (!(int) $cp['share_inventory_with_broker']) {
            $in['category'] = 'policy';   // sin consentimiento solo puede aportar la póliza
        }
        try {
            [, $errors] = VaultService::add($t->id, $cp, $in, $r->files['file'] ?? [], (int) Auth::id());
            Session::flash($errors ? 'error' : 'success', $errors ? reset($errors) : __('vault.saved'));
        } catch (UploadException $e) {
            Session::flash('error', __($e->getMessage()));
        }
        return Response::redirect('/gestion/clientes/' . $cp['id'] . '#documentos');
    }

    private function client(Request $r): array
    {
        $t = tenant();
        $cp = Database::one(
            'SELECT cp.*, u.first_name, u.last_name, u.email, u.phone, u.whatsapp, u.status AS user_status, u.locale, u.last_login_at
               FROM client_profiles cp JOIN users u ON u.tenant_id = cp.tenant_id AND u.id = cp.user_id
              WHERE cp.tenant_id = ? AND cp.id = ? AND cp.deleted_at IS NULL',
            [$t->id, (int) $r->param('id')]
        ) ?? throw new HttpException(404);
        $u = Auth::user();
        if ($u['role'] === 'tenant_agent' && (int) $cp['agent_user_id'] !== (int) $u['id']) {
            throw new HttpException(404);
        }
        return $cp;
    }
}
