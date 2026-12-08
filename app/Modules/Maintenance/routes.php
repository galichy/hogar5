<?php
declare(strict_types=1);

use App\Core\Router;
use App\Modules\Maintenance\MaintenanceController as M;

return static function (Router $r): void {
    $client = ['auth' => 'client'];
    $r->get('/mantenimiento', [M::class, 'index'], $client);
    $r->post('/mantenimiento', [M::class, 'store'], $client);
    $r->post('/mantenimiento/{id}/hecho', [M::class, 'done'], $client);
    $r->post('/mantenimiento/{id}/borrar', [M::class, 'destroy'], $client);
};
