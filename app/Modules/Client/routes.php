<?php
declare(strict_types=1);

use App\Core\Router;
use App\Modules\Client\Controllers\HomeController as H;
use App\Modules\Client\Controllers\SettingsController as S;

return static function (Router $r): void {
    $client = ['auth' => 'client'];
    $r->get('/', [H::class, 'root']);
    $r->get('/inicio', [H::class, 'home'], $client);
    $r->get('/ayuda', [H::class, 'help'], $client);
    $r->get('/ajustes', [S::class, 'show'], $client);
    $r->post('/ajustes', [S::class, 'update'], $client);
};
