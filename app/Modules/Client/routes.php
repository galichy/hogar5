<?php
declare(strict_types=1);

use App\Core\Router;
use App\Modules\Client\Controllers\HomeController as H;

return static function (Router $r): void {
    $client = ['auth' => 'client'];
    $r->get('/', [H::class, 'root']);
    $r->get('/inicio', [H::class, 'home'], $client);
    $r->get('/ayuda', [H::class, 'help'], $client);
    $r->get('/inventario', [H::class, 'soon'], $client);
    $r->get('/boveda', [H::class, 'soon'], $client);
    $r->get('/nuevo', [H::class, 'soon'], $client);
    $r->get('/legal/{doc}', [H::class, 'legal']);
};
