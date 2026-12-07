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
use App\Core\View;
use App\Modules\Items\Services\Catalog;
use App\Modules\Triage\Controllers\BrokerTriageController;

/** Oportunidades de infraseguro y su gestión comercial (ROI para la correduría). */
final class UnderinsuranceController
{
    public const ACTIONS = ['contacted', 'converted', 'dismissed'];

    public function index(Request $r): string
    {
        $t = tenant();
        [$scope, $args] = BrokerTriageController::scope();
        $rows = Database::all(
            "SELECT a.*, u.first_name, u.last_name, u.phone, cp.policy_number
               FROM underinsurance_alerts a
               JOIN client_profiles cp ON cp.tenant_id = a.tenant_id AND cp.id = a.client_id
               JOIN users u ON u.tenant_id = cp.tenant_id AND u.id = cp.user_id
              WHERE a.tenant_id = ? AND a.status IN ('open','contacted') $scope
              ORDER BY a.level = 'critical' DESC, a.ratio_pct DESC",
            [$t->id, ...$args]
        );
        $stats = Database::one(
            "SELECT SUM(status = 'converted') AS converted, SUM(status IN ('converted','dismissed','resolved')) AS handled,
                    COALESCE(SUM(converted_premium_cents), 0) AS premium
               FROM underinsurance_alerts WHERE tenant_id = ? AND created_at >= CURRENT_DATE - INTERVAL 12 MONTH",
            [$t->id]
        ) ?? [];
        return View::render('broker/underinsurance', ['rows' => $rows, 'stats' => $stats]);
    }

    public function update(Request $r): Response
    {
        $t = tenant();
        [$scope, $args] = BrokerTriageController::scope();
        $alert = Database::one(
            "SELECT a.id FROM underinsurance_alerts a JOIN client_profiles cp ON cp.tenant_id = a.tenant_id AND cp.id = a.client_id
              WHERE a.tenant_id = ? AND a.id = ? $scope",
            [$t->id, (int) $r->param('id'), ...$args]
        ) ?? throw new HttpException(404);
        $action = in_array($r->input('action'), self::ACTIONS, true) ? (string) $r->input('action') : throw new HttpException(422);
        $premium = $action === 'converted' ? Catalog::parseMoney($r->input('premium')) : null;
        Database::exec(
            'UPDATE underinsurance_alerts SET status = ?, handled_by_user_id = ?, handled_at = NOW(), converted_premium_cents = ? WHERE tenant_id = ? AND id = ?',
            [$action, Auth::id(), $premium, $t->id, $alert['id']]
        );
        Audit::log('underinsurance.' . $action, $t->id, Auth::id(), 'underinsurance_alert', (int) $alert['id'], ip: $r->ip());
        Session::flash('success', __('broker.saved'));
        return Response::redirect((string) ($r->input('back') === 'client' ? '/gestion/clientes/' . (int) $r->input('client_id') : '/gestion/infraseguro'));
    }
}
