<?php
declare(strict_types=1);

use App\Core\Router;
use App\Modules\Receipts\Controllers\ReceiptController as R;

return static function (Router $r): void {
    $client = ['auth' => 'client'];
    $r->get('/nuevo', [R::class, 'create'], $client);
    $r->post('/tickets', [R::class, 'store'], $client);
    $r->get('/tickets/{id}', [R::class, 'show'], $client);
    $r->get('/tickets/{id}/procesar', [R::class, 'process'], $client);
    $r->post('/tickets/{id}/confirmar', [R::class, 'confirm'], $client);
    $r->post('/tickets/{id}/descartar', [R::class, 'destroy'], $client);
};
