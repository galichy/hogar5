<?php
declare(strict_types=1);

use App\Core\Router;
use App\Modules\Legal\LegalController as L;

return static function (Router $r): void {
    $r->get('/legal/{doc}', [L::class, 'page']);
    $r->get('/gestion/legal', [L::class, 'edit'], ['auth' => 'staff']);
    $r->post('/gestion/legal', [L::class, 'update'], ['auth' => 'staff']);
};
