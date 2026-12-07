<?php
declare(strict_types=1);

use App\Core\Router;
use App\Modules\Broker\Controllers\DashboardController;
use App\Modules\Broker\Controllers\InviteCodeController;

return static function (Router $r): void {
    $staff = ['auth' => 'staff'];
    $r->get('/gestion', [DashboardController::class, 'index'], $staff);
    $r->post('/gestion/codigos', [InviteCodeController::class, 'store'], $staff);
    $r->post('/gestion/codigos/{id}/estado', [InviteCodeController::class, 'toggle'], $staff);
    $r->get('/gestion/codigos/{id}/qr.svg', [InviteCodeController::class, 'qr'], $staff);
};
