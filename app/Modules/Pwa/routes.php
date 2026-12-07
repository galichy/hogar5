<?php
declare(strict_types=1);

use App\Core\Router;
use App\Modules\Pwa\PwaController as P;

return static function (Router $r): void {
    $r->get('/manifest.webmanifest', [P::class, 'manifest']);
    $r->get('/icon.svg', [P::class, 'iconSvg']);
    $r->get('/icon-192.png', [P::class, 'iconPng']);
    $r->get('/icon-512.png', [P::class, 'iconPng']);
    $r->get('/offline', [P::class, 'offline']);
};
