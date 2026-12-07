<?php
declare(strict_types=1);

use App\Core\Router;
use App\Modules\Items\Controllers\InventoryController as Inv;
use App\Modules\Items\Controllers\ItemController as I;

return static function (Router $r): void {
    $client = ['auth' => 'client'];
    $r->get('/inventario', [Inv::class, 'index'], $client);
    $r->post('/viviendas', [Inv::class, 'storeHome'], $client);
    $r->post('/estancias', [Inv::class, 'storeRoom'], $client);

    $r->get('/articulos/nuevo', [I::class, 'create'], $client);
    $r->post('/articulos', [I::class, 'store'], $client);
    $r->get('/articulos/{uuid}', [I::class, 'show'], $client);
    $r->get('/articulos/{uuid}/editar', [I::class, 'edit'], $client);
    $r->post('/articulos/{uuid}', [I::class, 'update'], $client);
    $r->post('/articulos/{uuid}/borrar', [I::class, 'destroy'], $client);
    $r->post('/articulos/{uuid}/foto', [I::class, 'addPhoto'], $client);
};
