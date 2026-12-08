<?php
declare(strict_types=1);

namespace App\Modules\Client\Controllers;

use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;

final class HomeController
{
    /** "/" -> inicio según el rol, o pantalla de acceso. */
    public function root(Request $r): Response|string
    {
        if (Auth::check()) {
            return Response::redirect(Auth::homePath());
        }
        // Dominio principal (hogar5.com): portada del producto. Subdominios de mediador: acceso.
        if ($r->host() === strtolower((string) env('APP_BASE_DOMAIN', 'localhost'))) {
            return View::render('landing/index');
        }
        return Response::redirect('/entrar');
    }

    public function home(Request $r): string
    {
        $tenant = tenant();
        $clientId = Auth::clientId();
        $profile = Database::one('SELECT * FROM client_profiles WHERE id = ? AND tenant_id = ?', [$clientId, $tenant->id]) ?? [];
        $homes = (int) Database::value(
            'SELECT COUNT(*) FROM homes WHERE tenant_id = ? AND client_id = ? AND deleted_at IS NULL',
            [$tenant->id, $clientId]
        );
        $expiring = Database::all(
            "SELECT id, name, effective_warranty_until, DATEDIFF(effective_warranty_until, CURRENT_DATE) AS days_left
               FROM items
              WHERE tenant_id = ? AND client_id = ? AND deleted_at IS NULL AND status = 'active'
                AND effective_warranty_until BETWEEN CURRENT_DATE AND CURRENT_DATE + INTERVAL 60 DAY
              ORDER BY effective_warranty_until LIMIT 5",
            [$tenant->id, $clientId]
        );

        return View::render('client/home', [
            'profile'  => $profile,
            'homes'    => $homes,
            'expiring' => $expiring,
            'premium'  => \App\Modules\Vouchers\VoucherService::status($tenant->id, (int) $clientId),
            'maintenance' => \App\Modules\Maintenance\MaintenanceService::list($tenant->id, (int) $clientId, 30),
            'agent'    => $this->contact($profile),
        ]);
    }

    public function help(Request $r): string
    {
        $profile = Database::one('SELECT * FROM client_profiles WHERE id = ?', [Auth::clientId()]) ?? [];
        $requests = Database::all(
            "SELECT tr.uuid, tr.cause, tr.status, tr.created_at, i.name AS item_name FROM triage_requests tr
               LEFT JOIN items i ON i.tenant_id = tr.tenant_id AND i.id = tr.item_id
              WHERE tr.tenant_id = ? AND tr.client_id = ? ORDER BY tr.created_at DESC LIMIT 10",
            [tenant()->id, Auth::clientId()]
        );
        return View::render('client/help', ['agent' => $this->contact($profile), 'requests' => $requests]);
    }

    /** Secciones de semanas siguientes del plan (inventario, bóveda, nuevo ticket). */
    public function soon(Request $r): string
    {
        $section = match ($r->path) {
            '/inventario' => 'inventory',
            '/boveda'     => 'vault',
            default       => 'ticket',
        };
        return View::render('client/coming_soon', ['section' => $section]);
    }

    /**
     * Contacto que ve el cliente: su mediador asignado si tiene teléfono;
     * si no, los datos generales del tenant.
     * @return array{name:string,phone:?string,whatsapp:?string,email:?string,hours:?string}
     */
    private function contact(array $profile): array
    {
        $t = tenant();
        $agent = !empty($profile['agent_user_id'])
            ? Database::one("SELECT first_name, last_name, phone, whatsapp, email FROM users WHERE id = ? AND tenant_id = ? AND status = 'active'",
                [$profile['agent_user_id'], $t->id])
            : null;
        return [
            'name'     => $agent ? trim($agent['first_name'] . ' ' . $agent['last_name']) : $t->displayName,
            'phone'    => $agent['phone'] ?? null ?: $t->contactPhone,
            'whatsapp' => $agent['whatsapp'] ?? null ?: ($t->contactWhatsapp ?: ($agent['phone'] ?? null ?: $t->contactPhone)),
            'email'    => $agent['email'] ?? null ?: $t->contactEmail,
            'hours'    => $t->contactHours,
        ];
    }
}
