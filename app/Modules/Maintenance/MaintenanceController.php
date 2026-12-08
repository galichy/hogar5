<?php
declare(strict_types=1);

namespace App\Modules\Maintenance;

use App\Core\Auth\Auth;
use App\Core\Database;
use App\Core\I18n\Fmt;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

final class MaintenanceController
{
    public function index(Request $r): string
    {
        $t = tenant();
        $clientId = (int) Auth::clientId();
        return View::render('maintenance/index', [
            'tasks' => MaintenanceService::list($t->id, $clientId),
            'items' => Database::all(
                "SELECT uuid, name FROM items WHERE tenant_id = ? AND client_id = ? AND deleted_at IS NULL AND status IN ('active','broken','repaired') ORDER BY name",
                [$t->id, $clientId]
            ),
            'selectedItem' => old('item', (string) ($r->query['articulo'] ?? '')),
            'hasOld' => old('title') !== '' || old('preset') !== '' || old('next_due_on') !== '',
        ]);
    }

    public function store(Request $r): Response
    {
        [$id, $errors] = MaintenanceService::add(tenant()->id, (int) Auth::clientId(), $r->post);
        if ($errors) {
            Session::flash('error', reset($errors));
            Session::flashInput(array_intersect_key($r->post, array_flip(['preset', 'title', 'description', 'recurrence_months', 'next_due_on', 'remind_days_before', 'item'])));
            return Response::redirect('/mantenimiento#nueva');
        }
        Session::flash('success', __('maint.saved'));
        return Response::redirect('/mantenimiento');
    }

    public function done(Request $r): Response
    {
        $next = MaintenanceService::complete(tenant()->id, (int) Auth::clientId(), (int) $r->param('id'));
        Session::flash('success', $next ? __('maint.done_next', ['date' => Fmt::date($next)]) : __('maint.done'));
        return Response::redirect('/mantenimiento');
    }

    public function destroy(Request $r): Response
    {
        MaintenanceService::delete(tenant()->id, (int) Auth::clientId(), (int) $r->param('id'));
        Session::flash('success', __('maint.deleted'));
        return Response::redirect('/mantenimiento');
    }
}
