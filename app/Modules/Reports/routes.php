<?php
declare(strict_types=1);

use App\Core\Router;
use App\Modules\Reports\ReportController as R;

return static function (Router $r): void {
    $r->get('/inventario/informe.pdf', [R::class, 'client'], ['auth' => 'client']);
    $r->get('/gestion/clientes/{id}/informe.pdf', [R::class, 'broker'], ['auth' => 'staff']);
};
