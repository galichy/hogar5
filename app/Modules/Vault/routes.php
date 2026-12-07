<?php
declare(strict_types=1);

use App\Core\Router;
use App\Modules\Vault\VaultController as V;

return static function (Router $r): void {
    $client = ['auth' => 'client'];
    $r->get('/boveda', [V::class, 'index'], $client);
    $r->post('/boveda', [V::class, 'store'], $client);
    $r->post('/boveda/{id}/borrar', [V::class, 'destroy'], $client);
};
