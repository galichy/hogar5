<?php
declare(strict_types=1);

use App\Core\Router;
use App\Modules\Triage\Controllers\BrokerTriageController as B;
use App\Modules\Triage\Controllers\SharedController as S;
use App\Modules\Triage\Controllers\TriageController as T;

return static function (Router $r): void {
    $client = ['auth' => 'client'];
    $r->get('/averia', [T::class, 'wizard'], $client);
    $r->post('/averia', [T::class, 'store'], $client);
    $r->get('/averia/enviada/{uuid}', [T::class, 'sent'], $client);

    // Enlace firmado para WhatsApp (sin sesión, 72 h)
    $r->get('/s/{token}', [S::class, 'show']);
    $r->get('/s/{token}/f/{uuid}', [S::class, 'file']);

    $staff = ['auth' => 'staff'];
    $r->get('/gestion/solicitudes', [B::class, 'index'], $staff);
    $r->get('/gestion/solicitudes/{uuid}', [B::class, 'show'], $staff);
    $r->post('/gestion/solicitudes/{uuid}', [B::class, 'update'], $staff);
};
