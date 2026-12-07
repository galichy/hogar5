<?php
declare(strict_types=1);

use App\Core\Router;
use App\Modules\Broker\Controllers\ClientController;
use App\Modules\Broker\Controllers\DashboardController;
use App\Modules\Broker\Controllers\InviteCodeController;
use App\Modules\Broker\Controllers\UnderinsuranceController;

return static function (Router $r): void {
    $staff = ['auth' => 'staff'];
    $r->get('/gestion', [DashboardController::class, 'index'], $staff);
    $r->post('/gestion/codigos', [InviteCodeController::class, 'store'], $staff);
    $r->post('/gestion/codigos/{id}/estado', [InviteCodeController::class, 'toggle'], $staff);
    $r->get('/gestion/codigos/{id}/qr.svg', [InviteCodeController::class, 'qr'], $staff);

    $r->get('/gestion/clientes', [ClientController::class, 'index'], $staff);
    $r->get('/gestion/clientes/{id}', [ClientController::class, 'show'], $staff);
    $r->post('/gestion/clientes/{id}/poliza', [ClientController::class, 'updatePolicy'], $staff);
    $r->post('/gestion/clientes/{id}/documentos', [ClientController::class, 'uploadDoc'], $staff);

    $r->get('/gestion/infraseguro', [UnderinsuranceController::class, 'index'], $staff);
    $r->post('/gestion/infraseguro/{id}', [UnderinsuranceController::class, 'update'], $staff);
};
