<?php
declare(strict_types=1);

namespace App\Modules\Broker\Controllers;

use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\Qr;
use App\Core\Request;
use App\Core\View;

/**
 * Panel del mediador. tenant_admin ve toda la delegación;
 * tenant_agent solo los clientes asignados a él.
 */
final class DashboardController
{
    public function index(Request $r): string
    {
        $tenant = tenant();
        $user = Auth::user();
        $isAgent = $user['role'] === 'tenant_agent';
        $scope = $isAgent ? ' AND cp.agent_user_id = ' . (int) $user['id'] : '';

        $kpi = Database::one(
            "SELECT COUNT(*) AS total,
                    SUM(u.status = 'active') AS active,
                    SUM(u.status = 'pending') AS pending,
                    SUM(cp.created_at >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')) AS new_month,
                    COALESCE(SUM(cp.inventory_total_cents), 0) AS inventory
               FROM client_profiles cp JOIN users u ON u.id = cp.user_id
              WHERE cp.tenant_id = ? AND cp.deleted_at IS NULL AND u.deleted_at IS NULL $scope",
            [$tenant->id]
        ) ?? [];

        $clients = Database::all(
            "SELECT cp.id, u.first_name, u.last_name, u.email, u.phone, u.status, u.locale, cp.created_at,
                    cp.inventory_total_cents, cp.inventory_items_count, cp.contents_insured_cents,
                    a.first_name AS agent_name, c.label AS code_label
               FROM client_profiles cp
               JOIN users u ON u.id = cp.user_id
               LEFT JOIN users a ON a.id = cp.agent_user_id
               LEFT JOIN invite_codes c ON c.id = cp.invite_code_id
              WHERE cp.tenant_id = ? AND cp.deleted_at IS NULL AND u.deleted_at IS NULL $scope
              ORDER BY cp.created_at DESC LIMIT 50",
            [$tenant->id]
        );

        $codes = Database::all(
            "SELECT c.*, u.first_name AS agent_name
               FROM invite_codes c LEFT JOIN users u ON u.id = c.agent_user_id
              WHERE c.tenant_id = ?" . ($isAgent ? ' AND c.agent_user_id = ' . (int) $user['id'] : '') . '
              ORDER BY c.is_active DESC, c.created_at DESC',
            [$tenant->id]
        );
        foreach ($codes as &$c) {
            $c['url'] = $r->baseUrl() . '/alta/' . $c['code'];
            $c['qr'] = Qr::dataUri($c['url'], 180, $tenant->primaryHex);
        }
        unset($c);

        $kpi['underinsured'] = (int) Database::value(
            "SELECT COUNT(DISTINCT a.client_id) FROM underinsurance_alerts a JOIN client_profiles cp ON cp.tenant_id = a.tenant_id AND cp.id = a.client_id
              WHERE a.tenant_id = ? AND a.status IN ('open','contacted') $scope",
            [$tenant->id]
        );
        $requests = Database::all(
            "SELECT tr.uuid, tr.cause, tr.status, tr.created_at, u.first_name, u.last_name, i.name AS item_name
               FROM triage_requests tr
               JOIN client_profiles cp ON cp.tenant_id = tr.tenant_id AND cp.id = tr.client_id
               JOIN users u ON u.tenant_id = cp.tenant_id AND u.id = cp.user_id
               LEFT JOIN items i ON i.tenant_id = tr.tenant_id AND i.id = tr.item_id
              WHERE tr.tenant_id = ? AND tr.status IN ('new','in_progress') $scope
              ORDER BY tr.created_at DESC LIMIT 8",
            [$tenant->id]
        );

        return View::render('broker/dashboard', [
            'kpi' => $kpi, 'clients' => $clients, 'codes' => $codes, 'isAgent' => $isAgent, 'requests' => $requests,
        ]);
    }
}
