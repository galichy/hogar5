<?php
declare(strict_types=1);

namespace App\Modules\Reports;

use App\Core\Audit;
use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class ReportController
{
    /** Asegurado: su propio informe. */
    public function client(Request $r): Response
    {
        return $this->generate($r, (int) Auth::clientId(), '/inventario');
    }

    /** Mediador: solo si el cliente consintió compartir el detalle del inventario. */
    public function broker(Request $r): Response
    {
        $t = tenant();
        $u = Auth::user();
        $cp = Database::one('SELECT id, agent_user_id, share_inventory_with_broker FROM client_profiles WHERE tenant_id = ? AND id = ? AND deleted_at IS NULL',
            [$t->id, (int) $r->param('id')]) ?? throw new HttpException(404);
        if (($u['role'] === 'tenant_agent' && (int) $cp['agent_user_id'] !== (int) $u['id']) || !(int) $cp['share_inventory_with_broker']) {
            throw new HttpException(404);
        }
        return $this->generate($r, (int) $cp['id'], '/gestion/clientes/' . $cp['id']);
    }

    private function generate(Request $r, int $clientId, string $back): Response
    {
        $t = tenant();
        if (!RateLimiter::hit('report:u:' . Auth::id(), 10, 3600)) {
            Session::flash('error', __('auth.too_many'));
            return Response::redirect($back);
        }
        $rep = ReportService::build($t, $clientId);
        $owner = (int) Database::value('SELECT user_id FROM client_profiles WHERE tenant_id = ? AND id = ?', [$t->id, $clientId]);
        $name = 'inventario-' . date('Y-m-d') . '.pdf';
        $file = ReportService::store($t->id, $owner, $rep['pdf'], $name);
        Audit::log('report.generate', $t->id, Auth::id(), 'file', (int) $file['id'], ['items' => $rep['items'], 'hash' => $rep['hash']], $r->ip());

        return new Response($rep['pdf'], 200, [
            'Content-Type'           => 'application/pdf',
            'Content-Disposition'    => 'attachment; filename="' . $name . '"',
            'Cache-Control'          => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
