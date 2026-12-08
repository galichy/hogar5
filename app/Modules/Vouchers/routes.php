<?php
declare(strict_types=1);

use App\Core\Router;
use App\Modules\Vouchers\BrokerVoucherController as B;
use App\Modules\Vouchers\VoucherController as V;

return static function (Router $r): void {
    // Canje (público o con sesión de cliente)
    $r->get('/bono', [V::class, 'enter']);
    $r->post('/bono', [V::class, 'lookup']);
    $r->get('/bono/{code}', [V::class, 'show']);
    $r->post('/bono/{code}', [V::class, 'redeem']);

    // Panel del mediador
    $staff = ['auth' => 'staff'];
    $r->get('/gestion/bonos', [B::class, 'index'], $staff);
    $r->post('/gestion/bonos', [B::class, 'store'], $staff);
    $r->get('/gestion/bonos/imprimir', [B::class, 'print'], $staff);
    $r->post('/gestion/bonos/{id}/revocar', [B::class, 'revoke'], $staff);
    $r->post('/gestion/clientes/{id}/renovar', [B::class, 'renew'], $staff);
};
