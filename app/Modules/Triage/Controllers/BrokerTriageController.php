<?php
declare(strict_types=1);

namespace App\Modules\Triage\Controllers;

use App\Core\Audit;
use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Modules\Triage\Services\TriageService;

/** Solicitudes de triaje en el panel del mediador. */
final class BrokerTriageController
{
    public function index(Request $r): string
    {
        $t = tenant();
        $status = in_array($r->input('estado'), TriageService::STATUSES, true) ? (string) $r->input('estado') : null;
        [$scopeSql, $scopeArgs] = self::scope();
        $rows = Database::all(
            "SELECT tr.uuid, tr.cause, tr.warranty_state, tr.status, tr.created_at, tr.insurer_claim_ref,
                    u.first_name, u.last_name, i.name AS item_name, a.first_name AS agent_name
               FROM triage_requests tr
               JOIN client_profiles cp ON cp.tenant_id = tr.tenant_id AND cp.id = tr.client_id
               JOIN users u ON u.tenant_id = cp.tenant_id AND u.id = cp.user_id
               LEFT JOIN items i ON i.tenant_id = tr.tenant_id AND i.id = tr.item_id
               LEFT JOIN users a ON a.tenant_id = tr.tenant_id AND a.id = tr.assigned_user_id
              WHERE tr.tenant_id = ? $scopeSql" . ($status ? ' AND tr.status = ?' : " AND tr.status IN ('new','in_progress','claim_opened')") . '
              ORDER BY tr.status = \'new\' DESC, tr.created_at DESC LIMIT 200',
            [$t->id, ...$scopeArgs, ...($status ? [$status] : [])]
        );
        return View::render('broker/triage_index', ['rows' => $rows, 'status' => $status]);
    }

    public function show(Request $r): string
    {
        $req = $this->find($r);
        Audit::log('triage.view', tenant()->id, Auth::id(), 'triage', (int) $req['id'], ip: $r->ip());
        return View::render('broker/triage_show', [
            'req' => $req, 'photos' => TriageService::photos($req),
            'shareUrl' => TriageService::shareUrl($r->baseUrl(), $req),
        ]);
    }

    public function update(Request $r): Response
    {
        $req = $this->find($r);
        $status = in_array($r->input('status'), TriageService::STATUSES, true) ? (string) $r->input('status') : $req['status'];
        Database::exec(
            'UPDATE triage_requests SET status = ?, insurer_claim_ref = ?, broker_notes = ?,
                    assigned_user_id = COALESCE(assigned_user_id, ?),
                    closed_at = IF(? IN (\'closed\',\'rejected\'), COALESCE(closed_at, NOW()), NULL)
              WHERE tenant_id = ? AND id = ?',
            [$status, mb_substr((string) $r->input('insurer_claim_ref', ''), 0, 60) ?: null,
             mb_substr((string) $r->input('broker_notes', ''), 0, 5000) ?: null, Auth::id(), $status, tenant()->id, $req['id']]
        );
        Audit::log('triage.update', tenant()->id, Auth::id(), 'triage', (int) $req['id'], ['status' => $status], ip: $r->ip());
        Session::flash('success', __('broker.saved'));
        return Response::redirect('/gestion/solicitudes/' . $req['uuid']);
    }

    /** Los agentes solo ven los clientes asignados. @return array{0:string,1:array} */
    public static function scope(string $alias = 'cp'): array
    {
        $u = Auth::user();
        return $u['role'] === 'tenant_agent' ? [" AND $alias.agent_user_id = ?", [(int) $u['id']]] : ['', []];
    }

    private function find(Request $r): array
    {
        $req = TriageService::find(tenant()->id, (string) $r->param('uuid')) ?? throw new HttpException(404);
        $u = Auth::user();
        if ($u['role'] === 'tenant_agent') {
            $agent = Database::value('SELECT agent_user_id FROM client_profiles WHERE tenant_id = ? AND id = ?', [tenant()->id, $req['client_id']]);
            if ((int) $agent !== (int) $u['id']) {
                throw new HttpException(404);
            }
        }
        return $req;
    }
}
